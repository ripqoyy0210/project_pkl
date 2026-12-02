<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ZipArchive;

class XlsxTransactionImporter
{
    /**
     * Entry point untuk import file Excel/CSV transaksi.
     */
    public function importWorkbook(string $file): int
    {
        set_time_limit(0);
        if (Str::lower(pathinfo($file, PATHINFO_EXTENSION)) === 'csv') {
            return $this->importCsvWorkbook($file);
        }

        $zip = new ZipArchive;
        if ($zip->open($file) !== true) {
            throw new \RuntimeException('File Excel tidak dapat dibuka.');
        }

        $sharedStrings = $this->loadSharedStringTable($file, $zip);
        $sheetMap = $this->resolveWorksheetPaths($zip);
        $zip->close();

        $importedRows = 0;
        try {
            foreach ($sheetMap as $sheetName => $sheetPath) {
                $importedRows += $this->importWorksheet($file, $sheetPath, $sheetName, $sharedStrings);
            }
        } finally {
            if ($sharedStrings) {
                fclose($sharedStrings['stream']);
            }
        }

        if ($importedRows === 0) {
            throw new \RuntimeException('Tidak ada data transaksi yang dikenali. Pastikan file memiliki kolom seperti nomor resi, tanggal, atau omzet.');
        }

        return $importedRows;
    }

    /**
     * Import file CSV dan menyimpannya ke tabel transaksi dengan batch insert.
     */
    private function importCsvWorkbook(string $file): int
    {
        $handle = fopen($file, 'rb');
        if ($handle === false) {
            throw new \RuntimeException('File CSV tidak dapat dibuka.');
        }

        $headers = null;
        $batch = [];
        $count = 0;
        $rowNumber = 0;
        $batchSize = $this->calculateBatchSize();

        while (($values = fgetcsv($handle)) !== false) {
            $rowNumber++;
            $values[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($values[0] ?? ''));
            $values = array_map(fn ($value) => trim((string) $value), $values);

            if (! $headers) {
                if ($this->isTransactionHeader($values)) {
                    $headers = $values;
                }

                continue;
            }

            if (count($values) < count($headers)) {
                $values = array_pad($values, count($headers), null);
            }

            $rowData = $this->mapHeadersToValues($headers, $values);
            if (! $this->isRecognizedTransactionRow($rowData)) {
                continue;
            }

            $batch[] = $this->buildTransactionRecord($rowData, 'CSV', $rowNumber);
            if (count($batch) >= $batchSize) {
                $this->persistTransactions($batch);
                $count += count($batch);
                $batch = [];
            }
        }

        if (! $headers) {
            throw new \RuntimeException('Header transaksi CSV tidak ditemukan.');
        }

        fclose($handle);
        if ($batch) {
            $this->persistTransactions($batch);
            $count += count($batch);
        }

        return $count;
    }

    /**
     * Membaca satu sheet Excel dan mengubah setiap row transaksi menjadi payload siap simpan.
     */
    private function importWorksheet(string $file, string $sheet, string $sheetName, ?array $shared): int
    {
        $reader = new \XMLReader;
        $reader->open('zip://'.str_replace('\\', '/', $file).'#'.$sheet);
        $headers = null;
        $batch = [];
        $count = 0;
        $rowNumber = 0;
        $batchSize = $this->calculateBatchSize();

        while ($reader->read()) {
            if ($reader->nodeType !== \XMLReader::ELEMENT || $reader->localName !== 'row') {
                continue;
            }

            $rowNumber++;
            $row = $this->readCellRow($reader->readOuterXML(), $shared);
            if (! $headers) {
                if ($this->isTransactionHeader($row)) {
                    $headers = $row;
                }

                continue;
            }

            $rowData = $this->mapHeadersToValues($headers, $row);
            if (! $this->isRecognizedTransactionRow($rowData)) {
                continue;
            }

            $batch[] = $this->buildTransactionRecord($rowData, $sheetName, $rowNumber);
            if (count($batch) >= $batchSize) {
                $this->persistTransactions($batch);
                $count += count($batch);
                $batch = [];
            }
        }

        $reader->close();
        if ($batch) {
            $this->persistTransactions($batch);
            $count += count($batch);
        }

        return $count;
    }

    /**
     * Menentukan seluruh worksheet yang harus dibaca dari workbook Excel.
     */
    private function resolveWorksheetPaths(ZipArchive $zip): array
    {
        $workbook = new \SimpleXMLElement($zip->getFromName('xl/workbook.xml'));
        $relations = new \SimpleXMLElement($zip->getFromName('xl/_rels/workbook.xml.rels'));
        $sheetNs = $workbook->getDocNamespaces(true);
        $relationNs = $relations->getDocNamespaces(true);
        $workbook->registerXPathNamespace('m', $sheetNs['']);
        $workbook->registerXPathNamespace('r', $sheetNs['r']);
        $relations->registerXPathNamespace('rel', $relationNs['']);

        $targets = [];
        foreach ($relations->xpath('//rel:Relationship') as $relation) {
            $targets[(string) $relation['Id']] = (string) $relation['Target'];
        }

        $items = [];
        foreach ($workbook->xpath('//m:sheet') as $sheet) {
            $sheetName = trim((string) $sheet['name']);
            $relationId = (string) $sheet->attributes($sheetNs['r'])['id'];
            if (! isset($targets[$relationId])) {
                continue;
            }

            $target = ltrim(str_replace('\\', '/', $targets[$relationId]), '/');
            $items[$sheetName] = Str::startsWith($target, 'xl/') ? $target : 'xl/'.$target;
        }

        if (! $items) {
            throw new \RuntimeException('Tidak ada sheet yang dapat dibaca dari workbook.');
        }

        return $items;
    }

    /**
     * Membaca tabel sharedStrings dari file Excel agar value teks yang disimpan dalam format shared string bisa dipetakan ulang.
     */
    private function loadSharedStringTable(string $file, ZipArchive $zip): ?array
    {
        if ($zip->locateName('xl/sharedStrings.xml') === false) {
            return null;
        }

        $stream = tmpfile();
        if ($stream === false) {
            throw new \RuntimeException('Penyimpanan sementara untuk workbook tidak tersedia.');
        }

        $offsets = [];
        $reader = new \XMLReader;
        $reader->open('zip://'.str_replace('\\', '/', $file).'#xl/sharedStrings.xml');
        while ($reader->read()) {
            if ($reader->nodeType !== \XMLReader::ELEMENT || $reader->localName !== 'si') {
                continue;
            }
            $value = trim((string) new \SimpleXMLElement($reader->readOuterXML()));
            $offsets[] = ftell($stream);
            fwrite($stream, pack('V', strlen($value)).$value);
        }
        $reader->close();

        return ['stream' => $stream, 'offsets' => $offsets];
    }

    /**
     * Mengambil isi shared string berdasarkan index yang direferensikan pada cell Excel.
     */
    private function sharedStringAt(?array $shared, int $index): string
    {
        if (! $shared || ! isset($shared['offsets'][$index])) {
            return '';
        }

        fseek($shared['stream'], $shared['offsets'][$index]);
        $length = unpack('Vlength', fread($shared['stream'], 4))['length'];

        return stream_get_contents($shared['stream'], $length) ?: '';
    }

    /**
     * Membaca satu row Excel dan menghasilkan map kolom => nilai.
     */
    private function readCellRow(string $xml, ?array $shared): array
    {
        $row = new \SimpleXMLElement($xml);
        $ns = $row->getNamespaces(true);
        $row->registerXPathNamespace('m', $ns['']);
        $values = [];

        foreach ($row->xpath('./m:c') as $cell) {
            $column = preg_replace('/\d+/', '', (string) $cell['r']);
            $type = (string) $cell['t'];
            $value = (string) $cell->v;

            if ($type === 's') {
                $value = $this->sharedStringAt($shared, (int) $value);
            }
            if ($type === 'inlineStr') {
                $value = (string) $cell->is->t;
            }

            $values[$column] = trim($value);
        }

        return $values;
    }

    /**
     * Detect apakah row yang dibaca merupakan header kolom transaksi.
     */
    private function isTransactionHeader(array $row): bool
    {
        $headers = array_map(fn ($value) => Str::slug($value, '_'), $row);
        $known = ['no', 'no_resi', 'kode_booking', 'id_transaksi', 'no_transaksi', 'nomor_transaksi', 'invoice', 'order_id', 'tanggal', 'tgl', 'tgl_kirim', 'tanggal_transaksi', 'date', 'ongkir', 'total_bea', 'total', 'nilai_transaksi', 'net_amount', 'omzet', 'revenue', 'layanan', 'chanel', 'kantor'];

        return count(array_intersect($headers, $known)) >= 2;
    }

    /**
     * Menggabungkan header dengan value row menjadi data siap diproses.
     */
    private function mapHeadersToValues(array $headers, array $row): array
    {
        $data = [];
        foreach ($headers as $column => $name) {
            if ($name !== '') {
                $data[Str::slug($name, '_')] = $row[$column] ?? null;
            }
        }

        return array_filter($data, fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Mengecek apakah row yang dibaca berisi data transaksi yang sah.
     */
    private function isRecognizedTransactionRow(array $row): bool
    {
        if (! $row) {
            return false;
        }

        return (bool) collect(['no_resi', 'kode_booking', 'id_transaksi', 'no_transaksi', 'nomor_transaksi', 'invoice', 'order_id', 'tanggal', 'tgl', 'tgl_kirim', 'tanggal_transaksi', 'date', 'ongkir', 'total_bea', 'total', 'nilai_transaksi', 'net_amount', 'omzet', 'revenue'])->first(fn ($key) => filled($row[$key] ?? null));
    }

    /**
     * Mengubah row dari file upload menjadi payload untuk tabel transactions.
     */
    private function buildTransactionRecord(array $row, string $sheet, int $rowNumber): array
    {
        $value = fn (array $keys) => collect($keys)->map(fn ($key) => $row[$key] ?? null)->first(fn ($item) => $item !== null && $item !== '');
        $id = $value(['no_resi', 'kode_booking', 'id_transaksi', 'no_transaksi', 'nomor_transaksi', 'invoice', 'order_id', 'no']) ?: $rowNumber;
        $date = $this->parseTransactionDate($value(['tgl_kirim', 'tanggal', 'tgl', 'tanggal_transaksi', 'date', 'tgl_update']));
        $now = now();
        $row['_sheet'] = $sheet;
        $row['_row'] = $rowNumber;

        return [
            'external_id' => sha1($sheet.'|'.$id),
            'transaction_date' => $date,
            'channel' => $value(['channel', 'kanal', 'chanel', 'layanan', 'jenis_produk_1']),
            'sub_channel' => $value(['sub_channel', 'subchannel', 'jenis_produk_2', 'kantor']),
            'payment_method' => $value(['metode_pembayaran', 'payment_method', 'pembayaran', 'payment']),
            'customer_name' => $value(['nama_pelanggan', 'customer_name', 'customer', 'pelanggan', 'nama_pembeli', 'nama_pengirim', 'penerima']),
            'employee_name' => $value(['petugas_eintri', 'petugas_entri', 'pegawai', 'penanggung_jawab_am']),
            'partner_name' => $value(['nama_mitra_korporat', 'mitra']),
            'nama_mitra_loket' => $value(['nama_mitra_loket']),
            'status_loket' => $value(['status_loket']),
            'keterangan_mitra_loket' => $value(['keterangan_mitra_loket']),
            'product_name' => $value(['nama_produk', 'produk', 'product_name', 'product', 'deskripsi']),
            'quantity' => (int) $this->normalizeNumericValue($value(['qty', 'quantity', 'kuantitas', 'jumlah', 'count'])),
            'gross_amount' => $this->normalizeNumericValue($value(['gross_amount', 'omzet_kotor', 'nilai_transaksi', 'total', 'total_bea', 'ongkir'])),
            'discount_amount' => $this->normalizeNumericValue($value(['diskon', 'discount', 'discount_amount'])),
            'net_amount' => $this->normalizeNumericValue($value(['net_amount', 'omzet', 'revenue', 'nilai_bersih', 'total_bayar', 'total_bea', 'ongkir'])),
            'source_row' => json_encode($row),
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    /**
     * Menyimpan transaksi baru dengan upsert agar data tidak double saat di-import berulang.
     */
    private function persistTransactions(array $rows): void
    {
        DB::table('transactions')->upsert($rows, ['external_id'], ['transaction_date', 'channel', 'sub_channel', 'payment_method', 'customer_name', 'employee_name', 'partner_name', 'nama_mitra_loket', 'status_loket', 'keterangan_mitra_loket', 'product_name', 'quantity', 'gross_amount', 'discount_amount', 'net_amount', 'source_row', 'updated_at']);
    }

    /**
     * Menentukan batch size yang aman untuk database aktif (SQLite lebih kecil dari server biasa).
     */
    private function calculateBatchSize(): int
    {
        $configured = (int) env('IMPORT_BATCH_SIZE', 0);
        if ($configured > 0) {
            return $configured;
        }

        return match (DB::connection()->getDriverName()) {
            'sqlite' => 40,
            'sqlsrv' => 80,
            'pgsql' => 1_200,
            default => 2_000,
        };
    }

    /**
     * Mengubah value tanggal dari berbagai format ke format tanggal standar Y-m-d.
     */
    private function parseTransactionDate(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        try {
            if (is_numeric($value) && (float) $value > 20000) {
                return Carbon::create(1899, 12, 30)->addDays((int) $value)->toDateString();
            }

            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Membersihkan nilai numerik dari teks Excel agar bisa dijadikan angka desimal.
     */
    private function normalizeNumericValue(mixed $value): float
    {
        $value = preg_replace('/[^0-9,.-]/', '', (string) $value);
        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        } else {
            $value = str_replace(',', '.', $value);
        }

        return (float) $value;
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\DashboardCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Rekap8ImportController extends Controller
{
    public function showForm()
    {
        return view('rekap8-import');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv', 'max:10485760']]);
        $count = DB::transaction(fn () => $this->importFile($request->file('file')));
        if ($count === 0) {
            return response()->json(['message' => 'File REKAP 8 tidak memiliki data mitra loket.'], 422);
        }
        DashboardCache::forget();

        return response()->json(['redirect' => route('dashboard'), 'message' => "REKAP 8 berhasil diimpor ($count data)."]);
    }

    private function importFile($file): int
    {
        $handle = fopen($file->getPathname(), 'rb');
        if ($handle === false) {
            throw new \RuntimeException('File CSV tidak dapat dibuka.');
        }
        $headers = fgetcsv($handle);
        if (! $headers) {
            throw new \RuntimeException('Header REKAP 8 tidak ditemukan.');
        }
        $headers = array_map(fn ($value) => $this->key($value), $headers);
        foreach (['sub_chanel', 'nama_mitra_loket', 'growth', 'ach'] as $column) {
            if (! in_array($column, $headers, true)) {
                throw new \RuntimeException('Format REKAP 8 tidak sesuai.');
            }
        }

        $batch = [];
        $now = now();
        while (($values = fgetcsv($handle)) !== false) {
            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = $values[$index] ?? null;
            }
            $sub = $this->text($row['sub_chanel'] ?? null);
            $mitra = $this->text($row['nama_mitra_loket'] ?? null);
            if ($sub === '' || $mitra === '' || in_array(mb_strtoupper($mitra), ['TOTAL', 'GRAND TOTAL'], true)) {
                continue;
            }
            $remark = $this->text($row['keterangan'] ?? null);
            $batch[] = [
                'no' => (int) ($this->number($row['no'] ?? null) ?? 0), 'sub_chanel' => $sub, 'nama_mitra_loket' => $mitra,
                'realisasi_2025' => $this->number($row['2025'] ?? null) ?? 0, 'realisasi_2026' => $this->number($row['2026'] ?? null) ?? 0,
                'gap' => $this->number($row['gap'] ?? null), 'target' => $this->number($row['target'] ?? null),
                'growth' => $this->number($row['growth'] ?? null), 'achievement' => $this->number($row['ach'] ?? null),
                'keterangan' => $remark ?: null, 'kantor' => $this->text($row['kantor'] ?? null) ?: null,
                'status' => $this->status($remark), 'created_at' => $now, 'updated_at' => $now,
            ];
        }
        fclose($handle);

        DB::table('rekap8s')->delete();
        foreach (array_chunk($batch, 500) as $chunk) {
            DB::table('rekap8s')->upsert($chunk, ['sub_chanel', 'nama_mitra_loket'], ['no', 'realisasi_2025', 'realisasi_2026', 'gap', 'target', 'growth', 'achievement', 'keterangan', 'kantor', 'status', 'updated_at']);
        }

        return count($batch);
    }

    private function key(mixed $value): string
    {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', (string) $value);

        return str_replace([' ', '-'], '_', mb_strtolower(trim($value)));
    }

    private function status(string $remark): string
    {
        $value = mb_strtoupper(trim($remark));

        return match (true) {
            $value === 'AKTIF' => 'AKTIF',
            $value === 'CBS' => 'CBS',
            $value === 'RESIGN' => 'RESIGN',
            $value === 'NON AKTIF' || $value === 'TIDAK AKTIF' => 'NON AKTIF',
            str_contains($value, 'PENSIUN') => 'PENSIUN',
            str_contains($value, 'PECAT') => 'DIPECAT',
            default => $value !== '' ? $value : 'NON AKTIF',
        };
    }

    private function text(mixed $value): string
    {
        return trim((string) $value);
    }

    private function number(mixed $value): ?float
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '-' || str_contains($value, '#DIV/0!')) {
            return null;
        }
        $negative = str_contains($value, '(') && str_contains($value, ')');
        $value = preg_replace('/[^0-9,.-]/', '', $value);
        if ($value === '') {
            return null;
        }
        $value = str_contains($value, ',') && str_contains($value, '.') ? str_replace(['.', ','], ['', '.'], $value) : str_replace(',', '', $value);

        return (float) $value * ($negative ? -1 : 1);
    }
}

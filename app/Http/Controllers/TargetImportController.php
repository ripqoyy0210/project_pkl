<?php

namespace App\Http\Controllers;

use App\Services\DashboardCache;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class TargetImportController extends Controller
{
    public function showForm()
    {
        return view('target-import');
    }

    public function import(Request $request)
    {
        $request->validate(['files' => ['required', 'array', 'min:1', 'max:2'], 'files.*' => ['required', 'file', 'extensions:csv', 'max:10485760']]);
        $count = DB::transaction(function () use ($request) {
            // Set upload terbaru menggantikan seluruh data target dari upload sebelumnya.
            DB::table('targets')->delete();

            $count = 0;
            foreach ($request->file('files') as $file) {
                $count += $this->importFile($file);
            }

            return $count;
        });
        if ($count === 0) {
            return response()->json(['message' => 'File TARGET tidak memiliki baris data yang dapat diimpor.'], 422);
        }
        DashboardCache::forget();

        return response()->json(['redirect' => route('dashboard'), 'message' => "Target berhasil diimpor ($count data)."]);
    }

    private function importFile(UploadedFile $file): int
    {
        $rows = $this->rows($file);
        $headers = $this->headers(array_shift($rows) ?: []);
        if (! in_array('sub_chanel', $headers, true) || ! in_array('target_2026', $headers, true)) {
            throw new \RuntimeException("Format {$file->getClientOriginalName()} bukan file TARGET yang dikenali.");
        }
        $year = $this->targetYear($headers);
        $channel = null;
        $currentSubChannel = null;
        $hasChannelColumn = in_array('chanel', $headers, true);
        $batch = [];
        $now = now();
        foreach ($rows as $values) {
            $row = $this->combine($headers, $values);
            if ($this->text($row['chanel'] ?? null) !== '') {
                $channel = $this->text($row['chanel']);
            }
            $sub = $this->text($row['sub_chanel'] ?? null);
            if (! $hasChannelColumn) {
                if ($sub !== '') {
                    $currentSubChannel = $sub;
                } $sub = $currentSubChannel ?? '';
            }
            $target = $this->number($row['target_2026'] ?? null);
            if ($sub === '' || in_array(mb_strtoupper($sub), ['TOTAL', 'GRAND TOTAL'], true) || $target === null) {
                continue;
            }
            $batch[] = ['period' => "$year-01-01", 'channel' => $channel, 'amount' => $target, 'chanel' => $channel, 'sub_chanel' => $sub, 'nama_mitra_loket' => $this->text($row['nama_mitra_loket'] ?? null) ?: null, 'realisasi_2025' => $this->number($row['realisasi_2025'] ?? null), 'kenaikan_target' => $this->number($row['kenaikan_target'] ?? null), 'target_2026' => $target, 'daily' => $this->number($row['daily'] ?? null) ?? 0, 'weekly' => $this->number($row['weekly'] ?? null) ?? 0, 'monthly' => $this->number($row['monthly'] ?? null) ?? 0, 'yearly' => $this->number($row['yearly'] ?? null) ?? 0, 'keterangan' => $this->text($row['keterangan'] ?? null) ?: null, 'kantor' => $this->text($row['kantor'] ?? null) ?: null, 'target_file' => $file->getClientOriginalName(), 'created_at' => $now, 'updated_at' => $now];
        }
        foreach (array_chunk($batch, 500) as $chunk) {
            DB::table('targets')->upsert($chunk, ['sub_chanel', 'nama_mitra_loket'], ['period', 'channel', 'amount', 'chanel', 'realisasi_2025', 'kenaikan_target', 'target_2026', 'daily', 'weekly', 'monthly', 'yearly', 'keterangan', 'kantor', 'target_file', 'updated_at']);
        }

        return count($batch);
    }

    private function rows(UploadedFile $file): array
    {
        $content = file_get_contents($file->getPathname());
        if ($content === false) {
            throw new \RuntimeException('File CSV tidak dapat dibuka.');
        }

        return array_values(array_filter(array_map('str_getcsv', preg_split('/\r\n|\n|\r/', $content)), fn ($row) => count($row) > 1 || trim((string) ($row[0] ?? '')) !== ''));
    }

    private function headers(array $headers): array
    {
        return array_map(fn ($value) => $this->key($value), $headers);
    }

    private function combine(array $headers, array $values): array
    {
        $row = [];
        foreach ($headers as $index => $header) {
            if ($header !== '') {
                $row[$header] = $values[$index] ?? null;
            }
        }

        return $row;
    }

    private function key(mixed $value): string
    {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', (string) $value);

        return str_replace([' ', '-'], '_', mb_strtolower(trim($value)));
    }

    private function text(mixed $value): string
    {
        return trim((string) $value);
    }

    private function targetYear(array $headers): int
    {
        foreach ($headers as $header) {
            if (preg_match('/20\d{2}/', $header, $match)) {
                return (int) $match[0];
            }
        }

        return (int) now()->year;
    }

    private function number(mixed $value): ?float
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '-' || str_contains($value, '#DIV/0!')) {
            return null;
        } $negative = str_contains($value, '(') && str_contains($value, ')');
        $value = preg_replace('/[^0-9,.-]/', '', $value);
        if ($value === '') {
            return null;
        } $value = str_contains($value, ',') && str_contains($value, '.') ? str_replace(['.', ','], ['', '.'], $value) : str_replace(',', '', $value);

        return (float) $value * ($negative ? -1 : 1);
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\DashboardCache;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class RekapImportController extends Controller
{
    public function showForm()
    {
        return view('rekap-import');
    }

    public function import(Request $request)
    {
        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:7'],
            'files.*' => ['required', 'file', 'mimes:csv', 'max:10485760'],
        ]);
        $count = DB::transaction(function () use ($request) {
            // Set upload terbaru menggantikan seluruh data REKAP dari upload sebelumnya.
            DB::table('rekaps')->delete();

            $count = 0;
            foreach ($request->file('files') as $file) {
                $count += $this->importFile($file);
            }

            return $count;
        });
        if ($count === 0) {
            return response()->json(['message' => 'File REKAP tidak memiliki data yang dapat diimpor.'], 422);
        }
        DashboardCache::forget();

        return response()->json(['redirect' => route('dashboard'), 'message' => "REKAP berhasil diimpor ($count data)."]);
    }

    private function importFile(UploadedFile $file): int
    {
        if (! preg_match('/REKAP\s*([1-7])/i', $file->getClientOriginalName(), $match)) {
            throw new \RuntimeException('Nama file harus REKAP 1.csv sampai REKAP 7.csv.');
        }
        $rows = $this->rows($file);
        $number = (int) $match[1];
        $records = match ($number) {
            1, 2 => $this->dailyRecords($rows, $number, $file->getClientOriginalName()),
            3, 4 => $this->weeklyRecords($rows, $number, $file->getClientOriginalName()),
            default => $this->summaryRecords($rows, $number, $file->getClientOriginalName()),
        };
        if (! $records) {
            throw new \RuntimeException("{$file->getClientOriginalName()} tidak memiliki baris data yang dikenali.");
        }
        DB::table('rekaps')->where('rekap_file', $file->getClientOriginalName())->delete();
        foreach (array_chunk($records, 500) as $chunk) {
            DB::table('rekaps')->insert($chunk);
        }

        return count($records);
    }

    private function dailyRecords(array $rows, int $number, string $file): array
    {
        $records = [];
        $channel = null;
        $groups = [];
        foreach ($rows as $values) {
            $first = $this->text($values[0] ?? null);
            $second = $this->text($values[1] ?? null);
            if (str_contains(mb_strtoupper(implode('|', $values)), 'WEEK 1')) {
                $groups = [];
                foreach ($values as $index => $value) {
                    if (preg_match('/^WEEK\s+\d+\s+\(2026\)$/i', trim((string) $value))) {
                        $groups[] = $index;
                    }
                }

                continue;
            }
            if (! $groups || $second === '' || in_array(mb_strtoupper($second), ['TOTAL', 'GRAND TOTAL'], true)) {
                continue;
            }
            if ($number === 1 && $first !== '') {
                $channel = $first;
            }
            $metrics = $this->lastWeekMetrics($values, $groups);
            if ($metrics['weekly'] === null) {
                continue;
            }
            $records[] = $this->record($file, $number === 1 ? $channel : null, $number === 1 ? $second : $first, $number === 2 ? $second : null, $metrics);
        }

        return $records;
    }

    private function weeklyRecords(array $rows, int $number, string $file): array
    {
        $records = [];
        $channel = null;
        $data = false;
        foreach ($rows as $values) {
            $first = $this->text($values[0] ?? null);
            $second = $this->text($values[1] ?? null);
            if (mb_strtoupper($this->text($values[2] ?? null)) === 'WEEKLY') {
                $data = false;

                continue;
            }
            if ($data === false && $this->text($values[2] ?? null) === '1') {
                $data = true;

                continue;
            }
            if (! $data || $second === '' || in_array(mb_strtoupper($second), ['TOTAL', 'GRAND TOTAL'], true)) {
                continue;
            }
            if ($number === 3 && $first !== '') {
                $channel = $first;
            }
            $weekly = null;
            for ($index = 2; $index < count($values) - 5; $index++) {
                if (($value = $this->number($values[$index] ?? null)) !== null) {
                    $weekly = $value;
                }
            }
            if ($weekly === null) {
                continue;
            }
            $count = count($values);
            $metrics = ['weekly' => $weekly, 'year_to_date' => $this->number($values[$count - 5] ?? null), 'growth' => $this->number($values[$count - 3] ?? null), 'target' => $this->number($values[$count - 2] ?? null), 'achievement' => $this->number($values[$count - 1] ?? null), 'target_2026' => null];
            $records[] = $this->record($file, $number === 3 ? $channel : null, $number === 3 ? $second : $first, $number === 4 ? $second : null, $metrics);
        }

        return $records;
    }

    private function summaryRecords(array $rows, int $number, string $file): array
    {
        $records = [];
        $section = $number === 5 ? 'chanel' : 'sub_chanel';
        $channel = null;
        $data = false;
        foreach ($rows as $values) {
            $first = $this->text($values[0] ?? null);
            $second = $this->text($values[1] ?? null);
            if ($number === 7 && mb_strtoupper($first) === 'NO') {
                $section = mb_strtolower($second);
                if (mb_strtolower($this->text($values[2] ?? null)) === 'nama mitra loket') {
                    $section = 'mitra';
                } $data = false;

                continue;
            }
            if (mb_strtoupper($this->text($values[2] ?? null)) === 'LCW') {
                $data = true;

                continue;
            }
            if (! $data || ($number === 7 && ! is_numeric($first)) || in_array(mb_strtoupper($second), ['TOTAL', 'GRAND TOTAL'], true)) {
                continue;
            }
            if ($number === 5 && $first !== '') {
                $channel = $first;
            }
            $metrics = ['weekly' => $this->number($values[3] ?? null), 'year_to_date' => $this->number($values[8] ?? null), 'target' => $this->number($values[10] ?? null), 'target_2026' => $this->number($values[12] ?? null), 'growth' => $this->number($values[13] ?? null), 'achievement' => $this->number($values[14] ?? null)];
            if ($metrics['weekly'] === null) {
                continue;
            }
            if ($number === 5) {
                $records[] = $this->record($file, $channel, $second, null, $metrics);
            } elseif ($number === 6) {
                $records[] = $this->record($file, null, $first, $second, $metrics);
            } elseif ($section === 'chanel') {
                $records[] = $this->record($file, $second, null, null, $metrics);
            } elseif ($section === 'sub chanel') {
                $records[] = $this->record($file, null, $second, null, $metrics);
            } elseif ($section === 'mitra') {
                $records[] = $this->record($file, null, $second, $this->text($values[2] ?? null), $metrics);
            }
        }

        return $records;
    }

    private function lastWeekMetrics(array $values, array $groups): array
    {
        $result = ['weekly' => null, 'growth' => null, 'target' => null, 'achievement' => null, 'year_to_date' => null, 'target_2026' => null];
        foreach ($groups as $index) {
            $weekly = $this->number($values[$index] ?? null);
            if ($weekly !== null) {
                $result = ['weekly' => $weekly, 'growth' => $this->number($values[$index + 2] ?? null), 'target' => $this->number($values[$index + 3] ?? null), 'achievement' => $this->number($values[$index + 4] ?? null), 'year_to_date' => null, 'target_2026' => null];
            }
        }

        return $result;
    }

    private function record(string $file, ?string $channel, ?string $sub, ?string $mitra, array $metrics): array
    {
        return ['chanel' => $channel, 'sub_chanel' => $sub, 'nama_mitra_loket' => $mitra, 'weekly' => $metrics['weekly'], 'year_to_date' => $metrics['year_to_date'], 'target' => $metrics['target'], 'growth' => $metrics['growth'], 'achievement' => $metrics['achievement'], 'target_2026' => $metrics['target_2026'], 'rekap_file' => $file, 'kantor' => null, 'created_at' => now(), 'updated_at' => now()];
    }

    private function rows(UploadedFile $file): array
    {
        $content = file_get_contents($file->getPathname());
        if ($content === false) {
            throw new \RuntimeException('File CSV tidak dapat dibuka.');
        }

        return array_values(array_filter(array_map('str_getcsv', preg_split('/\r\n|\n|\r/', $content)), fn ($row) => count($row) > 1 || trim((string) ($row[0] ?? '')) !== ''));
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

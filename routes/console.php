<?php

use App\Services\DashboardCache;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('dashboard:meeting {--port=8000}', function (): void {
    set_time_limit(0);
    $this->components->info('Menyiapkan sesi rapat: data dashboard sedang direset...');

    DB::transaction(function (): void {
        foreach (['dashboard_daily_summaries', 'transactions', 'targets', 'rekaps', 'rekap8s'] as $table) {
            DB::table($table)->delete();
        }
    });

    DashboardCache::forget();
    $this->components->info('Reset selesai. Server dashboard dimulai.');

    $this->call('serve', [
        '--host' => '127.0.0.1',
        '--port' => (int) $this->option('port'),
    ]);
})->purpose('Reset data dashboard, lalu jalankan server untuk sesi rapat.');

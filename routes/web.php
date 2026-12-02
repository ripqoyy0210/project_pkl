<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Rekap8ImportController;
use App\Http\Controllers\RekapImportController;
use App\Http\Controllers\TargetImportController;
use Illuminate\Support\Facades\Route;

// Proses utama aplikasi: landing page, dashboard, laporan, dan import data.
Route::get('/', [DashboardController::class, 'landingPage'])->name('welcome');
Route::get('/dashboard', [DashboardController::class, 'dashboardOverview'])->name('dashboard');
Route::get('/hasil-target', [DashboardController::class, 'targetReportPage'])->name('target-results');
Route::get('/hasil-rekap', [DashboardController::class, 'rekapReportPage'])->name('rekap-results');
Route::redirect('/welcome', '/');
Route::get('/upload', [DashboardController::class, 'showUploadPage'])->name('upload.form');
Route::post('/upload', [DashboardController::class, 'importTransactionFile'])->name('upload');
Route::delete('/data', [DashboardController::class, 'resetTransactionData'])->name('data.reset');

// Alur input data tambahan dari file target dan rekap.
Route::get('/target-import', [TargetImportController::class, 'showForm'])->name('target-import.form');
Route::post('/target-import', [TargetImportController::class, 'import'])->name('target-import');

Route::get('/rekap-import', [RekapImportController::class, 'showForm'])->name('rekap-import.form');
Route::post('/rekap-import', [RekapImportController::class, 'import'])->name('rekap-import');

Route::get('/rekap8-import', [Rekap8ImportController::class, 'showForm'])->name('rekap8-import.form');
Route::post('/rekap8-import', [Rekap8ImportController::class, 'import'])->name('rekap8-import');

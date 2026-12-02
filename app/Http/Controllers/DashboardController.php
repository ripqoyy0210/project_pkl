<?php

namespace App\Http\Controllers;

use App\Models\Rekap;
use App\Models\Rekap8;
use App\Models\Target;
use App\Models\Transaction;
use App\Services\DashboardCache;
use App\Services\DashboardOverview;
use App\Services\XlsxTransactionImporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const CHANNEL_OPTIONS = ['PE', 'PKH', 'EC3', 'DLL'];

    /**
     * Halaman awal aplikasi sebagai landing page presentasi.
     */
    public function landingPage()
    {
        return view('welcome');
    }

    /**
     * Menampilkan form upload data transaksi yang akan diproses ke dashboard.
     */
    public function showUploadPage()
    {
        return view('upload');
    }

    /**
     * Halaman utama dashboard: ringkasan, bulanan, petugas loket, dan transaksi produk.
     */
    public function dashboardOverview(Request $request)
    {
        $pageSection = $request->input('section', 'overview');
        $filters = [
            'section' => $pageSection,
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'channel' => $request->input('channel'),
        ];

        if ($pageSection === 'partners') {
            return $this->transactionProductSummary($request);
        }

        $dashboardData = Cache::remember(DashboardCache::key($filters), now()->addMinutes(10), function () use ($request, $pageSection) {
            // Query utama untuk semua ringkasan transaksi berdasarkan filter tanggal dan channel.
            $transactionQuery = $this->applyDateRangeAndChannelFilters(Transaction::query(), $request);

            $dashboardResponse = [
                'section' => $pageSection,
                'channels' => collect(self::CHANNEL_OPTIONS),
                'dataConnected' => Transaction::exists() || Target::exists() || Rekap::exists() || Rekap8::exists(),
            ];

            if ($pageSection === 'overview') {
                // Ringkasan performa utama: total transaksi, omzet, channel, target, dan data pendukung.
                $overview = app(DashboardOverview::class)->summarizeDashboardMetrics(
                    $request->input('start_date'),
                    $request->input('end_date'),
                    $request->input('channel')
                );
                $summary = $overview['summary'];
                $targetAmount = $this->applyChannelSelection(Target::query(), $request->input('channel'), 'channel')->sum('amount');

                // TARGET 1 berisi target agregat per channel/sub-channel; TARGET 2 berisi rincian mitra.
                // Prioritaskan TARGET 1 agar target bulanan tidak dihitung dua kali saat kedua file di unggah.
                $monthlyTargetBase = $this->applyChannelSelection(Target::query(), $request->input('channel'), 'chanel');
                $monthlyTargetRows = (clone $monthlyTargetBase)->whereNull('nama_mitra_loket');
                $monthlyTarget = (float) ($monthlyTargetRows->exists() ? $monthlyTargetRows : $monthlyTargetBase)->sum('monthly');
                $monthlyAchievement = $overview['monthlySummary']->map(function ($month) use ($monthlyTarget) {
                    $month->target = $monthlyTarget;
                    $month->achievement = $monthlyTarget > 0 ? $month->revenue / $monthlyTarget * 100 : null;

                    return $month;
                });

                $dashboardResponse += [
                    'summary' => $summary,
                    'target' => $targetAmount,
                    'achievement' => $targetAmount > 0 ? $summary->revenue / $targetAmount * 100 : null,
                    'channelSummary' => $overview['channelSummary'],
                    'monthlySummary' => $overview['monthlySummary'],
                    'monthlyAchievement' => $monthlyAchievement,
                    'monthlyTarget' => $monthlyTarget,
                    'yearlySummary' => $overview['yearlySummary'],
                    'targetSummary' => Target::selectRaw('COUNT(*) records, COALESCE(SUM(target_2026),0) target_2026, COALESCE(SUM(weekly),0) weekly')->first(),
                    'targetRows' => Target::orderBy('target_file')->orderBy('chanel')->orderBy('sub_chanel')->orderBy('nama_mitra_loket')->limit(200)->get(),
                    'rekapFiles' => Rekap::selectRaw('rekap_file, COUNT(*) records, COALESCE(SUM(weekly),0) weekly, COALESCE(SUM(year_to_date),0) year_to_date, COALESCE(SUM(target),0) target, COALESCE(SUM(target_2026),0) target_2026, COUNT(DISTINCT chanel) channels, COUNT(DISTINCT sub_chanel) sub_channels, COUNT(DISTINCT nama_mitra_loket) partners')->whereNotNull('rekap_file')->groupBy('rekap_file')->orderBy('rekap_file')->get(),
                    'rekapDetails' => Rekap::whereNotNull('rekap_file')->orderBy('rekap_file')->orderByDesc('weekly')->limit(200)->get()->groupBy('rekap_file'),
                    'rekap8Summary' => Rekap8::selectRaw("COUNT(*) records, COALESCE(SUM(CASE WHEN status = 'AKTIF' THEN 1 ELSE 0 END),0) active, COALESCE(SUM(CASE WHEN status = 'PENSIUN' THEN 1 ELSE 0 END),0) pension, COALESCE(SUM(CASE WHEN status = 'DIPECAT' THEN 1 ELSE 0 END),0) fired, COALESCE(SUM(CASE WHEN status NOT IN ('AKTIF', 'PENSIUN', 'DIPECAT') THEN 1 ELSE 0 END),0) inactive")->first(),
                    'rekap8Rows' => Rekap8::orderByRaw("CASE status WHEN 'AKTIF' THEN 1 WHEN 'PENSIUN' THEN 2 WHEN 'DIPECAT' THEN 3 ELSE 4 END")->orderBy('nama_mitra_loket')->limit(200)->get(),
                    'rekap8Statuses' => Rekap8::whereNotNull('status')->where('status', '!=', '')->distinct()->orderBy('status')->pluck('status'),
                ];
            } elseif ($pageSection === 'monthly') {
                // Data khusus untuk view bulanan: urutan bulan, mitra paling aktif, dan petugas dengan transaksi paling banyak.
                $transactionPeriod = (clone $transactionQuery)->whereNotNull('transaction_date');
                $dashboardResponse += [
                    'monthlySummary' => (clone $transactionPeriod)->selectRaw("strftime('%Y-%m',transaction_date) period, COUNT(*) transactions, SUM(net_amount) revenue")->groupBy('period')->orderBy('period')->get(),
                    'topPartners' => (clone $transactionQuery)
                        ->selectRaw("CASE
                            WHEN UPPER(COALESCE(partner_name, '')) LIKE '%SHOPEE%' THEN 'PT SHOPEE'
                            WHEN UPPER(COALESCE(partner_name, '')) LIKE '%TOKOPEDIA%' THEN 'PT TOKOPEDIA'
                            ELSE 'DLL'
                        END as partner_name, COUNT(*) transactions, SUM(net_amount) revenue")
                        ->groupByRaw("CASE
                            WHEN UPPER(COALESCE(partner_name, '')) LIKE '%SHOPEE%' THEN 'PT SHOPEE'
                            WHEN UPPER(COALESCE(partner_name, '')) LIKE '%TOKOPEDIA%' THEN 'PT TOKOPEDIA'
                            ELSE 'DLL'
                        END")
                        ->orderByDesc('transactions')
                        ->get(),
                    'topEmployees' => (clone $transactionQuery)->whereNotNull('employee_name')->where('employee_name', '!=', '')->selectRaw('employee_name, COUNT(*) transactions, SUM(net_amount) revenue')->groupBy('employee_name')->orderByDesc('transactions')->limit(10)->get(),
                ];
            } else {
                // View petugas loket mengelompokkan transaksi per pegawai dan menampilkan share persentase transaksi.
                $dashboardResponse['loketSummary'] = (clone $transactionQuery)->whereNotNull('employee_name')->where('employee_name', '!=', '')->selectRaw('employee_name, status_loket, keterangan_mitra_loket, COUNT(*) transactions, SUM(net_amount) revenue')->groupBy('employee_name', 'status_loket', 'keterangan_mitra_loket')->orderByDesc('transactions')->orderBy('employee_name')->get();
                $employees = (clone $transactionQuery)->whereNotNull('employee_name')->where('employee_name', '!=', '')->selectRaw('employee_name, COUNT(*) transactions')->groupBy('employee_name')->orderByDesc('transactions')->get();
                $dashboardResponse['employeeTransactionShare'] = $employees->values();
            }

            return $dashboardResponse;
        });

        return view('dashboard', $dashboardData);
    }

    /**
     * Halaman detail produk/mitra berdasarkan transaksi pegawai yang sudah diinput.
     */
    private function transactionProductSummary(Request $request)
    {
        $query = Transaction::query()
            ->select([
                'transaction_date', 'employee_name',
            ])
            ->selectRaw("CASE WHEN channel IN ('EC3', 'PKH', 'PE') THEN channel ELSE 'DLL' END as channel")
            ->selectRaw('SUM(quantity) as quantity, SUM(net_amount) as net_amount')
            ->whereNotNull('employee_name')
            ->where('employee_name', '!=', '')
            ->groupByRaw("transaction_date, CASE WHEN channel IN ('EC3', 'PKH', 'PE') THEN channel ELSE 'DLL' END, employee_name");

        $this->applyDateRangeAndChannelFilters($query, $request);

        return view('dashboard-partners', [
            'channels' => collect(self::CHANNEL_OPTIONS),
            'transactions' => $query
                ->orderByDesc('transaction_date')
                ->orderBy('channel')
                ->orderBy('employee_name')
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    /**
     * Menetapkan filter tanggal dan channel yang berlaku untuk seluruh query dashboard.
     */
    private function applyDateRangeAndChannelFilters(Builder $query, Request $request): Builder
    {
        $query
            ->when($request->filled('start_date'), fn (Builder $query) => $query->where('transaction_date', '>=', $request->input('start_date')))
            ->when($request->filled('end_date'), fn (Builder $query) => $query->where('transaction_date', '<=', $request->input('end_date')));

        return $this->applyChannelSelection($query, $request->input('channel'));
    }

    /**
     * Memfilter query berdasarkan channel aktif. 'DLL' menandakan semua channel selain PE, PKH, EC3.
     */
    private function applyChannelSelection(Builder $query, ?string $channel, string $column = 'channel'): Builder
    {
        return $query->when($channel, function (Builder $query) use ($channel, $column) {
            return $channel === 'DLL'
                ? $query->whereNotIn($column, ['EC3', 'PKH', 'PE'])
                : $query->where($column, $channel);
        });
    }

    /**
     * Halaman hasil target untuk melihat data target yang sudah diimpor.
     */
    public function targetReportPage()
    {
        return view('target-results', [
            'targets' => Target::orderBy('target_file')->orderBy('chanel')->orderBy('sub_chanel')->orderBy('nama_mitra_loket')->get(),
        ]);
    }

    /**
     * Halaman hasil rekap untuk memantau data yang sudah masuk dari file rekap.
     */
    public function rekapReportPage()
    {
        return view('rekap-results', [
            'rekaps' => Rekap::orderBy('rekap_file')->orderBy('chanel')->orderBy('sub_chanel')->orderBy('nama_mitra_loket')->get(),
        ]);
    }

    /**
     * Proses import file transaksi baru ke database aplikasi.
     */
    public function importTransactionFile(Request $request)
    {
        $request->validate(['workbook' => ['required', 'file', 'mimes:csv', 'max:1153434']]);
        $path = $request->file('workbook')->store('imports');
        $count = DB::transaction(fn () => app(XlsxTransactionImporter::class)->importWorkbook(storage_path('app/private/'.$path)), 3);
        if (! $count) {
            return response()->json(['message' => 'Tidak ada transaksi yang dapat diimpor dari file.'], 422);
        }
        DashboardOverview::rebuildDailySummaryCache();
        DashboardCache::forget();

        return response()->json(['redirect' => route('dashboard'), 'message' => "File berhasil diimpor ($count transaksi)."]);
    }

    /**
     * Menghapus data transaksi aktif dan me-reset cache dashboard untuk demo / pengujian ulang.
     */
    public function resetTransactionData()
    {
        Transaction::query()->delete();
        DashboardOverview::rebuildDailySummaryCache();
        DashboardCache::forget();

        return redirect()->route('dashboard')->with('success', 'Data transaksi dihapus.');
    }
}

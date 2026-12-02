<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardOverview
{
    /**
     * Menghitung ringkasan performa harian/bulanan berdasarkan filter aktif.
     */
    public function summarizeDashboardMetrics(?string $startDate, ?string $endDate, ?string $selectedChannel): array
    {
        $query = DB::table('dashboard_daily_summaries');

        if ($startDate) {
            $query->where('transaction_date', '>=', $startDate);
        }
        if ($endDate) {
            $query->where('transaction_date', '<=', $endDate);
        }
        if ($selectedChannel) {
            if ($selectedChannel === 'DLL') {
                $query->whereNotIn('channel', ['EC3', 'PKH', 'PE']);
            } else {
                $query->where('channel', $selectedChannel);
            }
        }

        $totalTransactions = 0;
        $totalRevenue = 0.0;
        $activeChannels = [];
        $channelTotals = [];
        $monthlyTotals = [];
        $yearlyTotals = [];

        foreach ($query->get() as $row) {
            $totalTransactions += (int) $row->transactions;
            $amount = (float) $row->revenue;
            $totalRevenue += $amount;

            $channelName = $row->channel ?: 'Tanpa channel';
            if ($row->channel !== null) {
                $activeChannels[$row->channel] = true;
            }

            $channelTotals[$channelName] ??= ['name' => $channelName, 'transactions' => 0, 'revenue' => 0.0];
            $channelTotals[$channelName]['transactions'] += (int) $row->transactions;
            $channelTotals[$channelName]['revenue'] += $amount;

            if (! $row->transaction_date) {
                continue;
            }

            $date = (string) $row->transaction_date;
            $this->accumulatePeriodTotals($monthlyTotals, substr($date, 0, 7), (int) $row->transactions, $amount);
            $this->accumulatePeriodTotals($yearlyTotals, substr($date, 0, 4), (int) $row->transactions, $amount);
        }

        uasort($channelTotals, fn (array $a, array $b) => $b['revenue'] <=> $a['revenue']);
        ksort($monthlyTotals);
        ksort($yearlyTotals);

        return [
            'summary' => (object) ['transactions' => $totalTransactions, 'revenue' => $totalRevenue, 'channels' => count($activeChannels)],
            'channelSummary' => $this->mapToObjects(array_slice($channelTotals, 0, 10)),
            'monthlySummary' => $this->mapToObjects($monthlyTotals),
            'yearlySummary' => $this->mapToObjects($yearlyTotals),
        ];
    }

    /**
     * Merebuild cache ringkasan harian agar dashboard selalu sinkron setelah import data baru.
     */
    public static function rebuildDailySummaryCache(): void
    {
        DB::table('dashboard_daily_summaries')->delete();
        DB::statement('INSERT INTO dashboard_daily_summaries (transaction_date, channel, transactions, revenue) SELECT transaction_date, channel, COUNT(*), COALESCE(SUM(net_amount), 0) FROM transactions GROUP BY transaction_date, channel');
    }

    /**
     * Menambahkan total transaksi dan omzet per periode (bulan/tahun).
     */
    private function accumulatePeriodTotals(array &$totals, string $period, int $transactions, float $amount): void
    {
        if ($period === '') {
            return;
        }

        $totals[$period] ??= ['period' => $period, 'transactions' => 0, 'revenue' => 0.0];
        $totals[$period]['transactions'] += $transactions;
        $totals[$period]['revenue'] += $amount;
    }

    /**
     * Mengubah array associative menjadi collection object untuk view Blade.
     */
    private function mapToObjects(array $items): Collection
    {
        return collect($items)->map(fn (array $item) => (object) $item)->values();
    }
}

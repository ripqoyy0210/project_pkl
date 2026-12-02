<section class="grid metric-grid">
    <div class="card metric-card metric-card--blue">
        <div class="metric-card__head"><div class="label">Total Transaksi</div><span class="metric-icon">📈</span></div>
        <div class="number">{{ number_format($summary->transactions) }}</div>
    </div>
    <div class="card metric-card metric-card--orange">
        <div class="metric-card__head"><div class="label">Total Omzet</div><span class="metric-icon">Rp</span></div>
        <div class="number">Rp{{ number_format($summary->revenue, 0, ',', '.') }}</div>
    </div>
    <div class="card metric-card metric-card--violet">
        <div class="metric-card__head"><div class="label">Pencapaian Target</div><span class="metric-icon">🎯</span></div>
        <div class="number">{{ $achievement === null ? '-' : number_format($achievement, 1, ',', '.') . '%' }}</div>
    </div>
    <div class="card metric-card metric-card--teal">
        <div class="metric-card__head"><div class="label">Channel Aktif</div><span class="metric-icon">🔹</span></div>
        <div class="number">{{ number_format($summary->channels) }}</div>
    </div>
</section>

<section class="panel">
    <h2>Performa Channel</h2>
    @forelse($channelSummary as $item)
        <div class="row">
            <span>{{ $item->name }} <small class="muted">{{ number_format($item->transactions) }} transaksi</small></span>
            <b>Rp{{ number_format($item->revenue, 0, ',', '.') }}</b>
        </div>
    @empty
        <div class="empty">Belum ada data. Upload file untuk mulai melihat ringkasan.</div>
    @endforelse
</section>

<section class="panel monthly-target-panel">
    <div class="panel-heading">
        <div><span class="section-kicker">Target &amp; realisasi</span><h2>Capaian Target Bulanan</h2></div>
        <span class="panel-badge">Target bulanan</span>
    </div>
    @if($monthlyAchievement->isNotEmpty())
        <div class="monthly-target-table-wrap">
            <table class="monthly-target-table">
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th class="number-cell">Realisasi</th>
                        <th class="number-cell">Target</th>
                        <th class="number-cell">Capaian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($monthlyAchievement->reverse() as $month)
                        <tr>
                            <td><b>{{ \Carbon\Carbon::createFromFormat('Y-m', $month->period)->locale('id')->translatedFormat('F Y') }}</b></td>
                            <td class="number-cell">Rp{{ number_format($month->revenue, 0, ',', '.') }}</td>
                            <td class="number-cell">{{ $month->target > 0 ? 'Rp'.number_format($month->target, 0, ',', '.') : '-' }}</td>
                            <td class="number-cell"><span class="achievement-rate {{ $month->achievement !== null && $month->achievement >= 100 ? 'is-reached' : '' }}">{{ $month->achievement === null ? '-' : number_format($month->achievement, 1, ',', '.') . '%' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="empty">Belum ada realisasi transaksi per bulan.</div>
    @endif
</section>

<section class="two">
    <div class="panel">
        <h2>Grafik Omzet Bulanan</h2>
        <div class="chart-wrap">
            <div class="chart">
                @php($peak = max(1, $monthlySummary->max('revenue')))
                @forelse($monthlySummary as $x)
                    <div class="bar" style="height:{{ max(5, $x->revenue / $peak * 100) }}%" title="{{ $x->period }}: Rp{{ number_format($x->revenue) }}">
                        <span>{{ \Carbon\Carbon::createFromFormat('Y-m', $x->period)->locale('id')->translatedFormat('M') }}</span>
                    </div>
                @empty
                    <div class="empty">Belum ada data bulanan.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="panel">
        <h2>Grafik Omzet Tahunan</h2>
        <div class="chart-wrap">
            <div class="chart">
                @php($peakYear = max(1, $yearlySummary->max('revenue')))
                @forelse($yearlySummary as $x)
                    <div class="bar" style="height:{{ max(5, $x->revenue / $peakYear * 100) }}%" title="{{ $x->period }}: Rp{{ number_format($x->revenue) }}">
                        <span>{{ $x->period }}</span>
                    </div>
                @empty
                    <div class="empty">Belum ada data tahunan.</div>
                @endforelse
            </div>
        </div>
    </div>
</section>

@php($totalEmployeeTransactions = max(1, $employeeTransactionShare->sum('transactions')))
@php($colors = ['#2563eb', '#16a34a', '#f59e0b', '#9333ea', '#ef4444', '#64748b'])
@php($progress = 0)
@php($segments = [])
@foreach($employeeTransactionShare as $index => $employee)
    @php($end = $progress + ($employee->transactions / $totalEmployeeTransactions) * 100)
    @php($segments[] = $colors[$index % count($colors)] . ' ' . $progress . '% ' . $end . '%')
    @php($progress = $end)
@endforeach

<section class="panel employee-share">
    <h2>Transaksi per Petugas</h2>
    <div class="employee-share__content">
        <div class="donut" role="img" aria-label="Persentase transaksi seluruh petugas" style="background:conic-gradient({{ implode(', ', $segments) }})">
            <div class="donut__center">
                {{ number_format($employeeTransactionShare->sum('transactions')) }}
                <small>transaksi</small>
            </div>
        </div>
        <div class="donut-legend">
            @foreach($employeeTransactionShare as $index => $employee)
                <div class="row">
                    <span><i class="legend-color" style="background:{{ $colors[$index % count($colors)] }}"></i>{{ $employee->employee_name }}</span>
                    <b>{{ number_format(($employee->transactions / $totalEmployeeTransactions) * 100, 4, ',', '.') }}%</b>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="panel">
    <h2>Petugas Loket</h2>
    @forelse($loketSummary as $item)
        <div class="row">
            <span>
                <b>{{ $item->employee_name }}</b><br>
                <small class="muted">Kantor Pos KC KEDIRI | Status: {{ $item->status_loket ?? 'Belum ditentukan' }} | Keterangan: {{ $item->keterangan_mitra_loket ?? '-' }}</small>
            </span>
            <span style="display:flex;align-items:center;gap:16px;white-space:nowrap">
                <b>{{ number_format($item->transactions) }} - Rp{{ number_format($item->revenue, 0, ',', '.') }}</b>
            </span>
        </div>
    @empty
        <div class="empty">Belum ada data petugas loket.</div>
    @endforelse
</section>

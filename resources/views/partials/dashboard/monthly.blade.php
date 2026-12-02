<section class="panel">
    <h2>Bulanan</h2>
    @forelse($monthlySummary->reverse() as $row)
        <div class="row">
            <span><b>{{ $row->period }}</b></span>
            <span>{{ number_format($row->transactions) }} - Rp{{ number_format($row->revenue, 0, ',', '.') }}</span>
        </div>
    @empty
        <div class="empty">Belum ada transaksi bertanggal.</div>
    @endforelse
</section>

<section class="two">
    <div class="panel">
        <h2>Mitra dengan Transaksi Terbanyak</h2>
        @forelse($topPartners as $partner)
            <div class="row">
                <span>{{ $partner->partner_name }}</span>
                <b>{{ number_format($partner->transactions) }} transaksi</b>
            </div>
        @empty
            <div class="empty">Belum ada data mitra.</div>
        @endforelse
    </div>

    <div class="panel">
        <h2>Petugas Entri Terbanyak</h2>
        @forelse($topEmployees as $employee)
            <div class="row">
                <span>{{ $employee->employee_name }}</span>
                <b>{{ number_format($employee->transactions) }} transaksi</b>
            </div>
        @empty
            <div class="empty">Belum ada data petugas.</div>
        @endforelse
    </div>
</section>

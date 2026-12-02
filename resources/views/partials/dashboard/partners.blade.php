<section class="panel">
    <h2>Transaksi Produk</h2>
    @forelse($transactions as $item)
        <div class="row">
            <span><b>{{ $item->employee_name }}</b><br><small class="muted">Channel: {{ $item->channel }} | Tanggal: {{ $item->transaction_date }}</small></span>
            <span><b>{{ number_format($item->quantity) }} item</b><br><small class="muted">Rp{{ number_format($item->net_amount, 0, ',', '.') }}</small></span>
        </div>
    @empty
        <div class="empty">Belum ada data transaksi produk.</div>
    @endforelse
</section>

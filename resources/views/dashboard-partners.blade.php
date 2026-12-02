<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Transaksi Produk | Dashboard Ritel</title>
    <link rel="stylesheet" href="{{ asset('css/modern.css') }}">
    <style>
        body{margin:0;background:#f5f7fb;color:#182b4d;font:14px Inter,Arial,sans-serif}.page{max-width:1280px;margin:auto;padding:24px 20px}.top{position:relative;overflow:hidden;display:flex;justify-content:space-between;gap:16px;align-items:center;margin-bottom:20px;padding:24px;border-radius:16px;background:linear-gradient(120deg,#102a55,#1f5ec9);box-shadow:0 12px 28px #163d7a2b}.top::after{content:"";position:absolute;width:240px;height:240px;right:-85px;top:-145px;border:38px solid #ffffff18;border-radius:50%}.top>div,.top>a{position:relative;z-index:1}.top h1{margin:4px 0;color:#fff;font-size:25px;letter-spacing:-.025em}.top .muted{color:#dbe9ff}.top p{margin:5px 0 0}.back-dashboard,.button{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:10px 15px;border-radius:10px;border:1px solid #ffffff42;background:#fff;color:#1552b9;text-decoration:none;font-weight:800;box-shadow:0 7px 15px #0a2c621f;cursor:pointer;transition:.18s ease}.back-dashboard:hover{background:#edf4ff;transform:translateY(-1px)}.panel{background:#fff;border-radius:14px;padding:18px;box-shadow:0 3px 16px #11213b12}.filters{display:flex;gap:10px;flex-wrap:wrap;margin:4px 0 16px;padding:14px;border:1px solid #dbe5f4;background:#fbfdff}.filters label{display:grid;gap:5px;color:#385679;font-size:12px;font-weight:700}.filters input,.filters select{padding:9px;border:1px solid #bfcfe5;border-radius:7px;color:#17345c;background:#fff}.filters .button{border:0;background:#2563eb;color:#fff;box-shadow:0 5px 12px #2563eb2b}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:950px}th,td{padding:12px;text-align:left;border-bottom:1px solid #dfe8f4;color:#29486f}th{background:#f3f7fd;color:#23476f;font-size:12px;font-weight:800;white-space:nowrap}td.number{text-align:right;font-variant-numeric:tabular-nums}.muted{color:#587493}        .pagination{display:flex;justify-content:space-between;gap:12px;align-items:center;margin-top:18px}.pagination a{display:inline-flex;align-items:center;gap:7px;padding:10px 14px;border-radius:8px;background:#e8eefb;color:#1b55ae;text-decoration:none;font-weight:bold}.pagination a:hover{background:#d9e6ff}.pagination svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}@media(max-width:700px){.top{display:block}.back-dashboard{margin-top:16px}.pagination{align-items:stretch;flex-direction:column}.pagination>span:last-child{display:flex;justify-content:space-between;gap:8px}}
    </style>
</head>
<body>
    <div class="dashboard-shell" data-dashboard-shell>
        @include('partials.dashboard.sidebar', ['activeSection' => 'partners'])

        <main class="page dashboard-content">
            <header class="top">
                <div>
                    <p class="muted">Dashboard Penjualan</p>
                    <h1>Transaksi Produk</h1>
                    <p class="muted">Rekap transaksi per tanggal, jenis produk, dan petugas loket. Setiap halaman berisi 25 data.</p>
                </div>
            </header>

            <section class="panel">
                <form class="filters" method="get" action="{{ route('dashboard') }}">
                    <input type="hidden" name="section" value="partners">
                    <label>Mulai<input type="date" name="start_date" value="{{ request('start_date') }}"></label>
                    <label>Sampai<input type="date" name="end_date" value="{{ request('end_date') }}"></label>
                    <label>Jenis Produk 1<select name="channel"><option value="">Semua jenis produk 1</option>@foreach($channels as $channel)<option value="{{ $channel }}" @selected(request('channel') === $channel)>{{ $channel }}</option>@endforeach</select></label>
                    <button class="button">Terapkan Filter</button>
                </form>

                <div class="table-wrap">
                    <table>
                        <thead><tr><th>No.</th><th>Tanggal Transaksi</th><th>Jenis Produk</th><th>Petugas Loket</th><th class="number">Jumlah Transaksi</th><th class="number">Omzet</th></tr></thead>
                        <tbody>
                        @forelse($transactions as $transaction)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $transaction->transaction_date?->format('d M Y') ?? '-' }}</td>
                                <td>{{ $transaction->channel ?? '-' }}</td>
                                <td>{{ $transaction->employee_name }}</td>
                                <td class="number">{{ number_format($transaction->quantity) }}</td>
                                <td class="number">Rp{{ number_format($transaction->net_amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="muted">Belum ada transaksi yang diinput petugas loket.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if($transactions->hasPages())
                    <nav class="pagination" aria-label="Navigasi halaman data">
                        <span class="muted">25 data per halaman</span>
                        <span>
                            @if($transactions->previousPageUrl())
                                <a href="{{ $transactions->previousPageUrl() }}" aria-label="Halaman sebelumnya">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                                    Sebelumnya
                                </a>
                            @endif
                            @if($transactions->nextPageUrl())
                                <a href="{{ $transactions->nextPageUrl() }}" aria-label="Halaman berikutnya">
                                    Berikutnya
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                                </a>
                            @endif
                        </span>
                    </nav>
                @endif
            </section>
        </main>
    </div>
</body>
</html>

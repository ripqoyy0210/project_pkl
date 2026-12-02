<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Ritel</title>
    <link rel="stylesheet" href="{{ asset('css/modern.css') }}">
    <style>
        :root { --navy:#11213b; --blue:#2563eb; --bg:#f5f7fb; --muted:#64748b; --green:#16a34a; }
        * { box-sizing: border-box; }
        body { margin:0; background:var(--bg); font:14px Arial; color:var(--navy); }
        header { background:var(--navy); color:#fff; padding:22px max(20px, calc((100% - 1180px)/2)); display:flex; justify-content:space-between; align-items:center; gap:16px; }
        h1,h2,h3 { margin:0; }
        header p { margin:5px 0 0; opacity:.75; }
        main { max-width:1180px; margin:24px auto; padding:0 20px; }
        .nav,.filters { display:flex; gap:8px; flex-wrap:wrap; }
        .nav { margin-bottom:18px; }
        .nav a,.button { padding:10px 14px; border:0; border-radius:8px; background:#e8eefb; color:#26436e; text-decoration:none; font-weight:bold; cursor:pointer; }
        .nav a.active,.button { background:var(--blue); color:#fff; }
        .filters,.panel,.card { background:#fff; border-radius:14px; box-shadow:0 3px 16px #11213b12; }
        .filters { padding:15px; }
        .filters label { display:grid; gap:5px; color:var(--muted); font-size:12px; }
        input,select { border:1px solid #cbd5e1; border-radius:7px; padding:9px; }
        .grid { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin:18px 0; }
        .two { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-top:18px; }
        .card,.panel { padding:18px; }
        .label,.muted { color:var(--muted); }
        .number { font-size:25px; font-weight:bold; margin-top:8px; }
        .row { display:flex; justify-content:space-between; gap:16px; padding:12px 0; border-bottom:1px solid #e8edf5; }
        .row:last-child { border:0; }
        .empty { padding:24px; color:var(--muted); text-align:center; }
        .notice { padding:12px; background:#ecfdf5; color:#166534; border-radius:9px; margin-bottom:16px; }
        .chart { height:200px; display:flex; align-items:end; gap:8px; border-bottom:1px solid #cbd5e1; padding:8px 0; }
        .bar { flex:1; min-width:18px; background:linear-gradient(#60a5fa,#2563eb); border-radius:5px 5px 0 0; position:relative; }
        .bar span { position:absolute; bottom:-28px; width:100%; font-size:10px; text-align:center; color:var(--muted); white-space:nowrap; overflow:hidden; }
        .chart-wrap { padding-bottom:28px; }
        .employee-share { margin-bottom:18px; }
        .employee-share__content { display:grid; grid-template-columns:190px minmax(0,1fr); align-items:center; gap:24px; margin-top:16px; }
        .donut { width:180px; height:180px; border-radius:50%; display:grid; place-items:center; flex:0 0 180px; }
        .donut__center { width:116px; height:116px; border-radius:50%; background:#fff; display:grid; place-items:center; text-align:center; padding:12px; font-weight:bold; }
        .donut__center small { display:block; color:var(--muted); font-weight:normal; margin-top:4px; }
        .donut-legend { min-width:0; max-height:220px; overflow-y:auto; padding-right:8px; }
        .donut-legend .row { align-items:center; min-height:34px; padding:7px 0; }
        .donut-legend .row span { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .legend-color { width:10px; height:10px; border-radius:50%; display:inline-block; margin-right:8px; flex:0 0 10px; }
        @media(max-width:700px){ .grid,.two { grid-template-columns:repeat(2,1fr);} header { display:block; } .two { grid-template-columns:1fr; } .employee-share__content { grid-template-columns:1fr; justify-items:center; } .donut-legend { width:100%; max-height:240px; } }
    </style>
</head>
<body class="dashboard-page">
    @include('partials.dashboard.header')

    <main>
        <div class="nav">
            <a href="{{ route('welcome') }}">&larr; Kembali ke Halaman Awal</a>
        </div>

        <section class="dashboard-welcome">
            <div>
                <span class="eyebrow">Pusat pemantauan ritel</span>
                <h2>Ringkasan performa ritel</h2>
                <p>Pantau penjualan, target, channel, dan operasional dari satu tempat.</p>
            </div>
            <div class="period-chip">{{ now()->locale('id')->translatedFormat('d M Y') }}</div>
        </section>

        @if(session('success'))
            <div class="notice">{{ session('success') }}</div>
        @endif

        <div class="nav primary-nav">
            <a class="{{ $section === 'overview' ? 'active' : '' }}" href="{{ route('dashboard') }}">Ringkasan</a>
            <a class="{{ $section === 'monthly' ? 'active' : '' }}" href="{{ route('dashboard', ['section' => 'monthly']) }}">Bulanan</a>
            <a class="{{ $section === 'partners' ? 'active' : '' }}" href="{{ route('dashboard', ['section' => 'partners']) }}">Transaksi Produk</a>
            <a class="{{ $section === 'loket' ? 'active' : '' }}" href="{{ route('dashboard', ['section' => 'loket']) }}">Petugas Loket</a>
        </div>

        @include('partials.dashboard.quick-actions')
        @include('partials.dashboard.filters')

        @switch($section)
            @case('monthly')
                @include('partials.dashboard.monthly')
                @break
            @case('partners')
                @include('partials.dashboard.partners')
                @break
            @case('loket')
                @include('partials.dashboard.loket')
                @break
            @default
                @include('partials.dashboard.overview')
        @endswitch
    </main>
</body>
</html>

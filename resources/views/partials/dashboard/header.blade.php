<header class="dashboard-header">
    <div class="header-content">
        <div class="brand-lockup">
            <img class="danantara-logo" src="{{ asset('images/logo-danantara-indonesia.svg') }}" alt="Danantara Indonesia">
            <span class="brand-mark user-icon" aria-hidden="true">👤</span>
            <div>
                <span class="brand-name">POS RITEL</span>
                <div class="title-row">
                    <h1>Dashboard Performa</h1>
                    <span class="header-status">
                        <span class="status-dot {{ $dataConnected ? 'is-connected' : 'is-disconnected' }}"></span>
                        {{ $dataConnected ? 'Data terhubung' : 'Data belum terhubung' }}
                    </span>
                </div>
                <p>Ringkasan transaksi, mitra, dan performa operasional.</p>
            </div>
        </div>
        <img class="pos-logo" src="{{ asset('images/logo-pos-indonesia.webp') }}" alt="Pos Indonesia">
    </div>
</header>

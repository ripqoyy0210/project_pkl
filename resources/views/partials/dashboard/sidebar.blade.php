<aside class="dashboard-sidebar" aria-label="Navigasi dashboard">
    <div class="dashboard-sidebar__head">
        <a class="dashboard-sidebar__brand" href="{{ route('dashboard') }}" aria-label="POS Ritel - Ringkasan">
            <span class="dashboard-sidebar__brand-mark" aria-hidden="true">P</span>
            <span class="dashboard-sidebar__label">
                <strong>POS RITEL</strong>
                <small>Pusat pemantauan</small>
            </span>
        </a>
        <button class="dashboard-sidebar__toggle" type="button" data-sidebar-toggle aria-expanded="true" aria-controls="dashboard-sidebar-nav" aria-label="Perkecil menu" title="Perkecil menu">
            <span aria-hidden="true">‹</span>
        </button>
    </div>

    <nav class="dashboard-sidebar__nav" id="dashboard-sidebar-nav" aria-label="Menu utama">
        <a class="dashboard-sidebar__link {{ $activeSection === 'overview' ? 'is-active' : '' }}" href="{{ route('dashboard') }}" aria-label="Ringkasan" title="Ringkasan" @if($activeSection === 'overview') aria-current="page" @endif>
            <span class="dashboard-sidebar__icon" aria-hidden="true">R</span>
            <span class="dashboard-sidebar__label">Ringkasan</span>
        </a>
        <a class="dashboard-sidebar__link {{ $activeSection === 'monthly' ? 'is-active' : '' }}" href="{{ route('dashboard', ['section' => 'monthly']) }}" aria-label="Bulanan" title="Bulanan" @if($activeSection === 'monthly') aria-current="page" @endif>
            <span class="dashboard-sidebar__icon" aria-hidden="true">B</span>
            <span class="dashboard-sidebar__label">Bulanan</span>
        </a>
        <a class="dashboard-sidebar__link {{ $activeSection === 'partners' ? 'is-active' : '' }}" href="{{ route('dashboard', ['section' => 'partners']) }}" aria-label="Transaksi Produk" title="Transaksi Produk" @if($activeSection === 'partners') aria-current="page" @endif>
            <span class="dashboard-sidebar__icon" aria-hidden="true">T</span>
            <span class="dashboard-sidebar__label">Transaksi Produk</span>
        </a>
        <a class="dashboard-sidebar__link {{ $activeSection === 'loket' ? 'is-active' : '' }}" href="{{ route('dashboard', ['section' => 'loket']) }}" aria-label="Petugas Loket" title="Petugas Loket" @if($activeSection === 'loket') aria-current="page" @endif>
            <span class="dashboard-sidebar__icon" aria-hidden="true">L</span>
            <span class="dashboard-sidebar__label">Petugas Loket</span>
        </a>
    </nav>

    <div class="dashboard-sidebar__footer">
        <a class="dashboard-sidebar__link" href="{{ route('welcome') }}" aria-label="Kembali ke Halaman Awal" title="Kembali ke Halaman Awal">
            <span class="dashboard-sidebar__icon" aria-hidden="true">←</span>
            <span class="dashboard-sidebar__label">Halaman Awal</span>
        </a>
    </div>

    <div class="dashboard-sidebar__resizer" data-sidebar-resizer role="separator" aria-orientation="vertical" aria-label="Ubah lebar navigasi" aria-valuemin="210" aria-valuemax="360" aria-valuenow="260" tabindex="0" title="Seret untuk mengubah lebar"></div>
</aside>

<script>
(() => {
    const shell = document.querySelector('[data-dashboard-shell]');
    const sidebar = shell?.querySelector('.dashboard-sidebar');
    const toggle = shell?.querySelector('[data-sidebar-toggle]');
    const resizer = shell?.querySelector('[data-sidebar-resizer]');
    if (!shell || !sidebar || !toggle || !resizer) return;

    const storageKey = 'ritel-dashboard-sidebar';
    const minWidth = 210;
    const maxWidth = 360;
    let width = 260;
    let dragging = false;

    try {
        const saved = JSON.parse(window.localStorage.getItem(storageKey) || '{}');
        if (saved && typeof saved === 'object') {
            if (Number.isFinite(saved.width)) width = Math.min(maxWidth, Math.max(minWidth, saved.width));
            if (saved.collapsed) shell.classList.add('is-collapsed');
        }
    } catch (error) {
        console.warn('Preferensi sidebar tidak dapat dibaca.', error);
    }

    const savePreferences = () => {
        try {
            window.localStorage.setItem(storageKey, JSON.stringify({
                width,
                collapsed: shell.classList.contains('is-collapsed'),
            }));
        } catch (error) {
            console.warn('Preferensi sidebar tidak dapat disimpan.', error);
        }
    };

    const applyWidth = (nextWidth) => {
        width = Math.min(maxWidth, Math.max(minWidth, nextWidth));
        shell.style.setProperty('--dashboard-sidebar-width', `${width}px`);
        resizer.setAttribute('aria-valuenow', String(width));
    };

    const updateToggle = () => {
        const collapsed = shell.classList.contains('is-collapsed');
        toggle.setAttribute('aria-expanded', String(!collapsed));
        toggle.setAttribute('aria-label', collapsed ? 'Perbesar menu' : 'Perkecil menu');
        toggle.title = collapsed ? 'Perbesar menu' : 'Perkecil menu';
        toggle.querySelector('span').textContent = collapsed ? '›' : '‹';
    };

    applyWidth(width);
    updateToggle();

    toggle.addEventListener('click', () => {
        shell.classList.toggle('is-collapsed');
        updateToggle();
        savePreferences();
    });

    resizer.addEventListener('pointerdown', (event) => {
        if (shell.classList.contains('is-collapsed')) return;
        dragging = true;
        resizer.setPointerCapture(event.pointerId);
        event.preventDefault();
    });

    resizer.addEventListener('pointermove', (event) => {
        if (dragging) applyWidth(event.clientX - sidebar.getBoundingClientRect().left);
    });

    const stopResizing = () => {
        if (!dragging) return;
        dragging = false;
        savePreferences();
    };

    resizer.addEventListener('pointerup', stopResizing);
    resizer.addEventListener('pointercancel', stopResizing);

    resizer.addEventListener('keydown', (event) => {
        if (shell.classList.contains('is-collapsed')) return;
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            applyWidth(width + (event.key === 'ArrowRight' ? 16 : -16));
            savePreferences();
        }
    });
})();
</script>

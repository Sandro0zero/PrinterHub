(() => {
    const menuToggle = document.querySelector('[data-menu-toggle]');
    const sidebar = document.querySelector('.sidebar');
    if (menuToggle && sidebar) {
        const setMenuOpen = (isOpen) => {
            sidebar.classList.toggle('menu-open', isOpen);
            document.documentElement.classList.toggle('menu-lock', isOpen);
            menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            menuToggle.setAttribute('aria-label', isOpen ? 'Tutup menu' : 'Buka menu');
        };
        menuToggle.addEventListener('click', () => {
            const isOpen = !sidebar.classList.contains('menu-open');
            setMenuOpen(isOpen);
        });
        document.querySelectorAll('[data-menu-backdrop]').forEach((el) => el.addEventListener('click', () => setMenuOpen(false)));
        document.querySelectorAll('#main-navigation a').forEach((link) => link.addEventListener('click', () => setMenuOpen(false)));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') setMenuOpen(false);
        });
    }

    const storageKey = 'printerhub-theme';
    const toggle = document.querySelector('[data-theme-toggle]');
    if (!toggle) return;

    const refreshLabel = () => {
        const dark = document.documentElement.dataset.theme === 'dark';
        toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
        toggle.querySelector('[data-theme-label]').textContent = dark ? 'Mode terang' : 'Mode gelap';
    };

    refreshLabel();
    toggle.addEventListener('click', () => {
        const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = next;
        try { localStorage.setItem(storageKey, next); } catch (_) {}
        refreshLabel();
    });
})();

// Pengalih tampilan daftar printer (grid/tabel). Hanya aktif jika tombolnya ada di halaman.
(() => {
    const buttons = document.querySelectorAll('.view-btn');
    if (!buttons.length) return;
    const root = document.documentElement;
    const sync = () => {
        const current = root.dataset.printerView === 'table' ? 'table' : 'grid';
        buttons.forEach((b) => b.setAttribute('aria-pressed', b.dataset.view === current ? 'true' : 'false'));
    };
    buttons.forEach((b) => b.addEventListener('click', () => {
        root.dataset.printerView = b.dataset.view;
        try { localStorage.setItem('printerhub-printer-view', b.dataset.view); } catch (_) {}
        sync();
    }));
    sync();
})();

// Tanggal hari ini di topbar dan pintasan "/" untuk fokus ke pencarian.
(() => {
    const today = document.querySelector('[data-today]');
    if (today) {
        try {
            today.textContent = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        } catch (_) {}
    }
    const search = document.querySelector('[data-global-search]');
    if (!search) return;
    document.addEventListener('keydown', (event) => {
        if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) return;
        const tag = (event.target.tagName || '').toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || event.target.isContentEditable) return;
        event.preventDefault();
        search.focus();
    });
})();


// Angka KPI naik dari 0 ke nilai akhir. Dilewati jika pengguna memilih mengurangi gerakan.
(() => {
    const items = document.querySelectorAll('[data-countup]');
    if (!items.length || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    items.forEach((el) => {
        const target = Number(el.dataset.countup);
        if (!Number.isFinite(target) || target <= 0) return;
        const start = performance.now();
        const duration = 700;
        const tick = (now) => {
            const progress = Math.min(1, (now - start) / duration);
            el.textContent = Math.round(target * (1 - Math.pow(1 - progress, 3))).toLocaleString('en-US');
            if (progress < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });
})();

// Tooltip grafik pemakaian: tanggal, jumlah halaman, dan selisih dari hari sebelumnya.
(() => {
    const chart = document.querySelector('[data-dx-chart]');
    const tip = chart?.querySelector('[data-dx-tooltip]');
    if (!chart || !tip) return;
    const fmt = (n) => Number(n).toLocaleString('en-US');
    const el = (tag, text, cls) => {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        node.textContent = text;
        return node;
    };
    let active = null;

    const hide = () => {
        tip.classList.remove('is-visible');
        tip.setAttribute('aria-hidden', 'true');
        active?.classList.remove('is-hover');
        active = null;
    };

    const show = (bar) => {
        if (active !== bar) {
            active?.classList.remove('is-hover');
            bar.classList.add('is-hover');
            active = bar;
        }

        const { date, value, prev } = bar.dataset;
        const strong = el('strong', fmt(value));
        strong.append(' ', el('span', 'halaman', 'unit'));
        tip.replaceChildren(el('small', date), strong);
        if (prev !== '' && Number(prev) > 0) {
            const change = Math.round((Number(value) - Number(prev)) / Number(prev) * 100);
            const up = change >= 0;
            tip.append(el('span', (up ? '▲ ' : '▼ ') + Math.abs(change) + '% dari hari sebelumnya', 'delta ' + (up ? 'up' : 'down')));
        }

        const wrap = chart.getBoundingClientRect();
        const rect = (bar.querySelector('.dx-bar-rect') || bar).getBoundingClientRect();
        const half = tip.offsetWidth / 2;
        const left = Math.min(Math.max(rect.left - wrap.left + rect.width / 2, half + 4), wrap.width - half - 4);
        tip.style.left = left + 'px';
        tip.style.top = Math.max(rect.top - wrap.top - 10, tip.offsetHeight + 4) + 'px';
        tip.classList.add('is-visible');
        tip.setAttribute('aria-hidden', 'false');
    };

    chart.addEventListener('pointerover', (event) => {
        const bar = event.target.closest('.dx-bar');
        if (bar) show(bar);
    });
    // Layar sentuh: tooltip bertahan sampai pengguna mengetuk di luar batang.
    chart.addEventListener('pointerleave', (event) => { if (event.pointerType !== 'touch') hide(); });
    document.addEventListener('pointerdown', (event) => { if (!event.target.closest('.dx-bar')) hide(); });
})();

// Tombol "Salin IP": salin teks dari atribut data-copy dan beri umpan balik singkat.
(() => {
    const buttons = document.querySelectorAll('[data-copy]');
    if (!buttons.length) return;
    const copy = async (text) => {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);
            return;
        }
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        const ok = document.execCommand('copy');
        area.remove();
        if (!ok) throw new Error('copy failed');
    };
    buttons.forEach((button) => {
        const original = button.textContent;
        button.addEventListener('click', async () => {
            let label = 'Tersalin';
            try { await copy(button.dataset.copy); } catch (_) { label = 'Gagal menyalin'; }
            button.textContent = label;
            clearTimeout(button._copyTimer);
            button._copyTimer = setTimeout(() => { button.textContent = original; }, 1500);
        });
    });
})();

// Menu "Ekspor billing": tutup saat mengetuk di luar menu, menekan Escape, atau memilih salah satu pilihan.
(() => {
    const menu = document.querySelector('[data-export-menu]');
    if (!menu) return;
    document.addEventListener('pointerdown', (event) => { if (menu.open && !menu.contains(event.target)) menu.open = false; });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) { menu.open = false; menu.querySelector('summary')?.focus(); }
    });
    menu.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => { menu.open = false; }));
})();
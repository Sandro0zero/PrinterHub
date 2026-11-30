<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'Printer Hub')</title>
    <script>
        (() => {
            let theme = null;
            try { theme = localStorage.getItem('printerhub-theme'); } catch (_) {}
            if (theme !== 'light' && theme !== 'dark') {
                theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.dataset.theme = theme;
            try {
                const view = localStorage.getItem('printerhub-printer-view');
                if (view === 'table' || view === 'grid') document.documentElement.dataset.printerView = view;
            } catch (_) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400..800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
</head>
<body>
@auth
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-head">
            <a class="sidebar-brand" href="{{ route('home') }}">
                <span class="brand-mark">PH</span><span>Printer Hub<span class="brand-caption">MONITORING SYSTEM</span></span>
            </a>
        </div>
        <div class="side-section">WORKSPACE</div>
        <nav class="side-nav" id="main-navigation" aria-label="Navigasi utama">
            @if (auth()->user()->isTeknisi())
                <a class="side-link {{ request()->routeIs('teknisi.dashboard') ? 'active' : '' }}" href="{{ route('teknisi.dashboard') }}"><span class="nav-icon"><x-icon name="dashboard" :size="18" /></span>Dashboard</a>
            @else
                <a class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="nav-icon"><x-icon name="dashboard" :size="18" /></span>Ringkasan</a>
            @endif
            <a class="side-link {{ request()->routeIs('printers.attention') ? 'active' : '' }}" href="{{ route('printers.attention') }}"><span class="nav-icon"><x-icon name="activity" :size="18" /></span>Perlu ditangani</a>
            <a class="side-link {{ request()->routeIs('printers.index', 'printers.show', 'printers.usage.export') ? 'active' : '' }}" href="{{ route('printers.index') }}"><span class="nav-icon"><x-icon name="printer" :size="18" /></span>Printer</a>
            @if (auth()->user()->isTeknisi())
                <a class="side-link {{ request()->routeIs('teknisi.sites') ? 'active' : '' }}" href="{{ route('teknisi.sites') }}"><span class="nav-icon"><x-icon name="site" :size="18" /></span>Site</a>
                <a class="side-link {{ request()->routeIs('teknisi.reports') ? 'active' : '' }}" href="{{ route('teknisi.reports') }}"><span class="nav-icon"><x-icon name="report" :size="18" /></span>Laporan</a>
            @endif
            @if (auth()->user()->isAdmin())
                <span class="side-section">ADMINISTRASI</span>
                <a class="side-link {{ request()->routeIs('admin.sites.*') ? 'active' : '' }}" href="{{ route('admin.sites.index') }}"><span class="nav-icon"><x-icon name="site" :size="18" /></span>Sites</a>
                <a class="side-link {{ request()->routeIs('admin.agents.*') ? 'active' : '' }}" href="{{ route('admin.agents.index') }}"><span class="nav-icon"><x-icon name="plug" :size="18" /></span>Agent</a>
                <a class="side-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><span class="nav-icon"><x-icon name="users" :size="18" /></span>Pengguna</a>
            @endif
            <span class="side-section">AKUN</span>
            @if (auth()->user()->isTeknisi())
                <a class="side-link {{ request()->routeIs('teknisi.profile') ? 'active' : '' }}" href="{{ route('teknisi.profile') }}"><span class="nav-icon"><x-icon name="user" :size="18" /></span>Profil</a>
            @endif
            <a class="side-link {{ request()->routeIs('account.password.*') ? 'active' : '' }}" href="{{ route('account.password.edit') }}"><span class="nav-icon"><x-icon name="key" :size="18" /></span>Kata sandi</a>
        </nav>
        <div class="side-bottom">
            <div class="side-user">
                <span class="user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="side-user-meta"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role }}</small></span>
                <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit" class="side-logout" title="Keluar" aria-label="Keluar"><x-icon name="logout" :size="16" /></button></form>
            </div>
            <p class="side-caption">Printer Hub &middot; Dashboard operasional</p>
        </div>
    </aside>
    <button type="button" class="menu-backdrop" aria-label="Tutup menu" data-menu-backdrop></button>
    <button type="button" class="drawer-close" aria-label="Tutup menu" data-menu-backdrop>&times;</button>
    <div class="main-column">
        <header class="topbar">
            <button type="button" class="mobile-menu-toggle" aria-label="Buka menu" aria-expanded="false" aria-controls="main-navigation" data-menu-toggle><span></span><span></span><span></span></button>
            <a class="tb-brand" href="{{ route('home') }}"><span class="brand-mark">PH</span><b>Printer Hub</b></a>
            <div class="topbar-context tb-crumbs">
                <span class="tb-path">PRINTER HUB<i aria-hidden="true">/</i><b>@yield('eyebrow', 'RINGKASAN')</b></span>
                <small data-today>{{ now()->format('d M Y') }}</small>
            </div>
            <span class="topbar-spacer"></span>
            <button type="button" class="theme-toggle tb-icon-btn" data-theme-toggle aria-label="Ganti tema" title="Ganti tema" aria-pressed="false"><span data-theme-icon aria-hidden="true"><x-icon name="moon" :size="16" class="icon-moon" /><x-icon name="sun" :size="16" class="icon-sun" /></span><span class="theme-label" data-theme-label>Mode gelap</span></button>
            <div class="user-pill tb-user"><span class="user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span class="user-meta"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role }}</small></span></div>
            <form method="POST" action="{{ route('logout') }}" class="tb-logout">@csrf <button type="submit">Keluar</button></form>
        </header>
        <main>
            @if (session('status')) <div class="alert">{{ session('status') }}</div> @endif
            @yield('content')
        </main>
    </div>
    <nav class="mobile-bottom-nav" aria-label="Navigasi cepat">
        @if (auth()->user()->isTeknisi())
            <a class="mbn-link {{ request()->routeIs('teknisi.dashboard') ? 'active' : '' }}" href="{{ route('teknisi.dashboard') }}">
                <span class="mbn-icon"><x-icon name="dashboard" :size="20" /></span>
                <span>Dashboard</span>
            </a>
            <a class="mbn-link {{ request()->routeIs('printers.attention') ? 'active' : '' }}" href="{{ route('printers.attention') }}">
                <span class="mbn-icon"><x-icon name="activity" :size="20" /></span>
                <span>Prioritas</span>
            </a>
        @else
            <a class="mbn-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <span class="mbn-icon"><x-icon name="dashboard" :size="20" /></span>
                <span>Ringkasan</span>
            </a>
        @endif
        <a class="mbn-link {{ request()->routeIs('printers.index', 'printers.show', 'printers.usage.export') ? 'active' : '' }}" href="{{ route('printers.index') }}">
            <span class="mbn-icon"><x-icon name="printer" :size="20" /></span>
            <span>Printer</span>
        </a>
        @if (auth()->user()->isAdmin())
            <a class="mbn-link {{ request()->routeIs('admin.sites.*') ? 'active' : '' }}" href="{{ route('admin.sites.index') }}">
                <span class="mbn-icon"><x-icon name="site" :size="20" /></span>
                <span>Sites</span>
            </a>
            <a class="mbn-link {{ request()->routeIs('admin.agents.*') ? 'active' : '' }}" href="{{ route('admin.agents.index') }}">
                <span class="mbn-icon"><x-icon name="plug" :size="20" /></span>
                <span>Agent</span>
            </a>
            <a class="mbn-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                <span class="mbn-icon"><x-icon name="users" :size="20" /></span>
                <span>Pengguna</span>
            </a>
        @else
            <a class="mbn-link {{ request()->routeIs('teknisi.sites') ? 'active' : '' }}" href="{{ route('teknisi.sites') }}">
                <span class="mbn-icon"><x-icon name="site" :size="20" /></span>
                <span>Site</span>
            </a>
            <a class="mbn-link {{ request()->routeIs('teknisi.reports') ? 'active' : '' }}" href="{{ route('teknisi.reports') }}">
                <span class="mbn-icon"><x-icon name="report" :size="20" /></span>
                <span>Laporan</span>
            </a>
        @endif
    </nav>
</div>
@else
@hasSection('bare')
    <main class="main-bare">@yield('content')</main>
@else
    <header><div class="bar"><a class="brand" href="{{ route('login') }}">Printer Hub</a><span class="spacer"></span><button type="button" class="theme-toggle" data-theme-toggle aria-label="Ganti tema" aria-pressed="false"><span data-theme-icon aria-hidden="true"><x-icon name="moon" :size="16" class="icon-moon" /><x-icon name="sun" :size="16" class="icon-sun" /></span><span data-theme-label>Mode gelap</span></button></div></header>
    <main>@yield('content')</main>
@endif
@endauth
<script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}"></script>
</body>
</html>
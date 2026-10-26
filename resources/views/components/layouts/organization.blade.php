<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" {!! \App\Support\Appearance::attributes(auth()->user()) !!}>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>{{ $title ?? 'BLOODLINK Organization' }}</title>

    @vite(['resources/css/app.scss', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" integrity="sha384-tViUnnbYAV00FLIhhi3v/dWt3Jxw4gZQcNoSCxCIFNJVCx7/D55/wXsrNIRANwdD" crossorigin="anonymous">

    <style>
        :root { --sidebar-bg: var(--sb-bg); --sidebar-hover: var(--sb-hover); }
        body { background: var(--bl-page); }
        .app-shell { display: flex; min-height: 100vh; align-items: flex-start; }
        .app-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .sidebar { width: 240px; flex-shrink: 0; background: var(--sidebar-bg); color: #fff; display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh; overflow: hidden; }
        .sidebar-brand { display: flex; align-items: center; gap: .7rem; padding: 1.35rem 1.25rem 1.1rem; color: #fff; }
        .sidebar-brand .brand-mark { color: #fff; flex-shrink: 0; }
        .sidebar-brand .brand-name { font-weight: 800; font-size: 1.05rem; letter-spacing: .03em; line-height: 1.15; }
        .sidebar-brand .brand-sub { font-size: .66rem; font-weight: 700; text-transform: uppercase; letter-spacing: .1em; line-height: 1.3; color: var(--sb-accent); }
        .sidebar-nav a i { display: inline-block; width: 1.15rem; margin-right: .5rem; text-align: center; }
        .sidebar-brand .admin-tag { font-size: .65rem; text-transform: uppercase; letter-spacing: .08em; color: var(--sb-accent); background: rgba(240,180,170,.14); padding: 2px 8px; border-radius: 999px; margin-left: auto; }
        .sidebar-nav { flex: 1; overflow-y: auto; padding: 0 1rem .5rem; scrollbar-width: thin; scrollbar-color: var(--sb-line) transparent; }
        .sidebar-nav::-webkit-scrollbar { width: 5px; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: var(--sb-line); border-radius: 999px; }
        .sidebar-nav .nav-section-title { font-size: .7rem; text-transform: uppercase; letter-spacing: .08em; color: var(--sb-muted); padding: 1rem .75rem .35rem; }
        .sidebar-nav a { display: flex; align-items: center; justify-content: space-between; gap: .65rem; padding: .6rem .8rem; border-radius: 8px; color: var(--sb-text); font-size: .9rem; margin-bottom: .1rem; text-decoration: none; }
        .sidebar-nav a:hover { background: var(--sidebar-hover); color: #fff; }
        .sidebar-nav a.active { background: var(--sb-active-bg); color: var(--sb-active-text); font-weight: 600; }
        .sidebar-nav a .nav-badge { background: var(--sb-badge-bg); color: var(--sb-badge-text); font-weight: 700; font-size: .68rem; padding: 1px 7px; border-radius: 999px; }
        .sidebar-footer { position: relative; cursor: pointer; border-radius: 10px; padding: .5rem; margin: 0 .5rem; transition: background .15s ease; border-top: 1px solid var(--sb-line); border-radius: 0; padding-top: 1rem; flex-shrink: 0; background: var(--sidebar-bg); }
        .sidebar-footer:hover { background: var(--sidebar-hover); }
        .sidebar-footer .profile-row { display: flex; align-items: center; gap: .65rem; }
        .sidebar-footer .avatar { width: 36px; height: 36px; border-radius: 50%; background: var(--sb-line); flex-shrink: 0; display: flex; align-items: center; justify-content: center; color: var(--sb-text); font-weight: 700; font-size: .9rem; }
        .sidebar-footer .user-name { font-size: .85rem; font-weight: 500; color: #fff; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-footer .user-role { font-size: .75rem; color: var(--sb-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-footer .chevron { margin-left: auto; color: var(--sb-faint); font-size: .7rem; transition: transform .18s ease, color .15s ease; flex-shrink: 0; }
        .sidebar-footer:hover .chevron { color: var(--sb-muted); }
        .sidebar-footer.open .chevron { transform: rotate(180deg); color: #fff; }
        .sidebar-footer-menu { position: absolute; left: .5rem; right: .5rem; bottom: calc(100% + 10px); background: var(--sb-raised); border: 1px solid rgba(255,255,255,.08); border-radius: 12px; padding: .4rem; box-shadow: 0 16px 32px rgba(0,0,0,.4), 0 2px 8px rgba(0,0,0,.25); z-index: 20; overflow: hidden; pointer-events: none; opacity: 0; visibility: hidden; transform: translateY(6px) scale(.98); transition: opacity .15s ease, transform .15s ease, visibility .15s; }
        .sidebar-footer-menu.show { opacity: 1; visibility: visible; transform: translateY(0) scale(1); pointer-events: auto; }
        .sidebar-footer-menu-label { font-size: .68rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--sb-faint); padding: .45rem .65rem .35rem; }
        .sidebar-footer-menu a { display: flex; align-items: center; gap: .65rem; width: 100%; text-align: left; background: none; border: 0; color: var(--sb-text); font-size: .85rem; font-weight: 500; padding: .5rem .6rem; border-radius: 8px; text-decoration: none; transition: background .12s ease, color .12s ease; }
        .sidebar-footer-menu a .menu-icon { width: 26px; height: 26px; border-radius: 7px; flex-shrink: 0; background: rgba(255,255,255,.06); color: var(--sb-muted); display: flex; align-items: center; justify-content: center; font-size: .85rem; transition: background .12s ease, color .12s ease; }
        .sidebar-footer-menu a:hover { background: var(--sidebar-hover); color: #fff; }
        .sidebar-footer-menu a:hover .menu-icon { background: var(--bs-primary); color: #fff; }
        .sidebar-logout { padding: .6rem .5rem .5rem; flex-shrink: 0; }
        .page-header { background: var(--bs-primary); color: #fff; padding: 1.75rem 2rem; display: flex; align-items: center; justify-content: space-between; }
        .page-header h1 { font-size: 1.6rem; font-weight: 600; margin: 0; }
        .page-header p, .page-header .eyebrow { margin: .2rem 0 0; color: rgba(255,255,255,.8); font-size: .9rem; }
        .page-content { padding: 2rem; flex: 1; }
        .stat-card { background: #fff; border: 1px solid #EEE1DF; border-radius: 10px; padding: 1.25rem; text-align: center; }
        .stat-card .stat-number { font-size: 2rem; font-weight: 700; line-height: 1; }
        .stat-card .stat-label { color: #7A716F; font-size: .85rem; margin-top: .4rem; }
        .list-item { background: #fff; border: 1px solid #EEE1DF; border-radius: 10px; padding: 1.1rem 1.25rem; margin-bottom: .9rem; }
        .badge-status { font-size: .72rem; font-weight: 600; padding: .3rem .65rem; border-radius: 999px; display: inline-block; }
        .badge-urgent { background: #FBE1E0; color: #A6322F; }
        .badge-success { background: #E4F3E7; color: #2E7D42; }
        .badge-pending { background: #FCF3D9; color: #A98218; }
        .badge-medium { background: #FCF3D9; color: #A98218; }
        .section-title { font-weight: 600; font-size: 1.05rem; margin-bottom: 1rem; }
    </style>
</head>
<body>

    <div class="app-shell">

        <aside class="sidebar offcanvas-md offcanvas-start" id="appSidebar" tabindex="-1" aria-label="Main menu">
            <button type="button" class="btn-close btn-close-white sidebar-close d-md-none" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Close menu"></button>
            <div class="sidebar-brand">
                <x-brand-mark size="34" class="brand-mark" />
                <div>
                    <div class="brand-name">BLOODLINK</div>
                    <div class="brand-sub">Organization portal</div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="{{ route('organization.dashboard') }}" class="{{ request()->routeIs('organization.dashboard') ? 'active' : '' }}">
                    <span><i class="bi bi-grid-1x2"></i> Dashboard</span>
                </a>
                <a href="{{ route('organization.requests.index') }}" class="{{ request()->routeIs('organization.requests.*') ? 'active' : '' }}">
                    <span><i class="bi bi-clipboard2-pulse"></i> Blood Requests</span>
                    @if(($pendingRequestCount ?? 0) > 0)
                        <span class="nav-badge">{{ $pendingRequestCount }}</span>
                    @endif
                </a>
                <a href="{{ route('organization.notifications.index') }}" class="{{ request()->routeIs('organization.notifications.*') ? 'active' : '' }}">
                    <span><i class="bi bi-bell"></i> Notifications</span>
                    @if(($unreadNotificationCount ?? 0) > 0)
                        <span class="nav-badge" aria-label="{{ $unreadNotificationCount }} unread">{{ $unreadNotificationCount }}</span>
                    @endif
                </a>
                <a href="{{ route('organization.stock.index') }}" class="{{ request()->routeIs('organization.stock.*') ? 'active' : '' }}">
                    <span><i class="bi bi-droplet-half"></i> Blood Stock</span>
                    @if(($lowStockCount ?? 0) > 0)
                        <span class="nav-badge">{{ $lowStockCount }}</span>
                    @endif
                </a>
                <a href="{{ route('organization.drives.index') }}" class="{{ request()->routeIs('organization.drives.index', 'organization.drives.create', 'organization.drives.show') ? 'active' : '' }}">
                    <span><i class="bi bi-megaphone"></i> Donation Drives</span>
                </a>
                <a href="{{ route('organization.checkin') }}" class="{{ request()->routeIs('organization.checkin') ? 'active' : '' }}">
                    <span><i class="bi bi-qr-code-scan"></i> Drive Check-in</span>
                </a>
                <a href="{{ route('organization.drives.reports') }}" class="{{ request()->routeIs('organization.drives.reports') ? 'active' : '' }}">
                    <span><i class="bi bi-clipboard-data"></i> Reports</span>
                </a>
                <a href="{{ route('organization.audit.index') }}" class="{{ request()->routeIs('organization.audit.*') ? 'active' : '' }}">
                    <span><i class="bi bi-journal-text"></i> Activity Log</span>
                </a>

            </nav>

            <div class="sidebar-footer" id="sidebarFooter">
                <button type="button" class="profile-row" id="sidebarFooterToggle" aria-haspopup="true" aria-expanded="false" aria-controls="sidebarFooterMenu">
                    @php $sidebarOrg = auth()->user()->organization; @endphp
                    <x-avatar :user="auth()->user()" :fallback="$sidebarOrg->org_name ?? null" class="avatar" />
                    <span class="flex-grow-1" style="min-width:0;">
                        <span class="user-name d-block" title="{{ $sidebarOrg->org_name ?? '' }}">{{ $sidebarOrg->org_name ?? 'Organization' }}</span>
                        <span class="user-role d-block">{{ auth()->user()->name }}</span>
                    </span>
                    <i class="bi bi-chevron-up chevron" aria-hidden="true"></i>
                </button>

                <div class="sidebar-footer-menu" id="sidebarFooterMenu">
                    <div class="sidebar-footer-menu-label">Account</div>
                    <a href="{{ route('organization.settings.edit') }}"><span class="menu-icon"><i class="bi bi-building"></i></span> Organization Settings</a>
                    <a href="{{ route('profile.edit') }}"><span class="menu-icon"><i class="bi bi-gear"></i></span> Account Settings</a>
                </div>
            </div>

            <div class="sidebar-logout">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-box-arrow-right"></i> Log out
                    </button>
                </form>
            </div>
        </aside>

        <div class="app-main">
            @include('partials.app-topbar', ['homeUrl' => route('organization.dashboard'), 'notificationsUrl' => route('organization.notifications.index')])
            <main class="page-content">
                {{ $slot }}
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js" integrity="sha384-NrKB+u6Ts6AtkIhwPixiKTzgSKNblyhlk0Sohlgar9UHUBzai/sgnNNWWd291xqt" crossorigin="anonymous"></script>
    <script>
        (function () {
            const footer = document.getElementById('sidebarFooter');
            const toggle = document.getElementById('sidebarFooterToggle');
            const menu = document.getElementById('sidebarFooterMenu');
            if (!footer || !toggle || !menu) return;

            const setOpen = (open) => {
                menu.classList.toggle('show', open);
                footer.classList.toggle('open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            };

            toggle.addEventListener('click', (e) => {
                e.stopPropagation();
                setOpen(!menu.classList.contains('show'));
            });

            document.addEventListener('click', (e) => {
                if (!footer.contains(e.target)) setOpen(false);
            });

            // Escape closes the menu and puts focus back on the button that opened it.
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && menu.classList.contains('show')) {
                    setOpen(false);
                    toggle.focus();
                }
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
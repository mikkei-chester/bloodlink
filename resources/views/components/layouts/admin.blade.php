<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" {!! \App\Support\Appearance::attributes(auth()->user()) !!}>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @include('partials.pwa-head')
    <title>{{ $title ?? 'BLOODLINK Admin' }}</title>

    @vite(['resources/css/app.scss', 'resources/js/app.js'])
    <!-- Icons: Phosphor, regular for normal use and fill for states (App\Support\Icons) -->
    <link rel="stylesheet" href="{{ asset('vendor/phosphor-2.1.1/regular/style.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/phosphor-2.1.1/fill/style.css') }}">
    @include('partials.app-font')

    <style>
        :root { --sidebar-bg: var(--sb-bg); --sidebar-hover: var(--sb-hover); }
        body { background: var(--bl-page); }
        .app-shell { display: flex; min-height: 100vh; align-items: flex-start; }
        .app-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        /* ===== Sidebar: sticky, full height, footer always visible ===== */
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
        /* ===== Footer: pinned to bottom, never scrolls away ===== */
        .sidebar-footer {
            position: relative; cursor: pointer; border-radius: 10px; padding: .5rem; margin: 0 .5rem;
            transition: background .15s ease;
            border-top: 1px solid var(--sb-line); border-radius: 0;
            padding-top: 1rem; flex-shrink: 0; background: var(--sidebar-bg);
        }
        .sidebar-footer:hover { background: var(--sidebar-hover); }
        .sidebar-footer .profile-row { display: flex; align-items: center; gap: .65rem; }
        .sidebar-footer .avatar { width: 36px; height: 36px; border-radius: 50%; background: var(--sb-line); flex-shrink: 0; display: flex; align-items: center; justify-content: center; color: var(--sb-text); font-weight: 700; font-size: .9rem; }
        .sidebar-footer .user-name { font-size: .85rem; font-weight: 500; color: #fff; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-footer .user-role { font-size: .75rem; color: var(--sb-muted); }
        .sidebar-footer .chevron { margin-left: auto; color: var(--sb-faint); font-size: .7rem; transition: transform .18s ease, color .15s ease; flex-shrink: 0; }
        .sidebar-footer:hover .chevron { color: var(--sb-muted); }
        .sidebar-footer.open .chevron { transform: rotate(180deg); color: #fff; }

        .sidebar-footer-menu {
            position: absolute; left: .5rem; right: .5rem; bottom: calc(100% + 10px);
            background: var(--sb-raised); border: 1px solid rgba(255,255,255,.08); border-radius: 12px;
            padding: .4rem; box-shadow: 0 16px 32px rgba(0,0,0,.4), 0 2px 8px rgba(0,0,0,.25);
            z-index: 20; overflow: hidden; pointer-events: none;
            opacity: 0; visibility: hidden; transform: translateY(6px) scale(.98);
            transition: opacity .15s ease, transform .15s ease, visibility .15s;
        }
        .sidebar-footer-menu.show { opacity: 1; visibility: visible; transform: translateY(0) scale(1); pointer-events: auto; }

        .sidebar-footer-menu-label {
            font-size: .68rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em;
            color: var(--sb-faint); padding: .45rem .65rem .35rem;
        }
        .sidebar-footer-menu a {
            display: flex; align-items: center; gap: .65rem; width: 100%; text-align: left;
            background: none; border: 0; color: var(--sb-text); font-size: .85rem; font-weight: 500;
            padding: .5rem .6rem; border-radius: 8px; text-decoration: none;
            transition: background .12s ease, color .12s ease;
        }
        .sidebar-footer-menu a .menu-icon {
            width: 26px; height: 26px; border-radius: 7px; flex-shrink: 0;
            background: rgba(255,255,255,.06); color: var(--sb-muted);
            display: flex; align-items: center; justify-content: center; font-size: .85rem;
            transition: background .12s ease, color .12s ease;
        }
        .sidebar-footer-menu a:hover { background: var(--sidebar-hover); color: #fff; }
        .sidebar-footer-menu a:hover .menu-icon { background: var(--bs-primary); color: #fff; }

        .sidebar-logout { padding: .6rem .5rem .5rem; flex-shrink: 0; }
        .page-content { padding: 2rem; flex: 1; }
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
                    <div class="brand-sub">Admin console</div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <span><i class="ph ph-squares-four"></i> Dashboard</span>
                    <small class="nav-hint">Reviews, stock alerts and system health</small>
                </a>
                <a href="{{ route('admin.notifications.index') }}" class="{{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
                    <span><i class="ph ph-bell"></i> Notifications</span>
                    <small class="nav-hint">Alerts sent to administrators</small>
                    @if(($unreadNotificationCount ?? 0) > 0)
                        <span class="nav-badge" aria-label="{{ $unreadNotificationCount }} unread">{{ $unreadNotificationCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.organizations.index') }}" class="{{ request()->routeIs('admin.organizations.*') ? 'active' : '' }}">
                    <span><i class="ph ph-buildings"></i> Organizations</span>
                    <small class="nav-hint">Approve hospitals and blood banks</small>
                    @if(($pendingOrgCount ?? 0) > 0)
                        <span class="nav-badge">{{ $pendingOrgCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.donors.index') }}" class="{{ request()->routeIs('admin.donors.*') ? 'active' : '' }}">
                <a href="{{ route('admin.requests.index') }}" class="{{ request()->routeIs('admin.requests.*') ? 'active' : '' }}">
                    <span><i class="ph ph-clipboard-text"></i> Requests</span>
                    <small class="nav-hint">Look into any blood request</small>
                </a>
                <a href="{{ route('admin.drives.index') }}" class="{{ request()->routeIs('admin.drives.*') ? 'active' : '' }}">
                    <span><i class="ph ph-calendar-heart"></i> Drives</span>
                    <small class="nav-hint">Donation drives at every organization</small>
                </a>
                    <span><i class="ph ph-user-check"></i> Donors</span>
                    <small class="nav-hint">Check and approve donor cards</small>
                    @if(($pendingDonorCount ?? 0) > 0)
                        <span class="nav-badge">{{ $pendingDonorCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <span><i class="ph ph-users"></i> Users</span>
                    <small class="nav-hint">Find any account</small>
                </a>
                <a href="{{ route('admin.insights.index') }}" class="{{ request()->routeIs('admin.insights.*') ? 'active' : '' }}">
                    <span><i class="ph ph-chart-line-up"></i> Insights</span>
                </a>
                <a href="{{ route('admin.audit.index') }}" class="{{ request()->routeIs('admin.audit.*') ? 'active' : '' }}">
                    <span><i class="ph ph-notebook"></i> Audit Log</span>
                    <small class="nav-hint">Every change made on BloodLink</small>
                </a>
                <a href="{{ route('admin.sign-ins.index') }}" class="{{ request()->routeIs('admin.sign-ins.*') ? 'active' : '' }}">
                    <span><i class="ph ph-sign-in"></i> Sign-ins</span>
                </a>

            </nav>

            <!-- Footer: pinned, always visible -->
            <div class="sidebar-footer" id="sidebarFooter">
                <button type="button" class="profile-row" id="sidebarFooterToggle" aria-haspopup="true" aria-expanded="false" aria-controls="sidebarFooterMenu">
                    <x-avatar :user="auth()->user()" class="avatar" />
                    <span class="flex-grow-1" style="min-width:0;">
                        <span class="user-name d-block">{{ auth()->user()->name ?? 'Admin' }}</span>
                        <span class="user-role d-block">Admin</span>
                    </span>
                    <i class="ph ph-caret-up chevron" aria-hidden="true"></i>
                </button>

                <div class="sidebar-footer-menu" id="sidebarFooterMenu">
                    <div class="sidebar-footer-menu-label">Account</div>
                    <a href="{{ route('profile.edit') }}"><span class="menu-icon"><i class="ph ph-gear"></i></span> Account Settings</a>
                    <a href="{{ route('profile.edit') }}#installApp" class="bl-get-app"><span class="menu-icon"><i class="ph ph-device-mobile"></i></span> Install the App</a>
                    <a href="#" class="d-md-none" data-app-welcome-open><span class="menu-icon"><i class="ph ph-question"></i></span> How the app works</a>
                </div>
            </div>

            <div class="sidebar-logout">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="ph ph-sign-out"></i> Log out
                    </button>
                </form>
            </div>
        </aside>

        <div class="app-main">
            @include('partials.app-topbar', ['homeUrl' => route('admin.dashboard'), 'notificationsUrl' => route('admin.notifications.index')])

            <main class="page-content">
                @include('partials.portal-notice')
                @include('partials.verify-email-banner')
                {{ $slot }}
            </main>
            @include('partials.app-tabbar', ['portal' => 'admin'])
        </div>
    </div>
    @include('partials.app-welcome', ['portal' => 'admin'])

    <script src="{{ asset('vendor/chart.js-4.4.4/chart.umd.min.js') }}"></script>
    <script nonce="{{ Vite::cspNonce() }}">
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
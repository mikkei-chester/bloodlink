<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" {!! \App\Support\Appearance::attributes(auth()->user()) !!}>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @include('partials.pwa-head')
    <title>{{ $title ?? 'BLOODLINK' }}</title>

    @include('partials.app-preload')
    @vite(['resources/css/app.scss', 'resources/js/app.js'])
    <!-- Icons: Phosphor, regular for normal use and fill for states (App\Support\Icons) -->
    <link rel="stylesheet" href="{{ asset('vendor/phosphor-2.1.1/regular/style.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/phosphor-2.1.1/fill/style.css') }}">
    @include('partials.app-font')

    <style>
        :root {
            --sidebar-bg: var(--sb-bg);
            --sidebar-hover: var(--sb-hover);
        }
        body { background: var(--bl-page); }
        .app-shell { display: flex; min-height: 100vh; align-items: flex-start; }
        .app-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }

        /* ===== Sidebar: sticky, full height, footer always visible ===== */
        .sidebar {
            width: 240px; flex-shrink: 0; background: var(--sidebar-bg); color: #fff;
            display: flex; flex-direction: column;
            position: sticky; top: 0; height: 100vh; overflow: hidden;
        }
        .sidebar-brand { display: flex; align-items: center; gap: .7rem; padding: 1.35rem 1.25rem 1.1rem; color: #fff; }
        .sidebar-brand .brand-mark { color: #fff; flex-shrink: 0; }
        .sidebar-brand .brand-name { font-weight: 800; font-size: 1.05rem; letter-spacing: .03em; line-height: 1.15; }
        .sidebar-brand .brand-sub { font-size: .66rem; font-weight: 700; text-transform: uppercase; letter-spacing: .1em; line-height: 1.3; color: var(--sb-accent); }
        .sidebar-nav a i { width: 1.15rem; text-align: center; flex-shrink: 0; }

        /* Nav scrolls independently if it ever overflows */
        .sidebar-nav { flex: 1; overflow-y: auto; padding: 0 1rem .5rem; scrollbar-width: thin; scrollbar-color: var(--sb-line) transparent; }
        .sidebar-nav::-webkit-scrollbar { width: 5px; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: var(--sb-line); border-radius: 999px; }
        .sidebar-nav .nav-section-title { font-size: .7rem; text-transform: uppercase; letter-spacing: .08em; color: var(--sb-muted); padding: 1rem .75rem .35rem; }
        .sidebar-nav a { display: flex; align-items: center; gap: .65rem; padding: .6rem .8rem; border-radius: 8px; color: var(--sb-text); font-size: .9rem; margin-bottom: .1rem; text-decoration: none; }
        .sidebar-nav a:hover { background: var(--sidebar-hover); color: #fff; }
        .sidebar-nav a.active { background: var(--sb-active-bg); color: var(--sb-active-text); font-weight: 600; }
        .sidebar-nav a.sub { padding-left: 2.4rem; font-size: .85rem; }
        .sidebar-nav a .nav-badge { margin-left: auto; background: var(--sb-badge-bg); color: var(--sb-badge-text); font-weight: 700; font-size: .68rem; padding: 1px 7px; border-radius: 999px; }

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
                    <div class="brand-sub">Donate &middot; Request</div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="ph ph-squares-four"></i> Dashboard
                    <small class="nav-hint">Your next donation date and what is happening</small>
                </a>

                <a href="{{ route('ui.findDonationDrive') }}" class="{{ request()->routeIs('ui.findDonationDrive', 'ui.donationDriveDetails') ? 'active' : '' }}">
                    <i class="ph ph-calendar-heart"></i> Find Donation Drive
                    <small class="nav-hint">Sign up for a blood drive near you</small>
                </a>

                <a href="{{ route('requests.index') }}" class="{{ request()->routeIs('requests.index') ? 'active' : '' }}">
                    <i class="ph ph-heartbeat"></i> Help a Request
                    <small class="nav-hint">People who need your blood type now</small>
                </a>

                <a href="{{ route('ui.request-donation') }}" class="{{ request()->routeIs('ui.request-donation') ? 'active' : '' }}">
                    <i class="ph ph-drop"></i> Request Blood
                    <small class="nav-hint">Ask a blood bank for blood</small>
                </a>

                <a href="{{ route('ui.my-requests') }}" class="{{ request()->routeIs('ui.my-requests') ? 'active' : '' }}">
                    <i class="ph ph-list-checks"></i> My Requests
                    <small class="nav-hint">Follow the requests you sent</small>
                </a>

                <a href="{{ route('ui.donation-history') }}" class="{{ request()->routeIs('ui.donation-history') ? 'active' : '' }}">
                    <i class="ph ph-clock-counter-clockwise"></i> Donation History
                    <small class="nav-hint">Every bag you gave, and certificates</small>
                </a>

                <a href="{{ route('ui.activity-log') }}" class="{{ request()->routeIs('ui.activity-log') ? 'active' : '' }}">
                    <i class="ph ph-notebook"></i> Activity Log
                    <small class="nav-hint">Updates about your requests and drives</small>
                    {{-- The dashboard has its own bell with the count (and phones have the top bar's), so the badge would say it twice. --}}
                    @if (($unreadNotificationCount ?? 0) > 0 && ! request()->routeIs('dashboard'))
                        <span class="nav-badge" aria-label="{{ $unreadNotificationCount }} unread">{{ $unreadNotificationCount }}</span>
                    @endif
                </a>
            </nav>

            <!-- Footer: pinned, always visible -->
            <div class="sidebar-footer" id="sidebarFooter">
                <button type="button" class="profile-row" id="sidebarFooterToggle" aria-haspopup="true" aria-expanded="false" aria-controls="sidebarFooterMenu">
                    <x-avatar :user="auth()->user()" class="avatar" />
                    <span class="flex-grow-1" style="min-width:0;">
                        <span class="user-name d-block">{{ auth()->user()->name ?? 'Guest' }}</span>
                        @php $sidebarCard = auth()->user()->donorProfile; @endphp
                        <span class="user-role d-block">{{ ! $sidebarCard ? 'Member' : ($sidebarCard->verification_status === 'approved' ? 'Verified donor' : 'Member, donor card ' . ($sidebarCard->verification_status === 'pending' ? 'pending' : 'not approved')) }}</span>
                    </span>
                    <i class="ph ph-caret-up chevron" aria-hidden="true"></i>
                </button>

                <div class="sidebar-footer-menu" id="sidebarFooterMenu">
                    <div class="sidebar-footer-menu-label">Account</div>
                    <a href="{{ route('ui.profile') }}"><span class="menu-icon"><i class="ph ph-user-circle"></i></span> Profile</a>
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
            @include('partials.app-topbar', ['homeUrl' => route('dashboard'), 'notificationsUrl' => route('ui.activity-log')])
            <main class="page-content">
                @include('partials.portal-notice')
                @include('partials.verify-email-banner')
                {{ $slot }}
            </main>
            @include('partials.app-tabbar', ['portal' => 'member'])
        </div>
    </div>
    @include('partials.app-welcome', ['portal' => 'member'])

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
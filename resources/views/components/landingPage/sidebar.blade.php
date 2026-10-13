<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'BLOODLINK' }}</title>

    @vite(['resources/css/app.scss', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        :root {
            --sidebar-bg: #1C1C1E;
            --sidebar-hover: #2A2A2D;
        }
        body { background: #FAF3F1; }
        .app-shell { display: flex; min-height: 100vh; align-items: flex-start; }
        .app-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }

        /* ===== Sidebar: sticky, full height, footer always visible ===== */
        .sidebar {
            width: 240px; flex-shrink: 0; background: var(--sidebar-bg); color: #fff;
            display: flex; flex-direction: column;
            position: sticky; top: 0; height: 100vh; overflow: hidden;
        }
        .sidebar-brand { display: flex; align-items: center; gap: .7rem; padding: 1.35rem 1.25rem 1.1rem; color: #fff; }
        .sidebar-brand .brand-icon { width: 36px; height: 36px; flex-shrink: 0; border-radius: 10px; background: var(--bs-primary); display: flex; align-items: center; justify-content: center; font-size: 1rem; }
        .sidebar-brand .brand-name { font-weight: 800; font-size: 1.05rem; letter-spacing: .03em; line-height: 1.15; }
        .sidebar-brand .brand-sub { font-size: .66rem; font-weight: 700; text-transform: uppercase; letter-spacing: .1em; line-height: 1.3; color: #E79A92; }
        .sidebar-nav a i { width: 1.15rem; text-align: center; flex-shrink: 0; }

        /* Nav scrolls independently if it ever overflows */
        .sidebar-nav { flex: 1; overflow-y: auto; padding: 0 1rem .5rem; scrollbar-width: thin; scrollbar-color: #3A3A3D transparent; }
        .sidebar-nav::-webkit-scrollbar { width: 5px; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: #3A3A3D; border-radius: 999px; }
        .sidebar-nav .nav-section-title { font-size: .7rem; text-transform: uppercase; letter-spacing: .08em; color: #7A7678; padding: 1rem .75rem .35rem; }
        .sidebar-nav a { display: flex; align-items: center; gap: .65rem; padding: .6rem .8rem; border-radius: 8px; color: #C9C5C4; font-size: .9rem; margin-bottom: .1rem; text-decoration: none; }
        .sidebar-nav a:hover { background: var(--sidebar-hover); color: #fff; }
        .sidebar-nav a.active { background: var(--bs-primary); color: #fff; font-weight: 500; }
        .sidebar-nav a.sub { padding-left: 2.4rem; font-size: .85rem; }

        /* ===== Footer: pinned to bottom, never scrolls away ===== */
        .sidebar-footer {
            position: relative; cursor: pointer; border-radius: 10px; padding: .5rem; margin: 0 .5rem;
            transition: background .15s ease;
            border-top: 1px solid #313133; border-radius: 0;
            padding-top: 1rem; flex-shrink: 0; background: var(--sidebar-bg);
        }
        .sidebar-footer:hover { background: var(--sidebar-hover); }
        .sidebar-footer .profile-row { display: flex; align-items: center; gap: .65rem; }
        .sidebar-footer .avatar { width: 36px; height: 36px; border-radius: 50%; background: #3A3A3D; flex-shrink: 0; display: flex; align-items: center; justify-content: center; color: #C9C5C4; font-weight: 700; font-size: .9rem; }
        .sidebar-footer .user-name { font-size: .85rem; font-weight: 500; color: #fff; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-footer .user-role { font-size: .75rem; color: #8C8788; }
        .sidebar-footer .chevron { margin-left: auto; color: #6E6A6C; font-size: .7rem; transition: transform .18s ease, color .15s ease; flex-shrink: 0; }
        .sidebar-footer:hover .chevron { color: #A8A4A2; }
        .sidebar-footer.open .chevron { transform: rotate(180deg); color: #fff; }

        .sidebar-footer-menu {
            position: absolute; left: .5rem; right: .5rem; bottom: calc(100% + 10px);
            background: #242426; border: 1px solid rgba(255,255,255,.08); border-radius: 12px;
            padding: .4rem; box-shadow: 0 16px 32px rgba(0,0,0,.4), 0 2px 8px rgba(0,0,0,.25);
            z-index: 20; overflow: hidden; pointer-events: none;
            opacity: 0; visibility: hidden; transform: translateY(6px) scale(.98);
            transition: opacity .15s ease, transform .15s ease, visibility .15s;
        }
        .sidebar-footer-menu.show { opacity: 1; visibility: visible; transform: translateY(0) scale(1); pointer-events: auto; }

        .sidebar-footer-menu-label {
            font-size: .68rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em;
            color: #6E6A6C; padding: .45rem .65rem .35rem;
        }
        .sidebar-footer-menu a {
            display: flex; align-items: center; gap: .65rem; width: 100%; text-align: left;
            background: none; border: 0; color: #D9D6D5; font-size: .85rem; font-weight: 500;
            padding: .5rem .6rem; border-radius: 8px; text-decoration: none;
            transition: background .12s ease, color .12s ease;
        }
        .sidebar-footer-menu a .menu-icon {
            width: 26px; height: 26px; border-radius: 7px; flex-shrink: 0;
            background: rgba(255,255,255,.06); color: #A8A4A2;
            display: flex; align-items: center; justify-content: center; font-size: .85rem;
            transition: background .12s ease, color .12s ease;
        }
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
        .list-item-icon { width: 52px; height: 52px; border-radius: 10px; background: #FBE1E0; display: flex; align-items: center; justify-content: center; color: var(--bs-primary); font-weight: 700; flex-shrink: 0; }
        .badge-status { font-size: .72rem; font-weight: 600; padding: .3rem .65rem; border-radius: 999px; display: inline-block; }
        .badge-urgent { background: #FBE1E0; color: #A6322F; }
        .badge-high { background: #FCEBDD; color: #C06A2C; }
        .badge-medium { background: #FCF3D9; color: #A98218; }
        .badge-low { background: #E3EFFB; color: #2C6BA6; }
        .badge-success { background: #E4F3E7; color: #2E7D42; }
        .badge-pending { background: #FCF3D9; color: #A98218; }
        .section-title { font-weight: 600; font-size: 1.05rem; margin-bottom: 1rem; }
        @media (max-width: 767.98px) { .sidebar { display: none; } }
    </style>
</head>
<body>

    <div class="app-shell">

        <aside class="sidebar">
            <div class="sidebar-brand">
                <span class="brand-icon"><i class="bi bi-droplet-fill text-white"></i></span>
                <div>
                    <div class="brand-name">BLOODLINK</div>
                    <div class="brand-sub">Donate &middot; Request</div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2"></i> Dashboard
                </a>

                <a href="{{ route('ui.findDonationDrive') }}" class="{{ request()->routeIs('ui.findDonationDrive', 'ui.donationDriveDetails') ? 'active' : '' }}">
                    <i class="bi bi-calendar-heart"></i> Find Donation Drive
                </a>

                @if (!auth()->user()->donorProfile)
                    <a href="{{ route('donors.create') }}" class="{{ request()->routeIs('donors.create') ? 'active' : '' }}">
                        <i class="bi bi-droplet-half"></i> Become a Donor
                    </a>
                @elseif (auth()->user()->donorProfile->verification_status === 'pending')
                    <a href="{{ route('donors.show', auth()->user()->donorProfile) }}" class="{{ request()->routeIs('donors.show') ? 'active' : '' }}">
                        <i class="bi bi-hourglass-split"></i> Donor Card <span class="badge-status badge-pending ms-auto">Pending</span>
                    </a>
                @elseif (auth()->user()->donorProfile->verification_status === 'approved')
                    <a href="{{ route('donors.show', auth()->user()->donorProfile) }}" class="{{ request()->routeIs('donors.show') ? 'active' : '' }}">
                        <i class="bi bi-patch-check-fill" style="color:#6FCF8E;"></i> Verified Donor
                    </a>
                @else
                    <a href="{{ route('donors.show', auth()->user()->donorProfile) }}" class="{{ request()->routeIs('donors.show') ? 'active' : '' }}">
                        <i class="bi bi-x-circle"></i> Donor Card <span class="badge-status badge-urgent ms-auto">Not approved</span>
                    </a>
                @endif

                <a href="{{ route('requests.index') }}" class="{{ request()->routeIs('requests.index') ? 'active' : '' }}">
                    <i class="bi bi-heart-pulse"></i> Help a Request
                </a>

                <a href="{{ route('ui.request-donation') }}" class="{{ request()->routeIs('ui.request-donation') ? 'active' : '' }}">
                    <i class="bi bi-droplet"></i> Request Blood
                </a>

                <a href="{{ route('ui.my-requests') }}" class="{{ request()->routeIs('ui.my-requests') ? 'active' : '' }}">
                    <i class="bi bi-card-checklist"></i> My Requests
                </a>

                <a href="{{ route('ui.donation-history') }}" class="{{ request()->routeIs('ui.donation-history') ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i> Donation History
                </a>

                <a href="{{ route('ui.activity-log') }}" class="{{ request()->routeIs('ui.activity-log') ? 'active' : '' }}">
                    <i class="bi bi-journal-text"></i> Activity Log
                </a>
            </nav>

            <!-- Footer: pinned, always visible -->
            <div class="sidebar-footer" id="sidebarFooter">
                <div class="profile-row">
                    <div class="avatar">{{ strtoupper(substr(auth()->user()->name ?? 'G', 0, 1)) }}</div>
                    <div class="flex-grow-1" style="min-width:0;">
                        <div class="user-name">{{ auth()->user()->name ?? 'Guest' }}</div>
                        @php $sidebarCard = auth()->user()->donorProfile; @endphp
                        <div class="user-role">{{ ! $sidebarCard ? 'Member' : ($sidebarCard->verification_status === 'approved' ? 'Verified donor' : 'Member, donor card ' . ($sidebarCard->verification_status === 'pending' ? 'pending' : 'not approved')) }}</div>
                    </div>
                    <i class="bi bi-chevron-up chevron"></i>
                </div>

                <div class="sidebar-footer-menu" id="sidebarFooterMenu">
                    <div class="sidebar-footer-menu-label">Account</div>
                    <a href="{{ route('ui.profile') }}"><span class="menu-icon"><i class="bi bi-person-circle"></i></span> Profile</a>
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
            <main class="page-content">
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        (function () {
            const footer = document.getElementById('sidebarFooter');
            const menu = document.getElementById('sidebarFooterMenu');
            if (!footer || !menu) return;

            footer.addEventListener('click', (e) => {
                e.stopPropagation();
                const isOpen = menu.classList.toggle('show');
                footer.classList.toggle('open', isOpen);
            });

            document.addEventListener('click', (e) => {
                if (!footer.contains(e.target)) {
                    menu.classList.remove('show');
                    footer.classList.remove('open');
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    menu.classList.remove('show');
                    footer.classList.remove('open');
                }
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'LIFELINK Admin' }}</title>

    @vite(['resources/css/app.scss', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        :root { --sidebar-bg: #1C1C1E; --sidebar-hover: #2A2A2D; }
        body { background: #FAF3F1; }
        .app-shell { display: flex; min-height: 100vh; }
        .app-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .sidebar { width: 240px; flex-shrink: 0; background: var(--sidebar-bg); color: #fff; display: flex; flex-direction: column; padding: 1.5rem 1rem; }
        .sidebar-brand { display: flex; align-items: center; gap: .6rem; padding: 0 .5rem 1rem; font-weight: 700; font-size: 1.15rem; color: #fff; }
        .sidebar-brand .brand-icon { width: 34px; height: 34px; border-radius: 9px; background: var(--bs-primary); display: flex; align-items: center; justify-content: center; }
        .sidebar-brand .admin-tag { font-size: .65rem; text-transform: uppercase; letter-spacing: .08em; color: #C06A2C; background: rgba(192,106,44,.15); padding: 2px 8px; border-radius: 999px; margin-left: auto; }
        .sidebar-nav { flex: 1; }
        .sidebar-nav .nav-section-title { font-size: .7rem; text-transform: uppercase; letter-spacing: .08em; color: #7A7678; padding: 1rem .75rem .35rem; }
        .sidebar-nav a { display: flex; align-items: center; justify-content: space-between; gap: .65rem; padding: .55rem .75rem; border-radius: 6px; color: #C9C5C4; font-size: .9rem; margin-bottom: .1rem; text-decoration: none; }
        .sidebar-nav a:hover { background: var(--sidebar-hover); color: #fff; }
        .sidebar-nav a.active { background: var(--bs-primary); color: #fff; font-weight: 500; }
        .sidebar-nav a .nav-badge { background: #C06A2C; color: #fff; font-size: .68rem; padding: 1px 7px; border-radius: 999px; }
        .sidebar-footer { border-top: 1px solid #313133; padding-top: 1rem; display: flex; align-items: center; gap: .65rem; }
        .sidebar-footer .avatar { width: 36px; height: 36px; border-radius: 50%; background: #3A3A3D; flex-shrink: 0; }
        .sidebar-footer .user-name { font-size: .85rem; font-weight: 500; color: #fff; line-height: 1.2; }
        .sidebar-footer .user-role { font-size: .75rem; color: #8C8788; }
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
        .badge-success { background: #E4F3E7; color: #2E7D42; }
        .badge-pending { background: #FCF3D9; color: #A98218; }
        .badge-medium { background: #FCF3D9; color: #A98218; }
        .section-title { font-weight: 600; font-size: 1.05rem; margin-bottom: 1rem; }
        @media (max-width: 767.98px) { .sidebar { display: none; } }
    </style>
</head>
<body>

    <div class="app-shell">

        <aside class="sidebar">
            <div class="sidebar-brand">
                <span class="brand-icon"><i class="bi bi-droplet-fill text-white"></i></span>
                LIFELINK
                <span class="admin-tag">Admin</span>
            </div>

            <nav class="sidebar-nav">
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <span><i class="bi bi-grid-1x2"></i> Dashboard</span>
                </a>
                <a href="{{ route('admin.organizations.index') }}" class="{{ request()->routeIs('admin.organizations.*') ? 'active' : '' }}">
                    <span><i class="bi bi-building"></i> Organizations</span>
                    @if(($pendingOrgCount ?? 0) > 0)
                        <span class="nav-badge">{{ $pendingOrgCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.donors.index') }}" class="{{ request()->routeIs('admin.donors.*') ? 'active' : '' }}">
                    <span><i class="bi bi-person-check"></i> Donors</span>
                    @if(($pendingDonorCount ?? 0) > 0)
                        <span class="nav-badge">{{ $pendingDonorCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <span><i class="bi bi-people-fill"></i> Users</span>
                </a>
                <a href="{{ route('admin.audit.index') }}" class="{{ request()->routeIs('admin.audit.*') ? 'active' : '' }}">
                    <span><i class="bi bi-journal-text"></i> Audit Log</span>
                </a>

                <div class="nav-section-title">Other</div>
                <a href="{{ route('dashboard') }}">
                    <span><i class="bi bi-arrow-left-circle"></i> Back to main app</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="avatar"></div>
                <div class="flex-grow-1">
                    <div class="user-name">{{ auth()->user()->name ?? 'Admin' }}</div>
                    <div class="user-role">Admin</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-box-arrow-right"></i> Log out
                </button>
            </form>
        </aside>

        <div class="app-main">
            <header class="page-header">
                <div>
                    @isset($eyebrow)
                        <p class="eyebrow">{{ $eyebrow }}</p>
                    @endisset
                    <h1>{{ $heading ?? '' }}</h1>
                    @isset($subheading)
                        <p>{{ $subheading }}</p>
                    @endisset
                </div>
                {{ $headerRight ?? '' }}
            </header>

            <main class="page-content">
                {{ $slot }}
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    @stack('scripts')
</body>
</html>
<x-landingPage.adminSidebar heading="Users" subheading="All registered accounts">

    @php
        $roleMeta = [
            'admin'     => ['class' => 'fddu-badge-admin', 'icon' => 'bi-shield-fill'],
            'donor'     => ['class' => 'fddu-badge-donor', 'icon' => 'bi-droplet-fill'],
            'requester' => ['class' => 'fddu-badge-requester', 'icon' => 'bi-clipboard2-pulse'],
        ];
    @endphp

    <style>
        .fddu { color: #1C1C1E; }

        /* Banner */
        .fddu-banner { position: relative; overflow: hidden; background: #7A231D; border-radius: 20px; padding: 2.1rem 2.25rem; margin-bottom: 1.5rem; }
        .fddu-banner::after { content: ''; position: absolute; right: -60px; top: -60px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.06); }
        .fddu-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fddu-banner h1 { color: #fff; font-weight: 800; font-size: 1.9rem; margin: .3rem 0 .6rem; letter-spacing: -0.01em; }
        .fddu-banner p { color: rgba(255,255,255,.82); max-width: 36rem; margin: 0; }

        /* Success alert */
        .fddu-alert { background: #DFF3E6; color: #2F7B4C; border-radius: 12px; padding: .85rem 1.1rem; font-size: .88rem; font-weight: 600; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .5rem; }

        /* Filter panel */
        .fddu-filter { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.25rem 1.35rem; margin-bottom: 1.5rem; }
        .fddu-filter .form-control, .fddu-filter .form-select { border: 1px solid #E4E1DC; border-radius: 10px; font-size: .88rem; padding: .6rem .85rem; }
        .fddu-filter .form-control:focus, .fddu-filter .form-select:focus { border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.12); }
        .fddu-btn-filter { width: 100%; background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .65rem 1rem; font-weight: 700; font-size: .88rem; display: inline-flex; align-items: center; justify-content: center; gap: .4rem; }
        .fddu-btn-filter:hover { background: #611B16; color: #fff; }

        /* Table */
        .fddu-table-wrap { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; overflow: hidden; }
        .fddu-table { width: 100%; margin-bottom: 0; font-size: .88rem; }
        .fddu-table thead th { background: #FAF8F6; color: #9A968F; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; padding: .85rem 1rem; border-bottom: 1px solid #F1EDE9; }
        .fddu-table tbody td { padding: .9rem 1rem; border-bottom: 1px solid #F5F2EF; vertical-align: middle; }
        .fddu-table tbody tr:last-child td { border-bottom: 0; }
        .fddu-table tbody tr { transition: background .12s ease; }
        .fddu-table tbody tr:hover { background: #FAF8F6; }
        .fddu-table .u-name { font-weight: 700; }
        .fddu-table .u-email { color: #6B6862; font-size: .82rem; }
        .fddu-table .u-joined { color: #6B6862; font-size: .82rem; white-space: nowrap; }

        .fddu-badge { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; text-transform: capitalize; }
        .fddu-badge-admin     { background: #EFE8F9; color: #6f42c1; }
        .fddu-badge-donor     { background: #FBE3E1; color: #A6322F; }
        .fddu-badge-requester { background: #DCEAFB; color: #2C5FA3; }

        .fddu-btn-view { border: 1px solid #7A231D; color: #7A231D; background: #fff; border-radius: 8px; font-size: .78rem; font-weight: 600; padding: .35rem .85rem; white-space: nowrap; text-decoration: none; display: inline-flex; align-items: center; gap: .3rem; }
        .fddu-btn-view:hover { background: #7A231D; color: #fff; }

        /* Pagination */
        .fddu-pagination .page-link { color: #7A231D; border: 1px solid #EFEAE6; font-size: .85rem; font-weight: 600; padding: .45rem .8rem; }
        .fddu-pagination .page-item.active .page-link { background: #7A231D; border-color: #7A231D; color: #fff; }
        .fddu-pagination .page-item.disabled .page-link { color: #B8B3AC; background: #FAF8F6; }
        .fddu-pagination .page-link:focus { box-shadow: 0 0 0 3px rgba(122,35,29,.12); }

        @media (max-width: 767.98px) {
            .fddu-table .u-joined { display: none; }
        }
    </style>

    <div class="fddu">

        <!-- Banner -->
        <div class="fddu-banner">
            <div class="eyebrow"><i class="bi bi-people-fill"></i> USER MANAGEMENT</div>
            <h1>Users</h1>
            <p>All registered accounts on the platform — donors, requesters, and admins.</p>
        </div>

        @if (session('error'))
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}</div>
        @endif

        @if (session('success'))
            <div class="fddu-alert"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
        @endif

        <!-- Filters -->
        <form method="GET" class="fddu-filter">
            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label class="form-label" style="font-size:.78rem;font-weight:700;color:#4A4744;">Search</label>
                    <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Search name or email...">
                </div>
                <div class="col-md-4">
                    <label class="form-label" style="font-size:.78rem;font-weight:700;color:#4A4744;">Role</label>
                    <select name="role" class="form-select">
                        <option value="">All roles</option>
                        <option value="donor" {{ request('role') === 'donor' ? 'selected' : '' }}>Donor</option>
                        <option value="requester" {{ request('role') === 'requester' ? 'selected' : '' }}>Requester</option>
                        <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="fddu-btn-filter"><i class="bi bi-funnel"></i> Filter</button>
                </div>
            </div>
        </form>

        <!-- Users table -->
        <div class="fddu-table-wrap">
            <div class="table-responsive">
                <table class="fddu-table">
                    <thead>
                        <tr>
                            <th class="ps-3">Name</th><th>Email</th><th>Role</th><th class="u-joined">Joined</th><th class="pe-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            @php $role = $roleMeta[$user->role] ?? ['class' => 'fddu-badge-requester', 'icon' => 'bi-person']; @endphp
                            <tr>
                                <td class="ps-3 u-name">{{ $user->name }}</td>
                                <td class="u-email">{{ $user->email }}</td>
                                <td><span class="fddu-badge {{ $role['class'] }}"><i class="bi {{ $role['icon'] }}"></i> {{ $user->role }}</span></td>
                                <td class="u-joined">{{ $user->created_at->toDisplay()->format('M j, Y') }}</td>
                                <td class="pe-3 text-end"><a href="{{ route('admin.users.show', $user) }}" class="fddu-btn-view"><i class="bi bi-eye"></i> View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary py-4">No users found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3 fddu-pagination">{{ $users->links() }}</div>

    </div>

</x-landingPage.adminSidebar>
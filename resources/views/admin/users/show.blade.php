<x-landingPage.adminSidebar heading="User Detail" :subheading="$user->name">

    @php
        $roleMeta = [
            'admin'     => ['class' => 'fdds-badge-admin', 'icon' => 'bi-shield-fill', 'label' => 'Administrator'],
            'donor'     => ['class' => 'fdds-badge-donor', 'icon' => 'bi-droplet-fill', 'label' => 'Blood Donor'],
            'requester' => ['class' => 'fdds-badge-requester', 'icon' => 'bi-clipboard2-pulse', 'label' => 'Requester'],
        ];
        $role = $roleMeta[$user->role] ?? ['class' => 'fdds-badge-requester', 'icon' => 'bi-person', 'label' => ucfirst($user->role)];
    @endphp

    <style>
        .fdds { color: #1C1C1E; }

        /* Banner */
        .fdds-banner { position: relative; overflow: hidden; background: #7A231D; border-radius: 20px; padding: 2rem 2.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap; }
        .fdds-banner::after { content: ''; position: absolute; right: -60px; top: -60px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.06); }
        .fdds-avatar { width: 72px; height: 72px; border-radius: 50%; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.7rem; font-weight: 800; border: 3px solid rgba(255,255,255,.35); position: relative; z-index: 1; }
        .fdds-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fdds-banner h1 { color: #fff; font-weight: 800; font-size: 1.75rem; margin: .25rem 0 .35rem; letter-spacing: -0.01em; }
        .fdds-banner .sub { color: rgba(255,255,255,.82); font-size: .85rem; margin: 0; display: flex; align-items: center; gap: .9rem; flex-wrap: wrap; }
        .fdds-banner .sub i { color: #F0B8AE; }

        .fdds-badge { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; }
        .fdds-badge-admin     { background: rgba(255,255,255,.15); color: #fff; }
        .fdds-badge-donor     { background: rgba(255,255,255,.15); color: #fff; }
        .fdds-badge-requester { background: rgba(255,255,255,.15); color: #fff; }

        /* Panels */
        .fdds-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.25rem 1.35rem; }
        .fdds-panel-title { font-weight: 700; font-size: .95rem; display: flex; align-items: center; gap: .4rem; margin-bottom: .25rem; }
        .fdds-panel-title i { color: #A6322F; }
        .fdds-row { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: .65rem 0; border-bottom: 1px solid #F5F2EF; font-size: .88rem; }
        .fdds-row:last-child { border-bottom: 0; }
        .fdds-row .k { color: #6B6862; display: flex; align-items: center; gap: .5rem; flex-shrink: 0; }
        .fdds-row .v { font-weight: 600; text-align: right; word-break: break-word; }

        /* Forms */
        .fdds-select { border: 1px solid #E4E1DC; border-radius: 10px; font-size: .88rem; padding: .6rem .85rem; flex: 1; }
        .fdds-select:focus { border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.12); }
        .fdds-btn-primary { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .6rem 1.3rem; font-weight: 700; font-size: .88rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; }
        .fdds-btn-primary:hover { background: #611B16; color: #fff; }
        .fdds-btn-danger { background: #fff; border: 1px solid #A6322F; color: #A6322F; border-radius: 10px; font-size: .82rem; font-weight: 700; padding: .5rem 1rem; display: inline-flex; align-items: center; gap: .4rem; }
        .fdds-btn-danger:hover { background: #A6322F; color: #fff; }
        .fdds-back { display: inline-flex; align-items: center; gap: .35rem; font-size: .85rem; font-weight: 600; color: #7A231D; text-decoration: none; margin-bottom: 1rem; }
        .fdds-back:hover { color: #611B16; text-decoration: underline; }
    </style>

    <div class="fdds">

        <a href="{{ route('admin.users.index') }}" class="fdds-back"><i class="bi bi-arrow-left"></i> Back to users</a>

        @if (session('success'))
            <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <!-- Profile banner -->
        <div class="fdds-banner">
            <div class="fdds-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
            <div style="position:relative;z-index:1;">
                <div class="eyebrow"><i class="bi bi-person-fill"></i> USER DETAIL</div>
                <h1>{{ $user->name }}</h1>
                <p class="sub">
                    <span><i class="bi bi-envelope"></i> {{ $user->email }}</span>
                    <span class="fdds-badge {{ $role['class'] }}"><i class="bi {{ $role['icon'] }}"></i> {{ $role['label'] }}</span>
                </p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="fdds-panel">
                    <p class="fdds-panel-title"><i class="bi bi-person-lines-fill"></i> Account Information</p>
                    <div class="mt-2">
                        <div class="fdds-row"><span class="k"><i class="bi bi-person"></i> Name</span><span class="v">{{ $user->name }}</span></div>
                        <div class="fdds-row"><span class="k"><i class="bi bi-envelope"></i> Email</span><span class="v">{{ $user->email }}</span></div>
                        <div class="fdds-row"><span class="k"><i class="bi bi-person-badge"></i> Role</span><span class="v text-capitalize">{{ $user->role }}</span></div>
                        <div class="fdds-row"><span class="k"><i class="bi bi-geo-alt"></i> City</span><span class="v">{{ $user->city ?? '—' }}</span></div>
                        <div class="fdds-row"><span class="k"><i class="bi bi-calendar-plus"></i> Joined</span><span class="v">{{ $user->created_at->toDisplay()->format('F j, Y') }}</span></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="fdds-panel mb-4">
                    <p class="fdds-panel-title"><i class="bi bi-arrow-left-right"></i> Change Role</p>
                    <form method="POST" action="{{ route('admin.users.role', $user) }}" class="d-flex gap-2 mt-3">
                        @csrf
                        @method('PATCH')
                        <select name="role" class="fdds-select">
                            <option value="donor" {{ $user->role === 'donor' ? 'selected' : '' }}>Donor</option>
                            <option value="requester" {{ $user->role === 'requester' ? 'selected' : '' }}>Requester</option>
                            <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>Admin</option>
                        </select>
                        <button type="submit" class="fdds-btn-primary"><i class="bi bi-check-lg"></i> Save</button>
                    </form>

                    @if ($user->id !== auth()->id())
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="mt-4 pt-3" style="border-top:1px solid #F5F2EF;" onsubmit="return confirm('Delete this user permanently?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="fdds-btn-danger"><i class="bi bi-trash3"></i> Delete User</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

    </div>

</x-landingPage.adminSidebar>
<x-landingPage.adminSidebar heading="Audit Log" subheading="Track admin actions across the platform">

    @php
        /*
        |--------------------------------------------------------------------------
        | Action styling — keyword-matched so any new action string you log
        | still gets a sensible color + icon. Add entries freely.
        |--------------------------------------------------------------------------
        */
        $actionStyles = [
            ['match' => ['approv', 'verif', 'activ', 'confirm'],      'badge' => 'success',   'icon' => 'bi-check-circle-fill'],
            ['match' => ['reject', 'deactiv', 'ban', 'suspend', 'declin'], 'badge' => 'danger', 'icon' => 'bi-x-circle-fill'],
            ['match' => ['creat', 'regist', 'add', 'post'],           'badge' => 'primary',   'icon' => 'bi-plus-circle-fill'],
            ['match' => ['updat', 'edit', 'chang', 'adjust'],         'badge' => 'warning',   'icon' => 'bi-pencil-fill'],
            ['match' => ['delet', 'remov'],                           'badge' => 'dark',      'icon' => 'bi-trash-fill'],
            ['match' => ['login', 'logout', 'auth', 'password'],     'badge' => 'secondary', 'icon' => 'bi-shield-lock-fill'],
            ['match' => ['export', 'download', 'report'],             'badge' => 'info',      'icon' => 'bi-file-earmark-arrow-down-fill'],
        ];

        $styleFor = function (string $action) use ($actionStyles): array {
            $a = strtolower($action);
            foreach ($actionStyles as $s) {
                foreach ($s['match'] as $m) {
                    if (str_contains($a, $m)) {
                        return $s;
                    }
                }
            }
            return ['badge' => 'secondary', 'icon' => 'bi-activity'];
        };
    @endphp

    <style>
        .fdda { color: #1C1C1E; }

        /* Banner — matches the admin dashboard */
        .fdda-banner { position: relative; overflow: hidden; background: #7A231D; border-radius: 20px; padding: 2.1rem 2.25rem; margin-bottom: 1.5rem; }
        .fdda-banner::after { content: ''; position: absolute; right: -60px; top: -60px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.06); }
        .fdda-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fdda-banner h1 { color: #fff; font-weight: 800; font-size: 1.9rem; margin: .3rem 0 .6rem; letter-spacing: -0.01em; }
        .fdda-banner p { color: rgba(255,255,255,.82); max-width: 36rem; margin: 0; }
        .fdda-banner .kpis { display: flex; gap: 2rem; margin-top: 1.1rem; }
        .fdda-banner .kpis .k { color: #fff; font-weight: 800; font-size: 1.25rem; }
        .fdda-banner .kpis .l { color: rgba(255,255,255,.7); font-size: .75rem; margin-left: .3rem; }

        /* Filter bar */
        .fdda-filterbar { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: .75rem .9rem; display: flex; gap: .6rem; margin-bottom: 1rem; flex-wrap: wrap; }
        .fdda-filterbar .input-wrap { position: relative; flex: 1 1 220px; }
        .fdda-filterbar .input-wrap i { position: absolute; left: .8rem; top: 50%; transform: translateY(-50%); color: #9A968F; font-size: .85rem; }
        .fdda-filterbar .form-control, .fdda-filterbar .form-select { border-radius: 10px; border-color: #EFEAE6; background: #FBF9F7; font-size: .85rem; }
        .fdda-filterbar .input-wrap .form-control { padding-left: 2.2rem; }
        .fdda-filterbar .btn-fdda { background: #7A231D; color: #fff; border: none; border-radius: 10px; font-weight: 700; font-size: .85rem; padding: .45rem 1.1rem; }
        .fdda-filterbar .btn-fdda:hover { background: #611B16; }
        .fdda-filterbar .btn-ghost { background: transparent; color: #7A231D; border: 1px solid #EFEAE6; border-radius: 10px; font-weight: 700; font-size: .85rem; padding: .45rem 1rem; text-decoration: none; display: inline-flex; align-items: center; gap: .35rem; }
        .fdda-filterbar .btn-ghost:hover { background: #FBF9F7; }

        /* Audit table */
        .fdda-table-card { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; overflow: hidden; }
        .fdda-table-card .table { margin-bottom: 0; }
        .fdda-table-card thead th { background: #FBF9F7; color: #9A968F; font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; border-bottom: 1px solid #F1EDE9; padding: .7rem 1.1rem; white-space: nowrap; }
        .fdda-table-card tbody td { padding: .75rem 1.1rem; border-bottom: 1px solid #F7F4F1; font-size: .83rem; vertical-align: middle; }
        .fdda-table-card tbody tr:last-child td { border-bottom: none; }
        .fdda-table-card tbody tr { transition: background .12s ease; }
        .fdda-table-card tbody tr:hover { background: #FBF9F7; }

        /* Action badge + icon chip */
        .fdda-act { display: inline-flex; align-items: center; gap: .45rem; white-space: nowrap; }
        .fdda-act .ic { width: 26px; height: 26px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-size: .72rem; flex-shrink: 0; }
        .fdda-act .nm { font-weight: 700; font-size: .8rem; color: #1C1C1E; }
        .ic-success   { background: #DFF3E6; color: #2F7B4C; }
        .ic-danger    { background: #FBE4E2; color: #A6322F; }
        .ic-primary   { background: #E3EDF9; color: #2C6BA6; }
        .ic-warning   { background: #FEF3D6; color: #92700F; }
        .ic-dark      { background: #EAE7E3; color: #1C1C1E; }
        .ic-secondary { background: #F1EFEC; color: #7A716F; }
        .ic-info      { background: #E0F2F5; color: #1F7A8C; }

        /* Admin chip */
        .fdda-admin { display: inline-flex; align-items: center; gap: .45rem; white-space: nowrap; }
        .fdda-admin .av { width: 24px; height: 24px; border-radius: 50%; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; font-size: .62rem; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .fdda-admin .nm { font-size: .8rem; color: #1C1C1E; font-weight: 600; }

        /* Time */
        .fdda-time { color: #9A968F; font-size: .76rem; white-space: nowrap; }
        .fdda-time i { margin-right: .25rem; }

        /* Empty state */
        .fdda-empty { text-align: center; padding: 3rem 1rem; color: #9A968F; }
        .fdda-empty .ic { width: 56px; height: 56px; border-radius: 16px; background: #F7F4F1; color: #A6322F; font-size: 1.4rem; display: inline-flex; align-items: center; justify-content: center; margin-bottom: .8rem; }
        .fdda-empty .t { font-weight: 700; color: #1C1C1E; margin-bottom: .2rem; }
        .fdda-empty .s { font-size: .82rem; }

        /* Pagination wrapper */
        .fdda-pagination { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-top: .9rem; font-size: .78rem; color: #6B6862; flex-wrap: wrap; }
    </style>

    <div class="fdda">

        <!-- Banner -->
        <div class="fdda-banner">
            <div class="eyebrow"><i class="bi bi-journal-text"></i> AUDIT LOG</div>
            <h1>Audit Log</h1>
            <p>A complete, tamper-evident trail of every admin action taken on the platform.</p>
            <div class="kpis">
                <span><span class="k">{{ number_format($logs->total()) }}</span><span class="l">total actions</span></span>
                <span><span class="k">{{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }}</span><span class="l">on this page</span></span>
            </div>
        </div>

        <!-- Filters -->
        <form method="GET" action="{{ route('admin.audit.index') }}" class="fdda-filterbar">
            <div class="input-wrap">
                <i class="bi bi-search"></i>
                <input type="text" name="q" class="form-control" placeholder="Search actions or descriptions…"
                       value="{{ request('q') }}">
            </div>
            <select name="action" class="form-select" style="max-width: 180px;">
                <option value="">All actions</option>
                <option value="approved"   {{ request('action') === 'approved' ? 'selected' : '' }}>Approvals</option>
                <option value="rejected"   {{ request('action') === 'rejected' ? 'selected' : '' }}>Rejections</option>
                <option value="created"    {{ request('action') === 'created' ? 'selected' : '' }}>Created</option>
                <option value="updated"    {{ request('action') === 'updated' ? 'selected' : '' }}>Updated</option>
                <option value="deleted"    {{ request('action') === 'deleted' ? 'selected' : '' }}>Deleted</option>
                <option value="login"      {{ request('action') === 'login' ? 'selected' : '' }}>Auth / Login</option>
            </select>
            <button type="submit" class="btn-fdda"><i class="bi bi-funnel-fill"></i> Filter</button>
            @if (request()->hasAny(['q', 'action']))
                <a href="{{ route('admin.audit.index') }}" class="btn-ghost"><i class="bi bi-x-circle"></i> Clear</a>
            @endif
        </form>

        <!-- Log table -->
        <div class="fdda-table-card">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th class="ps-3">Action</th>
                        <th>Description</th>
                        <th>By</th>
                        <th class="pe-3 text-end">When</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        @php $s = $styleFor($log->action); @endphp
                        <tr>
                            <td class="ps-3">
                                <span class="fdda-act">
                                    <span class="ic ic-{{ $s['badge'] }}"><i class="bi {{ $s['icon'] }}"></i></span>
                                    <span class="nm">{{ $log->action }}</span>
                                </span>
                            </td>
                            <td class="text-secondary small">{{ $log->description }}</td>
                            <td>
                                <span class="fdda-admin">
                                    <span class="av">{{ strtoupper(substr($log->admin->name ?? '?', 0, 1)) }}</span>
                                    <span class="nm">{{ $log->admin->name ?? '—' }}</span>
                                </span>
                            </td>
                            <td class="pe-3 text-end">
                                <span class="fdda-time" title="{{ $log->created_at->format('M d, Y h:i A') }}">
                                    <i class="bi bi-clock"></i>{{ $log->created_at->diffForHumans() }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="fdda-empty">
                                    <div class="ic"><i class="bi bi-journal-x"></i></div>
                                    <div class="t">No actions logged yet</div>
                                    <div class="s">Admin activity will appear here as it happens.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="fdda-pagination">
            <span>Showing {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} of {{ number_format($logs->total()) }} actions</span>
            <span>{{ $logs->withQueryString()->links() }}</span>
        </div>

    </div>

</x-landingPage.adminSidebar>
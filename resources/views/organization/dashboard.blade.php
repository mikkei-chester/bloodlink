<x-landingPage.orgSidebar heading="Organization Dashboard" subheading="Manage requests, stock, and donation drives">

    @php
        $statMeta = [
            'pendingRequests'   => ['label' => 'Awaiting Priority', 'sub' => 'Needs your confirmation', 'icon' => 'bi-hourglass-split', 'gradient' => 'linear-gradient(135deg,#E8B23A,#C98A0F)'],
            'totalStock'        => ['label' => 'Total Stock', 'sub' => 'units available', 'icon' => 'bi-droplet-half', 'gradient' => 'linear-gradient(135deg,#C85A54,#A6322F)'],
            'upcomingDrives'    => ['label' => 'Upcoming Drives', 'sub' => 'scheduled', 'icon' => 'bi-megaphone', 'gradient' => 'linear-gradient(135deg,#5B8DD9,#2C5FA3)'],
            'donationsThisWeek' => ['label' => 'Donations This Week', 'sub' => 'units collected', 'icon' => 'bi-check-circle-fill', 'gradient' => 'linear-gradient(135deg,#6FBF8B,#2F7B4C)'],
        ];

        $statusBadges = [
            'open'           => ['class' => 'fdo-badge-open', 'icon' => 'bi-inbox'],
            'awaiting_stock' => ['class' => 'fdo-badge-awaiting', 'icon' => 'bi-box-seam'],
            'fulfilled'      => ['class' => 'fdo-badge-fulfilled', 'icon' => 'bi-check-circle-fill'],
            'expired'        => ['class' => 'fdo-badge-expired', 'icon' => 'bi-clock-history'],
        ];

        $maxStock = max(1, collect($bloodTypes)->map(fn($t) => (int) ($stock[$t]->units_available ?? 0))->max());
        $lowStockThreshold = 5;
        $urgencyDot = ['low' => '#2F7B4C', 'medium' => '#E0A030', 'critical' => '#A6322F'];
    @endphp

    <style>
        .fdo { color: #1C1C1E; }

        /* ===== Banner ===== */
        .fdo-banner { position: relative; overflow: hidden; background: linear-gradient(120deg, #7A231D 0%, #8E2A23 60%, #7A231D 100%); border-radius: 20px; padding: 2.25rem 2.5rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap; }
        .fdo-banner::before { content: ''; position: absolute; right: -70px; top: -70px; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.07); }
        .fdo-banner::after { content: ''; position: absolute; right: 90px; bottom: -110px; width: 180px; height: 180px; border-radius: 50%; background: rgba(255,255,255,.05); }
        .fdo-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .78rem; letter-spacing: .06em; text-transform: uppercase; display: flex; align-items: center; gap: .4rem; position: relative; z-index: 1; }
        .fdo-banner h1 { color: #fff; font-weight: 800; font-size: 2rem; margin: .3rem 0 .5rem; letter-spacing: -0.015em; position: relative; z-index: 1; }
        .fdo-banner p { color: rgba(255,255,255,.78); font-size: .88rem; margin: 0; max-width: 34rem; position: relative; z-index: 1; }
        .fdo-banner-actions { display: flex; gap: .6rem; position: relative; z-index: 1; }
        .fdo-btn-ghost { background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25); color: #fff; border-radius: 10px; padding: .65rem 1.2rem; font-weight: 700; font-size: .84rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; }
        .fdo-btn-ghost:hover { background: rgba(255,255,255,.24); color: #fff; }
        .fdo-btn-white { background: #fff; border: 0; color: #7A231D; border-radius: 10px; padding: .65rem 1.2rem; font-weight: 700; font-size: .84rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; }
        .fdo-btn-white:hover { background: #FDEDEF; color: #7A231D; }

        /* ===== Alerts ===== */
        .fdo-alert { border-radius: 12px; padding: .85rem 1.1rem; font-size: .88rem; font-weight: 600; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .55rem; }
        .fdo-alert-success { background: #DFF3E6; color: #2F7B4C; }
        .fdo-alert-warning { background: #FEF3D6; color: #92700F; }

        /* ===== KPI cards ===== */
        .fdo-kpi { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.15rem 1.25rem; height: 100%; display: flex; align-items: flex-start; gap: .9rem; transition: box-shadow .15s ease, transform .15s ease; position: relative; overflow: hidden; }
        .fdo-kpi:hover { box-shadow: 0 10px 24px rgba(28,28,30,.07); transform: translateY(-2px); }
        .fdo-kpi .ic { width: 46px; height: 46px; border-radius: 12px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; color: #fff; }
        .fdo-kpi .num { font-weight: 800; font-size: 1.5rem; line-height: 1.1; letter-spacing: -0.01em; }
        .fdo-kpi .lbl { font-weight: 700; font-size: .82rem; }
        .fdo-kpi .sub { color: #9A968F; font-size: .74rem; margin-top: .1rem; }
        .fdo-kpi .auto-tag { position: absolute; top: .7rem; right: .8rem; font-size: .62rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: #2F7B4C; background: #DFF3E6; padding: .15rem .5rem; border-radius: 999px; }

        /* ===== Sections ===== */
        .fdo-section { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: .9rem; }
        .fdo-section-title { font-weight: 700; font-size: 1.05rem; display: flex; align-items: center; gap: .5rem; margin-bottom: 0; }
        .fdo-section-title i { color: #A6322F; }
        .fdo-section-link { font-size: .8rem; font-weight: 700; color: #7A231D; text-decoration: none; white-space: nowrap; }
        .fdo-section-link:hover { color: #611B16; text-decoration: underline; }

        /* ===== Table ===== */
        .fdo-table-wrap { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; overflow: hidden; }
        .fdo-table { width: 100%; margin-bottom: 0; font-size: .88rem; }
        .fdo-table thead th { background: #FAF8F6; color: #9A968F; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; padding: .8rem 1rem; border-bottom: 1px solid #F1EDE9; white-space: nowrap; }
        .fdo-table tbody td { padding: .85rem 1rem; border-bottom: 1px solid #F5F2EF; vertical-align: middle; }
        .fdo-table tbody tr:last-child td { border-bottom: 0; }
        .fdo-table tbody tr { transition: background .12s ease; }
        .fdo-table tbody tr:hover { background: #FAF8F6; }
        .fdo-rq-name { font-weight: 700; }
        .fdo-rq-sub { color: #9A968F; font-size: .74rem; }
        .fdo-bt-chip { display: inline-flex; min-width: 36px; height: 30px; padding: 0 .5rem; align-items: center; justify-content: center; border-radius: 8px; background: linear-gradient(135deg, #C85A54, #A6322F); color: #fff; font-weight: 800; font-size: .8rem; }

        .fdo-badge { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; }
        .fdo-badge-open      { background: #FEF3D6; color: #92700F; }
        .fdo-badge-awaiting  { background: #DCEAFB; color: #2C5FA3; }
        .fdo-badge-fulfilled { background: #DFF3E6; color: #2F7B4C; }
        .fdo-badge-expired   { background: #F1EDE9; color: #6B6862; }
        .fdo-urgency { display: inline-flex; align-items: center; gap: .4rem; font-size: .82rem; font-weight: 700; }
        .fdo-urgency .udot { width: 8px; height: 8px; border-radius: 50%; }
        .fdo-urgency-tag { color: #9A968F; font-weight: 600; font-size: .72rem; }

        /* ===== Buttons / inputs ===== */
        .fdo-btn-primary { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .6rem 1.2rem; font-weight: 700; font-size: .85rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; }
        .fdo-btn-primary:hover { background: #611B16; color: #fff; }
        .fdo-btn-sm { background: #7A231D; border: 0; color: #fff; border-radius: 8px; font-size: .76rem; font-weight: 700; padding: .4rem .9rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .3rem; }
        .fdo-btn-sm:hover { background: #611B16; color: #fff; }
        .fdo-btn-outline-sm { border: 1px solid #7A231D; color: #7A231D; background: #fff; border-radius: 8px; font-size: .76rem; font-weight: 600; padding: .4rem .9rem; white-space: nowrap; text-decoration: none; display: inline-flex; align-items: center; gap: .3rem; }
        .fdo-btn-outline-sm:hover { background: #7A231D; color: #fff; }
        .fdo-input, .fdo-select { border: 1px solid #E4E1DC; border-radius: 10px; font-size: .88rem; padding: .6rem .85rem; }
        .fdo-input-sm { border: 1px solid #E4E1DC; border-radius: 8px; font-size: .82rem; padding: .4rem .7rem; height: auto; }
        .fdo-input:focus, .fdo-select:focus, .fdo-input-sm:focus { border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.12); }
        .fdo-label { font-size: .72rem; font-weight: 700; color: #4A4744; margin-bottom: .3rem; }

        /* ===== Panels ===== */
        .fdo-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.35rem 1.5rem; }
        .fdo-panel-title { font-weight: 700; font-size: .95rem; display: flex; align-items: center; gap: .45rem; margin-bottom: 1rem; }
        .fdo-panel-title i { color: #A6322F; }
        .fdo-panel-sub { color: #9A968F; font-size: .76rem; font-weight: 500; }

        /* ===== Stock rows (read-only, auto-tracked) ===== */
        .fdo-stock-row { display: flex; align-items: center; gap: .8rem; padding: .55rem 0; border-bottom: 1px solid #F5F2EF; }
        .fdo-stock-row:last-child { border-bottom: 0; }
        .fdo-stock-bt { width: 44px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; height: 32px; border-radius: 8px; background: linear-gradient(135deg, #C85A54, #A6322F); color: #fff; font-weight: 800; font-size: .82rem; }
        .fdo-stock-bar { flex: 1; height: 8px; background: #F1EDE9; border-radius: 999px; overflow: hidden; min-width: 60px; }
        .fdo-stock-bar .fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #C85A54, #A6322F); transition: width .4s ease; }
        .fdo-stock-meta { flex-shrink: 0; text-align: right; min-width: 96px; }
        .fdo-stock-num { font-weight: 800; font-size: .95rem; display: block; line-height: 1.1; }
        .fdo-stock-num.low { color: #A6322F; }
        .fdo-stock-src { font-size: .68rem; color: #9A968F; display: block; }

        /* ===== Drive cards ===== */
        .fdo-drive { display: flex; gap: 1rem; align-items: flex-start; padding: 1rem 0; border-bottom: 1px solid #F5F2EF; }
        .fdo-drive:last-child { border-bottom: 0; }
        .fdo-drive-date { flex-shrink: 0; width: 54px; text-align: center; background: #FBE3E1; border-radius: 12px; padding: .5rem 0; }
        .fdo-drive-date .m { display: block; font-size: .68rem; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: #A6322F; }
        .fdo-drive-date .d { display: block; font-size: 1.25rem; font-weight: 800; color: #7A231D; line-height: 1.1; }
        .fdo-drive-body { flex: 1; min-width: 0; }
        .fdo-drive-title { font-weight: 700; font-size: .92rem; }
        .fdo-drive-meta { color: #6B6862; font-size: .78rem; margin-top: .15rem; display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
        .fdo-drive-desc { font-size: .82rem; color: #4A4744; margin: .4rem 0 0; }
        .fdo-drive-count { flex-shrink: 0; }

        .fdo-log-form { background: #FAF8F6; border: 1px solid #F1EDE9; border-radius: 12px; padding: .9rem 1rem; margin-top: .75rem; }
        .fdo-log-form .fdo-label { color: #6B6862; }

        /* ===== Pagination ===== */
        .fdo-pagination .page-link { color: #7A231D; border: 1px solid #EFEAE6; font-size: .85rem; font-weight: 600; padding: .45rem .8rem; }
        .fdo-pagination .page-item.active .page-link { background: #7A231D; border-color: #7A231D; color: #fff; }
        .fdo-pagination .page-item.disabled .page-link { color: #B8B3AC; background: #FAF8F6; }
        .fdo-pagination .page-link:focus { box-shadow: 0 0 0 3px rgba(122,35,29,.12); }

        @media (max-width: 575.98px) {
            .fdo-banner { padding: 1.75rem 1.5rem; }
        }
    </style>

    <div class="fdo">

        <!-- ===== Welcome banner ===== -->
        <div class="fdo-banner">
            <div>
                <div class="eyebrow"><i class="bi bi-hospital"></i> Organization Dashboard &middot; {{ now()->format('l, F j') }}</div>
                <h1>Welcome back, {{ auth()->user()->name ?? 'Organization' }}</h1>
                <p>Here's what's happening with your blood bank today.</p>
            </div>
            <div class="fdo-banner-actions">
                <a href="#stock" class="fdo-btn-ghost"><i class="bi bi-box-seam"></i> View Stock</a>
                <button type="button" class="fdo-btn-white" data-bs-toggle="collapse" data-bs-target="#newDriveForm"><i class="bi bi-plus-lg"></i> New Drive</button>
            </div>
        </div>

        @if (session('success'))
            <div class="fdo-alert fdo-alert-success"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
        @endif

        @if ($stats['pendingRequests'] > 0)
            <div class="fdo-alert fdo-alert-warning">
                <i class="bi bi-exclamation-triangle-fill"></i>
                {{ $stats['pendingRequests'] }} request{{ $stats['pendingRequests'] > 1 ? 's' : '' }} awaiting priority confirmation — review below.
            </div>
        @endif

        <!-- ===== KPI cards ===== -->
        <div class="row g-3 mb-4">
            @foreach ($statMeta as $key => $meta)
                <div class="col-6 col-md-3">
                    <div class="fdo-kpi">
                        @if ($key === 'totalStock')
                            <span class="auto-tag"><i class="bi bi-arrow-repeat me-1"></i>Auto</span>
                        @endif
                        <div class="ic" style="background: {{ $meta['gradient'] }};"><i class="bi {{ $meta['icon'] }}"></i></div>
                        <div>
                            <div class="num">{{ $stats[$key] }}</div>
                            <div class="lbl">{{ $meta['label'] }}</div>
                            <div class="sub">{{ $meta['sub'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- ===== New drive form (collapsible) ===== -->
        <div id="newDriveForm" class="collapse mb-4">
            <div class="fdo-panel">
                <p class="fdo-panel-title"><i class="bi bi-calendar-plus"></i> Post a New Drive <span class="fdo-panel-sub ms-1">— announce a donation event to donors near you</span></p>
                <form method="POST" action="{{ route('organization.drives.store') }}">
                    @csrf
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="fdo-label">Title</label>
                            <input type="text" name="title" class="fdo-input form-control" placeholder="e.g. Community Blood Drive" required>
                        </div>
                        <div class="col-md-6">
                            <label class="fdo-label">City</label>
                            <input type="text" name="city" class="fdo-input form-control" placeholder="e.g. Davao City" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="fdo-label">Description</label>
                        <textarea name="description" class="fdo-input form-control" rows="2" placeholder="Optional details about the drive..."></textarea>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="fdo-label">Date</label>
                            <input type="date" name="date" class="fdo-input form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="fdo-label">Start Time</label>
                            <input type="time" name="start_time" class="fdo-input form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="fdo-label">End Time</label>
                            <input type="time" name="end_time" class="fdo-input form-control">
                        </div>
                    </div>
                    <button type="submit" class="fdo-btn-primary"><i class="bi bi-send"></i> Post Drive</button>
                </form>
            </div>
        </div>

        <!-- ===== Requests ===== -->
        <div id="requests" class="mb-4">
            <div class="fdo-section">
                <p class="fdo-section-title"><i class="bi bi-clipboard2-pulse"></i> Blood Requests Targeting You</p>
                <span class="fdo-panel-sub">{{ $requests->total() }} total</span>
            </div>
            <div class="fdo-table-wrap">
                <div class="table-responsive">
                    <table class="fdo-table">
                        <thead>
                            <tr>
                                <th class="ps-3">Requester</th>
                                <th>Type</th>
                                <th>Units</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th class="pe-3">Confirm Priority</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($requests as $req)
                                @php
                                    $sb = $statusBadges[$req->status] ?? ['class' => 'fdo-badge-expired', 'icon' => 'bi-question-circle'];
                                    $urgency = $req->priority_confirmed ? $req->confirmed_urgency : $req->urgency;
                                @endphp
                                <tr>
                                    <td class="ps-3">
                                        <div class="fdo-rq-name">{{ $req->requester->name ?? '—' }}</div>
                                    </td>
                                    <td><span class="fdo-bt-chip">{{ $req->blood_type_needed }}</span></td>
                                    <td>{{ $req->units_needed }}</td>
                                    <td><span class="fdo-badge {{ $sb['class'] }}"><i class="bi {{ $sb['icon'] }}"></i> {{ ucfirst(str_replace('_', ' ', $req->status)) }}</span></td>
                                    <td>
                                        <span class="fdo-urgency">
                                            <span class="udot" style="background: {{ $urgencyDot[$urgency] ?? '#9A968F' }};"></span>
                                            {{ ucfirst($urgency) }}
                                            <span class="fdo-urgency-tag">({{ $req->priority_confirmed ? 'confirmed' : 'initial' }})</span>
                                        </span>
                                    </td>
                                    <td class="pe-3">
                                        @unless ($req->priority_confirmed)
                                            <form method="POST" action="{{ route('organization.requests.priority', $req) }}" class="d-flex gap-2">
                                                @csrf
                                                <select name="confirmed_urgency" class="fdo-input-sm form-select form-select-sm">
                                                    <option value="low" {{ $req->confirmed_urgency === 'low' ? 'selected' : '' }}>Low</option>
                                                    <option value="medium" {{ $req->confirmed_urgency === 'medium' ? 'selected' : '' }}>Medium</option>
                                                    <option value="critical" {{ $req->confirmed_urgency === 'critical' ? 'selected' : '' }}>Critical</option>
                                                </select>
                                                <button type="submit" class="fdo-btn-sm"><i class="bi bi-check-lg"></i> Confirm</button>
                                            </form>
                                        @else
                                            <span class="fdo-panel-sub"><i class="bi bi-check2-all me-1"></i>Confirmed</span>
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-secondary py-4">No requests yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-2 fdo-pagination">{{ $requests->links() }}</div>
        </div>

        <!-- ===== Stock + Drives side by side ===== -->
        <div class="row g-4 mb-2">

            <!-- Stock: auto-tracked, read-only -->
            <div class="col-lg-5" id="stock">
                <div class="fdo-panel h-100">
                    <p class="fdo-panel-title">
                        <i class="bi bi-box-seam"></i> Blood Stock
                        <span class="fdo-panel-sub ms-1">— auto-tracked, no manual entry</span>
                    </p>
                    @foreach ($bloodTypes as $type)
                        @php
                            $units = (int) ($stock[$type]->units_available ?? 0);
                            $isLow = $units < $lowStockThreshold;
                            $pct = round($units / $maxStock * 100);
                        @endphp
                        <div class="fdo-stock-row">
                            <span class="fdo-stock-bt">{{ $type }}</span>
                            <div class="fdo-stock-bar"><div class="fill" style="width: {{ $pct }}%;"></div></div>
                            <div class="fdo-stock-meta">
                                <span class="fdo-stock-num {{ $isLow ? 'low' : '' }}">{{ $units }}</span>
                                <span class="fdo-stock-src">unit{{ $units == 1 ? '' : 's' }} on hand</span>
                            </div>
                        </div>
                    @endforeach
                    <p class="fdo-panel-sub mt-3 mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        Stock updates automatically when donations are logged and requests are fulfilled.
                        Types under {{ $lowStockThreshold }} units are flagged as low.
                    </p>
                </div>
            </div>

            <!-- Drives -->
            <div class="col-lg-7" id="drives">
                <div class="fdo-panel h-100">
                    <p class="fdo-panel-title">
                        <i class="bi bi-megaphone"></i> Donation Drives
                        <span class="fdo-panel-sub ms-1">— {{ $drives->count() }} posted</span>
                    </p>

                    @forelse ($drives as $drive)
                        <div class="fdo-drive">
                            <div class="fdo-drive-date">
                                <span class="m">{{ $drive->date->format('M') }}</span>
                                <span class="d">{{ $drive->date->format('j') }}</span>
                            </div>
                            <div class="fdo-drive-body">
                                <div class="fdo-drive-title">{{ $drive->title }}</div>
                                <div class="fdo-drive-meta">
                                    <span><i class="bi bi-geo-alt"></i> {{ $drive->city }}</span>
                                    @if ($drive->start_time)
                                        <span><i class="bi bi-clock"></i> {{ $drive->start_time }}–{{ $drive->end_time }}</span>
                                    @endif
                                </div>
                                @if ($drive->description)
                                    <p class="fdo-drive-desc">{{ $drive->description }}</p>
                                @endif

                                <div class="fdo-log-form">
                                    <p class="fdo-panel-title" style="font-size:.8rem;margin-bottom:.6rem;"><i class="bi bi-journal-plus"></i> Log a donation</p>
                                    <form method="POST" action="{{ route('organization.drives.log', $drive) }}" class="row g-2 align-items-end">
                                        @csrf
                                        <div class="col-4 col-md-3">
                                            <label class="fdo-label">Type</label>
                                            <select name="blood_type" class="fdo-input-sm form-select form-select-sm w-100" required>
                                                @foreach ($bloodTypes as $type)
                                                    <option value="{{ $type }}">{{ $type }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-4 col-md-2">
                                            <label class="fdo-label">Units</label>
                                            <input type="number" name="units_donated" min="1" value="1" class="fdo-input-sm form-control w-100" required>
                                        </div>
                                        <div class="col-4 col-md-3">
                                            <label class="fdo-label">Donor ID</label>
                                            <input type="number" name="donor_id" class="fdo-input-sm form-control w-100" placeholder="Walk-in">
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <div class="form-check" style="padding-top:.35rem;">
                                                <input type="hidden" name="attended" value="0">
                                                <input type="checkbox" name="attended" value="1" checked class="form-check-input" id="attended{{ $drive->id }}">
                                                <label class="form-check-label small" for="attended{{ $drive->id }}">Attended</label>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <button type="submit" class="fdo-btn-sm w-100"><i class="bi bi-plus-lg"></i> Log</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <span class="fdo-badge fdo-badge-fulfilled fdo-drive-count"><i class="bi bi-droplet-fill"></i> {{ $drive->drive_donations_count }}</span>
                        </div>
                    @empty
                        <p class="text-secondary small mb-0">No drives posted yet. Click "New Drive" to announce one.</p>
                    @endforelse
                </div>
            </div>
        </div>

    </div>

</x-landingPage.orgSidebar>
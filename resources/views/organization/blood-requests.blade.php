<x-landingPage.orgSidebar heading="Blood Requests" subheading="Review, prioritize, and dispatch incoming blood requests">

    @php
        $statusBadges = [
            'open'           => ['class' => 'fdo-badge-open', 'icon' => 'bi-inbox'],
            'awaiting_stock' => ['class' => 'fdo-badge-awaiting', 'icon' => 'bi-box-seam'],
            'fulfilled'      => ['class' => 'fdo-badge-fulfilled', 'icon' => 'bi-check-circle-fill'],
            'expired'        => ['class' => 'fdo-badge-expired', 'icon' => 'bi-clock-history'],
        ];

        $urgencyDot = ['low' => '#2F7B4C', 'medium' => '#E0A030', 'critical' => '#A6322F'];

        $filterStatus = request('status', 'all');
        $filterUrgency = request('urgency', 'all');
        $filterType = request('blood_type', 'all');
        $filterSearch = request('search', '');

        $filterMeta = [
            'all'            => ['label' => 'All Requests',      'icon' => 'bi-collection',     'gradient' => 'linear-gradient(135deg,#5B8DD9,#2C5FA3)'],
            'open'           => ['label' => 'Open',              'icon' => 'bi-inbox',          'gradient' => 'linear-gradient(135deg,#E8B23A,#C98A0F)'],
            'awaiting_stock' => ['label' => 'Awaiting Stock',    'icon' => 'bi-box-seam',       'gradient' => 'linear-gradient(135deg,#5B8DD9,#2C5FA3)'],
            'fulfilled'      => ['label' => 'Fulfilled',         'icon' => 'bi-check-circle',   'gradient' => 'linear-gradient(135deg,#6FBF8B,#2F7B4C)'],
            'expired'        => ['label' => 'Expired',           'icon' => 'bi-clock-history',  'gradient' => 'linear-gradient(135deg,#B8B3AC,#6B6862)'],
        ];

        /* Rule-based urgency suggestion (same rule as dashboard) */
        $suggestUrgency = fn($req) => ((int) $req->units_needed) >= 5 ? 'critical'
            : (((int) $req->units_needed) >= 3 ? 'medium' : 'low');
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
        .fdo-btn-ghost { background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25); color: #fff; border-radius: 10px; padding: .65rem 1.2rem; font-weight: 700; font-size: .84rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; position: relative; z-index: 1; }
        .fdo-btn-ghost:hover { background: rgba(255,255,255,.24); color: #fff; }

        /* ===== Alerts ===== */
        .fdo-alert { border-radius: 12px; padding: .85rem 1.1rem; font-size: .88rem; font-weight: 600; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .55rem; }
        .fdo-alert-success { background: #DFF3E6; color: #2F7B4C; }
        .fdo-alert-warning { background: #FEF3D6; color: #92700F; }
        .fdo-alert-danger { background: #FBE3E1; color: #A6322F; }

        /* ===== Filter pills ===== */
        .fdo-pill-row { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: 1.25rem; }
        .fdo-pill { display: inline-flex; align-items: center; gap: .45rem; border: 1px solid #EFEAE6; background: #fff; color: #4A4744; font-size: .82rem; font-weight: 700; padding: .5rem 1rem; border-radius: 999px; text-decoration: none; transition: all .12s ease; }
        .fdo-pill i { font-size: .85rem; }
        .fdo-pill:hover { border-color: #7A231D; color: #7A231D; }
        .fdo-pill.active { background: #7A231D; border-color: #7A231D; color: #fff; }
        .fdo-pill .cnt { font-size: .7rem; font-weight: 800; background: #F1EDE9; color: #6B6862; border-radius: 999px; padding: .1rem .5rem; }
        .fdo-pill.active .cnt { background: rgba(255,255,255,.2); color: #fff; }

        /* ===== Filter toolbar ===== */
        .fdo-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.35rem 1.5rem; }
        .fdo-toolbar { display: flex; gap: .75rem; flex-wrap: wrap; align-items: flex-end; }
        .fdo-toolbar .fld { display: flex; flex-direction: column; gap: .3rem; }
        .fdo-label { font-size: .72rem; font-weight: 700; color: #4A4744; }
        .fdo-input, .fdo-select { border: 1px solid #E4E1DC; border-radius: 10px; font-size: .88rem; padding: .6rem .85rem; background: #fff; }
        .fdo-input:focus, .fdo-select:focus { border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.12); outline: 0; }
        .fdo-input-sm { border: 1px solid #E4E1DC; border-radius: 8px; font-size: .82rem; padding: .4rem .7rem; height: auto; background: #fff; }
        .fdo-input-sm:focus { border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.12); outline: 0; }

        /* ===== Buttons ===== */
        .fdo-btn-primary { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .6rem 1.2rem; font-weight: 700; font-size: .85rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; }
        .fdo-btn-primary:hover { background: #611B16; color: #fff; }
        .fdo-btn-sm { background: #7A231D; border: 0; color: #fff; border-radius: 8px; font-size: .76rem; font-weight: 700; padding: .4rem .9rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .3rem; }
        .fdo-btn-sm:hover { background: #611B16; color: #fff; }
        .fdo-btn-sm-muted { background: #C9C4BD; }
        .fdo-btn-sm-muted:hover { background: #B8B3AC; }
        .fdo-btn-sm:disabled { background: #C9C4BD; cursor: not-allowed; }
        .fdo-btn-outline-sm { border: 1px solid #7A231D; color: #7A231D; background: #fff; border-radius: 8px; font-size: .76rem; font-weight: 600; padding: .4rem .9rem; white-space: nowrap; text-decoration: none; display: inline-flex; align-items: center; gap: .3rem; }
        .fdo-btn-outline-sm:hover { background: #7A231D; color: #fff; }
        .fdo-btn-reset { border: 1px solid #E4E1DC; color: #6B6862; background: #fff; border-radius: 10px; padding: .6rem 1rem; font-weight: 600; font-size: .84rem; white-space: nowrap; text-decoration: none; display: inline-flex; align-items: center; gap: .35rem; }
        .fdo-btn-reset:hover { background: #FAF8F6; color: #4A4744; }

        /* ===== Stat strip ===== */
        .fdo-stat { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: 1rem 1.15rem; height: 100%; display: flex; align-items: center; gap: .8rem; }
        .fdo-stat .sic { width: 40px; height: 40px; border-radius: 11px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1rem; color: #fff; }
        .fdo-stat .snum { font-weight: 800; font-size: 1.3rem; line-height: 1.1; }
        .fdo-stat .slbl { font-weight: 700; font-size: .76rem; color: #4A4744; }
        .fdo-stat .ssub { color: #9A968F; font-size: .7rem; }

        /* ===== Table ===== */
        .fdo-table-wrap { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; overflow: hidden; }
        .fdo-table { width: 100%; margin-bottom: 0; font-size: .88rem; }
        .fdo-table thead th { background: #FAF8F6; color: #9A968F; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; padding: .8rem 1rem; border-bottom: 1px solid #F1EDE9; white-space: nowrap; }
        .fdo-table tbody td { padding: .85rem 1rem; border-bottom: 1px solid #F5F2EF; vertical-align: middle; }
        .fdo-table tbody tr:last-child td { border-bottom: 0; }
        .fdo-table tbody tr { transition: background .12s ease; }
        .fdo-table tbody tr:hover { background: #FAF8F6; }
        .fdo-table tbody tr.row-critical { background: #FDF6F5; }
        .fdo-table tbody tr.row-critical:hover { background: #FBEAE8; }
        .fdo-rq-name { font-weight: 700; }
        .fdo-rq-sub { color: #9A968F; font-size: .74rem; }
        .fdo-rq-note { color: #6B6862; font-size: .78rem; max-width: 220px; }
        .fdo-bt-chip { display: inline-flex; min-width: 36px; height: 30px; padding: 0 .5rem; align-items: center; justify-content: center; border-radius: 8px; background: linear-gradient(135deg, #C85A54, #A6322F); color: #fff; font-weight: 800; font-size: .8rem; }
        .fdo-days-left { color: #9A968F; font-size: .72rem; white-space: nowrap; }
        .fdo-days-left.urgent { color: #A6322F; font-weight: 700; }

        .fdo-badge { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; }
        .fdo-badge-open      { background: #FEF3D6; color: #92700F; }
        .fdo-badge-awaiting  { background: #DCEAFB; color: #2C5FA3; }
        .fdo-badge-fulfilled { background: #DFF3E6; color: #2F7B4C; }
        .fdo-badge-expired   { background: #F1EDE9; color: #6B6862; }
        .fdo-urgency { display: inline-flex; align-items: center; gap: .4rem; font-size: .82rem; font-weight: 700; white-space: nowrap; }
        .fdo-urgency .udot { width: 8px; height: 8px; border-radius: 50%; }
        .fdo-urgency-tag { color: #9A968F; font-weight: 600; font-size: .72rem; }
        .fdo-suggest { color: #2C5FA3; font-weight: 700; font-size: .72rem; white-space: nowrap; }
        .fdo-panel-sub { color: #9A968F; font-size: .76rem; font-weight: 500; }

        /* ===== Empty state ===== */
        .fdo-empty { text-align: center; padding: 3.5rem 1rem; }
        .fdo-empty .eic { width: 64px; height: 64px; border-radius: 18px; background: #FBE3E1; color: #A6322F; font-size: 1.6rem; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; }
        .fdo-empty .etitle { font-weight: 800; font-size: 1.05rem; }
        .fdo-empty .esub { color: #9A968F; font-size: .85rem; margin-top: .3rem; }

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

        <!-- ===== Page banner ===== -->
        <div class="fdo-banner">
            <div>
                <div class="eyebrow"><i class="bi bi-clipboard2-pulse"></i> Blood Requests &middot; {{ now()->format('l, F j') }}</div>
                <h1>Incoming Requests</h1>
                <p>Confirm priority, monitor stock coverage, and dispatch units — each request expires on the date the requester specified.</p>
            </div>
            <div class="fdo-banner-actions">
                <a href="{{ route('organization.stock.index') }}" class="fdo-btn-ghost"><i class="bi bi-box-seam"></i> Check Stock</a>
            </div>
        </div>

        @if (session('success'))
            <div class="fdo-alert fdo-alert-success"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="fdo-alert fdo-alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}</div>
        @endif

        @if (($counts['open'] ?? 0) > 0)
            <div class="fdo-alert fdo-alert-warning">
                <i class="bi bi-exclamation-triangle-fill"></i>
                {{ $counts['open'] }} request{{ ($counts['open'] ?? 0) > 1 ? 's' : '' }} currently open — confirm priority to unlock dispatch.
            </div>
        @endif

        <!-- ===== Status stat strip ===== -->
        <div class="row g-3 mb-4">
            @foreach ($filterMeta as $key => $meta)
                <div class="col-6 col-md">
                    <a href="{{ route('organization.requests.index', array_merge(request()->query(), ['status' => $key, 'page' => null])) }}"
                       class="text-decoration-none">
                        <div class="fdo-stat {{ $filterStatus === $key ? 'border-danger' : '' }}" @if ($filterStatus === $key) style="border-color:#7A231D !important;" @endif>
                            <div class="sic" style="background: {{ $meta['gradient'] }};"><i class="bi {{ $meta['icon'] }}"></i></div>
                            <div>
                                <div class="snum">{{ $counts[$key] ?? $requests->total() }}</div>
                                <div class="slbl">{{ $meta['label'] }}</div>
                                <div class="ssub">{{ $key === 'all' ? 'total requests' : 'in this state' }}</div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <!-- ===== Filters ===== -->
        <div class="fdo-panel mb-4">
            <form method="GET" action="{{ route('organization.requests.index') }}" class="fdo-toolbar">
                <input type="hidden" name="status" value="{{ $filterStatus }}">

                <div class="fld flex-grow-1" style="min-width: 220px;">
                    <label class="fdo-label">Search requester</label>
                    <input type="text" name="search" value="{{ $filterSearch }}" class="fdo-input form-control" placeholder="Name of requester...">
                </div>

                <div class="fld">
                    <label class="fdo-label">Urgency</label>
                    <select name="urgency" class="fdo-select form-select">
                        <option value="all" {{ $filterUrgency === 'all' ? 'selected' : '' }}>All priorities</option>
                        @foreach (['low', 'medium', 'critical'] as $u)
                            <option value="{{ $u }}" {{ $filterUrgency === $u ? 'selected' : '' }}>{{ ucfirst($u) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="fld">
                    <label class="fdo-label">Blood type</label>
                    <select name="blood_type" class="fdo-select form-select">
                        <option value="all" {{ $filterType === 'all' ? 'selected' : '' }}>All types</option>
                        @foreach ($bloodTypes as $type)
                            <option value="{{ $type }}" {{ $filterType === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="fdo-btn-primary"><i class="bi bi-funnel"></i> Filter</button>
                <a href="{{ route('organization.requests.index') }}" class="fdo-btn-reset"><i class="bi bi-x-circle"></i> Reset</a>
            </form>
        </div>

        <!-- ===== Requests table ===== -->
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
                            <th>Requested</th>
                            <th class="pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($requests as $req)
                            @php
                                $sb = $statusBadges[$req->status] ?? ['class' => 'fdo-badge-expired', 'icon' => 'bi-question-circle'];
                                $urgency = $req->priority_confirmed ? $req->confirmed_urgency : $req->urgency;
                                $daysLeft = $req->expires_at ? (int) floor(now()->startOfDay()->diffInDays($req->expires_at->copy()->startOfDay(), false)) : null;
                                $suggested = $suggestUrgency($req);
                                $isCriticalRow = !$req->priority_confirmed && $req->status === 'open';
                            @endphp
                            <tr class="{{ $isCriticalRow ? 'row-critical' : '' }}">
                                <td class="ps-3">
                                    <div class="fdo-rq-name">
                                        <a href="{{ route('organization.requests.show', $req) }}" style="color: #1C1C1E; text-decoration: none; font-weight: 700;">
                                            {{ $req->requester->name ?? '—' }}
                                        </a>
                                    </div>
                                    <div class="fdo-rq-sub">
                                        @if ($req->requester?->phone)
                                            <i class="bi bi-telephone"></i> {{ $req->requester->phone }}
                                        @elseif ($req->requester)
                                            <i class="bi bi-envelope"></i> {{ $req->requester->email }}
                                        @else
                                            Deleted account
                                        @endif
                                    </div>
                                    <a href="{{ route('organization.requests.show', $req) }}" class="fdo-rq-sub d-block mt-1" style="color:#7A231D;">
                                        <i class="bi bi-eye"></i> View full details
                                    </a>
                                    @if ($req->document_path)
                                        <a href="{{ route('organization.requests.document', $req) }}" target="_blank" class="fdo-rq-sub d-block mt-1" style="color:#2C5FA3;">
                                            <i class="bi bi-file-earmark-text"></i> View proof document
                                        </a>
                                    @endif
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
                                    @unless ($req->priority_confirmed)
                                        <div class="fdo-suggest">
                                            <i class="bi bi-magic"></i> Suggested: {{ ucfirst($suggested) }}
                                            @if ($req->urgency !== $suggested)
                                                (requester said {{ ucfirst($req->urgency) }})
                                            @endif
                                        </div>
                                    @endunless
                                </td>
                                <td>
                                    <div class="fdo-days-left {{ $daysLeft !== null && $daysLeft <= 5 && $req->status === 'open' ? 'urgent' : '' }}">
                                        <i class="bi bi-calendar3"></i>
                                        @if ($req->status === 'expired')
                                            expired {{ $req->expires_at ? $req->expires_at->format('M j') : $req->created_at->toDisplay()->format('M j') }}
                                        @else
                                            {{ $req->created_at->toDisplay()->format('M j') }}
                                            @if ($daysLeft !== null)
                                                &middot; {{ $daysLeft >= 0 ? $daysLeft . 'd left' : abs($daysLeft) . 'd overdue' }}
                                            @else
                                                &middot; no deadline set
                                            @endif
                                        @endif
                                    </div>
                                </td>
                                <td class="pe-3">
                                    {{-- Step 1: confirm priority (pre-filled with suggestion) --}}
                                    @unless ($req->priority_confirmed)
                                        <form method="POST" action="{{ route('organization.requests.priority', $req) }}" class="d-flex gap-2">
                                            @csrf
                                            <select name="confirmed_urgency" class="fdo-input-sm form-select form-select-sm">
                                                @foreach (['low', 'medium', 'critical'] as $u)
                                                    <option value="{{ $u }}" {{ $suggested === $u ? 'selected' : '' }}>{{ ucfirst($u) }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="fdo-btn-sm"><i class="bi bi-check-lg"></i> Confirm</button>
                                        </form>
                                    {{-- Step 2: dispatch (only after priority confirmed) --}}
                                    @elseif ($req->status === 'open')
                                        <div class="d-flex flex-column gap-2">
                                            <form method="POST" action="{{ route('organization.requests.dispatch', $req) }}">
                                                @csrf
                                                <button type="submit" class="fdo-btn-sm"
                                                        title="Release units (oldest batch first)">
                                                    <i class="bi bi-box-arrow-up"></i> Dispatch
                                                </button>
                                            </form>
                                            @if ($daysLeft !== null && $daysLeft < 0)
                                                <form method="POST" action="{{ route('organization.requests.expire', $req) }}">
                                                    @csrf
                                                    <button type="submit" class="fdo-btn-outline-sm"
                                                            title="Mark this request as expired">
                                                        <i class="bi bi-x-circle"></i> Mark Expired
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @elseif ($req->status === 'awaiting_stock')
                                        @php
                                            $availableNow = $stockByType[$req->blood_type_needed] ?? 0;
                                            $canRetry = $availableNow >= $req->units_needed;
                                        @endphp
                                        <div class="d-flex flex-column gap-2">
                                            <form method="POST" action="{{ route('organization.requests.dispatch', $req) }}">
                                                @csrf
                                                <button type="submit" class="fdo-btn-sm {{ $canRetry ? '' : 'fdo-btn-sm-muted' }}" title="Try dispatching again">
                                                    <i class="bi bi-arrow-repeat"></i> Retry Dispatch
                                                </button>
                                                @if ($canRetry)
                                                    <div class="text-success small mt-1"><i class="bi bi-check-circle-fill"></i> Stock available now</div>
                                                @else
                                                    <div class="fdo-panel-sub mt-1">{{ $availableNow }}/{{ $req->units_needed }} {{ $req->blood_type_needed }} in stock</div>
                                                @endif
                                            </form>
                                            @if ($daysLeft !== null && $daysLeft < 0)
                                                <form method="POST" action="{{ route('organization.requests.expire', $req) }}">
                                                    @csrf
                                                    <button type="submit" class="fdo-btn-outline-sm"
                                                            title="Mark this request as expired">
                                                        <i class="bi bi-x-circle"></i> Mark Expired
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @else
                                        <span class="fdo-panel-sub">—</span>
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="fdo-empty">
                                        <div class="eic"><i class="bi bi-clipboard2-x"></i></div>
                                        <div class="etitle">No requests found</div>
                                        <div class="esub">
                                            @if ($filterStatus !== 'all' || $filterUrgency !== 'all' || $filterType !== 'all' || $filterSearch)
                                                Try clearing your filters to see more results.
                                            @else
                                                New blood requests targeting your organization will appear here.
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-2 fdo-pagination">{{ $requests->appends(request()->query())->links() }}</div>

    </div>

</x-landingPage.orgSidebar>
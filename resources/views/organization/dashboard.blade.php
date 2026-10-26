<x-layouts.organization heading="Organization Dashboard" subheading="Manage requests, stock, and donation drives">

    @php
        $units = $stockStatus->map(fn ($s) => $s['units']);
        $maxStock = max(1, $units->max());
        $lowCount = $stockStatus->filter(fn ($s) => \App\Support\StockStatus::needsAttention($s['status']))->count();

        // Fixed order and colours for request statuses, shared with the member dashboard.
        $statusBar = [
            ['Pending', (int) ($requestCounts['open'] ?? 0), '#B87A00'],
            ['Awaiting stock', (int) ($requestCounts['awaiting_stock'] ?? 0), '#2C6BA6'],
            ['Fulfilled', (int) ($requestCounts['fulfilled'] ?? 0), '#2F7B4C'],
            ['Expired', (int) ($requestCounts['expired'] ?? 0), '#8A5FA8'],
        ];
        $requestTotal = collect($statusBar)->sum(fn ($s) => $s[1]);

        $statusBadges = [
            'open' => ['Pending', 'ob-badge-amber'],
            'awaiting_stock' => ['Awaiting stock', 'ob-badge-blue'],
            'fulfilled' => ['Fulfilled', 'ob-badge-green'],
            'expired' => ['Expired', 'ob-badge-grey'],
        ];
    @endphp

    <style>
        /* Stock by blood type: one hue, length carries the amount */
        .od-bar-row { display: flex; align-items: center; gap: .7rem; padding: .32rem 0; }
        .od-bar-track { flex: 1; height: 10px; background: var(--bl-track); border-radius: 4px; overflow: hidden; }
        .od-bar-fill { height: 100%; min-width: 2px; background: #A6322F; border-radius: 0 4px 4px 0; }
        .od-bar-num { width: 28px; text-align: right; font-weight: 700; font-size: .88rem; font-variant-numeric: tabular-nums; }
        .od-bar-flag { width: 92px; text-align: right; }
        .od-bar-flag .ob-badge { font-size: .66rem; padding: .15rem .45rem; }

        /* Requests by status: one stacked bar */
        .od-stack { display: flex; gap: 2px; height: 10px; border-radius: 4px; overflow: hidden; margin-bottom: .7rem; }
        .od-stack span { min-width: 6px; }
        .od-legend { list-style: none; margin: 0; padding: 0; }
        .od-legend li { display: flex; align-items: center; gap: .5rem; padding: .22rem 0; font-size: .84rem; color: var(--bl-text-2); }
        .od-legend .sw { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
        .od-legend .num { margin-left: auto; font-weight: 700; color: var(--bl-text); font-variant-numeric: tabular-nums; }

        /* Ranked lists */
        .od-item { display: flex; align-items: center; gap: .75rem; padding: .5rem 0; border-bottom: 1px solid var(--bl-divider); }
        .od-item:last-child { border-bottom: 0; }
        .od-date { flex-shrink: 0; width: 44px; text-align: center; background: var(--bl-hover); border-radius: 9px; padding: .3rem 0; line-height: 1.1; }
        .od-date .m { display: block; font-size: .62rem; font-weight: 800; text-transform: uppercase; color: var(--bl-crimson-accent); }
        .od-date .d { display: block; font-size: 1.05rem; font-weight: 800; }
        .od-item-title { font-weight: 700; font-size: .88rem; color: inherit; text-decoration: none; }
        a.od-item-title:hover { color: var(--bl-crimson); }

        /* The whole request row opens the request (the name link is stretched over it). */
        .od-row { position: relative; }
        .od-row:hover td { background: var(--bl-inset); }
        .od-row .stretched-link:focus-visible { outline: none; }
        .od-row:focus-within { outline: 2px solid var(--bl-crimson); outline-offset: -2px; }
        .od-change { font-weight: 700; font-size: .84rem; font-variant-numeric: tabular-nums; width: 34px; text-align: right; }
    </style>

    <div class="ob">

        <div class="ob-head">
            <x-avatar :user="auth()->user()" :fallback="$org->org_name" class="ob-avatar" />
            <div class="me-auto">
                <div class="ob-eyebrow">Organization dashboard &middot; {{ now()->toDisplay()->format('l, F j') }}</div>
                <h1>{{ $org->org_name }}</h1>
                <p class="ob-head-sub">Signed in as {{ auth()->user()->name }}</p>
            </div>
            <a href="{{ route('organization.requests.index') }}" class="ob-btn"><i class="bi bi-clipboard2-pulse"></i> Blood requests</a>
            <a href="{{ route('organization.stock.index') }}" class="ob-btn ob-btn-primary"><i class="bi bi-droplet-half"></i> Manage stock</a>
        </div>

        @include('organization.partials.ui')

        <!-- KPI tiles -->
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('organization.requests.index', ['status' => 'open', 'urgency' => 'unset']) }}" class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#FCF3D9; color:#8C5D00;"><i class="bi bi-hourglass-split"></i></span>
                    <div>
                        <div class="ob-kpi-label">Awaiting priority</div>
                        <div class="ob-kpi-value">{{ number_format($stats['pendingRequests']) }}</div>
                        <div class="ob-kpi-caption">{{ $stats['pendingRequests'] > 0 ? 'Requests that need your confirmation' : 'Nothing waiting on you' }}</div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('organization.stock.index') }}" class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:var(--bl-crimson-tint); color:var(--bl-crimson-accent);"><i class="bi bi-droplet-fill"></i></span>
                    <div>
                        <div class="ob-kpi-label">Units in stock</div>
                        <div class="ob-kpi-value">{{ number_format($stats['totalStock']) }}</div>
                        <div class="ob-kpi-caption">{{ $lowCount }} of {{ count($bloodTypes) }} blood types low or out</div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('organization.drives.index') }}" class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCE9F7; color:#2C6BA6;"><i class="bi bi-megaphone-fill"></i></span>
                    <div>
                        <div class="ob-kpi-label">Upcoming drives</div>
                        <div class="ob-kpi-value">{{ number_format($stats['upcomingDrives']) }}</div>
                        <div class="ob-kpi-caption">Scheduled for today or later</div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="bi bi-heart-pulse-fill"></i></span>
                    <div>
                        <div class="ob-kpi-label">Collected this week</div>
                        <div class="ob-kpi-value">{{ number_format($stats['donationsThisWeek']) }}</div>
                        <div class="ob-kpi-caption">Units from drive donations, last 7 days</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <!-- Latest requests -->
            <div class="col-xl-7">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-clipboard2-pulse"></i> Latest blood requests</p>
                        <a href="{{ route('organization.requests.index') }}" class="ob-link">View all {{ $requestTotal }}</a>
                    </div>
                    <div class="table-responsive">
                        <table class="ob-table">
                            <thead>
                                <tr>
                                    <th>Requester</th>
                                    <th>Type</th>
                                    <th>Units</th>
                                    <th>Urgency</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($requests as $req)
                                    @php
                                        [$statusLabel, $statusClass] = $statusBadges[$req->status] ?? [ucfirst($req->status), 'ob-badge-grey'];
                                        $urgency = $req->effective_urgency;
                                    @endphp
                                    <tr class="od-row">
                                        <td>
                                            <a href="{{ route('organization.requests.show', $req) }}" class="od-item-title stretched-link">{{ $req->requester->name ?? 'Deleted account' }}</a>
                                            <div class="ob-muted">{{ $req->created_at->toDisplay()->format('M j, g:i A') }}</div>
                                        </td>
                                        <td><span class="ob-bt">{{ $req->blood_type_needed }}</span></td>
                                        <td>{{ $req->units_needed }}</td>
                                        <td>
                                            @if ($urgency)
                                                {{ ucfirst($urgency) }}
                                            @else
                                                Not set
                                                <div class="ob-muted">suggested {{ ucfirst($req->suggestedPriority()) }}</div>
                                            @endif
                                        </td>
                                        <td><span class="ob-badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center ob-muted py-4">No requests have been sent to you yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Stock by blood type -->
            <div class="col-xl-5">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-bar-chart-fill"></i> Stock by blood type</p>
                        <a href="{{ route('organization.stock.index') }}" class="ob-link">Manage</a>
                    </div>
                    @foreach ($bloodTypes as $type)
                        @php $st = $stockStatus[$type]; @endphp
                        <div class="od-bar-row" title="{{ $type }}: {{ $units[$type] }} unit{{ $units[$type] === 1 ? '' : 's' }}{{ $st['days'] !== null ? ', about ' . $st['days'] . ' days of supply' : '' }}">
                            <span class="ob-bt">{{ $type }}</span>
                            <div class="od-bar-track">
                                @if ($units[$type] > 0)
                                    <div class="od-bar-fill" style="width: {{ round($units[$type] / $maxStock * 100) }}%;"></div>
                                @endif
                            </div>
                            <span class="od-bar-num">{{ $units[$type] }}</span>
                            <span class="od-bar-flag">@if ($st['status'] !== 'normal')<span class="ob-badge {{ $st['class'] }}">{{ $st['label'] }}</span>@endif</span>
                        </div>
                    @endforeach
                    <p class="ob-muted mt-2 mb-0">Units available now. Status compares them with how many you dispatched a day over the last {{ config('blood.stock.usage_window_days') }} days.</p>
                </div>
            </div>
        </div>

        <!-- Demand over time and forecast -->
        <div class="mb-3">
            @include('organization.partials.demand-forecast', ['forecast' => $forecast, 'forecastDemo' => $forecastDemo, 'forecastScope' => 'Requests sent to ' . $org->org_name . '.'])
        </div>

        <div class="row g-3">
            <!-- Upcoming drives -->
            <div class="col-md-6 col-xl-4">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-megaphone"></i> Upcoming drives</p>
                        <a href="{{ route('organization.drives.index') }}" class="ob-link">All drives</a>
                    </div>
                    @forelse ($drives as $drive)
                        <div class="od-item">
                            <div class="od-date">
                                <span class="m">{{ $drive->date->format('M') }}</span>
                                <span class="d">{{ $drive->date->format('j') }}</span>
                            </div>
                            <div style="min-width:0;">
                                <a href="{{ route('organization.drives.show', $drive) }}" class="od-item-title">{{ $drive->title }}</a>
                                <div class="ob-muted">{{ $drive->city }} &middot; {{ $drive->active_signups_count }} signed up</div>
                            </div>
                        </div>
                    @empty
                        <p class="ob-muted mb-2">No drives scheduled.</p>
                        <a href="{{ route('organization.drives.create') }}" class="ob-btn ob-btn-sm">Post a drive</a>
                    @endforelse
                </div>
            </div>

            <!-- Requests by status -->
            <div class="col-md-6 col-xl-4">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-pie-chart"></i> Requests by status</p>
                        <span class="ob-muted">{{ number_format($requestTotal) }} received</span>
                    </div>
                    @if ($requestTotal > 0)
                        <div class="od-stack" role="img" aria-label="Requests by status: {{ collect($statusBar)->map(fn ($s) => $s[1] . ' ' . strtolower($s[0]))->join(', ') }}">
                            @foreach ($statusBar as [$label, $count, $fill])
                                @if ($count > 0)
                                    <span style="flex: {{ $count }} 1 0; background: {{ $fill }};" title="{{ $label }}: {{ $count }} of {{ $requestTotal }}"></span>
                                @endif
                            @endforeach
                        </div>
                        <ul class="od-legend">
                            @foreach ($statusBar as [$label, $count, $fill])
                                <li><span class="sw" style="background: {{ $fill }};"></span> {{ $label }} <span class="num">{{ $count }}</span></li>
                            @endforeach
                        </ul>
                    @else
                        <p class="ob-muted mb-0">No requests received yet.</p>
                    @endif
                </div>
            </div>

            <!-- Latest stock movements -->
            <div class="col-xl-4">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-arrow-left-right"></i> Latest stock movements</p>
                        <a href="{{ route('organization.stock.movements') }}" class="ob-link">View all</a>
                    </div>
                    @forelse ($movements as $mv)
                        <div class="od-item">
                            <span class="ob-bt">{{ $mv->blood_type }}</span>
                            <div style="min-width:0;" class="me-auto">
                                <div style="font-size:.86rem; font-weight:600;">{{ ucfirst(strtolower($mv->type)) }}</div>
                                <div class="ob-muted" title="{{ $mv->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $mv->created_at->diffForHumans() }}</div>
                            </div>
                            <span class="od-change">{{ $mv->change > 0 ? '+' : '' }}{{ $mv->change }}</span>
                        </div>
                    @empty
                        <p class="ob-muted mb-0">No units have moved in or out yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

    </div>

</x-layouts.organization>

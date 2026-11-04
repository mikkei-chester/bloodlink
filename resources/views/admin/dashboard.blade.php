<x-layouts.admin heading="Dashboard" subheading="Platform overview and verification queue">

    @php
        $waiting = $stats['pendingOrganizations'] + $stats['pendingDonors'];

        $statusBar = \App\Support\RequestStatuses::segments($charts['requestsByStatus']);
        $requestTotal = collect($statusBar)->sum(fn ($s) => $s[1]);
        // With nothing in six months the chart would only draw two flat lines at zero.
        $trendEmpty = collect($charts['requestTrend'])->sum() + collect($charts['donationTrend'])->sum() === 0;

        $orgBar = [
            ['Approved', $charts['orgsByStatus']['approved'], '#2F7B4C'],
            ['Pending', $charts['orgsByStatus']['pending'], '#B87A00'],
            ['Rejected', $charts['orgsByStatus']['rejected'], '#A6322F'],
        ];
        $orgTotal = collect($orgBar)->sum(fn ($s) => $s[1]);

        $maxDonors = max(1, $charts['donorsByType']->max());
        $maxStock = max(1, $charts['stockByType']->max());
    @endphp

    <style>
        .da-chart { position: relative; height: 220px; }
        .da-alert { padding: .35rem 0; border-bottom: 1px solid var(--bl-divider); }
        .da-alert:last-child { border-bottom: 0; }
        .da-spare { list-style: none; margin: .3rem 0 0; padding: 0; }
        .da-spare li { display: flex; align-items: center; gap: .3rem .6rem; flex-wrap: wrap; padding: .25rem 0; }
        .da-spare strong { color: var(--bl-text); }
        .da-sub { font-size: .7rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--bl-muted); margin-bottom: .2rem; }
    </style>

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Admin console &middot; {{ now()->toDisplay()->format('l, F j') }}</div>
                <h1>Platform overview</h1>
                <p class="ob-head-sub">
                    @if ($waiting > 0)
                        {{ $waiting }} registration{{ $waiting === 1 ? '' : 's' }} waiting for your review.
                    @else
                        Nothing is waiting for your review.
                    @endif
                </p>
            </div>
            {{-- One primary action, the admin's main job; exports live with the data they export (Hick's Law, Von Restorff). --}}
            <a href="{{ route('admin.organizations.index') }}" class="ob-btn"><i class="bi bi-building"></i> Organizations</a>
            @if ($waiting > 0)
                <a href="#reviewQueue" class="ob-btn ob-btn-primary"><i class="bi bi-inbox"></i> Review queue ({{ $waiting }})</a>
            @else
                <a href="{{ route('admin.donors.index') }}" class="ob-btn"><i class="bi bi-person-check"></i> Donor cards</a>
            @endif
        </div>

        @include('admin.partials.ui')

        {{-- Only when something has stopped: then it must not be missed (Von Restorff). --}}
        @if ($healthStatus === 'bad')
            <div class="ob-alert ob-alert-danger" role="alert" id="healthBanner"><i class="bi bi-exclamation-octagon-fill"></i>
                <span>Background work has stopped: {{ collect($health)->where('status', 'bad')->pluck('label')->join(', ', ' and ') }}. <a href="#systemHealth" class="ob-link">See System health</a></span>
            </div>
        @endif

        <!-- KPI tiles -->
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl-3">
                <a href="#reviewQueue" class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#FCF3D9; color:#8C5D00;"><i class="bi bi-hourglass-split"></i></span>
                    <div>
                        <div class="ob-kpi-label">Waiting for review</div>
                        <div class="ob-kpi-value">{{ number_format($waiting) }}</div>
                        <div class="ob-kpi-caption">{{ $stats['pendingOrganizations'] }} organization{{ $stats['pendingOrganizations'] === 1 ? '' : 's' }} &middot; {{ $stats['pendingDonors'] }} donor card{{ $stats['pendingDonors'] === 1 ? '' : 's' }}</div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('admin.users.index') }}" class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCE9F7; color:#2C6BA6;"><i class="bi bi-people-fill"></i></span>
                    <div>
                        <div class="ob-kpi-label">Accounts</div>
                        <div class="ob-kpi-value">{{ number_format($stats['totalUsers']) }}</div>
                        <div class="ob-kpi-caption">{{ $stats['members'] }} members &middot; {{ $stats['orgAccounts'] }} organizations &middot; {{ $stats['admins'] }} admin{{ $stats['admins'] === 1 ? '' : 's' }}</div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:var(--bl-crimson-tint); color:var(--bl-crimson-accent);"><i class="bi bi-clipboard2-pulse-fill"></i></span>
                    <div>
                        <div class="ob-kpi-label">Open requests</div>
                        <div class="ob-kpi-value">{{ number_format($stats['openRequests']) }}</div>
                        <div class="ob-kpi-caption">{{ $charts['requestsByStatus']['open'] }} pending &middot; {{ $charts['requestsByStatus']['awaiting_stock'] }} awaiting stock</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="bi bi-droplet-fill"></i></span>
                    <div>
                        <div class="ob-kpi-label">Units in stock</div>
                        <div class="ob-kpi-value">{{ number_format($stats['unitsInStock']) }}</div>
                        <div class="ob-kpi-caption">Held by {{ $stats['orgsWithStock'] }} organization{{ $stats['orgsWithStock'] === 1 ? '' : 's' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Review queue first: verifying registrations is the admin's main job. -->
        <div class="row g-3 mb-3">
            <div class="col-xl-7">
                <div class="ob-panel h-100" id="reviewQueue">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-inbox"></i> Waiting for review</p>
                        <span class="ob-muted">{{ $waiting }} in the queue</span>
                    </div>
                    @if ($waiting === 0)
                        <p class="ob-muted mb-0">Nothing is waiting. New organizations and donor cards appear here when they are submitted.</p>
                    @else
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="da-sub">Organizations</div>
                                @forelse ($pendingOrganizations as $org)
                                    <div class="ob-item">
                                        <span class="ad-initial sq">{{ strtoupper(substr($org->org_name, 0, 1)) }}</span>
                                        <div style="min-width:0;">
                                            <a href="{{ route('admin.organizations.index', ['status' => 'pending']) }}#org-{{ $org->id }}" class="ad-name d-block text-truncate">{{ $org->org_name }}</a>
                                            <div class="ob-muted">{{ $org->user->name ?? 'Deleted account' }} &middot; <span title="{{ $org->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $org->created_at->diffForHumans() }}</span></div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="ob-muted mb-0">None waiting.</p>
                                @endforelse
                                @if ($stats['pendingOrganizations'] > 0)
                                    <a href="{{ route('admin.organizations.index', ['status' => 'pending']) }}" class="ob-link d-inline-block mt-2">Review organizations</a>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <div class="da-sub">Donor cards</div>
                                @forelse ($pendingDonors as $donor)
                                    <div class="ob-item">
                                        <span class="ob-bt">{{ $donor->blood_type }}</span>
                                        <div style="min-width:0;">
                                            <a href="{{ route('admin.donors.index', ['status' => 'pending']) }}#donor-{{ $donor->id }}" class="ad-name d-block text-truncate">{{ $donor->user->name ?? 'Deleted account' }}</a>
                                            <div class="ob-muted">Submitted <span title="{{ $donor->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $donor->created_at->diffForHumans() }}</span></div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="ob-muted mb-0">None waiting.</p>
                                @endforelse
                                @if ($stats['pendingDonors'] > 0)
                                    <a href="{{ route('admin.donors.index', ['status' => 'pending']) }}" class="ob-link d-inline-block mt-2">Review donor cards</a>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-xl-5">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-journal-text"></i> Latest actions</p>
                        <a href="{{ route('admin.audit.index') }}" class="ob-link">Audit log</a>
                    </div>
                    @forelse ($recentActions as $log)
                        <div class="ob-item">
                            <div class="me-auto" style="min-width:0;">
                                <div style="font-weight:700; font-size:.86rem;">{{ $log->action }}</div>
                                <div class="ob-muted text-truncate">{{ $log->description }}</div>
                            </div>
                            <span class="ob-muted" style="white-space:nowrap;" title="{{ $log->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $log->created_at->diffForHumans(null, true, true) }}</span>
                        </div>
                    @empty
                        @include('partials.empty-state', ['icon' => 'journal-text', 'title' => 'No actions recorded yet', 'text' => 'Approvals, rejections and other changes appear here.'])
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Activity over time + requests by status -->
        <div class="row g-3 mb-3">
            <div class="col-xl-8">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-graph-up"></i> Bags requested and collected, last 6 months</p>
                        @unless ($trendEmpty)
                            <ul class="ob-legend inline" aria-hidden="true">
                                <li><span class="line" style="background:#A6322F;"></span> Bags requested</li>
                                <li><span class="line" style="background:#2C6BA6;"></span> Bags collected</li>
                            </ul>
                        @endunless
                    </div>
                    @if ($charts['forecastDemo'] > 0)
                        <div class="ob-alert ob-alert-warning" role="note"><i class="bi bi-exclamation-triangle-fill"></i>
                            <span>Includes {{ $charts['forecastDemo'] }} demo request{{ $charts['forecastDemo'] === 1 ? '' : 's' }} made up for testing. Not real demand.</span></div>
                    @endif
                    @if ($trendEmpty)
                        @include('partials.empty-state', ['icon' => 'graph-up', 'title' => 'Nothing in the last six months', 'text' => 'Bags requested and bags collected will be charted here month by month.'])
                    @else
                        <div class="da-chart"><canvas id="trendChart" role="img" aria-label="Bags requested and bags collected per month over the last six months" aria-describedby="trendSummary"></canvas></div>
                        {{-- The same numbers as text, for screen readers and for reading at a glance. --}}
                        <p class="ob-hint mb-0" id="trendSummary">
                            Six months: <strong>{{ number_format(collect($charts['requestTrend'])->sum()) }}</strong> bags requested, <strong>{{ number_format(collect($charts['donationTrend'])->sum()) }}</strong> collected
                            ({{ $charts['trendLabels']->last() }}: {{ number_format($charts['requestTrend']->last()) }} requested, {{ number_format($charts['donationTrend']->last()) }} collected so far).
                            Collected counts every bag taken in: drives, walk-ins, members and donations for a request. Transfers between facilities are left out.
                        </p>
                    @endif
                </div>
            </div>
            <div class="col-xl-4">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-pie-chart"></i> Requests by status</p>
                        <a href="{{ route('admin.exports.requests') }}" class="ob-link"><i class="bi bi-filetype-csv" aria-hidden="true"></i> Export CSV</a>
                    </div>
                    <div class="ob-muted mb-2">{{ number_format($requestTotal) }} posted{{ $charts['forecastDemo'] > 0 ? ', ' . number_format($charts['forecastDemo']) . ' of them demo requests (not real demand)' : '' }}</div>
                    @if ($requestTotal > 0)
                        @include('partials.status-bar', ['segments' => $statusBar, 'what' => 'Requests by status'])
                    @else
                        @include('partials.empty-state', ['icon' => 'pie-chart', 'title' => 'No blood requests yet', 'text' => 'The split by status appears once members post requests.'])
                    @endif
                </div>
            </div>
        </div>


        <!-- Open automatic stock alerts across every organization (App\Support\StockAlerts) -->
        <div class="ob-panel mb-3" id="stockAlertsPanel">
            <div class="ob-panel-head">
                <p class="ob-panel-title"><i class="bi bi-bell-fill"></i> Open stock alerts</p>
                <span class="ob-muted">{{ $stockAlertCount }} open{{ $stockAlertCount > $stockAlerts->count() ? ', worst ' . $stockAlerts->count() . ' shown' : '' }}</span>
            </div>
            @forelse ($stockAlerts as $alert)
                @php [$alertLabel, $alertClass] = \App\Support\StockStatus::META[$alert->status]; @endphp
                <div class="da-alert">
                <div class="d-flex align-items-center gap-2 flex-wrap py-1">
                    <span class="ob-bt">{{ $alert->blood_type }}</span>
                    <span class="ob-badge {{ $alertClass }}">{{ $alertLabel }}</span>
                    <span class="fw-semibold">{{ $alert->organization->org_name ?? 'Deleted organization' }}</span>
                    <span class="ob-muted">{{ $alert->units_on_hand }} bag{{ $alert->units_on_hand === 1 ? '' : 's' }}</span>
                    <span class="ob-muted ms-auto" title="{{ $alert->created_at->toDisplay()->format('M j, Y g:i A') }}">since {{ $alert->created_at->diffForHumans() }}</span>
                </div>
                @php $spare = $stockAlertSpare[$alert->id] ?? []; @endphp
                {{-- One facility per line, so names, distances and numbers can be scanned and tapped (chunking, Fitts's Law). --}}
                <div class="ob-muted small ps-1 pb-1">
                    @if ($spare)
                        Nearest with {{ $alert->blood_type }} to spare:
                        <ul class="da-spare">
                            @foreach ($spare as $f)
                                <li>
                                    <strong>{{ $f['name'] }}</strong>
                                    <span class="ob-badge ob-badge-grey">{{ $f['bags'] }} bag{{ $f['bags'] === 1 ? '' : 's' }}</span>
                                    @if ($f['distance'])
                                        <span>{{ $f['distance'] }} &middot; about {{ $f['drive'] }} by car</span>
                                    @elseif ($f['city'])
                                        <span>{{ $f['city'] }}</span>
                                    @endif
                                    @if ($f['phone'])
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $f['phone']) }}" class="ob-link"><i class="bi bi-telephone" aria-hidden="true"></i> {{ $f['phone'] }}</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        No other verified facility has {{ $alert->blood_type }} to spare right now.
                    @endif
                </div>
                </div>
            @empty
                @include('partials.empty-state', ['icon' => 'check-circle', 'title' => 'No stock alerts', 'text' => 'No organization is low, critical or out of any blood type right now.'])
            @endforelse
        </div>

        <!-- Supply and organizations -->
        <div class="row g-3 mb-3">
            <div class="col-md-6 col-xl-4">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-person-heart"></i> Donor cards by blood type</p>
                        <span class="ob-muted">{{ number_format($stats['donorCards']) }} cards</span>
                    </div>
                    @foreach ($charts['bloodTypes'] as $type)
                        @php $n = $charts['donorsByType'][$type]; @endphp
                        <div class="ob-bar-row" title="{{ $type }}: {{ $n }} donor card{{ $n === 1 ? '' : 's' }}">
                            <span class="ob-bt">{{ $type }}</span>
                            <div class="ob-bar-track">@if ($n > 0)<div class="ob-bar-fill" style="width: {{ round($n / $maxDonors * 100) }}%;"></div>@endif</div>
                            <span class="ob-bar-num">{{ $n }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-droplet-half"></i> Units in stock by blood type</p>
                        <span class="ob-muted">{{ number_format($stats['unitsInStock']) }} units</span>
                    </div>
                    @foreach ($charts['bloodTypes'] as $type)
                        @php $n = $charts['stockByType'][$type]; $st = $charts['stockStatus'][$type]; @endphp
                        <div class="ob-bar-row" title="{{ $type }}: {{ $n }} unit{{ $n === 1 ? '' : 's' }}{{ $st['days'] !== null ? ', about ' . $st['days'] . ' days of supply' : '' }}">
                            <span class="ob-bt">{{ $type }}</span>
                            <div class="ob-bar-track">@if ($n > 0)<div class="ob-bar-fill" style="width: {{ round($n / $maxStock * 100) }}%;"></div>@endif</div>
                            <span class="ob-bar-num">{{ $n }}</span>
                            <span class="ob-bar-flag">@if ($st['status'] !== 'normal')<span class="ob-badge {{ $st['class'] }}">{{ $st['label'] }}</span>@endif</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="col-xl-4">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-building-check"></i> Organizations</p>
                        <a href="{{ route('admin.organizations.index') }}" class="ob-link">View all {{ $orgTotal }}</a>
                    </div>
                    @if ($orgTotal > 0)
                        <div class="mb-3">@include('partials.status-bar', ['segments' => $orgBar, 'what' => 'Organizations by verification'])</div>
                    @else
                        @include('partials.empty-state', ['icon' => 'building', 'title' => 'No organizations yet', 'text' => 'New registrations appear in the review queue.'])
                    @endif
                    <div class="da-sub">Verified in the last 7 days</div>
                    <div style="font-size:1.35rem; font-weight:700; line-height:1.1;">{{ number_format($stats['verifiedThisWeek']) }}</div>
                    <div class="ob-muted">Organizations and donor cards approved</div>
                </div>
            </div>
        </div>

        <!-- Whether the background work (scheduler, queue, email) is running: App\Support\SystemHealth -->
        @php
            $healthMeta = [
                'ok' => ['bi-check-circle-fill', 'ob-badge-green', 'Running'],
                'warn' => ['bi-exclamation-triangle-fill', 'ob-badge-amber', 'Check'],
                'bad' => ['bi-x-octagon-fill', 'ob-badge-red', 'Stopped'],
            ];
        @endphp
        <div class="ob-panel mb-3" id="systemHealth">
            <div class="ob-panel-head">
                <p class="ob-panel-title"><i class="bi bi-activity"></i> System health</p>
                <span class="ob-badge {{ $healthMeta[$healthStatus][1] }}">{{ ['ok' => 'All running', 'warn' => 'Worth a look', 'bad' => 'Something has stopped'][$healthStatus] }}</span>
            </div>
            @foreach ($health as $check)
                @php [$icon, $class, $word] = $healthMeta[$check['status']]; @endphp
                <div class="ob-item" data-health="{{ $check['key'] }}">
                    <span class="ob-badge {{ $class }}" style="min-width:5.5rem; justify-content:center;"><i class="bi {{ $icon }}" aria-hidden="true"></i> {{ $word }}</span>
                    <div style="min-width:0;">
                        <div class="fw-semibold">{{ $check['label'] }}</div>
                        <div class="ob-muted">{{ $check['detail'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Last: the forecast is advisory and read now and then (progressive disclosure). Demand over time and forecast, across every organization -->
        <div class="mb-3">
            @include('organization.partials.demand-forecast', ['forecast' => $charts['forecast'], 'forecastDemo' => $charts['forecastDemo'], 'forecastScope' => 'Requests sent to every organization.'])
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const ink = '#6B6862';
            const grid = '#F1EDE9';

            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.font.size = 12;
            Chart.defaults.color = ink;

            const line = (label, data, color) => ({
                label, data,
                borderColor: color, backgroundColor: color,
                borderWidth: 2, tension: 0.3,
                pointRadius: 4, pointHoverRadius: 6,
                pointBackgroundColor: color, pointBorderColor: '#fff', pointBorderWidth: 2,
            });

            const trendCanvas = document.getElementById('trendChart');
            if (!trendCanvas) return;

            new Chart(trendCanvas, {
                type: 'line',
                data: {
                    labels: @json($charts['trendLabels']),
                    datasets: [
                        line('Bags requested', @json($charts['requestTrend']), '#A6322F'),
                        line('Bags collected', @json($charts['donationTrend']), '#2C6BA6'),
                    ],
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { display: false }, tooltip: { padding: 10, boxPadding: 4 } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0, maxTicksLimit: 5 }, grid: { color: grid }, border: { display: false } },
                        x: { grid: { display: false }, border: { display: false } },
                    },
                },
            });
        })();
    </script>
    @endpush

</x-layouts.admin>

<x-layouts.admin heading="Dashboard" subheading="Platform overview and verification queue">

    @php
        $waiting = $stats['pendingOrganizations'] + $stats['pendingDonors'];

        // Fixed order and colours for request statuses, shared with the other dashboards.
        $statusBar = [
            ['Pending', $charts['requestsByStatus']['open'], '#B87A00'],
            ['Awaiting stock', $charts['requestsByStatus']['awaiting_stock'], '#2C6BA6'],
            ['Fulfilled', $charts['requestsByStatus']['fulfilled'], '#2F7B4C'],
            ['Expired', $charts['requestsByStatus']['expired'], '#8A5FA8'],
        ];
        $requestTotal = collect($statusBar)->sum(fn ($s) => $s[1]);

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
        .da-donut { position: relative; height: 150px; margin-bottom: .6rem; }
        .da-donut-total { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; line-height: 1.1; }
        .da-donut-total .n { font-size: 1.6rem; font-weight: 700; }
        .da-donut-total .l { font-size: .68rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--bl-muted); }

        .da-legend { list-style: none; margin: 0; padding: 0; }
        .da-legend li { display: flex; align-items: center; gap: .5rem; padding: .2rem 0; font-size: .84rem; color: var(--bl-text-2); }
        .da-legend .sw { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
        .da-legend .num { margin-left: auto; font-weight: 700; color: var(--bl-text); font-variant-numeric: tabular-nums; }
        .da-legend.inline { display: flex; gap: 1.1rem; flex-wrap: wrap; }
        .da-legend.inline .line { width: 16px; height: 3px; border-radius: 2px; }

        /* Bars by blood type: one hue, length carries the amount */
        .da-bar-row { display: flex; align-items: center; gap: .65rem; padding: .24rem 0; }
        .da-bar-track { flex: 1; height: 9px; background: var(--bl-track); border-radius: 4px; overflow: hidden; }
        .da-bar-fill { height: 100%; min-width: 2px; background: #A6322F; border-radius: 0 4px 4px 0; }
        .da-bar-num { width: 30px; text-align: right; font-weight: 700; font-size: .86rem; font-variant-numeric: tabular-nums; }
        .da-bar-flag { width: 92px; text-align: right; }
        .da-bar-flag .ob-badge { font-size: .66rem; padding: .15rem .45rem; }

        .da-stack { display: flex; gap: 2px; height: 10px; border-radius: 4px; overflow: hidden; margin-bottom: .7rem; }
        .da-stack span { min-width: 6px; }

        .da-item { display: flex; align-items: center; gap: .7rem; padding: .5rem 0; border-bottom: 1px solid var(--bl-divider); }
        .da-item:last-child { border-bottom: 0; }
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
            <a href="{{ route('admin.exports.requests') }}" class="ob-btn"><i class="bi bi-filetype-csv"></i> Export requests</a>
            <a href="{{ route('admin.organizations.index') }}" class="ob-btn"><i class="bi bi-building"></i> Organizations</a>
            <a href="{{ route('admin.donors.index') }}" class="ob-btn ob-btn-primary"><i class="bi bi-person-check"></i> Donor cards</a>
        </div>

        @include('admin.partials.ui')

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
                                    <div class="da-item">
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
                                    <div class="da-item">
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
                        <div class="da-item">
                            <div class="me-auto" style="min-width:0;">
                                <div style="font-weight:700; font-size:.86rem;">{{ $log->action }}</div>
                                <div class="ob-muted text-truncate">{{ $log->description }}</div>
                            </div>
                            <span class="ob-muted" style="white-space:nowrap;" title="{{ $log->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $log->created_at->diffForHumans(null, true, true) }}</span>
                        </div>
                    @empty
                        <p class="ob-muted mb-0">No actions recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Activity over time + requests by status -->
        <div class="row g-3 mb-3">
            <div class="col-xl-8">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-graph-up"></i> Requests and donations, last 6 months</p>
                        <ul class="da-legend inline" aria-hidden="true">
                            <li><span class="line" style="background:#A6322F;"></span> Requests posted</li>
                            <li><span class="line" style="background:#2C6BA6;"></span> Donations recorded</li>
                        </ul>
                    </div>
                    <div class="da-chart"><canvas id="trendChart" role="img" aria-label="Requests posted and donations recorded per month over the last six months"></canvas></div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-pie-chart"></i> Requests by status</p>
                    </div>
                    @if ($requestTotal > 0)
                        <div class="da-donut">
                            <canvas id="statusChart" role="img" aria-label="Requests by status: {{ collect($statusBar)->map(fn ($s) => $s[1] . ' ' . strtolower($s[0]))->join(', ') }}"></canvas>
                            <div class="da-donut-total"><span class="n">{{ number_format($requestTotal) }}</span><span class="l">requests</span></div>
                        </div>
                        <ul class="da-legend">
                            @foreach ($statusBar as [$label, $count, $fill])
                                <li><span class="sw" style="background: {{ $fill }};"></span> {{ $label }} <span class="num">{{ $count }}</span></li>
                            @endforeach
                        </ul>
                    @else
                        <p class="ob-muted mb-0">No blood requests have been posted yet.</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Demand over time and forecast, across every organization -->
        <div class="mb-3">
            @include('organization.partials.demand-forecast', ['forecast' => $charts['forecast'], 'forecastDemo' => $charts['forecastDemo'], 'forecastScope' => 'Requests sent to every organization.'])
        </div>

        <!-- Open automatic stock alerts across every organization (App\Support\StockAlerts) -->
        <div class="ob-panel mb-3" id="stockAlertsPanel">
            <div class="ob-panel-head">
                <p class="ob-panel-title"><i class="bi bi-bell-fill"></i> Open stock alerts</p>
                <span class="ob-muted">{{ $stockAlertCount }} open{{ $stockAlertCount > $stockAlerts->count() ? ', worst ' . $stockAlerts->count() . ' shown' : '' }}</span>
            </div>
            @forelse ($stockAlerts as $alert)
                @php [$alertLabel, $alertClass] = \App\Support\StockStatus::META[$alert->status]; @endphp
                <div class="d-flex align-items-center gap-2 flex-wrap py-1">
                    <span class="ob-bt">{{ $alert->blood_type }}</span>
                    <span class="ob-badge {{ $alertClass }}">{{ $alertLabel }}</span>
                    <span class="fw-semibold">{{ $alert->organization->org_name ?? 'Deleted organization' }}</span>
                    <span class="ob-muted">{{ $alert->units_on_hand }} bag{{ $alert->units_on_hand === 1 ? '' : 's' }}</span>
                    <span class="ob-muted ms-auto" title="{{ $alert->created_at->toDisplay()->format('M j, Y g:i A') }}">since {{ $alert->created_at->diffForHumans() }}</span>
                </div>
                @php $spare = $stockAlertSpare[$alert->id] ?? []; @endphp
                <div class="ob-muted small ps-1 pb-1">
                    @if ($spare)
                        Nearest with {{ $alert->blood_type }} to spare:
                        @foreach ($spare as $f)
                            <strong>{{ $f['name'] }}</strong> ({{ $f['bags'] }} bag{{ $f['bags'] === 1 ? '' : 's' }}{{ $f['distance'] ? ', ' . $f['distance'] . ', about ' . $f['drive'] . ' by car' : ($f['city'] ? ', ' . $f['city'] : '') }}{{ $f['phone'] ? ', ' . $f['phone'] : '' }}){{ $loop->last ? '' : ';' }}
                        @endforeach
                    @else
                        No other verified facility has {{ $alert->blood_type }} to spare right now.
                    @endif
                </div>
            @empty
                <p class="ob-muted mb-0">No organization is low, critical or out of any blood type right now.</p>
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
                        <div class="da-bar-row" title="{{ $type }}: {{ $n }} donor card{{ $n === 1 ? '' : 's' }}">
                            <span class="ob-bt">{{ $type }}</span>
                            <div class="da-bar-track">@if ($n > 0)<div class="da-bar-fill" style="width: {{ round($n / $maxDonors * 100) }}%;"></div>@endif</div>
                            <span class="da-bar-num">{{ $n }}</span>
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
                        <div class="da-bar-row" title="{{ $type }}: {{ $n }} unit{{ $n === 1 ? '' : 's' }}{{ $st['days'] !== null ? ', about ' . $st['days'] . ' days of supply' : '' }}">
                            <span class="ob-bt">{{ $type }}</span>
                            <div class="da-bar-track">@if ($n > 0)<div class="da-bar-fill" style="width: {{ round($n / $maxStock * 100) }}%;"></div>@endif</div>
                            <span class="da-bar-num">{{ $n }}</span>
                            <span class="da-bar-flag">@if ($st['status'] !== 'normal')<span class="ob-badge {{ $st['class'] }}">{{ $st['label'] }}</span>@endif</span>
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
                        <div class="da-stack" role="img" aria-label="Organizations by verification: {{ collect($orgBar)->map(fn ($s) => $s[1] . ' ' . strtolower($s[0]))->join(', ') }}">
                            @foreach ($orgBar as [$label, $count, $fill])
                                @if ($count > 0)
                                    <span style="flex: {{ $count }} 1 0; background: {{ $fill }};" title="{{ $label }}: {{ $count }} of {{ $orgTotal }}"></span>
                                @endif
                            @endforeach
                        </div>
                        <ul class="da-legend mb-3">
                            @foreach ($orgBar as [$label, $count, $fill])
                                <li><span class="sw" style="background: {{ $fill }};"></span> {{ $label }} <span class="num">{{ $count }}</span></li>
                            @endforeach
                        </ul>
                    @else
                        <p class="ob-muted">No organizations have registered yet.</p>
                    @endif
                    <div class="da-sub">Verified in the last 7 days</div>
                    <div style="font-size:1.35rem; font-weight:700; line-height:1.1;">{{ number_format($stats['verifiedThisWeek']) }}</div>
                    <div class="ob-muted">Organizations and donor cards approved</div>
                </div>
            </div>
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

            new Chart(document.getElementById('trendChart'), {
                type: 'line',
                data: {
                    labels: @json($charts['trendLabels']),
                    datasets: [
                        line('Requests posted', @json($charts['requestTrend']), '#A6322F'),
                        line('Donations recorded', @json($charts['donationTrend']), '#2C6BA6'),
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

            const statusCanvas = document.getElementById('statusChart');
            if (statusCanvas) {
                const status = @json(collect($statusBar)->filter(fn ($s) => $s[1] > 0)->values());
                new Chart(statusCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: status.map((s) => s[0]),
                        datasets: [{ data: status.map((s) => s[1]), backgroundColor: status.map((s) => s[2]), borderColor: '#fff', borderWidth: 2 }],
                    },
                    options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false } } },
                });
            }
        })();
    </script>
    @endpush

</x-layouts.admin>

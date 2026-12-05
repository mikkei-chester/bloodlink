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

        $maxStock = max(1, $charts['stockByType']->max());

        $healthMeta = [
            'ok' => ['ph-check-circle', 'ob-badge-green', 'Running'],
            'warn' => ['ph-warning', 'ob-badge-amber', 'Check'],
            'bad' => ['ph-x-circle', 'ob-badge-red', 'Stopped'],
        ];
        $healthWord = ['ok' => 'All running', 'warn' => 'Worth a look', 'bad' => 'Something has stopped'][$healthStatus];
    @endphp

    <style>
        .da-chart { position: relative; height: 240px; }
        .da-alert { padding: .55rem 0; border-bottom: 1px solid var(--bl-divider); }
        .da-alert:last-child { border-bottom: 0; }
        .da-alert-org { font-weight: 600; font-size: .92rem; }
        .da-spare { list-style: none; margin: .3rem 0 0; padding: 0; }
        .da-spare li { display: flex; align-items: center; gap: .3rem .6rem; flex-wrap: wrap; padding: .25rem 0; }
        .da-spare strong { color: var(--bl-text); }
        .da-bar-cell { min-width: 9rem; }
        @media (max-width: 575.98px) { .da-bar-cell { min-width: 3.75rem; } #typeTable td, #typeTable th { padding-inline: .35rem; } }
        .da-help > summary { display: inline-flex; align-items: center; gap: .3rem; margin-top: .45rem; font-size: .875rem; font-weight: 700; color: var(--bl-crimson); cursor: pointer; list-style: none; }
        .da-help > summary::-webkit-details-marker { display: none; }
        .da-help > summary::after { content: "\e136"; font-family: "Phosphor"; font-size: .75rem; transition: transform 150ms ease; }
        .da-help[open] > summary::after { transform: rotate(180deg); }
        .da-help > summary:focus-visible { outline: 2px solid var(--bl-crimson); outline-offset: 2px; border-radius: 4px; }
        .da-sub { font-size: .8125rem; font-weight: 700; color: var(--bl-muted); margin-bottom: .2rem; }
        .da-action-title { font-weight: 700; font-size: .9rem; }
        .da-when { white-space: nowrap; }
        .da-big { font-size: 1.45rem; font-weight: 700; line-height: 1.15; font-variant-numeric: tabular-nums; }
        .da-health-badge { min-width: 5.75rem; justify-content: center; }
    </style>

    <div class="ob db">

        <div class="ob-head">
            <div class="me-auto">
                <h1>Platform overview</h1>
                <p class="ob-head-sub">
                    {{ now()->toDisplay()->format('l, F j') }} &middot;
                    @if ($waiting > 0)
                        {{ $waiting }} registration{{ $waiting === 1 ? '' : 's' }} waiting for your review
                    @else
                        nothing is waiting for your review
                    @endif
                    &middot; {{ $stats['openRequests'] }} open request{{ $stats['openRequests'] === 1 ? '' : 's' }}
                </p>
            </div>
            {{-- One primary action, the admin's main job; exports live with the data they export (Hick's Law, Von Restorff). --}}
            <a href="{{ route('admin.organizations.index') }}" class="ob-btn"><i class="ph ph-buildings" aria-hidden="true"></i> Organizations</a>
            @if ($waiting > 0)
                <a href="#reviewQueue" class="ob-btn ob-btn-primary"><i class="ph ph-tray" aria-hidden="true"></i> Review queue ({{ $waiting }})</a>
            @else
                <a href="{{ route('admin.donors.index') }}" class="ob-btn"><i class="ph ph-user-check" aria-hidden="true"></i> Donor cards</a>
            @endif
        </div>

        @include('admin.partials.ui')
        @include('partials.dashboard-ui')
        {{-- Here, under the header band, not above it: on phones the band continues the top bar (see partials.verify-email-banner). --}}
        @include('partials.verify-email-banner', ['inline' => true])

        {{-- Only when something has stopped: then it must not be missed (Von Restorff). --}}
        @if ($healthStatus === 'bad')
            <div class="ob-alert ob-alert-danger" role="alert" id="healthBanner"><i class="ph-fill ph-warning-octagon" aria-hidden="true"></i>
                <span>Background work has stopped: {{ collect($health)->where('status', 'bad')->pluck('label')->join(', ', ' and ') }}. <a href="#systemHealth" class="ob-link">See System health</a></span>
            </div>
        @endif

        {{-- Layer 1: act now. Verifying registrations is the admin's main job; stock alerts are where to suggest help. --}}
        {{-- Nothing to review: one calm line, and the stock alerts below get the whole width. --}}
        @if ($waiting === 0)
            <div class="db-clear" id="reviewQueue" role="status">
                <i class="ph-fill ph-check-circle" aria-hidden="true"></i>
                <div>
                    <strong>Nothing is waiting for review</strong>
                    <span class="ob-muted">New organizations and donor cards appear here when they are submitted.</span>
                </div>
            </div>
        @endif

        <div class="row g-3 mb-3 db-top">
            @if ($waiting > 0)
            <div class="col-12">
                <div class="ob-panel db-attn db-act" id="reviewQueue">
                    <div class="ob-panel-head">
                        <h2 class="ob-panel-title"><i class="ph ph-tray" aria-hidden="true"></i> Waiting for review <span class="db-count" aria-label="{{ $waiting }} waiting">{{ $waiting }}</span></h2>
                    </div>
                        @php $reviewCols = ($pendingOrganizations->isNotEmpty() ? 1 : 0) + ($pendingDonors->isNotEmpty() ? 1 : 0); @endphp
                        {{-- Only the kinds that have something waiting; an empty column said "None waiting." in a tall box. --}}
                        <div class="row g-3">
                            @if ($pendingOrganizations->isNotEmpty())
                            <div class="{{ $reviewCols === 2 ? 'col-md-6' : 'col-12' }}">
                                <div class="da-sub">Organizations</div>
                                @forelse ($pendingOrganizations as $org)
                                    <div class="ob-item" style="--i: {{ $loop->index }};">
                                        <span class="ad-initial sq">{{ strtoupper(substr($org->org_name, 0, 1)) }}</span>
                                        <div style="min-width:0;">
                                            <a href="{{ route('admin.organizations.index', ['status' => 'pending']) }}#org-{{ $org->id }}" class="ad-name d-block text-truncate">{{ $org->org_name }}</a>
                                            <div class="ob-muted">{{ $org->user->name ?? 'Deleted account' }} &middot; <span title="{{ $org->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $org->created_at->diffForHumans() }}</span>
                                                @if ($org->created_at->lte(now()->subDays(2)))<span class="ob-badge ob-badge-amber ms-1">Waiting over 2 days</span>@endif
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="ob-muted mb-0">None waiting.</p>
                                @endforelse
                                @if ($stats['pendingOrganizations'] > 0)
                                    <a href="{{ route('admin.organizations.index', ['status' => 'pending']) }}" class="ob-btn ob-btn-sm ob-btn-primary mt-2">Review organizations</a>
                                @endif
                            </div>
                            @endif
                            @if ($pendingDonors->isNotEmpty())
                            <div class="{{ $reviewCols === 2 ? 'col-md-6' : 'col-12' }}">
                                <div class="da-sub">Donor cards</div>
                                @forelse ($pendingDonors as $donor)
                                    <div class="ob-item" style="--i: {{ $loop->index }};">
                                        <span class="ob-bt">{{ $donor->blood_type }}</span>
                                        <div style="min-width:0;">
                                            <a href="{{ route('admin.donors.index', ['status' => 'pending']) }}#donor-{{ $donor->id }}" class="ad-name d-block text-truncate">{{ $donor->user->name ?? 'Deleted account' }}</a>
                                            <div class="ob-muted">Submitted <span title="{{ $donor->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $donor->created_at->diffForHumans() }}</span>
                                                @if ($donor->created_at->lte(now()->subDays(2)))<span class="ob-badge ob-badge-amber ms-1">Waiting over 2 days</span>@endif
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="ob-muted mb-0">None waiting.</p>
                                @endforelse
                                @if ($stats['pendingDonors'] > 0)
                                    <a href="{{ route('admin.donors.index', ['status' => 'pending']) }}" class="ob-btn ob-btn-sm ob-btn-primary mt-2">Review donor cards</a>
                                @endif
                            </div>
                            @endif
                        </div>
                </div>
            </div>
            @endif

            <!-- Open automatic stock alerts across every organization (App\Support\StockAlerts) -->
            <div class="col-12">
                {{-- Admins only suggest help and never move stock, so the alerts are not an action list: closed until opened,
                     with the count on the bar. --}}
                <details class="db-fold" id="stockAlertsPanel" data-remember="admin-alerts">
                    <summary>
                        <span class="db-fold-icon" aria-hidden="true"><i class="ph ph-bell"></i></span>
                        <span>
                            <span class="db-fold-title">Open stock alerts</span>
                            <span class="db-fold-hint">Organizations low or out of a blood type, and who nearby could help</span>
                        </span>
                        @if ($stockAlertCount > 0)
                            <span class="db-count ms-auto" aria-label="{{ $stockAlertCount }} open">{{ $stockAlertCount }}</span>
                        @else
                            <span class="ob-badge ob-badge-green ms-auto">None open</span>
                        @endif
                        <span class="db-fold-toggle ms-0" aria-hidden="true"><span class="when-closed">Show</span><span class="when-open">Hide</span> <i class="ph ph-caret-down"></i></span>
                    </summary>
                    <div class="db-fold-body">
                <div class="ob-panel">
                    @if ($stockAlertCount > $stockAlerts->count())<p class="ob-muted mb-2">Worst {{ $stockAlerts->count() }} shown.</p>@endif
                    {{-- One block per organization: a line per status, a chip per type. A suggestion is shown only
                         where a facility can actually help; the types with none share one sentence. --}}
                    @forelse ($stockAlerts->groupBy('organization_id') as $group)
                        @php
                            $byStatus = $group->groupBy('status');
                            $helped = $group->filter(fn ($a) => ! empty($stockAlertSpare[$a->id] ?? []));
                            $unhelped = $group->reject(fn ($a) => ! empty($stockAlertSpare[$a->id] ?? []))->pluck('blood_type');
                        @endphp
                        <div class="da-alert db-group" style="--i: {{ $loop->index }};">
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                <span class="da-alert-org">{{ $group->first()->organization->org_name ?? 'Deleted organization' }}</span>
                                <span class="ob-muted ms-auto" title="{{ $group->min('created_at')->toDisplay()->format('M j, Y g:i A') }}">since {{ $group->min('created_at')->diffForHumans() }}</span>
                            </div>
                            @foreach (['out_of_stock', 'critical', 'low'] as $status)
                                @if (isset($byStatus[$status]))
                                    @php [$alertLabel, $alertClass] = \App\Support\StockStatus::META[$status]; @endphp
                                    <div class="db-group-line">
                                        <span class="ob-badge {{ $alertClass }}">{{ $alertLabel }}</span>
                                        <span class="db-group-chips">
                                            @foreach ($byStatus[$status] as $alert)
                                                <span class="ob-bt" title="{{ $alert->blood_type }}: {{ $alert->units_on_hand }} bag{{ $alert->units_on_hand === 1 ? '' : 's' }} on hand">{{ $alert->blood_type }}</span>
                                            @endforeach
                                        </span>
                                    </div>
                                @endif
                            @endforeach
                            {{-- Who could help is one tap away (progressive disclosure): the chips above are the news, this is the follow-up. --}}
                            @if ($helped->isNotEmpty() || $unhelped->isNotEmpty())
                            <details class="da-help">
                            <summary>Where to find stock</summary>
                            {{-- One facility per line, so names, distances and numbers can be scanned and tapped (chunking, Fitts's Law). --}}
                            @foreach ($helped as $alert)
                                <div class="ob-muted ps-1 pt-2">
                                    Nearest with {{ $alert->blood_type }} to spare:
                                    <ul class="da-spare">
                                        @foreach ($stockAlertSpare[$alert->id] as $f)
                                            <li>
                                                <strong>{{ $f['name'] }}</strong>
                                                <span class="ob-badge ob-badge-grey">{{ $f['bags'] }} bag{{ $f['bags'] === 1 ? '' : 's' }}</span>
                                                @if ($f['distance'])
                                                    <span>{{ $f['distance'] }}@if ($f['drive']) &middot; about {{ $f['drive'] }} by car @endif</span>
                                                @elseif ($f['city'])
                                                    <span>{{ $f['city'] }}</span>
                                                @endif
                                                @if ($f['phone'])
                                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $f['phone']) }}" class="ob-link"><i class="ph ph-phone" aria-hidden="true"></i> {{ $f['phone'] }}</a>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                            @if ($unhelped->isNotEmpty())
                                <div class="ob-muted ps-1 pt-2">No other verified facility has {{ $unhelped->join(', ', ' or ') }} to spare right now.</div>
                            @endif
                            </details>
                            @endif
                        </div>
                    @empty
                        @include('partials.empty-state', ['icon' => 'check-circle', 'title' => 'No stock alerts', 'text' => 'No organization is low, critical or out of any blood type right now.'])
                    @endforelse
                </div>
                    </div>
                </details>
            </div>
        </div>

        {{-- Layer 2: the blood-type table below is the platform today. The review queue is the band above, open requests are in the
             subtitle and the unit total is in the table's header, so no tiles repeat them. --}}

        <div class="row g-3 mb-3">
            {{-- Stock and donor cards share one table: the same eight blood types were drawn as two bar charts side by side. --}}
            <div class="col-xl-8">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <h2 class="ob-panel-title"><i class="ph ph-drop-half" aria-hidden="true"></i> Blood types across the network</h2>
                        <span class="ob-muted">{{ number_format($stats['unitsInStock']) }} units &middot; {{ number_format($stats['donorCards']) }} donor cards</span>
                    </div>
                    <div class="table-responsive">
                        <table class="ob-table" id="typeTable">
                            <thead>
                                <tr>
                                    <th scope="col">Type</th>
                                    <th scope="col">Units in stock</th>
                                    <th scope="col"><span class="visually-hidden">Stock status</span></th>
                                    <th scope="col" class="text-end"><span class="d-none d-sm-inline">Donor </span>cards</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($charts['bloodTypes'] as $type)
                                    @php $n = $charts['stockByType'][$type]; $st = $charts['stockStatus'][$type]; $cards = $charts['donorsByType'][$type]; @endphp
                                    <tr @if ($st['days'] !== null) title="About {{ $st['days'] }} days of supply" @endif>
                                        <td><span class="ob-bt">{{ $type }}</span></td>
                                        <td class="da-bar-cell">
                                            <div class="ob-bar-row p-0">
                                                <div class="ob-bar-track">@if ($n > 0)<div class="ob-bar-fill" style="width: {{ round($n / $maxStock * 100) }}%; --i: {{ $loop->index }};"></div>@endif</div>
                                                <span class="ob-bar-num">{{ $n }}</span>
                                            </div>
                                        </td>
                                        <td>@if ($st['status'] !== 'normal')<span class="ob-badge {{ $st['class'] }}">{{ $st['label'] }}</span>@endif</td>
                                        <td class="text-end fw-bold" style="font-variant-numeric: tabular-nums;">{{ $cards }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="ob-panel db-ref h-100">
                    <div class="ob-panel-head">
                        <h2 class="ob-panel-title"><i class="ph ph-notebook" aria-hidden="true"></i> Latest actions</h2>
                        <a href="{{ route('admin.audit.index') }}" class="ob-link">Audit log</a>
                    </div>
                    @forelse ($recentActions as $log)
                        <div class="ob-item">
                            <div class="me-auto" style="min-width:0;">
                                <div class="da-action-title">{{ $log->action }}</div>
                                <div class="ob-muted text-truncate">{{ $log->description }}</div>
                            </div>
                            <span class="ob-muted da-when" title="{{ $log->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $log->created_at->diffForHumans(null, true, true) }}</span>
                        </div>
                    @empty
                        @include('partials.empty-state', ['icon' => 'journal-text', 'title' => 'No actions recorded yet', 'text' => 'Approvals, rejections and other changes appear here.'])
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Layer 3: trends, behind one tap (progressive disclosure). --}}
        <details class="db-fold" id="trendsFold" data-remember="admin-trends">
            <summary>
                <span class="db-fold-icon" aria-hidden="true"><i class="ph ph-chart-line-up"></i></span>
                <span>
                    <span class="db-fold-title">Trends and forecast</span>
                    <span class="db-fold-hint">Bags requested and collected, requests by status, organizations, and the demand forecast</span>
                </span>
                <span class="db-fold-toggle" aria-hidden="true"><span class="when-closed">Show</span><span class="when-open">Hide</span> <i class="ph ph-caret-down"></i></span>
            </summary>
            <div class="db-fold-body">
                <div class="row g-3 mb-3">
                    <div class="col-xl-8">
                        <div class="ob-panel h-100">
                            <div class="ob-panel-head">
                                <h2 class="ob-panel-title"><i class="ph ph-chart-line" aria-hidden="true"></i> Bags requested and collected, last 6 months</h2>
                                @unless ($trendEmpty)
                                    <ul class="ob-legend inline" aria-hidden="true">
                                        <li><span class="line" style="background:#A6322F;"></span> Bags requested</li>
                                        <li><span class="line" style="background:#2C6BA6;"></span> Bags collected</li>
                                    </ul>
                                @endunless
                            </div>
                            @if ($charts['forecastDemo'] > 0)
                                <div class="ob-alert ob-alert-warning" role="note"><i class="ph-fill ph-warning" aria-hidden="true"></i>
                                    <span>Includes {{ $charts['forecastDemo'] }} demo request{{ $charts['forecastDemo'] === 1 ? '' : 's' }} made up for testing. Not real demand.</span></div>
                            @endif
                            @if ($trendEmpty)
                                @include('partials.empty-state', ['icon' => 'graph-up', 'title' => 'Nothing in the last six months', 'text' => 'Bags requested and bags collected will be charted here month by month.'])
                            @else
                                <div class="da-chart" data-chart-wait><canvas id="trendChart" role="img" aria-label="Bags requested and bags collected per month over the last six months" aria-describedby="trendSummary"></canvas></div>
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
                                <h2 class="ob-panel-title"><i class="ph ph-chart-pie-slice" aria-hidden="true"></i> Requests by status</h2>
                                <a href="{{ route('admin.exports.requests') }}" class="ob-link"><i class="ph ph-file-csv" aria-hidden="true"></i> Export CSV</a>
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
                <div class="row g-3">
                    <div class="col-xl-4">
                        <div class="ob-panel h-100">
                            <div class="ob-panel-head">
                                <h2 class="ob-panel-title"><i class="ph ph-building-office" aria-hidden="true"></i> Organizations</h2>
                                <a href="{{ route('admin.organizations.index') }}" class="ob-link">View all {{ $orgTotal }}</a>
                            </div>
                            @if ($orgTotal > 0)
                                <div class="mb-3">@include('partials.status-bar', ['segments' => $orgBar, 'what' => 'Organizations by verification'])</div>
                            @else
                                @include('partials.empty-state', ['icon' => 'building', 'title' => 'No organizations yet', 'text' => 'New registrations appear in the review queue.'])
                            @endif
                            <div class="da-sub">Verified in the last 7 days</div>
                            <div class="da-big">{{ number_format($stats['verifiedThisWeek']) }}</div>
                            <div class="ob-muted">Organizations and donor cards approved</div>
                        </div>
                    </div>
                    <div class="col-xl-8">
                        @include('organization.partials.demand-forecast', ['forecast' => $charts['forecast'], 'forecastDemo' => $charts['forecastDemo'], 'forecastScope' => 'Requests sent to every organization.'])
                    </div>
                </div>
            </div>
        </details>

        {{-- Whether the background work (scheduler, queue, email) is running: App\Support\SystemHealth.
             Closed while everything runs; open by itself when something needs a look. --}}
        <details class="db-fold" id="systemHealth" @if ($healthStatus !== 'ok') open @endif>
            <summary>
                <span class="db-fold-icon" aria-hidden="true"><i class="ph ph-pulse"></i></span>
                <span>
                    <span class="db-fold-title">System health</span>
                    <span class="db-fold-hint">Hourly jobs, emails, failed work, and whether the records agree</span>
                </span>
                <span class="ob-badge {{ $healthMeta[$healthStatus][1] }} ms-auto">{{ $healthWord }}</span>
                <span class="db-fold-toggle ms-0" aria-hidden="true"><span class="when-closed">Show</span><span class="when-open">Hide</span> <i class="ph ph-caret-down"></i></span>
            </summary>
            <div class="db-fold-body">
                <div class="ob-panel">
                    @foreach ($health as $check)
                        @php
                            [$icon, $class, $word] = $healthMeta[$check['status']];
                            // "Running" suits background work, not "stock counters match": a data check that passes says OK.
                            if (str_starts_with($check['key'], 'data_') && $check['status'] === 'ok') { $word = 'OK'; }
                        @endphp
                        <div class="ob-item" data-health="{{ $check['key'] }}">
                            <span class="ob-badge {{ $class }} da-health-badge"><i class="ph-fill {{ $icon }}" aria-hidden="true"></i> {{ $word }}</span>
                            <div style="min-width:0;">
                                <div class="fw-semibold">{{ $check['label'] }}</div>
                                <div class="ob-muted">{{ $check['detail'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </details>
    </div>

    @include('partials.chartjs')
    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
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
            // Placeholder (app.scss, [data-chart-wait]) goes away once the chart is drawn.
            trendCanvas.parentElement.classList.add('is-drawn');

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

<x-layouts.organization heading="Organization Dashboard" subheading="Manage requests, stock, and donation drives">

    @php
        $units = $stockStatus->map(fn ($s) => $s['units']);
        $maxStock = max(1, $units->max());
        $lowCount = $stockStatus->filter(fn ($s) => \App\Support\StockStatus::needsAttention($s['status']))->count();

        $statusBar = \App\Support\RequestStatuses::segments($requestCounts);
        $requestTotal = collect($statusBar)->sum(fn ($s) => $s[1]);

        $statusBadges = [
            'open' => ['Pending', 'ob-badge-amber'],
            'awaiting_stock' => ['Awaiting stock', 'ob-badge-blue'],
            'fulfilled' => ['Fulfilled', 'ob-badge-green'],
            'expired' => ['Expired', 'ob-badge-grey'],
        ];
    @endphp

    <style>
        /* Ranked lists (rows are .ob-item) */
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
        .od-change { font-weight: 700; font-size: .84rem; font-variant-numeric: tabular-nums; width: 34px; text-align: right; flex-shrink: 0; }
        .od-change.in { color: #2E7D42; }
        .od-change.out { color: var(--bl-crimson); }

        /* Attention panel (#attentionPanel) */
        .od-todo-icon { width: 34px; height: 34px; border-radius: 9px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: .95rem; }
        .od-todo-title { font-weight: 700; font-size: .88rem; display: flex; align-items: center; gap: .35rem; flex-wrap: wrap; }
        #attentionPanel .ob-item { flex-wrap: wrap; }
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

        @php
            $morePriority = $stats['pendingRequests'] - $attention['priority']->count();
            $hasAttention = $stats['pendingRequests'] > 0 || $attention['fillable']->isNotEmpty()
                || $attention['alerts']->isNotEmpty() || $attention['expiring'] > 0;
            $bags = fn (int $n) => $n . ' bag' . ($n === 1 ? '' : 's');
        @endphp

        @if ($hasAttention)
            <!-- What staff can act on now, first on the page (serial position). It lists; it never ranks or holds a request. -->
            <div class="ob-panel mb-3" id="attentionPanel">
                <div class="ob-panel-head">
                    <p class="ob-panel-title"><i class="bi bi-flag-fill"></i> Needs your attention</p>
                </div>

                @foreach ($attention['priority'] as $req)
                    <div class="ob-item">
                        <span class="od-todo-icon" style="background:#FCF3D9; color:#8C5D00;"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
                        <div class="me-auto" style="min-width:0;">
                            <div class="od-todo-title">Set the priority: <span class="ob-bt">{{ $req->blood_type_needed }}</span> {{ $bags($req->units_needed) }} for {{ $req->requester->name ?? 'a deleted account' }}</div>
                            <div class="ob-muted">
                                Sent <span title="{{ $req->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $req->created_at->diffForHumans() }}</span>
                                @if ($req->expires_at) &middot; needed by {{ $req->expires_at->format('M j') }} @endif
                                &middot; suggested {{ ucfirst($req->suggestedPriority()) }}
                            </div>
                        </div>
                        <a href="{{ route('organization.requests.show', $req) }}" class="ob-btn ob-btn-sm ob-btn-primary">Review</a>
                    </div>
                @endforeach
                @if ($morePriority > 0)
                    <div class="ob-item"><a href="{{ route('organization.requests.index', ['status' => 'open', 'urgency' => 'unset']) }}" class="ob-link">{{ $morePriority }} more waiting for a priority</a></div>
                @endif

                @foreach ($attention['fillable'] as $req)
                    <div class="ob-item">
                        <span class="od-todo-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
                        <div class="me-auto" style="min-width:0;">
                            <div class="od-todo-title">Enough <span class="ob-bt">{{ $req->blood_type_needed }}</span> in stock to release {{ $bags($req->units_needed) }}</div>
                            <div class="ob-muted">This request is waiting for stock. Release it from the request page.</div>
                        </div>
                        <a href="{{ route('organization.requests.show', $req) }}" class="ob-btn ob-btn-sm">Review</a>
                    </div>
                @endforeach

                @foreach ($attention['alerts'] as $alert)
                    @php [$alertLabel, $alertClass] = \App\Support\StockStatus::META[$alert->status]; @endphp
                    <div class="ob-item">
                        <span class="od-todo-icon" style="background:var(--bl-crimson-tint); color:var(--bl-crimson-accent);"><i class="bi bi-droplet-half" aria-hidden="true"></i></span>
                        <div class="me-auto" style="min-width:0;">
                            <div class="od-todo-title"><span class="ob-bt">{{ $alert->blood_type }}</span> <span class="ob-badge {{ $alertClass }}">{{ $alertLabel }}</span> {{ $bags($alert->units_on_hand) }} on hand</div>
                            <div class="ob-muted">Since <span title="{{ $alert->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $alert->created_at->diffForHumans() }}</span></div>
                        </div>
                        @if ($call = $recentCalls[$alert->blood_type] ?? null)
                            <span class="ob-muted" title="{{ $call->recipients }} donor(s) told">Donors called {{ $call->created_at->diffForHumans() }}</span>
                        @else
                            <form method="POST" action="{{ route('organization.stock.call-donors') }}" data-confirm="Tell matching {{ $alert->blood_type }} donors in {{ $org->city ?: 'your city' }} that you need them?">
                                @csrf
                                <input type="hidden" name="blood_type" value="{{ $alert->blood_type }}">
                                <button type="submit" class="ob-btn ob-btn-sm"><i class="bi bi-megaphone" aria-hidden="true"></i> Call donors</button>
                            </form>
                        @endif
                    </div>
                @endforeach

                @if ($attention['expiring'] > 0)
                    <div class="ob-item">
                        <span class="od-todo-icon" style="background:#DCE9F7; color:#2C6BA6;"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
                        <div class="me-auto" style="min-width:0;">
                            <div class="od-todo-title">{{ $bags($attention['expiring']) }} expire within {{ config('blood.expiring_soon_days') }} days</div>
                            <div class="ob-muted">{{ $attention['expired'] > 0 ? $bags($attention['expired']) . ' already expired and should be discarded.' : 'Use them first or move them to a facility that needs them.' }}</div>
                        </div>
                        <a href="{{ route('organization.stock.index', ['panel' => 'expiring']) }}" class="ob-btn ob-btn-sm">Check bags</a>
                    </div>
                @endif
            </div>
        @endif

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
                <a href="{{ route('organization.stock.movements') }}" class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="bi bi-heart-pulse-fill"></i></span>
                    <div>
                        <div class="ob-kpi-label">Received, last 7 days</div>
                        <div class="ob-kpi-value">{{ number_format($stats['receivedThisWeek']) }}</div>
                        <div class="ob-kpi-caption">Bags from drives, walk-ins, donors and transfers</div>
                    </div>
                </a>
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
                                    <tr><td colspan="5">@include('partials.empty-state', ['icon' => 'clipboard2-pulse', 'title' => 'No requests yet', 'text' => 'Blood requests that members send to you appear here.'])</td></tr>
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
                        <div class="ob-bar-row" title="{{ $type }}: {{ $units[$type] }} unit{{ $units[$type] === 1 ? '' : 's' }}{{ $st['days'] !== null ? ', about ' . $st['days'] . ' days of supply' : '' }}">
                            <span class="ob-bt">{{ $type }}</span>
                            <div class="ob-bar-track">
                                @if ($units[$type] > 0)
                                    <div class="ob-bar-fill" style="width: {{ round($units[$type] / $maxStock * 100) }}%;"></div>
                                @endif
                            </div>
                            <span class="ob-bar-num">{{ $units[$type] }}</span>
                            <span class="ob-bar-flag">@if ($st['status'] !== 'normal')<span class="ob-badge {{ $st['class'] }}">{{ $st['label'] }}</span>@endif</span>
                        </div>
                    @endforeach
                    <p class="ob-muted mt-2 mb-0">Units available now. Status compares them with how many you dispatched a day over the last {{ config('blood.stock.usage_window_days') }} days.</p>
                </div>
            </div>
        </div>


        <div class="row g-3 mb-3">
            <!-- Upcoming drives -->
            <div class="col-md-6 col-xl-4">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-megaphone"></i> Upcoming drives</p>
                        <a href="{{ route('organization.drives.index') }}" class="ob-link">All drives</a>
                    </div>
                    @forelse ($drives as $drive)
                        <div class="ob-item">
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
                        @include('partials.empty-state', ['icon' => 'calendar-x', 'title' => 'No drives scheduled', 'text' => 'Drives you post appear here with their sign-ups.', 'action' => ['url' => route('organization.drives.create'), 'label' => 'Post a drive']])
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
                        @include('partials.status-bar', ['segments' => $statusBar, 'what' => 'Requests by status'])
                    @else
                        @include('partials.empty-state', ['icon' => 'pie-chart', 'title' => 'No requests received yet', 'text' => 'The split by status appears once requests arrive.'])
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
                        <div class="ob-item">
                            <span class="ob-bt">{{ $mv->blood_type }}</span>
                            <div style="min-width:0;" class="me-auto">
                                <div style="font-size:.86rem; font-weight:600;">{{ $mv->label }}</div>
                                <div class="ob-muted text-truncate">
                                    {{ $mv->context ? $mv->context . ' · ' : '' }}<span title="{{ $mv->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $mv->created_at->diffForHumans() }}</span>
                                </div>
                            </div>
                            {{-- The sign carries the meaning; the colour only backs it up. --}}
                            <span class="od-change {{ $mv->change > 0 ? 'in' : ($mv->change < 0 ? 'out' : '') }}">{{ $mv->change > 0 ? '+' . $mv->change : ($mv->change < 0 ? '−' . abs($mv->change) : '0') }}</span>
                        </div>
                    @empty
                        @include('partials.empty-state', ['icon' => 'arrow-left-right', 'title' => 'No stock movements yet', 'text' => 'Bags received, issued and discarded appear here.', 'action' => ['url' => route('organization.stock.index'), 'label' => 'Record intake']])
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Last: the forecast is advisory and read now and then (progressive disclosure). Demand over time and forecast -->
        <div class="mb-3">
            @include('organization.partials.demand-forecast', ['forecast' => $forecast, 'forecastDemo' => $forecastDemo, 'forecastScope' => 'Requests sent to ' . $org->org_name . '.'])
        </div>
    </div>

    @push('scripts')
    <script>
        // "Call donors" sends real notifications, so it asks once before it goes.
        document.querySelectorAll('#attentionPanel form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (e) => {
                if (!confirm(form.dataset.confirm)) e.preventDefault();
            });
        });
    </script>
    @endpush

</x-layouts.organization>

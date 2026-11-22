<x-layouts.organization heading="Organization Dashboard" subheading="Manage requests, stock, and donation drives">

    @php
        $units = $stockStatus->map(fn ($s) => $s['units']);
        $maxStock = max(1, $units->max());
        $lowTypes = $stockStatus->filter(fn ($s) => \App\Support\StockStatus::needsAttention($s['status']))->keys();

        $statusBar = \App\Support\RequestStatuses::segments($requestCounts);
        $requestTotal = collect($statusBar)->sum(fn ($s) => $s[1]);

        $statusBadges = [
            'open' => ['Pending', 'ob-badge-amber'],
            'awaiting_stock' => ['Awaiting stock', 'ob-badge-blue'],
            'fulfilled' => ['Fulfilled', 'ob-badge-green'],
            'expired' => ['Expired', 'ob-badge-grey'],
        ];

        $morePriority = $stats['pendingRequests'] - $attention['priority']->count();
        $attentionCount = $stats['pendingRequests'] + $attention['fillable']->count()
            + $attention['alerts']->count() + ($attention['expiring'] > 0 ? 1 : 0);
        $bags = fn (int $n) => $n . ' bag' . ($n === 1 ? '' : 's');
        $nextDrive = $drives->first();
        $row = 0; // stagger index for the attention items

        // One or two short types each get their own row with a one-tap "Call donors". From three up they
        // become a single row (a line per status, a chip per type) and the calling happens on the stock
        // page, so a bank that is short on many types is not shown the same row and button over and over.
        $groupAlerts = $attention['alerts']->count() > 2;
        $alertsByStatus = $attention['alerts']->groupBy('status');
        $fillableShown = $attention['fillable']->take(3);
        $moreFillable = $attention['fillable']->count() - $fillableShown->count();
        $typesShort = $attention['alerts']->count();
    @endphp

    <style>
        .od-date { flex-shrink: 0; width: 46px; text-align: center; background: var(--bl-hover); border-radius: 10px; padding: .35rem 0; line-height: 1.1; }
        .od-date .m { display: block; font-size: .7rem; font-weight: 800; text-transform: uppercase; color: var(--bl-crimson-accent); }
        .od-date .d { display: block; font-size: 1.1rem; font-weight: 800; }
        .od-item-title { font-weight: 700; font-size: .92rem; color: inherit; text-decoration: none; }
        a.od-item-title:hover { color: var(--bl-crimson); }

        /* The whole request row opens the request (the name link is stretched over it). */
        .od-row { position: relative; }
        .od-row td { transition: background-color 150ms ease; }
        .od-row:hover td { background: var(--bl-inset); }
        .od-row .stretched-link:focus-visible { outline: none; }
        .od-row:focus-within { outline: 2px solid var(--bl-crimson); outline-offset: -2px; }
        .od-table td { font-size: .9rem; }
        .od-num { font-variant-numeric: tabular-nums; }

        .od-change { font-weight: 700; font-size: .9rem; font-variant-numeric: tabular-nums; width: 38px; text-align: right; flex-shrink: 0; }
        .od-change.in { color: #2E7D42; }
        .od-change.out { color: var(--bl-crimson); }
        .od-move-label { font-size: .9rem; font-weight: 600; }

        #attentionPanel .ob-item { flex-wrap: wrap; }
        .od-stock-note { margin: .75rem 0 0; }
    </style>

    <div class="ob db">

        <div class="ob-head">
            <x-avatar :user="auth()->user()" :fallback="$org->org_name" class="ob-avatar" />
            <div class="me-auto">
                <h1>{{ $org->org_name }}</h1>
                <p class="ob-head-sub">{{ now()->toDisplay()->format('l, F j') }} &middot; signed in as {{ auth()->user()->name }}</p>
            </div>
            <a href="{{ route('organization.requests.index') }}" class="ob-btn"><i class="ph ph-clipboard-text" aria-hidden="true"></i> Blood requests</a>
            <a href="{{ route('organization.stock.index') }}" class="ob-btn ob-btn-primary"><i class="ph ph-drop-half" aria-hidden="true"></i> Manage stock</a>
        </div>

        @include('organization.partials.ui')
        @include('partials.dashboard-ui')

        {{-- Layer 1: act now. What staff can act on, first on the page (serial position). It lists; it never ranks or holds a request. --}}
        @if ($attentionCount > 0)
            <div class="ob-panel db-attn db-act mb-3" id="attentionPanel">
                <div class="ob-panel-head">
                    <h2 class="ob-panel-title"><i class="ph ph-flag" aria-hidden="true"></i> Needs your attention <span class="db-count" aria-label="{{ $attentionCount }} items">{{ $attentionCount }}</span></h2>
                </div>

                @foreach ($attention['priority'] as $req)
                    <div class="ob-item" style="--i: {{ $row++ }};">
                        <span class="db-todo-icon" style="background:#FCF3D9; color:#8C5D00;"><i class="ph ph-hourglass-medium" aria-hidden="true"></i></span>
                        <div class="me-auto" style="min-width:0;">
                            <div class="db-todo-title">Set the priority: <span class="ob-bt">{{ $req->blood_type_needed }}</span> {{ $bags($req->units_needed) }} for {{ $req->requester->name ?? 'a deleted account' }}</div>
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
                    <div class="ob-item" style="--i: {{ $row++ }};"><a href="{{ route('organization.requests.index', ['status' => 'open', 'urgency' => 'unset']) }}" class="ob-link">{{ $morePriority }} more waiting for a priority</a></div>
                @endif

                @foreach ($fillableShown as $req)
                    <div class="ob-item" style="--i: {{ $row++ }};">
                        <span class="db-todo-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="ph ph-package" aria-hidden="true"></i></span>
                        <div class="me-auto" style="min-width:0;">
                            <div class="db-todo-title">Enough <span class="ob-bt">{{ $req->blood_type_needed }}</span> in stock to release {{ $bags($req->units_needed) }}</div>
                            <div class="ob-muted">This request is waiting for stock. Release it from the request page.</div>
                        </div>
                        <a href="{{ route('organization.requests.show', $req) }}" class="ob-btn ob-btn-sm">Review</a>
                    </div>
                @endforeach
                @if ($moreFillable > 0)
                    <div class="ob-item" style="--i: {{ $row++ }};"><a href="{{ route('organization.requests.index', ['status' => 'awaiting_stock']) }}" class="ob-link">{{ $moreFillable }} more waiting for stock that you can now release</a></div>
                @endif

                @if ($groupAlerts)
                    {{-- Three or more short types: one row. Each line is a status, each chip a type (the words carry the meaning, the colour backs them up). --}}
                    <div class="ob-item db-group" style="--i: {{ $row++ }};">
                        <span class="db-todo-icon" style="background:var(--bl-crimson-tint); color:var(--bl-crimson-accent);"><i class="ph ph-drop-half" aria-hidden="true"></i></span>
                        <div class="me-auto" style="min-width:0;">
                            <div class="db-todo-title">{{ $typesShort }} blood types are short</div>
                            @foreach (['out_of_stock', 'critical', 'low'] as $status)
                                @if (isset($alertsByStatus[$status]))
                                    @php [$groupLabel, $groupClass] = \App\Support\StockStatus::META[$status]; @endphp
                                    <div class="db-group-line">
                                        <span class="ob-badge {{ $groupClass }}">{{ $groupLabel }}</span>
                                        <span class="db-group-chips">
                                            @foreach ($alertsByStatus[$status] as $alert)
                                                <span class="ob-bt" title="{{ $alert->blood_type }}: {{ $bags($alert->units_on_hand) }} on hand, since {{ $alert->created_at->toDisplay()->format('M j, Y') }}">{{ $alert->blood_type }}</span>
                                            @endforeach
                                        </span>
                                    </div>
                                @endif
                            @endforeach
                            <div class="ob-muted mt-2">Call donors for each type from the stock page.</div>
                        </div>
                        <a href="{{ route('organization.stock.index') }}" class="ob-btn ob-btn-sm">Open stock</a>
                    </div>
                @endif

                @foreach ($groupAlerts ? collect() : $attention['alerts'] as $alert)
                    @php [$alertLabel, $alertClass] = \App\Support\StockStatus::META[$alert->status]; @endphp
                    <div class="ob-item" style="--i: {{ $row++ }};">
                        <span class="db-todo-icon" style="background:var(--bl-crimson-tint); color:var(--bl-crimson-accent);"><i class="ph ph-drop-half" aria-hidden="true"></i></span>
                        <div class="me-auto" style="min-width:0;">
                            <div class="db-todo-title">
                                <span class="ob-bt">{{ $alert->blood_type }}</span> <span class="ob-badge {{ $alertClass }}">{{ $alertLabel }}</span> {{ $bags($alert->units_on_hand) }} on hand
                            </div>
                            <div class="ob-muted">Since <span title="{{ $alert->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $alert->created_at->diffForHumans() }}</span></div>
                        </div>
                        @if ($call = $recentCalls[$alert->blood_type] ?? null)
                            <span class="ob-muted" title="{{ $call->recipients }} donor(s) told"><i class="ph-fill ph-check-circle" aria-hidden="true" style="color:#2E7D42;"></i> Donors called {{ $call->created_at->diffForHumans() }}</span>
                        @else
                            {{-- "Call donors" sends real notifications, so it asks once before it goes. --}}
                            <form method="POST" action="{{ route('organization.stock.call-donors') }}" data-busy="Calling donors…" data-confirm="Tell matching {{ $alert->blood_type }} donors in {{ $org->city ?: 'your city' }} that you need them?">
                                @csrf
                                <input type="hidden" name="blood_type" value="{{ $alert->blood_type }}">
                                <button type="submit" class="ob-btn ob-btn-sm"><i class="ph ph-megaphone" aria-hidden="true"></i> Call donors</button>
                            </form>
                        @endif
                    </div>
                @endforeach

                @if ($attention['expiring'] > 0)
                    <div class="ob-item" style="--i: {{ $row++ }};">
                        <span class="db-todo-icon" style="background:#DCE9F7; color:#2C6BA6;"><i class="ph ph-clock-counter-clockwise" aria-hidden="true"></i></span>
                        <div class="me-auto" style="min-width:0;">
                            <div class="db-todo-title">{{ $bags($attention['expiring']) }} expire within {{ config('blood.expiring_soon_days') }} days</div>
                            <div class="ob-muted">{{ $attention['expired'] > 0 ? $bags($attention['expired']) . ' already expired and should be discarded.' : 'Use them first or move them to a facility that needs them.' }}</div>
                        </div>
                        <a href="{{ route('organization.stock.index', ['panel' => 'expiring']) }}" class="ob-btn ob-btn-sm">Check bags</a>
                    </div>
                @endif
            </div>
        @else
            <div class="db-clear" role="status">
                <i class="ph-fill ph-check-circle" aria-hidden="true"></i>
                <div>
                    <strong>You're all caught up</strong>
                    <span class="ob-muted">Nothing needs your attention right now. New requests and stock alerts will appear here.</span>
                </div>
            </div>
        @endif

        {{-- Layer 2: today at a glance --}}
        {{-- Three numbers. What waits on staff is in the panel above, so it is not counted again here. --}}
        <div class="db-strip" style="--db-cols: 3;">
            <a href="{{ route('organization.stock.index') }}" class="db-stat">
                <div class="db-stat-label">Units in stock</div>
                <div class="db-stat-value">{{ number_format($stats['totalStock']) }}</div>
                <div class="db-stat-caption">
                    @if ($lowTypes->isEmpty())
                        Every blood type at a normal level
                    @else
                        {{ $lowTypes->count() }} of {{ count($bloodTypes) }} types low or out
                    @endif
                </div>
            </a>
            <a href="{{ route('organization.drives.index') }}" class="db-stat">
                <div class="db-stat-label">Upcoming drives</div>
                <div class="db-stat-value">{{ number_format($stats['upcomingDrives']) }}</div>
                <div class="db-stat-caption">{{ $nextDrive ? 'Next: ' . $nextDrive->date->format('M j') . ', ' . $nextDrive->active_signups_count . ' signed up' : 'None scheduled' }}</div>
            </a>
            <a href="{{ route('organization.stock.movements') }}" class="db-stat">
                <div class="db-stat-label">Received, last 7 days</div>
                <div class="db-stat-value">{{ number_format($stats['receivedThisWeek']) }}</div>
                <div class="db-stat-caption">Bags from drives, walk-ins, donors and transfers</div>
            </a>
        </div>

        <div class="row g-3 mb-3">
            <!-- Latest requests -->
            <div class="col-xl-7">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <h2 class="ob-panel-title"><i class="ph ph-clipboard-text" aria-hidden="true"></i> Blood requests</h2>
                        <a href="{{ route('organization.requests.index') }}" class="ob-link">View all {{ $requestTotal }}</a>
                    </div>
                    <div class="table-responsive">
                        <table class="ob-table od-table">
                            <thead>
                                <tr>
                                    <th>Requester</th>
                                    <th>Type</th>
                                    <th class="od-hide-sm">Units</th>
                                    <th class="od-hide-sm">Urgency</th>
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
                                            {{-- Phones hide the Units and Urgency columns; their values read here instead. --}}
                                            <div class="ob-muted od-show-sm">{{ $bags($req->units_needed) }} &middot; {{ $urgency ? ucfirst($urgency) : 'Priority not set' }}</div>
                                        </td>
                                        <td><span class="ob-bt">{{ $req->blood_type_needed }}</span></td>
                                        <td class="od-num od-hide-sm">{{ $req->units_needed }}</td>
                                        <td class="od-hide-sm">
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
                <div class="ob-panel h-100 db-grow">
                    <div class="ob-panel-head">
                        <h2 class="ob-panel-title"><i class="ph ph-chart-bar" aria-hidden="true"></i> Stock by blood type</h2>
                        <a href="{{ route('organization.stock.index') }}" class="ob-link">Manage</a>
                    </div>
                    @foreach ($bloodTypes as $type)
                        @php $st = $stockStatus[$type]; @endphp
                        <div class="ob-bar-row" title="{{ $type }}: {{ $units[$type] }} unit{{ $units[$type] === 1 ? '' : 's' }}{{ $st['days'] !== null ? ', about ' . $st['days'] . ' days of supply' : '' }}">
                            <span class="ob-bt">{{ $type }}</span>
                            <div class="ob-bar-track">
                                @if ($units[$type] > 0)
                                    <div class="ob-bar-fill" style="width: {{ round($units[$type] / $maxStock * 100) }}%; --i: {{ $loop->index }};"></div>
                                @endif
                            </div>
                            <span class="ob-bar-num">{{ $units[$type] }}</span>
                            <span class="ob-bar-flag">@if ($st['status'] !== 'normal')<span class="ob-badge {{ $st['class'] }}">{{ $st['label'] }}</span>@endif</span>
                        </div>
                    @endforeach
                    <p class="ob-muted od-stock-note">Bags on hand now. Status compares them with the last {{ config('blood.stock.usage_window_days') }} days of dispatches.</p>
                </div>
            </div>
        </div>

        {{-- No drives: one slim line with the way to post one, and the movements below get the full width. --}}
        @if ($drives->isEmpty())
            <div class="db-slim">
                <i class="ph ph-calendar-x" aria-hidden="true"></i>
                <div class="db-slim-text">
                    <strong>No drives scheduled</strong>
                    <span class="ob-muted">Drives you post appear here with their sign-ups.</span>
                </div>
                <a href="{{ route('organization.drives.create') }}" class="ob-btn ob-btn-sm">Post a drive</a>
            </div>
        @endif

        {{-- Layer 3: reference. Quieter panels that keep their own height. --}}
        <div class="row g-3 mb-3 db-top">
            @if ($drives->isNotEmpty())
                <!-- Upcoming drives -->
                <div class="col-lg-5">
                    <div class="ob-panel db-ref">
                        <div class="ob-panel-head">
                            <h2 class="ob-panel-title"><i class="ph ph-megaphone" aria-hidden="true"></i> Upcoming drives</h2>
                            <a href="{{ route('organization.drives.index') }}" class="ob-link">All drives</a>
                        </div>
                        @foreach ($drives as $drive)
                            <div class="ob-item">
                                <div class="db-date">
                                    <span class="m">{{ $drive->date->format('M') }}</span>
                                    <span class="d">{{ $drive->date->format('j') }}</span>
                                </div>
                                <div style="min-width:0;">
                                    <a href="{{ route('organization.drives.show', $drive) }}" class="od-item-title">{{ $drive->title }}</a>
                                    <div class="ob-muted">{{ $drive->city }} &middot; {{ $drive->active_signups_count }} signed up</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Latest stock movements -->
            <div class="{{ $drives->isNotEmpty() ? 'col-lg-7' : 'col-12' }}">
                <div class="ob-panel db-ref">
                    <div class="ob-panel-head">
                        <h2 class="ob-panel-title"><i class="ph ph-arrows-left-right" aria-hidden="true"></i> Latest stock movements</h2>
                        <a href="{{ route('organization.stock.movements') }}" class="ob-link">View all</a>
                    </div>
                    @forelse ($movements as $mv)
                        <div class="ob-item">
                            <span class="ob-bt">{{ $mv->blood_type }}</span>
                            <div style="min-width:0;" class="me-auto">
                                <div class="od-move-label">{{ $mv->label }}</div>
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

        {{-- Layer 3: trends. Advisory and read now and then, so it waits behind one tap (progressive disclosure). --}}
        <details class="db-fold" id="trendsFold" data-remember="org-trends">
            <summary>
                <span class="db-fold-icon" aria-hidden="true"><i class="ph ph-chart-line-up"></i></span>
                <span>
                    <span class="db-fold-title">Trends and forecast</span>
                    <span class="db-fold-hint">Requests by status{{ $requestTotal > 0 ? ' (' . number_format($requestTotal) . ' received)' : '' }}, and how many bags to expect next</span>
                </span>
                <span class="db-fold-toggle" aria-hidden="true"><span class="when-closed">Show</span><span class="when-open">Hide</span> <i class="ph ph-caret-down"></i></span>
            </summary>
            <div class="db-fold-body">
                <div class="row g-3">
                    <div class="col-xl-4">
                        <div class="ob-panel h-100">
                            <div class="ob-panel-head">
                                <h2 class="ob-panel-title"><i class="ph ph-chart-pie-slice" aria-hidden="true"></i> Requests by status</h2>
                                <span class="ob-muted">{{ number_format($requestTotal) }} received</span>
                            </div>
                            @if ($requestTotal > 0)
                                @include('partials.status-bar', ['segments' => $statusBar, 'what' => 'Requests by status'])
                            @else
                                @include('partials.empty-state', ['icon' => 'pie-chart', 'title' => 'No requests received yet', 'text' => 'The split by status appears once requests arrive.'])
                            @endif
                        </div>
                    </div>
                    <div class="col-xl-8">
                        @include('organization.partials.demand-forecast', ['forecast' => $forecast, 'forecastDemo' => $forecastDemo, 'forecastScope' => 'Requests sent to ' . $org->org_name . '.'])
                    </div>
                </div>
            </div>
        </details>
    </div>

</x-layouts.organization>

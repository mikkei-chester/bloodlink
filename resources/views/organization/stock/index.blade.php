<x-layouts.organization heading="Blood Stock" subheading="Live inventory, counted automatically from donations and usage">

    @php
        $bloodTypeNames = [
            'A+' => 'A Positive', 'A-' => 'A Negative', 'B+' => 'B Positive', 'B-' => 'B Negative',
            'AB+' => 'AB Positive', 'AB-' => 'AB Negative', 'O+' => 'O Positive', 'O-' => 'O Negative',
        ];

        $units = $stockStatus->map(fn ($s) => $s['units']);
        $maxStock = max(1, $units->max());
        $lowCount = $stockStatus->filter(fn ($s) => \App\Support\StockStatus::needsAttention($s['status']))->count();

        // After a failed or completed dispatch the dispatch pop-up is the one to reopen.
        $reopen = $errors->any() ? old('_stock_tab', 'intake') : null;
    @endphp

    <style>
        /* Stock by blood type: one hue, length carries the amount */
        .bs-row { display: flex; align-items: center; gap: .7rem; padding: .38rem 0; }
        .bs-name { width: 92px; flex-shrink: 0; font-size: .82rem; color: var(--bl-text-2); }
        .bs-track { flex: 1; height: 10px; background: var(--bl-track); border-radius: 4px; overflow: hidden; }
        .bs-fill { height: 100%; min-width: 2px; background: #A6322F; border-radius: 0 4px 4px 0; }
        .bs-num { width: 30px; text-align: right; font-weight: 700; font-size: .9rem; font-variant-numeric: tabular-nums; }
        .bs-flag { width: 92px; text-align: right; }
        .bs-days { width: 42px; text-align: right; font-size: .76rem; color: var(--bl-muted); font-variant-numeric: tabular-nums; }
        .bs-how { margin-top: .75rem; font-size: .8rem; color: var(--bl-muted); }
        .bs-how summary { cursor: pointer; font-weight: 600; color: var(--bl-text-2); }
        .bs-how[open] summary { margin-bottom: .4rem; }
        .bs-flag .ob-badge { font-size: .72rem; padding: .15rem .5rem; }
        /* The call button lives on its row; the column keeps its width so the bars line up either way. */
        .bs-act { width: 8.25rem; flex-shrink: 0; display: flex; justify-content: flex-end; }
        .bs-act form { margin: 0; }
        .bs-call-btn { min-height: 34px; color: var(--bl-crimson); border-color: var(--bl-crimson-tint); background: var(--bl-crimson-tint); font-weight: 700; transition: transform 120ms cubic-bezier(.23, 1, .32, 1), background-color 150ms ease, color 150ms ease; }
        .bs-call-btn:hover { background: var(--bl-crimson); border-color: var(--bl-crimson); color: #fff; }
        .bs-call-btn.is-urgent { background: var(--bl-crimson); border-color: var(--bl-crimson); color: #fff; }
        .bs-call-btn.is-urgent:hover { background: var(--bl-crimson-hover); border-color: var(--bl-crimson-hover); color: #fff; }
        .bs-call-btn:active { transform: scale(.97); }
        .bs-call-btn:focus-visible { outline: 2px solid var(--bl-crimson); outline-offset: 2px; }
        .bs-called { display: inline-flex; align-items: center; gap: .3rem; font-size: .78rem; font-weight: 600; color: #1F5C36; white-space: nowrap; }
        .bs-call-note { display: flex; gap: .45rem; align-items: flex-start; margin: .75rem 0 0; font-size: .82rem; color: var(--bl-muted); }
        .bs-call-note > i { color: var(--bl-crimson-accent); font-size: 1rem; margin-top: .1rem; }
        @media (max-width: 575.98px) {
            .bs-name, .bs-days { display: none; }
            .bs-act { width: auto; }
            .bs-call-word { display: none; }              /* icon only on phones; the label is still read out */
            .bs-call-btn { min-width: 44px; min-height: 40px; }
        }

        /* Latest movements */
        .bs-mv { display: flex; align-items: center; gap: .7rem; padding: .45rem 0; border-bottom: 1px solid var(--bl-divider); }
        .bs-mv:last-child { border-bottom: 0; }
        .bs-mv-change { font-weight: 700; font-size: .86rem; width: 34px; text-align: right; font-variant-numeric: tabular-nums; }

        /* Pop-up forms */
        .bs-modal .modal-content { border: 0; border-radius: 16px; }
        .bs-modal .modal-header { border-bottom: 1px solid var(--bl-neutral); padding: 1rem 1.25rem; }
        .bs-modal .modal-title { font-weight: 800; font-size: 1.05rem; }
        .bs-modal .modal-body { padding: 1.1rem 1.25rem 1.25rem; }
        .bs-quick { display: flex; gap: .4rem; flex-wrap: wrap; }
        .bs-quick button { border: 1px solid var(--bl-border-strong); background: #fff; border-radius: 8px; font-weight: 800; font-size: .8rem; color: #7A231D; padding: .35rem .7rem; }
        .bs-quick button:hover { background: #7A231D; color: #fff; border-color: #7A231D; }

        /* Expiring units slide-over */
        .bs-drawer-backdrop { position: fixed; inset: 0; background: rgba(28,28,30,.42); z-index: 1040; opacity: 0; pointer-events: none; transition: opacity .2s ease; }
        .bs-drawer-backdrop.open { opacity: 1; pointer-events: auto; }
        .bs-drawer { position: fixed; top: 0; right: 0; height: 100%; width: min(440px, 100%); background: #fff; z-index: 1050; box-shadow: -12px 0 40px rgba(28,28,30,.18); transform: translateX(100%); transition: transform .25s ease; display: flex; flex-direction: column; }
        .bs-drawer.open { transform: translateX(0); }
        .bs-drawer-head { padding: 1.1rem 1.25rem; border-bottom: 1px solid var(--bl-neutral); display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
        .bs-drawer-head h2 { font-size: 1.05rem; font-weight: 800; margin: 0 0 .2rem; }
        .bs-drawer-body { padding: 1rem 1.15rem 1.5rem; overflow-y: auto; flex: 1; }
        .bs-expire { border: 1px solid var(--bl-neutral); border-radius: 12px; padding: .8rem .9rem; margin-bottom: .6rem; background: var(--bl-inset); }
        .bs-expire-meta { display: flex; align-items: center; gap: .6rem; margin-bottom: .6rem; }
    </style>

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">{{ $org->org_name }} &middot; {{ now()->toDisplay()->format('l, F j') }}</div>
                <h1>Blood stock</h1>
                <p class="ob-head-sub">Counts change by themselves when donations are logged and units are dispatched or expire.</p>
            </div>
            <button type="button" class="ob-btn" data-bs-toggle="modal" data-bs-target="#dispatchModal" id="openDispatchModal"><i class="ph ph-tray-arrow-up"></i> Log dispatch</button>
            <button type="button" class="ob-btn ob-btn-primary" data-bs-toggle="modal" data-bs-target="#intakeModal" id="openIntakeModal"><i class="ph ph-tray-arrow-down"></i> Record intake</button>
        </div>

        @include('organization.partials.ui')

        <!-- KPI tiles -->
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#FBE3E1; color:#A6322F;"><i class="ph ph-drop"></i></span>
                    <div>
                        <div class="ob-kpi-label">Units in stock</div>
                        <div class="ob-kpi-value">{{ number_format($stats['totalStock']) }}</div>
                        <div class="ob-kpi-caption">Across all blood types</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#FCF3D9; color:#8C5D00;"><i class="ph-fill ph-warning"></i></span>
                    <div>
                        <div class="ob-kpi-label">Low types</div>
                        <div class="ob-kpi-value">{{ $lowCount }} <span style="font-size:1rem; font-weight:600; color:var(--bl-muted);">of 8</span></div>
                        <div class="ob-kpi-caption">Out, critical or low by days of supply</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl">
                <button type="button" class="ob-kpi" id="openExpiringPanel" aria-controls="expiringDrawer">
                    <span class="ob-kpi-icon" style="background:#DCE9F7; color:#2C6BA6;"><i class="ph ph-clock-counter-clockwise"></i></span>
                    <div>
                        <div class="ob-kpi-label">Expiring soon</div>
                        <div class="ob-kpi-value">{{ number_format($stats['expiringSoon'] ?? 0) }}</div>
                        <div class="ob-kpi-caption">Within {{ config('blood.expiring_soon_days') }} days. <span style="color:#1F4E7C; font-weight:700;">Review</span></div>
                    </div>
                </button>
            </div>
            <div class="col-sm-6 col-xl">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="ph ph-chart-line-up"></i></span>
                    <div>
                        <div class="ob-kpi-label">Received this week</div>
                        <div class="ob-kpi-value">{{ number_format($stats['unitsThisWeek']) }}</div>
                        <div class="ob-kpi-caption">Units taken in since Monday</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:var(--bl-neutral); color:var(--bl-text-2);"><i class="ph ph-trash"></i></span>
                    <div>
                        <div class="ob-kpi-label">Wastage</div>
                        <div class="ob-kpi-value">{{ $stats['wastage']['percent'] !== null ? $stats['wastage']['percent'] . '%' : '—' }}</div>
                        <div class="ob-kpi-caption">{{ $stats['wastage']['discarded'] }} discarded of {{ $stats['wastage']['intake'] }} taken in, last {{ $stats['wastage']['days'] }} days</div>
                    </div>
                </div>
            </div>
        </div>

        @if ($openAlerts->isNotEmpty())
            <!-- Automatic stock alerts (App\Support\StockAlerts): opened after a stock change, closed when the type is back to normal -->
            <div class="ob-panel mb-3" id="stockAlertsPanel">
                <div class="ob-panel-head">
                    <p class="ob-panel-title"><i class="ph ph-bell"></i> Stock alerts</p>
                    <span class="ob-muted">Closes by itself when the type is back to normal</span>
                </div>
                <div class="d-flex flex-column gap-2">
                    @foreach ($openAlerts as $alert)
                        @php [$alertLabel, $alertClass] = \App\Support\StockStatus::META[$alert->status]; @endphp
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="ob-bt">{{ $alert->blood_type }}</span>
                            <span class="ob-badge {{ $alertClass }}">{{ $alertLabel }}</span>
                            <span>{{ $alert->units_on_hand }} bag{{ $alert->units_on_hand === 1 ? '' : 's' }} on hand{{ $alert->days_of_supply !== null ? ', about ' . $alert->days_of_supply . ' days of supply' : '' }}</span>
                            <span class="ob-muted ms-auto">since {{ $alert->created_at->diffForHumans() }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($mismatches !== [])
            <div class="ob-alert ob-alert-warning mb-3" role="alert" id="counterMismatch"><i class="ph-fill ph-warning"></i>
                <span>
                    The count for {{ collect(array_keys($mismatches))->join(', ', ' and ') }} does not match the bags on record.
                    <a href="{{ route('organization.stock.count', ['blood_type' => array_key_first($mismatches)]) }}" class="ob-link">Check and fix it</a>
                </span>
            </div>
        @endif

        <div class="row g-3">
            <!-- Current stock -->
            <div class="col-lg-7">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="ph ph-chart-bar"></i> Current stock</p>
                        <span class="d-flex gap-3">
                            <a href="{{ route('organization.stock.trace') }}" class="ob-link" id="traceLink">Trace a bag</a>
                            <a href="{{ route('organization.stock.count') }}" class="ob-link" id="correctCountLink">Correct a count</a>
                        </span>
                    </div>
                    @foreach ($bloodTypes as $type)
                        @php $st = $stockStatus[$type]; @endphp
                        <div class="bs-row" title="{{ $type }}: {{ $units[$type] }} unit{{ $units[$type] === 1 ? '' : 's' }}{{ $st['days'] !== null ? ', about ' . $st['days'] . ' days of supply' : '' }}">
                            <span class="ob-bt">{{ $type }}</span>
                            <span class="bs-name">{{ $bloodTypeNames[$type] ?? $type }}</span>
                            <div class="bs-track">
                                @if ($units[$type] > 0)
                                    <div class="bs-fill" style="width: {{ round($units[$type] / $maxStock * 100) }}%;"></div>
                                @endif
                            </div>
                            <span class="bs-num">{{ $units[$type] }}</span>
                            {{-- The number behind the status, so "Oversupply" or "Low" is never a mystery. --}}
                            <span class="bs-days" title="{{ $st['days'] !== null ? 'Days of supply: '.$units[$type].' bags ÷ '.$st['daily_use'].' issued a day' : ($units[$type] === 0 ? 'No bags on hand' : 'No bags issued in the last '.config('blood.stock.usage_window_days').' days, so the status uses bag counts') }}">
                                {{ $st['days'] !== null ? ($st['days'] >= 100 ? '99+' : rtrim(rtrim(number_format($st['days'], 1), '0'), '.')).' d' : '—' }}
                            </span>
                            <span class="bs-flag">@if ($st['status'] !== 'normal')<span class="ob-badge {{ $st['class'] }}">{{ $st['label'] }}</span>@endif</span>
                            {{-- Calling donors sits on the row it is about, and only where the type is low, critical or out. --}}
                            <span class="bs-act">
                                @if (\App\Support\StockStatus::needsAttention($st['status']))
                                    @if ($call = $recentCalls[$type] ?? null)
                                        <span class="bs-called" title="{{ $call->recipients }} donor(s) told {{ $call->created_at->toDisplay()->format('M j, g:i A') }}">
                                            <i class="ph-fill ph-check-circle" aria-hidden="true"></i> Called {{ $call->created_at->diffForHumans(null, true, true) }} ago
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('organization.stock.call-donors') }}" data-confirm="Tell matching {{ $type }} donors in {{ $org->city ?: 'your city' }} that you need them?">
                                            @csrf
                                            <input type="hidden" name="blood_type" value="{{ $type }}">
                                            {{-- Solid crimson where the type is out or critical, so the most urgent calls stand out; low stays softer. --}}
                                            <button type="submit" class="ob-btn ob-btn-sm bs-call-btn {{ in_array($st['status'], ['out_of_stock', 'critical'], true) ? 'is-urgent' : '' }}" aria-label="Call {{ $type }} donors" title="Call {{ $type }} donors"><i class="ph ph-megaphone" aria-hidden="true"></i><span class="bs-call-word">Call donors</span></button>
                                        </form>
                                    @endif
                                @endif
                            </span>
                        </div>
                    @endforeach

                    @if ($stockStatus->contains(fn ($s) => \App\Support\StockStatus::needsAttention($s['status'])))
                        <p class="bs-call-note"><i class="ph ph-megaphone" aria-hidden="true"></i> <span><strong>Call donors</strong> tells donors in {{ $org->city ?: 'your city' }} who have that type and can give now. Once a day per type.</span></p>
                    @endif

                    {{-- Bags that would outlast their shelf life at the recent rate: some may expire unused. --}}
                    @php
                        $shelfLife = (int) config('blood.shelf_life_days');
                        $outlast = $stockStatus->filter(fn ($s) => $s['days'] !== null && $s['days'] > $shelfLife);
                    @endphp
                    @if ($outlast->isNotEmpty())
                        <div class="ob-alert ob-alert-warning mt-2 mb-0" role="note" id="outlastWarning"><i class="ph ph-hourglass-medium"></i>
                            <span>
                                @foreach ($outlast as $type => $st)
                                    <strong>{{ $type }}</strong> would last about {{ (int) round($st['days']) }} days at the recent rate,
                                @endforeach
                                longer than a bag keeps ({{ $shelfLife }} days). Some may expire unused; a facility that is short could take a transfer.
                            </span>
                        </div>
                    @endif

                    <details class="bs-how">
                        <summary>How the status is worked out</summary>
                        <p class="mb-1"><strong>Days of supply</strong> = bags on hand ÷ bags issued a day over the last {{ config('blood.stock.usage_window_days') }} days (the "d" column).</p>
                        <p class="mb-1">
                            Critical under {{ config('blood.stock.critical_days') }} days ·
                            Low up to {{ config('blood.stock.low_days') }} days ·
                            Normal up to {{ config('blood.stock.oversupply_days') }} days ·
                            Oversupply above that.
                            From Canadian Blood Services' shortage levels and Ontario's 6-9 day hospital optimum; not yet confirmed for the Philippines.
                        </p>
                        <p class="mb-0">A type with no bags issued in that time ("—") is judged by count: under {{ config('blood.stock.min_units') }} bags critical, under {{ config('blood.stock.low_units') }} low.</p>
                    </details>

                    {{-- Only for types already flagged low or critical, where the date helps decide when to restock. --}}
                    @php $runningOut = $stockStatus->filter(fn ($s) => $s['runs_out'] && \App\Support\StockStatus::needsAttention($s['status']))->sortBy('days'); @endphp
                    @if ($runningOut->isNotEmpty())
                        <div class="ob-hint mt-2 mb-0" id="runsOut">
                            <span class="ob-badge ob-badge-blue">Estimate</span>
                            @foreach ($runningOut as $type => $st)
                                <div><strong>{{ $type }}</strong> may run out around <strong>{{ $st['runs_out']->format('M j') }}</strong> if no new bags come in.</div>
                            @endforeach
                            <div>Based on how many bags went out over the last {{ config('blood.stock.usage_window_days') }} days. A busier week makes it sooner.</div>
                        </div>
                    @endif

                </div>
            </div>

            <!-- Latest movements -->
            <div class="col-lg-5">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="ph ph-arrows-left-right"></i> Latest movements</p>
                        <a href="{{ route('organization.stock.movements') }}" class="ob-link">View all {{ number_format($movementTotal) }}</a>
                    </div>
                    @forelse ($movements as $mv)
                        <div class="bs-mv">
                            <span class="ob-bt">{{ $mv->blood_type }}</span>
                            <div class="me-auto" style="min-width:0;">
                                <div style="font-size:.86rem; font-weight:600;">{{ $mv->label }}@if ($mv->run_count > 1) <span class="ob-muted fw-normal">&times; {{ $mv->run_count }}</span>@endif</div>
                                <div class="ob-muted text-truncate">{{ $mv->actor?->name ?? 'System' }} &middot; {{ $mv->created_at->diffForHumans() }}</div>
                            </div>
                            <span class="bs-mv-change">{{ $mv->change > 0 ? '+' : '' }}{{ $mv->change }}</span>
                        </div>
                    @empty
                        <p class="ob-muted mb-0">No units have moved in or out yet. Intake, dispatch and expiry appear here.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Next month's expected requests against bags on hand (App\Support\DemandForecast::outlook) -->
        <div class="ob-panel mt-3" id="outlookPanel">
            <div class="ob-panel-head">
                <p class="ob-panel-title"><i class="ph ph-binoculars"></i> Outlook{{ $outlook ? ' for ' . $outlook['label'] : '' }}</p>
                <span class="ob-badge ob-badge-blue">Advisory</span>
            </div>
            @if ($forecastDemo > 0)
                <div class="ob-alert ob-alert-warning" role="note"><i class="ph-fill ph-warning"></i>
                    <span>Based on request history that includes {{ $forecastDemo }} demo request{{ $forecastDemo === 1 ? '' : 's' }} made up for testing. Not real demand.</span></div>
            @endif
            @if ($outlook)
                @php $short = collect($outlook['types'])->filter(fn ($t) => $t['short'] > 0); @endphp
                <p class="ob-muted mb-2">
                    @if ($short->isEmpty())
                        Bags on hand cover the requests expected for every blood type.
                    @else
                        More bags may be asked for than you have of {{ $short->keys()->join(', ', ' and ') }}.
                    @endif
                </p>
                <div class="table-responsive">
                    <table class="table table-sm mb-0" style="font-size:.82rem;">
                        <thead><tr><th>Type</th><th class="text-end">Expected requests</th><th class="text-end">On hand</th><th class="text-end">Gap</th></tr></thead>
                        <tbody>
                            @foreach ($outlook['types'] as $type => $t)
                                <tr>
                                    <td><span class="ob-bt">{{ $type }}</span></td>
                                    <td class="text-end">{{ rtrim(rtrim(number_format($t['expected'], 1), '0'), '.') }}</td>
                                    <td class="text-end">{{ $t['onHand'] }}</td>
                                    <td class="text-end">@if ($t['short'] > 0)<span class="ob-badge ob-badge-amber">Short by {{ rtrim(rtrim(number_format($t['short'], 1), '0'), '.') }}</span>@else<span class="ob-muted">Covered</span>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="ob-hint mb-0">Expected requests are the average of the last three complete months for that exact type. Compatible types are not counted, and bags on hand may expire before they are needed. A prompt to plan intake or a drive, never a rule for which request is served.</p>
            @else
                <p class="ob-muted mb-0">Not enough request history yet: the outlook needs three complete months of requests.</p>
            @endif
        </div>

        <!-- ===== Record intake ===== -->
        <div class="modal fade bs-modal" id="intakeModal" tabindex="-1" aria-labelledby="intakeModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title" id="intakeModalTitle">Record stock intake</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form method="POST" action="{{ route('organization.stock.intake') }}">
                            @csrf
                            <x-submit-once />
                            <input type="hidden" name="_stock_tab" value="intake">
                            <div class="row g-3 mb-3">
                                <div class="col-7">
                                    <label class="ob-label">Blood type</label>
                                    <select name="blood_type" class="ob-input form-select" required>
                                        @foreach ($bloodTypes as $type)
                                            <option value="{{ $type }}" @selected(old('blood_type') === $type)>{{ $type }} ({{ $bloodTypeNames[$type] ?? $type }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-5">
                                    <label class="ob-label">Bags</label>
                                    <input type="number" name="units" min="1" value="{{ old('units', 1) }}" class="ob-input form-control" required>
                                    @error('units')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="ob-label">Source</label>
                                <select name="source" id="stockIntakeSource" class="ob-input form-select" required>
                                    <option value="walk_in" @selected(old('source', 'walk_in') === 'walk_in')>Walk-in donor (no BloodLink account)</option>
                                    <option value="drive" @selected(old('source') === 'drive')>Registered BloodLink member</option>
                                    <option value="transfer" @selected(old('source') === 'transfer')>Transfer from another blood bank or hospital</option>
                                </select>
                                <div class="ob-hint">Donated at one of your drives? Log it from that drive's page so it counts for the drive.</div>
                            </div>

                            <div class="mb-3" data-source-fields="walk_in">
                                <label class="ob-label">Walk-in donor name</label>
                                <input type="text" name="walk_in_name" value="{{ old('walk_in_name') }}" class="ob-input form-control" placeholder="e.g. Maria Santos">
                                <div class="ob-hint">Optional. Kept in your stock history so you know who gave the bag.</div>
                            </div>

                            <div class="mb-3 position-relative" data-source-fields="drive">
                                <label class="ob-label">Member who gave the blood</label>
                                <input type="text" id="intakeDonorSearchInput" class="ob-input form-control" placeholder="Search by name, or the exact email the donor gives you" autocomplete="off">
                                <input type="hidden" name="reference_id" id="intakeDonorIdField" value="{{ old('source') === 'drive' ? old('reference_id') : '' }}">
                                <div id="intakeDonorResults" class="list-group position-absolute w-100" style="z-index: 10; display:none;"></div>
                                <div id="intakeDonorSelected" class="small text-success mt-1" style="display:none;"></div>
                                @error('reference_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3 position-relative" data-source-fields="transfer">
                                <label class="ob-label" for="transferFromInput">Facility the bags came from</label>
                                <input type="text" name="transfer_from" id="transferFromInput" data-facility-picker="transferFromResults" value="{{ old('transfer_from') }}" maxlength="120" class="ob-input form-control" placeholder="Search BloodLink facilities, or type a name" autocomplete="off">
                                <div id="transferFromResults" class="list-group position-absolute w-100" style="z-index: 10; display:none;"></div>
                                <div class="ob-hint">Not on BloodLink? Type its name.</div>
                                @error('transfer_from')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            @php
                                $today = now()->localDate();
                                $shelfLife = (int) config('blood.shelf_life_days');
                                $collectedOn = old('collected_on', $today->toDateString());
                            @endphp
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="ob-label" for="intakeCollectedOn">Collected on</label>
                                    <input type="date" name="collected_on" id="intakeCollectedOn" value="{{ $collectedOn }}" max="{{ $today->toDateString() }}" class="ob-input form-control">
                                </div>
                                <div class="col-6">
                                    <label class="ob-label" for="intakeExpiresAt">Expires on</label>
                                    <input type="date" name="expires_at" id="intakeExpiresAt" data-shelf-life="{{ $shelfLife }}"
                                        value="{{ old('expires_at', \Illuminate\Support\Carbon::parse($collectedOn)->addDays($shelfLife)->toDateString()) }}"
                                        min="{{ $today->copy()->addDay()->toDateString() }}" class="ob-input form-control">
                                </div>
                                <div class="col-12">
                                    <div class="ob-hint">Filled in as {{ $shelfLife }} days after collection, BloodLink's shelf life for whole blood. Change it if the bag's label says otherwise.</div>
                                    @error('expires_at')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-5">
                                    <label class="ob-label">Volume per bag (mL)</label>
                                    <input type="number" name="volume_ml" value="{{ old('volume_ml', config('blood.bag_volume_ml')) }}" min="{{ config('blood.bag_volume_min_ml') }}" max="{{ config('blood.bag_volume_max_ml') }}" class="ob-input form-control">
                                </div>
                                <div class="col-12">
                                    <div class="ob-hint">One unit is one bag of whole blood. Each bag gets its own number when it is recorded.</div>
                                </div>
                            </div>
                            <button type="submit" class="ob-btn ob-btn-primary w-100"><i class="ph ph-plus"></i> Record intake</button>
                        </form>

                        <hr class="my-3">
                        <p class="ob-label mb-2">Quick add: one walk-in bag</p>
                        <div class="bs-quick">
                            @foreach ($bloodTypes as $type)
                                <form method="POST" action="{{ route('organization.stock.intake') }}">
                                    @csrf
                                    <x-submit-once />
                                    <input type="hidden" name="blood_type" value="{{ $type }}">
                                    <input type="hidden" name="units" value="1">
                                    <button type="submit">{{ $type }}</button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== Log dispatch ===== -->
        <div class="modal fade bs-modal" id="dispatchModal" tabindex="-1" aria-labelledby="dispatchModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title" id="dispatchModalTitle">Log dispatch or usage</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        {{-- Asked first: bags for a BloodLink request are issued from the request's page, so the
                             form below is only for everything else (visual hierarchy, error prevention). --}}
                        <div class="position-relative" id="requestPicker">
                            <label class="ob-label" for="requestSearchInput">Is this for a BloodLink request?</label>
                            <input type="text" id="requestSearchInput" class="ob-input form-control" placeholder="Request number, hospital or blood type" autocomplete="off" aria-describedby="requestPickerHint" aria-controls="requestResults">
                            <div id="requestResults" class="list-group position-absolute w-100" style="z-index: 10; display:none;" aria-label="Matching requests"></div>
                            <div class="ob-hint" id="requestPickerHint">Then its bags are issued from the request's page, so the priority is checked, the request closes and the requester is told.</div>
                            <div id="requestSelected" class="bs-expire mt-2 mb-0" style="display:none;"></div>
                        </div>

                        <hr class="my-3">
                        <p class="ob-label mb-1">Not a BloodLink request</p>
                        <p class="ob-muted">A hospital order, a discard or a transfer. Units are taken from the batch that expires soonest.</p>
                        <form method="POST" action="{{ route('organization.stock.dispatch') }}">
                            @csrf
                            <x-submit-once />
                            <input type="hidden" name="_stock_tab" value="dispatch">
                            <div class="row g-3 mb-3">
                                <div class="col-7">
                                    <label class="ob-label" for="dispatchBloodType">Blood type</label>
                                    <select name="blood_type" id="dispatchBloodType" class="ob-input form-select" required>
                                        @foreach ($bloodTypes as $type)
                                            <option value="{{ $type }}" @selected(old('blood_type') === $type)>{{ $type }} ({{ $units[$type] }} available)</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-5">
                                    <label class="ob-label" for="dispatchUnits">Units</label>
                                    <input type="number" name="units" id="dispatchUnits" min="1" value="{{ old('units', 1) }}" class="ob-input form-control" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="ob-label" for="dispatchReason">Reason</label>
                                <select name="reason" id="dispatchReason" class="ob-input form-select" required>
                                    <option value="hospital_order" @selected(old('reason') === 'hospital_order')>Hospital order (not a BloodLink request)</option>
                                    <option value="expired_discarded" @selected(old('reason') === 'expired_discarded')>Expired / discarded</option>
                                    <option value="transfer" @selected(old('reason') === 'transfer')>Transfer</option>
                                </select>
                            </div>
                            <div class="mb-3 position-relative" id="transferToField">
                                <label class="ob-label" for="transferToInput">Facility the bags are going to</label>
                                <input type="text" name="transfer_to" id="transferToInput" data-facility-picker="transferToResults" value="{{ old('transfer_to') }}" maxlength="120" class="ob-input form-control" placeholder="Search BloodLink facilities, or type a name" autocomplete="off">
                                <div id="transferToResults" class="list-group position-absolute w-100" style="z-index: 10; display:none;"></div>
                                <div class="ob-hint">Not on BloodLink? Type its name.</div>
                                @error('transfer_to')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="ob-btn ob-btn-primary w-100"><i class="ph ph-paper-plane-right"></i> Log dispatch</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== Expiring soon slide-over ===== -->
        <div class="bs-drawer-backdrop" id="expiringBackdrop" hidden></div>
        <aside class="bs-drawer" id="expiringDrawer" aria-hidden="true" aria-labelledby="expiringDrawerTitle" role="dialog">
            <div class="bs-drawer-head">
                <div>
                    <h2 id="expiringDrawerTitle">Expiring within 7 days</h2>
                    <p class="ob-muted mb-0">{{ $expiringUnits->count() }} unit{{ $expiringUnits->count() === 1 ? '' : 's' }}, nearest expiry first</p>
                </div>
                <button type="button" class="btn-close" id="closeExpiringPanel" aria-label="Close"></button>
            </div>
            <div class="bs-drawer-body">
                @forelse ($expiringUnits as $unit)
                    @php
                        $daysLeft = (int) floor(now()->localDate()->diffInDays($unit->expires_at->copy()->startOfDay(), false));
                        $daysLabel = $daysLeft < 0
                            ? 'Expired ' . abs($daysLeft) . (abs($daysLeft) === 1 ? ' day ago' : ' days ago')
                            : ($daysLeft === 0 ? 'Expires today' : ($daysLeft === 1 ? '1 day left' : "{$daysLeft} days left"));
                    @endphp
                    <div class="bs-expire">
                        <div class="bs-expire-meta">
                            <span class="ob-bt">{{ $unit->blood_type }}</span>
                            <div class="me-auto" style="min-width:0;">
                                <div style="font-weight:700; font-size:.88rem;">{{ $unit->unit_number }} &middot; {{ $unit->expires_at->format('M j, Y') }}</div>
                                <div class="ob-muted">
                                    {{ $unit->volume_ml }} mL &middot; {{ ucfirst(str_replace('_', ' ', $unit->source)) }}@if ($unit->donor) &middot; {{ $unit->donor->name }}@endif
                                </div>
                            </div>
                            <span class="ob-badge {{ $daysLeft < 0 ? 'ob-badge-red' : 'ob-badge-amber' }}">{{ $daysLabel }}</span>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <form method="POST" action="{{ route('organization.stock.unit-action', $unit) }}" data-confirm="Discard bag {{ $unit->unit_number }} ({{ $unit->blood_type }})?">
                                @csrf
                                <input type="hidden" name="action" value="discard">
                                <button type="submit" class="ob-btn ob-btn-sm"><i class="ph ph-trash"></i> Discard</button>
                            </form>
                            <form method="POST" action="{{ route('organization.stock.unit-action', $unit) }}" data-confirm="Priority dispatch bag {{ $unit->unit_number }} ({{ $unit->blood_type }})?">
                                @csrf
                                <input type="hidden" name="action" value="priority_dispatch">
                                <button type="submit" class="ob-btn ob-btn-sm"><i class="ph ph-lightning"></i> Priority dispatch</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="ob-muted text-center py-5 mb-0">No units expire in the next 7 days.</p>
                @endforelse
            </div>
        </aside>

    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            // Intake: show only the fields for the chosen source.
            const sourceSelect = document.getElementById('stockIntakeSource');
            const sourceGroups = document.querySelectorAll('[data-source-fields]');
            const donorSearchInput = document.getElementById('intakeDonorSearchInput');
            const donorIdField = document.getElementById('intakeDonorIdField');
            const donorResults = document.getElementById('intakeDonorResults');
            const donorSelected = document.getElementById('intakeDonorSelected');
            let donorSearchDebounce;

            // Expiry follows the collection date until staff type their own expiry date.
            const collectedOn = document.getElementById('intakeCollectedOn');
            const expiresAt = document.getElementById('intakeExpiresAt');
            let expiryEdited = false;
            if (collectedOn && expiresAt) {
                expiresAt.addEventListener('input', () => { expiryEdited = true; });
                collectedOn.addEventListener('change', () => {
                    if (expiryEdited || !collectedOn.value) return;
                    const d = new Date(collectedOn.value + 'T00:00:00');
                    d.setDate(d.getDate() + Number(expiresAt.dataset.shelfLife));
                    expiresAt.value = [d.getFullYear(), String(d.getMonth() + 1).padStart(2, '0'), String(d.getDate()).padStart(2, '0')].join('-');
                });
            }

            function syncSourceFields() {
                sourceGroups.forEach((group) => {
                    const enabled = group.getAttribute('data-source-fields') === sourceSelect.value;
                    group.classList.toggle('d-none', !enabled);
                    group.querySelectorAll('input, select, textarea').forEach((field) => { field.disabled = !enabled; });
                });

                if (sourceSelect.value !== 'drive') {
                    donorResults.style.display = 'none';
                    donorSelected.style.display = 'none';
                    donorSearchInput.value = '';
                    donorIdField.value = '';
                }
            }

            sourceSelect.addEventListener('change', syncSourceFields);
            syncSourceFields();

            donorSearchInput.addEventListener('input', function () {
                donorIdField.value = '';
                donorSelected.style.display = 'none';
                clearTimeout(donorSearchDebounce);

                const q = donorSearchInput.value.trim();
                if (q.length < 2) {
                    donorResults.style.display = 'none';
                    return;
                }
                window.blSearchNote(donorResults, 'Searching…');

                donorSearchDebounce = setTimeout(() => {
                    fetch(`{{ route('organization.donors.search') }}?q=${encodeURIComponent(q)}`)
                        .then((res) => { if (!res.ok) throw new Error(res.status); return res.json(); })
                        .then((records) => {
                            // A late answer for older text is dropped.
                            if (donorSearchInput.value.trim() !== q) return;
                            if (records.length === 0) {
                                window.blSearchNote(donorResults, 'No member matches.');
                                return;
                            }
                            donorResults.replaceChildren();

                            records.forEach((record) => {
                                const item = document.createElement('button');
                                item.type = 'button';
                                item.className = 'list-group-item list-group-item-action';
                                item.textContent = `${record.display} · ${record.city || 'City not set'}`;
                                item.addEventListener('click', () => {
                                    donorIdField.value = record.id;
                                    donorSearchInput.value = record.name;
                                    donorSelected.textContent = `Selected: ${record.name}`;
                                    donorSelected.style.display = 'block';
                                    donorResults.style.display = 'none';
                                });
                                donorResults.appendChild(item);
                            });

                            donorResults.style.display = 'block';
                        })
                        .catch(() => {
                            if (donorSearchInput.value.trim() === q) window.blSearchNote(donorResults, 'Couldn\'t search right now. Try again.', true);
                        });
                }, 300);
            });

            document.addEventListener('click', (e) => {
                if (!donorResults.contains(e.target) && e.target !== donorSearchInput) {
                    donorResults.style.display = 'none';
                }
            });

            // Transfers: suggest verified BloodLink facilities; any typed name is kept as it is.
            document.querySelectorAll('[data-facility-picker]').forEach((input) => {
                const list = document.getElementById(input.dataset.facilityPicker);
                let debounce;
                input.addEventListener('input', () => {
                    clearTimeout(debounce);
                    const q = input.value.trim();
                    if (q.length < 2) {
                        list.style.display = 'none';
                        return;
                    }
                    window.blSearchNote(list, 'Searching…');
                    debounce = setTimeout(() => {
                        fetch(`{{ route('organization.facilities.search') }}?q=${encodeURIComponent(q)}`, { headers: { 'Accept': 'application/json' } })
                            .then((res) => { if (!res.ok) throw new Error(res.status); return res.json(); })
                            .then((records) => {
                                // A late answer for older text is dropped.
                                if (input.value.trim() !== q) return;
                                list.replaceChildren();
                                records.forEach((f) => {
                                    const item = document.createElement('button');
                                    item.type = 'button';
                                    item.className = 'list-group-item list-group-item-action';
                                    item.textContent = f.label;
                                    item.addEventListener('click', () => {
                                        input.value = f.label;
                                        list.style.display = 'none';
                                    });
                                    list.append(item);
                                });
                                list.style.display = records.length ? 'block' : 'none';
                            })
                            // No suggestions is fine here: the typed name is saved as it is.
                            .catch(() => { list.style.display = 'none'; });
                    }, 300);
                });
                document.addEventListener('click', (e) => {
                    if (!list.contains(e.target) && e.target !== input) list.style.display = 'none';
                });
            });

            // Log dispatch: the destination is asked for only when the reason is a transfer.
            const dispatchReason = document.getElementById('dispatchReason');
            const transferToField = document.getElementById('transferToField');
            function syncTransferTo() {
                const show = dispatchReason.value === 'transfer';
                transferToField.classList.toggle('d-none', !show);
                document.getElementById('transferToInput').disabled = !show;
            }
            dispatchReason.addEventListener('change', syncTransferTo);
            syncTransferTo();

            // Log dispatch: find a BloodLink request and open its page, where its bags are issued.
            const requestInput = document.getElementById('requestSearchInput');
            const requestResults = document.getElementById('requestResults');
            const requestSelected = document.getElementById('requestSelected');
            let requestDebounce;

            function el(tag, className, text) {
                const node = document.createElement(tag);
                if (className) node.className = className;
                if (text !== undefined) node.textContent = text;
                return node;
            }

            function bags(n) { return n + (n === 1 ? ' bag' : ' bags'); }

            function showRequest(r) {
                requestSelected.replaceChildren();
                const head = el('div', 'bs-expire-meta');
                head.append(el('span', 'ob-bt', r.blood_type));
                const text = el('div', 'me-auto');
                text.append(el('div', 'fw-bold', `#${r.id} · ${bags(r.units)} · ${r.hospital}`));
                text.append(el('div', 'ob-muted', r.status_label + (r.need_by ? ` · needed by ${r.need_by}` : '')));
                head.append(text);
                requestSelected.append(head);

                if (r.closed) {
                    requestSelected.append(el('div', 'ob-muted', `This request is ${r.status_label.toLowerCase()}; no more bags go to it.`));
                } else if (!r.priority_confirmed) {
                    requestSelected.append(el('div', 'ob-muted mb-2', 'Confirm its priority on the request page first, then dispatch.'));
                }
                const link = el('a', 'ob-btn ob-btn-sm' + (r.closed ? '' : ' ob-btn-primary'), r.closed ? `View request #${r.id}` : `Open request #${r.id} to dispatch`);
                link.href = r.url;
                requestSelected.append(link);
                requestSelected.style.display = 'block';
            }

            // An empty box lists the open requests, so staff can pick one without knowing its number.
            function searchRequests(q, delay) {
                clearTimeout(requestDebounce);
                window.blSearchNote(requestResults, 'Searching…');
                requestDebounce = setTimeout(() => {
                    fetch(`{{ route('organization.requests.search') }}?q=${encodeURIComponent(q)}`, { headers: { 'Accept': 'application/json' } })
                        .then((res) => { if (!res.ok) throw new Error(res.status); return res.json(); })
                        .then((records) => {
                            // A late answer for older text is dropped.
                            if (requestInput.value.trim() !== q) return;
                            requestResults.replaceChildren();
                            if (records.length === 0) {
                                requestResults.append(el('div', 'list-group-item ob-muted', q === '' ? 'No open requests right now.' : 'No request matches.'));
                            }
                            records.forEach((r) => {
                                const item = el('button', 'list-group-item list-group-item-action', `#${r.id} · ${r.blood_type} · ${bags(r.units)} · ${r.hospital} · ${r.status_label}`);
                                item.type = 'button';
                                item.addEventListener('click', () => {
                                    requestInput.value = `#${r.id}`;
                                    requestResults.style.display = 'none';
                                    showRequest(r);
                                });
                                requestResults.append(item);
                            });
                            requestResults.style.display = 'block';
                        })
                        .catch(() => {
                            if (requestInput.value.trim() === q) window.blSearchNote(requestResults, 'Couldn\'t search right now. Try again.', true);
                        });
                }, delay);
            }

            requestInput.addEventListener('focus', () => {
                if (requestInput.value.trim() === '') searchRequests('', 0);
            });
            requestInput.addEventListener('input', () => {
                requestSelected.style.display = 'none';
                searchRequests(requestInput.value.trim(), 300);
            });

            document.addEventListener('click', (e) => {
                if (!requestResults.contains(e.target) && e.target !== requestInput) {
                    requestResults.style.display = 'none';
                }
            });

            // Expiring units slide-over.
            const expiringDrawer = document.getElementById('expiringDrawer');
            const expiringBackdrop = document.getElementById('expiringBackdrop');

            function openExpiringPanel() {
                expiringBackdrop.hidden = false;
                requestAnimationFrame(() => {
                    expiringDrawer.classList.add('open');
                    expiringBackdrop.classList.add('open');
                    expiringDrawer.setAttribute('aria-hidden', 'false');
                });
                document.body.style.overflow = 'hidden';
            }

            function closeExpiringPanel() {
                expiringDrawer.classList.remove('open');
                expiringBackdrop.classList.remove('open');
                expiringDrawer.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
                setTimeout(() => { expiringBackdrop.hidden = true; }, 220);
            }

            document.getElementById('openExpiringPanel').addEventListener('click', openExpiringPanel);
            document.getElementById('closeExpiringPanel').addEventListener('click', closeExpiringPanel);
            expiringBackdrop.addEventListener('click', closeExpiringPanel);
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && expiringDrawer.classList.contains('open')) closeExpiringPanel();
            });

            @if (session('open_expiring_panel') || request('panel') === 'expiring')
                openExpiringPanel();
            @endif

            // A form that came back with errors reopens in its pop-up.
            @if ($reopen)
                window.addEventListener('load', () => {
                    document.getElementById(@json($reopen === 'dispatch' ? 'openDispatchModal' : 'openIntakeModal')).click();
                });
            @endif
        })();
    </script>
    @endpush

</x-layouts.organization>

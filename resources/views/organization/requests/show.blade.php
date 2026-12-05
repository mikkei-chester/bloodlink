<x-layouts.organization heading="Blood Request Details" subheading="View complete information about this blood request">

    @php
        // Same labels and colours as the request list, so a request reads the same on both pages.
        $statusMeta = [
            'open'           => ['Pending', 'ob-badge-amber'],
            'awaiting_stock' => ['Awaiting stock', 'ob-badge-blue'],
            'fulfilled'      => ['Fulfilled', 'ob-badge-green'],
            'expired'        => ['Expired', 'ob-badge-grey'],
            'cancelled'      => ['Cancelled', 'ob-badge-grey'],
        ];
        $priorityMeta = [
            'low'      => ['Low', 'ob-badge-green'],
            'medium'   => ['Medium', 'ob-badge-amber'],
            'critical' => ['Critical', 'ob-badge-red'],
        ];

        $status = $bloodRequest->status;
        [$statusLabel, $statusClass] = $statusMeta[$status] ?? [ucfirst($status), 'ob-badge-grey'];
        $isActive = in_array($status, ['open', 'awaiting_stock'], true);

        $type = $bloodRequest->blood_type_needed;
        $needed = (int) $bloodRequest->units_needed;
        $onHand = (int) ($currentStock->units_available ?? 0);
        $short = max(0, $needed - $onHand);
        $fillPct = $needed > 0 ? min(100, (int) round($onHand / $needed * 100)) : 0;
        $bags = fn (int $n) => $n.' '.Str::plural('bag', $n);

        $effectiveUrgency = $bloodRequest->effective_urgency;
        $suggestedPriority = $bloodRequest->suggestedPriority();

        $daysLeft = $bloodRequest->expires_at
            ? (int) floor(now()->localDate()->diffInDays($bloodRequest->expires_at->copy()->startOfDay(), false))
            : null;
        $deadlineText = match (true) {
            $daysLeft === null => null,
            $daysLeft < 0 => abs($daysLeft).' '.Str::plural('day', abs($daysLeft)).' overdue',
            $daysLeft === 0 => 'due today',
            default => $daysLeft.' '.Str::plural('day', $daysLeft).' left',
        };
        $deadlineClass = $daysLeft === null ? '' : ($daysLeft < 0 ? 'ob-badge-red' : ($daysLeft <= 2 ? 'ob-badge-amber' : 'ob-badge-grey'));

        $dispatchConfirm = $receivedElsewhereAt
            ? 'This requester has received '.$type.' blood on another request. Release only if they confirmed they still need these bags. Continue?'
            : null;

        $donorsWhoDonated = $bloodRequest->donations->pluck('donor_id')->all();
        $responseMeta = [
            'interested' => ['Offered to help', 'ob-badge-amber'],
            'confirmed'  => ['Confirmed', 'ob-badge-blue'],
            'declined'   => ['Declined', 'ob-badge-grey'],
        ];
    @endphp

    <style>
        .rq-hero { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.25rem; }
        .rq-type { width: 64px; height: 64px; border-radius: 16px; flex-shrink: 0; background: var(--bl-crimson); color: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1; }
        .rq-type b { font-size: 1.45rem; font-weight: 800; letter-spacing: -.02em; }
        .rq-type small { font-size: .6rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; opacity: .8; margin-top: .2rem; }
        .rq-title { font-weight: 800; font-size: 1.45rem; margin: .1rem 0 .2rem; letter-spacing: -.01em; display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; }
        .rq-meta { display: flex; flex-wrap: wrap; gap: .2rem 1.1rem; color: var(--bl-muted); font-size: .84rem; }
        .rq-meta i { margin-right: .2rem; }

        /* The one thing to do next leads, in the tinted band (same idea as the dashboards' attention band). */
        .rq-next { background: var(--bl-crimson-tint); border-radius: 14px; padding: 1.1rem 1.25rem; margin-bottom: 1.25rem; }
        .rq-next-head { display: flex; align-items: center; gap: .5rem; font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--bl-crimson); margin-bottom: .6rem; }
        .rq-next-card { background: #fff; border-radius: 12px; padding: 1rem 1.1rem; display: flex; gap: 1.25rem; align-items: center; flex-wrap: wrap; }
        .rq-next-card + .rq-next-card { margin-top: .6rem; }
        .rq-next-body { flex: 1 1 260px; min-width: 0; }
        .rq-next-title { font-weight: 700; font-size: 1rem; margin: 0 0 .2rem; }
        .rq-next-text { color: var(--bl-text-2); font-size: .86rem; margin: 0; }
        .rq-next-form { display: flex; gap: .5rem; align-items: center; flex-wrap: wrap; }
        .rq-next-form .form-select { width: auto; }

        .rq-steps { display: flex; gap: .4rem; flex-wrap: wrap; margin-left: auto; }
        .rq-step { font-size: .72rem; font-weight: 700; color: var(--bl-muted); display: inline-flex; align-items: center; gap: .3rem; text-transform: none; letter-spacing: 0; }
        .rq-step .n { width: 18px; height: 18px; border-radius: 50%; background: #fff; border: 1px solid var(--bl-border-strong); display: inline-flex; align-items: center; justify-content: center; font-size: .66rem; }
        .rq-step.is-now { color: var(--bl-crimson); }
        .rq-step.is-now .n { background: var(--bl-crimson); border-color: var(--bl-crimson); color: #fff; }
        .rq-step.is-done { color: var(--bl-text-2); }
        .rq-step.is-done .n { background: var(--bl-text-2); border-color: var(--bl-text-2); color: #fff; }

        /* Stock on hand against the request */
        .rq-stock { margin-top: .75rem; max-width: 420px; }
        .rq-stock-row { display: flex; justify-content: space-between; align-items: baseline; font-size: .82rem; margin-bottom: .3rem; }
        .rq-stock-row b { font-size: 1rem; font-variant-numeric: tabular-nums; }
        .rq-stock .ob-bar-track { height: 8px; }
        .rq-stock .ob-bar-fill.is-ok { background: #2F7B4C; }

        .rq-layout { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 1.25rem; align-items: start; }
        .rq-layout > div { display: flex; flex-direction: column; gap: 1.25rem; min-width: 0; }
        @media (max-width: 991.98px) { .rq-layout { grid-template-columns: minmax(0, 1fr); } .rq-side { order: -1; } }

        .rq-dl { margin: 0; }
        .rq-dl > div { display: flex; justify-content: space-between; gap: 1rem; padding: .55rem 0; border-bottom: 1px solid var(--bl-divider); font-size: .86rem; }
        .rq-dl > div:last-child { border-bottom: 0; padding-bottom: 0; }
        .rq-dl > div:first-child { padding-top: 0; }
        .rq-dl dt { color: var(--bl-muted); font-weight: 600; }
        .rq-dl dd { margin: 0; font-weight: 700; text-align: right; min-width: 0; }

        .rq-person { display: flex; align-items: center; gap: .75rem; }
        .rq-person-icon { width: 40px; height: 40px; border-radius: 50%; background: var(--bl-track); color: var(--bl-text-2); display: flex; align-items: center; justify-content: center; font-size: 1.05rem; flex-shrink: 0; }
        .rq-email { color: var(--bl-crimson); font-size: .84rem; font-weight: 600; text-decoration: none; overflow-wrap: anywhere; }
        .rq-email:hover { text-decoration: underline; color: var(--bl-crimson-hover); }

        .rq-note { font-size: .92rem; color: var(--bl-text); line-height: 1.6; margin: 0; white-space: pre-line; }

        .rq-bag { display: inline-block; background: var(--bl-neutral); color: var(--bl-text-2); font-size: .78rem; font-weight: 600; padding: .25rem .6rem; border-radius: 999px; font-variant-numeric: tabular-nums; text-decoration: none; }
        a.rq-bag:hover { background: var(--bl-hover); color: var(--bl-text); text-decoration: underline; }

        .rq-response { flex-wrap: wrap; }
        .rq-response-who { flex: 1 1 200px; min-width: 0; }
        .rq-response-actions { display: flex; gap: .4rem; align-items: center; flex-wrap: wrap; }
        .rq-response-actions .form-select { width: auto; }
        .rq-plain-btn { border: 0; background: none; padding: 0; color: var(--bl-muted); font-size: .8rem; font-weight: 600; }
        .rq-plain-btn:hover { color: var(--bl-crimson); text-decoration: underline; }
    </style>

    <div class="ob">
        <a href="{{ route('organization.requests.index') }}" class="ob-back"><i class="ph ph-caret-left"></i> Back to blood requests</a>

        @include('organization.partials.ui')

        @if ($receivedElsewhereAt)
            <div class="ob-alert ob-alert-warning" role="note">
                <i class="ph-fill ph-warning"></i>
                <span>This requester has received {{ $type }} blood on another request since sending this one ({{ $receivedElsewhereAt->toDisplay()->format('M j, Y') }}). Confirm they still need it before releasing.</span>
            </div>
        @endif

        {{-- What is being asked for, in one line --}}
        <div class="rq-hero">
            <div class="rq-type" aria-hidden="true"><b>{{ $type }}</b><small>Type</small></div>
            <div style="min-width:0;">
                <div class="ob-eyebrow">{{ $org->org_name }} &middot; Request #{{ $bloodRequest->id }}</div>
                <h1 class="rq-title">
                    {{ $bags($needed) }} of {{ $type }}
                    <span class="ob-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                </h1>
                <div class="rq-meta">
                    @if ($bloodRequest->expires_at)
                        <span><i class="ph ph-calendar-blank"></i>Needed by {{ $bloodRequest->expires_at->format('M j, Y') }}
                            @if ($isActive && $deadlineText)
                                <span class="ob-badge {{ $deadlineClass }} ms-1">{{ $deadlineText }}</span>
                            @endif
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Next step: only while the request still needs something from staff --}}
        @if ($isActive)
            @php
                $step = $status === 'awaiting_stock' ? 2 : ($bloodRequest->priority_confirmed ? 2 : 1);
            @endphp
            <section class="rq-next" aria-labelledby="rq-next-title">
                <div class="rq-next-head">
                    <i class="ph-fill ph-arrow-circle-right"></i> <span id="rq-next-title">Next step</span>
                    <div class="rq-steps" aria-hidden="true">
                        <span class="rq-step {{ $step === 1 ? 'is-now' : 'is-done' }}"><span class="n">{!! $step > 1 ? '<i class="ph ph-check"></i>' : '1' !!}</span> Set priority</span>
                        <span class="rq-step {{ $step === 2 ? 'is-now' : '' }}"><span class="n">2</span> Release bags</span>
                    </div>
                </div>

                <div class="rq-next-card">
                    <div class="rq-next-body">
                        @if ($status === 'open' && ! $bloodRequest->priority_confirmed)
                            <p class="rq-next-title">Set this request's priority</p>
                            <p class="rq-next-text">Bags can be released once a priority is set. Suggested: <strong>{{ ucfirst($suggestedPriority) }}</strong>, from how soon it is needed and how many bags.</p>
                        @elseif ($status === 'open')
                            <p class="rq-next-title">{{ $short === 0 ? 'Release '.$bags($needed).' of '.$type : 'Not enough '.$type.' to release yet' }}</p>
                            <p class="rq-next-text">
                                @if ($short === 0)
                                    Oldest-expiring bags go first. The requester is told as soon as they are released.
                                @else
                                    Dispatching now holds the request as awaiting stock and alerts matching donors nearby.
                                @endif
                            </p>
                        @else
                            <p class="rq-next-title">{{ $short === 0 ? 'Enough '.$type.' has come in' : 'Waiting for '.$bags($short).' of '.$type }}</p>
                            <p class="rq-next-text">
                                {{ $short === 0 ? 'Retry the dispatch to release the bags now.' : 'Retry the dispatch once intake brings stock up.' }}
                                @if (! empty($nearby)) The facilities below have {{ $type }} now. @endif
                            </p>
                        @endif

                        <div class="rq-stock">
                            <div class="rq-stock-row">
                                <span class="ob-muted">{{ $type }} on hand</span>
                                <span><b>{{ $onHand }}</b> <span class="ob-muted">of {{ $needed }} needed</span></span>
                            </div>
                            <div class="ob-bar-track" role="img" aria-label="{{ $onHand }} of {{ $bags($needed) }} on hand">
                                <div class="ob-bar-fill {{ $short === 0 ? 'is-ok' : '' }}" style="width: {{ $fillPct }}%;"></div>
                            </div>
                            @if ($short > 0)
                                <div class="ob-hint" style="color: var(--bl-crimson); font-weight: 600;">Insufficient stock: short by {{ $bags($short) }}.</div>
                            @endif
                        </div>
                    </div>

                    <div>
                        @if ($status === 'open' && ! $bloodRequest->priority_confirmed)
                            <form method="POST" action="{{ route('organization.requests.priority', $bloodRequest) }}" class="rq-next-form">
                                @csrf
                                <select name="confirmed_urgency" class="form-select ob-input" aria-label="Priority to set">
                                    @foreach (['low', 'medium', 'critical'] as $level)
                                        <option value="{{ $level }}" @selected($suggestedPriority === $level)>{{ ucfirst($level) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="ob-btn ob-btn-primary"><i class="ph ph-check-circle"></i> Set Priority</button>
                            </form>
                        @elseif ($status === 'open')
                            <form method="POST" action="{{ route('organization.requests.dispatch', $bloodRequest) }}" @if ($dispatchConfirm) data-confirm="{{ $dispatchConfirm }}" @endif>
                                @csrf
                                <button type="submit" class="ob-btn {{ $short === 0 ? 'ob-btn-primary' : '' }}">
                                    <i class="ph ph-tray-arrow-up"></i> {{ $short === 0 ? 'Dispatch Units' : 'Dispatch and wait for stock' }}
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('organization.requests.dispatch', $bloodRequest) }}" @if ($dispatchConfirm) data-confirm="{{ $dispatchConfirm }}" @endif>
                                @csrf
                                <button type="submit" class="ob-btn ob-btn-primary" @disabled($short > 0)>
                                    <i class="ph ph-arrow-clockwise"></i> Retry Dispatch
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                @if ($daysLeft !== null && $daysLeft < 0)
                    <div class="rq-next-card">
                        <div class="rq-next-body">
                            <p class="rq-next-title">The need-by date has passed</p>
                            <p class="rq-next-text">It closes by itself, or close it now. The requester is told either way.</p>
                        </div>
                        <form method="POST" action="{{ route('organization.requests.expire', $bloodRequest) }}">
                            @csrf
                            <button type="submit" class="ob-btn"><i class="ph ph-x-circle"></i> Mark as Expired</button>
                        </form>
                    </div>
                @endif
            </section>
        @endif

        <div class="rq-layout">
            <div>
                @if ($bloodRequest->notes)
                    <section class="ob-panel">
                        <div class="ob-panel-head"><h2 class="ob-panel-title"><i class="ph ph-note"></i> Reason for request</h2></div>
                        <p class="rq-note">{{ $bloodRequest->notes }}</p>
                    </section>
                @endif

                @if (! empty($nearby))
                    <section class="ob-panel">
                        <div class="ob-panel-head"><h2 class="ob-panel-title"><i class="ph ph-buildings"></i> Nearby Facilities With {{ $type }} In Stock</h2></div>
                        <p class="ob-muted" style="margin-top:-.3rem;">Verified facilities that have the type now, so you can refer the requester or arrange a transfer. Drive times are estimates.</p>
                        @foreach ($nearby as $f)
                            <div class="ob-item">
                                <div class="me-auto" style="min-width:0;">
                                    <div style="font-weight:700;">{{ $f['name'] }}</div>
                                    <div class="ob-muted">
                                        {{ collect([$f['city'], $bags($f['bags']).' in stock', $f['distance'] ? $f['distance'].($f['drive'] ? ' · about '.$f['drive'].' by car' : '') : null])->filter()->join(' · ') }}
                                    </div>
                                </div>
                                @if ($f['directions'])
                                    <a href="{{ $f['directions'] }}" class="ob-btn ob-btn-sm" target="_blank" rel="noopener" aria-label="Directions to {{ $f['name'] }} in Google Maps (opens in a new tab)"><i class="ph ph-navigation-arrow"></i> Directions</a>
                                @endif
                                @if ($f['phone'])
                                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $f['phone']) }}" class="ob-btn ob-btn-sm"><i class="ph ph-phone"></i> {{ $f['phone'] }}</a>
                                @endif
                            </div>
                        @endforeach
                    </section>
                @endif

                @if ($issuedBags->isNotEmpty())
                    <section class="ob-panel">
                        <div class="ob-panel-head">
                            <h2 class="ob-panel-title"><i class="ph ph-drop"></i> Bags Issued ({{ $issuedBags->count() }})</h2>
                            <span class="ob-muted">Select a bag to trace it</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($issuedBags as $bag)
                                <a href="{{ route('organization.stock.trace', ['unit' => $bag->id]) }}" class="rq-bag" title="Trace this bag: {{ $bag->volume_ml }} mL, {{ str_replace('_', ' ', $bag->source) }}">{{ $bag->unit_number }} &middot; {{ $bag->blood_type }}</a>
                            @endforeach
                        </div>
                    </section>
                @endif

                <section class="ob-panel">
                    <div class="ob-panel-head">
                        <h2 class="ob-panel-title"><i class="ph ph-hand-heart"></i> Donors who offered to help</h2>
                        <span class="ob-muted">{{ $bloodRequest->responses->count() }}</span>
                    </div>

                    @if ($bloodRequest->responses->isEmpty())
                        @include('partials.empty-state', ['icon' => 'heart', 'title' => 'No offers yet', 'text' => 'Donors who offer to help with this request will appear here.'])
                    @else
                        @foreach ($bloodRequest->responses as $response)
                            @php
                                $profile = $response->donor?->donorProfile;
                                $hasDonated = $response->donor_id !== null && in_array($response->donor_id, $donorsWhoDonated);
                                [$respLabel, $respClass] = $responseMeta[$response->status] ?? [ucfirst($response->status), 'ob-badge-grey'];
                            @endphp
                            <div class="ob-item rq-response">
                                <span class="ob-bt">{{ $profile->blood_type ?? '?' }}</span>
                                <div class="rq-response-who">
                                    <div style="font-weight:700;">
                                        {{ $response->donor->name ?? 'Deleted account' }}
                                        @if ($profile?->verification_status === 'approved')
                                            <i class="ph-fill ph-seal-check" style="color:#2F7B4C;" title="Verified donor"></i>
                                        @endif
                                    </div>
                                    <div class="ob-muted">
                                        {{ $response->donor->city ?? '' }}
                                        @if ($hasDonated)
                                            <span class="ob-badge ob-badge-green ms-1"><i class="ph ph-drop"></i> Donated</span>
                                        @else
                                            <span class="ob-badge {{ $respClass }} ms-1">{{ $respLabel }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="rq-response-actions">
                                    @if ($hasDonated)
                                        <span class="ob-muted">Donation recorded</span>
                                    @elseif ($response->donor_id === null)
                                        <span class="ob-muted">Account deleted</span>
                                    @elseif ($response->status === 'confirmed')
                                        <form method="POST" action="{{ route('organization.requests.responses.donation', [$bloodRequest, $response]) }}" class="rq-response-actions">
                                            @csrf
                                            <select name="blood_type" class="form-select form-select-sm ob-input" aria-label="Blood type donated">
                                                @foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bt)
                                                    <option value="{{ $bt }}" @selected($bt === ($profile->blood_type ?? $type))>{{ $bt }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="ob-btn ob-btn-primary ob-btn-sm"><i class="ph ph-drop-half"></i> Record 1 bag</button>
                                        </form>
                                        <form method="POST" action="{{ route('organization.requests.responses.update', [$bloodRequest, $response]) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="declined">
                                            <button type="submit" class="rq-plain-btn">Decline instead</button>
                                        </form>
                                    @else
                                        @if ($response->status !== 'confirmed')
                                            <form method="POST" action="{{ route('organization.requests.responses.update', [$bloodRequest, $response]) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="confirmed">
                                                <button type="submit" class="ob-btn ob-btn-primary ob-btn-sm"><i class="ph ph-check"></i> Confirm</button>
                                            </form>
                                        @endif
                                        @if ($response->status !== 'declined')
                                            <form method="POST" action="{{ route('organization.requests.responses.update', [$bloodRequest, $response]) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="declined">
                                                <button type="submit" class="ob-btn ob-btn-sm"><i class="ph ph-x"></i> Decline</button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    @endif
                </section>

                @if ($bloodRequest->donations->isNotEmpty())
                    <section class="ob-panel">
                        <div class="ob-panel-head">
                            <h2 class="ob-panel-title"><i class="ph ph-heartbeat"></i> Donations made for this request</h2>
                            <span class="ob-muted">{{ $bloodRequest->donations->count() }}</span>
                        </div>
                        <div class="table-responsive">
                            <table class="ob-table">
                                <thead>
                                    <tr><th>Donor</th><th>Blood type</th><th>Bags</th><th>Date</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($bloodRequest->donations as $donation)
                                        <tr>
                                            <td>{{ $donation->donor->name ?? 'Deleted account' }}</td>
                                            <td><span class="ob-bt">{{ $donation->blood_type ?? '?' }}</span></td>
                                            <td>{{ $bags((int) $donation->units) }}</td>
                                            <td>{{ $donation->donation_date->format('M j, Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            </div>

            {{-- Who asked, and the facts staff look up --}}
            <aside class="rq-side">
                <section class="ob-panel">
                    <div class="ob-panel-head"><h2 class="ob-panel-title"><i class="ph ph-user"></i> Requester</h2></div>
                    <div class="rq-person">
                        <span class="rq-person-icon"><i class="ph ph-user"></i></span>
                        <div style="min-width:0;">
                            <div style="font-weight:700;">{{ $bloodRequest->requester->name ?? 'Deleted account' }}</div>
                            @if ($bloodRequest->requester?->email)
                                <a href="mailto:{{ $bloodRequest->requester->email }}" class="rq-email">{{ $bloodRequest->requester->email }}</a>
                            @endif
                        </div>
                    </div>
                </section>

                <section class="ob-panel">
                    <div class="ob-panel-head"><h2 class="ob-panel-title"><i class="ph ph-info"></i> Details</h2></div>
                    <dl class="rq-dl">
                        <div>
                            <dt>Priority</dt>
                            <dd>
                                @if ($effectiveUrgency)
                                    @php [$pLabel, $pClass] = $priorityMeta[$effectiveUrgency] ?? [ucfirst($effectiveUrgency), 'ob-badge-grey']; @endphp
                                    <span class="ob-badge {{ $pClass }}" title="Set by your staff">{{ $pLabel }}</span>
                                @else
                                    <span class="ob-badge ob-badge-grey">Not set</span>
                                @endif
                            </dd>
                        </div>
                        <div><dt>Sent</dt><dd>{{ $bloodRequest->created_at->toDisplay()->format('M j, Y') }}</dd></div>
                    </dl>
                </section>

                @if ($bloodRequest->document_path)
                    <section class="ob-panel">
                        <div class="ob-panel-head"><h2 class="ob-panel-title"><i class="ph ph-file-text"></i> Supporting document</h2></div>
                        <a href="{{ route('organization.requests.document', $bloodRequest) }}" class="ob-btn w-100" target="_blank" rel="noopener">
                            <i class="ph ph-file-pdf"></i> View Document
                        </a>
                    </section>
                @endif
            </aside>
        </div>
    </div>

</x-layouts.organization>

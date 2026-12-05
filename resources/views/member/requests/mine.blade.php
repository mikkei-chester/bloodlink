<x-layouts.member heading="My Requests" subheading="View and manage all the blood requests you've posted">

    @php
        $statusMeta = [
            'Pending' => ['class' => 'ob-badge-amber', 'icon' => 'bi-hourglass-split', 'hint' => 'The blood bank is reviewing your document.'],
            'Awaiting Stock' => ['class' => 'ob-badge-blue', 'icon' => 'bi-box-seam', 'hint' => 'Approved, waiting for enough units to arrive.'],
            'Fulfilled' => ['class' => 'ob-badge-green', 'icon' => 'bi-check-circle-fill', 'hint' => 'Units were released for this request.'],
            'Expired' => ['class' => 'ob-badge-grey', 'icon' => 'bi-clock-history', 'hint' => 'The needed-by date passed before it was filled.'],
            'Cancelled' => ['class' => 'ob-badge-grey', 'icon' => 'bi-x-circle', 'hint' => 'You cancelled this request.'],
        ];

        $counts = collect(array_keys($statusMeta))->mapWithKeys(fn ($s) => [$s => $requests->where('status', $s)->count()]);

        // Same fixed colours as every other status chart in the app.
        $statusBar = \App\Support\RequestStatuses::segments([
            'open' => $counts['Pending'],
            'awaiting_stock' => $counts['Awaiting Stock'],
            'fulfilled' => $counts['Fulfilled'],
            'expired' => $counts['Expired'],
        ]);
        $total = $requests->count();
    @endphp

    <style>
        .mr-alt { border: 1px solid var(--bl-border); border-radius: 12px; padding: .8rem .9rem; background: #FFFCFB; }
        .mr-alt-row { display: flex; align-items: center; gap: .6rem; padding: .5rem 0; border-top: 1px solid var(--bl-border); font-size: .86rem; }
        .mr-alt-row:first-child { border-top: 0; }
        .mr-card { display: flex; align-items: center; gap: .9rem; background: #fff; border: 1px solid var(--bl-border); border-radius: 14px; padding: .8rem 1rem; margin-bottom: .55rem; cursor: pointer; transition: border-color .15s ease, box-shadow .15s ease; }
        .mr-card:hover { border-color: #E0D6D0; box-shadow: 0 6px 16px rgba(28,28,30,.06); }
        .mr-side { flex-shrink: 0; text-align: right; }
        .mr-urgent { color: #7A231D; font-weight: 700; }
        @media (max-width: 575.98px) { .mr-card { flex-wrap: wrap; } .mr-side { width: 100%; text-align: left; } }
    </style>

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Request</div>
                <h1>My requests</h1>
                <p class="ob-head-sub">
                    @if ($total === 0)
                        You have not requested blood yet.
                    @else
                        {{ $total }} request{{ $total === 1 ? '' : 's' }} posted, {{ $counts['Pending'] + $counts['Awaiting Stock'] }} still open. Click a request to see its details and progress.
                    @endif
                </p>
            </div>
            <a href="{{ route('ui.request-donation') }}" class="ob-btn ob-btn-primary"><i class="ph ph-plus"></i> New request</a>
        </div>

        @include('member.partials.ui')

        @if ($maybeDone->isNotEmpty())
            {{-- One need often goes to several blood banks. Ask, never close: it may be another patient. --}}
            <div class="ob-panel mb-3" id="mrMaybeDone" role="note">
                <p class="ob-panel-title mb-1"><i class="ph ph-question"></i> Do you still need {{ $maybeDone->count() === 1 ? 'this request' : 'these requests' }}?</p>
                <p class="ob-muted mb-2">You have received the same blood type on another request since sending {{ $maybeDone->count() === 1 ? 'it' : 'them' }}. Cancel what you no longer need, so those bags can go to someone else.</p>
                @foreach ($maybeDone as $r)
                    <div class="mr-alt-row">
                        <div class="me-auto">
                            <strong>Request {{ $r->id }}</strong>: {{ $r->units_needed }} bag{{ $r->units_needed === 1 ? '' : 's' }} of {{ $r->blood_type_needed }} at {{ $r->organization->org_name ?? 'Unknown' }}
                        </div>
                        <form method="POST" action="{{ route('requests.cancel', $r) }}" data-confirm="Cancel request {{ $r->id }}? The blood bank will be told, and this cannot be undone.">
                            @csrf
                            <button type="submit" class="ob-btn ob-btn-sm">Cancel request</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="row g-3">
            <div class="col-lg-8">

                @if ($total > 0)
                    <div class="mb-tabs mb-3" id="mrTabs">
                        <button type="button" class="mb-tab active" data-status="all">All <span class="cnt">{{ $total }}</span></button>
                        @foreach ($statusMeta as $status => $meta)
                            <button type="button" class="mb-tab" data-status="{{ $status }}">{{ $status === 'Awaiting Stock' ? 'Awaiting stock' : $status }} <span class="cnt">{{ $counts[$status] }}</span></button>
                        @endforeach
                    </div>
                @endif

                <div id="mrList">
                    @foreach ($requests as $req)
                        @php $meta = $statusMeta[$req['status']]; @endphp
                        <div class="mr-card" data-status="{{ $req['status'] }}" data-view-request data-index="{{ $loop->index }}" tabindex="0" role="button" aria-label="Request {{ $req['id'] }}, {{ $req['status'] }}. Open details.">
                            <span class="mb-bt-lg">{{ $req['type'] }}</span>
                            <div class="me-auto" style="min-width:0;">
                                <div class="mb-row-title">{{ $req['units'] }} bag{{ $req['units'] === 1 ? '' : 's' }} for {{ $req['hospital'] }}</div>
                                <div class="mb-meta mt-1">
                                    <span><i class="ph ph-buildings"></i> {{ $req['org'] }}</span>
                                    <span><i class="ph ph-hash"></i>Request {{ $req['id'] }}, filed {{ $req['filed'] }}</span>
                                    @if ($req['offers'] > 0)
                                        <span style="color:#1F5C36; font-weight:600;"><i class="ph ph-heart" style="color:#2E7D42;"></i> {{ $req['offers'] }} donor{{ $req['offers'] === 1 ? '' : 's' }} offered to help</span>
                                    @endif
                                </div>
                            </div>
                            <div class="mr-side">
                                <span class="ob-badge {{ $meta['class'] }}"><i class="{{ \App\Support\Icons::classes($meta['icon']) }}"></i> {{ $req['status'] === 'Awaiting Stock' ? 'Awaiting stock' : $req['status'] }}</span>
                                <div class="ob-muted mt-1">
                                    @if ($req['daysLeft'] !== null)
                                        <span class="{{ $req['daysLeft'] <= 3 ? 'mr-urgent' : '' }}">
                                            {{ $req['daysLeft'] > 0 ? $req['daysLeft'] . ' day' . ($req['daysLeft'] === 1 ? '' : 's') . ' left' : ($req['daysLeft'] === 0 ? 'Needed today' : 'Past the needed-by date') }}
                                        </span>
                                    @else
                                        Needed by {{ $req['needBy'] }}
                                    @endif
                                </div>
                            </div>
                            <i class="ph ph-caret-right ob-muted" aria-hidden="true"></i>
                        </div>
                    @endforeach
                </div>

                @if ($total === 0)
                    <div class="ob-panel mb-empty">
                        <i class="ph ph-file-plus"></i>
                        <div class="t">No requests yet</div>
                        <div class="mb-3">When you or someone you care for needs blood, file a request with a verified blood bank.</div>
                        <a href="{{ route('ui.request-donation') }}" class="ob-btn ob-btn-primary"><i class="ph ph-drop"></i> Request blood</a>
                    </div>
                @endif

                <div class="ob-panel mb-empty" id="mrEmpty" style="display:none;">
                    <i class="ph ph-funnel"></i>
                    <div class="t">No requests with this status</div>
                </div>
            </div>

            <div class="col-lg-4">
                @if ($total > 0)
                    <div class="ob-panel mb-3">
                        <div class="ob-panel-head">
                            <p class="ob-panel-title"><i class="ph ph-chart-pie-slice"></i> By status</p>
                            {{-- Cancelled requests are not charted, so the figure says so. --}}
                            <span class="ob-muted">{{ $total - $counts['Cancelled'] }} posted{{ $counts['Cancelled'] > 0 ? ', plus '.$counts['Cancelled'].' cancelled' : '' }}</span>
                        </div>
                        @include('partials.status-bar', ['segments' => $statusBar, 'what' => 'Requests by status'])
                    </div>
                @endif

                <div class="ob-panel">
                    <p class="ob-panel-title mb-2"><i class="ph ph-signpost"></i> How a request moves</p>
                    <ul class="mb-steps">
                        <li><span class="dot">1</span><div><strong>Pending</strong>The blood bank reviews your document and confirms how urgent it is.</div></li>
                        <li><span class="dot">2</span><div><strong>Awaiting stock</strong>Only if they do not have enough units yet. Donors can offer to help.</div></li>
                        <li><span class="dot">3</span><div><strong>Fulfilled</strong>The units are released. Arrange pickup with the blood bank.</div></li>
                    </ul>
                    <p class="ob-muted mt-2 mb-0">You can cancel a request you no longer need while it is still open. The blood bank can close a request once its needed-by date has passed. You get a notification when the blood bank changes one.</p>
                </div>
            </div>
        </div>

    </div>

    <!-- Request details -->
    <button type="button" id="mrModalTrigger" data-bs-toggle="modal" data-bs-target="#mrModal" hidden></button>
    <div class="modal fade mb-modal" id="mrModal" tabindex="-1" aria-labelledby="mrModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">

                <div class="modal-header">
                    <h2 class="modal-title" id="mrModalTitle"><i class="ph ph-clipboard-text"></i> Request <span data-r="id"></span></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="mb-bt-lg" data-r="type"></span>
                        <div class="me-auto">
                            <div style="font-weight:700;"><span data-r="bags"></span> needed by <span data-r="needBy"></span></div>
                            <div class="ob-muted">Filed on <span data-r="filed"></span></div>
                        </div>
                        <span class="ob-badge" id="mrStatus"></span>
                    </div>

                    <div class="mb-block mb-3" id="mrHint"></div>

                    <div class="mr-alt mb-3" id="mrAlt" hidden>
                        <div class="mb-block-title"><i class="ph ph-hospital"></i> These blood banks have <span id="mrAltType"></span> in stock now</div>
                        <p class="ob-muted mb-2">Your blood bank is waiting for stock. You can call one of these, or post a new request to it from Request Blood. Distances are from your blood bank; times are estimates.</p>
                        <div id="mrAltList"></div>
                        <a href="{{ route('ui.request-donation') }}" class="ob-btn ob-btn-sm mt-2"><i class="ph ph-plus"></i> Request from another blood bank</a>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-7">
                            <div class="mb-block-title">Request details</div>
                            <div class="mb-kv"><span class="k">Hospital</span><span class="v" data-r="hospital"></span></div>
                            <div class="mb-kv"><span class="k">City</span><span class="v" data-r="city"></span></div>
                            <div class="mb-kv"><span class="k">Priority</span><span class="v" id="mrUrgency"></span></div>
                            <div class="mb-kv"><span class="k">Reason</span><span class="v" data-r="reason"></span></div>
                            <div class="mb-kv"><span class="k">Proof document</span><span class="v" id="mrFile"></span></div>
                            <div class="mb-kv"><span class="k">Donors who offered</span><span class="v" data-r="offers"></span></div>
                        </div>

                        <div class="col-md-5">
                            <div class="mb-block-title">Requested from</div>
                            <div style="font-weight:700;" data-r="org"></div>
                            <div class="ob-muted mb-3"><i class="ph ph-phone"></i> <span id="mrPhone"></span></div>

                            <div class="mb-block-title">Progress</div>
                            <ul class="mb-steps" id="mrTimeline"></ul>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <form method="POST" action="" class="me-auto" id="mrCancel" data-confirm="Cancel this request? The blood bank will be told, and this cannot be undone." hidden>
                        @csrf
                        <button type="submit" class="ob-btn"><i class="ph ph-x-circle"></i> Cancel request</button>
                    </form>
                    <button type="button" class="ob-btn" data-bs-dismiss="modal">Close</button>
                    <a href="#" class="ob-btn ob-btn-primary" id="mrCall"><i class="ph ph-phone"></i> Call the blood bank</a>
                </div>

            </div>
        </div>
    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            const requests = @json($requests);
            const statusMeta = @json($statusMeta);

            /* ---------- Status tabs ---------- */
            const tabs = document.querySelectorAll('#mrTabs .mb-tab');
            const cards = Array.from(document.querySelectorAll('#mrList .mr-card'));
            const emptyMsg = document.getElementById('mrEmpty');

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    tabs.forEach((t) => t.classList.toggle('active', t === tab));
                    let visible = 0;
                    cards.forEach((card) => {
                        const show = tab.dataset.status === 'all' || card.dataset.status === tab.dataset.status;
                        card.style.display = show ? '' : 'none';
                        if (show) visible++;
                    });
                    emptyMsg.style.display = visible === 0 ? '' : 'none';
                });
            });

            /* ---------- Details pop-up ---------- */
            const modalEl = document.getElementById('mrModal');
            document.body.appendChild(modalEl); // keeps it above the page layout
            const trigger = document.getElementById('mrModalTrigger');

            // Steps and dates come from App\Support\RequestProgress (r.progress).

            function openDetails(i) {
                const r = requests[i];
                if (!r) return;

                modalEl.querySelectorAll('[data-r]').forEach((el) => { el.textContent = r[el.dataset.r] ?? '—'; });

                const meta = statusMeta[r.status] || {};
                const statusEl = document.getElementById('mrStatus');
                statusEl.className = 'ob-badge ' + (meta.class || '');
                statusEl.textContent = r.status === 'Awaiting Stock' ? 'Awaiting stock' : r.status;
                document.getElementById('mrHint').textContent = meta.hint || '';

                document.getElementById('mrUrgency').textContent = r.urgency ? r.urgency + ' (set by the blood bank)' : 'Not set yet. The blood bank sets it after reviewing your document.';
                document.getElementById('mrFile').textContent = r.hasFile ? 'Attached' : 'None attached';
                document.getElementById('mrPhone').textContent = r.phone || 'No phone number listed';

                const timeline = document.getElementById('mrTimeline');
                timeline.innerHTML = '';
                (r.progress || []).forEach((step, n) => {
                    const li = document.createElement('li');
                    li.className = step.state;
                    const dot = document.createElement('span');
                    dot.className = 'dot';
                    if (step.state === 'done') { dot.innerHTML = '<i class="ph ph-check"></i>'; }
                    else if (step.state === 'closed') { dot.innerHTML = '<i class="ph ph-x"></i>'; }
                    else { dot.textContent = n + 1; }
                    const body = document.createElement('div');
                    const strong = document.createElement('strong');
                    strong.textContent = step.label;
                    body.appendChild(strong);
                    if (step.date) {
                        const when = document.createElement('span');
                        when.className = 'ob-muted ms-1';
                        when.textContent = '· ' + step.date;
                        body.appendChild(when);
                    }
                    const detail = document.createElement('div');
                    detail.textContent = step.detail;
                    body.appendChild(detail);
                    li.append(dot, body);
                    timeline.appendChild(li);
                });

                // Other blood banks with this type in stock, when this one is waiting for stock.
                const alt = document.getElementById('mrAlt');
                const altList = document.getElementById('mrAltList');
                altList.innerHTML = '';
                alt.hidden = !(r.alternatives && r.alternatives.length);
                if (!alt.hidden) {
                    document.getElementById('mrAltType').textContent = r.type;
                    r.alternatives.forEach((f) => {
                        const row = document.createElement('div');
                        row.className = 'mr-alt-row';
                        const info = document.createElement('div');
                        info.className = 'me-auto';
                        const name = document.createElement('div');
                        name.className = 'fw-bold';
                        name.textContent = f.name;
                        const meta = document.createElement('div');
                        meta.className = 'ob-muted';
                        meta.textContent = [f.city, f.bags + ' bag' + (f.bags === 1 ? '' : 's') + ' in stock', f.distance ? f.distance + (f.drive ? ' · about ' + f.drive + ' by car' : '') : null].filter(Boolean).join(' · ');
                        info.append(name, meta);
                        row.append(info);
                        if (f.directions) {
                            // Google starts the route from this device; the member's location never comes to BloodLink.
                            const go = document.createElement('a');
                            go.className = 'ob-btn ob-btn-sm';
                            go.href = f.directions;
                            go.target = '_blank';
                            go.rel = 'noopener';
                            go.setAttribute('aria-label', 'Directions to ' + f.name + ' in Google Maps (opens in a new tab)');
                            go.innerHTML = '<i class="ph ph-navigation-arrow"></i> Directions';
                            row.append(go);
                        }
                        if (f.phone) {
                            const tel = document.createElement('a');
                            tel.className = 'ob-btn ob-btn-sm';
                            tel.href = 'tel:' + f.phone.replace(/[^\d+]/g, '');
                            tel.innerHTML = '<i class="ph ph-phone"></i> Call';
                            row.append(tel);
                        }
                        altList.append(row);
                    });
                }

                // Only a request that is still open can be cancelled.
                const cancel = document.getElementById('mrCancel');
                cancel.hidden = !r.cancelUrl;
                cancel.setAttribute('action', r.cancelUrl || '');

                const call = document.getElementById('mrCall');
                if (r.phone) {
                    call.href = 'tel:' + r.phone.replace(/[^\d+]/g, '');
                    call.style.display = '';
                } else {
                    call.style.display = 'none';
                }

                trigger.click();
            }

            cards.forEach((card) => {
                card.addEventListener('click', () => openDetails(parseInt(card.dataset.index, 10)));
                card.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openDetails(parseInt(card.dataset.index, 10)); }
                });
            });
        })();
    </script>
    @endpush
</x-layouts.member>

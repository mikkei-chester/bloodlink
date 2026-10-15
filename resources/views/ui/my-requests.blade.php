<x-landingPage.sidebar heading="My Requests" subheading="View and manage all the blood requests you've posted">

    @php
        $statusMeta = [
            'Pending' => ['class' => 'ob-badge-amber', 'icon' => 'bi-hourglass-split', 'hint' => 'The blood bank is reviewing your document.'],
            'Awaiting Stock' => ['class' => 'ob-badge-blue', 'icon' => 'bi-box-seam', 'hint' => 'Approved, waiting for enough units to arrive.'],
            'Fulfilled' => ['class' => 'ob-badge-green', 'icon' => 'bi-check-circle-fill', 'hint' => 'Units were released for this request.'],
            'Expired' => ['class' => 'ob-badge-grey', 'icon' => 'bi-clock-history', 'hint' => 'The needed-by date passed before it was filled.'],
        ];

        $counts = collect(array_keys($statusMeta))->mapWithKeys(fn ($s) => [$s => $requests->where('status', $s)->count()]);

        // Same fixed colours as every other status chart in the app.
        $statusBar = [
            ['Pending', $counts['Pending'], '#B87A00'],
            ['Awaiting stock', $counts['Awaiting Stock'], '#2C6BA6'],
            ['Fulfilled', $counts['Fulfilled'], '#2F7B4C'],
            ['Expired', $counts['Expired'], '#8A5FA8'],
        ];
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
        .mr-stack { display: flex; gap: 2px; height: 10px; border-radius: 4px; overflow: hidden; margin-bottom: .7rem; }
        .mr-stack span { min-width: 6px; }
        .mr-legend { list-style: none; margin: 0; padding: 0; }
        .mr-legend li { display: flex; align-items: center; gap: .5rem; padding: .2rem 0; font-size: .84rem; color: var(--bl-text-2); }
        .mr-legend .sw { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
        .mr-legend .num { margin-left: auto; font-weight: 700; color: var(--bl-text); font-variant-numeric: tabular-nums; }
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
            <a href="{{ route('ui.request-donation') }}" class="ob-btn ob-btn-primary"><i class="bi bi-plus-lg"></i> New request</a>
        </div>

        @include('ui.partials.ui')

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
                                    <span><i class="bi bi-building"></i> {{ $req['org'] }}</span>
                                    <span><i class="bi bi-hash"></i>Request {{ $req['id'] }}, filed {{ $req['filed'] }}</span>
                                    @if ($req['offers'] > 0)
                                        <span style="color:#1F5C36; font-weight:600;"><i class="bi bi-heart-fill" style="color:#2E7D42;"></i> {{ $req['offers'] }} donor{{ $req['offers'] === 1 ? '' : 's' }} offered to help</span>
                                    @endif
                                </div>
                            </div>
                            <div class="mr-side">
                                <span class="ob-badge {{ $meta['class'] }}"><i class="bi {{ $meta['icon'] }}"></i> {{ $req['status'] === 'Awaiting Stock' ? 'Awaiting stock' : $req['status'] }}</span>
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
                            <i class="bi bi-chevron-right ob-muted" aria-hidden="true"></i>
                        </div>
                    @endforeach
                </div>

                @if ($total === 0)
                    <div class="ob-panel mb-empty">
                        <i class="bi bi-clipboard2-plus"></i>
                        <div class="t">No requests yet</div>
                        <div class="mb-3">When you or someone you care for needs blood, file a request with a verified blood bank.</div>
                        <a href="{{ route('ui.request-donation') }}" class="ob-btn ob-btn-primary"><i class="bi bi-droplet"></i> Request blood</a>
                    </div>
                @endif

                <div class="ob-panel mb-empty" id="mrEmpty" style="display:none;">
                    <i class="bi bi-funnel"></i>
                    <div class="t">No requests with this status</div>
                </div>
            </div>

            <div class="col-lg-4">
                @if ($total > 0)
                    <div class="ob-panel mb-3">
                        <div class="ob-panel-head">
                            <p class="ob-panel-title"><i class="bi bi-pie-chart"></i> By status</p>
                            <span class="ob-muted">{{ $total }} posted</span>
                        </div>
                        <div class="mr-stack" role="img" aria-label="Requests by status: {{ collect($statusBar)->map(fn ($s) => $s[1] . ' ' . strtolower($s[0]))->join(', ') }}">
                            @foreach ($statusBar as [$label, $count, $fill])
                                @if ($count > 0)
                                    <span style="flex: {{ $count }} 1 0; background: {{ $fill }};" title="{{ $label }}: {{ $count }} of {{ $total }}"></span>
                                @endif
                            @endforeach
                        </div>
                        <ul class="mr-legend">
                            @foreach ($statusBar as [$label, $count, $fill])
                                <li><span class="sw" style="background: {{ $fill }};"></span> {{ $label }} <span class="num">{{ $count }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="ob-panel">
                    <p class="ob-panel-title mb-2"><i class="bi bi-signpost-split"></i> How a request moves</p>
                    <ul class="mb-steps">
                        <li><span class="dot">1</span><div><strong>Pending</strong>The blood bank reviews your document and confirms how urgent it is.</div></li>
                        <li><span class="dot">2</span><div><strong>Awaiting stock</strong>Only if they do not have enough units yet. Donors can offer to help.</div></li>
                        <li><span class="dot">3</span><div><strong>Fulfilled</strong>The units are released. Arrange pickup with the blood bank.</div></li>
                    </ul>
                    <p class="ob-muted mt-2 mb-0">The blood bank can close a request once its needed-by date has passed. You get a notification at every change.</p>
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
                    <h2 class="modal-title" id="mrModalTitle"><i class="bi bi-clipboard2-pulse"></i> Request <span data-r="id"></span></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="mb-bt-lg" data-r="type"></span>
                        <div class="me-auto">
                            <div style="font-weight:700;"><span data-r="units"></span> bag(s) needed by <span data-r="needBy"></span></div>
                            <div class="ob-muted">Filed on <span data-r="filed"></span></div>
                        </div>
                        <span class="ob-badge" id="mrStatus"></span>
                    </div>

                    <div class="mb-block mb-3" id="mrHint"></div>

                    <div class="mr-alt mb-3" id="mrAlt" hidden>
                        <div class="mb-block-title"><i class="bi bi-hospital"></i> These blood banks have <span id="mrAltType"></span> in stock now</div>
                        <p class="ob-muted mb-2">Your blood bank is waiting for stock. You can call one of these, or post a new request to it from Request Blood. Distances are from your blood bank; times are estimates.</p>
                        <div id="mrAltList"></div>
                        <a href="{{ route('ui.request-donation') }}" class="ob-btn ob-btn-sm mt-2"><i class="bi bi-plus-lg"></i> Request from another blood bank</a>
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
                            <div class="ob-muted mb-3"><i class="bi bi-telephone"></i> <span id="mrPhone"></span></div>

                            <div class="mb-block-title">Progress</div>
                            <ul class="mb-steps" id="mrTimeline"></ul>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="ob-btn" data-bs-dismiss="modal">Close</button>
                    <a href="#" class="ob-btn ob-btn-primary" id="mrCall"><i class="bi bi-telephone"></i> Call the blood bank</a>
                </div>

            </div>
        </div>
    </div>

    @push('scripts')
    <script>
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

            const steps = [
                ['Sent to the blood bank', 'They review your document and confirm the priority.'],
                ['Stock checked', 'Released straight away, or held until enough units arrive.'],
                ['Units released', 'Arrange pickup with the blood bank.'],
            ];
            // Which step is done / current for each status.
            const progress = {
                'Pending':        ['current', 'todo', 'todo'],
                'Awaiting Stock': ['done', 'current', 'todo'],
                'Fulfilled':      ['done', 'done', 'done'],
                'Expired':        ['todo', 'todo', 'todo'],
            };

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

                const states = progress[r.status] || ['todo', 'todo', 'todo'];
                const timeline = document.getElementById('mrTimeline');
                timeline.innerHTML = '';
                steps.forEach((step, n) => {
                    const li = document.createElement('li');
                    li.className = states[n];
                    const dot = document.createElement('span');
                    dot.className = 'dot';
                    if (states[n] === 'done') { dot.innerHTML = '<i class="bi bi-check-lg"></i>'; } else { dot.textContent = n + 1; }
                    const body = document.createElement('div');
                    const strong = document.createElement('strong');
                    strong.textContent = step[0];
                    body.append(strong, step[1]);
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
                        meta.textContent = [f.city, f.bags + ' bag' + (f.bags === 1 ? '' : 's') + ' in stock', f.distance ? f.distance + ' · about ' + f.drive + ' by car' : null].filter(Boolean).join(' · ');
                        info.append(name, meta);
                        row.append(info);
                        if (f.phone) {
                            const tel = document.createElement('a');
                            tel.className = 'ob-btn ob-btn-sm';
                            tel.href = 'tel:' + f.phone.replace(/[^\d+]/g, '');
                            tel.innerHTML = '<i class="bi bi-telephone"></i> Call';
                            row.append(tel);
                        }
                        altList.append(row);
                    });
                }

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
</x-landingPage.sidebar>

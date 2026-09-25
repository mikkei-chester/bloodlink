<x-landingPage.sidebar heading="My Requests" subheading="View and manage all the blood requests you've posted">

    @php
        // Placeholder — replace with the authenticated user's real requests,
        // e.g. auth()->user()->bloodRequests()->latest()->get().
        $requests = [
            [
                'id' => 'REQ-2026-1234-1234', 'org' => 'Rivera Hospital', 'city' => 'Panabo, Davao', 'phone' => '(084) 123 4567',
                'needBy' => 'Aug 24, 2026', 'status' => 'Pending',
                'type' => 'O+', 'units' => 2, 'hospital' => 'Davao Regional Hospital',
                'reason' => 'Scheduled surgery', 'file' => 'doctors-request.pdf', 'filed' => 'Aug 18, 2026',
            ],
            [
                'id' => 'REQ-2026-1234-1235', 'org' => 'Rivera Hospital', 'city' => 'Panabo, Davao', 'phone' => '(084) 123 4567',
                'needBy' => 'Aug 24, 2026', 'status' => 'Awaiting Stock',
                'type' => 'B-', 'units' => 1, 'hospital' => 'Davao Doctors Hospital',
                'reason' => 'Treatment for anemia', 'file' => 'lab-order.jpg', 'filed' => 'Aug 17, 2026',
            ],
            [
                'id' => 'REQ-2026-1234-1236', 'org' => 'Red Cross Chapter', 'city' => 'Davao City', 'phone' => '(082) 226 1234',
                'needBy' => 'Aug 20, 2026', 'status' => 'Fulfilled',
                'type' => 'A+', 'units' => 3, 'hospital' => 'Southern Philippines Medical Center',
                'reason' => 'Accident / emergency transfusion', 'file' => 'medical-certificate.pdf', 'filed' => 'Aug 14, 2026',
            ],
        ];

        $statusMeta = [
            'Pending' => ['class' => 'fdd-status-pending', 'icon' => 'bi-hourglass-split'],
            'Awaiting Stock' => ['class' => 'fdd-status-awaiting', 'icon' => 'bi-box-seam'],
            'Fulfilled' => ['class' => 'fdd-status-fulfilled', 'icon' => 'bi-check-circle-fill'],
        ];

        $counts = [
            'Pending' => collect($requests)->where('status', 'Pending')->count(),
            'Awaiting Stock' => collect($requests)->where('status', 'Awaiting Stock')->count(),
            'Fulfilled' => collect($requests)->where('status', 'Fulfilled')->count(),
        ];
    @endphp

    <style>
        .fdd { color: #1C1C1E; }

        /* Banner */
        .fdd-banner { position: relative; overflow: visible; background: #7A231D; border-radius: 20px; padding: 2.1rem 2.25rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap; }
        .fdd-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fdd-banner h1 { color: #fff; font-weight: 800; font-size: 1.9rem; margin: .3rem 0 .6rem; letter-spacing: -0.01em; }
        .fdd-banner p { color: rgba(255,255,255,.82); max-width: 32rem; margin: 0; }
        .fdd-banner-new { background: #fff; color: #7A231D; border: 0; border-radius: 10px; padding: .65rem 1.3rem; font-weight: 700; font-size: .85rem; white-space: nowrap; text-decoration: none; display: inline-flex; align-items: center; gap: .4rem; }
        .fdd-banner-new:hover { background: #FDEDEF; color: #7A231D; }

        /* Filter pills */
        .fdd-filter-pills { display: flex; flex-wrap: wrap; gap: .5rem; }
        .fdd-pill { background: #fff; border: 1px solid #EFEAE6; color: #6B6862; border-radius: 999px; padding: .4rem 1rem; font-size: .8rem; font-weight: 600; display: inline-flex; align-items: center; gap: .4rem; }
        .fdd-pill .count { background: #F1EDE9; color: #6B6862; border-radius: 999px; padding: 0 .45rem; font-size: .72rem; }
        .fdd-pill.active { background: #7A231D; border-color: #7A231D; color: #fff; }
        .fdd-pill.active .count { background: rgba(255,255,255,.22); color: #fff; }

        /* Request row card */
        .fdd-req-card { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: 1rem 1.15rem; display: flex; align-items: center; gap: .9rem; margin-bottom: .75rem; transition: box-shadow .15s ease, transform .15s ease; }
        .fdd-req-card:hover { box-shadow: 0 8px 20px rgba(28,28,30,.06); transform: translateY(-1px); }
        .fdd-req-icon { width: 44px; height: 44px; border-radius: 10px; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .fdd-req-body { flex: 1; min-width: 0; }
        .fdd-req-body .id { font-weight: 700; font-size: .88rem; }
        .fdd-req-body .meta { color: #6B6862; font-size: .78rem; margin-top: .15rem; }
        .fdd-req-side { display: flex; align-items: center; gap: .6rem; flex-shrink: 0; }

        .fdd-status { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; }
        .fdd-status-pending { background: #FEF3D6; color: #92700F; }
        .fdd-status-awaiting { background: #DCEAFB; color: #2C5FA3; }
        .fdd-status-fulfilled { background: #DFF3E6; color: #2F7B4C; }

        .fdd-btn-outline-sm { border: 1px solid #7A231D; color: #7A231D; background: #fff; border-radius: 8px; font-size: .78rem; font-weight: 600; padding: .35rem .85rem; white-space: nowrap; text-decoration: none; }
        .fdd-btn-outline-sm:hover { background: #7A231D; color: #fff; }

        @media (max-width: 575.98px) {
            .fdd-req-card { flex-wrap: wrap; }
            .fdd-req-side { width: 100%; justify-content: space-between; margin-top: .5rem; }
        }

        /* Summary panel */
        .fdd-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.25rem 1.35rem; }
        .fdd-panel-title { font-weight: 700; font-size: 1.0625rem; display: flex; align-items: center; gap: .4rem; margin-bottom: 0; }
        .fdd-summary-row { display: flex; align-items: center; justify-content: space-between; padding: .6rem 0; border-bottom: 1px solid #F5F2EF; font-size: .85rem; }
        .fdd-summary-row:last-child { border-bottom: 0; }
        .fdd-summary-row .k { color: #6B6862; display: flex; align-items: center; gap: .5rem; }
        .fdd-summary-row .dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
        .fdd-summary-row .v { font-weight: 700; }

        /* ---------- Request details modal ---------- */
        .fdd-modal .modal-content { border: 0; border-radius: 16px; overflow: hidden; color: #1C1C1E; }
        .fdd-modal .modal-header { border-bottom: 1px solid #F1EDE9; padding: 1.1rem 1.35rem; }
        .fdd-modal .modal-title { font-weight: 700; font-size: 1.05rem; margin: 0; }
        .fdd-modal .modal-body { padding: 1.35rem; }
        .fdd-modal .modal-footer { border-top: 1px solid #F1EDE9; padding: 1rem 1.35rem; gap: .5rem; }

        .fdd-btn-primary { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .65rem 1.4rem; font-weight: 700; font-size: .875rem; text-decoration: none; }
        .fdd-btn-primary:hover { background: #611B16; color: #fff; }
        .fdd-btn-secondary { background: #fff; border: 1px solid #E4E1DC; color: #4A4744; border-radius: 10px; padding: .65rem 1.4rem; font-weight: 600; font-size: .875rem; }
        .fdd-btn-secondary:hover { background: #F7F4F1; }

        .fddr-head { display: flex; align-items: center; gap: .85rem; margin-bottom: 1.25rem; }
        .fddr-head .icon { width: 46px; height: 46px; border-radius: 12px; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; }
        .fddr-head .body { flex: 1; min-width: 0; }
        .fddr-head .id { font-weight: 800; font-size: 1rem; word-break: break-all; }
        .fddr-head .sub { color: #6B6862; font-size: .78rem; margin-top: .1rem; }

        .fddr-block { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: 1rem 1.1rem; }
        .fddr-block + .fddr-block { margin-top: .85rem; }
        .fddr-block-title { font-weight: 700; font-size: .9rem; display: flex; align-items: center; gap: .4rem; margin-bottom: .35rem; }
        .fddr-block-title i { color: #A6322F; }

        .fddr-row { display: flex; justify-content: space-between; gap: 1rem; padding: .55rem 0; border-bottom: 1px solid #F5F2EF; font-size: .85rem; }
        .fddr-row:last-child { border-bottom: 0; }
        .fddr-row .k { color: #6B6862; flex-shrink: 0; }
        .fddr-row .v { font-weight: 600; text-align: right; word-break: break-word; }
        .fddr-tag { background: #FBE3E1; color: #A6322F; font-size: .78rem; font-weight: 700; padding: .12rem .65rem; border-radius: 999px; }

        .fddr-facility { display: flex; align-items: center; gap: .75rem; }
        .fddr-facility .fic { width: 42px; height: 42px; border-radius: 10px; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.05rem; }
        .fddr-facility .name { font-weight: 700; font-size: .9rem; }
        .fddr-facility .meta { color: #6B6862; font-size: .78rem; margin-top: .1rem; }

        /* Progress timeline */
        .fddr-tl { list-style: none; margin: .5rem 0 0; padding: 0; }
        .fddr-tl li { position: relative; display: flex; gap: .75rem; padding-bottom: 1.1rem; }
        .fddr-tl li:last-child { padding-bottom: 0; }
        .fddr-tl li::before { content: ''; position: absolute; left: 13px; top: 28px; bottom: 0; width: 2px; background: #EFEAE6; }
        .fddr-tl li:last-child::before { display: none; }
        .fddr-tl li.done::before { background: #9BD3AE; }
        .fddr-tl .dot { width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: .8rem; font-weight: 700; background: #F1EDE9; color: #9A968F; position: relative; z-index: 1; }
        .fddr-tl li.done .dot { background: #DFF3E6; color: #2F7B4C; }
        .fddr-tl li.current .dot { background: #7A231D; color: #fff; box-shadow: 0 0 0 4px rgba(122,35,29,.12); }
        .fddr-tl strong { display: block; font-size: .85rem; }
        .fddr-tl span { color: #6B6862; font-size: .78rem; }
        .fddr-tl li.todo strong { color: #9A968F; }
    </style>

    <div class="fdd">

        <!-- Banner -->
        <div class="fdd-banner mb-4">
            <div>
                <div class="eyebrow"><i class="bi bi-clipboard2-pulse"></i> MY REQUESTS</div>
                <h1>My Requests</h1>
                <p>View and manage all the blood requests you've posted.</p>
            </div>
            <a href="{{route('ui.request-donation')}}" class="fdd-banner-new"><i class="bi bi-plus-lg"></i> New Request</a>
            {{-- TODO: point this at your request-donation route, e.g. route('donation-requests.create') --}}
        </div>

        <div class="row g-4">
            <div class="col-lg-8">

                <!-- Filter pills -->
                <div class="fdd-filter-pills mb-3" id="fddReqFilters">
                    <button type="button" class="fdd-pill active" data-status="all">All <span class="count">{{ count($requests) }}</span></button>
                    <button type="button" class="fdd-pill" data-status="Pending">Pending <span class="count">{{ $counts['Pending'] }}</span></button>
                    <button type="button" class="fdd-pill" data-status="Awaiting Stock">Awaiting Stock <span class="count">{{ $counts['Awaiting Stock'] }}</span></button>
                    <button type="button" class="fdd-pill" data-status="Fulfilled">Fulfilled <span class="count">{{ $counts['Fulfilled'] }}</span></button>
                </div>

                <div id="fddReqList">
                    @foreach ($requests as $req)
                        <div class="fdd-req-card" data-status="{{ $req['status'] }}">
                            <div class="fdd-req-icon"><i class="bi bi-droplet-fill"></i></div>
                            <div class="fdd-req-body">
                                <div class="id">Request #{{ $req['id'] }}</div>
                                <div class="meta">{{ $req['org'] }} &middot; {{ $req['city'] }} &middot; Need by {{ $req['needBy'] }}</div>
                            </div>
                            <div class="fdd-req-side">
                                <span class="fdd-status {{ $statusMeta[$req['status']]['class'] }}">
                                    <i class="bi {{ $statusMeta[$req['status']]['icon'] }}"></i> {{ $req['status'] }}
                                </span>
                                <a href="#" class="fdd-btn-outline-sm" data-view-request data-index="{{ $loop->index }}">View</a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <p id="fddReqEmpty" class="text-secondary text-center py-4" style="display:none;">
                    No requests with this status yet.
                </p>
            </div>

            <div class="col-lg-4">
                <div class="fdd-panel">
                    <p class="fdd-panel-title"><i class="bi bi-bar-chart-fill text-primary"></i> Request Summary</p>
                    <div class="mt-2">
                        <div class="fdd-summary-row"><span class="k">Total Requests</span><span class="v">{{ count($requests) }}</span></div>
                        <div class="fdd-summary-row"><span class="k"><span class="dot" style="background:#92700F;"></span>Pending</span><span class="v">{{ $counts['Pending'] }}</span></div>
                        <div class="fdd-summary-row"><span class="k"><span class="dot" style="background:#2C5FA3;"></span>Awaiting Stock</span><span class="v">{{ $counts['Awaiting Stock'] }}</span></div>
                        <div class="fdd-summary-row"><span class="k"><span class="dot" style="background:#2F7B4C;"></span>Fulfilled</span><span class="v">{{ $counts['Fulfilled'] }}</span></div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Request details modal (opens from "View") -->
    <div class="modal fade fdd-modal" id="fddViewModal" tabindex="-1" aria-hidden="true" role="dialog" aria-labelledby="fddViewTitle">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">

                <div class="modal-header">
                    <p class="modal-title" id="fddViewTitle"><i class="bi bi-clipboard2-pulse" style="color:#A6322F;"></i> Request Details</p>
                    <button type="button" class="btn-close" data-fdd-close aria-label="Close"></button>
                </div>

                <div class="modal-body">

                    <div class="fddr-head">
                        <div class="icon"><i class="bi bi-droplet-fill"></i></div>
                        <div class="body">
                            <div class="id">Request #<span data-r="id"></span></div>
                            <div class="sub">Filed on <span data-r="filed"></span></div>
                        </div>
                        <span class="fdd-status" id="fddViewStatus"></span>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-7">
                            <div class="fddr-block">
                                <div class="fddr-block-title"><i class="bi bi-droplet"></i> Blood needed</div>
                                <div class="fddr-row"><span class="k">Blood type</span><span class="v"><span class="fddr-tag" data-r="type"></span></span></div>
                                <div class="fddr-row"><span class="k">Units needed</span><span class="v"><span data-r="units"></span> unit(s)</span></div>
                                <div class="fddr-row"><span class="k">Needed by</span><span class="v" data-r="needBy"></span></div>
                                <div class="fddr-row"><span class="k">Hospital / location</span><span class="v" data-r="hospital"></span></div>
                                <div class="fddr-row"><span class="k">Reason</span><span class="v" data-r="reason"></span></div>
                                <div class="fddr-row"><span class="k">Proof document</span><span class="v"><i class="bi bi-paperclip"></i> <span data-r="file"></span></span></div>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <div class="fddr-block">
                                <div class="fddr-block-title"><i class="bi bi-hospital"></i> Requested from</div>
                                <div class="fddr-facility">
                                    <div class="fic"><i class="bi bi-hospital"></i></div>
                                    <div>
                                        <div class="name" data-r="org"></div>
                                        <div class="meta"><i class="bi bi-geo-alt"></i> <span data-r="city"></span></div>
                                        <div class="meta"><i class="bi bi-telephone"></i> <span data-r="phone"></span></div>
                                    </div>
                                </div>
                            </div>

                            <div class="fddr-block">
                                <div class="fddr-block-title"><i class="bi bi-signpost-split"></i> Progress</div>
                                <ul class="fddr-tl" id="fddViewTimeline"></ul>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="fdd-btn-secondary" data-fdd-close>Close</button>
                    <a href="#" class="fdd-btn-primary" id="fddViewCall"><i class="bi bi-telephone"></i> Call facility</a>
                </div>

            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const pills = document.querySelectorAll('#fddReqFilters .fdd-pill');
            const cards = Array.from(document.querySelectorAll('#fddReqList .fdd-req-card'));
            const emptyMsg = document.getElementById('fddReqEmpty');

            pills.forEach((pill) => {
                pill.addEventListener('click', () => {
                    pills.forEach(p => p.classList.remove('active'));
                    pill.classList.add('active');

                    const status = pill.dataset.status;
                    let visible = 0;
                    cards.forEach((card) => {
                        const show = status === 'all' || card.dataset.status === status;
                        card.style.display = show ? '' : 'none';
                        if (show) visible++;
                    });
                    emptyMsg.style.display = visible === 0 ? 'block' : 'none';
                });
            });

            /* ================= Request details modal ================= */
            const requests = @json($requests);
            const statusMeta = @json($statusMeta);

            const modalEl = document.getElementById('fddViewModal');
            document.body.appendChild(modalEl); // avoids stacking-context problems inside the layout

            const steps = [
                ['Sent to blood bank', 'They check stock and review your document.'],
                ['Stock confirmed', 'Fulfilled directly, or referred to the nearest facility with stock.'],
                ['Coordinate pickup', 'Work with the facility to complete it.'],
            ];
            // Which step is done / current for each status.
            const progress = {
                'Pending':        ['current', 'todo', 'todo'],
                'Awaiting Stock': ['done', 'current', 'todo'],
                'Fulfilled':      ['done', 'done', 'done'],
            };

            function openModal() {
                modalEl.classList.add('show');
                modalEl.style.display = 'block';
                modalEl.removeAttribute('aria-hidden');
                document.body.classList.add('modal-open');
                const backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show';
                backdrop.id = 'fddViewBackdrop';
                document.body.appendChild(backdrop);
            }

            function closeModal() {
                modalEl.classList.remove('show');
                modalEl.style.display = 'none';
                modalEl.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('modal-open');
                const b = document.getElementById('fddViewBackdrop');
                if (b) b.remove();
            }

            function openDetails(i) {
                const r = requests[i];
                if (!r) return;

                modalEl.querySelectorAll('[data-r]').forEach((el) => {
                    const key = el.dataset.r;
                    el.textContent = r[key] ?? '—';
                });

                const meta = statusMeta[r.status] || {};
                const statusEl = document.getElementById('fddViewStatus');
                statusEl.className = 'fdd-status ' + (meta.class || '');
                statusEl.innerHTML = '<i class="bi ' + (meta.icon || '') + '"></i> ' + r.status;

                const states = progress[r.status] || ['todo', 'todo', 'todo'];
                document.getElementById('fddViewTimeline').innerHTML = steps.map((s, n) => `
                    <li class="${states[n]}">
                        <span class="dot">${states[n] === 'done' ? '<i class="bi bi-check-lg"></i>' : (n + 1)}</span>
                        <div><strong>${s[0]}</strong><span>${s[1]}</span></div>
                    </li>
                `).join('');

                const call = document.getElementById('fddViewCall');
                if (r.phone) {
                    call.href = 'tel:' + r.phone.replace(/[^\d+]/g, '');
                    call.style.display = '';
                } else {
                    call.style.display = 'none';
                }

                openModal();
            }

            document.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-view-request]');
                if (!btn) return;
                e.preventDefault();
                openDetails(parseInt(btn.dataset.index, 10));
            });

            // Close: X, Close button, backdrop click, Escape.
            modalEl.querySelectorAll('[data-fdd-close]').forEach((btn) => btn.addEventListener('click', closeModal));
            modalEl.addEventListener('mousedown', (e) => { if (e.target === modalEl) closeModal(); });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modalEl.classList.contains('show')) closeModal();
            });
        })();
    </script>
    @endpush
</x-landingPage.sidebar>
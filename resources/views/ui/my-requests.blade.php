<x-landingPage.sidebar heading="My Requests" subheading="View and manage all the blood requests you've posted">

    @php
        // Placeholder — replace with the authenticated user's real requests,
        // e.g. auth()->user()->bloodRequests()->latest()->get().
        $requests = [
            ['id' => 'REQ-2026-1234-1234', 'org' => 'Rivera Hospital', 'city' => 'Panabo, Davao', 'needBy' => 'Aug 24, 2026', 'status' => 'Pending'],
            ['id' => 'REQ-2026-1234-1235', 'org' => 'Rivera Hospital', 'city' => 'Panabo, Davao', 'needBy' => 'Aug 24, 2026', 'status' => 'Awaiting Stock'],
            ['id' => 'REQ-2026-1234-1236', 'org' => 'Red Cross Chapter', 'city' => 'Davao City', 'needBy' => 'Aug 20, 2026', 'status' => 'Fulfilled'],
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
                                <a href="#" class="fdd-btn-outline-sm">View</a>
                                {{-- TODO: link to route('donation-requests.show', $req['id']) once that view exists --}}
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
        })();
    </script>
    @endpush
</x-landingPage.sidebar>
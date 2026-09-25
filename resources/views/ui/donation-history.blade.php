<x-landingPage.sidebar heading="Donation History" subheading="View your past donations and the lives you've helped">

    @php
        // Placeholder — replace with the authenticated user's real donations,
        // e.g. auth()->user()->donations()->latest()->get().
        $history = [
            [
                'id' => 'DON-2026-1234-1223', 'name' => 'Rene Baterbonia', 'drive' => 'Community Blood Drive', 'org' => 'Rivera Hospital', 'city' => 'Panabo, Davao',
                'address' => 'Rivera Hospital, J.P. Laurel Ave, Panabo City, Davao del Norte', 'phone' => '(084) 123 4567', 'email' => 'bloodbank@riverahospital.ph', 'coordinator' => 'Dr. A. Villaruel',
                'date' => 'Aug 19, 2026', 'year' => '2026', 'type' => 'O+', 'units' => 1,
                'donation_type' => 'Whole Blood', 'volume' => '450 ml', 'batch' => 'BB-2026-0442', 'next_eligible' => 'Nov 19, 2026',
                'status' => 'Completed', 'certificate' => 'donation-certificate-1223.pdf',
            ],
            [
                'id' => 'DON-2026-1234-1198', 'name' => 'Rene Baterbonia', 'drive' => 'Quarterly Blood Bank Replenishment', 'org' => 'Red Cross Chapter', 'city' => 'Davao City',
                'address' => 'Red Cross Chapter, C.M. Recto St, Davao City', 'phone' => '(082) 226 1234', 'email' => 'davao@redcross.org.ph', 'coordinator' => 'J. Manalo',
                'date' => 'May 3, 2026', 'year' => '2026', 'type' => 'O+', 'units' => 1,
                'donation_type' => 'Whole Blood', 'volume' => '450 ml', 'batch' => 'BB-2026-0198', 'next_eligible' => 'Aug 3, 2026',
                'status' => 'Processing', 'certificate' => null,
            ],
            [
                'id' => 'DON-2025-1234-0876', 'name' => 'Rene Baterbonia', 'drive' => 'Hospital Walk-In Blood Drive', 'org' => 'Davao Doctors Hospital', 'city' => 'Davao City',
                'address' => 'Davao Doctors Hospital, E. Quirino Ave, Davao City', 'phone' => '(082) 222 8000', 'email' => 'bloodservices@ddh.com.ph', 'coordinator' => 'Dr. L. Ferrer',
                'date' => 'Nov 12, 2025', 'year' => '2025', 'type' => 'O+', 'units' => 1,
                'donation_type' => 'Whole Blood', 'volume' => '450 ml', 'batch' => 'BB-2025-0876', 'next_eligible' => 'Feb 11, 2026',
                'status' => 'Completed', 'certificate' => 'donation-certificate-0876.pdf',
            ],
        ];

        $statusMeta = [
            'Processing' => ['class' => 'fdd-status-processing', 'icon' => 'bi-hourglass-split'],
            'Completed' => ['class' => 'fdd-status-completed', 'icon' => 'bi-check-circle-fill'],
            'Cancelled' => ['class' => 'fdd-status-cancelled', 'icon' => 'bi-x-circle-fill'],
        ];

        $years = collect($history)->pluck('year')->unique()->sortDesc()->values();
        $statuses = collect($history)->pluck('status')->unique()->values();
        $totalUnits = collect($history)->sum('units');
    @endphp

    <style>
        .fdd { color: #1C1C1E; }

        /* Banner */
        .fdd-banner { position: relative; overflow: visible; background: #7A231D; border-radius: 20px; padding: 2.1rem 2.25rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap; }
        .fdd-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fdd-banner h1 { color: #fff; font-weight: 800; font-size: 1.9rem; margin: .3rem 0 .6rem; letter-spacing: -0.01em; }
        .fdd-banner p { color: rgba(255,255,255,.82); max-width: 32rem; margin: 0; }
        .fdd-banner-stat { background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.24); border-radius: 14px; padding: .8rem 1.4rem; text-align: center; }
        .fdd-banner-stat .n { color: #fff; font-weight: 800; font-size: 1.5rem; line-height: 1; }
        .fdd-banner-stat .l { color: rgba(255,255,255,.78); font-size: .72rem; font-weight: 600; margin-top: .25rem; }

        /* Filter bar */
        .fdd-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.25rem 1.35rem; }
        .fdd-panel-title { font-weight: 700; font-size: 1.0625rem; display: flex; align-items: center; gap: .4rem; margin-bottom: 0; }
        .fdd-search { position: relative; }
        .fdd-search i { position: absolute; top: 50%; left: .9rem; transform: translateY(-50%); color: #9A968F; }
        .fdd-search input { width: 100%; border: 1px solid #EFEAE6; border-radius: 10px; padding: .6rem .9rem .6rem 2.6rem; font-size: .875rem; }
        .fdd-select { width: 100%; border: 1px solid #EFEAE6; border-radius: 10px; padding: .6rem .9rem; font-size: .875rem; background: #fff; }
        .fdd-search input:focus, .fdd-select:focus { outline: none; border-color: #C79A93; box-shadow: 0 0 0 3px rgba(122,35,29,.1); }

        /* Donation card */
        .fdd-don-card { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: 1rem 1.15rem; display: flex; align-items: center; gap: .9rem; margin-bottom: .75rem; transition: box-shadow .15s ease, transform .15s ease; }
        .fdd-don-card:hover { box-shadow: 0 8px 20px rgba(28,28,30,.06); transform: translateY(-1px); }
        .fdd-don-icon { width: 44px; height: 44px; border-radius: 10px; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .fdd-don-body { flex: 1; min-width: 0; }
        .fdd-don-body .name { font-weight: 700; font-size: .9rem; display: inline-flex; align-items: center; gap: .5rem; }
        .fdd-don-body .meta { color: #6B6862; font-size: .78rem; margin-top: .15rem; }
        .fdd-don-side { display: flex; align-items: center; gap: .6rem; flex-shrink: 0; }
        .fdd-don-date { color: #6B6862; font-size: .78rem; text-align: right; }

        .fdd-tag { background: #FBE3E1; color: #A6322F; font-size: .7rem; font-weight: 700; padding: .12rem .55rem; border-radius: 999px; }
        .fdd-status { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; }
        .fdd-status-processing { background: #FEF3D6; color: #92700F; }
        .fdd-status-completed { background: #DFF3E6; color: #2F7B4C; }
        .fdd-status-cancelled { background: #F1EDE9; color: #6B6862; }

        .fdd-btn-outline-sm { border: 1px solid #7A231D; color: #7A231D; background: #fff; border-radius: 8px; font-size: .78rem; font-weight: 600; padding: .35rem .85rem; white-space: nowrap; text-decoration: none; }
        .fdd-btn-outline-sm:hover { background: #7A231D; color: #fff; }

        @media (max-width: 575.98px) {
            .fdd-don-card { flex-wrap: wrap; }
            .fdd-don-side { width: 100%; justify-content: space-between; margin-top: .5rem; }
            .fdd-don-date { text-align: left; }
        }

        /* ---------- Donation details modal ---------- */
        .fdd-modal .modal-content { border: 0; border-radius: 16px; overflow: hidden; color: #1C1C1E; }
        .fdd-modal .modal-header { border-bottom: 1px solid #F1EDE9; padding: 1.1rem 1.35rem; }
        .fdd-modal .modal-title { font-weight: 700; font-size: 1.05rem; margin: 0; }
        .fdd-modal .modal-body { padding: 1.35rem; }
        .fdd-modal .modal-footer { border-top: 1px solid #F1EDE9; padding: 1rem 1.35rem; gap: .5rem; }

        .fdd-btn-primary { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .65rem 1.4rem; font-weight: 700; font-size: .875rem; text-decoration: none; display: inline-flex; align-items: center; gap: .4rem; }
        .fdd-btn-primary:hover { background: #611B16; color: #fff; }
        .fdd-btn-primary.disabled { background: #E4E1DC; color: #9A968F; pointer-events: none; }
        .fdd-btn-primary.disabled { background: #E4E1DC; color: #9A968F; pointer-events: none; }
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

        /* Progress timeline (horizontal) */
        .fddr-tlh { display: flex; list-style: none; margin: .5rem 0 0; padding: 0; }
        .fddr-tlh li { flex: 1; position: relative; text-align: center; padding: 0 .4rem; }
        .fddr-tlh li::before { content: ''; position: absolute; top: 14px; left: -50%; width: 100%; height: 2px; background: #EFEAE6; z-index: 0; }
        .fddr-tlh li:first-child::before { display: none; }
        .fddr-tlh li.done::before { background: #9BD3AE; }
        .fddr-tlh .dot { width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto .5rem; position: relative; z-index: 1; font-size: .8rem; font-weight: 700; background: #F1EDE9; color: #9A968F; }
        .fddr-tlh li.done .dot { background: #DFF3E6; color: #2F7B4C; }
        .fddr-tlh li.current .dot { background: #7A231D; color: #fff; box-shadow: 0 0 0 4px rgba(122,35,29,.12); }
        .fddr-tlh strong { display: block; font-size: .78rem; }
        .fddr-tlh span { display: block; color: #6B6862; font-size: .7rem; margin-top: .15rem; }
        .fddr-tlh li.todo strong { color: #9A968F; }
        @media (max-width: 575.98px) {
            .fddr-tlh span { display: none; }
        }
    </style>

    <div class="fdd">

        <!-- Banner -->
        <div class="fdd-banner mb-4">
            <div>
                <div class="eyebrow"><i class="bi bi-heart-pulse-fill"></i> DONATION HISTORY</div>
                <h1>Donation History</h1>
                <p>View your past donations and the lives you've helped.</p>
            </div>
            <div class="d-flex gap-2">
                <div class="fdd-banner-stat">
                    <div class="n">{{ count($history) }}</div>
                    <div class="l">Donations</div>
                </div>
                <div class="fdd-banner-stat">
                    <div class="n">{{ $totalUnits }}</div>
                    <div class="l">Units Given</div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="fdd-panel mb-3">
            <div class="row g-2">
                <div class="col-md-6">
                    <div class="fdd-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="fddDonSearch" placeholder="Search by name, hospital, location...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="fdd-select" id="fddDonYear">
                        <option value="all">All Years</option>
                        @foreach ($years as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="fdd-select" id="fddDonStatus">
                        <option value="all">All Status</option>
                        @foreach ($statuses as $s)
                            <option value="{{ $s }}">{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div id="fddDonList">
            @foreach ($history as $row)
                <div class="fdd-don-card"
                     data-year="{{ $row['year'] }}"
                     data-status="{{ $row['status'] }}"
                     data-search="{{ strtolower($row['drive'].' '.$row['org'].' '.$row['city']) }}">
                    <div class="fdd-don-icon"><i class="bi bi-droplet-fill"></i></div>
                    <div class="fdd-don-body">
                        <div class="name">{{ $row['drive'] }} <span class="fdd-tag">{{ $row['type'] }}</span></div>
                        <div class="meta">{{ $row['org'] }} &middot; {{ $row['city'] }} &middot; Donation ID: {{ $row['id'] }}</div>
                    </div>
                    <div class="fdd-don-side">
                        <div class="fdd-don-date">
                            {{ $row['date'] }}<br>
                            <span class="fdd-status {{ $statusMeta[$row['status']]['class'] }}">
                                <i class="bi {{ $statusMeta[$row['status']]['icon'] }}"></i> {{ $row['status'] }}
                            </span>
                        </div>
                        <a href="#" class="fdd-btn-outline-sm" data-view-donation data-index="{{ $loop->index }}">View</a>
                    </div>
                </div>
            @endforeach
        </div>

        <p id="fddDonEmpty" class="text-secondary text-center py-4" style="display:none;">
            No donations match your search or filters.
        </p>

    </div>

    <!-- Donation details modal (opens from "View") -->
    <div class="modal fade fdd-modal" id="fddDonModal" tabindex="-1" aria-hidden="true" role="dialog" aria-labelledby="fddDonTitle">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">

                <div class="modal-header">
                    <p class="modal-title" id="fddDonTitle"><i class="bi bi-heart-pulse-fill" style="color:#A6322F;"></i> Donation Details</p>
                    <button type="button" class="btn-close" data-fdd-close aria-label="Close"></button>
                </div>

                <div class="modal-body">

                    <div class="fddr-head">
                        <div class="icon"><i class="bi bi-droplet-fill"></i></div>
                        <div class="body">
                            <div class="id" data-d="drive"></div>
                            <div class="sub">Donation #<span data-d="id"></span> &middot; Donated on <span data-d="date"></span></div>
                        </div>
                        <span class="fdd-status" id="fddDonStatusBadge"></span>
                    </div>

                    <div class="row g-3 align-items-stretch">
                        <div class="col-md-7">
                            <div class="fddr-block h-100">
                                <div class="fddr-block-title"><i class="bi bi-droplet"></i> Donation details</div>
                                <div class="fddr-row"><span class="k">Blood type</span><span class="v"><span class="fddr-tag" data-d="type"></span></span></div>
                                <div class="fddr-row"><span class="k">Donation type</span><span class="v" data-d="donation_type"></span></div>
                                <div class="fddr-row"><span class="k">Units donated</span><span class="v"><span data-d="units"></span> unit(s)</span></div>
                                <div class="fddr-row"><span class="k">Volume</span><span class="v" data-d="volume"></span></div>
                                <div class="fddr-row"><span class="k">Batch / Reference No.</span><span class="v" data-d="batch"></span></div>
                                <div class="fddr-row"><span class="k">Next eligible date</span><span class="v" data-d="next_eligible"></span></div>
                                <div class="fddr-row"><span class="k">Certificate</span><span class="v"><i class="bi bi-paperclip"></i> <span data-d="certificate"></span></span></div>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <div class="fddr-block h-100">
                                <div class="fddr-block-title"><i class="bi bi-hospital"></i> Donated at</div>
                                <div class="fddr-facility mb-2">
                                    <div class="fic"><i class="bi bi-hospital"></i></div>
                                    <div>
                                        <div class="name" data-d="org"></div>
                                        <div class="meta"><i class="bi bi-geo-alt"></i> <span data-d="city"></span></div>
                                    </div>
                                </div>
                                <div class="fddr-row"><span class="k">Address</span><span class="v" data-d="address"></span></div>
                                <div class="fddr-row"><span class="k">Coordinator</span><span class="v" data-d="coordinator"></span></div>
                                <div class="fddr-row"><span class="k">Phone</span><span class="v" data-d="phone"></span></div>
                                <div class="fddr-row"><span class="k">Email</span><span class="v" data-d="email"></span></div>
                            </div>
                        </div>
                    </div>

                    <div class="fddr-block mt-3">
                        <div class="fddr-block-title"><i class="bi bi-signpost-split"></i> Progress</div>
                        <ul class="fddr-tlh" id="fddDonTimeline"></ul>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="fdd-btn-secondary" data-fdd-close>Close</button>
                    <a href="#" class="fdd-btn-primary" id="fddDonCertBtn"><i class="bi bi-download"></i> Download certificate</a>
                </div>

            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const history = @json($history);
            const statusMeta = @json($statusMeta);

            /* ---------- Search + filters ---------- */
            const search = document.getElementById('fddDonSearch');
            const yearSel = document.getElementById('fddDonYear');
            const statusSel = document.getElementById('fddDonStatus');
            const cards = Array.from(document.querySelectorAll('#fddDonList .fdd-don-card'));
            const emptyMsg = document.getElementById('fddDonEmpty');

            function applyFilters() {
                const q = search.value.trim().toLowerCase();
                const year = yearSel.value;
                const status = statusSel.value;
                let visible = 0;

                cards.forEach((card) => {
                    const matchesQ = !q || card.dataset.search.includes(q);
                    const matchesYear = year === 'all' || card.dataset.year === year;
                    const matchesStatus = status === 'all' || card.dataset.status === status;
                    const show = matchesQ && matchesYear && matchesStatus;
                    card.style.display = show ? '' : 'none';
                    if (show) visible++;
                });

                emptyMsg.style.display = visible === 0 ? 'block' : 'none';
            }

            search.addEventListener('input', applyFilters);
            yearSel.addEventListener('change', applyFilters);
            statusSel.addEventListener('change', applyFilters);

            /* ================= Donation details modal ================= */
            const modalEl = document.getElementById('fddDonModal');
            document.body.appendChild(modalEl); // avoids stacking-context problems inside the layout

            const steps = [
                ['Donation received', 'Recorded and prepared for screening.'],
                ['Screening completed', 'Checked for safety before it enters the blood bank.'],
                ['Added to blood bank stock', 'Ready to be used for a future patient.'],
            ];
            // Which step is done / current for each status.
            const progress = {
                'Processing': ['done', 'current', 'todo'],
                'Completed':  ['done', 'done', 'done'],
                'Cancelled':  ['done', 'todo', 'todo'],
            };

            function openModal() {
                modalEl.classList.add('show');
                modalEl.style.display = 'block';
                modalEl.removeAttribute('aria-hidden');
                document.body.classList.add('modal-open');
                const backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show';
                backdrop.id = 'fddDonBackdrop';
                document.body.appendChild(backdrop);
            }

            function closeModal() {
                modalEl.classList.remove('show');
                modalEl.style.display = 'none';
                modalEl.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('modal-open');
                const b = document.getElementById('fddDonBackdrop');
                if (b) b.remove();
            }

            function openDetails(i) {
                const d = history[i];
                if (!d) return;

                modalEl.querySelectorAll('[data-d]').forEach((el) => {
                    const key = el.dataset.d;
                    if (key === 'certificate') {
                        el.textContent = d.certificate || 'Not available';
                    } else {
                        el.textContent = d[key] ?? '—';
                    }
                });

                const meta = statusMeta[d.status] || {};
                const statusEl = document.getElementById('fddDonStatusBadge');
                statusEl.className = 'fdd-status ' + (meta.class || '');
                statusEl.innerHTML = '<i class="bi ' + (meta.icon || '') + '"></i> ' + d.status;

                const states = progress[d.status] || ['todo', 'todo', 'todo'];
                document.getElementById('fddDonTimeline').innerHTML = steps.map((s, n) => `
                    <li class="${states[n]}">
                        <span class="dot">${states[n] === 'done' ? '<i class="bi bi-check-lg"></i>' : (n + 1)}</span>
                        <div><strong>${s[0]}</strong><span>${s[1]}</span></div>
                    </li>
                `).join('');

                const call = document.getElementById('fddDonCertBtn');
                if (d.certificate) {
                    call.classList.remove('disabled');
                    call.removeAttribute('aria-disabled');
                    call.innerHTML = '<i class="bi bi-download"></i> Download certificate';
                    // TODO: point this at the real certificate file/route, e.g. route('donations.certificate', $d['id']).
                    call.href = '#';
                } else {
                    call.classList.add('disabled');
                    call.setAttribute('aria-disabled', 'true');
                    call.innerHTML = '<i class="bi bi-download"></i> Not available yet';
                    call.href = '#';
                }

                openModal();
            }

            document.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-view-donation]');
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
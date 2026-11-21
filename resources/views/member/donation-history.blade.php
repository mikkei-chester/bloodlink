<x-layouts.member heading="Donation History" subheading="View your past donations and the lives you've helped">

    @php
        $count = $history->count();
        $maxYear = max(1, $byYear->max() ?? 0);
    @endphp

    <style>
        .dh-year-row { display: flex; align-items: center; gap: .65rem; padding: .28rem 0; font-size: .86rem; }
        .dh-year-row .yr { width: 40px; font-weight: 700; }
        .dh-year-track { flex: 1; height: 9px; background: var(--bl-track); border-radius: 4px; overflow: hidden; }
        .dh-year-fill { height: 100%; min-width: 2px; background: #A6322F; border-radius: 0 4px 4px 0; }
        .dh-year-row .n { width: 28px; text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; }
        .dh-item { cursor: pointer; border-radius: 10px; padding-left: .5rem; padding-right: .5rem; }
        .dh-item:hover { background: var(--bl-hover); }

        /* On a desktop-sized window the page fits one screen; a long list scrolls inside its panel. */
        @media (min-width: 992px) and (min-height: 640px) {
            .dh-page { height: calc(100vh - 4rem); display: flex; flex-direction: column; }
            .dh-main { flex: 1; min-height: 0; }
            .dh-main > [class*="col-"] { display: flex; flex-direction: column; min-height: 0; height: 100%; }
            .dh-list-panel { flex: 1; min-height: 0; display: flex; flex-direction: column; }
            .dh-list { flex: 1; min-height: 0; overflow-y: auto; }
        }
    </style>

    <div class="ob dh-page">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Donate</div>
                <h1>Donation history</h1>
                <p class="ob-head-sub">Every donation a blood bank has recorded for you, at a drive or for a blood request.</p>
            </div>
            <a href="{{ route('ui.findDonationDrive') }}" class="ob-btn ob-btn-primary"><i class="ph ph-calendar-heart"></i> Find a drive</a>
        </div>

        @include('member.partials.ui')

        <!-- Summary -->
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#FBE3E1; color:#A6322F;"><i class="ph ph-drop"></i></span>
                    <div>
                        <div class="ob-kpi-label">Donations</div>
                        <div class="ob-kpi-value">{{ number_format($count) }}</div>
                        <div class="ob-kpi-caption">{{ (int) ($byKind['Donation drive'] ?? 0) }} at drives &middot; {{ (int) ($byKind['Blood request'] ?? 0) }} for requests @if (($byKind['At a facility'] ?? 0) > 0) &middot; {{ (int) $byKind['At a facility'] }} at a facility @endif</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:var(--bl-neutral); color:var(--bl-text-2);"><i class="ph ph-package"></i></span>
                    <div>
                        <div class="ob-kpi-label">Bags given</div>
                        <div class="ob-kpi-value">{{ number_format($totalUnits) }}</div>
                        <div class="ob-kpi-caption">Across all your donations</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:var(--bl-crimson-tint); color:var(--bl-crimson-accent);"><i class="ph ph-users"></i></span>
                    <div>
                        <div class="ob-kpi-label">People helped</div>
                        <div class="ob-kpi-value">{{ $count > 0 ? 'Up to ' . number_format($count * 3) : '0' }}</div>
                        <div class="ob-kpi-caption">One donation can help up to 3 people</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="ph ph-calendar-check"></i></span>
                    <div>
                        <div class="ob-kpi-label">You can donate again</div>
                        @if (! $nextEligible)
                            <div class="ob-kpi-value" style="font-size:1.2rem; line-height:1.6;">Any time</div>
                            <div class="ob-kpi-caption">No donation on record yet</div>
                        @elseif ($nextEligible['ready'])
                            <div class="ob-kpi-value" style="font-size:1.2rem; line-height:1.6;">Now</div>
                            <div class="ob-kpi-caption">It has been over {{ config('blood.donation_interval_months') }} months</div>
                        @else
                            <div class="ob-kpi-value" style="font-size:1.2rem; line-height:1.6;">{{ $nextEligible['date'] }}</div>
                            <div class="ob-kpi-caption">In {{ $nextEligible['days'] }} day{{ $nextEligible['days'] === 1 ? '' : 's' }}, {{ config('blood.donation_interval_months') }} months after your last</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 dh-main">
            <!-- The list -->
            <div class="col-lg-8">
                <div class="ob-panel dh-list-panel">
                    <div class="mb-toolbar mb-2">
                        <input type="search" id="dhSearch" class="ob-input form-control search" placeholder="Search by drive, organization or city..." aria-label="Search donations">
                        <select class="ob-input form-select" id="dhYear" style="width:auto;" aria-label="Year">
                            <option value="all">All years</option>
                            @foreach ($years as $y)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="dh-list" id="dhList">
                        @foreach ($history as $row)
                            <div class="mb-row dh-item" data-year="{{ $row['year'] }}" data-search="{{ strtolower($row['drive'] . ' ' . $row['org'] . ' ' . $row['city']) }}"
                                 data-index="{{ $loop->index }}" tabindex="0" role="button" aria-label="{{ $row['drive'] }}, {{ $row['date'] }}. Open details.">
                                <span class="mb-bt-lg">{{ $row['type'] }}</span>
                                <div class="me-auto" style="min-width:0;">
                                    <div class="mb-row-title">{{ $row['drive'] }}</div>
                                    <div class="mb-meta mt-1">
                                        <span><i class="ph ph-buildings"></i> {{ $row['org'] }}</span>
                                        <span><i class="ph ph-map-pin"></i> {{ $row['city'] }}</span>
                                        <span><i class="ph ph-hash"></i>{{ $row['id'] }}</span>
                                    </div>
                                </div>
                                <div class="text-end" style="flex-shrink:0;">
                                    <div style="font-weight:700; font-size:.88rem;">{{ $row['date'] }}</div>
                                    <div class="ob-muted">{{ $row['units'] }} bag{{ $row['units'] === 1 ? '' : 's' }}</div>
                                </div>
                                <i class="ph ph-caret-right ob-muted" aria-hidden="true"></i>
                            </div>
                        @endforeach

                        @if ($count === 0)
                            <div class="mb-empty">
                                <i class="ph ph-drop"></i>
                                <div class="t">No donations recorded yet</div>
                                <div class="mb-3">A donation appears here once the blood bank logs it, usually on the day.</div>
                                <a href="{{ route('ui.findDonationDrive') }}" class="ob-btn ob-btn-primary">Find a donation drive</a>
                            </div>
                        @endif

                        <div class="mb-empty" id="dhEmpty" style="display:none;">
                            <i class="ph ph-magnifying-glass"></i>
                            <div class="t">No donations match</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- A little analysis -->
            <div class="col-lg-4">
                <div class="ob-panel mb-3">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="ph ph-chart-bar"></i> Units by year</p>
                    </div>
                    @forelse ($byYear as $year => $units)
                        <div class="dh-year-row" title="{{ $year }}: {{ $units }} bag{{ $units === 1 ? '' : 's' }}">
                            <span class="yr">{{ $year }}</span>
                            <div class="dh-year-track"><div class="dh-year-fill" style="width: {{ round($units / $maxYear * 100) }}%;"></div></div>
                            <span class="n">{{ $units }}</span>
                        </div>
                    @empty
                        <p class="ob-muted mb-0">Your yearly totals will build up here.</p>
                    @endforelse
                </div>

                <div class="ob-panel">
                    <p class="ob-panel-title mb-2"><i class="ph ph-identification-card"></i> Your donor card</p>
                    @if ($donorProfile)
                        <div class="mb-kv"><span class="k">Blood type</span><span class="v"><span class="ob-bt">{{ $donorProfile->blood_type }}</span></span></div>
                        <div class="mb-kv"><span class="k">Status</span><span class="v">{{ ['approved' => 'Verified', 'pending' => 'Waiting for review', 'rejected' => 'Not approved'][$donorProfile->verification_status] ?? 'Waiting for review' }}</span></div>
                        <a href="{{ route('donors.show', $donorProfile) }}" class="ob-link d-inline-block mt-2">View my donor card</a>
                    @else
                        <p class="ob-muted">You do not have a donor card yet. One is created for you the first time a blood bank logs your donation, or you can submit one now.</p>
                        <a href="{{ route('donors.create') }}" class="ob-btn ob-btn-sm">Become a donor</a>
                    @endif
                </div>
            </div>
        </div>

    </div>

    <!-- Donation details -->
    <button type="button" id="dhModalTrigger" data-bs-toggle="modal" data-bs-target="#dhModal" hidden></button>
    <div class="modal fade mb-modal" id="dhModal" tabindex="-1" aria-labelledby="dhModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="dhModalTitle"><i class="ph ph-drop"></i> Donation <span data-d="id"></span></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="mb-bt-lg" data-d="type"></span>
                        <div>
                            <div style="font-weight:700;" data-d="drive"></div>
                            <div class="ob-muted">Donated on <span data-d="date"></span></div>
                        </div>
                    </div>
                    <div class="mb-kv"><span class="k">Bags donated</span><span class="v" data-d="units"></span></div>
                    <div class="mb-kv"><span class="k">Given at</span><span class="v" data-d="kind"></span></div>
                    <div class="mb-kv"><span class="k">Blood bank</span><span class="v" data-d="org"></span></div>
                    <div class="mb-kv"><span class="k">City</span><span class="v" data-d="city"></span></div>
                    <div class="mb-kv"><span class="k">Address</span><span class="v" data-d="address"></span></div>
                    <div class="mb-kv"><span class="k">Phone</span><span class="v" data-d="phone"></span></div>
                </div>
                <div class="modal-footer">
                    <a href="#" class="ob-btn ob-btn-primary" id="dhCertificate" target="_blank" rel="noopener"><i class="ph ph-medal"></i> Certificate</a>
                    <button type="button" class="ob-btn" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            const history = @json($history);

            /* ---------- Search + year filter ---------- */
            const search = document.getElementById('dhSearch');
            const yearSel = document.getElementById('dhYear');
            const rows = Array.from(document.querySelectorAll('#dhList .dh-item'));
            const emptyMsg = document.getElementById('dhEmpty');

            function applyFilters() {
                const q = search.value.trim().toLowerCase();
                let visible = 0;

                rows.forEach((row) => {
                    const show = (!q || row.dataset.search.includes(q)) && (yearSel.value === 'all' || row.dataset.year === yearSel.value);
                    row.style.display = show ? '' : 'none';
                    if (show) visible++;
                });

                emptyMsg.style.display = rows.length > 0 && visible === 0 ? '' : 'none';
            }

            search.addEventListener('input', applyFilters);
            yearSel.addEventListener('change', applyFilters);

            /* ---------- Details pop-up ---------- */
            const modalEl = document.getElementById('dhModal');
            document.body.appendChild(modalEl); // keeps it above the page layout
            const trigger = document.getElementById('dhModalTrigger');

            function openDetails(i) {
                const d = history[i];
                if (!d) return;
                modalEl.querySelectorAll('[data-d]').forEach((el) => { el.textContent = d[el.dataset.d] ?? '—'; });
                document.getElementById('dhCertificate').href = d.certificate;
                trigger.click();
            }

            rows.forEach((row) => {
                row.addEventListener('click', () => openDetails(parseInt(row.dataset.index, 10)));
                row.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openDetails(parseInt(row.dataset.index, 10)); }
                });
            });
        })();
    </script>
    @endpush
</x-layouts.member>

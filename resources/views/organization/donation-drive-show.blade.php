<x-landingPage.orgSidebar heading="Drive Details" subheading="Full details for this donation drive, with donations recorded as they come in">

    @php
        $statusMeta = [
            'upcoming'  => ['label' => 'Upcoming',  'badge' => 'fdo-badge-upcoming'],
            'ongoing'   => ['label' => 'Ongoing',   'badge' => 'fdo-badge-ok'],
            'completed' => ['label' => 'Completed', 'badge' => 'fdo-badge-done'],
            'cancelled' => ['label' => 'Cancelled', 'badge' => 'fdo-badge-out'],
        ];
        $maxByType = max(1, $byType->max() ?? 0);
        $meta = $statusMeta[$drive->status ?? 'upcoming'] ?? ['label' => 'Upcoming', 'badge' => 'fdo-badge-upcoming'];
    @endphp

    <style>
        .fdo { color: #1C1C1E; }

        /* ===== Banner ===== */
        .fdo-banner { position: relative; overflow: hidden; background: linear-gradient(120deg, #7A231D 0%, #8E2A23 60%, #7A231D 100%); border-radius: 20px; padding: 2.25rem 2.5rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap; }
        .fdo-banner::before { content: ''; position: absolute; right: -70px; top: -70px; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.07); }
        .fdo-banner::after { content: ''; position: absolute; right: 90px; bottom: -110px; width: 180px; height: 180px; border-radius: 50%; background: rgba(255,255,255,.05); }
        .fdo-back-link { color: rgba(255,255,255,.78); font-size: .8rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: .35rem; margin-bottom: .6rem; position: relative; z-index: 1; }
        .fdo-back-link:hover { color: #fff; }
        .fdo-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .78rem; letter-spacing: .06em; text-transform: uppercase; display: flex; align-items: center; gap: .4rem; position: relative; z-index: 1; }
        .fdo-banner h1 { color: #fff; font-weight: 800; font-size: 1.85rem; margin: .3rem 0 .5rem; letter-spacing: -0.015em; position: relative; z-index: 1; display: flex; align-items: center; gap: .65rem; flex-wrap: wrap; }
        .fdo-banner p { color: rgba(255,255,255,.78); font-size: .88rem; margin: 0; max-width: 34rem; position: relative; z-index: 1; }
        .fdo-banner-meta { display: flex; flex-wrap: wrap; gap: .2rem 1.1rem; margin-top: .6rem; position: relative; z-index: 1; }
        .fdo-banner-meta span { color: rgba(255,255,255,.85); font-size: .82rem; display: inline-flex; align-items: center; gap: .4rem; }

        /* ===== KPI cards ===== */
        .fdo-kpi { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.15rem 1.25rem; height: 100%; display: flex; align-items: flex-start; gap: .9rem; transition: box-shadow .15s ease, transform .15s ease; position: relative; overflow: hidden; }
        .fdo-kpi:hover { box-shadow: 0 10px 24px rgba(28,28,30,.07); transform: translateY(-2px); }
        .fdo-kpi .ic { width: 46px; height: 46px; border-radius: 12px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; color: #fff; }
        .fdo-kpi .num { font-weight: 800; font-size: 1.5rem; line-height: 1.1; letter-spacing: -0.01em; }
        .fdo-kpi .lbl { font-weight: 700; font-size: .82rem; }
        .fdo-kpi .sub { color: #9A968F; font-size: .74rem; margin-top: .1rem; }

        /* ===== Panels ===== */
        .fdo-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.35rem 1.5rem; }
        .fdo-panel-title { font-weight: 700; font-size: .95rem; display: flex; align-items: center; gap: .45rem; margin-bottom: 1rem; }
        .fdo-panel-title i { color: #A6322F; }
        .fdo-panel-sub { color: #9A968F; font-size: .76rem; font-weight: 500; }

        /* ===== Blood type breakdown rows ===== */
        .fdo-stock-row { display: flex; align-items: center; gap: .8rem; padding: .6rem 0; border-bottom: 1px solid #F5F2EF; }
        .fdo-stock-row:last-child { border-bottom: 0; }
        .fdo-stock-bt { width: 44px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; height: 32px; border-radius: 8px; background: linear-gradient(135deg, #C85A54, #A6322F); color: #fff; font-weight: 800; font-size: .8rem; }
        .fdo-stock-bar { flex: 1; height: 9px; background: #F1EDE9; border-radius: 999px; overflow: hidden; min-width: 60px; }
        .fdo-stock-bar .fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #C85A54, #A6322F); transition: width .4s ease; }
        .fdo-stock-num { width: 30px; text-align: right; font-weight: 800; font-size: .88rem; flex-shrink: 0; }

        /* ===== Buttons / inputs ===== */
        .fdo-btn-primary { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .6rem 1.2rem; font-weight: 700; font-size: .85rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; }
        .fdo-input, .fdo-select { border: 1px solid #E4E1DC; border-radius: 10px; font-size: .88rem; padding: .6rem .85rem; }
        .fdo-input:focus, .fdo-select:focus { border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.12); }
        .fdo-label { font-size: .72rem; font-weight: 700; color: #4A4744; margin-bottom: .3rem; }
        .fdo-log-form { background: #FAF8F6; border: 1px solid #F1EDE9; border-radius: 12px; padding: 1rem 1.1rem; }

        /* ===== Badges ===== */
        .fdo-badge { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; }
        .fdo-badge-upcoming { background: #FEF3D6; color: #92700F; }
        .fdo-badge-ok { background: #DFF3E6; color: #2F7B4C; }
        .fdo-badge-done { background: #E7E9EC; color: #4A4744; }
        .fdo-badge-out { background: #FBE3E1; color: #A6322F; }
        .fdo-badge-attended { background: #DFF3E6; color: #2F7B4C; }
        .fdo-badge-noshow { background: #FBE3E1; color: #A6322F; }

        /* ===== Table ===== */
        .fdo-table-wrap { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; overflow: hidden; }
        .fdo-table { width: 100%; margin-bottom: 0; font-size: .88rem; }
        .fdo-table thead th { background: #FAF8F6; color: #9A968F; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; padding: .8rem 1rem; border-bottom: 1px solid #F1EDE9; white-space: nowrap; }
        .fdo-table tbody td { padding: .8rem 1rem; border-bottom: 1px solid #F5F2EF; vertical-align: middle; }
        .fdo-table tbody tr:last-child td { border-bottom: 0; }
        .fdo-table tbody tr:hover { background: #FAF8F6; }

        /* ===== Alerts ===== */
        .fdo-alert { border-radius: 12px; padding: .85rem 1.1rem; font-size: .88rem; font-weight: 600; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .55rem; }
        .fdo-alert-success { background: #DFF3E6; color: #2F7B4C; }
        .fdo-alert-danger { background: #FBE3E1; color: #A6322F; }

        /* ===== Design-mode badge ===== */
        .fdo-mock-tag { display: inline-flex; align-items: center; gap: .4rem; background: #FEF3D6; color: #92700F; font-size: .72rem; font-weight: 700; padding: .35rem .75rem; border-radius: 999px; margin-bottom: 1rem; }

        @media (max-width: 575.98px) {
            .fdo-banner { padding: 1.75rem 1.5rem; }
        }
    </style>

    <div class="fdo">

        <!-- ===== Page banner ===== -->
        <div class="fdo-banner">
            <div>
                <a href="{{ route('organization.drives.reports') }}" class="fdo-back-link"><i class="bi bi-arrow-left"></i> Back to Reports</a>
                <div class="eyebrow"><i class="bi bi-calendar-heart"></i> Blood Bank &middot; Drive Details</div>
                <h1>{{ $drive->title }} <span class="fdo-badge {{ $meta['badge'] }}">{{ $meta['label'] }}</span></h1>
                <p>{{ $drive->description }}</p>
                <div class="fdo-banner-meta">
                    <span><i class="bi bi-geo-alt"></i> {{ $drive->city }}</span>
                    <span><i class="bi bi-calendar3"></i> {{ $drive->date->format('M j, Y') }}</span>
                    <span><i class="bi bi-clock"></i> {{ $drive->timeRange() }}</span>
                </div>
            </div>
            <div style="position: relative; z-index: 1;">
                <form method="POST" action="{{ route('organization.drives.status', $drive) }}" class="d-inline">
                    @csrf
                    <label class="fdo-label" style="color: rgba(255,255,255,.78); margin-bottom: .4rem;">Update Status</label>
                    <div class="d-flex gap-2 align-items-center">
                        <select name="status" class="fdo-select form-select" style="width: auto; background: rgba(255,255,255,.95);">
                            <option value="upcoming" {{ $drive->status === 'upcoming' ? 'selected' : '' }}>Upcoming</option>
                            <option value="ongoing" {{ $drive->status === 'ongoing' ? 'selected' : '' }}>Ongoing</option>
                            <option value="completed" {{ $drive->status === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ $drive->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                        <button type="submit" class="fdo-btn-white" style="white-space: nowrap;"><i class="bi bi-check-lg"></i> Update</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('organization.drives.destroy', $drive) }}" class="d-inline mt-3" onsubmit="return confirm('Delete this drive? This cannot be undone. Drives with donations or sign-ups cannot be deleted.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-light" style="font-size: .8rem; padding: .4rem .8rem;"><i class="bi bi-trash"></i> Delete Drive</button>
                </form>
            </div>
        </div>

        @if (session('success'))
            <div class="fdo-alert fdo-alert-success"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="fdo-alert fdo-alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="fdo-alert fdo-alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- ===== KPI cards ===== -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="fdo-kpi">
                    <div class="ic" style="background: linear-gradient(135deg,#6FBF8B,#2F7B4C);"><i class="bi bi-droplet-half"></i></div>
                    <div>
                        <div class="num">{{ $stats['unitsCollected'] }}</div>
                        <div class="lbl">Units Collected</div>
                        <div class="sub">from attended donors</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="fdo-kpi">
                    <div class="ic" style="background: linear-gradient(135deg,#5B8DD9,#2C5FA3);"><i class="bi bi-person-check-fill"></i></div>
                    <div>
                        <div class="num">{{ $stats['donorsAttended'] }}</div>
                        <div class="lbl">Donors Attended</div>
                        <div class="sub">confirmed on-site</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="fdo-kpi">
                    <div class="ic" style="background: linear-gradient(135deg,#E8B23A,#C98A0F);"><i class="bi bi-person-dash-fill"></i></div>
                    <div>
                        <div class="num">{{ $stats['noShows'] }}</div>
                        <div class="lbl">No-Shows</div>
                        <div class="sub">signed up or logged, didn't attend</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="fdo-kpi">
                    <div class="ic" style="background: linear-gradient(135deg,#C85A54,#A6322F);"><i class="bi bi-journal-text"></i></div>
                    <div>
                        <div class="num">{{ $stats['totalLogged'] }}</div>
                        <div class="lbl">Total Logged</div>
                        <div class="sub">all entries recorded</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== Breakdown + Record form ===== -->
        <div class="row g-4 mb-4">

            <!-- Units by blood type -->
            <div class="col-lg-7">
                <div class="fdo-panel h-100">
                    <p class="fdo-panel-title mb-3"><i class="bi bi-bar-chart-fill"></i> Units Collected by Blood Type</p>

                    @foreach ($bloodTypes as $type)
                        @php $units = (int) ($byType[$type] ?? 0); $pct = round($units / $maxByType * 100); @endphp
                        <div class="fdo-stock-row">
                            <span class="fdo-stock-bt">{{ $type }}</span>
                            <div class="fdo-stock-bar"><div class="fill" style="width: {{ $pct }}%;"></div></div>
                            <span class="fdo-stock-num">{{ $units }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Record a donation -->
            <div class="col-lg-5">
                <div class="fdo-panel h-100">
                    <p class="fdo-panel-title"><i class="bi bi-plus-circle"></i> Record Donation <span class="fdo-panel-sub ms-1">— logged to this drive</span></p>

                    <form method="POST" action="{{ route('organization.drives.log', $drive) }}" id="logDonationForm">
                        @csrf
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="fdo-label">Blood Type</label>
                                <select name="blood_type" class="fdo-select form-select" required>
                                    @foreach ($bloodTypes as $type)
                                        <option value="{{ $type }}">{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="fdo-label">Units Donated</label>
                                <input type="number" name="units_donated" min="1" value="1" class="fdo-input form-control" required>
                            </div>
                        </div>
                        <div class="mb-3 position-relative">
                            <label class="fdo-label">Donor (optional — leave blank for walk-in)</label>
                            <input type="text" id="donorSearchInput" class="fdo-input form-control" placeholder="Search by name or email..." autocomplete="off">
                            <input type="hidden" name="donor_id" id="donorIdField">
                            <div id="donorResults" class="list-group position-absolute w-100" style="z-index: 10; display:none;"></div>
                            <div id="donorSelected" class="small text-success mt-1" style="display:none;"></div>
                        </div>
                        <div class="mb-3">
                            <label class="fdo-label">Walk-in name (optional — only if they have no account)</label>
                            <input type="text" name="walk_in_name" class="fdo-input form-control" placeholder="e.g. Maria Santos">
                            <div class="form-text" style="font-size:.74rem;">Leave this blank if you selected a donor above.</div>
                        </div>
                        <div class="mb-3">
                            <label class="fdo-label">Attendance</label>
                            <select name="attended" class="fdo-select form-select">
                                <option value="1">Attended — donation completed</option>
                                <option value="0">No-show — registered but did not attend</option>
                            </select>
                        </div>
                        <button type="submit" class="fdo-btn-primary w-100 justify-content-center"><i class="bi bi-plus-lg"></i> Log Donation</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ===== Sign-ups ===== -->
        <div class="fdo-table-wrap mb-4">
            <div class="d-flex align-items-center justify-content-between px-3 pt-3 pb-2">
                <p class="fdo-panel-title mb-0"><i class="bi bi-person-lines-fill"></i> Signed Up <span class="fdo-panel-sub ms-1">— members expecting to donate</span></p>
                <span class="fdo-panel-sub">{{ $signups->count() }}{{ $drive->max_signups ? ' of ' . $drive->max_signups . ' places' : ' signed up' }}</span>
            </div>
            <div class="table-responsive">
                <table class="fdo-table">
                    <thead>
                        <tr>
                            <th class="ps-3">Member</th>
                            <th>Blood Type</th>
                            <th>Signed Up</th>
                            <th>Status</th>
                            <th class="pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($signups as $signup)
                            @php $cardType = $signup->user?->donorProfile?->blood_type; @endphp
                            <tr>
                                <td class="ps-3">{{ $signup->user->name ?? 'Deleted account' }}</td>
                                <td>
                                    @if ($cardType)
                                        <span class="fdo-stock-bt" style="width:38px;height:30px;font-size:.75rem;">{{ $cardType }}</span>
                                    @else
                                        <span class="text-secondary small">No donor card yet</span>
                                    @endif
                                </td>
                                <td class="text-secondary small">{{ $signup->updated_at->toDisplay()->format('M j, g:i A') }}</td>
                                <td>
                                    @if ($signup->outcome === 'attended')
                                        <span class="fdo-badge fdo-badge-attended"><i class="bi bi-check-circle-fill"></i> Attended</span>
                                    @elseif ($signup->outcome === 'no_show')
                                        <span class="fdo-badge fdo-badge-noshow"><i class="bi bi-x-circle-fill"></i> No-show</span>
                                    @else
                                        <span class="fdo-badge fdo-badge-upcoming"><i class="bi bi-hourglass-split"></i> Expected</span>
                                    @endif
                                </td>
                                <td class="pe-3">
                                    @if ($signup->outcome === 'signed_up' && $signup->user && $drive->status !== 'cancelled')
                                        <button type="button" class="btn btn-sm btn-link p-0 fw-bold js-log-signup" style="color:#7A231D; text-decoration:none;"
                                                data-donor-id="{{ $signup->user->id }}"
                                                data-donor-name="{{ $signup->user->name }}"
                                                data-blood-type="{{ $cardType }}">
                                            <i class="bi bi-plus-circle"></i> Log donation
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary py-4">No one has signed up for this drive yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ===== Recorded donations table ===== -->
        <div class="fdo-table-wrap">
            <div class="table-responsive">
                <table class="fdo-table">
                    <thead>
                        <tr>
                            <th class="ps-3">Donor</th>
                            <th>Blood Type</th>
                            <th>Units</th>
                            <th>Attendance</th>
                            <th>Logged At</th>
                            <th class="pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($donations as $donation)
                            <tr>
                                <td class="ps-3">
                                    @if ($donation->donor)
                                        {{ $donation->donor->name }}
                                    @elseif ($donation->walk_in_name)
                                        {{ $donation->walk_in_name }} <span class="text-secondary small">(walk-in)</span>
                                    @else
                                        <span class="text-secondary">Walk-in</span>
                                    @endif
                                </td>
                                <td><span class="fdo-stock-bt" style="width:38px;height:30px;font-size:.75rem;">{{ $donation->blood_type }}</span></td>
                                <td>{{ $donation->units_donated }}</td>
                                <td>
                                    @if ($donation->attended)
                                        <span class="fdo-badge fdo-badge-attended"><i class="bi bi-check-circle-fill"></i> Attended</span>
                                    @else
                                        <span class="fdo-badge fdo-badge-noshow"><i class="bi bi-x-circle-fill"></i> No-show</span>
                                    @endif
                                </td>
                                <td class="text-secondary small">{{ $donation->created_at->toDisplay()->format('M j, g:i A') }}</td>
                                <td class="pe-3">
                                    <form method="POST" action="{{ route('organization.drives.donations.destroy', [$drive, $donation]) }}" class="d-inline" onsubmit="return confirm('Remove this donation record? Stock will be adjusted if it was attended.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Delete donation"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-secondary py-4">No donations recorded for this drive yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>


@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('donorSearchInput');
        const hiddenField = document.getElementById('donorIdField');
        const results = document.getElementById('donorResults');
        const selectedLabel = document.getElementById('donorSelected');
        let debounce;

        input.addEventListener('input', function () {
            hiddenField.value = ''; // typing again clears any previous selection
            selectedLabel.style.display = 'none';
            clearTimeout(debounce);

            const q = input.value.trim();
            if (q.length < 2) {
                results.style.display = 'none';
                return;
            }

            debounce = setTimeout(() => {
                fetch(`{{ route('organization.donors.search') }}?q=${encodeURIComponent(q)}`)
                    .then(res => res.json())
                    .then(donors => {
                        results.innerHTML = '';
                        if (donors.length === 0) {
                            results.style.display = 'none';
                            return;
                        }
                        donors.forEach(donor => {
                            const item = document.createElement('button');
                            item.type = 'button';
                            item.className = 'list-group-item list-group-item-action';
                            item.textContent = `${donor.name} — ${donor.email}`;
                            item.addEventListener('click', () => {
                                hiddenField.value = donor.id;
                                input.value = donor.name;
                                selectedLabel.textContent = `Selected: ${donor.name}`;
                                selectedLabel.style.display = 'block';
                                results.style.display = 'none';
                            });
                            results.appendChild(item);
                        });
                        results.style.display = 'block';
                    });
            }, 300);
        });

        // "Log donation" on a sign-up fills the form above with that member.
        document.querySelectorAll('.js-log-signup').forEach((btn) => {
            btn.addEventListener('click', () => {
                hiddenField.value = btn.dataset.donorId;
                input.value = btn.dataset.donorName;
                selectedLabel.textContent = `Selected: ${btn.dataset.donorName}`;
                selectedLabel.style.display = 'block';

                const typeSelect = document.querySelector('#logDonationForm select[name="blood_type"]');
                if (btn.dataset.bloodType) {
                    typeSelect.value = btn.dataset.bloodType;
                }

                document.getElementById('logDonationForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });

        // Close the dropdown if clicking elsewhere
        document.addEventListener('click', (e) => {
            if (!results.contains(e.target) && e.target !== input) {
                results.style.display = 'none';
            }
        });
    });
</script>
@endpush

</x-landingPage.orgSidebar>

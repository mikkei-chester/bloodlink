<x-landingPage.orgSidebar heading="Donation Drive Reports" subheading="Overview of all implemented blood donation drives and their outcomes">


    @php
        $statusMeta = [
            'upcoming'  => ['label' => 'Upcoming',  'badge' => 'fdo-badge-upcoming'],
            'ongoing'   => ['label' => 'Ongoing',   'badge' => 'fdo-badge-ok'],
            'completed' => ['label' => 'Completed', 'badge' => 'fdo-badge-done'],
            'cancelled' => ['label' => 'Cancelled', 'badge' => 'fdo-badge-out'],
        ];

        $drives = collect([
            (object) [
                'id' => 1,
                'title' => 'Fiesta Week Blood Drive',
                'city' => 'Municipal Plaza, Butuan City',
                'date' => \Carbon\Carbon::now()->subDays(14),
                'status' => 'completed',
                'donors_attended' => 96,
                'units_collected' => 104,
            ],
            (object) [
                'id' => 2,
                'title' => 'University Week Donation Drive',
                'city' => 'State University Gymnasium',
                'date' => \Carbon\Carbon::now()->subDays(1),
                'status' => 'ongoing',
                'donors_attended' => 74,
                'units_collected' => 68,
            ],
            (object) [
                'id' => 3,
                'title' => 'Community Blood Drive — Barangay San Vicente',
                'city' => 'Barangay Covered Court, San Vicente',
                'date' => \Carbon\Carbon::now()->addDays(2),
                'status' => 'upcoming',
                'donors_attended' => 0,
                'units_collected' => 0,
            ],
            (object) [
                'id' => 4,
                'title' => 'Corporate Partners Blood Drive',
                'city' => 'Skyline Business Center, Lobby A',
                'date' => \Carbon\Carbon::now()->subDays(30),
                'status' => 'completed',
                'donors_attended' => 58,
                'units_collected' => 60,
            ],
            (object) [
                'id' => 5,
                'title' => 'Rainy Season Emergency Drive',
                'city' => 'City Hall Grounds',
                'date' => \Carbon\Carbon::now()->subDays(3),
                'status' => 'cancelled',
                'donors_attended' => 6,
                'units_collected' => 4,
            ],
            (object) [
                'id' => 6,
                'title' => 'World Blood Donor Day Drive',
                'city' => 'City Health Office Grounds',
                'date' => \Carbon\Carbon::now()->subDays(60),
                'status' => 'completed',
                'donors_attended' => 142,
                'units_collected' => 150,
            ],
        ]);

        $completed = $drives->where('status', 'completed');

        $stats = [
            'totalDrives'      => $drives->count(),
            'unitsCollected'   => $drives->sum('units_collected'),
            'donorsReached'    => $drives->sum('donors_attended'),
            'avgUnitsPerDrive' => $completed->count() > 0 ? round($completed->avg('units_collected')) : 0,
        ];
    @endphp

    <style>
        .fdo { color: #1C1C1E; }

        /* ===== Banner ===== */
        .fdo-banner { position: relative; overflow: hidden; background: linear-gradient(120deg, #7A231D 0%, #8E2A23 60%, #7A231D 100%); border-radius: 20px; padding: 2.25rem 2.5rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap; }
        .fdo-banner::before { content: ''; position: absolute; right: -70px; top: -70px; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.07); }
        .fdo-banner::after { content: ''; position: absolute; right: 90px; bottom: -110px; width: 180px; height: 180px; border-radius: 50%; background: rgba(255,255,255,.05); }
        .fdo-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .78rem; letter-spacing: .06em; text-transform: uppercase; display: flex; align-items: center; gap: .4rem; position: relative; z-index: 1; }
        .fdo-banner h1 { color: #fff; font-weight: 800; font-size: 2rem; margin: .3rem 0 .5rem; letter-spacing: -0.015em; position: relative; z-index: 1; }
        .fdo-banner p { color: rgba(255,255,255,.78); font-size: .88rem; margin: 0; max-width: 34rem; position: relative; z-index: 1; }
        .fdo-banner-actions { display: flex; gap: .6rem; position: relative; z-index: 1; }
        .fdo-btn-ghost { background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25); color: #fff; border-radius: 10px; padding: .65rem 1.2rem; font-weight: 700; font-size: .84rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; }
        .fdo-banner-actions .fdo-btn-ghost:hover { background: rgba(255,255,255,.24); color: #fff; }
        .fdo-btn-white { background: #fff; border: 0; color: #7A231D; border-radius: 10px; padding: .65rem 1.2rem; font-weight: 700; font-size: .84rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; }
        .fdo-btn-white:hover { background: #FDEDEF; color: #7A231D; }

        /* ===== KPI cards ===== */
        .fdo-kpi { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.15rem 1.25rem; height: 100%; display: flex; align-items: flex-start; gap: .9rem; transition: box-shadow .15s ease, transform .15s ease; position: relative; overflow: hidden; }
        .fdo-kpi:hover { box-shadow: 0 10px 24px rgba(28,28,30,.07); transform: translateY(-2px); }
        .fdo-kpi .ic { width: 46px; height: 46px; border-radius: 12px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; color: #fff; }
        .fdo-kpi .num { font-weight: 800; font-size: 1.5rem; line-height: 1.1; letter-spacing: -0.01em; }
        .fdo-kpi .lbl { font-weight: 700; font-size: .82rem; }
        .fdo-kpi .sub { color: #9A968F; font-size: .74rem; margin-top: .1rem; }

        /* ===== Panels / filters ===== */
        .fdo-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.35rem 1.5rem; }
        .fdo-panel-title { font-weight: 700; font-size: .95rem; display: flex; align-items: center; gap: .45rem; margin-bottom: 1rem; }
        .fdo-panel-title i { color: #A6322F; }
        .fdo-panel-sub { color: #9A968F; font-size: .76rem; font-weight: 500; }
        .fdo-select, .fdo-input { border: 1px solid #E4E1DC; border-radius: 10px; font-size: .85rem; padding: .5rem .8rem; }
        .fdo-select:focus, .fdo-input:focus { border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.12); }

        /* ===== Badges ===== */
        .fdo-badge { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; }
        .fdo-badge-upcoming { background: #FEF3D6; color: #92700F; }
        .fdo-badge-ok { background: #DFF3E6; color: #2F7B4C; }
        .fdo-badge-done { background: #E7E9EC; color: #4A4744; }
        .fdo-badge-out { background: #FBE3E1; color: #A6322F; }

        /* ===== Table ===== */
        .fdo-table-wrap { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; overflow: hidden; }
        .fdo-table { width: 100%; margin-bottom: 0; font-size: .88rem; }
        .fdo-table thead th { background: #FAF8F6; color: #9A968F; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; padding: .8rem 1rem; border-bottom: 1px solid #F1EDE9; white-space: nowrap; }
        .fdo-table tbody td { padding: .8rem 1rem; border-bottom: 1px solid #F5F2EF; vertical-align: middle; }
        .fdo-table tbody tr:last-child td { border-bottom: 0; }
        .fdo-table tbody tr { transition: background .12s ease; }
        .fdo-table tbody tr:hover { background: #FAF8F6; }
        .fdo-drive-name { font-weight: 700; font-size: .86rem; }
        .fdo-drive-city { color: #9A968F; font-size: .74rem; }

        /* ===== View details / record button ===== */
        .fdo-btn-view { border: 1px solid #7A231D; color: #7A231D; background: #fff; border-radius: 8px; font-size: .78rem; font-weight: 700; padding: .45rem 1rem; white-space: nowrap; text-decoration: none; display: inline-flex; align-items: center; gap: .4rem; }
        .fdo-btn-view:hover { background: #7A231D; color: #fff; }

        /* ===== Design-mode badge ===== */
        .fdo-mock-tag { display: inline-flex; align-items: center; gap: .4rem; background: #FEF3D6; color: #92700F; font-size: .72rem; font-weight: 700; padding: .35rem .75rem; border-radius: 999px; margin-bottom: 1rem; }

        @media (max-width: 575.98px) {
            .fdo-banner { padding: 1.75rem 1.5rem; }
        }
    </style>

    <div class="fdo">

        <span class="fdo-mock-tag"><i class="bi bi-eye"></i> Design preview — sample data, no backend connected yet</span>

        <!-- ===== Page banner ===== -->
        <div class="fdo-banner">
            <div>
                <div class="eyebrow"><i class="bi bi-clipboard-data"></i> Blood Bank &middot; Reports &middot; {{ now()->format('l, F j') }}</div>
                <h1>Donation Drive Reports</h1>
                <p>All drives your organization has posted, with outcomes as they're recorded — open any drive to view full details or log donations.</p>
            </div>
            <div class="fdo-banner-actions">
                <a href="#" class="fdo-btn-white" onclick="return false;"><i class="bi bi-download"></i> Export</a>
            </div>
        </div>

        <!-- ===== KPI cards ===== -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="fdo-kpi">
                    <div class="ic" style="background: linear-gradient(135deg,#C85A54,#A6322F);"><i class="bi bi-calendar-heart"></i></div>
                    <div>
                        <div class="num">{{ $stats['totalDrives'] }}</div>
                        <div class="lbl">Total Drives</div>
                        <div class="sub">all statuses</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="fdo-kpi">
                    <div class="ic" style="background: linear-gradient(135deg,#6FBF8B,#2F7B4C);"><i class="bi bi-droplet-half"></i></div>
                    <div>
                        <div class="num">{{ $stats['unitsCollected'] }}</div>
                        <div class="lbl">Units Collected</div>
                        <div class="sub">recorded so far</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="fdo-kpi">
                    <div class="ic" style="background: linear-gradient(135deg,#5B8DD9,#2C5FA3);"><i class="bi bi-people-fill"></i></div>
                    <div>
                        <div class="num">{{ $stats['donorsReached'] }}</div>
                        <div class="lbl">Donors Reached</div>
                        <div class="sub">attended across drives</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="fdo-kpi">
                    <div class="ic" style="background: linear-gradient(135deg,#E8B23A,#C98A0F);"><i class="bi bi-graph-up-arrow"></i></div>
                    <div>
                        <div class="num">{{ $stats['avgUnitsPerDrive'] }}</div>
                        <div class="lbl">Avg. Units / Drive</div>
                        <div class="sub">completed drives</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== Filters ===== -->
        <div class="fdo-panel mb-3">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="fdo-label d-block mb-1" style="font-size:.72rem;font-weight:700;color:#4A4744;">Status</label>
                    <select class="fdo-select form-select" onchange="return false;">
                        <option>All statuses</option>
                        <option>Upcoming</option>
                        <option>Ongoing</option>
                        <option>Completed</option>
                        <option>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="fdo-label d-block mb-1" style="font-size:.72rem;font-weight:700;color:#4A4744;">Search</label>
                    <input type="text" class="fdo-input form-control" placeholder="Search by drive title or city">
                </div>
                <div class="col-md-4">
                    <label class="fdo-label d-block mb-1" style="font-size:.72rem;font-weight:700;color:#4A4744;">Date Range</label>
                    <input type="text" class="fdo-input form-control" placeholder="e.g. Jan 1 – Jan 31">
                </div>
            </div>
        </div>

        <!-- ===== Drives table ===== -->
        <div class="fdo-table-wrap">
            <div class="table-responsive">
                <table class="fdo-table">
                    <thead>
                        <tr>
                            <th class="ps-3">Drive</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Donors Attended</th>
                            <th>Units Collected</th>
                            <th class="pe-3 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($drives as $drive)
                            @php $meta = $statusMeta[$drive->status] ?? ['label' => ucfirst($drive->status), 'badge' => 'fdo-badge-upcoming']; @endphp
                            <tr>
                                <td class="ps-3">
                                    <div class="fdo-drive-name">{{ $drive->title }}</div>
                                    <div class="fdo-drive-city"><i class="bi bi-geo-alt"></i> {{ $drive->city }}</div>
                                </td>
                                <td class="small text-secondary">{{ $drive->date->format('M j, Y') }}</td>
                                <td><span class="fdo-badge {{ $meta['badge'] }}">{{ $meta['label'] }}</span></td>
                                <td>{{ $drive->donors_attended }}</td>
                                <td>{{ $drive->units_collected }}</td>
                                <td class="pe-3 text-end">
                                    <a href="{{route('organization.drives.show')}}" class="fdo-btn-view"><i class="bi bi-clipboard-check"></i> View Details / Record</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-secondary py-4">No donation drives have been posted yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</x-landingPage.orgSidebar>
<x-landingPage.orgSidebar heading="Donation Drive Reports" subheading="Overview of all implemented blood donation drives and their outcomes">

    @php
        $statusMeta = [
            'upcoming' => ['Upcoming', 'ob-badge-amber'],
            'ongoing' => ['Ongoing', 'ob-badge-green'],
            'completed' => ['Completed', 'ob-badge-grey'],
            'cancelled' => ['Cancelled', 'ob-badge-red'],
        ];
        $isFiltered = request()->anyFilled(['status', 'search', 'from', 'to']);
    @endphp

    <style>
        .dr-toolbar { display: flex; gap: .5rem; flex-wrap: wrap; align-items: flex-end; margin-bottom: .9rem; }
        .dr-toolbar .search { flex: 1 1 220px; }
        .dr-toolbar label { display: block; }
        .dr-num { font-variant-numeric: tabular-nums; }
    </style>

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">{{ $org->org_name }} &middot; Reports</div>
                <h1>Donation drive reports</h1>
                <p class="ob-head-sub">Every drive you have posted and what it collected{{ $isFiltered ? ', for the filters below' : '' }}.</p>
            </div>
            <button type="button" class="ob-btn" disabled title="Coming soon" style="opacity:.55; cursor:not-allowed;"><i class="bi bi-download"></i> Export (coming soon)</button>
        </div>

        @include('organization.partials.ui')

        <!-- KPI tiles -->
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#FBE3E1; color:#A6322F;"><i class="bi bi-calendar-heart"></i></span>
                    <div>
                        <div class="ob-kpi-label">Drives</div>
                        <div class="ob-kpi-value">{{ number_format($stats['totalDrives']) }}</div>
                        <div class="ob-kpi-caption">{{ $isFiltered ? 'Matching the filters' : 'All statuses' }}</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="bi bi-droplet-fill"></i></span>
                    <div>
                        <div class="ob-kpi-label">Units collected</div>
                        <div class="ob-kpi-value">{{ number_format($stats['unitsCollected']) }}</div>
                        <div class="ob-kpi-caption">From donors who attended</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCE9F7; color:#2C6BA6;"><i class="bi bi-people-fill"></i></span>
                    <div>
                        <div class="ob-kpi-label">Donors attended</div>
                        <div class="ob-kpi-value">{{ number_format($stats['donorsReached']) }}</div>
                        <div class="ob-kpi-caption">Across these drives</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#FCF3D9; color:#8C5D00;"><i class="bi bi-graph-up-arrow"></i></span>
                    <div>
                        <div class="ob-kpi-label">Average per drive</div>
                        <div class="ob-kpi-value">{{ number_format($stats['avgUnitsPerDrive']) }}</div>
                        <div class="ob-kpi-caption">Units, completed drives only</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ob-panel">

            <!-- Filters -->
            <form method="GET" action="{{ route('organization.drives.reports') }}" class="dr-toolbar">
                <div class="search">
                    <label class="ob-label" for="drSearch">Search</label>
                    <input type="search" id="drSearch" name="search" class="ob-input form-control" value="{{ request('search') }}" placeholder="Drive title or city">
                </div>
                <div>
                    <label class="ob-label" for="drStatus">Status</label>
                    <select id="drStatus" name="status" class="ob-input form-select">
                        <option value="">All statuses</option>
                        @foreach ($statusMeta as $value => [$label])
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="ob-label" for="drFrom">From</label>
                    <input type="date" id="drFrom" name="from" class="ob-input form-control" value="{{ request('from') }}">
                </div>
                <div>
                    <label class="ob-label" for="drTo">To</label>
                    <input type="date" id="drTo" name="to" class="ob-input form-control" value="{{ request('to') }}">
                </div>
                <button type="submit" class="ob-btn ob-btn-primary"><i class="bi bi-funnel"></i> Filter</button>
                @if ($isFiltered)
                    <a href="{{ route('organization.drives.reports') }}" class="ob-btn">Clear</a>
                @endif
            </form>

            <!-- Drives -->
            <div class="table-responsive">
                <table class="ob-table">
                    <thead>
                        <tr>
                            <th>Drive</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th class="text-end">Donors attended</th>
                            <th class="text-end">Units collected</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($drives as $drive)
                            @php [$statusLabel, $statusClass] = $statusMeta[$drive->status] ?? [ucfirst($drive->status), 'ob-badge-amber']; @endphp
                            <tr>
                                <td>
                                    <div style="font-weight:700;">{{ $drive->title }}</div>
                                    <div class="ob-muted"><i class="bi bi-geo-alt"></i> {{ $drive->city }}</div>
                                </td>
                                <td>{{ $drive->date->format('M j, Y') }}</td>
                                <td><span class="ob-badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                                <td class="text-end dr-num">{{ (int) $drive->donors_attended }}</td>
                                <td class="text-end dr-num">{{ (int) $drive->units_collected }}</td>
                                <td class="text-end">
                                    <a href="{{ route('organization.drives.show', $drive->id) }}" class="ob-btn ob-btn-sm">View details</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center ob-muted py-4">{{ $isFiltered ? 'No donation drives match these filters.' : 'No donation drives have been posted yet.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</x-landingPage.orgSidebar>

<x-landingPage.orgSidebar heading="Organization Dashboard" subheading="Manage requests, stock, and donation drives">

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <!-- Stat cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-hourglass-split fs-4 text-warning"></i>
                <div class="stat-number">{{ $stats['pendingRequests'] }}</div>
                <div class="stat-label">Awaiting Priority</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-droplet-half fs-4 text-primary"></i>
                <div class="stat-number">{{ $stats['totalStock'] }}</div>
                <div class="stat-label">Total Stock (units)</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-megaphone fs-4 text-success"></i>
                <div class="stat-number">{{ $stats['upcomingDrives'] }}</div>
                <div class="stat-label">Upcoming Drives</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-check-circle-fill fs-4 text-success"></i>
                <div class="stat-number">{{ $stats['donationsThisWeek'] }}</div>
                <div class="stat-label">Donations This Week</div>
            </div>
        </div>
    </div>

    <!-- ============ REQUESTS ============ -->
    <div id="requests" class="mb-5">
        <p class="section-title">Blood Requests Targeting You</p>
        <div class="card p-0">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr class="text-secondary small text-uppercase">
                        <th class="ps-3">Requester</th>
                        <th>Blood Type</th>
                        <th>Units</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <th class="pe-3">Confirm</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $req)
                        <tr>
                            <td class="ps-3">{{ $req->requester->name ?? '—' }}</td>
                            <td>{{ $req->blood_type_needed }}</td>
                            <td>{{ $req->units_needed }}</td>
                            <td><span class="badge-status badge-pending">{{ ucfirst(str_replace('_', ' ', $req->status)) }}</span></td>
                            <td>
                                @if ($req->priority_confirmed)
                                    <span class="badge-status badge-success">{{ ucfirst($req->confirmed_urgency) }} (confirmed)</span>
                                @else
                                    <span class="badge-status badge-medium">{{ ucfirst($req->urgency) }} (initial)</span>
                                @endif
                            </td>
                            <td class="pe-3">
                                <form method="POST" action="{{ route('organization.requests.priority', $req) }}" class="d-flex gap-2">
                                    @csrf
                                    <select name="confirmed_urgency" class="form-select form-select-sm" style="width:auto;">
                                        <option value="low" {{ $req->confirmed_urgency === 'low' ? 'selected' : '' }}>Low</option>
                                        <option value="medium" {{ $req->confirmed_urgency === 'medium' ? 'selected' : '' }}>Medium</option>
                                        <option value="critical" {{ $req->confirmed_urgency === 'critical' ? 'selected' : '' }}>Critical</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-brand">Confirm</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary text-center py-4">No requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-2">{{ $requests->links() }}</div>
    </div>

    <!-- ============ STOCK ============ -->
    <div id="stock" class="mb-5">
        <p class="section-title">Blood Stock</p>
        <div class="row g-3">
            @foreach ($bloodTypes as $type)
                <div class="col-6 col-md-3">
                    <div class="card p-3">
                        <div class="fw-bold mb-2">{{ $type }}</div>
                        <form method="POST" action="{{ route('organization.stock.update') }}" class="d-flex gap-2">
                            @csrf
                            <input type="hidden" name="blood_type" value="{{ $type }}">
                            <input type="number" name="units_available" min="0"
                                   value="{{ $stock[$type]->units_available ?? 0 }}"
                                   class="form-control form-control-sm">
                            <button type="submit" class="btn btn-sm btn-brand">Save</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- ============ DRIVES ============ -->
    <div id="drives" class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="section-title mb-0">Donation Drives</p>
            <button type="button" class="btn btn-sm btn-brand" data-bs-toggle="collapse" data-bs-target="#newDriveForm">
                + New Drive
            </button>
        </div>

        <div id="newDriveForm" class="collapse mb-4">
            <div class="card p-3">
                <form method="POST" action="{{ route('organization.drives.store') }}">
                    @csrf
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Title</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">City</label>
                            <input type="text" name="city" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Description</label>
                        <textarea name="description" class="form-control"></textarea>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Date</label>
                            <input type="date" name="date" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Start Time</label>
                            <input type="time" name="start_time" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">End Time</label>
                            <input type="time" name="end_time" class="form-control">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-brand">Post Drive</button>
                </form>
            </div>
        </div>

        @forelse ($drives as $drive)
            <div class="card p-3 mb-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="fw-bold">{{ $drive->title }}</div>
                        <div class="text-secondary small">
                            {{ $drive->city }} &middot; {{ $drive->date->format('M j, Y') }}
                            @if ($drive->start_time) &middot; {{ $drive->start_time }}–{{ $drive->end_time }} @endif
                        </div>
                        @if ($drive->description)
                            <p class="small mt-2 mb-0">{{ $drive->description }}</p>
                        @endif
                    </div>
                    <span class="badge-status badge-success">{{ $drive->drive_donations_count }} donations</span>
                </div>

                <hr>

                <div class="small fw-semibold mb-2">Log a Donation</div>
                <form method="POST" action="{{ route('organization.drives.log', $drive) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-3">
                        <label class="form-label small">Blood Type</label>
                        <select name="blood_type" class="form-select form-select-sm" required>
                            @foreach ($bloodTypes as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Units</label>
                        <input type="number" name="units_donated" min="1" value="1" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-3 position-relative donor-search-wrap">
                        <label class="form-label small">Donor (optional)</label>
                        <input type="text" class="form-control form-control-sm donor-search-input" placeholder="Search name or email — leave blank for walk-in" autocomplete="off">
                        <input type="hidden" name="donor_id" class="donor-id-hidden">
                        <div class="donor-search-results list-group position-absolute w-100 d-none" style="z-index:50; max-height:180px; overflow-y:auto;"></div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-check mt-4">
                            <input type="hidden" name="attended" value="0">
                            <input type="checkbox" name="attended" value="1" checked class="form-check-input" id="attended{{ $drive->id }}">
                            <label class="form-check-label small" for="attended{{ $drive->id }}">Attended</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-sm btn-brand w-100">Log</button>
                    </div>
                </form>
            </div>
        @empty
            <p class="text-secondary small">No drives posted yet.</p>
        @endforelse
    </div>


<script>
document.querySelectorAll('.donor-search-wrap').forEach(wrap => {
    const input = wrap.querySelector('.donor-search-input');
    const hidden = wrap.querySelector('.donor-id-hidden');
    const results = wrap.querySelector('.donor-search-results');
    let debounce;

    input.addEventListener('input', () => {
        hidden.value = ''; // clear selection when they type again
        clearTimeout(debounce);
        const q = input.value.trim();
        if (q.length < 2) { results.classList.add('d-none'); return; }

        debounce = setTimeout(() => {
            fetch(`{{ route('organization.donors.search') }}?q=${encodeURIComponent(q)}`)
                .then(r => r.json())
                .then(data => {
                    results.innerHTML = '';
                    if (!data.length) {
                        results.classList.add('d-none');
                        return;
                    }
                    data.forEach(donor => {
                        const item = document.createElement('button');
                        item.type = 'button';
                        item.className = 'list-group-item list-group-item-action small';
                        item.textContent = `${donor.name} (${donor.email})`;
                        item.addEventListener('click', () => {
                            input.value = donor.name;
                            hidden.value = donor.id;
                            results.classList.add('d-none');
                        });
                        results.appendChild(item);
                    });
                    results.classList.remove('d-none');
                });
        }, 250);
    });

    document.addEventListener('click', (e) => {
        if (!wrap.contains(e.target)) results.classList.add('d-none');
    });
});
</script>

</x-landingPage.orgSidebar>
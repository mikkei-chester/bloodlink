<x-landingPage.adminSidebar heading="Donor Verification" subheading="Review submitted blood donor cards">

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form method="GET" class="card p-3 mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label mb-1">Search</label>
                <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Name or email...">
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Blood Type</label>
                <select name="blood_type" class="form-select">
                    <option value="">All</option>
                    @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $type)
                        <option value="{{ $type }}" {{ request('blood_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    <option value="unverified" {{ request('status') === 'unverified' ? 'selected' : '' }}>Unverified</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100">Filter</button>
            </div>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="section-title mb-0">Donors</p>
        <span class="badge-status badge-pending">{{ $pendingCount }} pending</span>
    </div>

    @forelse ($donors as $donor)
        <div class="list-item d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <div class="list-item-icon">{{ $donor->blood_type }}</div>
                <div>
                    <p class="fw-semibold mb-1">{{ $donor->user->name }}</p>
                    <p class="text-secondary small mb-0">
                        {{ $donor->user->email }}
                        @if ($donor->id_document_path)
                            &middot; <a href="{{ Storage::url($donor->id_document_path) }}" target="_blank">view card</a>
                        @endif
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if ($donor->verification_status === 'pending')
                    <form method="POST" action="{{ route('admin.donors.approve', $donor) }}">
                        @csrf
                        <button class="btn btn-success btn-sm">Approve</button>
                    </form>
                    <form method="POST" action="{{ route('admin.donors.reject', $donor) }}">
                        @csrf
                        <button class="btn btn-outline-danger btn-sm">Reject</button>
                    </form>
                @elseif ($donor->verification_status === 'approved')
                    <span class="badge-status badge-success">Verified</span>
                @elseif ($donor->verification_status === 'rejected')
                    <span class="badge-status badge-urgent">Rejected</span>
                @else
                    <span class="badge-status badge-medium">Unverified</span>
                @endif
            </div>
        </div>
    @empty
        <p class="text-secondary">No donors match your filters.</p>
    @endforelse

    <div class="mt-3">{{ $donors->links() }}</div>

</x-landingPage.adminSidebar>
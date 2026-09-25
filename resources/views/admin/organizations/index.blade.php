<x-landingPage.adminSidebar heading="Organizations" subheading="Verification queue and platform stats">

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-hourglass-split fs-4 text-warning"></i>
                <div class="stat-number">{{ $stats['pending'] }}</div>
                <div class="stat-label">Pending</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-patch-check-fill fs-4 text-primary"></i>
                <div class="stat-number">{{ $stats['approved'] }}</div>
                <div class="stat-label">Verified</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-droplet-fill fs-4 text-danger"></i>
                <div class="stat-number">{{ $stats['total_requests'] }}</div>
                <div class="stat-label">Total Requests</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-file-earmark-text fs-4 text-secondary"></i>
                <div class="stat-number">{{ $stats['awaiting_priority'] }}</div>
                <div class="stat-label">Awaiting Priority Review</div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="section-title mb-0">Verification Queue</p>
        <span class="badge-status badge-pending">{{ $stats['pending'] }} pending</span>
    </div>

    <div class="d-flex flex-column gap-2">
        @forelse ($organizations as $org)
            <div class="list-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="list-item-icon"><i class="bi bi-building"></i></div>
                    <div>
                        <p class="fw-semibold mb-1">{{ $org->org_name }}</p>
                        <p class="text-secondary small mb-0 text-capitalize">
                            {{ str_replace('_', ' ', $org->org_type) }}
                            &middot; Submitted by {{ $org->user->name }}
                            &middot; {{ $org->created_at->diffForHumans() }}
                            &middot; <a href="{{ Storage::url($org->document_path) }}" target="_blank">view document</a>
                        </p>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    @if ($org->verification_status === 'pending')
                        <form method="POST" action="{{ route('admin.organizations.approve', $org) }}">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm">Approve</button>
                        </form>
                        <form method="POST" action="{{ route('admin.organizations.reject', $org) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                        </form>
                    @elseif ($org->verification_status === 'approved')
                        <span class="badge-status badge-success">Approved</span>
                    @else
                        <span class="badge-status badge-urgent">Rejected</span>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-secondary">No organizations have registered yet.</p>
        @endforelse
    </div>

</x-landingPage.adminSidebar>   
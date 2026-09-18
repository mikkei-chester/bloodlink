<x-app-layout>
    <div class="container py-4">
        <h1 class="h3 mb-4">Organization Status</h1>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="card shadow-sm" style="max-width: 520px;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h2 class="h5 mb-1">{{ $organization->org_name }}</h2>
                        <p class="text-muted small text-capitalize mb-0">{{ str_replace('_', ' ', $organization->org_type) }}</p>
                    </div>

                    @if ($organization->verification_status === 'approved')
                        <span class="badge" style="background-color:#0E7C7B;">Verified</span>
                    @elseif ($organization->verification_status === 'rejected')
                        <span class="badge text-bg-danger">Rejected</span>
                    @else
                        <span class="badge text-bg-warning">Pending review</span>
                    @endif
                </div>

                @if ($organization->verification_status === 'pending')
                    <p class="text-muted small mb-0">Your submission is awaiting admin review. This usually doesn't take long — check back here for updates.</p>
                @elseif ($organization->verification_status === 'approved')
                    <p class="text-muted small mb-0">You're verified. Requesters can now target your organization directly, and your posts will show the Verified badge.</p>
                @else
                    <p class="text-muted small mb-0">Your submission was not approved. Contact support if you believe this was a mistake.</p>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
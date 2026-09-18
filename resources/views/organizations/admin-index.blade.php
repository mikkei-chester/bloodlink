<x-app-layout>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Organization Verification Queue</h1>
            <span class="badge text-bg-warning">
                {{ $organizations->where('verification_status', 'pending')->count() }} pending
            </span>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="d-flex flex-column gap-2">
            @forelse ($organizations as $org)
                <div class="card shadow-sm">
                    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <p class="fw-semibold mb-1">{{ $org->org_name }}</p>
                            <p class="text-muted small mb-0 text-capitalize">
                                {{ str_replace('_', ' ', $org->org_type) }}
                                &middot; Submitted by {{ $org->user->name }}
                                &middot; {{ $org->created_at->diffForHumans() }}
                                &middot; <a href="{{ Storage::url($org->document_path) }}" target="_blank">view document</a>
                            </p>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            @if ($org->verification_status === 'pending')
                                <form method="POST" action="{{ route('organizations.approve', $org) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('organizations.reject', $org) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                                </form>
                            @elseif ($org->verification_status === 'approved')
                                <span class="badge" style="background-color:#0E7C7B;">Approved</span>
                            @else
                                <span class="badge text-bg-danger">Rejected</span>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-muted">No organizations have registered yet.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
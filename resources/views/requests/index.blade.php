<x-app-layout>
    <div class="container py-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Open Blood Requests</h1>
            <a href="{{ route('requests.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Post a request
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="row g-3">
            @forelse ($requests as $request)
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                @if ($request->urgency === 'critical')
                                    <span class="badge text-bg-danger">Critical</span>
                                @elseif ($request->urgency === 'medium')
                                    <span class="badge text-bg-warning">Medium</span>
                                @else
                                    <span class="badge text-bg-secondary">Low</span>
                                @endif

                                @if ($request->organization)
                                    <span class="badge" style="background-color:#0E7C7B;">Verified org</span>
                                @else
                                    <span class="text-muted small">Individual request</span>
                                @endif
                            </div>

                            <h2 class="h4">{{ $request->blood_type_needed }} needed</h2>
                            <p class="text-muted small mb-3">
                                {{ $request->hospital_location }} &middot; {{ $request->city }} &middot; {{ $request->units_needed }} unit(s)
                            </p>

                            <a href="{{ route('requests.show', $request) }}" class="btn btn-outline-primary w-100">
                                View details
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <p class="text-muted">No open requests right now. Check back soon, or be the first to post one.</p>
                </div>
            @endforelse
        </div>

    </div>
</x-app-layout>
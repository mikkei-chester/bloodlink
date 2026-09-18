<x-layouts.sidebar heading="My Requests" subheading="View and manage all the blood requests you've posted">

    @php
        $requests = [
            ['id' => 'REQ-2026-1234-1234', 'org' => 'Rivera Hospital', 'city' => 'Panabo, Davao', 'needBy' => 'Aug 24, 2026', 'status' => 'Pending'],
            ['id' => 'REQ-2026-1234-1235', 'org' => 'Rivera Hospital', 'city' => 'Panabo, Davao', 'needBy' => 'Aug 24, 2026', 'status' => 'Awaiting Stock'],
            ['id' => 'REQ-2026-1234-1236', 'org' => 'Red Cross Chapter', 'city' => 'Davao City', 'needBy' => 'Aug 20, 2026', 'status' => 'Fulfilled'],
        ];
        $statusClass = ['Pending' => 'badge-pending', 'Awaiting Stock' => 'badge-medium', 'Fulfilled' => 'badge-success'];
    @endphp

    <div class="row g-4">
        <div class="col-lg-8">
            @foreach ($requests as $req)
                <div class="list-item d-flex align-items-center gap-3">
                    <div class="list-item-icon"><i class="bi bi-droplet-fill"></i></div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold">Request #{{ $req['id'] }}</div>
                        <div class="text-secondary small">{{ $req['org'] }} &middot; {{ $req['city'] }} &middot; Need by {{ $req['needBy'] }}</div>
                    </div>
                    <span class="badge-status {{ $statusClass[$req['status']] }}">{{ $req['status'] }}</span>
                    <a href="#" class="btn btn-outline-primary btn-sm">View</a>
                </div>
            @endforeach
        </div>

        <div class="col-lg-4">
            <div class="card p-3">
                <p class="section-title">Request Summary</p>
                <div class="d-flex justify-content-between small mb-2"><span>Total Requests</span><strong>{{ count($requests) }}</strong></div>
                <div class="d-flex justify-content-between small mb-2"><span>Pending</span><strong>1</strong></div>
                <div class="d-flex justify-content-between small mb-2"><span>Awaiting Stock</span><strong>1</strong></div>
                <div class="d-flex justify-content-between small mb-0"><span>Fulfilled</span><strong>1</strong></div>
            </div>
        </div>
    </div>
</x-layouts.sidebar>
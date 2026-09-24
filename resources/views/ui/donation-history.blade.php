<x-landingPage.sidebar heading="Donation History" subheading="View your past donations and the lives you've helped">

    @php
        $history = [
            ['name' => 'Rene Baterbonia', 'org' => 'Rivera Hospital', 'city' => 'Panabo, Davao', 'date' => 'Aug 19, 2026', 'id' => 'DON-2026-1234-1223'],
            ['name' => 'Rene Baterbonia', 'org' => 'Rivera Hospital', 'city' => 'Panabo, Davao', 'date' => 'Aug 19, 2026', 'id' => 'DON-2026-1234-1223'],
            ['name' => 'Rene Baterbonia', 'org' => 'Rivera Hospital', 'city' => 'Panabo, Davao', 'date' => 'Aug 19, 2026', 'id' => 'DON-2026-1234-1223'],
        ];
    @endphp

    <div class="card p-3 mb-3">
        <div class="row g-2">
            <div class="col-md-6">
                <input type="text" class="form-control" placeholder="Search by name, hospital, location...">
            </div>
            <div class="col-md-3">
                <select class="form-select"><option>All Years</option></select>
            </div>
            <div class="col-md-3">
                <select class="form-select"><option>All Status</option></select>
            </div>
        </div>
    </div>

    @foreach ($history as $row)
        <div class="list-item d-flex align-items-center gap-3">
            <div class="list-item-icon"><i class="bi bi-droplet-fill"></i></div>
            <div class="flex-grow-1">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="fw-semibold">{{ $row['name'] }}</span>
                    <span class="badge-status badge-urgent">Urgent</span>
                </div>
                <div class="text-secondary small">{{ $row['org'] }} &middot; {{ $row['city'] }} &middot; Donation ID: {{ $row['id'] }}</div>
            </div>
            <div class="text-end">
                <div class="text-secondary small mb-1">{{ $row['date'] }}</div>
                <span class="badge-status badge-success">Completed</span>
            </div>
        </div>
    @endforeach
</x-landingPage.sidebar>
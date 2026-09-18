<x-layouts.sidebar heading="Make a Donation" subheading="Choose a donation drive and help save a life">

    @php
        $drives = [
            ['org' => 'Rivera Hospital', 'city' => 'Panabo, Davao', 'date' => 'Aug 24, 2026', 'distance' => '7.8km'],
            ['org' => 'Barangay Health Center', 'city' => 'Davao City', 'date' => 'Aug 28, 2026', 'distance' => '12.1km'],
            ['org' => 'Red Cross Chapter', 'city' => 'Panabo, Davao', 'date' => 'Sep 2, 2026', 'distance' => '5.2km'],
        ];
    @endphp

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card p-3 mb-3">
                <div class="row g-2 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label mb-1">Search</label>
                        <input type="text" class="form-control" placeholder="Search by facility, location...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label mb-1">City</label>
                        <select class="form-select">
                            <option>All locations</option>
                            <option>Panabo, Davao</option>
                            <option>Davao City</option>
                        </select>
                    </div>
                </div>
            </div>

            <p class="section-title">Upcoming drives</p>

            @foreach ($drives as $drive)
                <div class="list-item d-flex align-items-center gap-3">
                    <div class="list-item-icon"><i class="bi bi-droplet-fill"></i></div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold">{{ $drive['org'] }}</div>
                        <div class="text-secondary small">{{ $drive['city'] }} &middot; {{ $drive['date'] }} &middot; {{ $drive['distance'] }} away</div>
                    </div>
                    <a href="#" class="btn btn-outline-primary btn-sm">View Details</a>
                </div>
            @endforeach
        </div>

        <div class="col-lg-4">
            <div class="card p-3 mb-3">
                <p class="section-title"><i class="bi bi-heart-pulse text-primary"></i> Your Eligibility</p>
                <p class="small mb-2"><i class="bi bi-check-circle-fill text-success"></i> Aged 17–65 years old</p>
                <p class="small mb-2"><i class="bi bi-check-circle-fill text-success"></i> Weigh at least 50kg</p>
                <p class="small mb-0"><i class="bi bi-check-circle-fill text-success"></i> In good health</p>
            </div>
            <div class="card p-3" style="background:#FBE1E0; border:none;">
                <p class="fw-semibold text-primary mb-1"><i class="bi bi-heart-fill"></i> Be a Hero</p>
                <p class="small text-secondary mb-0">One blood donation can save up to 3 lives.</p>
            </div>
        </div>
    </div>
</x-layouts.sidebar>
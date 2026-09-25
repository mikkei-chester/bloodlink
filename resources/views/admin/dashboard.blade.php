<x-landingPage.adminSidebar heading="Admin Dashboard" subheading="Platform overview and pending reviews">

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-hourglass-split fs-4 text-warning"></i>
                <div class="stat-number">{{ $stats['pendingOrganizations'] }}</div>
                <div class="stat-label">Pending Orgs</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-person-check fs-4 text-warning"></i>
                <div class="stat-number">{{ $stats['pendingDonors'] }}</div>
                <div class="stat-label">Pending Donors</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-people-fill fs-4 text-primary"></i>
                <div class="stat-number">{{ $stats['totalUsers'] }}</div>
                <div class="stat-label">Total Users</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-check-circle-fill fs-4 text-success"></i>
                <div class="stat-number">{{ $stats['verifiedThisWeek'] }}</div>
                <div class="stat-label">Verified This Week</div>
            </div>
        </div>
    </div>



    <p class="section-title">Analytics</p>
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card p-3">
                <p class="text-secondary small text-uppercase mb-3">Donors by Blood Type</p>
                <canvas id="donorTypeChart" height="200"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card p-3">
                <p class="text-secondary small text-uppercase mb-3">Requests by Status</p>
                <canvas id="requestStatusChart" height="200"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card p-3">
                <p class="text-secondary small text-uppercase mb-3">Organization Verification</p>
                <canvas id="orgStatusChart" height="200"></canvas>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card p-3">
                <p class="text-secondary small text-uppercase mb-3">Aggregate Blood Stock by Type</p>
                <canvas id="stockChart" height="120"></canvas>
            </div>
        </div>
        <div class="col-12">
            <div class="card p-3">
                <p class="text-secondary small text-uppercase mb-3">Requests Posted — Last 6 Months</p>
                <canvas id="trendChart" height="90"></canvas>
            </div>
        </div>
    </div>


    <div class="row g-4">
        <div class="col-lg-6">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <p class="section-title mb-0">Pending Organizations</p>
                <a href="{{ route('admin.organizations.index') }}" class="small">View all &rarr;</a>
            </div>
            @forelse ($pendingOrganizations as $org)
                <div class="list-item d-flex justify-content-between align-items-center">
                    <div>
                        <p class="fw-semibold mb-1">{{ $org->org_name }}</p>
                        <p class="text-secondary small mb-0">{{ $org->user->name }} &middot; {{ $org->created_at->diffForHumans() }}</p>
                    </div>
                    <span class="badge-status badge-pending">Pending</span>
                </div>
            @empty
                <p class="text-secondary small">Nothing pending.</p>
            @endforelse
        </div>

        <div class="col-lg-6">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <p class="section-title mb-0">Pending Donors</p>
                <a href="{{ route('admin.donors.index') }}" class="small">View all &rarr;</a>
            </div>
            @forelse ($pendingDonors as $donor)
                <div class="list-item d-flex justify-content-between align-items-center">
                    <div>
                        <p class="fw-semibold mb-1">{{ $donor->user->name }}</p>
                        <p class="text-secondary small mb-0">{{ $donor->blood_type }} &middot; {{ $donor->created_at->diffForHumans() }}</p>
                    </div>
                    <span class="badge-status badge-pending">Pending</span>
                </div>
            @empty
                <p class="text-secondary small">Nothing pending.</p>
            @endforelse
        </div>
    </div>  




    @push('scripts')
    <script>
        const bloodTypes = @json($charts['bloodTypes']);
        const palette = ['#A6322F','#C06A2C','#2E7D42','#2C6BA6','#7A716F','#1C1C1E','#E0A030','#6f42c1'];

        new Chart(document.getElementById('donorTypeChart'), {
            type: 'doughnut',
            data: {
                labels: bloodTypes,
                datasets: [{ data: @json($charts['donorsByType']), backgroundColor: palette, borderWidth: 0 }]
            },
            options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }, cutout: '60%' }
        });

        new Chart(document.getElementById('requestStatusChart'), {
            type: 'bar',
            data: {
                labels: ['Open', 'Awaiting Stock', 'Fulfilled', 'Expired'],
                datasets: [{
                    data: Object.values(@json($charts['requestsByStatus'])),
                    backgroundColor: ['#A6322F', '#E0A030', '#2E7D42', '#7A716F'],
                    borderRadius: 6, maxBarThickness: 50
                }]
            },
            options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
        });

        new Chart(document.getElementById('orgStatusChart'), {
            type: 'pie',
            data: {
                labels: ['Pending', 'Approved', 'Rejected'],
                datasets: [{ data: Object.values(@json($charts['orgsByStatus'])), backgroundColor: ['#E0A030', '#2E7D42', '#A6322F'], borderWidth: 0 }]
            },
            options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } } }
        });

        new Chart(document.getElementById('stockChart'), {
            type: 'bar',
            data: {
                labels: bloodTypes,
                datasets: [{ data: @json($charts['stockByType']), backgroundColor: '#2C6BA6', borderRadius: 6, maxBarThickness: 40 }]
            },
            options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true } } }
        });

        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: {
                labels: @json($charts['trendLabels']),
                datasets: [{
                    label: 'Requests posted',
                    data: @json($charts['trendData']),
                    borderColor: '#A6322F', backgroundColor: 'rgba(166,50,47,0.08)',
                    fill: true, tension: 0.35, pointRadius: 4, pointBackgroundColor: '#A6322F'
                }]
            },
            options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
        });
    </script>
    @endpush


</x-landingPage.adminSidebar>
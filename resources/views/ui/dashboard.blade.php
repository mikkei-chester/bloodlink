<!-- <x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    {{ __("You're logged in!") }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout> -->
<x-layouts.sidebar :heading="auth()->user()->name ?? 'Donor'" eyebrow="It's good to see you,">

    @php
        // Placeholder data — replace with real queries when wiring up the backend
        $stats = ['total_donations' => 45, 'fulfilled' => 30, 'pending' => 10, 'expired' => 5];
        $donationHistory = [
            ['date' => '02/09/2026', 'location' => 'Polymedic Hospital', 'type' => 'AB+', 'status' => 'Completed'],
            ['date' => '02/09/2026', 'location' => 'Polymedic Hospital', 'type' => 'AB+', 'status' => 'Completed'],
            ['date' => '02/09/2026', 'location' => 'Polymedic Hospital', 'type' => 'AB+', 'status' => 'Completed'],
        ];
        $openRequests = [
            ['name' => 'Rene Baterbonia', 'location' => 'Panabo City', 'urgency' => 'Critical'],
            ['name' => 'Rene Baterbonia', 'location' => 'Panabo City', 'urgency' => 'Critical'],
            ['name' => 'Rene Baterbonia', 'location' => 'Panabo City', 'urgency' => 'Critical'],
        ];
    @endphp

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-droplet-fill text-primary fs-4"></i>
                <div class="stat-number">{{ $stats['total_donations'] }}</div>
                <div class="stat-label">Total Donations</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-check-circle-fill fs-4 text-success"></i>
                <div class="stat-number">{{ $stats['fulfilled'] }}</div>
                <div class="stat-label">Fulfilled Donation</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-clipboard-fill fs-4 text-warning"></i>
                <div class="stat-number">{{ $stats['pending'] }}</div>
                <div class="stat-label">Pending Request</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <i class="bi bi-exclamation-triangle-fill fs-4 text-danger"></i>
                <div class="stat-number">{{ $stats['expired'] }}</div>
                <div class="stat-label">Expired Request</div>
            </div>
        </div>
    </div>

    <p class="section-title">Statistics Report</p>
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card p-3">
                <p class="text-secondary small text-uppercase mb-3">Fulfilled Donation by Donor Type</p>
                <canvas id="donutChart" height="180"></canvas>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card p-3">
                <p class="text-secondary small text-uppercase mb-3">Request: Fulfilled vs Open</p>
                <canvas id="barChart" height="180"></canvas>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <p class="section-title">Donation History</p>
            <div class="card p-0">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr class="text-secondary small text-uppercase">
                            <th class="ps-3">Date</th><th>Location</th><th>Type</th><th class="pe-3">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($donationHistory as $row)
                            <tr>
                                <td class="ps-3">{{ $row['date'] }}</td>
                                <td>{{ $row['location'] }}</td>
                                <td>{{ $row['type'] }}</td>
                                <td class="pe-3"><span class="badge-status badge-success">{{ $row['status'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-lg-6">
            <p class="section-title">Open Request</p>
            <div class="card p-0">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr class="text-secondary small text-uppercase">
                            <th class="ps-3">Requestor</th><th>Location</th><th class="pe-3">Urgency</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($openRequests as $row)
                            <tr>
                                <td class="ps-3">{{ $row['name'] }}</td>
                                <td>{{ $row['location'] }}</td>
                                <td class="pe-3"><span class="badge-status badge-urgent">{{ $row['urgency'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        new Chart(document.getElementById('donutChart'), {
            type: 'doughnut',
            data: {
                labels: ['O-','O+','A-','A+','B-','B+','AB-','AB+'],
                datasets: [{ data: [8,6,4,7,3,5,2,4], backgroundColor: ['#A6322F','#C06A2C','#2E7D42','#2C6BA6','#7A716F','#1C1C1E','#C9C5C4','#E0A030'], borderWidth: 0 }]
            },
            options: { plugins: { legend: { display: false } }, cutout: '65%' }
        });
        new Chart(document.getElementById('barChart'), {
            type: 'bar',
            data: { labels: ['Fulfilled','Open'], datasets: [{ data: [2,4], backgroundColor: ['#2E7D42','#A6322F'], borderRadius: 6, maxBarThickness: 60 }] },
            options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
        });
    </script>
    @endpush
</x-layouts.sidebar>
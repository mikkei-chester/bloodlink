<x-landingPage.adminSidebar heading="Admin Dashboard" subheading="Platform overview and pending reviews">

    @php
        $statMeta = [
            'pendingOrganizations' => ['label' => 'Pending Orgs', 'icon' => 'bi-hourglass-split', 'gradient' => 'linear-gradient(135deg,#E8B23A,#C98A0F)'],
            'pendingDonors'        => ['label' => 'Pending Donors', 'icon' => 'bi-person-check', 'gradient' => 'linear-gradient(135deg,#5B8DD9,#2C5FA3)'],
            'totalUsers'           => ['label' => 'Total Users', 'icon' => 'bi-people-fill', 'gradient' => 'linear-gradient(135deg,#5B8DBD,#2C6BA6)'],
            'verifiedThisWeek'     => ['label' => 'Verified This Week', 'icon' => 'bi-check-circle-fill', 'gradient' => 'linear-gradient(135deg,#6FBF8B,#2F7B4C)'],
        ];
    @endphp

    <style>
        .fdda { color: #1C1C1E; }

        /* Banner */
        .fdda-banner { position: relative; overflow: hidden; background: #7A231D; border-radius: 20px; padding: 2.1rem 2.25rem; margin-bottom: 1.5rem; }
        .fdda-banner::after { content: ''; position: absolute; right: -60px; top: -60px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.06); }
        .fdda-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fdda-banner h1 { color: #fff; font-weight: 800; font-size: 1.9rem; margin: .3rem 0 .6rem; letter-spacing: -0.01em; }
        .fdda-banner p { color: rgba(255,255,255,.82); max-width: 36rem; margin: 0; }

        /* Success alert */
        .fdda-alert { background: #DFF3E6; color: #2F7B4C; border-radius: 12px; padding: .85rem 1.1rem; font-size: .88rem; font-weight: 600; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .5rem; }

        /* Stat cards */
        .fdda-stat { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: 1rem 1.15rem; display: flex; align-items: center; gap: .8rem; height: 100%; transition: box-shadow .15s ease, transform .15s ease; }
        .fdda-stat:hover { box-shadow: 0 8px 20px rgba(28,28,30,.06); transform: translateY(-1px); }
        .fdda-stat .ic { width: 46px; height: 46px; border-radius: 12px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; color: #fff; }
        .fdda-stat .num { font-weight: 800; font-size: 1.35rem; line-height: 1.1; }
        .fdda-stat .lbl { color: #6B6862; font-size: .76rem; }

        /* Panels & charts */
        .fdda-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.25rem 1.35rem; height: 100%; }
        .fdda-panel-title { font-weight: 700; font-size: .95rem; display: flex; align-items: center; gap: .4rem; margin-bottom: .25rem; }
        .fdda-panel-title i { color: #A6322F; }
        .fdda-chart-sub { color: #9A968F; font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; margin-bottom: .75rem; }
        .fdda-panel canvas { max-width: 100%; }

        /* Pending lists */
        .fdda-item { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: .95rem 1.15rem; display: flex; align-items: center; justify-content: space-between; gap: .9rem; margin-bottom: .75rem; transition: box-shadow .15s ease, transform .15s ease; }
        .fdda-item:hover { box-shadow: 0 8px 20px rgba(28,28,30,.06); transform: translateY(-1px); }
        .fdda-item .ic { width: 44px; height: 44px; border-radius: 10px; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.05rem; }
        .fdda-item .body { flex: 1; min-width: 0; }
        .fdda-item .name { font-weight: 700; font-size: .9rem; }
        .fdda-item .meta { color: #6B6862; font-size: .78rem; margin-top: .1rem; }
        .fdda-badge { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; background: #FEF3D6; color: #92700F; }
        .fdda-viewall { font-size: .8rem; font-weight: 700; color: #7A231D; text-decoration: none; white-space: nowrap; }
        .fdda-viewall:hover { color: #611B16; text-decoration: underline; }
    </style>

    <div class="fdda">

        <!-- Banner -->
        <div class="fdda-banner">
            <div class="eyebrow"><i class="bi bi-speedometer2"></i> ADMIN DASHBOARD</div>
            <h1>Dashboard</h1>
            <p>Platform overview, analytics, and accounts waiting for your review.</p>
        </div>

        @if (session('success'))
            <div class="fdda-alert"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
        @endif

        <!-- Stat cards -->
        <div class="row g-3 mb-4">
            @foreach ($statMeta as $key => $meta)
                <div class="col-6 col-md-3">
                    <div class="fdda-stat">
                        <div class="ic" style="background: {{ $meta['gradient'] }};"><i class="bi {{ $meta['icon'] }}"></i></div>
                        <div>
                            <div class="num">{{ $stats[$key] }}</div>
                            <div class="lbl">{{ $meta['label'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Analytics -->
        <p class="fdda-panel-title mb-3"><i class="bi bi-bar-chart-fill"></i> Analytics</p>
        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="fdda-panel">
                    <div class="fdda-chart-sub">Donors by Blood Type</div>
                    <canvas id="donorTypeChart" height="200"></canvas>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="fdda-panel">
                    <div class="fdda-chart-sub">Requests by Status</div>
                    <canvas id="requestStatusChart" height="200"></canvas>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="fdda-panel">
                    <div class="fdda-chart-sub">Organization Verification</div>
                    <canvas id="orgStatusChart" height="200"></canvas>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="fdda-panel">
                    <div class="fdda-chart-sub">Aggregate Blood Stock by Type</div>
                    <canvas id="stockChart" height="120"></canvas>
                </div>
            </div>
            <div class="col-12">
                <div class="fdda-panel">
                    <div class="fdda-chart-sub">Requests Posted — Last 6 Months</div>
                    <canvas id="trendChart" height="90"></canvas>
                </div>
            </div>
        </div>

        <!-- Pending reviews -->
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <p class="fdda-panel-title mb-0"><i class="bi bi-hospital"></i> Pending Organizations</p>
                    <a href="{{ route('admin.organizations.index') }}" class="fdda-viewall">View all &rarr;</a>
                </div>
                @forelse ($pendingOrganizations as $org)
                    <div class="fdda-item">
                        <div class="ic"><i class="bi bi-hospital"></i></div>
                        <div class="body">
                            <div class="name">{{ $org->org_name }}</div>
                            <div class="meta">{{ $org->user->name }} &middot; {{ $org->created_at->diffForHumans() }}</div>
                        </div>
                        <span class="fdda-badge"><i class="bi bi-hourglass-split"></i> Pending</span>
                    </div>
                @empty
                    <div class="fdda-item"><p class="text-secondary small mb-0">Nothing pending.</p></div>
                @endforelse
            </div>

            <div class="col-lg-6">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <p class="fdda-panel-title mb-0"><i class="bi bi-person-heart"></i> Pending Donors</p>
                    <a href="{{ route('admin.donors.index') }}" class="fdda-viewall">View all &rarr;</a>
                </div>
                @forelse ($pendingDonors as $donor)
                    <div class="fdda-item">
                        <div class="ic"><i class="bi bi-droplet-fill"></i></div>
                        <div class="body">
                            <div class="name">{{ $donor->user->name }}</div>
                            <div class="meta">{{ $donor->blood_type }} &middot; {{ $donor->created_at->diffForHumans() }}</div>
                        </div>
                        <span class="fdda-badge"><i class="bi bi-hourglass-split"></i> Pending</span>
                    </div>
                @empty
                    <div class="fdda-item"><p class="text-secondary small mb-0">Nothing pending.</p></div>
                @endforelse
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        const bloodTypes = @json($charts['bloodTypes']);
        const palette = ['#A6322F','#C06A2C','#2E7D42','#2C6BA6','#7A716F','#1C1C1E','#E0A030','#6f42c1'];
        const brand = '#7A231D';
        const gridColor = '#F1EDE9';
        const tickColor = '#9A968F';

        Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
        Chart.defaults.color = tickColor;

        new Chart(document.getElementById('donorTypeChart'), {
            type: 'doughnut',
            data: {
                labels: bloodTypes,
                datasets: [{ data: @json($charts['donorsByType']), backgroundColor: palette, borderWidth: 0 }]
            },
            options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }, cutout: '62%' }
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
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: gridColor }, border: { display: false } },
                    x: { grid: { display: false }, border: { display: false } }
                }
            }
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
            options: {
                indexAxis: 'y',
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, grid: { color: gridColor }, border: { display: false } },
                    y: { grid: { display: false }, border: { display: false } }
                }
            }
        });

        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: {
                labels: @json($charts['trendLabels']),
                datasets: [{
                    label: 'Requests posted',
                    data: @json($charts['trendData']),
                    borderColor: brand,
                    backgroundColor: (ctx) => {
                        const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, ctx.chart.height);
                        g.addColorStop(0, 'rgba(122,35,29,0.14)');
                        g.addColorStop(1, 'rgba(122,35,29,0)');
                        return g;
                    },
                    fill: true, tension: 0.35, pointRadius: 4, pointBackgroundColor: brand, pointBorderColor: '#fff', pointBorderWidth: 2
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: gridColor }, border: { display: false } },
                    x: { grid: { display: false }, border: { display: false } }
                }
            }
        });
    </script>
    @endpush

</x-landingPage.adminSidebar>
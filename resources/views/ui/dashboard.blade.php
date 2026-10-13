<x-landingPage.sidebar :heading="auth()->user()->name ?? 'Donor'" eyebrow="It's good to see you,">

    @php
        $donorName = auth()->user()->name ?? 'Donor';
    @endphp

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">

    <style>
        .donor-dash { color: #1C1C1E; }

        /* Page header: slim, with the actions a member uses most */
        .ls-head { display: flex; align-items: center; gap: .85rem; flex-wrap: wrap; }
        .ls-head h1 { font-weight: 800; font-size: 1.45rem; margin: 0; letter-spacing: -0.01em; color: #1C1C1E; }
        .ls-head-eyebrow { font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #9A968F; }
        .ls-avatar { width: 48px; height: 48px; border-radius: 50%; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; font-weight: 800; border: 2px solid #fff; box-shadow: 0 0 0 1px #EFEAE6; }
        .ls-head-btn { border: 1px solid #E4E1DC; background: #fff; color: #4A4744; border-radius: 10px; padding: .5rem .9rem; font-size: .84rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: .4rem; white-space: nowrap; }
        .ls-head-btn:hover { background: #F7F4F1; color: #1C1C1E; }
        .ls-head-btn-primary { background: #7A231D; border-color: #7A231D; color: #fff; }
        .ls-head-btn-primary:hover { background: #611B16; border-color: #611B16; color: #fff; }

        /* KPI tiles */
        .ls-kpi { position: relative; display: flex; align-items: flex-start; gap: .85rem; height: 100%; background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: 1rem 1.1rem; color: inherit; text-decoration: none; overflow: hidden; transition: box-shadow .15s ease, border-color .15s ease; }
        a.ls-kpi:hover { border-color: #E0D6D0; box-shadow: 0 6px 16px rgba(28,28,30,.06); color: inherit; }
        .ls-kpi-icon { width: 40px; height: 40px; border-radius: 10px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1.05rem; }
        .ls-kpi-body { min-width: 0; }
        .ls-kpi-label { font-size: .7rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #6B6862; }
        .ls-kpi-value { font-size: 1.75rem; font-weight: 700; line-height: 1.15; color: #1C1C1E; }
        .ls-kpi-value-text { font-size: 1.2rem; line-height: 1.6; }
        .ls-kpi-caption { font-size: .78rem; color: #6B6862; margin-top: .1rem; }
        .ls-kpi-has-meter { padding-bottom: 1.35rem; }
        /* Meter: the fill and its track are two steps of the same hue. */
        .ls-kpi-meter { position: absolute; left: 1.1rem; right: 1.1rem; bottom: .7rem; height: 4px; border-radius: 4px; background: #EBE3F7; overflow: hidden; }
        .ls-kpi-meter span { display: block; height: 100%; min-width: 4px; border-radius: 4px; background: #7B4FC9; }

        /* Stacked status bar */
        .ls-panel.ls-panel-auto { height: auto; }
        .ls-stack { display: flex; gap: 2px; height: 10px; border-radius: 4px; overflow: hidden; margin: .35rem 0 .75rem; }
        .ls-stack span { min-width: 6px; }
        .ls-stack span:first-child { border-radius: 4px 0 0 4px; }
        .ls-stack span:last-child { border-radius: 0 4px 4px 0; }
        .ls-stack-legend { list-style: none; margin: 0; padding: 0; }
        .ls-stack-legend li { display: flex; align-items: center; gap: .5rem; padding: .28rem 0; font-size: .84rem; color: #4A4744; }
        .ls-stack-legend .sw { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
        .ls-stack-legend .num { margin-left: auto; font-weight: 700; color: #1C1C1E; font-variant-numeric: tabular-nums; }

        /* Notification bell (replaces the old decorative droplet art) */
        .ls-notif-bell {
            position: relative;
            width: 40px; height: 40px;
            border-radius: 10px;
            background: #fff;
            border: 1px solid #E4E1DC;
            color: #4A4744;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.05rem;
            transition: background .15s ease;
        }
        .ls-notif-bell:hover, .ls-notif-bell:focus { background: #F7F4F1; color: #1C1C1E; }
        .ls-notif-badge {
            position: absolute; top: -4px; right: -4px;
            background: #7A231D; color: #fff;
            font-size: .68rem; font-weight: 700;
            min-width: 18px; height: 18px; padding: 0 4px;
            border-radius: 999px;
            display: flex; align-items: center; justify-content: center;
            border: 2px solid #fff;
        }
        .ls-notif-menu {
            min-width: 290px;
            border-radius: 14px;
            border: 1px solid #EFEAE6;
            box-shadow: 0 12px 30px rgba(28,28,30,.16);
            padding: .5rem;
            margin-top: .5rem;
        }
        .ls-notif-menu-title { font-weight: 700; font-size: .85rem; padding: .5rem .6rem .25rem; color: #1C1C1E; }
        .ls-notif-item { display: block; padding: .55rem .6rem; border-radius: 10px; }
        .ls-notif-item:hover { background: #FAF3F1; }
        .ls-notif-item-title { font-weight: 600; font-size: .82rem; color: #1C1C1E; }
        .ls-notif-item-sub { font-size: .76rem; color: #6B6862; }
        .ls-notif-item-time { font-size: .7rem; color: #9A968F; margin-top: .1rem; }
        .ls-notif-view-all {
            display: block; text-align: center; font-size: .78rem; font-weight: 600;
            color: #7A231D; padding: .55rem .6rem .3rem; border-top: 1px solid #F0ECE8; margin-top: .25rem;
        }
        /* Panels */
        .ls-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.25rem 1.35rem; height: 100%; }
        .ls-panel-title { font-weight: 700; font-size: 1.0625rem; margin-bottom: .1rem; }
        .ls-panel-sub { color: #6B6862; font-size: .8125rem; }

        /* Real Leaflet map */
        .ls-map-wrap { position: relative; height: clamp(340px, 52vh, 540px); border-radius: 12px; overflow: hidden; }
        #drivesMap { height: 100%; width: 100%; }
        .ls-map-wrap .legend {
            position: absolute; bottom: 10px; left: 10px; z-index: 500;
            background: #fff; border-radius: 10px; padding: .4rem .75rem;
            font-size: .75rem; color: #6B6862; display: flex; gap: .9rem;
            box-shadow: 0 2px 6px rgba(0,0,0,.12);
        }
        .ls-map-wrap .legend span { display: inline-flex; align-items: center; gap: .35rem; }
        .ls-map-wrap .legend .sw { width: 8px; height: 8px; border-radius: 50%; }
        .leaflet-popup-content { font-family: inherit; }
        .leaflet-popup-content .popup-title { font-weight: 700; font-size: .875rem; margin-bottom: .2rem; }
        .leaflet-popup-content .popup-meta { color: #6B6862; font-size: .78rem; }
        .leaflet-popup-content .popup-btn {
            display: inline-block; margin-top: .5rem; border: 1px solid #7A231D; color: #7A231D;
            border-radius: 8px; font-size: .78rem; font-weight: 600; padding: .25rem .65rem; text-decoration: none;
        }
        .you-pin-marker { width: 16px; height: 16px; border-radius: 50%; background: #2C6BA6; border: 3px solid #fff; box-shadow: 0 0 0 3px rgba(44,107,166,.3); }

        .ls-drive-row {
            display: flex; align-items: center; justify-content: space-between; gap: .75rem;
            padding: .85rem 0; border-bottom: 1px solid #F0ECE8; cursor: pointer;
        }
        .ls-drive-row:last-child { border-bottom: 0; }
        .ls-drive-row:hover .ls-drive-name { color: #7A231D; }
        .ls-drive-icon {
            width: 34px; height: 34px; border-radius: 50%; background: #FDEDED;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .ls-drive-name { font-weight: 600; font-size: .9rem; transition: color .15s ease; }
        .ls-drive-meta { color: #6B6862; font-size: .78rem; }
        .ls-btn-outline {
            border: 1px solid #7A231D; color: #7A231D; background: #fff;
            border-radius: 8px; font-size: .78rem; font-weight: 600; padding: .3rem .7rem;
            white-space: nowrap; transition: background .15s ease, color .15s ease;
        }
        .ls-btn-outline:hover { background: #7A231D; color: #fff; }

        /* Activity panel */
        .ls-activity-row { display: flex; gap: .75rem; padding: .85rem 0; border-bottom: 1px solid #F0ECE8; }
        .ls-activity-row:last-child { border-bottom: 0; }
        .ls-activity-icon {
            width: 34px; height: 34px; border-radius: 50%; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
        }
        .ls-activity-title { font-weight: 600; font-size: .875rem; }
        .ls-activity-sub { color: #6B6862; font-size: .8rem; }
        .ls-activity-time { color: #9A968F; font-size: .75rem; white-space: nowrap; }

        /* Bottom banner */
        .ls-cta {
            background: linear-gradient(120deg, #FDEDEF 0%, #FCF3EE 100%);
            border-radius: 16px;
            padding: 1.1rem 1.5rem;
            display: flex; align-items: center; justify-content: space-between; gap: 1rem;
        }
        .ls-cta strong { color: #7A231D; }
        .ls-cta .icon-circle { width: 44px; height: 44px; border-radius: 50%; flex-shrink: 0; background: #FBE3E1; color: #C0362D; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; line-height: 1; }
    </style>

    <div class="donor-dash">

        <!-- Page header -->
        <div class="ls-head mb-3">
            <div class="ls-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
            <div class="me-auto">
                <div class="ls-head-eyebrow">Overview</div>
                <h1>Welcome back, {{ $donorName }}</h1>
            </div>

            <a href="{{ route('ui.findDonationDrive') }}" class="ls-head-btn"><i class="bi bi-search"></i> Find a drive</a>
            <a href="{{ route('ui.request-donation') }}" class="ls-head-btn ls-head-btn-primary"><i class="bi bi-plus-lg"></i> Request blood</a>

            <div class="dropdown">
                <button class="ls-notif-bell" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications{{ $unreadCount > 0 ? ', ' . $unreadCount . ' unread' : '' }}">
                    <i class="bi bi-bell"></i>
                    @if($unreadCount > 0)
                        <span class="ls-notif-badge">{{ $unreadCount }}</span>
                    @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end ls-notif-menu">
                    <div class="ls-notif-menu-title">Notifications</div>
                    @forelse ($notifications as $notification)
                        <a href="{{ route('ui.activity-log') }}" class="ls-notif-item">
                            <div class="ls-notif-item-title">{{ $notification->data['title'] ?? 'Notification' }}</div>
                            <div class="ls-notif-item-sub">{{ $notification->data['subtitle'] ?? '' }}</div>
                            <div class="ls-notif-item-time">{{ $notification->created_at->diffForHumans() }}</div>
                        </a>
                    @empty
                        <div class="ls-notif-item-sub px-2">No notifications yet.</div>
                    @endforelse
                    <a href="{{ route('ui.activity-log') }}" class="ls-notif-view-all">View all activity</a>
                </div>
            </div>
        </div>

        <!-- KPI tiles: three for giving, three for requesting -->
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl-4">
                <a href="{{ route('ui.donation-history') }}" class="ls-kpi">
                    <span class="ls-kpi-icon" style="background:#FBE3E1; color:#A6322F;"><i class="bi bi-droplet-fill"></i></span>
                    <div class="ls-kpi-body">
                        <div class="ls-kpi-label">Total donations</div>
                        <div class="ls-kpi-value">{{ number_format($stats['total_donations']) }}</div>
                        <div class="ls-kpi-caption">{{ number_format($unitsDonated) }} unit{{ $unitsDonated === 1 ? '' : 's' }} given</div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-xl-4">
                <div class="ls-kpi">
                    <span class="ls-kpi-icon" style="background:#DCE9F7; color:#2C6BA6;"><i class="bi bi-people-fill"></i></span>
                    <div class="ls-kpi-body">
                        <div class="ls-kpi-label">Lives potentially saved</div>
                        <div class="ls-kpi-value">{{ number_format($livesSaved) }}</div>
                        <div class="ls-kpi-caption">Each donation can help up to 3 people</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-4">
                <div class="ls-kpi">
                    <span class="ls-kpi-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="bi bi-calendar-check-fill"></i></span>
                    <div class="ls-kpi-body">
                        <div class="ls-kpi-label">Days since last donation</div>
                        <div class="ls-kpi-value">{{ $daysSinceLast ?? '—' }}</div>
                        <div class="ls-kpi-caption">{{ $lastDonationDate ? 'Last donated ' . $lastDonationDate : 'No donation on record yet' }}</div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-4">
                <div class="ls-kpi ls-kpi-has-meter">
                    <span class="ls-kpi-icon" style="background:#EBE3F7; color:#7B4FC9;"><i class="bi bi-star-fill"></i></span>
                    <div class="ls-kpi-body">
                        <div class="ls-kpi-label">Donor status</div>
                        <div class="ls-kpi-value ls-kpi-value-text">{{ $donorStatus }}</div>
                        @if ($nextTier)
                            <div class="ls-kpi-caption">{{ $nextTier['remaining'] }} more donation{{ $nextTier['remaining'] === 1 ? '' : 's' }} to {{ $nextTier['label'] }}</div>
                        @else
                            <div class="ls-kpi-caption">Highest status reached</div>
                        @endif
                    </div>
                    @if ($nextTier)
                        <div class="ls-kpi-meter" role="progressbar" aria-label="Progress to {{ $nextTier['label'] }}" aria-valuemin="0" aria-valuemax="{{ $nextTier['target'] }}" aria-valuenow="{{ $stats['total_donations'] }}" title="{{ $stats['total_donations'] }} of {{ $nextTier['target'] }} donations">
                            <span style="width: {{ $nextTier['percent'] }}%;"></span>
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-sm-6 col-xl-4">
                <a href="{{ route('ui.my-requests') }}" class="ls-kpi">
                    <span class="ls-kpi-icon" style="background:#FCF3D9; color:#8C5D00;"><i class="bi bi-hourglass-split"></i></span>
                    <div class="ls-kpi-body">
                        <div class="ls-kpi-label">Open requests</div>
                        <div class="ls-kpi-value">{{ number_format($requestStats['pending'] + $requestStats['awaiting_stock']) }}</div>
                        <div class="ls-kpi-caption">{{ $requestStats['pending'] }} pending &middot; {{ $requestStats['awaiting_stock'] }} awaiting stock</div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-xl-4">
                <a href="{{ route('ui.my-requests') }}" class="ls-kpi">
                    <span class="ls-kpi-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="bi bi-check-circle-fill"></i></span>
                    <div class="ls-kpi-body">
                        <div class="ls-kpi-label">Requests fulfilled</div>
                        <div class="ls-kpi-value">{{ number_format($requestStats['fulfilled']) }}</div>
                        <div class="ls-kpi-caption">of {{ number_format($requestStats['total']) }} posted</div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Drives + Activity -->
        <div class="row g-3 mb-3">
            <div class="col-12 col-xl-8">
                <div class="ls-panel">
                    <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-3">
                        <div>
                            <p class="ls-panel-title mb-0">Nearby Donation Drives</p>
                            <p class="ls-panel-sub mb-0">Find donation drives near your location.</p>
                        </div>
                        <a href="{{ route('ui.findDonationDrive') }}" class="ls-btn-outline">View List</a>
                    </div>

                    @if($nearbyDrives->isNotEmpty())
                        <div class="row g-3">
                            <div class="col-12 col-md-7">
                                <div class="ls-map-wrap">
                                    <div id="drivesMap"></div>
                                    <div class="legend">
                                        <span id="lsYouLegend" hidden><span class="sw" style="background:#2C6BA6;"></span>Your location</span>
                                        <span><span class="sw" style="background:#C0362D;"></span>Donation drive</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-5">
                                @foreach ($nearbyDrives as $i => $drive)
                                    <div class="ls-drive-row" onclick="focusDrive({{ $i }})">
                                        <div class="d-flex gap-2">
                                            <span class="ls-drive-icon">
                                                <i class="bi bi-droplet-fill" style="color:#C0362D; font-size:.85rem;"></i>
                                            </span>
                                            <div>
                                                <div class="ls-drive-name">{{ $drive['name'] }}</div>
                                                @if ($drive['org'])
                                                    <div class="ls-drive-meta"><i class="bi bi-building"></i> {{ $drive['org'] }}</div>
                                                @endif
                                                <div class="ls-drive-meta"><i class="bi bi-calendar3"></i> {{ $drive['date'] }}</div>
                                                <div class="ls-drive-meta"><i class="bi bi-clock"></i> {{ $drive['time'] }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="text-center py-5" style="color:#9A968F;">
                            <i class="bi bi-calendar-x" style="font-size:3rem; opacity:.25;"></i>
                            <p class="fw-semibold mt-3 mb-1">No Upcoming Drives</p>
                            <p class="small mb-0">There are no donation drives scheduled at the moment.</p>
                            <a href="{{ route('ui.findDonationDrive') }}" class="ls-btn-outline mt-3 d-inline-block">Explore All Drives</a>
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-12 col-xl-4">
                <div class="ls-panel ls-panel-auto">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <p class="ls-panel-title mb-0">Recent Activity</p>
                        <a href="{{ route('ui.activity-log') }}" class="small fw-semibold" style="color:#7A231D;">View All</a>
                    </div>
                    @php
                        $activityColors = [
                            'success' => ['#DCEEE0', '#2E7D42'],
                            'primary' => ['#FBE3E1', '#C0362D'],
                            'warning' => ['#FCF3D9', '#A98218'],
                            'muted'   => ['#EBE3F7', '#7B4FC9'],
                        ];
                    @endphp
                    @forelse ($recentActivity as $activity)
                        @php [$iconBg, $iconColor] = $activityColors[$activity['color']] ?? $activityColors['muted']; @endphp
                        <div class="ls-activity-row">
                            <span class="ls-activity-icon" style="background:{{ $iconBg }};">
                                <i class="bi bi-{{ $activity['icon'] }}" style="color:{{ $iconColor }}; font-size:.8rem;"></i>
                            </span>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="ls-activity-title">{{ $activity['label'] }}</span>
                                    <span class="ls-activity-time">{{ $activity['at']->diffForHumans() }}</span>
                                </div>
                                <div class="ls-activity-sub">{{ $activity['desc'] }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4" style="color:#9A968F;">
                            <i class="bi bi-inbox" style="font-size:2rem; opacity:.3;"></i>
                            <p class="small mb-0 mt-2">No recent activity.</p>
                        </div>
                    @endforelse
                </div>

                {{-- Requests by status: one stacked bar. Colours are fixed per status and validated for colour-blind separation. --}}
                @php
                    $statusBar = [
                        ['Pending', $requestStats['pending'], '#B87A00'],
                        ['Awaiting stock', $requestStats['awaiting_stock'], '#2C6BA6'],
                        ['Fulfilled', $requestStats['fulfilled'], '#2F7B4C'],
                        ['Expired', $requestStats['expired'], '#8A5FA8'],
                    ];
                @endphp
                <div class="ls-panel ls-panel-auto mt-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <p class="ls-panel-title mb-0">Your requests</p>
                        <span class="ls-panel-sub">{{ number_format($requestStats['total']) }} posted</span>
                    </div>

                    @if ($requestStats['total'] > 0)
                        <div class="ls-stack" role="img" aria-label="Requests by status: {{ collect($statusBar)->map(fn ($s) => $s[1] . ' ' . strtolower($s[0]))->join(', ') }}">
                            @foreach ($statusBar as [$label, $count, $fill])
                                @if ($count > 0)
                                    <span style="flex: {{ $count }} 1 0; background: {{ $fill }};" title="{{ $label }}: {{ $count }} of {{ $requestStats['total'] }}"></span>
                                @endif
                            @endforeach
                        </div>
                        <ul class="ls-stack-legend">
                            @foreach ($statusBar as [$label, $count, $fill])
                                <li>
                                    <span class="sw" style="background: {{ $fill }};"></span>
                                    <span class="name">{{ $label }}</span>
                                    <span class="num">{{ $count }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="ls-panel-sub mb-2">You have not posted a blood request yet.</p>
                        <a href="{{ route('ui.request-donation') }}" class="ls-btn-outline d-inline-block text-decoration-none">Request blood</a>
                    @endif
                </div>
            </div>
        </div>

        <!-- Bottom banner -->
        <div class="ls-cta">
            <div class="d-flex align-items-center gap-3">
                <span class="icon-circle"><i class="bi bi-heart-fill"></i></span>
                <div>
                    <strong>Together, we can save more lives.</strong>
                    <div class="small" style="color:#6B6862;">Thank you for being a part of our mission. Every donation counts.</div>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
    @if($nearbyDrives->isNotEmpty())
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        const drives = @json($nearbyDrives);

        // Open on the drives themselves.
        const map = L.map('drivesMap', { zoomControl: true }).setView([drives[0].lat, drives[0].lng], 13);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);

        const driveIcon = L.divIcon({
            className: '',
            html: `<svg width="26" height="26" viewBox="0 0 24 24" fill="#C0362D"><path d="M12 2C7.6 2 4 5.6 4 10c0 6 8 12 8 12s8-6 8-12c0-4.4-3.6-8-8-8z"/></svg>`,
            iconSize: [26, 26],
            iconAnchor: [13, 26],
            popupAnchor: [0, -24],
        });

        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const driveMarkers = drives.map((drive, i) => {
            const marker = L.marker([drive.lat, drive.lng], { icon: driveIcon }).addTo(map);
            marker.bindPopup(`
                <div class="popup-title">${esc(drive.name)}</div>
                ${drive.org ? `<div class="popup-meta">${esc(drive.org)}</div>` : ''}
                <div class="popup-meta">${esc(drive.date)} &middot; ${esc(drive.time)}</div>
                <a href="${esc(drive.url)}" class="popup-btn">View Details</a>
            `);
            return marker;
        });

        if (drives.length > 1) {
            map.fitBounds(L.latLngBounds(drives.map((d) => [d.lat, d.lng])).pad(0.25), { maxZoom: 14 });
        }

        // Clicking a drive in the list pans to it and opens its popup.
        window.focusDrive = function (i) {
            const marker = driveMarkers[i];
            map.flyTo(marker.getLatLng(), 15, { duration: 0.6 });
            marker.openPopup();
        };

        // Pin "Your location" only when the browser shares a real one.
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const youIcon = L.divIcon({ className: 'you-pin-marker', iconSize: [16, 16] });
                    L.marker([pos.coords.latitude, pos.coords.longitude], { icon: youIcon }).addTo(map);
                    document.getElementById('lsYouLegend').hidden = false;
                },
                () => {},
                { timeout: 4000 }
            );
        }
    </script>
    @endif
    @endpush
</x-landingPage.sidebar>
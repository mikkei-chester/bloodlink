<x-landingPage.sidebar :heading="auth()->user()->name ?? 'Donor'" eyebrow="It's good to see you,">

    @php
        $donorName = auth()->user()->name ?? 'Donor';
    @endphp

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">

    <style>
        .donor-dash { color: #1C1C1E; }

        /* Welcome banner */
        .ls-welcome {
            position: relative;
            overflow: visible;
            background: #7A231D;
            border-radius: 20px;
            padding: 2.1rem 2.25rem;
        }
        .ls-avatar { width: 84px; height: 84px; border-radius: 50%; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 800; border: 3px solid rgba(255,255,255,.35); }
        .ls-section-label { font-size: .74rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #9A968F; margin: 0 0 .6rem; display: flex; align-items: center; gap: .4rem; }
        .ls-section-label a { margin-left: auto; text-transform: none; letter-spacing: 0; font-size: .8rem; font-weight: 600; color: #7A231D; text-decoration: none; }
        .ls-welcome .eyebrow { color: #F0B8AE; font-weight: 600; font-size: .95rem; }
        .ls-welcome h2 { color: #fff; font-weight: 800; font-size: 2.75rem; margin: .15rem 0 .6rem; letter-spacing: -0.01em; }
        .ls-welcome p { color: rgba(255,255,255,.82); max-width: 32rem; margin: 0; }
        .ls-welcome .art { position: absolute; right: 1.75rem; top: 1.75rem; }

        /* Notification bell (replaces the old decorative droplet art) */
        .ls-notif-bell {
            position: relative;
            width: 46px; height: 46px;
            border-radius: 50%;
            background: rgba(255,255,255,.14);
            border: 1px solid rgba(255,255,255,.28);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
            transition: background .15s ease;
        }
        .ls-notif-bell:hover, .ls-notif-bell:focus { background: rgba(255,255,255,.24); color: #fff; }
        .ls-notif-badge {
            position: absolute; top: -4px; right: -4px;
            background: #fff; color: #7A231D;
            font-size: .68rem; font-weight: 700;
            min-width: 18px; height: 18px; padding: 0 4px;
            border-radius: 999px;
            display: flex; align-items: center; justify-content: center;
            border: 2px solid #7A231D;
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
        @media (max-width: 767.98px) {
            .ls-welcome .art { position: static; display: flex; justify-content: flex-end; margin-top: 1rem; }
        }

        /* Stat cards */
        .ls-stat-card {
            background: #fff;
            border: 1px solid #EFEAE6;
            border-radius: 16px;
            padding: 1.25rem 1.35rem;
            height: 100%;
            transition: box-shadow .15s ease, transform .15s ease;
        }
        .ls-stat-card:hover { box-shadow: 0 8px 20px rgba(28,28,30,.06); transform: translateY(-1px); }
        .ls-stat-card .icon-circle {
            width: 44px; height: 44px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: .85rem; font-size: 1.05rem;
        }
        .ls-stat-card .stat-name { color: #6B6862; font-size: .875rem; margin-bottom: .15rem; }
        .ls-stat-card .stat-value { font-size: 1.5rem; font-weight: 700; line-height: 1.1; }
        .ls-stat-card .stat-caption { color: #9A968F; font-size: .8125rem; margin-top: .35rem; }

        /* Panels */
        .ls-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.25rem 1.35rem; height: 100%; }
        .ls-panel-title { font-weight: 700; font-size: 1.0625rem; margin-bottom: .1rem; }
        .ls-panel-sub { color: #6B6862; font-size: .8125rem; }

        /* Real Leaflet map */
        .ls-map-wrap { position: relative; height: 340px; border-radius: 12px; overflow: hidden; }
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

        <!-- Welcome banner -->
        <div class="ls-welcome mb-4">
            <div class="d-flex align-items-center">
                <div class="ls-avatar me-4" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div>
                    <div class="eyebrow">Welcome back,</div>
                    <h2>{{ $donorName }}!</h2>
                </div>
            </div>
            
            

            <div class="art">
                <div class="dropdown">
                    <button class="ls-notif-bell" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                        <i class="bi bi-bell-fill"></i>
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
        </div>

        <!-- Stat cards: donor side -->
        <p class="ls-section-label"><i class="bi bi-droplet-fill"></i> Your donations <a href="{{ route('ui.donation-history') }}">Donation history</a></p>
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="ls-stat-card">
                    <span class="icon-circle" style="background:#FBE3E1;">
                        <i class="bi bi-droplet-fill" style="color:#C0362D;"></i>
                    </span>
                    <div class="stat-name">Total Donations</div>
                    <div class="stat-value">{{ $stats['total_donations'] }}</div>
                    <div class="stat-caption">You have made {{ $stats['total_donations'] }} donations.</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="ls-stat-card">
                    <span class="icon-circle" style="background:#DCE9F7;">
                        <i class="bi bi-people-fill" style="color:#2C6BA6;"></i>
                    </span>
                    <div class="stat-name">Lives Potentially Saved</div>
                    <div class="stat-value">{{ $livesSaved }}</div>
                    <div class="stat-caption">Each donation can help up to 3 lives.</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="ls-stat-card">
                    <span class="icon-circle" style="background:#DCEEE0;">
                        <i class="bi bi-calendar-check-fill" style="color:#2E7D42;"></i>
                    </span>
                    <div class="stat-name">Days Since Last Donation</div>
                    <div class="stat-value">{{ $daysSinceLast }}</div>
                    <div class="stat-caption">Keep up the good work!</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="ls-stat-card">
                    <span class="icon-circle" style="background:#EBE3F7;">
                        <i class="bi bi-star-fill" style="color:#7B4FC9;"></i>
                    </span>
                    <div class="stat-name">Donor Status</div>
                    <div class="stat-value" style="font-size:1.15rem;">{{ $donorStatus }}</div>
                    <div class="stat-caption">Thank you for your commitment!</div>
                </div>
            </div>
        </div>

        <!-- Stat cards: requester side -->
        <p class="ls-section-label"><i class="bi bi-clipboard2-pulse-fill"></i> Your blood requests <a href="{{ route('ui.my-requests') }}">My requests</a></p>
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="ls-stat-card">
                    <span class="icon-circle" style="background:#FBE3E1;">
                        <i class="bi bi-clipboard2-pulse-fill" style="color:#C0362D;"></i>
                    </span>
                    <div class="stat-name">Requests Posted</div>
                    <div class="stat-value">{{ $requestStats['total'] }}</div>
                    <div class="stat-caption">All the requests you have filed.</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="ls-stat-card">
                    <span class="icon-circle" style="background:#FCF3D9;">
                        <i class="bi bi-hourglass-split" style="color:#A98218;"></i>
                    </span>
                    <div class="stat-name">Pending</div>
                    <div class="stat-value">{{ $requestStats['pending'] }}</div>
                    <div class="stat-caption">Waiting on the blood bank.</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="ls-stat-card">
                    <span class="icon-circle" style="background:#DCE9F7;">
                        <i class="bi bi-box-seam" style="color:#2C6BA6;"></i>
                    </span>
                    <div class="stat-name">Awaiting Stock</div>
                    <div class="stat-value">{{ $requestStats['awaiting_stock'] }}</div>
                    <div class="stat-caption">Accepted, waiting for units.</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="ls-stat-card">
                    <span class="icon-circle" style="background:#DCEEE0;">
                        <i class="bi bi-check-circle-fill" style="color:#2E7D42;"></i>
                    </span>
                    <div class="stat-name">Fulfilled</div>
                    <div class="stat-value">{{ $requestStats['fulfilled'] }}</div>
                    <div class="stat-caption">Requests that were dispatched.</div>
                </div>
            </div>
        </div>

        <!-- Drives + Activity -->
        <div class="row g-4 mb-4">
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
                                        <span><span class="sw" style="background:#2C6BA6;"></span>Your location</span>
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
                                                <div class="ls-drive-meta">
                                                    <i class="bi bi-geo-alt"></i> {{ $drive['distance'] }}
                                                    &middot; {{ $drive['date'] }}
                                                </div>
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
                <div class="ls-panel">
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

        // Default center: Cebu City, used until/unless the browser gives us a real location.
        let center = [10.3157, 123.8854];

        const map = L.map('drivesMap', { zoomControl: true }).setView(center, 13);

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

        // Clicking a drive in the list pans to it and opens its popup.
        window.focusDrive = function (i) {
            const marker = driveMarkers[i];
            map.flyTo(marker.getLatLng(), 15, { duration: 0.6 });
            marker.openPopup();
        };

        // Try to place a real "Your Location" marker; fall back silently to the Cebu City default.
        const youIcon = L.divIcon({ className: 'you-pin-marker', iconSize: [16, 16] });
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const coords = [pos.coords.latitude, pos.coords.longitude];
                    L.marker(coords, { icon: youIcon }).addTo(map);
                },
                () => {
                    L.marker(center, { icon: youIcon }).addTo(map);
                },
                { timeout: 4000 }
            );
        } else {
            L.marker(center, { icon: youIcon }).addTo(map);
        }
    </script>
    @endif
    @endpush
</x-landingPage.sidebar>
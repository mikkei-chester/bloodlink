<x-layouts.member heading="Dashboard" subheading="Your donations, requests and nearby drives">

    @php
        $activityColors = [
            'success' => ['#DCEEE0', '#2E7D42'],
            'primary' => ['#FBE3E1', '#A6322F'],
            'warning' => ['#FCF3D9', '#8C5D00'],
            'muted'   => ['var(--bl-neutral)', '#4A4744'],
        ];

        $cardStatus = $donorProfile->verification_status ?? null;
        $openRequests = $requestStats['pending'] + $requestStats['awaiting_stock'];
    @endphp

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">

    <style>
        .md-avatar { width: 48px; height: 48px; border-radius: 50%; flex-shrink: 0; background: var(--bl-crimson); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; font-weight: 800; }

        /* Notification bell */
        .md-bell { position: relative; width: 40px; height: 40px; border-radius: 10px; background: #fff; border: 1px solid var(--bl-border-strong); color: var(--bl-text-2); display: flex; align-items: center; justify-content: center; font-size: 1.05rem; }
        .md-bell:hover, .md-bell:focus { background: var(--bl-hover); color: var(--bl-text); }
        .md-bell-badge { position: absolute; top: -6px; right: -6px; background: var(--bl-crimson); color: #fff; font-size: .68rem; font-weight: 700; min-width: 18px; height: 18px; padding: 0 4px; border-radius: 999px; display: flex; align-items: center; justify-content: center; border: 2px solid #fff; }
        .md-bell-menu { width: 320px; padding: .5rem; border: 1px solid var(--bl-border); border-radius: 12px; box-shadow: 0 12px 28px rgba(28,28,30,.12); }
        .md-bell-item { display: block; padding: .5rem .6rem; border-radius: 8px; text-decoration: none; color: inherit; }
        .md-bell-item:hover { background: var(--bl-hover); }

        /* Where the member's open request stands; the left edge takes the status colour */
        /* Request strip: one compact row */
        .md-request { display: flex; align-items: center; gap: .75rem; background: #fff; border: 1px solid var(--bl-border); border-radius: 12px; padding: .55rem .85rem; margin-bottom: 1rem; color: inherit; text-decoration: none; transition: border-color .15s ease, background .15s ease; }
        .md-request:hover { border-color: var(--bl-border-strong); background: var(--bl-hover); color: inherit; }
        .md-request:focus-visible { outline: 2px solid var(--bl-crimson); outline-offset: 2px; }
        .md-request-main { flex: 1; min-width: 0; display: flex; flex-direction: column; line-height: 1.3; }
        .md-request-what { font-weight: 700; font-size: .92rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .md-request-hint { font-size: .8rem; color: var(--bl-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .md-request-state { display: flex; flex-direction: column; align-items: flex-end; gap: .3rem; flex-shrink: 0; }
        .md-request-status { display: inline-flex; align-items: center; gap: .35rem; font-size: .76rem; font-weight: 700; color: var(--bl-text-2); background: var(--bl-neutral); border-radius: 999px; padding: .15rem .55rem; white-space: nowrap; }
        .md-request-status .dot { width: .45rem; height: .45rem; border-radius: 50%; }
        .md-steps { display: flex; gap: 3px; }
        .md-steps span { width: 14px; height: 4px; border-radius: 2px; background: var(--bl-track); }
        .md-request-more { font-size: .74rem; font-weight: 700; color: var(--bl-muted); flex-shrink: 0; }
        .md-request-go { color: var(--bl-muted); flex-shrink: 0; }
        @media (max-width: 575.98px) { .md-request-hint { display: none; } }

        /* Meter under the donor status */
        .md-meter { height: 5px; border-radius: 4px; background: var(--bl-crimson-tint); overflow: hidden; margin-top: .45rem; }
        .md-meter span { display: block; height: 100%; min-width: 4px; border-radius: 4px; background: var(--bl-crimson-accent); }

        /* Map + drive list */
        .md-map { position: relative; height: clamp(250px, calc(100vh - 22rem), 430px); border-radius: 12px; overflow: hidden; border: 1px solid var(--bl-border); }
        #drivesMap { height: 100%; width: 100%; }
        .md-map-legend { position: absolute; bottom: 10px; left: 10px; z-index: 500; background: #fff; border-radius: 8px; padding: .35rem .6rem; font-size: .72rem; display: flex; gap: .8rem; box-shadow: 0 2px 8px rgba(28,28,30,.12); }
        .md-map-legend .sw { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: .3rem; }
        .md-locate { position: absolute; top: 10px; right: 10px; z-index: 500; display: inline-flex; align-items: center; gap: .35rem; min-height: 36px; border: 0; border-radius: 8px; background: #fff; color: var(--bl-text-2); font-size: .78rem; font-weight: 600; padding: .35rem .7rem; box-shadow: 0 2px 8px rgba(28,28,30,.12); }
        .md-locate:hover { color: var(--bl-text); }
        .md-locate:focus-visible { outline: 2px solid var(--bl-crimson); outline-offset: 2px; }
        .md-locate[disabled] { cursor: default; opacity: .85; }
        .you-pin-marker { background: #2C6BA6; border: 3px solid #fff; border-radius: 50%; box-shadow: 0 0 0 2px rgba(44,107,166,.35); }
        .md-drive { display: flex; gap: .7rem; padding: .6rem .5rem; border-radius: 10px; cursor: pointer; }
        .md-drive:hover { background: var(--bl-hover); }
        .md-drive-focus { display: block; padding: 0; border: 0; background: none; color: inherit; text-align: left; }
        .md-drive-focus:focus-visible { outline: 2px solid var(--bl-crimson); outline-offset: 2px; border-radius: 4px; }
        .leaflet-popup-content .popup-title { font-weight: 700; font-size: .85rem; }
        .leaflet-popup-content .popup-meta { color: var(--bl-muted); font-size: .76rem; }
        .leaflet-container a.popup-btn { display: inline-block; margin-top: .4rem; background: var(--bl-crimson); color: #fff; border-radius: 6px; padding: .25rem .6rem; font-size: .74rem; font-weight: 600; text-decoration: none; }
    </style>

    <div class="ob">

        <div class="ob-head">
            <x-avatar :user="auth()->user()" class="md-avatar" />
            <div class="me-auto">
                <div class="ob-eyebrow">{{ now()->toDisplay()->format('l, F j') }}</div>
                <h1>Welcome back, {{ strtok(auth()->user()->name, ' ') }}</h1>
            </div>

            {{-- One header action; drives are one tap away in the sidebar and the drives panel below (Hick's Law). --}}
            <a href="{{ route('ui.request-donation') }}" class="ob-btn ob-btn-primary"><i class="bi bi-droplet"></i> Request blood</a>

            {{-- Phones use the bell in the top bar instead. --}}
            <div class="dropdown d-none d-md-block">
                <button class="md-bell" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications{{ $unreadCount > 0 ? ', ' . $unreadCount . ' unread' : '' }}">
                    <i class="bi bi-bell"></i>
                    @if ($unreadCount > 0)
                        <span class="md-bell-badge">{{ $unreadCount }}</span>
                    @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end md-bell-menu">
                    <div class="ob-eyebrow px-2 pb-1">Notifications</div>
                    @forelse ($notifications as $notification)
                        <a href="{{ \App\Support\MemberNotificationLink::for($notification) }}" class="md-bell-item">
                            <div style="font-weight:700; font-size:.84rem;">{{ $notification->data['title'] ?? 'Notification' }}</div>
                            <div class="ob-muted">{{ $notification->data['subtitle'] ?? '' }}</div>
                            <div class="ob-muted" style="font-size:.72rem;" title="{{ $notification->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $notification->created_at->diffForHumans() }}</div>
                        </a>
                    @empty
                        <div class="ob-muted px-2 py-2">No notifications yet.</div>
                    @endforelse
                    <a href="{{ route('ui.activity-log') }}" class="ob-link d-block text-center pt-2">View all activity</a>
                </div>
            </div>
        </div>

        @include('member.partials.ui')

        @if (blank(auth()->user()->city))
            {{-- Accounts made before city was required have none, and donor alerts match by city. --}}
            <div class="ob-alert ob-alert-warning" id="cityMissing" role="note">
                <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                <span>
                    Add your city so blood banks and drives near you can be shown{{ $donorProfile ? ', and so you get told when your blood type is needed nearby' : '' }}.
                    <a href="{{ route('ui.profile') }}" style="color:inherit; text-decoration:underline;">Add it on My Profile</a>
                </span>
            </div>
        @endif

        @if ($activeRequest)
            {{-- A requester's first question is where their request stands (visibility of status). --}}
            @php
                $moreOpen = $requestsInProgress->count() - 1;
                $stripColor = \App\Support\RequestStatuses::ALL[$activeRequest->status][1];
            @endphp
            @php
                $bagText = $activeRequest->units_needed . ' bag' . ($activeRequest->units_needed === 1 ? '' : 's');
                $place = $activeRequest->organization->org_name ?? 'the blood bank';
            @endphp
            {{-- One line: what, where, the state in two words, and how far along (step bar). --}}
            <a href="{{ route('ui.my-requests') }}" class="md-request" id="activeRequest"
               aria-label="Your request for {{ $bagText }} of {{ $activeRequest->blood_type_needed }} at {{ $place }}: {{ $activeStep['label'] }}, step {{ $activeStep['done'] }} of {{ $activeStep['of'] }}. {{ $moreOpen > 0 ? 'See all '.($moreOpen + 1).' open requests.' : 'See progress.' }}">
                <span class="ob-bt">{{ $activeRequest->blood_type_needed }}</span>
                <span class="md-request-main">
                    <span class="md-request-what">{{ $bagText }} · {{ $place }}</span>
                    <span class="md-request-hint">{{ $activeStep['hint'] }}</span>
                </span>
                <span class="md-request-state">
                    <span class="md-request-status"><span class="dot" style="background: {{ $stripColor }};"></span>{{ $activeStep['label'] }}</span>
                    <span class="md-steps" aria-hidden="true">
                        @for ($i = 1; $i <= $activeStep['of']; $i++)
                            <span style="{{ $i <= $activeStep['done'] ? 'background: ' . $stripColor . ';' : '' }}"></span>
                        @endfor
                    </span>
                </span>
                @if ($moreOpen > 0)
                    <span class="md-request-more" aria-hidden="true">+{{ $moreOpen }}</span>
                @endif
                <i class="bi bi-chevron-right md-request-go" aria-hidden="true"></i>
            </a>
        @endif

        @php
            // Without a donor card there are no donations or level to show yet (Hick's Law: fewer, relevant tiles).
            $tileCol = $donorProfile ? 'col-sm-6 col-xl-3' : 'col-sm-6';
        @endphp

        <!-- What matters today -->
        <div class="row g-3 mb-3">
            @if ($donorProfile)
            <div class="{{ $tileCol }}">
                <a href="{{ route('ui.donation-history') }}" class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:var(--bl-crimson-tint); color:var(--bl-crimson-accent);"><i class="bi bi-droplet-fill"></i></span>
                    <div>
                        <div class="ob-kpi-label">Donations</div>
                        <div class="ob-kpi-value">{{ number_format($stats['total_donations']) }}</div>
                        <div class="ob-kpi-caption">
                            @if ($stats['total_donations'] > 0)
                                {{ number_format($unitsDonated) }} unit{{ $unitsDonated === 1 ? '' : 's' }} given &middot; up to {{ number_format($livesSaved) }} people helped
                            @else
                                Your first donation will show here
                            @endif
                        </div>
                    </div>
                </a>
            </div>
            @endif

            <div class="{{ $tileCol }}">
                @if (! $donorProfile)
                    <a href="{{ route('donors.create') }}" class="ob-kpi">
                        <span class="ob-kpi-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="bi bi-person-plus-fill"></i></span>
                        <div>
                            <div class="ob-kpi-label">Donor card</div>
                            <div class="ob-kpi-value" style="font-size:1.2rem; line-height:1.6;">Become a donor</div>
                            <div class="ob-kpi-caption">Submit a donor card to offer help on requests</div>
                        </div>
                    </a>
                @else
                    <div class="ob-kpi">
                        <span class="ob-kpi-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="bi bi-calendar-check-fill"></i></span>
                        <div>
                            <div class="ob-kpi-label">You can donate</div>
                            @if (! $nextEligible)
                                <div class="ob-kpi-value" style="font-size:1.2rem; line-height:1.6;">Any time</div>
                                <div class="ob-kpi-caption">No donation on record yet</div>
                            @elseif ($nextEligible['ready'])
                                <div class="ob-kpi-value" style="font-size:1.2rem; line-height:1.6;">Now</div>
                                <div class="ob-kpi-caption">Last donated {{ $lastDonationDate }}, over {{ config('blood.donation_interval_months') }} months ago</div>
                            @else
                                <div class="ob-kpi-value" style="font-size:1.2rem; line-height:1.6;">{{ $nextEligible['date'] }}</div>
                                <div class="ob-kpi-caption">In {{ $nextEligible['days'] }} day{{ $nextEligible['days'] === 1 ? '' : 's' }} &middot; last donated {{ $lastDonationDate }}</div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            @if ($donorProfile)
            <div class="{{ $tileCol }}">
                <div class="ob-kpi" title="New Donor: 0 to 5 donations. Active Donor: 6 to 10. Gold Donor: 11 to 20. Elite Donor: 21 or more.">
                    <span class="ob-kpi-icon" style="background:var(--bl-crimson-tint); color:var(--bl-crimson-accent);"><i class="bi bi-award-fill"></i></span>
                    <div class="flex-grow-1" style="min-width:0;">
                        <div class="ob-kpi-label">Donor level</div>
                        <div class="ob-kpi-value" style="font-size:1.2rem; line-height:1.6;">{{ $donorStatus }}</div>
                        @if ($nextTier)
                            <div class="ob-kpi-caption">{{ $stats['total_donations'] }} of {{ $nextTier['target'] }} donations to {{ $nextTier['label'] }}</div>
                            <div class="md-meter" role="progressbar" aria-label="Progress to {{ $nextTier['label'] }}" aria-valuemin="0" aria-valuemax="{{ $nextTier['target'] }}" aria-valuenow="{{ $stats['total_donations'] }}">
                                <span style="width: {{ $nextTier['percent'] }}%;"></span>
                            </div>
                        @else
                            <div class="ob-kpi-caption">Highest level reached</div>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            <div class="{{ $tileCol }}">
                <a href="{{ route('ui.my-requests') }}" class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#FCF3D9; color:#8C5D00;"><i class="bi bi-clipboard2-pulse-fill"></i></span>
                    <div>
                        <div class="ob-kpi-label">Your open requests</div>
                        <div class="ob-kpi-value">{{ number_format($openRequests) }}</div>
                        <div class="ob-kpi-caption">
                            @if ($requestStats['total'] > 0)
                                {{ $requestStats['pending'] }} pending &middot; {{ $requestStats['awaiting_stock'] }} awaiting stock &middot; {{ $requestStats['fulfilled'] }} fulfilled
                            @else
                                You have not requested blood
                            @endif
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <div class="row g-3">
            <!-- Drives -->
            <div class="col-xl-8">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-geo-alt-fill"></i> Upcoming donation drives</p>
                        <a href="{{ route('ui.findDonationDrive') }}" class="ob-link">See all drives</a>
                    </div>

                    @if ($nearbyDrives->isNotEmpty())
                        <div class="row g-3">
                            <div class="col-md-7">
                                <div class="md-map">
                                    <div id="drivesMap"></div>
                                    {{-- Location is asked for only when the member wants it; it stays in the browser. --}}
                                    <button type="button" class="md-locate" id="mdLocate"><i class="bi bi-crosshair" aria-hidden="true"></i> <span>Show me on the map</span></button>
                                    <div class="md-map-legend">
                                        <span id="mdYouLegend" hidden><span class="sw" style="background:#2C6BA6;"></span>You</span>
                                        <span><span class="sw" style="background:#A6322F;"></span>Donation drive</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-5">
                                @foreach ($nearbyDrives as $i => $drive)
                                    <div class="md-drive" data-drive="{{ $i }}">
                                        <span class="mb-icon"><i class="bi bi-calendar-heart"></i></span>
                                        <div style="min-width:0;">
                                            <button type="button" class="md-drive-focus mb-row-title" title="Show on the map">{{ $drive['name'] }}</button>
                                            <div class="ob-muted">{{ $drive['org'] }}</div>
                                            <div class="ob-muted"><i class="bi bi-calendar3"></i> {{ $drive['date'] }} &middot; {{ $drive['time'] }}</div>
                                            <a href="{{ $drive['url'] }}" class="ob-link">Details and sign-up</a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        @include('partials.empty-state', ['icon' => 'calendar-x', 'title' => 'No drives scheduled right now', 'text' => 'New drives appear here as blood banks post them.'])
                    @endif
                </div>
            </div>

            <!-- Activity -->
            <div class="col-xl-4">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="bi bi-clock-history"></i> Recent activity</p>
                        <a href="{{ route('ui.activity-log') }}" class="ob-link">View all</a>
                    </div>
                    @forelse ($recentActivity as $activity)
                        @php [$iconBg, $iconColor] = $activityColors[$activity['color']] ?? $activityColors['muted']; @endphp
                        <div class="mb-row">
                            <span class="mb-icon" style="background:{{ $iconBg }}; color:{{ $iconColor }};"><i class="bi bi-{{ $activity['icon'] }}"></i></span>
                            <div class="flex-grow-1" style="min-width:0;">
                                <div class="d-flex justify-content-between gap-2">
                                    <span style="font-weight:700; font-size:.86rem;">{{ $activity['label'] }}</span>
                                    <span class="ob-muted" style="white-space:nowrap;" title="{{ $activity['at']->toDisplay()->format('M j, Y g:i A') }}">{{ $activity['at']->diffForHumans(null, true, true) }}</span>
                                </div>
                                <div class="ob-muted text-truncate">{{ $activity['desc'] }}</div>
                            </div>
                        </div>
                    @empty
                        @include('partials.empty-state', ['icon' => 'inbox', 'title' => 'No activity yet', 'text' => 'Your requests, donations and drive sign-ups will show here.', 'action' => ['url' => route('ui.findDonationDrive'), 'label' => 'Find a drive']])
                    @endforelse
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
    @if ($nearbyDrives->isNotEmpty())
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
            html: `<svg width="26" height="26" viewBox="0 0 24 24" fill="#A6322F"><path d="M12 2C7.6 2 4 5.6 4 10c0 6 8 12 8 12s8-6 8-12c0-4.4-3.6-8-8-8z"/></svg>`,
            iconSize: [26, 26],
            iconAnchor: [13, 26],
            popupAnchor: [0, -24],
        });

        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const driveMarkers = drives.map((drive) => {
            const marker = L.marker([drive.lat, drive.lng], { icon: driveIcon }).addTo(map);
            marker.bindPopup(`
                <div class="popup-title">${esc(drive.name)}</div>
                ${drive.org ? `<div class="popup-meta">${esc(drive.org)}</div>` : ''}
                <div class="popup-meta">${esc(drive.date)} &middot; ${esc(drive.time)}</div>
                <a href="${esc(drive.url)}" class="popup-btn">Details and sign-up</a>
            `);
            return marker;
        });

        if (drives.length > 1) {
            map.fitBounds(L.latLngBounds(drives.map((d) => [d.lat, d.lng])).pad(0.25), { maxZoom: 14 });
        }

        window.addEventListener('load', () => map.invalidateSize());

        // Clicking a drive in the list (or its name button, by keyboard) pans to it and opens its popup.
        // The "Details and sign-up" link is left to do its own job.
        document.querySelectorAll('.md-drive').forEach((row) => {
            row.addEventListener('click', (e) => {
                if (e.target.closest('a')) return;
                const marker = driveMarkers[Number(row.dataset.drive)];
                map.flyTo(marker.getLatLng(), 15, { duration: 0.6 });
                marker.openPopup();
            });
        });

        // Pin "You" only when the member asks: no permission prompt on page load (user control).
        const locate = document.getElementById('mdLocate');
        const locateText = locate.querySelector('span');
        if (!navigator.geolocation) {
            locate.hidden = true;
        }
        locate.addEventListener('click', () => {
            locate.disabled = true;
            locateText.textContent = 'Finding you…';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const here = [pos.coords.latitude, pos.coords.longitude];
                    const youIcon = L.divIcon({ className: 'you-pin-marker', iconSize: [16, 16] });
                    L.marker(here, { icon: youIcon }).addTo(map);
                    map.fitBounds(L.latLngBounds(drives.map((d) => [d.lat, d.lng]).concat([here])).pad(0.2), { maxZoom: 14 });
                    document.getElementById('mdYouLegend').hidden = false;
                    locateText.textContent = 'Showing you';
                },
                () => {
                    locate.disabled = false;
                    locateText.textContent = 'Location not available. Try again';
                },
                { timeout: 8000 }
            );
        });
    </script>
    @endif
    @endpush
</x-layouts.member>

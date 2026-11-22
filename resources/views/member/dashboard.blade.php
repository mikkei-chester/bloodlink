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
        $nextDrive = $nearbyDrives->first();
        $canDonate = $donorProfile && (! $nextEligible || $nextEligible['ready']);

        // One "next step" at the top, the most pressing first: a request in progress, then the donor card,
        // then whether they can give (Hick's Law: one clear action instead of four equal tiles).
        $next = match (true) {
            (bool) $activeRequest => 'request',
            ! $donorProfile => 'become',
            $cardStatus === 'rejected' => 'rejected',
            $canDonate => 'donate',
            default => 'wait',
        };
    @endphp

    <link rel="stylesheet" href="{{ asset('vendor/leaflet-1.9.4/leaflet.css') }}">

    <style>
        .md-avatar { width: 48px; height: 48px; border-radius: 50%; flex-shrink: 0; background: var(--bl-crimson); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; font-weight: 800; }

        /* Notification bell */
        .md-bell { position: relative; width: 44px; height: 44px; border-radius: 10px; background: #fff; border: 1px solid var(--bl-border-strong); color: var(--bl-text-2); display: flex; align-items: center; justify-content: center; font-size: 1.05rem; }
        .md-bell:hover, .md-bell:focus { background: var(--bl-hover); color: var(--bl-text); }
        .md-bell-badge { position: absolute; top: -6px; right: -6px; background: var(--bl-crimson); color: #fff; font-size: .72rem; font-weight: 700; min-width: 19px; height: 19px; padding: 0 4px; border-radius: 999px; display: flex; align-items: center; justify-content: center; border: 2px solid #fff; }
        .md-bell-menu { width: 320px; padding: .5rem; border: 1px solid var(--bl-border); border-radius: 12px; box-shadow: 0 12px 28px rgba(28,28,30,.12); }
        .md-bell-head { padding: .25rem .6rem .4rem; font-size: .8125rem; font-weight: 700; color: var(--bl-muted); }
        .md-bell-item { display: block; padding: .55rem .6rem; border-radius: 8px; text-decoration: none; color: inherit; }
        .md-bell-item:hover { background: var(--bl-hover); }
        .md-bell-title { font-weight: 700; font-size: .875rem; }
        .md-bell-when { font-size: .8125rem; color: var(--bl-faint); }

        /* Map + drive list */
        .md-map { position: relative; height: clamp(220px, calc(100vh - 28rem), 320px); border-radius: 12px; overflow: hidden; border: 1px solid var(--bl-border); background: var(--bl-track); }
        #drivesMap { height: 100%; width: 100%; }
        /* Placeholder while the map tiles download, so the panel never looks broken on slow data */
        .md-map.is-loading::after { content: ""; position: absolute; inset: 0; z-index: 450; pointer-events: none; background: linear-gradient(100deg, var(--bl-track) 30%, var(--bl-hover) 50%, var(--bl-track) 70%); background-size: 200% 100%; animation: mdShimmer 1.3s linear infinite; }
        @keyframes mdShimmer { from { background-position: 100% 0; } to { background-position: -100% 0; } }
        .md-map-legend { position: absolute; bottom: 10px; left: 10px; z-index: 500; background: #fff; border-radius: 8px; padding: .35rem .6rem; font-size: .8125rem; display: flex; gap: .8rem; box-shadow: 0 2px 8px rgba(28,28,30,.12); }
        .md-map-legend .sw { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: .3rem; }
        .md-locate { position: absolute; top: 10px; right: 10px; z-index: 500; display: inline-flex; align-items: center; gap: .35rem; min-height: 40px; border: 0; border-radius: 8px; background: #fff; color: var(--bl-text-2); font-size: .8125rem; font-weight: 600; padding: .35rem .75rem; box-shadow: 0 2px 8px rgba(28,28,30,.12); }
        .md-locate:hover { color: var(--bl-text); }
        .md-locate:focus-visible { outline: 2px solid var(--bl-crimson); outline-offset: 2px; }
        .md-locate[disabled] { cursor: default; opacity: .85; }
        .you-pin-marker { background: #2C6BA6; border: 3px solid #fff; border-radius: 50%; box-shadow: 0 0 0 2px rgba(44,107,166,.35); }
        .md-drive { display: flex; gap: .7rem; padding: .65rem .5rem; border-radius: 10px; cursor: pointer; transition: background-color 150ms ease; }
        .md-drive:hover { background: var(--bl-hover); }
        .md-drive.is-active { background: var(--bl-crimson-tint); }
        /* The drive to look at first, for someone who can give now */
        .md-drive.is-lead { background: var(--bl-crimson-tint); }
        .md-drive.is-lead .db-date { background: #fff; }
        .md-drive .mb-row-title { font-size: 1rem; }
        .md-act-title { min-width: 0; }
        .md-drive-focus { display: block; padding: 0; border: 0; background: none; color: inherit; text-align: left; }
        .md-drive-focus:focus-visible { outline: 2px solid var(--bl-crimson); outline-offset: 2px; border-radius: 4px; }
        .leaflet-popup-content .popup-title { font-weight: 700; font-size: .875rem; }
        .leaflet-popup-content .popup-meta { color: var(--bl-muted); font-size: .8125rem; }
        .leaflet-container a.popup-btn { display: inline-block; margin-top: .4rem; background: var(--bl-crimson); color: #fff; border-radius: 6px; padding: .3rem .65rem; font-size: .8125rem; font-weight: 600; text-decoration: none; }

        /* Activity feed */
        .md-act-title { font-weight: 700; font-size: .9rem; }
        .md-act-when { white-space: nowrap; }
    </style>

    <div class="ob db">

        <div class="ob-head">
            <x-avatar :user="auth()->user()" class="md-avatar" />
            <div class="me-auto">
                <h1>Welcome back, {{ strtok(auth()->user()->name, ' ') }}</h1>
                <p class="ob-head-sub">{{ now()->toDisplay()->format('l, F j') }}</p>
            </div>

            {{-- One header action; drives are one tap away in the sidebar and the drives panel below (Hick's Law).
                 Only one crimson button per screen: the next-step card below owns it, except for someone who is
                 already waiting on a request, whose next step is a plain "See progress". --}}
            <a href="{{ route('ui.request-donation') }}" class="ob-btn {{ $next === 'request' ? 'ob-btn-primary' : '' }}"><i class="ph ph-drop" aria-hidden="true"></i> Request blood</a>

            {{-- Phones use the bell in the top bar instead. --}}
            <div class="dropdown d-none d-md-block">
                <button class="md-bell" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications{{ $unreadCount > 0 ? ', ' . $unreadCount . ' unread' : '' }}">
                    <i class="ph ph-bell" aria-hidden="true"></i>
                    @if ($unreadCount > 0)
                        <span class="md-bell-badge">{{ $unreadCount }}</span>
                    @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end md-bell-menu">
                    <div class="md-bell-head">Notifications</div>
                    @forelse ($notifications as $notification)
                        <a href="{{ \App\Support\MemberNotificationLink::for($notification) }}" class="md-bell-item">
                            <div class="md-bell-title">{{ $notification->data['title'] ?? 'Notification' }}</div>
                            <div class="ob-muted">{{ $notification->data['subtitle'] ?? '' }}</div>
                            <div class="md-bell-when" title="{{ $notification->created_at->toDisplay()->format('M j, Y g:i A') }}">{{ $notification->created_at->diffForHumans() }}</div>
                        </a>
                    @empty
                        <div class="ob-muted px-2 py-2">No notifications yet.</div>
                    @endforelse
                    <a href="{{ route('ui.activity-log') }}" class="ob-link d-block text-center pt-2">View all activity</a>
                </div>
            </div>
        </div>

        @include('member.partials.ui')
        @include('partials.dashboard-ui')

        @if (blank(auth()->user()->city))
            {{-- Accounts made before city was required have none, and donor alerts match by city. --}}
            <div class="ob-alert ob-alert-warning" id="cityMissing" role="note">
                <i class="ph ph-map-pin" aria-hidden="true"></i>
                <span>
                    Add your city so blood banks and drives near you can be shown{{ $donorProfile ? ', and so you get told when your blood type is needed nearby' : '' }}.
                    <a href="{{ route('ui.profile') }}" style="color:inherit; text-decoration:underline;">Add it on My Profile</a>
                </span>
            </div>
        @endif

        <!-- Your next step: the one thing worth doing now -->
        @if ($next === 'request')
            {{-- A requester's first question is where their request stands (visibility of status). --}}
            @php
                $moreOpen = $requestsInProgress->count() - 1;
                $stripColor = \App\Support\RequestStatuses::ALL[$activeRequest->status][1];
                $bagText = $activeRequest->units_needed . ' bag' . ($activeRequest->units_needed === 1 ? '' : 's');
                $place = $activeRequest->organization->org_name ?? 'the blood bank';
            @endphp
            <a href="{{ route('ui.my-requests') }}" class="db-next is-lead" id="activeRequest"
               aria-label="Your request for {{ $bagText }} of {{ $activeRequest->blood_type_needed }} at {{ $place }}: {{ $activeStep['label'] }}, step {{ $activeStep['done'] }} of {{ $activeStep['of'] }}. {{ $moreOpen > 0 ? 'See all '.($moreOpen + 1).' open requests.' : 'See progress.' }}">
                <span class="db-next-icon" aria-hidden="true"><span class="ob-bt">{{ $activeRequest->blood_type_needed }}</span></span>
                <span class="db-next-body">
                    <span class="db-next-title d-block">{{ $bagText }} · {{ $place }}</span>
                    <span class="db-next-text d-block">{{ $activeStep['hint'] }}</span>
                    <span class="db-next-meta">
                        <span class="db-next-status"><span class="dot" style="background: {{ $stripColor }};"></span>{{ $activeStep['label'] }}</span>
                        <span class="db-steps" aria-hidden="true">
                            @for ($i = 1; $i <= $activeStep['of']; $i++)
                                <span style="{{ $i <= $activeStep['done'] ? 'background: ' . $stripColor . ';' : '' }}"></span>
                            @endfor
                        </span>
                        @if ($moreOpen > 0)
                            <span class="ob-muted" aria-hidden="true">+{{ $moreOpen }} more open</span>
                        @endif
                    </span>
                </span>
                <span class="ob-btn" aria-hidden="true">See progress <i class="ph ph-caret-right"></i></span>
            </a>
        @elseif ($next === 'become')
            <div class="db-next is-lead">
                <span class="db-next-icon is-ready" aria-hidden="true"><i class="ph ph-user-plus"></i></span>
                <div class="db-next-body">
                    <h2 class="db-next-title">Become a donor</h2>
                    <p class="db-next-text">Fill in your donor card once. Blood banks near you can then ask for your help when your type is needed.</p>
                </div>
                <div class="db-next-actions">
                    <a href="{{ route('donors.create') }}" class="ob-btn ob-btn-primary">Fill in your donor card</a>
                </div>
            </div>
        @elseif ($next === 'rejected')
            <div class="db-next is-lead">
                <span class="db-next-icon is-wait" aria-hidden="true"><i class="ph ph-user-focus"></i></span>
                <div class="db-next-body">
                    <h2 class="db-next-title">Your donor card was not approved</h2>
                    <p class="db-next-text">See the reviewer's note on your card to find out why.</p>
                </div>
                <div class="db-next-actions">
                    <a href="{{ route('donors.show', $donorProfile) }}" class="ob-btn ob-btn-primary">Open your donor card</a>
                </div>
            </div>
        @elseif ($next === 'donate')
            <div class="db-next is-lead">
                <span class="db-next-icon is-ready" aria-hidden="true"><i class="ph ph-calendar-check"></i></span>
                <div class="db-next-body">
                    <h2 class="db-next-title">You can donate now</h2>
                    <p class="db-next-text">
                        @if ($nextDrive)
                            Next drive: <strong>{{ $nextDrive['name'] }}</strong>, {{ $nextDrive['date'] }} &middot; {{ $nextDrive['time'] }}{{ $nextDrive['org'] ? ', ' . $nextDrive['org'] : '' }}.
                        @elseif ($lastDonationDate)
                            Your last donation was on {{ $lastDonationDate }}, over {{ config('blood.donation_interval_months') }} months ago.
                        @else
                            No donation on record yet. Your first one will show here.
                        @endif
                    </p>
                </div>
                <div class="db-next-actions">
                    @if ($nextDrive)
                        <a href="{{ $nextDrive['url'] }}" class="ob-btn ob-btn-primary">See the drive</a>
                    @endif
                    <a href="{{ route('ui.findDonationDrive') }}" class="ob-btn {{ $nextDrive ? '' : 'ob-btn-primary' }}">{{ $nextDrive ? 'All drives' : 'Find a drive' }}</a>
                </div>
            </div>
        @else
            <div class="db-next is-calm">
                <span class="db-next-icon is-wait" aria-hidden="true"><i class="ph ph-hourglass-medium"></i></span>
                <div class="db-next-body">
                    <h2 class="db-next-title">You can donate again on {{ $nextEligible['date'] }}</h2>
                    <p class="db-next-text">In {{ $nextEligible['days'] }} day{{ $nextEligible['days'] === 1 ? '' : 's' }}. Your body needs {{ config('blood.donation_interval_months') }} months between donations; your last one was on {{ $lastDonationDate }}.</p>
                    @php
                        $waitDays = max(1, (int) config('blood.donation_interval_months') * 30);
                        $waited = max(0, min(100, (int) round((1 - $nextEligible['days'] / $waitDays) * 100)));
                    @endphp
                    <div class="db-next-meta">
                        <div class="db-meter" role="progressbar" aria-label="How much of the waiting period has passed" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $waited }}"><span style="width: {{ $waited }}%;"></span></div>
                        <span class="ob-muted">{{ $waited }}% of the wait is over</span>
                    </div>
                </div>
                <div class="db-next-actions">
                    <a href="{{ route('ui.donation-history') }}" class="ob-btn">Your donations</a>
                </div>
            </div>
        @endif

        @php
            $stripItems = [];
            if ($donorProfile) {
                $stripItems[] = 'donations';
                $stripItems[] = 'level';
                if ($next === 'request') $stripItems[] = 'eligible';
            } elseif ($next === 'request') {
                $stripItems[] = 'become';
            }
            // A tile of zeros says nothing: requests appear once there is one to count.
            if ($requestStats['total'] > 0) {
                $stripItems[] = 'requests';
            }
        @endphp

        <!-- Your numbers, in one strip (none at all for a new member with nothing to count) -->
        @if ($stripItems)
        <div class="db-strip" style="--db-cols: {{ count($stripItems) }};">
            @foreach ($stripItems as $item)
                @if ($item === 'donations')
                    <a href="{{ route('ui.donation-history') }}" class="db-stat">
                        <div class="db-stat-label">Donations</div>
                        <div class="db-stat-value">{{ number_format($stats['total_donations']) }}</div>
                        <div class="db-stat-caption">
                            @if ($stats['total_donations'] > 0)
                                {{ number_format($unitsDonated) }} bag{{ $unitsDonated === 1 ? '' : 's' }} given &middot; up to {{ number_format($livesSaved) }} people helped
                            @elseif ($lastDonationDate)
                                {{-- The card can carry a last-donation date the member entered; none has been recorded here yet. --}}
                                None recorded on BloodLink yet
                            @else
                                Your first donation will show here
                            @endif
                        </div>
                    </a>
                @elseif ($item === 'level')
                    <div class="db-stat" title="New Donor: 0 to 5 donations. Active Donor: 6 to 10. Gold Donor: 11 to 20. Elite Donor: 21 or more.">
                        <div class="db-stat-label">Donor level</div>
                        <div class="db-stat-value is-word">{{ $donorStatus }}</div>
                        @if ($nextTier)
                            <div class="db-stat-caption">{{ $stats['total_donations'] }} of {{ $nextTier['target'] }} donations to {{ $nextTier['label'] }}</div>
                            <div class="db-meter" role="progressbar" aria-label="Progress to {{ $nextTier['label'] }}" aria-valuemin="0" aria-valuemax="{{ $nextTier['target'] }}" aria-valuenow="{{ $stats['total_donations'] }}">
                                <span style="width: {{ $nextTier['percent'] }}%;"></span>
                            </div>
                        @else
                            <div class="db-stat-caption">Highest level reached</div>
                        @endif
                    </div>
                @elseif ($item === 'eligible')
                    <div class="db-stat">
                        <div class="db-stat-label">You can donate</div>
                        @if ($cardStatus === 'rejected')
                            <div class="db-stat-value is-word">Not yet</div>
                            <div class="db-stat-caption">Your donor card was not accepted</div>
                        @elseif ($canDonate)
                            <div class="db-stat-value is-word">{{ $nextEligible ? 'Now' : 'Any time' }}</div>
                            <div class="db-stat-caption">{{ $lastDonationDate ? 'Last donated ' . $lastDonationDate : 'No donation on record yet' }}</div>
                        @else
                            <div class="db-stat-value is-word">{{ $nextEligible['date'] }}</div>
                            <div class="db-stat-caption">In {{ $nextEligible['days'] }} day{{ $nextEligible['days'] === 1 ? '' : 's' }}</div>
                        @endif
                    </div>
                @elseif ($item === 'become')
                    <a href="{{ route('donors.create') }}" class="db-stat">
                        <div class="db-stat-label">Donor card</div>
                        <div class="db-stat-value is-word">Become a donor</div>
                        <div class="db-stat-caption">So you can offer help on requests</div>
                    </a>
                @else
                    <a href="{{ route('ui.my-requests') }}" class="db-stat">
                        <div class="db-stat-label">Your open requests</div>
                        <div class="db-stat-value">{{ number_format($openRequests) }}</div>
                        <div class="db-stat-caption">{{ $requestStats['pending'] }} pending &middot; {{ $requestStats['awaiting_stock'] }} awaiting stock &middot; {{ $requestStats['fulfilled'] }} fulfilled</div>
                    </a>
                @endif
            @endforeach
        </div>
        @endif

        {{-- No drives: one slim line, and the activity below gets the full width. With drives: the map and list. --}}
        @if ($nearbyDrives->isEmpty())
            <div class="db-slim">
                <i class="ph ph-calendar-x" aria-hidden="true"></i>
                <div class="db-slim-text">
                    <strong>No drives scheduled right now</strong>
                    <span class="ob-muted">New drives appear here as blood banks post them.</span>
                </div>
                <a href="{{ route('ui.findDonationDrive') }}" class="ob-link">See all drives</a>
            </div>
        @endif

        <div class="row g-3">
            @if ($nearbyDrives->isNotEmpty())
            <!-- Drives -->
            <div class="col-xl-8">
                <div class="ob-panel h-100 {{ $canDonate ? '' : 'db-ref' }}">
                    <div class="ob-panel-head">
                        <h2 class="ob-panel-title"><i class="ph ph-map-pin" aria-hidden="true"></i> Upcoming donation drives</h2>
                        <a href="{{ route('ui.findDonationDrive') }}" class="ob-link">See all drives</a>
                    </div>

                    @if ($nearbyDrives->isNotEmpty())
                        <div class="row g-3">
                            <div class="col-lg-7">
                                @foreach ($nearbyDrives as $i => $drive)
                                    <div class="md-drive {{ $canDonate && $loop->first ? 'is-lead' : '' }}" data-drive="{{ $i }}">
                                        {{-- The date leads: when is the first thing anyone asks about a drive. --}}
                                        <div class="db-date" aria-hidden="true">
                                            <span class="m">{{ substr($drive['date'], 0, 3) }}</span>
                                            <span class="d">{{ (int) substr($drive['date'], 4, 2) }}</span>
                                        </div>
                                        <div style="min-width:0;">
                                            <button type="button" class="md-drive-focus mb-row-title" title="Show on the map">{{ $drive['name'] }}</button>
                                            <div class="ob-muted">{{ $drive['org'] }}</div>
                                            <div class="ob-muted"><span class="visually-hidden">{{ $drive['date'] }} &middot; </span>{{ $drive['time'] }}</div>
                                            <a href="{{ $drive['url'] }}" class="ob-link">Details and sign-up</a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="col-lg-5">
                                <div class="md-map is-loading" id="mdMap">
                                    <div id="drivesMap"></div>
                                    {{-- Location is asked for only when the member wants it; it stays in the browser. --}}
                                    <button type="button" class="md-locate" id="mdLocate"><i class="ph ph-crosshair" aria-hidden="true"></i> <span>Show me on the map</span></button>
                                    <div class="md-map-legend">
                                        <span id="mdYouLegend" hidden><span class="sw" style="background:#2C6BA6;"></span>You</span>
                                        <span><span class="sw" style="background:#A6322F;"></span>Donation drive</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            @endif

            <!-- Activity -->
            <div class="{{ $nearbyDrives->isNotEmpty() ? 'col-xl-4' : 'col-12' }}">
                <div class="ob-panel db-ref h-100">
                    <div class="ob-panel-head">
                        <h2 class="ob-panel-title"><i class="ph ph-clock-counter-clockwise" aria-hidden="true"></i> Recent activity</h2>
                        <a href="{{ route('ui.activity-log') }}" class="ob-link">View all</a>
                    </div>
                    @forelse ($recentActivity as $activity)
                        @php [$iconBg, $iconColor] = $activityColors[$activity['color']] ?? $activityColors['muted']; @endphp
                        <div class="mb-row">
                            <span class="mb-icon" style="background:{{ $iconBg }}; color:{{ $iconColor }};"><i class="{{ \App\Support\Icons::classes($activity['icon']) }}" aria-hidden="true"></i></span>
                            <div class="flex-grow-1" style="min-width:0;">
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="md-act-title text-truncate" title="{{ $activity['label'] }}">{{ $activity['label'] }}</span>
                                    <span class="ob-muted md-act-when" title="{{ $activity['at']->toDisplay()->format('M j, Y g:i A') }}">{{ $activity['at']->diffForHumans(null, true, true) }}</span>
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
    <script src="{{ asset('vendor/leaflet-1.9.4/leaflet.js') }}"></script>
    <script nonce="{{ Vite::cspNonce() }}">
        const drives = @json($nearbyDrives);

        // Open on the drives themselves.
        const map = L.map('drivesMap', { zoomControl: true }).setView([drives[0].lat, drives[0].lng], 13);

        // The shimmer placeholder stays until the first tiles arrive (or gives up after a few seconds).
        const mapBox = document.getElementById('mdMap');
        const mapReady = () => mapBox.classList.remove('is-loading');
        setTimeout(mapReady, 6000);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).once('load', mapReady).addTo(map);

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

        // Clicking a drive in the list (or its name button, by keyboard) pans to it, opens its popup
        // and marks the row, so the list and the map clearly point at the same drive.
        // The "Details and sign-up" link is left to do its own job.
        const rows = document.querySelectorAll('.md-drive');
        const still = document.documentElement.dataset.motion === 'reduce' || matchMedia('(prefers-reduced-motion: reduce)').matches;
        rows.forEach((row) => {
            row.addEventListener('click', (e) => {
                if (e.target.closest('a')) return;
                const marker = driveMarkers[Number(row.dataset.drive)];
                rows.forEach((r) => r.classList.toggle('is-active', r === row));
                if (still) {
                    map.setView(marker.getLatLng(), 15);
                } else {
                    map.flyTo(marker.getLatLng(), 15, { duration: 0.6 });
                }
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

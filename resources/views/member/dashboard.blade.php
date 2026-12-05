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
        .md-bell-when { font-size: .8125rem; color: var(--bl-muted); }

        /* Drive rows: the whole row opens the drive */
        .md-drive { display: flex; align-items: center; gap: .85rem; padding: .75rem .75rem; border-radius: 10px; color: inherit; text-decoration: none; transition: background-color 150ms ease; }
        .md-drive:hover { background: var(--bl-hover); color: inherit; }
        .md-drive:focus-visible { outline: 2px solid var(--bl-crimson); outline-offset: 2px; }
        /* The drive to look at first, for someone who can give now */
        .md-drive.is-lead { background: var(--bl-crimson-tint); }
        .md-drive.is-lead .db-date { background: #fff; }
        .md-drive .mb-row-title { font-size: 1rem; }
        .md-drive-go { margin-left: auto; white-space: nowrap; font-size: .875rem; font-weight: 700; color: var(--bl-crimson); }

        /* Activity feed */
        .md-act-title { min-width: 0; font-weight: 700; font-size: .9rem; }
        .md-act-when { white-space: nowrap; }
    </style>

    <div class="ob db">

        <div class="ob-head">
            <x-avatar :user="auth()->user()" class="md-avatar" />
            <div class="me-auto">
                <h1>{{ $welcomeBack ? 'Welcome back' : 'Welcome' }}, {{ strtok(auth()->user()->name, ' ') }}</h1>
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
        {{-- Here, under the header band, not above it: on phones the band continues the top bar (see partials.verify-email-banner). --}}
        @include('partials.verify-email-banner', ['inline' => true])
        @include('partials.saved-copy-bar', ['inline' => true])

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
                        <h2 class="ob-panel-title"><i class="ph ph-calendar-heart" aria-hidden="true"></i> Upcoming donation drives</h2>
                        <a href="{{ route('ui.findDonationDrive') }}" class="ob-link">See all drives</a>
                    </div>

                    @foreach ($nearbyDrives as $drive)
                        <a href="{{ $drive['url'] }}" class="md-drive {{ $canDonate && $next !== 'donate' && $loop->first ? 'is-lead' : '' }}">
                            {{-- The date leads: when is the first thing anyone asks about a drive. The first row is tinted only when the
                                 lead card above is about something else; "You can donate now" already names this drive. --}}
                            <span class="db-date" aria-hidden="true">
                                <span class="m">{{ substr($drive['date'], 0, 3) }}</span>
                                <span class="d">{{ (int) substr($drive['date'], 4, 2) }}</span>
                            </span>
                            <span style="min-width:0;">
                                <span class="mb-row-title d-block">{{ $drive['name'] }}</span>
                                @if ($drive['org'])<span class="ob-muted d-block">{{ $drive['org'] }}</span>@endif
                                <span class="ob-muted d-block"><span class="visually-hidden">{{ $drive['date'] }}, </span>{{ $drive['time'] }}</span>
                            </span>
                            <span class="md-drive-go"><span class="d-none d-sm-inline">Details and sign-up</span> <i class="ph ph-caret-right" aria-hidden="true"></i></span>
                        </a>
                    @endforeach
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

</x-layouts.member>

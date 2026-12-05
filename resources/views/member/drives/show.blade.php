<x-layouts.member heading="Donation Drive Details" subheading="Everything you need to know before you donate.">

    @php
        $eligibility = [
            'Aged 16–65 years old',
            'Weigh at least 50 kg (110 lbs)',
            'Feeling well and in good health',
            'No tattoo or piercing in the last 12 months',
            'Had a full meal within the last 4 hours',
            'Not currently pregnant or breastfeeding',
        ];

        $bringList = [
            'A valid government-issued ID',
            'Your donor card, if you have one',
            'A list of any medications you\'re taking',
        ];

        $isActive = in_array($drive['status'], ['upcoming', 'ongoing'], true);
        $statusMeta = [
            'ongoing'   => ['Happening now', 'ob-badge-green'],
            'completed' => ['Ended', 'ob-badge-grey'],
            'cancelled' => ['Cancelled', 'ob-badge-red'],
        ];
        $statusBadge = $statusMeta[$drive['status']] ?? null;
        $placesPct = $drive['max_signups'] ? min(100, (int) round($drive['signup_count'] / $drive['max_signups'] * 100)) : null;
        [$month, $day] = explode(' ', str_replace(',', '', $drive['date'])) + [null, null];
    @endphp

    @if ($drive['has_pin'])
        <link rel="stylesheet" href="{{ asset('vendor/leaflet-1.9.4/leaflet.css') }}">
    @endif

    <style>
        .dv-back { display: inline-flex; }
        /* On a phone the top bar already has a Back button */
        @media (max-width: 767.98px) { .dv-back { display: none; } }

        .dv-hero { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.25rem; }
        .dv-date { width: 64px; flex-shrink: 0; text-align: center; background: var(--bl-crimson); color: #fff; border-radius: 16px; padding: .55rem 0; line-height: 1.05; }
        .dv-date .m { display: block; font-size: .7rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; opacity: .85; }
        .dv-date .d { display: block; font-size: 1.6rem; font-weight: 800; }
        .dv-title { font-weight: 800; font-size: 1.45rem; margin: .1rem 0 .25rem; letter-spacing: -.01em; display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; }
        .dv-meta { display: flex; flex-wrap: wrap; gap: .2rem 1.1rem; color: var(--bl-muted); font-size: .84rem; }
        .dv-meta i { margin-right: .2rem; }
        .dv-share { margin-left: auto; align-self: flex-start; }

        /* Sign-up: the one thing to do on this page, in the tinted band */
        .dv-cta { background: var(--bl-crimson-tint); border-radius: 14px; padding: 1rem; margin-bottom: 1.25rem; }
        .dv-cta-card { background: #fff; border-radius: 12px; padding: 1rem 1.1rem; display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap; }
        .dv-cta-info { flex: 1 1 260px; min-width: 0; }
        .dv-cta-title { font-weight: 700; font-size: 1.02rem; margin: 0 0 .2rem; display: flex; align-items: center; gap: .4rem; }
        .dv-cta-title i { color: var(--bl-crimson-accent); }
        .dv-cta-text { color: var(--bl-text-2); font-size: .86rem; margin: 0; }
        .dv-places { margin-top: .7rem; max-width: 340px; }
        .dv-places .ob-bar-track { height: 8px; }
        .dv-places-label { font-size: .78rem; color: var(--bl-muted); margin-top: .3rem; }
        .dv-btn { min-width: 150px; padding: .65rem 1.4rem; font-size: .9rem; }
        .dv-cta-note { font-weight: 700; font-size: .88rem; color: var(--bl-text-2); }
        .dv-cta-foot { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-top: .8rem; font-size: .84rem; color: var(--bl-text-2); }
        .dv-note { font-size: .85rem; margin: .6rem 0 0; color: var(--bl-muted); }
        .dv-note.is-error { color: var(--bl-crimson); font-weight: 600; }
        @media (max-width: 575.98px) { .dv-cta-card form, .dv-btn { width: 100%; } }

        /* Small outline buttons (calendar, map links); the class name is shared with the tests */
        .fddd-cal-btn { display: inline-flex; align-items: center; gap: .3rem; border: 1px solid var(--bl-border-strong); background: #fff; color: var(--bl-text-2); border-radius: 8px; padding: .32rem .7rem; font-size: .8rem; font-weight: 600; text-decoration: none; }
        .fddd-cal-btn:hover { background: var(--bl-hover); color: var(--bl-text); }

        .dv-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 1.25rem; align-items: start; }
        .dv-layout > div { display: flex; flex-direction: column; gap: 1.25rem; min-width: 0; }
        @media (max-width: 991.98px) { .dv-layout { grid-template-columns: minmax(0, 1fr); } }

        .dv-text { color: var(--bl-text-2); font-size: .9rem; line-height: 1.6; margin: 0; white-space: pre-line; }
        .fdd-tag { display: inline-flex; min-width: 42px; height: 30px; padding: 0 .55rem; align-items: center; justify-content: center; border-radius: 8px; background: var(--bl-crimson-tint); color: var(--bl-crimson); font-weight: 800; font-size: .84rem; }
        .dv-tags { display: flex; flex-wrap: wrap; gap: .4rem; }

        .dv-lists { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
        @media (max-width: 575.98px) { .dv-lists { grid-template-columns: 1fr; } }
        .dv-list-title { font-size: .7rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--bl-muted); margin: 0 0 .5rem; }
        .dv-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: .45rem; }
        .dv-list li { display: flex; align-items: flex-start; gap: .5rem; font-size: .86rem; color: var(--bl-text-2); }
        .dv-list i { color: #2F7B4C; font-size: 1rem; margin-top: .1rem; flex-shrink: 0; }
        .dv-organizer { margin-top: 1rem; background: var(--bl-inset); border: 1px solid var(--bl-neutral); border-radius: 10px; padding: .7rem .85rem; font-size: .86rem; color: var(--bl-text-2); display: flex; gap: .5rem; }
        .dv-organizer i { color: var(--bl-crimson-accent); font-size: 1.05rem; margin-top: .1rem; }

        .dv-map { height: 200px; border-radius: 10px; overflow: hidden; margin-bottom: .8rem; }
        #fdddMap { height: 100%; width: 100%; }
        .leaflet-popup-content .popup-title { font-weight: 700; font-size: .82rem; }
        .dv-loc { display: flex; align-items: flex-start; gap: .6rem; font-size: .86rem; color: var(--bl-text-2); padding: .45rem 0; border-bottom: 1px solid var(--bl-divider); }
        .dv-loc:last-of-type { border-bottom: 0; }
        .dv-loc i { color: var(--bl-crimson-accent); font-size: 1rem; margin-top: .1rem; flex-shrink: 0; }
    </style>

    <div class="ob">
        <a href="{{ route('ui.findDonationDrive') }}" class="ob-back dv-back"><i class="ph ph-caret-left"></i> Back to drives</a>

        @include('member.partials.ui')

        {{-- What, who, when --}}
        <div class="dv-hero">
            <div class="dv-date" aria-hidden="true"><span class="m">{{ $month }}</span><span class="d">{{ $day }}</span></div>
            <div style="min-width:0;">
                <div class="ob-eyebrow">{{ $drive['org'] }} &middot; Donation drive</div>
                <h1 class="dv-title">
                    {{ $drive['name'] }}
                    @if ($statusBadge)
                        <span class="ob-badge {{ $statusBadge[1] }}">{{ $statusBadge[0] }}</span>
                    @endif
                </h1>
                <div class="dv-meta">
                    <span><i class="ph ph-calendar-blank"></i>{{ $drive['date'] }}</span>
                    <span><i class="ph ph-clock"></i>{{ $drive['time'] }}</span>
                    <span><i class="ph ph-map-pin"></i>{{ $drive['city'] }}</span>
                </div>
            </div>
            <button type="button" class="ob-btn ob-btn-sm dv-share" id="fdddShareBtn"><i class="ph ph-share-network"></i> <span>Share</span></button>
        </div>

        {{-- Sign up --}}
        <section class="dv-cta" aria-label="Sign up">
            <div class="dv-cta-card" id="driveCta"
                 data-title-in="You're signed up" data-title-out="Ready to Donate?"
                 data-text-in="See you on {{ $drive['date'] }}. We'll remind you the day before and that morning."
                 data-text-out="Sign up so the organizer knows to expect you. Walk-ins are welcome too."
                 data-max="{{ $drive['max_signups'] ?? '' }}">
                <div class="dv-cta-info">
                    @if ($drive['signed_up'])
                        <p class="dv-cta-title" data-cta-title><i class="ph-fill ph-check-circle"></i> <span>You're signed up</span></p>
                    @elseif ($isActive)
                        <p class="dv-cta-title" data-cta-title><i class="ph ph-heart"></i> <span>Ready to Donate?</span></p>
                    @else
                        <p class="dv-cta-title" data-cta-title><i class="ph ph-calendar-x"></i> <span>{{ $drive['status'] === 'cancelled' ? 'Drive cancelled' : 'Drive ended' }}</span></p>
                    @endif
                    <p class="dv-cta-text">
                        <span data-cta-text>
                            @if ($drive['status'] === 'cancelled')
                                This drive was cancelled by the organizer.
                            @elseif ($drive['status'] === 'completed')
                                This drive has ended. {{ $drive['donations_logged'] }} donation(s) were logged.
                            @elseif ($drive['signed_up'])
                                See you on {{ $drive['date'] }}. We'll remind you the day before and that morning.
                            @else
                                Sign up so the organizer knows to expect you. Walk-ins are welcome too.
                            @endif
                        </span>
                    </p>
                    @if ($isActive)
                        <div class="dv-places">
                            @if ($placesPct !== null)
                                <div class="ob-bar-track" aria-hidden="true"><div class="ob-bar-fill" data-cta-bar style="width: {{ $placesPct }}%;"></div></div>
                            @endif
                            <div class="dv-places-label"><span data-cta-count>{{ $drive['signup_count'] }}</span>{{ $drive['max_signups'] ? ' of ' . $drive['max_signups'] . ' places taken' : ' signed up so far' }}.</div>
                        </div>
                    @endif
                </div>
                <div>
                    @if ($drive['signups_open'] && ($drive['signed_up'] || ! $drive['is_full']))
                        {{-- One form that is either "Sign up" or "Cancel sign-up". It shows the new state the moment it is
                             pressed (data-optimistic, see the script below) and goes back if the server says no. --}}
                        <form method="POST" id="driveForm" data-optimistic
                              action="{{ $drive['signed_up'] ? route('ui.drives.signup.cancel', $drive['id']) : route('ui.drives.signup', $drive['id']) }}"
                              data-signup-url="{{ route('ui.drives.signup', $drive['id']) }}"
                              data-cancel-url="{{ route('ui.drives.signup.cancel', $drive['id']) }}"
                              data-signed-up="{{ $drive['signed_up'] ? 1 : 0 }}">
                            @csrf
                            <input type="hidden" name="_method" value="DELETE" data-method-field @disabled(! $drive['signed_up'])>
                            <button type="submit" class="ob-btn dv-btn {{ $drive['signed_up'] ? '' : 'ob-btn-primary' }}">{{ $drive['signed_up'] ? 'Cancel sign-up' : 'Sign up' }}</button>
                        </form>
                    @elseif ($drive['signed_up'])
                        <span class="dv-cta-note"><i class="ph ph-check"></i> Signed up</span>
                    @elseif (! $drive['signups_open'])
                        <span class="dv-cta-note">Sign-up closed</span>
                    @else
                        <button type="button" class="ob-btn dv-btn" disabled>No places left</button>
                    @endif
                </div>
            </div>

            @if ($isActive)
                <div class="dv-cta-foot" id="driveCalendar">
                    <span><i class="ph ph-calendar-plus"></i> Add to your calendar:</span>
                    <a href="{{ $drive['calendar_google'] }}" class="fddd-cal-btn" target="_blank" rel="noopener">Google Calendar</a>
                    <a href="{{ route('ui.drives.calendar', $drive['id']) }}" class="fddd-cal-btn">Phone or other calendar (.ics)</a>
                </div>
            @endif
            <p class="dv-note" id="driveNote" role="status" aria-live="polite" hidden></p>
        </section>

        <div class="dv-layout">
            <div>
                @if ($drive['signed_up'] && $isActive)
                    <div id="driveQr">@include('partials.checkin-qr', ['user' => auth()->user()])</div>
                @endif

                <section class="ob-panel">
                    <div class="ob-panel-head"><h2 class="ob-panel-title"><i class="ph ph-info"></i> About this drive</h2></div>
                    <p class="dv-text">{{ $drive['description'] }}</p>
                </section>

                <section class="ob-panel">
                    <div class="ob-panel-head"><h2 class="ob-panel-title"><i class="ph ph-clipboard-text"></i> Before you go</h2></div>
                    <div class="dv-lists">
                        <div>
                            <h3 class="dv-list-title">You can donate if you are</h3>
                            <ul class="dv-list">
                                @foreach ($eligibility as $item)
                                    <li><i class="ph-fill ph-check-circle" aria-hidden="true"></i> <span>{{ $item }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                        <div>
                            <h3 class="dv-list-title">What to bring</h3>
                            <ul class="dv-list">
                                @foreach ($bringList as $item)
                                    <li><i class="ph-fill ph-check-circle" aria-hidden="true"></i> <span>{{ $item }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    @if ($drive['donor_notes'])
                        <div class="dv-organizer" id="driveDonorNotes">
                            <i class="ph ph-chat-text" aria-hidden="true"></i>
                            <span><strong>From the organizer:</strong> {{ $drive['donor_notes'] }}</span>
                        </div>
                    @endif
                </section>
            </div>

            <div>
                <section class="ob-panel">
                    <div class="ob-panel-head"><h2 class="ob-panel-title"><i class="ph ph-drop"></i> Blood types needed</h2></div>
                    @if ($drive['types'] === [])
                        <p class="dv-text">All blood types are welcome.</p>
                    @else
                        <div class="dv-tags">
                            @foreach ($drive['types'] as $type)
                                <span class="fdd-tag">{{ $type }}</span>
                            @endforeach
                        </div>
                        <p class="ob-muted mt-2 mb-0">
                            {{ $drive['types_source'] === 'organizer' ? 'Chosen by the organizer.' : 'Types the organizer is low on right now.' }}
                            Every type is still welcome.
                        </p>
                    @endif
                </section>

                <section class="ob-panel">
                    <div class="ob-panel-head"><h2 class="ob-panel-title"><i class="ph ph-map-pin"></i> Location &amp; contact</h2></div>
                    @if ($drive['has_pin'])
                        <div class="dv-map"><div id="fdddMap" class="bl-map-wait"></div></div>
                    @endif
                    <div class="dv-loc"><i class="ph ph-map-trifold" aria-hidden="true"></i> <span>{{ $drive['address'] }}</span></div>
                    <div class="dv-loc"><i class="ph ph-phone" aria-hidden="true"></i> <span>{{ $drive['contact_name'] ? $drive['contact_name'].' · ' : '' }}{{ $drive['contact_phone'] }}</span></div>
                    @if ($drive['map_links'])
                        {{-- Opens Google Maps in a new tab; nothing goes to Google unless clicked (see /privacy). --}}
                        <div class="d-flex flex-wrap gap-2 mt-2" id="driveMapLinks">
                            <a href="{{ $drive['map_links']['directions'] }}" class="fddd-cal-btn" target="_blank" rel="noopener" aria-label="Directions to {{ $drive['name'] }} in Google Maps (opens in a new tab)"><i class="ph ph-navigation-arrow"></i> Directions</a>
                            <a href="{{ $drive['map_links']['street_view'] }}" class="fddd-cal-btn" target="_blank" rel="noopener" aria-label="See the street around {{ $drive['name'] }} in Google Street View (opens in a new tab)"><i class="ph ph-person-simple-walk"></i> Street View</a>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </div>

    @push('scripts')
    @if ($drive['has_pin'])
        <script src="{{ asset('vendor/leaflet-1.9.4/leaflet.js') }}"></script>
    @endif
    <script nonce="{{ Vite::cspNonce() }}">
        @if ($drive['has_pin'])
        (function () {
            const lat = {{ $drive['lat'] }};
            const lng = {{ $drive['lng'] }};

            const map = L.map('fdddMap', {
                zoomControl: false,
                dragging: false,
                scrollWheelZoom: false,
                doubleClickZoom: false,
            }).setView([lat, lng], 15);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            }).addTo(map);

            const driveIcon = L.divIcon({
                className: '',
                html: `<svg width="26" height="26" viewBox="0 0 24 24" fill="#A6322F"><path d="M12 2C7.6 2 4 5.6 4 10c0 6 8 12 8 12s8-6 8-12c0-4.4-3.6-8-8-8z"/></svg>`,
                iconSize: [26, 26], iconAnchor: [13, 26], popupAnchor: [0, -24],
            });

            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            L.marker([lat, lng], { icon: driveIcon, title: @json($drive['name']), alt: @json($drive['name']) })
                .addTo(map)
                .bindPopup('<div class="popup-title">' + esc(@json($drive['name'])) + '</div>');
        })();
        @endif

        // Share: the phone's share sheet, or copy the link and say so on the button.
        document.getElementById('fdddShareBtn')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            const label = button.querySelector('span');
            const shareData = {
                title: @json($drive['name']),
                text: 'Check out this blood donation drive on BloodLink.',
                url: window.location.href,
            };

            if (navigator.share) {
                try { await navigator.share(shareData); } catch (e) { /* cancelled */ }
                return;
            }
            try {
                await navigator.clipboard.writeText(window.location.href);
                label.textContent = 'Link copied';
            } catch (e) {
                label.textContent = 'Copy the address bar link';
            }
            setTimeout(() => { label.textContent = 'Share'; }, 2500);
        });

        // Sign up / Cancel sign-up: the panel changes the moment the button is pressed and app.js sends it
        // in the background (data-optimistic). If the server refuses (full, closed) or cannot be reached,
        // the panel goes back to how it was and says why. A new sign-up reloads once the server has
        // accepted it, because the check-in QR code is drawn from the server's page.
        (function () {
            const form = document.getElementById('driveForm');
            const cta = document.getElementById('driveCta');
            const note = document.getElementById('driveNote');
            if (!form || !cta) return;

            const title = cta.querySelector('[data-cta-title]');
            const text = cta.querySelector('[data-cta-text]');
            const count = cta.querySelector('[data-cta-count]');
            const bar = cta.querySelector('[data-cta-bar]');
            const max = Number(cta.dataset.max) || 0;
            const method = form.querySelector('[data-method-field]');
            const button = form.querySelector('button');
            const qr = document.getElementById('driveQr');
            let before = null;

            const show = (signedUp, places) => {
                title.innerHTML = signedUp ? '<i class="ph-fill ph-check-circle"></i> <span></span>' : '<i class="ph ph-heart"></i> <span></span>';
                title.querySelector('span').textContent = signedUp ? cta.dataset.titleIn : cta.dataset.titleOut;
                text.textContent = signedUp ? cta.dataset.textIn : cta.dataset.textOut;
                if (count) count.textContent = places;
                if (bar && max) bar.style.width = Math.min(100, Math.round(places / max * 100)) + '%';
                form.action = signedUp ? form.dataset.cancelUrl : form.dataset.signupUrl;
                form.dataset.signedUp = signedUp ? 1 : 0;
                method.disabled = !signedUp; // only "cancel" is sent as DELETE
                button.textContent = signedUp ? 'Cancel sign-up' : 'Sign up';
                button.className = signedUp ? 'ob-btn dv-btn' : 'ob-btn dv-btn ob-btn-primary';
            };

            const say = (message, isError) => {
                note.textContent = message;
                note.classList.toggle('is-error', !!isError);
                note.hidden = !message;
            };

            form.addEventListener('bl:optimistic', () => {
                before = { signedUp: form.dataset.signedUp === '1', places: count ? Number(count.textContent) : 0, qrHidden: qr ? qr.hidden : false };
                const next = !before.signedUp;
                show(next, Math.max(0, before.places + (next ? 1 : -1)));
                if (qr && !next) qr.hidden = true;
                say('');
            });

            form.addEventListener('bl:confirmed', (event) => {
                if (event.detail.signed_up) {
                    window.location.reload(); // the server kept its message for the reloaded page
                    return;
                }
                if (count && Number.isFinite(event.detail.signup_count)) {
                    count.textContent = event.detail.signup_count;
                    if (bar && max) bar.style.width = Math.min(100, Math.round(event.detail.signup_count / max * 100)) + '%';
                }
                say(event.detail.message, false);
            });

            form.addEventListener('bl:rolledback', (event) => {
                show(before.signedUp, before.places);
                if (qr) qr.hidden = before.qrHidden;
                say(event.detail.message, true);
            });
        })();
    </script>
    @endpush
</x-layouts.member>

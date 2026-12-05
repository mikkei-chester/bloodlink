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
    @endphp

    
    <link rel="stylesheet" href="{{ asset('vendor/leaflet-1.9.4/leaflet.css') }}">

    <style>
        .fdd { color: var(--bl-text); }

        /* Back link */
        .fddd-back { display: inline-flex; align-items: center; gap: .35rem; color: var(--bl-muted); font-size: .85rem; font-weight: 600; text-decoration: none; margin-bottom: .6rem; }
        .fddd-back:hover { color: #7A231D; }
        /* On a phone the top bar already has a Back button */
        @media (max-width: 767.98px) { .fddd-back { display: none; } }

        /* Hero card */
        .fddd-hero { background: #fff; border: 1px solid var(--bl-border); border-radius: 16px; overflow: hidden; }
        .fddd-hero-img { width: 100%; height: 84px; position: relative; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); display: flex; align-items: center; justify-content: center; }
        .fddd-hero-img i { color: #fff; font-size: 2rem; opacity: .85; }
        .fddd-hero-img .featured-tag { position: absolute; top: 12px; left: 12px; background: #C0362D; color: #fff; font-size: .7rem; font-weight: 700; padding: .2rem .55rem; border-radius: 5px; }
        .fddd-hero-body { padding: 1rem 1.35rem; }
        .fddd-hero-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
        .fddd-hero-top h1 { font-size: 1.35rem; font-weight: 800; margin: 0; }
        .fddd-hero-top .org { color: var(--bl-muted); font-size: .85rem; margin-top: .25rem; }
        .fddd-icon-btn { width: 36px; height: 36px; border-radius: 50%; border: 1px solid var(--bl-border); background: #fff; color: var(--bl-muted); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .fddd-icon-btn:hover { background: var(--bl-hover); color: #7A231D; }

        /* Quick facts strip */
        .fddd-facts { margin-top: .85rem; display: grid; grid-template-columns: repeat(3, 1fr); gap: .75rem; }
        .fddd-fact { background: var(--bl-hover); border-radius: 10px; padding: .7rem .8rem; }
        .fddd-fact i { color: #A6322F; font-size: .95rem; }
        .fddd-fact .label { color: var(--bl-muted); font-size: .68rem; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; margin-top: .3rem; }
        .fddd-fact .value { font-weight: 700; font-size: .85rem; margin-top: .1rem; }
        @media (max-width: 575.98px) { .fddd-facts { grid-template-columns: 1fr 1fr; } }

        /* Section panels */
        .fdd-panel { background: #fff; border: 1px solid var(--bl-border); border-radius: 16px; padding: 1rem 1.25rem; }
        .fdd-panel-title { font-weight: 700; font-size: 1.0625rem; display: flex; align-items: center; gap: .4rem; margin-bottom: 0; }
        .fddd-section-text { color: var(--bl-text-2); font-size: .88rem; line-height: 1.6; margin-top: .8rem; }

        .fdd-elig-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: .4rem; }
        .fdd-elig-list li { display: flex; align-items: flex-start; gap: .55rem; font-size: .84rem; color: var(--bl-text-2); }
        .fdd-elig-list i { color: #3E8E5A; font-size: 1rem; margin-top: .1rem; flex-shrink: 0; }

        .fdd-tags { margin-top: 1rem; display: flex; flex-wrap: wrap; gap: .4rem; }
        .fdd-tag { background: #FBE3E1; color: #A6322F; font-size: .74rem; font-weight: 700; padding: .3rem .7rem; border-radius: 999px; }

        /* CTA banner — horizontal, sized for the wide left column */
        .fddd-cta { background: #7A231D; border-radius: 16px; padding: 1rem 1.35rem; color: #fff; display: flex; align-items: center; justify-content: space-between; gap: 1.75rem; flex-wrap: wrap; }
        .fddd-cta-info { flex: 1 1 260px; min-width: 0; }
        .fddd-cta-info .fdd-panel-title { color: #fff; }
        .fddd-cta-info p { color: rgba(255,255,255,.82); font-size: .85rem; margin: .4rem 0 0; max-width: 34rem; }
        .fddd-progress-track { margin-top: 1rem; max-width: 320px; height: 7px; border-radius: 999px; background: rgba(255,255,255,.22); overflow: hidden; }
        .fddd-progress-fill { height: 100%; background: #fff; border-radius: 999px; }
        .fddd-progress-label { margin-top: .5rem; font-size: .74rem; color: rgba(255,255,255,.78); }
        .fddd-cta-action { flex-shrink: 0; }
        .fddd-note { font-size: .85rem; margin: .6rem 0 0; color: var(--bl-muted); }
        .fddd-note.is-error { color: #A12B24; font-weight: 600; }
        .fddd-cal-btn { display: inline-flex; align-items: center; border: 1px solid var(--bl-border-strong); background: #fff; color: var(--bl-text); border-radius: 8px; padding: .3rem .7rem; font-size: .82rem; font-weight: 600; text-decoration: none; }
        .fddd-cal-btn:hover { background: var(--bl-hover); color: var(--bl-text); }
        .fddd-btn-primary { background: #fff; color: #7A231D; border: 0; border-radius: 10px; padding: .75rem 1.85rem; font-weight: 700; font-size: .875rem; white-space: nowrap; }
        .fddd-btn-primary:hover { background: #FDEDEF; }
        .fddd-btn-primary:disabled { opacity: .7; }
        .fddd-btn-ghost { background: transparent; color: #fff; border: 1px solid rgba(255,255,255,.55); border-radius: 10px; padding: .7rem 1.5rem; font-weight: 700; font-size: .875rem; white-space: nowrap; }
        .fddd-btn-ghost:hover { background: rgba(255,255,255,.12); }
        .fddd-cta-note { font-weight: 700; font-size: .875rem; color: rgba(255,255,255,.9); white-space: nowrap; }
        .fddd-flash { border-radius: 10px; padding: .55rem .9rem; font-size: .85rem; font-weight: 600; margin-bottom: .6rem; }
        .fddd-flash-success { background: #DFF3E6; color: #2F7B4C; }
        .fddd-flash-error { background: #FBE3E1; color: #A6322F; }
        @media (max-width: 575.98px) {
            /* Stacked: the text takes only its own height (its 260px flex-basis became a 260px-tall gap) */
            .fddd-cta { flex-direction: column; align-items: stretch; gap: 1rem; }
            .fddd-cta-info { flex: 0 0 auto; }
            .fddd-progress-track { max-width: none; }
            .fddd-btn-primary { width: 100%; }
        }

        /* Location / map panel */
        .fddd-loc-row { display: flex; align-items: flex-start; gap: .6rem; font-size: .84rem; color: var(--bl-text-2); margin-top: .85rem; }
        .fddd-loc-row i { color: #A6322F; font-size: 1rem; margin-top: .1rem; flex-shrink: 0; }
        .fddd-map-wrap { margin-top: 1rem; height: 190px; border-radius: 10px; overflow: hidden; }
        #fdddMap { height: 100%; width: 100%; }
        .leaflet-popup-content .popup-title { font-weight: 700; font-size: .82rem; }

        /* Requirements panel tabs (Eligibility / What to Bring) */
        .fdd-panel-tabs { display: flex; gap: .4rem; margin-bottom: .9rem; }
        .fdd-tab-btn { flex: 1; background: var(--bl-hover); border: 1px solid var(--bl-border); color: var(--bl-muted); border-radius: 8px; padding: .45rem .5rem; font-size: .8rem; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: .35rem; }
        .fdd-tab-btn.active { background: #7A231D; border-color: #7A231D; color: #fff; }

        /* On a desktop-sized window the page fits one screen. The map takes the spare height,
           and a long description scrolls inside its own panel. */
        @media (min-width: 992px) and (min-height: 700px) {
            .fdd { height: calc(100vh - 4rem); display: flex; flex-direction: column; }
            .fdd > .fddd-cols { flex: 1; min-height: 0; }
            .fdd > .fddd-cols > [class*="col-"] { display: flex; flex-direction: column; min-height: 0; }
            .fddd-mid { flex: 1; min-height: 0; }
            .fddd-mid > [class*="col-"] { display: flex; min-height: 0; }
            .fddd-mid .fdd-panel { flex: 1; overflow-y: auto; }
            .fddd-loc { flex: 1; min-height: 0; display: flex; flex-direction: column; }
            .fddd-loc .fddd-map-wrap { flex: 1; min-height: 110px; height: auto; }
        }
    </style>

    <div class="fdd">

        <a href="{{ route('ui.findDonationDrive') }}" class="fddd-back"><i class="ph ph-caret-left"></i> Back to results</a>

        @if (session('success'))
            <div class="fddd-flash fddd-flash-success"><i class="ph-fill ph-check-circle"></i> {{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="fddd-flash fddd-flash-error"><i class="ph-fill ph-warning"></i> {{ session('error') }}</div>
        @endif

        <div class="row g-3 fddd-cols">
            <div class="col-lg-8">

                <!-- Hero: brief overview -->
                <div class="fddd-hero mb-3">
                    <div class="fddd-hero-img">
                        @if($drive['featured'])
                            <span class="featured-tag">Featured</span>
                        @endif
                        <i class="ph ph-hospital"></i>
                    </div>
                    <div class="fddd-hero-body">
                        <div class="fddd-hero-top">
                            <div>
                                <h1>{{ $drive['name'] }}</h1>
                                <div class="org"><i class="ph ph-buildings"></i> {{ $drive['org'] }}, {{ $drive['city'] }}</div>
                            </div>
                            <button type="button" class="fddd-icon-btn" id="fdddShareBtn" title="Share"><i class="ph ph-share-network"></i></button>
                        </div>

                        <div class="fddd-facts">
                            <div class="fddd-fact">
                                <i class="ph ph-calendar-blank"></i>
                                <div class="label">Date</div>
                                <div class="value">{{ $drive['date'] }}</div>
                            </div>
                            <div class="fddd-fact">
                                <i class="ph ph-clock"></i>
                                <div class="label">Time</div>
                                <div class="value">{{ $drive['time'] }}</div>
                            </div>
                            <div class="fddd-fact">
                                <i class="ph ph-map-pin"></i>
                                <div class="label">City</div>
                                <div class="value">{{ $drive['city'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- About and blood types, side by side -->
                <div class="row g-3 mb-3 fddd-mid">
                    <div class="col-md-7">
                        <div class="fdd-panel">
                            <p class="fdd-panel-title"><i class="ph ph-info text-primary"></i> About This Drive</p>
                            <p class="fddd-section-text mb-0">{{ $drive['description'] }}</p>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="fdd-panel">
                            <p class="fdd-panel-title"><i class="ph ph-drop text-primary"></i> Blood Types Needed</p>
                            @if ($drive['types'] === [])
                                <p class="fddd-section-text mb-0">All blood types are welcome.</p>
                            @else
                                <div class="fdd-tags">
                                    @foreach ($drive['types'] as $type)
                                        <span class="fdd-tag">{{ $type }}</span>
                                    @endforeach
                                </div>
                                <p class="fddd-section-text mb-0 mt-2" style="font-size:.8rem;">
                                    {{ $drive['types_source'] === 'organizer' ? 'Chosen by the organizer.' : 'Types the organizer is low on right now.' }}
                                    Every type is still welcome.
                                </p>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- CTA -->
                <div class="fddd-cta" id="driveCta"
                     data-title-in="You're signed up" data-title-out="Ready to Donate?"
                     data-text-in="See you on {{ $drive['date'] }}. We'll remind you the day before and that morning."
                     data-text-out="Sign up so the organizer knows to expect you. Walk-ins are welcome too.">
                    <div class="fddd-cta-info">
                        @if ($drive['signed_up'])
                            <p class="fdd-panel-title" data-cta-title><i class="ph-fill ph-check-circle"></i> <span>You're signed up</span></p>
                        @else
                            <p class="fdd-panel-title" data-cta-title><i class="ph ph-heart"></i> <span>Ready to Donate?</span></p>
                        @endif
                        <p>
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
                            @if (in_array($drive['status'], ['upcoming', 'ongoing']))
                                <span data-cta-count>{{ $drive['signup_count'] }}</span>{{ $drive['max_signups'] ? ' of ' . $drive['max_signups'] . ' places taken' : ' signed up so far' }}.
                            @endif
                        </p>
                    </div>
                    <div class="fddd-cta-action">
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
                                <button type="submit" class="{{ $drive['signed_up'] ? 'fddd-btn-ghost' : 'fddd-btn-primary' }}">{{ $drive['signed_up'] ? 'Cancel sign-up' : 'Sign up' }}</button>
                            </form>
                        @elseif ($drive['signed_up'])
                            <span class="fddd-cta-note"><i class="ph ph-check"></i> Signed up</span>
                        @elseif (! $drive['signups_open'])
                            <span class="fddd-cta-note">Sign-up closed</span>
                        @else
                            <button type="button" class="fddd-btn-primary" disabled>No places left</button>
                        @endif
                    </div>
                </div>
                <p class="fddd-note" id="driveNote" role="status" aria-live="polite" hidden></p>

                @if (in_array($drive['status'], ['upcoming', 'ongoing']))
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-3" id="driveCalendar">
                        <span style="font-size:.85rem; color: var(--bl-text-2);"><i class="ph ph-calendar-plus"></i> Add to your calendar:</span>
                        <a href="{{ $drive['calendar_google'] }}" class="fddd-cal-btn" target="_blank" rel="noopener">Google Calendar</a>
                        <a href="{{ route('ui.drives.calendar', $drive['id']) }}" class="fddd-cal-btn">Phone or other calendar (.ics)</a>
                    </div>
                @endif

                @if ($drive['signed_up'] && in_array($drive['status'], ['upcoming', 'ongoing']))
                    <div class="mt-3" id="driveQr">@include('partials.checkin-qr', ['user' => auth()->user()])</div>
                @endif

            </div>

            <div class="col-lg-4">

                <!-- Location & map -->
                <div class="fdd-panel mb-3 fddd-loc">
                    <p class="fdd-panel-title"><i class="ph ph-map-pin text-primary"></i> Location &amp; Contact</p>
                    <div class="fddd-map-wrap"><div id="fdddMap" class="bl-map-wait"></div></div>
                    <div class="fddd-loc-row"><i class="ph ph-map-trifold"></i> <span>{{ $drive['address'] }}</span></div>
                    <div class="fddd-loc-row"><i class="ph ph-phone"></i> <span>{{ $drive['contact_name'] ? $drive['contact_name'].' · ' : '' }}{{ $drive['contact_phone'] }}</span></div>
                    @if ($drive['map_links'])
                        {{-- Opens Google Maps in a new tab; nothing goes to Google unless clicked (see /privacy). --}}
                        <div class="d-flex flex-wrap gap-2 mt-3" id="driveMapLinks">
                            <a href="{{ $drive['map_links']['street_view'] }}" class="fddd-cal-btn" target="_blank" rel="noopener" aria-label="See the street around {{ $drive['name'] }} in Google Street View (opens in a new tab)"><i class="ph ph-person-simple-walk me-1"></i> Street View</a>
                            <a href="{{ $drive['map_links']['map'] }}" class="fddd-cal-btn" target="_blank" rel="noopener" aria-label="Open {{ $drive['name'] }} in Google Maps for directions (opens in a new tab)"><i class="ph ph-navigation-arrow me-1"></i> Google Maps</a>
                        </div>
                    @endif

                </div>

                <!-- Eligibility / What to bring -->
                <div class="fdd-panel">
                    <div class="fdd-panel-tabs">
                        <button type="button" class="fdd-tab-btn active" data-tab="elig">
                            <i class="ph ph-clipboard-text"></i> Eligibility
                        </button>
                        <button type="button" class="fdd-tab-btn" data-tab="bring">
                            <i class="ph ph-bag"></i> What to Bring
                        </button>
                    </div>

                    <ul class="fdd-elig-list" id="fddReqElig">
                        @foreach ($eligibility as $item)
                            <li><i class="ph-fill ph-check-circle"></i> <span>{{ $item }}</span></li>
                        @endforeach
                        @if ($drive['donor_notes'])
                            <li id="driveDonorNotes"><i class="ph ph-chat-text"></i> <span><strong>From the organizer:</strong> {{ $drive['donor_notes'] }}</span></li>
                        @endif
                    </ul>

                    <ul class="fdd-elig-list" id="fddReqBring" style="display:none;">
                        @foreach ($bringList as $item)
                            <li><i class="ph-fill ph-check-circle"></i> <span>{{ $item }}</span></li>
                        @endforeach
                    </ul>
                </div>

            </div>
        </div>

    </div>

    @push('scripts')
    <script src="{{ asset('vendor/leaflet-1.9.4/leaflet.js') }}"></script>
    <script nonce="{{ Vite::cspNonce() }}">
        // Eligibility / What to bring tabs (wired here, since the Content-Security-Policy blocks inline handlers).
        const switchReqTab = function (tab) {
            document.getElementById('fddReqElig').style.display = tab === 'elig' ? '' : 'none';
            document.getElementById('fddReqBring').style.display = tab === 'bring' ? '' : 'none';
            document.querySelectorAll('.fdd-tab-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.tab === tab);
            });
        };
        document.querySelectorAll('.fdd-tab-btn').forEach(btn => btn.addEventListener('click', () => switchReqTab(btn.dataset.tab)));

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
                html: `<svg width="26" height="26" viewBox="0 0 24 24" fill="#C0362D"><path d="M12 2C7.6 2 4 5.6 4 10c0 6 8 12 8 12s8-6 8-12c0-4.4-3.6-8-8-8z"/></svg>`,
                iconSize: [26, 26], iconAnchor: [13, 26], popupAnchor: [0, -24],
            });

            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            L.marker([lat, lng], { icon: driveIcon, title: @json($drive['name']), alt: @json($drive['name']) })
                .addTo(map)
                .bindPopup('<div class="popup-title">' + esc(@json($drive['name'])) + '</div>');
        })();

        document.getElementById('fdddShareBtn')?.addEventListener('click', async () => {
            const shareData = {
                title: @json($drive['name']),
                text: 'Check out this blood donation drive on BloodLink.',
                url: window.location.href,
            };

            if (navigator.share) {
                try {
                    await navigator.share(shareData);
                } catch (e) {
                    // user cancelled share — no action needed
                }
            } else {
                navigator.clipboard.writeText(window.location.href);
                alert('Link copied to clipboard!');
            }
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
            const method = form.querySelector('[data-method-field]');
            const button = form.querySelector('button');
            const qr = document.getElementById('driveQr');
            let before = null;

            const show = (signedUp, places) => {
                title.innerHTML = signedUp ? '<i class="ph-fill ph-check-circle"></i> <span></span>' : '<i class="ph ph-heart"></i> <span></span>';
                title.querySelector('span').textContent = signedUp ? cta.dataset.titleIn : cta.dataset.titleOut;
                text.textContent = signedUp ? cta.dataset.textIn : cta.dataset.textOut;
                if (count) count.textContent = places;
                form.action = signedUp ? form.dataset.cancelUrl : form.dataset.signupUrl;
                form.dataset.signedUp = signedUp ? 1 : 0;
                method.disabled = !signedUp; // only "cancel" is sent as DELETE
                button.textContent = signedUp ? 'Cancel sign-up' : 'Sign up';
                button.className = signedUp ? 'fddd-btn-ghost' : 'fddd-btn-primary';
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
                if (count && Number.isFinite(event.detail.signup_count)) count.textContent = event.detail.signup_count;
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
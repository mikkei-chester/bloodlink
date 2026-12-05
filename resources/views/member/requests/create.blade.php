<x-layouts.member heading="Request Blood" subheading="Find a nearby blood bank or facility you can request from">

    @php
        $facilities = $organizations;

        // Values to put back into the form when it comes back with errors.
        $old = [
            'organization_id' => old('organization_id'),
            'blood_type_needed' => old('blood_type_needed'),
            'units_needed' => old('units_needed'),
            'expires_at' => old('expires_at'),
            'hospital_location' => old('hospital_location'),
            'city' => old('city'),
            'notes' => old('notes'),
        ];
    @endphp

    <link rel="stylesheet" href="{{ asset('vendor/leaflet-1.9.4/leaflet.css') }}">

    <style>
        /* Facility list */
        .rb-card { background: #fff; border: 1px solid var(--bl-border); border-radius: 14px; padding: .9rem 1rem; margin-bottom: .6rem; cursor: pointer; transition: border-color .15s ease, box-shadow .15s ease; }
        .rb-card:hover { border-color: #E0D6D0; box-shadow: 0 6px 16px rgba(28,28,30,.06); }
        .rb-card.active { border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.1); }
        .rb-name { font-weight: 700; font-size: .98rem; }
        .rb-stock { display: flex; align-items: center; gap: .3rem; flex-wrap: wrap; margin-top: .5rem; font-size: .78rem; color: var(--bl-muted); }
        .rb-foot { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem .75rem; margin-top: .7rem; padding-top: .7rem; border-top: 1px solid var(--bl-divider); }
        .rb-actions { display: flex; gap: .4rem; margin-left: auto; flex-shrink: 0; }
        .rb-card, .rb-list { min-width: 0; }
        @media (max-width: 575.98px) {
            /* A long "86 km away · about 2 h 25 min by car" used to push the button off the screen. */
            .rb-dist { white-space: normal; flex: 1 1 100%; }
            .rb-actions { width: 100%; }
            .rb-actions > * { flex: 1; justify-content: center; }
        }

        /* Map */
        .rb-map { height: 420px; border-radius: 14px; overflow: hidden; border: 1px solid var(--bl-border); }
        #rbMap { height: 100%; width: 100%; }
        .rb-popup .leaflet-popup-content { margin: .7rem .85rem; }
        .rb-popup .name { font-weight: 700; font-size: .88rem; }
        .rb-popup .meta { color: var(--bl-muted); font-size: .76rem; }
        .rb-popup-btn { display: inline-flex; align-items: center; gap: .3rem; margin-top: .5rem; border: 0; background: #7A231D; color: #fff; border-radius: 7px; padding: .3rem .7rem; font-size: .76rem; font-weight: 700; }
        .rb-popup-btn:hover { background: #611B16; }
        .rb-popup-link { display: block; margin-top: .45rem; font-size: .76rem; font-weight: 600; color: #7A231D; }
        .rb-map-btn { border: 1px solid var(--bl-border-strong); background: #fff; color: var(--bl-text); border-radius: 8px; padding: .4rem .7rem; font-size: .8rem; font-weight: 700; box-shadow: 0 2px 8px rgba(28,28,30,.15); display: inline-flex; align-items: center; gap: .4rem; cursor: pointer; }
        .rb-map-btn:hover { background: var(--bl-hover); }
        .rb-dist { font-weight: 700; color: var(--bl-text); white-space: nowrap; }
        .rb-dist i { color: #2C6BA6; }
        .rb-you { background: #2C6BA6; border: 3px solid #fff; border-radius: 50%; box-shadow: 0 0 0 2px rgba(44,107,166,.35); }
        .rb-loc-status { font-size: .8rem; color: var(--bl-muted); }

        /* On a desktop-sized window the list scrolls beside a full-height map. */
        @media (min-width: 992px) and (min-height: 640px) {
            .rb-cols { height: calc(100vh - 14.25rem); }
            .rb-cols > [class*="col-"] { height: 100%; }
            .rb-list { height: 100%; overflow-y: auto; padding-right: .35rem; }
            .rb-map { height: 100%; }
        }

        /* Form pieces */
        .rb-chips { display: flex; gap: .4rem; flex-wrap: wrap; }
        .rb-chip { position: relative; margin: 0; }
        .rb-chip input { position: absolute; opacity: 0; pointer-events: none; }
        .rb-chip span { display: inline-flex; align-items: center; justify-content: center; min-width: 52px; padding: .45rem .8rem; border: 1px solid var(--bl-border-strong); border-radius: 10px; background: #fff; font-weight: 700; font-size: .86rem; color: var(--bl-text-2); cursor: pointer; }
        .rb-chip.in-stock span { background: #FDF3F2; border-color: #F1CFCB; color: #7A231D; }
        .rb-chip input:checked + span { background: #7A231D; border-color: #7A231D; color: #fff; }
        .rb-chip input:focus-visible + span { box-shadow: 0 0 0 3px rgba(122,35,29,.2); }
        .rb-stepper { display: flex; }
        .rb-stepper button { width: 42px; border: 1px solid var(--bl-border-strong); background: var(--bl-hover); color: var(--bl-text-2); font-size: .9rem; }
        .rb-stepper button:first-child { border-radius: 10px 0 0 10px; border-right: 0; }
        .rb-stepper button:last-child { border-radius: 0 10px 10px 0; border-left: 0; }
        .rb-stepper input { border-radius: 0; text-align: center; font-weight: 700; }
        .rb-drop { border: 1.5px dashed #D9D3CC; border-radius: 12px; padding: 1rem; text-align: center; font-size: .86rem; color: var(--bl-muted); background: var(--bl-inset); }
        .rb-drop.dragover { border-color: #7A231D; background: #FDF3F2; }
        .rb-drop i { font-size: 1.4rem; color: #A6322F; display: block; }
        .rb-drop .pick { color: #7A231D; font-weight: 700; cursor: pointer; text-decoration: underline; }
        .rb-drop input { display: none; }
        .rb-drop .picked { display: none; margin-top: .4rem; font-weight: 700; color: #1F5C36; }
        .rb-req { color: #A6322F; }
    </style>

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Request</div>
                <h1>Request blood</h1>
                <p class="ob-head-sub">Pick a verified blood bank or hospital, then file your request with it. You will need the doctor's request or another proof document.</p>
            </div>
            <a href="{{ route('ui.my-requests') }}" class="ob-btn"><i class="ph ph-list-checks"></i> My requests</a>
        </div>

        @include('member.partials.ui')

        <div class="mb-toolbar mb-3">
            <input type="search" id="rbSearch" class="ob-input form-control search" placeholder="Search by facility name or city..." aria-label="Search facilities">
            <button type="button" class="ob-btn" id="rbLocate"><i class="ph ph-crosshair"></i> <span>Use my location</span></button>
            <span class="ob-muted" id="rbCount">{{ count($facilities) }} verified facilit{{ count($facilities) === 1 ? 'y' : 'ies' }}</span>
        </div>
        <p class="rb-loc-status mb-2" id="rbLocStatus">Share your location to see how far each facility is and list the nearest first. It stays in your browser and is not saved.</p>

        <div class="row g-3 rb-cols">
            <div class="col-lg-5">
                <div class="rb-list" id="rbList">
                    @foreach ($facilities as $i => $f)
                        @php $showAddress = $f['address'] && strtolower($f['address']) !== strtolower($f['name']); @endphp
                        <div class="rb-card" data-index="{{ $i }}" data-name="{{ strtolower($f['name']) }}" data-city="{{ strtolower($f['city']) }}">
                            <div class="d-flex align-items-start gap-2">
                                <span class="mb-icon"><i class="ph ph-hospital"></i></span>
                                <div class="me-auto" style="min-width:0;">
                                    <div class="rb-name">{{ $f['name'] }}</div>
                                    <div class="mb-meta">
                                        @if ($showAddress)
                                            <span><i class="ph ph-map-trifold"></i> {{ $f['address'] }}</span>
                                        @endif
                                        @if ($f['city'] !== 'Unknown')
                                            <span><i class="ph ph-map-pin"></i> {{ $f['city'] }}</span>
                                        @endif
                                        @if ($f['phone'])
                                            <span><i class="ph ph-phone"></i> {{ $f['phone'] }}</span>
                                        @endif
                                    </div>
                                </div>
                                <span class="ob-badge ob-badge-green"><i class="ph-fill ph-seal-check"></i> Verified</span>
                            </div>

                            <div class="rb-stock">
                                @if (count($f['types']) > 0)
                                    <span>In stock now:</span>
                                    @foreach ($f['types'] as $type)
                                        <span class="ob-bt">{{ $type }}</span>
                                    @endforeach
                                @else
                                    <span><i class="ph ph-info"></i> No stock listed right now. You can still file a request.</span>
                                @endif
                            </div>

                            <div class="rb-foot">
                                <span class="ob-muted" data-hint><i class="ph ph-cursor"></i> Select the card to zoom to it on the map</span>
                                <span class="rb-dist" data-dist title="Straight-line distance from your location" hidden></span>
                                <span class="rb-actions">
                                    <a href="{{ $f['directions'] }}" class="ob-btn ob-btn-sm" target="_blank" rel="noopener" data-directions aria-label="Directions to {{ $f['name'] }} in Google Maps (opens in a new tab)"><i class="ph ph-navigation-arrow"></i> Directions</a>
                                    <button type="button" class="ob-btn ob-btn-sm ob-btn-primary" data-file-request data-index="{{ $i }}"><i class="ph ph-paper-plane-tilt"></i> File a request</button>
                                </span>
                            </div>
                        </div>
                    @endforeach

                    @if (count($facilities) === 0)
                        <div class="ob-panel mb-empty">
                            <i class="ph ph-hospital"></i>
                            <div class="t">No verified facilities yet</div>
                            <div>Blood banks appear here once an administrator has verified them.</div>
                        </div>
                    @endif

                    <div class="ob-panel mb-empty" id="rbEmpty" style="display:none;">
                        <i class="ph ph-magnifying-glass"></i>
                        <div class="t">No facilities match</div>
                        <div>Try a shorter name or another city.</div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="rb-map"><div id="rbMap" class="bl-map-wait"></div></div>
            </div>
        </div>

    </div>

    <!-- File a request -->
    <button type="button" id="rbModalTrigger" data-bs-toggle="modal" data-bs-target="#rbModal" hidden></button>
    <div class="modal fade mb-modal" id="rbModal" tabindex="-1" aria-labelledby="rbModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">

                <div class="modal-header">
                    <h2 class="modal-title" id="rbModalTitle"><i class="ph ph-drop"></i> <span data-step-title>File a blood request</span></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">

                    @if ($errors->any())
                        <div class="ob-alert ob-alert-danger" data-step="form">
                            <i class="ph-fill ph-warning"></i>
                            <div>
                                <div>Your request was not sent. Please fix the following, then attach the document again:</div>
                                @foreach ($errors->all() as $error)
                                    <div style="font-weight:400;">{{ $error }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Step 1: form -->
                    <div data-step="form">
                        <div class="mb-block d-flex align-items-center gap-3 mb-3">
                            <span class="mb-icon"><i class="ph ph-hospital"></i></span>
                            <div style="min-width:0;">
                                <div class="mb-block-title mb-0">Requesting from</div>
                                <div style="font-weight:700;" data-fac="name"></div>
                                <div class="ob-muted" data-fac="where"></div>
                            </div>
                        </div>

                        <form id="rbForm" method="POST" action="{{ route('requests.store') }}" enctype="multipart/form-data" novalidate>
                            @csrf
                            <input type="hidden" name="organization_id" id="rbOrgId">

                            <div class="mb-3">
                                <span class="ob-label d-block">Blood type needed <span class="rb-req">*</span></span>
                                <div class="rb-chips" role="radiogroup" aria-label="Blood type">
                                    @foreach (['A+','A-','B+','B-','O+','O-','AB+','AB-'] as $i => $type)
                                        <label class="rb-chip" data-type="{{ $type }}">
                                            <input type="radio" name="blood_type_needed" value="{{ $type }}" {{ $i === 0 ? 'required' : '' }}>
                                            <span>{{ $type }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="ob-hint">Tinted types are in stock at this facility right now.</div>
                            </div>

                            @include('member.requests.duplicate-warning')

                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <label class="ob-label" for="rbUnits">Units (bags) <span class="rb-req">*</span></label>
                                    <div class="rb-stepper">
                                        <button type="button" id="rbUnitsMinus" aria-label="Decrease units"><i class="ph ph-minus"></i></button>
                                        <input type="number" class="ob-input form-control" id="rbUnits" name="units_needed" value="1" min="1" max="100" required>
                                        <button type="button" id="rbUnitsPlus" aria-label="Increase units"><i class="ph ph-plus"></i></button>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <label class="ob-label" for="rbNeededBy">Needed by <span class="rb-req">*</span></label>
                                    <input type="date" class="ob-input form-control" id="rbNeededBy" name="expires_at" min="{{ now()->localDate()->toDateString() }}" required>
                                </div>
                                <div class="col-12">
                                    <div class="ob-hint">One unit is one bag of whole blood, about 450 mL. The blood bank sets the priority after it reviews your document.</div>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-7">
                                    <label class="ob-label" for="rbHospital">Hospital where the patient is <span class="rb-req">*</span></label>
                                    <input type="text" class="ob-input form-control" id="rbHospital" name="hospital_location" placeholder="e.g. City General Hospital" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="ob-label" for="rbCity">City <span class="rb-req">*</span></label>
                                    <input type="text" class="ob-input form-control" id="rbCity" name="city" placeholder="e.g. Panabo City" required list="ph-places" autocomplete="off">
                                    @include('partials.place-options')
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="ob-label" for="rbReason">Reason <span class="rb-req">*</span></label>
                                <textarea class="ob-input form-control" id="rbReason" name="notes" rows="2" maxlength="1000" placeholder="e.g. surgery, accident, treatment" required></textarea>
                            </div>

                            <div>
                                <span class="ob-label d-block">Doctor's request or other proof <span class="rb-req">*</span></span>
                                <div class="rb-drop" id="rbDrop">
                                    <i class="ph ph-cloud-arrow-up"></i>
                                    <label for="rbFile" class="pick">Choose a file</label> or drag it here
                                    <div class="ob-hint">PDF, JPG or PNG, up to 5 MB. Only the blood bank sees it.</div>
                                    <input type="file" id="rbFile" name="document" accept=".pdf,.jpg,.jpeg,.png" required>
                                    <div class="picked" id="rbFileName"></div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Step 2: review -->
                    <div data-step="review" style="display:none;">
                        <p class="ob-muted">Check the details. After you send it, the blood bank reviews the document and sets the priority.</p>
                        @include('member.requests.duplicate-warning')
                        <div id="rbSummary">
                            <div class="mb-kv"><span class="k">Requesting from</span><span class="v" data-field="bank"></span></div>
                            <div class="mb-kv"><span class="k">Blood type</span><span class="v" data-field="type"></span></div>
                            <div class="mb-kv"><span class="k">Units</span><span class="v" data-field="units"></span></div>
                            <div class="mb-kv"><span class="k">Needed by</span><span class="v" data-field="neededBy"></span></div>
                            <div class="mb-kv"><span class="k">Hospital</span><span class="v" data-field="hospital"></span></div>
                            <div class="mb-kv"><span class="k">Reason</span><span class="v" data-field="reason"></span></div>
                            <div class="mb-kv"><span class="k">Document</span><span class="v" data-field="file"></span></div>
                        </div>
                    </div>

                </div>

                <div class="modal-footer" data-step="form">
                    <button type="button" class="ob-btn" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="ob-btn ob-btn-primary" id="rbReview">Review request <i class="ph ph-arrow-right"></i></button>
                </div>
                <div class="modal-footer" data-step="review" style="display:none;">
                    <button type="button" class="ob-btn" id="rbBack"><i class="ph ph-arrow-left"></i> Back</button>
                    <button type="submit" form="rbForm" class="ob-btn ob-btn-primary" id="rbSubmit"><i class="ph ph-paper-plane-tilt"></i> Send request</button>
                </div>

            </div>
        </div>
    </div>

    @push('scripts')
    <script src="{{ asset('vendor/leaflet-1.9.4/leaflet.js') }}"></script>
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            const facilities = @json($facilities);
            const old = @json($old);
            const hasErrors = @json($errors->any());

            /* ================= Map ================= */
            const center = facilities.length ? [facilities[0].lat, facilities[0].lng] : [10.3157, 123.8854];
            const map = L.map('rbMap').setView(center, 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            }).addTo(map);

            const facilityIcon = L.divIcon({
                className: '',
                html: `<svg width="28" height="28" viewBox="0 0 24 24" fill="#C0362D"><path d="M12 2C7.6 2 4 5.6 4 10c0 6 8 12 8 12s8-6 8-12c0-4.4-3.6-8-8-8z"/></svg>`,
                iconSize: [28, 28], iconAnchor: [14, 28], popupAnchor: [0, -26],
            });

            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const where = (f) => [f.address !== f.name ? f.address : null, f.city !== 'Unknown' ? f.city : null].filter(Boolean).join(' · ');
            const cards = Array.from(document.querySelectorAll('#rbList .rb-card'));

            function selectCard(i) {
                cards.forEach((c) => c.classList.toggle('active', parseInt(c.dataset.index, 10) === i));
            }

            const markers = facilities.map((f, i) => {
                // The bubble is built once as real elements, so its button keeps working however
                // often Leaflet redraws the bubble. (Leaflet keeps clicks inside a bubble to itself,
                // which is why the button is wired up here and not from the page.)
                const bubble = document.createElement('div');
                bubble.innerHTML = `
                    <div class="name">${esc(f.name)}</div>
                    <div class="meta">${esc(where(f))}</div>
                    <div class="meta" data-dist hidden></div>
                    <button type="button" class="rb-popup-btn"><i class="ph ph-paper-plane-tilt"></i> File a request</button>
                    <a class="rb-popup-link" href="${esc(f.directions)}" target="_blank" rel="noopener"><i class="ph ph-navigation-arrow"></i> Directions in Google Maps</a>
                `;
                bubble.querySelector('.rb-popup-btn').addEventListener('click', () => {
                    map.closePopup();
                    openRequest(i);
                });

                const marker = L.marker([f.lat, f.lng], { icon: facilityIcon, title: f.name })
                    .addTo(map)
                    .bindPopup(bubble, { className: 'rb-popup' });
                marker.on('popupopen', () => selectCard(i));
                marker.bubble = bubble;

                return marker;
            });

            // Zoom out far enough to see every pin that is currently listed.
            function showAllPins() {
                const shown = markers.filter((m) => map.hasLayer(m)).map((m) => m.getLatLng());
                if (shown.length === 0) return;
                if (youMarker) shown.push(youMarker.getLatLng());
                map.closePopup();
                selectCard(-1);
                if (shown.length === 1) {
                    map.flyTo(shown[0], 14, { duration: 0.6 });
                } else {
                    map.flyToBounds(L.latLngBounds(shown).pad(0.2), { maxZoom: 14, duration: 0.6 });
                }
            }

            const ShowAll = L.Control.extend({
                options: { position: 'topright' },
                onAdd() {
                    const btn = L.DomUtil.create('button', 'rb-map-btn');
                    btn.type = 'button';
                    btn.innerHTML = '<i class="ph ph-arrows-out"></i> Show all facilities';
                    btn.title = 'Zoom out to see every facility on the map';
                    L.DomEvent.disableClickPropagation(btn);
                    L.DomEvent.on(btn, 'click', showAllPins);
                    return btn;
                },
            });
            map.addControl(new ShowAll());

            if (facilities.length > 1) {
                map.fitBounds(L.latLngBounds(facilities.map((f) => [f.lat, f.lng])).pad(0.2), { maxZoom: 14 });
            }
            /* ================= Distance from the member ================= */

            // Haversine formula: the great-circle ("as the crow flies") distance in kilometres
            // between two points given as latitude and longitude in degrees.
            function haversineKm(lat1, lng1, lat2, lng2) {
                const R = 6371; // mean radius of the Earth, km
                const rad = (deg) => deg * Math.PI / 180;
                const dLat = rad(lat2 - lat1);
                const dLng = rad(lng2 - lng1);
                const a = Math.sin(dLat / 2) ** 2
                    + Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(dLng / 2) ** 2;
                return 2 * R * Math.asin(Math.sqrt(a));
            }

            // "850 m", "2.4 km", "37 km"
            function formatDistance(km) {
                if (km < 1) return `${Math.max(10, Math.round(km * 100) * 10)} m`;
                if (km < 10) return `${km.toFixed(1)} km`;
                return `${Math.round(km).toLocaleString()} km`;
            }

            // Rough driving time: straight-line distance stretched to road length, at a city speed with
            // traffic for the first stretch and an open-road speed after it (config/blood.php
            // travel_estimate, the same sums as NearbyFacilities::driveMinutes). An estimate, not a route.
            const travel = @json(config('blood.travel_estimate'));
            function driveMinutes(km) {
                if (km > (travel.max_km ?? Infinity)) return null; // may cross the sea: no time is better than a wrong one
                const road = km * travel.road_factor;
                const city = Math.min(road, travel.city_km ?? Infinity);
                return Math.round(city / travel.speed_kmh * 60 + (road - city) / (travel.open_road_speed_kmh ?? travel.speed_kmh) * 60);
            }
            // "2.4 km away · about 9 min by car", or for a far place "387 km away · use Directions for the route"
            function travelText(km) {
                const mins = driveMinutes(km);
                return mins === null
                    ? `${formatDistance(km)} away · use Directions for the route`
                    : `${formatDistance(km)} away · about ${formatMinutes(mins)} by car`;
            }
            function formatMinutes(mins) {
                if (mins < 2) return 'under 2 min';
                if (mins < 60) return `${mins} min`;
                const total = Math.round(mins / 5) * 5, h = Math.floor(total / 60), m = total % 60;
                return m ? `${h} h ${m} min` : `${h} h`;
            }

            const locateBtn = document.getElementById('rbLocate');
            const locStatus = document.getElementById('rbLocStatus');
            const listEl = document.getElementById('rbList');
            let youMarker = null;

            function applyLocation(lat, lng) {
                facilities.forEach((f, i) => {
                    f.km = haversineKm(lat, lng, f.lat, f.lng);
                    const text = travelText(f.km);

                    const card = cards.find((c) => parseInt(c.dataset.index, 10) === i);
                    const dist = card.querySelector('[data-dist]');
                    dist.innerHTML = '<i class="ph ph-map-pin"></i> ';
                    dist.append(text);
                    dist.hidden = false;
                    card.querySelector('[data-hint]').hidden = true;

                    const bubbleDist = markers[i].bubble.querySelector('[data-dist]');
                    bubbleDist.textContent = text;
                    bubbleDist.hidden = false;
                });

                // Nearest first.
                const anchor = document.getElementById('rbEmpty');
                cards.slice()
                    .sort((a, b) => facilities[a.dataset.index].km - facilities[b.dataset.index].km)
                    .forEach((card) => listEl.insertBefore(card, anchor));

                if (youMarker) {
                    youMarker.setLatLng([lat, lng]);
                } else {
                    youMarker = L.marker([lat, lng], {
                        icon: L.divIcon({ className: 'rb-you', iconSize: [16, 16] }),
                        title: 'Your location',
                        zIndexOffset: 1000,
                    }).addTo(map).bindPopup('<div class="name">You are here</div>', { className: 'rb-popup' });
                }

                const nearest = facilities.slice().sort((a, b) => a.km - b.km)[0];
                locStatus.textContent = nearest
                    ? `Nearest first. The closest is ${nearest.name}, ${travelText(nearest.km).replace(' · ', ', ')}. Times are estimates from the straight-line distance; traffic and the route you take will change them. Directions opens the real route in Google Maps.`
                    : 'Your location is on the map.';
                locateBtn.querySelector('span').textContent = 'Update my location';
                showAllPins();
            }

            function locate() {
                if (!navigator.geolocation) {
                    locStatus.textContent = 'This browser cannot share a location, so distances are not shown.';
                    return;
                }

                locateBtn.disabled = true;
                locStatus.textContent = 'Finding your location...';

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        locateBtn.disabled = false;
                        applyLocation(pos.coords.latitude, pos.coords.longitude);
                    },
                    (err) => {
                        locateBtn.disabled = false;
                        locStatus.textContent = err.code === err.PERMISSION_DENIED
                            ? 'Location is blocked for this site. Allow it in your browser\'s address bar, then press the button again.'
                            : 'Your location could not be read. Check that location is switched on, then try again.';
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
                );
            }

            locateBtn.addEventListener('click', locate);

            // If this site was already allowed to see the location, use it straight away without asking.
            if (navigator.permissions && navigator.permissions.query) {
                navigator.permissions.query({ name: 'geolocation' })
                    .then((status) => { if (status.state === 'granted') locate(); })
                    .catch(() => {});
            }

            // Keep the map filled whenever its box changes size.
            new ResizeObserver(() => map.invalidateSize()).observe(document.getElementById('rbMap'));

            // Clicking a card shows that facility on the map.
            cards.forEach((card) => {
                card.addEventListener('click', (e) => {
                    if (e.target.closest('[data-file-request], [data-directions]')) return;
                    const i = parseInt(card.dataset.index, 10);
                    map.flyTo(markers[i].getLatLng(), 15, { duration: 0.6 });
                    markers[i].openPopup();
                });
            });

            // Search filters the cards and their pins.
            const searchInput = document.getElementById('rbSearch');
            const countLabel = document.getElementById('rbCount');
            const emptyMsg = document.getElementById('rbEmpty');

            searchInput.addEventListener('input', () => {
                const term = searchInput.value.trim().toLowerCase();
                let visible = 0;

                cards.forEach((card) => {
                    const i = parseInt(card.dataset.index, 10);
                    const match = card.dataset.name.includes(term) || card.dataset.city.includes(term);
                    card.style.display = match ? '' : 'none';
                    if (match && !map.hasLayer(markers[i])) markers[i].addTo(map);
                    if (!match && map.hasLayer(markers[i])) map.removeLayer(markers[i]);
                    if (match) visible++;
                });

                countLabel.textContent = `${visible} verified facilit${visible === 1 ? 'y' : 'ies'}`;
                emptyMsg.style.display = cards.length > 0 && visible === 0 ? '' : 'none';
            });

            /* ================= Request form ================= */
            const modalEl = document.getElementById('rbModal');
            document.body.appendChild(modalEl); // keeps it above the page layout
            const trigger = document.getElementById('rbModalTrigger');
            const form = document.getElementById('rbForm');
            const units = document.getElementById('rbUnits');
            const fileInput = document.getElementById('rbFile');
            const fileNameEl = document.getElementById('rbFileName');
            const drop = document.getElementById('rbDrop');
            let current = null;

            // The member's own requests that are still open, to warn about sending the same need twice.
            const openRequests = @json($openRequests);

            function showDuplicates() {
                const type = form.querySelector('input[name="blood_type_needed"]:checked');
                const same = type ? openRequests.filter((r) => r.type === type.value) : [];

                modalEl.querySelectorAll('[data-duplicate]').forEach((box) => {
                    box.hidden = same.length === 0;
                    if (box.hidden) return;
                    box.querySelector('[data-duplicate-type]').textContent = type.value;
                    const list = box.querySelector('[data-duplicate-list]');
                    list.textContent = '';
                    same.forEach((r) => {
                        const line = document.createElement('div');
                        line.textContent = `Request ${r.id}: ${r.units} bag${r.units === 1 ? '' : 's'} at ${r.org}, sent ${r.filed}`;
                        list.appendChild(line);
                    });
                });
            }

            form.addEventListener('change', showDuplicates);

            function showStep(name) {
                modalEl.querySelectorAll('[data-step]').forEach((el) => {
                    el.style.display = el.dataset.step === name ? '' : 'none';
                });
                modalEl.querySelector('[data-step-title]').textContent = name === 'review' ? 'Review your request' : 'File a blood request';
                modalEl.querySelector('.modal-body').scrollTop = 0;
            }

            // The pop-up is opened through a hidden button, so Bootstrap would hand focus back to that hidden
            // button on close. Remember what the person pressed and return focus there (WCAG 2.4.3).
            let opener = null;
            modalEl.addEventListener('hidden.bs.modal', () => { if (opener && opener.isConnected) opener.focus(); });

            function openRequest(i, keepValues) {
                const f = facilities[i];
                if (!f) return;
                current = f;
                if (!modalEl.contains(document.activeElement)) opener = document.activeElement;

                document.getElementById('rbOrgId').value = f.id;
                modalEl.querySelector('[data-fac="name"]').textContent = f.name;
                modalEl.querySelector('[data-fac="where"]').textContent = [where(f), f.phone].filter(Boolean).join(' · ');

                // Tint the blood types this facility has in stock.
                modalEl.querySelectorAll('.rb-chip[data-type]').forEach((chip) => {
                    chip.classList.toggle('in-stock', (f.types || []).includes(chip.dataset.type));
                });

                if (!keepValues) {
                    form.reset();
                    document.getElementById('rbOrgId').value = f.id;
                    units.value = 1;
                    fileNameEl.style.display = 'none';
                }

                selectCard(i);
                showDuplicates();
                showStep('form');
                if (!modalEl.classList.contains('show')) trigger.click();
            }

            document.querySelectorAll('[data-file-request]').forEach((btn) => {
                btn.addEventListener('click', () => openRequest(parseInt(btn.dataset.index, 10)));
            });

            // Units stepper
            const clampUnits = (n) => Math.min(100, Math.max(1, n));
            document.getElementById('rbUnitsMinus').addEventListener('click', () => { units.value = clampUnits((parseInt(units.value, 10) || 1) - 1); });
            document.getElementById('rbUnitsPlus').addEventListener('click', () => { units.value = clampUnits((parseInt(units.value, 10) || 0) + 1); });

            // File input + drag & drop
            function showFileName() {
                if (fileInput.files.length) {
                    fileNameEl.textContent = fileInput.files[0].name;
                    fileNameEl.style.display = 'block';
                } else {
                    fileNameEl.style.display = 'none';
                }
            }
            fileInput.addEventListener('change', showFileName);
            ['dragenter', 'dragover'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('dragover'); }));
            ['dragleave', 'drop'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.remove('dragover'); }));
            drop.addEventListener('drop', (e) => {
                if (e.dataTransfer.files.length) { fileInput.files = e.dataTransfer.files; showFileName(); }
            });

            // Form -> review
            document.getElementById('rbReview').addEventListener('click', () => {
                if (!form.reportValidity()) return;

                const type = form.querySelector('input[name="blood_type_needed"]:checked');
                const neededBy = document.getElementById('rbNeededBy').value;
                const set = (field, value) => { document.querySelector(`#rbSummary [data-field="${field}"]`).textContent = value; };

                set('bank', current.name);
                set('type', type ? type.value : '—');
                set('units', units.value + (units.value === '1' ? ' bag' : ' bags'));
                set('neededBy', neededBy ? new Date(neededBy + 'T00:00:00').toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) : '—');
                set('hospital', document.getElementById('rbHospital').value + ', ' + document.getElementById('rbCity').value);
                set('reason', document.getElementById('rbReason').value);
                set('file', fileInput.files.length ? fileInput.files[0].name : 'No file attached');

                showStep('review');
            });

            document.getElementById('rbBack').addEventListener('click', () => showStep('form'));

            // One click sends one request.
            form.addEventListener('submit', () => { document.getElementById('rbSubmit').disabled = true; });

            // A request that came back with errors reopens with what was typed. The file must be chosen again.
            if (hasErrors && old.organization_id) {
                const i = facilities.findIndex((f) => String(f.id) === String(old.organization_id));
                if (i >= 0) {
                    form.querySelectorAll('input[name="blood_type_needed"]').forEach((r) => { r.checked = r.value === old.blood_type_needed; });
                    units.value = old.units_needed || 1;
                    document.getElementById('rbNeededBy').value = old.expires_at || '';
                    document.getElementById('rbHospital').value = old.hospital_location || '';
                    document.getElementById('rbCity').value = old.city || '';
                    document.getElementById('rbReason').value = old.notes || '';
                    window.addEventListener('load', () => openRequest(i, true));
                }
            }
        })();
    </script>
    @endpush
</x-layouts.member>

<x-layouts.organization heading="New Donation Drive" subheading="Announce a donation event and pin its venue">

    <link rel="stylesheet" href="{{ asset('vendor/leaflet-1.9.4/leaflet.css') }}">

    <style>
        .dc-map-panel { display: flex; flex-direction: column; height: 100%; min-height: 460px; }
        .dc-map-tools { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: .6rem; }
        .dc-search { position: relative; flex: 1 1 240px; }
        .dc-search-results { position: absolute; top: calc(100% + 4px); left: 0; right: 0; z-index: 1000; background: #fff; border: 1px solid var(--bl-border-strong); border-radius: 10px; box-shadow: 0 10px 24px rgba(28,28,30,.12); max-height: 240px; overflow-y: auto; display: none; }
        .dc-search-results button { display: block; width: 100%; text-align: left; border: 0; background: #fff; padding: .5rem .75rem; font-size: .82rem; border-bottom: 1px solid var(--bl-divider); }
        .dc-search-results button:last-child { border-bottom: 0; }
        .dc-search-results button:hover { background: var(--bl-hover); }
        .dc-search-results .none { padding: .5rem .75rem; font-size: .82rem; color: var(--bl-muted); }
        #driveLocationMap { flex: 1; min-height: 360px; border-radius: 12px; border: 1px solid var(--bl-border); }
        .dc-pin-status { display: flex; align-items: center; gap: .5rem; margin-top: .6rem; font-size: .84rem; }
        .dc-pin-status i { color: #A6322F; }

        @media (min-width: 992px) and (min-height: 700px) {
            .dc-map-panel { height: calc(100vh - 9.5rem); position: sticky; top: 1rem; }
        }
    </style>

    <div class="ob">

        <a href="{{ route('organization.drives.index') }}" class="ob-back"><i class="ph ph-caret-left"></i> Back to donation drives</a>

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">{{ $org->org_name }}</div>
                <h1>Post a new drive</h1>
            </div>
        </div>

        @include('organization.partials.ui')

        <form method="POST" action="{{ route('organization.drives.store') }}">
            @csrf
            <div class="row g-3">

                <!-- Details -->
                <div class="col-lg-5">
                    <div class="ob-panel">
                        <p class="ob-panel-title mb-3"><i class="ph ph-calendar-plus"></i> Drive details</p>

                        <div class="mb-3">
                            <label class="ob-label" for="driveTitle">Title</label>
                            <input type="text" id="driveTitle" name="title" value="{{ old('title') }}" class="ob-input form-control" placeholder="e.g. Community Blood Drive" required>
                        </div>

                        <div class="mb-3">
                            <label class="ob-label" for="driveCity">City</label>
                            <input type="text" id="driveCity" name="city" value="{{ old('city', $org->city) }}" class="ob-input form-control" required list="ph-places" autocomplete="off">
                            @include('partials.place-options')
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12">
                                <label class="ob-label" for="driveDate">Date</label>
                                <input type="date" id="driveDate" name="date" value="{{ old('date') }}" min="{{ now()->localDate()->toDateString() }}" class="ob-input form-control" required>
                            </div>
                            <div class="col-6">
                                <label class="ob-label" for="driveStart">Start time</label>
                                <input type="time" id="driveStart" name="start_time" value="{{ old('start_time') }}" class="ob-input form-control">
                            </div>
                            <div class="col-6">
                                <label class="ob-label" for="driveEnd">End time</label>
                                <input type="time" id="driveEnd" name="end_time" value="{{ old('end_time') }}" class="ob-input form-control">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="ob-label" for="driveMax">Sign-up limit (optional)</label>
                            <input type="number" id="driveMax" name="max_signups" value="{{ old('max_signups') }}" min="1" class="ob-input form-control" placeholder="No limit">
                            <div class="ob-hint">Sign-up closes when this many members have signed up. Walk-ins are not counted.</div>
                        </div>

                        <div class="mb-3">
                            <label class="ob-label" for="driveDescription">Description (optional)</label>
                            <textarea id="driveDescription" name="description" class="ob-input form-control" rows="3" placeholder="What the drive is for, who is organizing it...">{{ old('description') }}</textarea>
                        </div>

                        @include('organization.partials.drive-detail-fields')

                        <input type="hidden" name="latitude" id="driveLatitude" value="{{ old('latitude') }}">
                        <input type="hidden" name="longitude" id="driveLongitude" value="{{ old('longitude') }}">

                        <div class="d-flex gap-2">
                            <button type="submit" class="ob-btn ob-btn-primary"><i class="ph ph-paper-plane-tilt"></i> Post drive</button>
                            <a href="{{ route('organization.drives.index') }}" class="ob-btn">Cancel</a>
                        </div>
                    </div>
                </div>

                <!-- Venue map -->
                <div class="col-lg-7">
                    <div class="ob-panel dc-map-panel">
                        <div class="ob-panel-head mb-2">
                            <p class="ob-panel-title"><i class="ph ph-map-pin"></i> Venue</p>
                            <span class="ob-muted">Click the map to drop the pin, then drag it to adjust</span>
                        </div>

                        <div class="dc-map-tools">
                            <div class="dc-search">
                                <input type="search" id="driveSearch" class="ob-input form-control" placeholder="Search a place or address, then press Enter" autocomplete="off" aria-label="Search a place or address">
                                <div class="dc-search-results" id="driveSearchResults"></div>
                            </div>
                            <button type="button" class="ob-btn" id="driveLocateBtn"><i class="ph ph-crosshair"></i> My location</button>
                            <button type="button" class="ob-btn" id="driveOrgBtn"><i class="ph ph-buildings"></i> Our address</button>
                        </div>

                        <div id="driveLocationMap" class="bl-map-wait"></div>

                        <div class="dc-pin-status">
                            <i class="ph ph-map-trifold"></i>
                            <span id="drivePinText">No pin set. The drive will use your organization's registered location.</span>
                            <button type="button" class="ob-btn ob-btn-sm ms-auto" id="driveClearBtn" style="display:none;">Remove pin</button>
                        </div>
                    </div>
                </div>

            </div>
        </form>

    </div>

    @push('scripts')
    <script src="{{ asset('vendor/leaflet-1.9.4/leaflet.js') }}"></script>
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            const orgPoint = [{{ (float) ($org->latitude ?? 10.3157) }}, {{ (float) ($org->longitude ?? 123.8854) }}];
            const hasOrgPoint = @json($org->latitude !== null && $org->longitude !== null);

            const latInput = document.getElementById('driveLatitude');
            const lngInput = document.getElementById('driveLongitude');
            const pinText = document.getElementById('drivePinText');
            const clearBtn = document.getElementById('driveClearBtn');
            const noPinText = pinText.textContent;

            const map = L.map('driveLocationMap', { scrollWheelZoom: true }).setView(orgPoint, 14);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            }).addTo(map);

            L.control.scale({ imperial: false }).addTo(map);

            // The panel gets its final height after the page lays out.
            window.addEventListener('load', () => map.invalidateSize());

            let marker = null;

            function showCoords(lat, lng) {
                latInput.value = lat.toFixed(7);
                lngInput.value = lng.toFixed(7);
                pinText.textContent = `Pinned at ${lat.toFixed(6)}, ${lng.toFixed(6)}. Drag the pin to fine-tune.`;
                clearBtn.style.display = '';
            }

            function setPin(lat, lng, zoom) {
                if (marker) {
                    marker.setLatLng([lat, lng]);
                } else {
                    marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                    marker.on('dragend', () => {
                        const p = marker.getLatLng();
                        showCoords(p.lat, p.lng);
                    });
                }
                showCoords(lat, lng);
                if (zoom) map.setView([lat, lng], Math.max(map.getZoom(), zoom));
            }

            function clearPin() {
                if (marker) { map.removeLayer(marker); marker = null; }
                latInput.value = '';
                lngInput.value = '';
                pinText.textContent = noPinText;
                clearBtn.style.display = 'none';
            }

            map.on('click', (e) => setPin(e.latlng.lat, e.latlng.lng));
            clearBtn.addEventListener('click', clearPin);

            // A pin chosen before a failed submit comes back with the form.
            if (latInput.value && lngInput.value) {
                setPin(parseFloat(latInput.value), parseFloat(lngInput.value), 17);
            }

            document.getElementById('driveOrgBtn').addEventListener('click', () => {
                if (hasOrgPoint) {
                    setPin(orgPoint[0], orgPoint[1], 17);
                } else {
                    pinText.textContent = 'Your organization has no registered map location yet. Click the map to set the venue.';
                }
            });

            document.getElementById('driveLocateBtn').addEventListener('click', () => {
                if (!navigator.geolocation) {
                    pinText.textContent = 'This browser cannot share your location. Click the map to set the venue.';
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => setPin(pos.coords.latitude, pos.coords.longitude, 17),
                    () => { pinText.textContent = 'Your location could not be read. Click the map to set the venue.'; },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            });

            // Place search (OpenStreetMap Nominatim), limited to the Philippines.
            const searchInput = document.getElementById('driveSearch');
            const results = document.getElementById('driveSearchResults');

            function showResults(places) {
                results.innerHTML = '';
                if (places.length === 0) {
                    const none = document.createElement('div');
                    none.className = 'none';
                    none.textContent = 'No place found. Try a street, barangay or landmark name.';
                    results.appendChild(none);
                }
                places.forEach((place) => {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.textContent = place.display_name;
                    item.addEventListener('click', () => {
                        setPin(parseFloat(place.lat), parseFloat(place.lon), 17);
                        results.style.display = 'none';
                    });
                    results.appendChild(item);
                });
                results.style.display = 'block';
            }

            searchInput.addEventListener('keydown', (e) => {
                if (e.key !== 'Enter') return;
                e.preventDefault(); // Enter searches; it must not submit the drive form.

                const q = searchInput.value.trim();
                if (q.length < 3) return;

                const note = (text) => {
                    const row = document.createElement('div');
                    row.className = 'none';
                    row.setAttribute('role', 'status');
                    row.textContent = text;
                    results.replaceChildren(row);
                    results.style.display = 'block';
                };
                window.blSearchWait(results, 'Searching…');

                fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=6&countrycodes=ph&q=${encodeURIComponent(q)}`)
                    .then((res) => { if (!res.ok) throw new Error(res.status); return res.json(); })
                    // A late answer for older text is dropped.
                    .then((places) => { if (searchInput.value.trim() === q) showResults(places); })
                    .catch(() => { if (searchInput.value.trim() === q) note('Couldn\'t search right now. Try again.'); });
            });

            document.addEventListener('click', (e) => {
                if (!results.contains(e.target) && e.target !== searchInput) results.style.display = 'none';
            });
        })();
    </script>
    @endpush

</x-layouts.organization>

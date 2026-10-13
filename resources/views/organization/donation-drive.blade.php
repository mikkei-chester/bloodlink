<x-landingPage.orgSidebar heading="Donation Drives" subheading="Create and manage your organization's donation drives">

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">   

    <style>
        .fdo { color: #1C1C1E; }

        .fdo-banner { position: relative; overflow: hidden; background: linear-gradient(120deg, #7A231D 0%, #8E2A23 60%, #7A231D 100%); border-radius: 20px; padding: 2.25rem 2.5rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap; }
        .fdo-banner::before { content: ''; position: absolute; right: -70px; top: -70px; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.07); }
        .fdo-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .78rem; letter-spacing: .06em; text-transform: uppercase; display: flex; align-items: center; gap: .4rem; position: relative; z-index: 1; }
        .fdo-banner h1 { color: #fff; font-weight: 800; font-size: 2rem; margin: .3rem 0 .5rem; position: relative; z-index: 1; }
        .fdo-banner p { color: rgba(255,255,255,.78); font-size: .88rem; margin: 0; max-width: 34rem; position: relative; z-index: 1; }
        .fdo-btn-white { background: #fff; border: 0; color: #7A231D; border-radius: 10px; padding: .65rem 1.2rem; font-weight: 700; font-size: .84rem; display: inline-flex; align-items: center; gap: .4rem; position: relative; z-index: 1; }
        .fdo-btn-white:hover { background: #FDEDEF; color: #7A231D; }

        .fdo-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.35rem 1.5rem; }
        .fdo-panel-title { font-weight: 700; font-size: .95rem; display: flex; align-items: center; gap: .45rem; margin-bottom: 1rem; }
        .fdo-panel-title i { color: #A6322F; }
        .fdo-label { font-size: .72rem; font-weight: 700; color: #4A4744; margin-bottom: .3rem; }
        .fdo-input, .fdo-select { border: 1px solid #E4E1DC; border-radius: 10px; font-size: .88rem; padding: .6rem .85rem; }
        .fdo-input:focus, .fdo-select:focus { border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.12); }
        .fdo-btn-primary { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .6rem 1.2rem; font-weight: 700; font-size: .85rem; display: inline-flex; align-items: center; gap: .4rem; }
        .fdo-btn-primary:hover { background: #611B16; color: #fff; }

        .fdo-badge { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; }
        .fdo-badge-fulfilled { background: #DFF3E6; color: #2F7B4C; }

        .fdo-drive-card { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: 1.1rem 1.25rem; margin-bottom: .85rem; display: flex; align-items: center; gap: 1rem; transition: box-shadow .15s ease, transform .15s ease; }
        .fdo-drive-card:hover { box-shadow: 0 8px 20px rgba(28,28,30,.06); transform: translateY(-1px); }
        .fdo-drive-date { flex-shrink: 0; width: 54px; text-align: center; background: #FBE3E1; border-radius: 12px; padding: .5rem 0; }
        .fdo-drive-date .m { display: block; font-size: .68rem; font-weight: 800; text-transform: uppercase; color: #A6322F; }
        .fdo-drive-date .d { display: block; font-size: 1.25rem; font-weight: 800; color: #7A231D; }
        .fdo-drive-body { flex: 1; min-width: 0; }
        .fdo-drive-title { font-weight: 700; font-size: .95rem; }
        .fdo-drive-meta { color: #6B6862; font-size: .78rem; margin-top: .15rem; }
        .fdo-btn-outline-sm { border: 1px solid #7A231D; color: #7A231D; background: #fff; border-radius: 8px; font-size: .78rem; font-weight: 700; padding: .4rem .9rem; white-space: nowrap; text-decoration: none; }
        .fdo-btn-outline-sm:hover { background: #7A231D; color: #fff; }

        @media (max-width: 575.98px) { .fdo-banner { padding: 1.75rem 1.5rem; } }
    </style>

    <div class="fdo">

        <div class="fdo-banner">
            <div>
                <div class="eyebrow"><i class="bi bi-megaphone"></i> Donation Drives</div>
                <h1>{{ $drives->count() }} Drive{{ $drives->count() === 1 ? '' : 's' }} Posted</h1>
                <p>Announce events, then record donations as they come in.</p>
            </div>
            <button type="button" class="fdo-btn-white" data-bs-toggle="collapse" data-bs-target="#newDriveForm">
                <i class="bi bi-plus-lg"></i> New Drive
            </button>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div id="newDriveForm" class="collapse mb-4">
            <div class="fdo-panel">
                <p class="fdo-panel-title"><i class="bi bi-calendar-plus"></i> Post a New Drive</p>
                <form method="POST" action="{{ route('organization.drives.store') }}">
                    @csrf
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="fdo-label">Title</label>
                            <input type="text" name="title" class="fdo-input form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="fdo-label">Pin This Drive's Location (optional)</label>
                            <div id="driveLocationMap" style="height: 280px; border-radius: 12px; border: 1px solid #EFEAE6; overflow: hidden;"></div>
                            <div class="form-text small mt-2">Click the map to set the exact venue. Leave it unpinned to use your organization's registered location.</div>
                            <input type="hidden" name="latitude" id="driveLatitude">
                            <input type="hidden" name="longitude" id="driveLongitude">
                            <div id="driveLatLngPreview" class="small text-secondary mt-2" style="display:none;">
                                <i class="bi bi-geo-alt-fill" style="color:#7a231d;"></i> Pinned: <span id="driveLatLngText"></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="fdo-label">City</label>
                            <input type="text" name="city" class="fdo-input form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="fdo-label">Description</label>
                        <textarea name="description" class="fdo-input form-control" rows="2"></textarea>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="fdo-label">Date</label>
                            <input type="date" name="date" class="fdo-input form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="fdo-label">Start Time</label>
                            <input type="time" name="start_time" class="fdo-input form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="fdo-label">End Time</label>
                            <input type="time" name="end_time" class="fdo-input form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="fdo-label">Sign-up Limit (optional)</label>
                            <input type="number" name="max_signups" min="1" class="fdo-input form-control" placeholder="No limit">
                        </div>
                    </div>
                    <button type="submit" class="fdo-btn-primary"><i class="bi bi-send"></i> Post Drive</button>
                </form>
            </div>
        </div>

        @forelse ($drives as $drive)
            <div class="fdo-drive-card">
                <div class="fdo-drive-date">
                    <span class="m">{{ $drive->date->format('M') }}</span>
                    <span class="d">{{ $drive->date->format('j') }}</span>
                </div>
                <div class="fdo-drive-body">
                    <div class="fdo-drive-title">{{ $drive->title }}</div>
                    <div class="fdo-drive-meta"><i class="bi bi-geo-alt"></i> {{ $drive->city }}</div>
                </div>
                <span class="fdo-badge fdo-badge-fulfilled"><i class="bi bi-droplet-fill"></i> {{ $drive->drive_donations_count }}</span>
                <a href="{{ route('organization.drives.show', $drive) }}" class="fdo-btn-outline-sm">View Details</a>
            </div>
        @empty
            <p class="text-secondary text-center py-4">No drives posted yet. Click "New Drive" above to announce one.</p>
        @endforelse

    </div>


    @push('scripts')    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (function () {
            const mapEl = document.getElementById('driveLocationMap');
            if (!mapEl) return;

            const orgLat = {{ auth()->user()->organization->latitude ?? 10.3157 }};
            const orgLng = {{ auth()->user()->organization->longitude ?? 123.8854 }};
            const map = L.map('driveLocationMap').setView([orgLat, orgLng], 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            }).addTo(map);

            let marker = null;
            const latInput = document.getElementById('driveLatitude');
            const lngInput = document.getElementById('driveLongitude');
            const preview = document.getElementById('driveLatLngPreview');
            const previewText = document.getElementById('driveLatLngText');

            function updateCoords(lat, lng) {
                latInput.value = lat.toFixed(7);
                lngInput.value = lng.toFixed(7);
                previewText.textContent = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
                preview.style.display = 'block';
            }

            function setPin(lat, lng) {
                if (marker) {
                    marker.setLatLng([lat, lng]);
                } else {
                    marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                    marker.on('dragend', () => {
                        const p = marker.getLatLng();
                        updateCoords(p.lat, p.lng);
                    });
                }
                updateCoords(lat, lng);
            }

            map.on('click', (e) => setPin(e.latlng.lat, e.latlng.lng));

            // The form starts collapsed, so Leaflet must resize once it opens.
            document.getElementById('newDriveForm')
                .addEventListener('shown.bs.collapse', () => map.invalidateSize());
        })();
    </script>
    @endpush

</x-landingPage.orgSidebar>
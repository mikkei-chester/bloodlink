<x-landingPage.navigationAndFooter>
@php
  $drives = $drives ?? [
    ['id'=>1,'name'=>'Downtown Community Blood Drive','org'=>'City Health Office','address'=>'Freedom Park, Davao City','lat'=>7.0731,'lng'=>125.6128,'date'=>now()->addDays(3)->format('Y-m-d'),'time'=>'8:00 AM – 3:00 PM','slots'=>14,'needs'=>['O−','A−']],
    ['id'=>2,'name'=>'University Bayanihan Drive','org'=>'Student Volunteers','address'=>'Main Gymnasium, Davao City','lat'=>7.0560,'lng'=>125.5900,'date'=>now()->addDays(6)->format('Y-m-d'),'time'=>'9:00 AM – 4:00 PM','slots'=>40,'needs'=>['O+','B+']],
    ['id'=>3,'name'=>'Riverside Barangay Drive','org'=>'Barangay Health Workers','address'=>'Barangay Hall, Davao City','lat'=>7.1010,'lng'=>125.6450,'date'=>now()->addDays(9)->format('Y-m-d'),'time'=>'8:00 AM – 12:00 PM','slots'=>8,'needs'=>['AB−','O−']],
    ['id'=>4,'name'=>'Harbor Hospital Donor Day','org'=>'Harbor General Hospital','address'=>'Blood Bank, Cebu City','lat'=>10.3157,'lng'=>123.8854,'date'=>now()->addDays(4)->format('Y-m-d'),'time'=>'7:30 AM – 2:00 PM','slots'=>22,'needs'=>['A+','O+']],
    ['id'=>5,'name'=>'Metro Plaza Mobile Drive','org'=>'BloodLink Volunteers','address'=>'Central Plaza, Quezon City','lat'=>14.6760,'lng'=>121.0437,'date'=>now()->addDays(5)->format('Y-m-d'),'time'=>'10:00 AM – 6:00 PM','slots'=>31,'needs'=>['B−','O−']],
    ['id'=>6,'name'=>'Parish Life-Giving Sunday','org'=>'St. Joseph Parish','address'=>'Parish Hall, Quezon City','lat'=>14.6500,'lng'=>121.0500,'date'=>now()->addDays(11)->format('Y-m-d'),'time'=>'9:00 AM – 1:00 PM','slots'=>6,'needs'=>['AB+','A−']],
  ];
@endphp

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">

<section id="find-drive" class="sec-v2 sec-v2--finder finder-v3" aria-labelledby="find-drive-title">
  <div class="container sec-v2__inner">

    <!-- heading -->
    <div class="finder-v3__intro finder-v3__hero-heading text-center mx-auto mb-5">
      <div class="finder-v3__hero-image" aria-hidden="true">
        <img src="{{ asset('imgs/section3.png') }}" alt="" loading="lazy" decoding="async">
      </div>
      <div class="finder-v3__hero-content">
        <span class="hero-v2__eyebrow"><span class="hero-v2__pulse"></span>Explore drives with ease</span>
      <h2 id="find-drive-title" class="sec-v2__title mb-3">Find your next chance to <span class="text-brand">give back.</span></h2>
      <p class="sec-v2__lead mx-auto mb-0">Search your city or share your location. We’ll surface welcoming local drives with open slots and the blood types needed most.</p>
      </div>
    </div>

    <!-- search -->
    <form id="driveSearch" class="glass-card finder-search finder-v3__search p-3 p-md-4 mb-4" role="search" autocomplete="off">
      <div class="row g-3 align-items-end">
        <div class="col-lg-5">
          <label for="fQuery" class="form-label">City or address</label>
          <div class="input-icon-group">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg>
            <input id="fQuery" type="search" class="form-control" placeholder="e.g. Davao City, Cebu, Quezon City">
          </div>
        </div>
        <div class="col-6 col-lg-2">
          <label for="fRadius" class="form-label">Within</label>
          <select id="fRadius" class="form-select">
            <option value="10">10 km</option>
            <option value="25" selected>25 km</option>
            <option value="50">50 km</option>
            <option value="100">100 km</option>
          </select>
        </div>
        <div class="col-6 col-lg-2">
          <label for="fDate" class="form-label">From date</label>
          <input id="fDate" type="date" class="form-control" min="{{ now()->format('Y-m-d') }}">
        </div>
        <div class="col-lg-3 d-flex gap-2">
          <button type="submit" class="btn btn-brand fw-bold flex-grow-1 py-2">Find drives</button>
          <button type="button" id="fLocate" class="btn btn-outline-brand fw-bold py-2 d-inline-flex align-items-center gap-2" title="Use my current location">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="8"/><line x1="12" y1="1" x2="12" y2="4"/><line x1="12" y1="20" x2="12" y2="23"/><line x1="1" y1="12" x2="4" y2="12"/><line x1="20" y1="12" x2="23" y2="12"/></svg>
            <span class="d-none d-md-inline">Near me</span>
          </button>
        </div>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
        <span class="small text-secondary me-1">Popular:</span>
        @foreach (['Davao City','Cebu City','Quezon City'] as $city)
          <button type="button" class="faq-chip js-city" data-city="{{ $city }}">{{ $city }}</button>
        @endforeach
      </div>
      <p id="finderStatus" class="small text-secondary mb-0 mt-3" role="status" aria-live="polite">Showing all upcoming drives. Search a place to see the closest ones.</p>
    </form>

    <!-- map + results -->
    <div class="row g-4 mb-5 finder-v3__workspace">
      <div class="col-lg-8">
        <div class="photo-frame finder-v3__map-frame overflow-hidden">
          <div id="driveMap" class="finder-map" role="application" aria-label="Map of blood donation drives"></div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="finder-v3__list-head"><span>Upcoming drives</span><small>Tap a drive to locate it</small></div>
        <div id="driveList" class="finder-list" aria-label="Drive results"></div>
      </div>
    </div>

    <!-- how to use -->
    <div class="text-center mb-4 finder-v3__section-heading">
      <h3 class="sec-v2__title sec-v2__title--md mb-0">Booking a drive takes four steps</h3>
    </div>
    <div class="row g-4 mb-5 finder-v3__workspace">
      @foreach ([
        ['Search your area','Type a city or tap Near me. The map jumps to the closest drives.','<circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/>'],
        ['Tap a pin','Hover or tap any pin to see the date, time, address, open slots and the blood types needed.','<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>'],
        ['Check you’re eligible','Most healthy adults can give. The checklist below covers weight, age and rest.','<path d="M9 12l2 2 4-4"/><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/>'],
        ['Book your slot','Log in or create a free account to reserve a time. It takes about a minute.','<rect x="3" y="4.5" width="18" height="16" rx="2.5"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="8" y1="2.5" x2="8" y2="6.5"/><line x1="16" y1="2.5" x2="16" y2="6.5"/>'],
      ] as $i => [$title, $text, $icon])
        <div class="col-sm-6 col-lg-3">
          <div class="glass-card content-card finder-v3__step-card p-4 h-100">
            <span class="help-icon mb-3"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg></span>
            <p class="faq-category-label mb-1">Step {{ $i + 1 }}</p>
            <h4 class="h6 fw-bold mb-2">{{ $title }}</h4>
            <p class="small text-secondary mb-0">{{ $text }}</p>
          </div>
        </div>
      @endforeach
    </div>

    <!-- checklist -->
    <div class="row g-4 mb-5 finder-v3__workspace">
      @foreach ([
        'Before you donate' => ['Eat a healthy meal and drink extra water','Sleep at least 6 hours the night before','Wear a top with sleeves that roll above the elbow','Bring a valid government ID','Skip alcohol for 24 hours'],
        'You can usually donate if you' => ['Are 16–65 years old (16–17 needs guardian consent)','Weigh at least 50 kg (110 lb)','Feel well today, with no fever or cold','Haven’t donated whole blood in the last 3 months','Haven’t had a tattoo or piercing in the last 6 months'],
      ] as $heading => $items)
        <div class="col-md-6">
          <div class="glass-card finder-v3__check-card p-4 h-100">
            <h4 class="h5 fw-bold mb-3">{{ $heading }}</h4>
            <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
              @foreach ($items as $item)
                <li class="d-flex gap-2 small"><svg class="text-brand flex-shrink-0 mt-1" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>{{ $item }}</li>
              @endforeach
            </ul>
          </div>
        </div>
      @endforeach
    </div>

    <!-- faq -->
    <div class="mx-auto finder-v3__faq" style="max-width:46rem;">
      <div class="accordion faq-accordion" id="finderFaq">
        @foreach ([
          ['Do I need an account to search?','No. Anyone can browse drives and open pin details. You only need an account when you book a slot.'],
          ['Why does the site ask for my location?','Only to sort drives by distance. Your position stays in your browser and isn’t stored. You can always type a city instead.'],
          ['What if no drives show up nearby?','Widen the distance, clear the date filter, or try a nearby city. New drives are added every week.'],
          ['How long does a donation take?','The donation itself takes about 10–15 minutes. Plan on about an hour for registration, screening and rest.'],
        ] as $n => [$q, $a])
          <div class="accordion-item">
            <h4 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#ff{{ $n }}" aria-expanded="false" aria-controls="ff{{ $n }}">{{ $q }}</button></h4>
            <div id="ff{{ $n }}" class="accordion-collapse collapse" data-bs-parent="#finderFaq"><div class="accordion-body">{{ $a }}</div></div>
          </div>
        @endforeach
      </div>
    </div>

  </div>
</section>

<!-- login / sign-up prompt -->
<div class="modal fade" id="bookModal" tabindex="-1" aria-labelledby="bookModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content finder-v3__modal border-0 rounded-4 overflow-hidden">
      <div class="finder-modal__head text-white text-center p-4 position-relative">
        <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
        <span class="help-icon mx-auto mb-3 text-white" style="background:rgba(255,255,255,.16);border-color:rgba(255,255,255,.28);">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C9 7 5 11.5 5 15.5A7 7 0 0 0 19 15.5C19 11.5 15 7 12 2Z"/></svg>
        </span>
        <h3 id="bookModalTitle" class="h4 fw-bold mb-1">Log in to book your slot</h3>
        <p class="mb-0 small" style="color:rgba(255,255,255,.82);">You’re booking: <strong id="bookDriveName"></strong></p>
      </div>
      <div class="modal-body p-4">
        <p class="small text-secondary text-center mb-4">Booking is only for registered donors, so we can confirm your slot and send reminders. Browsing stays free.</p>
        <div class="d-grid gap-2">
          <a id="bookLogin" href="{{ route('login') }}" class="btn btn-brand fw-bold py-2">Log in</a>
          <a id="bookSignup" href="{{ route('register') }}" class="btn btn-outline-brand fw-bold py-2">Create a free account</a>
          <button type="button" class="btn btn-link text-secondary small" data-bs-dismiss="modal">Keep browsing drives</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
(function () {
  const drives = @json($drives);
  const loginUrl = @json(route('login')), signupUrl = @json(route('register'));
  const $ = s => document.querySelector(s);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const day = d => new Date(d + 'T00:00:00');
  const nice = d => day(d).toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' });
  const km = (a, b, c, d) => { const r = Math.PI / 180, x = (c - a) * r, y = (d - b) * r,
    h = Math.sin(x / 2) ** 2 + Math.cos(a * r) * Math.cos(c * r) * Math.sin(y / 2) ** 2; return 12742 * Math.asin(Math.sqrt(h)); };
  const say = t => $('#finderStatus').textContent = t;

  const map = L.map('driveMap', { scrollWheelZoom: false });
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
  const layer = L.layerGroup().addTo(map);
  const pinIcon = L.divIcon({ className: '', html: '<div class="drive-pin"></div>', iconSize: [34, 34], iconAnchor: [17, 41], popupAnchor: [0, -44] });
  let origin = null, originMarker = null, markers = {};

  function popup(d) {
    const few = d.slots <= 10;
    return `<div class="drive-popup">
      <span class="badge-status ${few ? 'badge-urgent' : 'badge-success'} mb-2">${few ? 'Only ' + d.slots + ' slots left' : d.slots + ' slots open'}</span>
      <h4 class="h6 fw-bold mb-1">${esc(d.name)}</h4>
      <p class="small text-secondary mb-2">${esc(d.org)}</p>
      <p class="small mb-1"><strong>${nice(d.date)}</strong> · ${esc(d.time)}</p>
      <p class="small text-secondary mb-2">${esc(d.address)}${d.dist != null ? ' · ' + d.dist.toFixed(1) + ' km away' : ''}</p>
      <p class="small mb-3">Needed: ${d.needs.map(n => `<span class="badge-status badge-high">${esc(n)}</span>`).join(' ')}</p>
      <button type="button" class="btn btn-brand btn-sm fw-bold w-100 js-book" data-id="${d.id}">Book an appointment</button>
    </div>`;
  }

  function setActive(id) {
    document.querySelectorAll('#driveList .list-item').forEach(el => el.classList.toggle('is-active', el.dataset.id == id));
    const el = document.querySelector(`#driveList .list-item[data-id="${id}"]`);
    if (el) el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }

  function render(label) {
    const radius = +$('#fRadius').value, from = $('#fDate').value;
    const found = drives
      .map(d => ({ ...d, dist: origin ? km(origin[0], origin[1], d.lat, d.lng) : null }))
      .filter(d => (!origin || d.dist <= radius) && (!from || d.date >= from))
      .sort((a, b) => origin ? a.dist - b.dist : day(a.date) - day(b.date));

    layer.clearLayers(); markers = {};
    const list = $('#driveList'); list.innerHTML = '';

    found.forEach(d => {
      const m = L.marker([d.lat, d.lng], { icon: pinIcon, title: d.name }).bindPopup(popup(d), { maxWidth: 260 }).addTo(layer);
      m.on('mouseover', () => m.openPopup()).on('popupopen', () => setActive(d.id));
      markers[d.id] = m;
      const dt = day(d.date), few = d.slots <= 10;
      list.insertAdjacentHTML('beforeend', `
        <div class="list-item d-flex align-items-center gap-3" data-id="${d.id}" tabindex="0" role="button" aria-label="Show ${esc(d.name)} on the map">
          <div class="list-item-icon finder-day"><span>${dt.getDate()}<small>${dt.toLocaleDateString(undefined, { month: 'short' })}</small></span></div>
          <div class="flex-grow-1 min-w-0">
            <h4 class="h6 fw-bold mb-1">${esc(d.name)}</h4>
            <p class="small text-secondary mb-1">${esc(d.address)}</p>
            <span class="badge-status ${few ? 'badge-urgent' : 'badge-success'}">${few ? 'Few slots' : 'Open'}</span>
            ${d.dist != null ? `<span class="small text-secondary ms-1">${d.dist.toFixed(1)} km</span>` : ''}
          </div>
        </div>`);
    });

    if (!found.length) {
      list.innerHTML = `<div class="faq-empty"><h4 class="h6 fw-bold mb-1">No drives match yet</h4><p class="small text-secondary mb-0">Try a larger distance, clear the date, or search a nearby city.</p></div>`;
    }

    const pts = found.slice(0, 5).map(d => [d.lat, d.lng]);
    if (origin) pts.push(origin);
    if (pts.length > 1) map.fitBounds(pts, { padding: [50, 50], maxZoom: 14 });
    else if (pts.length) map.setView(pts[0], 12);
    else if (!origin) map.setView([12.9, 122.7], 5);

    if (origin) say(found.length ? `${found.length} drive${found.length > 1 ? 's' : ''} within ${radius} km of ${label}, closest first.` : `No drives within ${radius} km of ${label}.`);
    else say(`Showing all ${found.length} upcoming drives. Search a place to see the closest ones.`);
  }

  function setOrigin(lat, lng, label) {
    origin = [lat, lng];
    if (originMarker) map.removeLayer(originMarker);
    originMarker = L.marker(origin, { icon: L.divIcon({ className: '', html: '<div class="user-dot"></div>', iconSize: [16, 16] }), keyboard: false })
      .bindTooltip(label, { direction: 'top' }).addTo(map);
    render(label);
  }

  async function search(q) {
    if (!q.trim()) return say('Type a city or address first, or tap Near me.');
    say('Searching…');
    try {
      const r = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' + encodeURIComponent(q));
      const j = await r.json();
      if (!j.length) return say('We couldn’t find that place. Check the spelling or try a bigger city nearby.');
      setOrigin(+j[0].lat, +j[0].lon, j[0].display_name.split(',')[0]);
    } catch (e) { say('Search is unavailable right now. Check your connection and try again.'); }
  }

  $('#driveSearch').addEventListener('submit', e => { e.preventDefault(); search($('#fQuery').value); });
  $('#fRadius').addEventListener('change', () => render(origin ? 'your search' : ''));
  $('#fDate').addEventListener('change', () => render(origin ? 'your search' : ''));
  document.querySelectorAll('.js-city').forEach(b => b.addEventListener('click', () => { $('#fQuery').value = b.dataset.city; search(b.dataset.city); }));

  $('#fLocate').addEventListener('click', () => {
    if (!navigator.geolocation) return say('Your browser can’t share location. Search a city instead.');
    say('Finding your location…');
    navigator.geolocation.getCurrentPosition(
      p => setOrigin(p.coords.latitude, p.coords.longitude, 'your location'),
      () => say('Location access is blocked. Allow it in your browser, or search a city instead.'),
      { enableHighAccuracy: true, timeout: 10000 });
  });

  // list -> map
  const pick = el => { const m = el && markers[el.dataset.id]; if (m) { map.flyTo(m.getLatLng(), Math.max(map.getZoom(), 13), { duration: .6 }); m.openPopup(); } };
  $('#driveList').addEventListener('click', e => pick(e.target.closest('.list-item')));
  $('#driveList').addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(e.target.closest('.list-item')); } });

  // book -> login/sign-up prompt (?drive=ID lets your auth pages send them back after signing in)
  document.addEventListener('click', e => {
    const b = e.target.closest('.js-book'); if (!b) return;
    const d = drives.find(x => x.id == b.dataset.id); if (!d) return;
    $('#bookDriveName').textContent = d.name;
    $('#bookLogin').href = loginUrl + '?drive=' + d.id;
    $('#bookSignup').href = signupUrl + '?drive=' + d.id;
    bootstrap.Modal.getOrCreateInstance('#bookModal').show();
  });

  render('');
  setTimeout(() => map.invalidateSize(), 200);
})();
</script>

</x-landingPage.navigationAndFooter>

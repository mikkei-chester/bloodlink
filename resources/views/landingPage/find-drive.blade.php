<x-landingPage.navigationAndFooter>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">

<section id="find-drive" class="sec-v2 sec-v2--finder finder-v3" aria-labelledby="find-drive-title">
  <div class="container sec-v2__inner">

    <!-- heading (same design as the About page intro) -->
    <div class="about-original__intro text-center" aria-labelledby="find-drive-title">
      <div class="about-original__story-card">
        <div class="about-original__story-orbit about-original__story-orbit--one" aria-hidden="true"></div>
        <div class="about-original__story-orbit about-original__story-orbit--two" aria-hidden="true"></div>
        <span class="about-original__story-drop about-original__story-drop--one" aria-hidden="true"></span>
        <span class="about-original__story-drop about-original__story-drop--two" aria-hidden="true"></span>
        <span class="about-original__story-drop about-original__story-drop--three" aria-hidden="true"></span>
        <div class="about-original__story-content">
          <p class="faq-category-label justify-content-center mb-3">EXPLORE DRIVES WITH EASE</p>
          <h2 id="find-drive-title" class="about-original__title fw-bold">Find your next chance to give back.</h2>
          <p class="about-original__lead mx-auto">Search your city or share your location. We’ll surface welcoming local drives near you, with their dates, times and locations.</p>
          <a class="about-original__anchor" href="#driveSearch">Start searching <span aria-hidden="true">↓</span></a>
        </div>
      </div>
    </div>

    <!-- search -->
    <form id="driveSearch" class="glass-card finder-search finder-v3__search p-3 p-md-4 mb-4" role="search" autocomplete="off">
      <div class="row g-3 align-items-end">
        <div class="col-lg-4">
          <label for="fQuery" class="form-label">City or address</label>
          <div class="input-icon-group">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg>
            <input id="fQuery" type="search" class="form-control" placeholder="e.g. Davao City, Cebu, Quezon City">
          </div>
        </div>
        <div class="col-6 col-lg-2">
          <label id="fRadiusLabel" for="fRadiusBtn" class="form-label">Within</label>
          <div class="fd-select" id="fRadiusWrap">
            {{-- Real <select> stays in the DOM (hidden) so the existing JS and any form logic keep working --}}
            <select id="fRadius" class="d-none" tabindex="-1" aria-hidden="true">
              <option value="10" data-hint="Nearby">10 km</option>
              <option value="25" data-hint="Around the city" selected>25 km</option>
              <option value="50" data-hint="Neighbouring cities">50 km</option>
              <option value="100" data-hint="Whole region">100 km</option>
            </select>
            <button type="button" id="fRadiusBtn" class="fd-select__btn" aria-haspopup="listbox" aria-expanded="false" aria-controls="fRadiusMenu" aria-labelledby="fRadiusLabel fRadiusBtn">
              <svg class="fd-select__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
              <span class="fd-select__value">25 km</span>
              <svg class="fd-select__chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <ul id="fRadiusMenu" class="fd-select__menu" role="listbox" tabindex="-1" aria-labelledby="fRadiusLabel"></ul>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <label for="fDate" class="form-label">From date</label>
          <div class="fd-date" id="fDateWrap">
            <svg class="fd-date__icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4.5" width="18" height="16" rx="2.5"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="8" y1="2.5" x2="8" y2="6.5"/><line x1="16" y1="2.5" x2="16" y2="6.5"/></svg>
            <span class="fd-date__text" id="fDateText" aria-hidden="true">Any date</span>
            {{-- Native date input sits invisibly on top: you keep the phone/desktop pickers, we control how the date reads --}}
            <input id="fDate" type="date" class="fd-date__native" min="{{ now()->format('Y-m-d') }}">
            <button type="button" id="fDateClear" class="fd-date__clear" aria-label="Clear date" hidden>
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/></svg>
            </button>
          </div>
        </div>
        <div class="col-lg-3 d-flex gap-2">
          <button type="submit" class="btn btn-brand fw-bold flex-grow-1 py-2">Find drives</button>
          <button type="button" id="fLocate" class="btn btn-outline-brand fw-bold py-2 d-inline-flex align-items-center gap-2" title="Use my current location">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="8"/><line x1="12" y1="1" x2="12" y2="4"/><line x1="12" y1="20" x2="12" y2="23"/><line x1="1" y1="12" x2="4" y2="12"/><line x1="20" y1="12" x2="23" y2="12"/></svg>
            <span class="d-none d-md-inline">Near me</span>
          </button>
        </div>
      </div>
      @if ($cities->isNotEmpty())
        <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
          <span class="small text-secondary me-1">Cities with drives:</span>
          @foreach ($cities as $city)
            <button type="button" class="faq-chip js-city" data-city="{{ $city }}">{{ $city }}</button>
          @endforeach
        </div>
      @endif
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
        ['Tap a pin','Hover or tap any pin to see the date, time and address.','<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>'],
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

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function () {
  const drives = @json($drives);
  const $ = s => document.querySelector(s);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const day = d => new Date(d + 'T00:00:00');
  // One place to change how dates read across the page (list, popups, status line, date field)
  const LOCALE = 'en-PH';
  const fmt = (d, o) => day(d).toLocaleDateString(LOCALE, o);
  const nice = d => fmt(d, { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }); // Wed, Oct 14, 2026
  const dshort = d => fmt(d, { month: 'short', day: 'numeric', year: 'numeric' });                  // Oct 14, 2026
  const km = (a, b, c, d) => { const r = Math.PI / 180, x = (c - a) * r, y = (d - b) * r,
    h = Math.sin(x / 2) ** 2 + Math.cos(a * r) * Math.cos(c * r) * Math.sin(y / 2) ** 2; return 12742 * Math.asin(Math.sqrt(h)); };
  const say = t => $('#finderStatus').textContent = t;
  // Rough driving time from the straight-line distance (config/blood.php travel_estimate). An estimate, not a route.
  const travel = @json(config('blood.travel_estimate'));
  const mins = k => { const m = Math.round(k * travel.road_factor / travel.speed_kmh * 60);
    if (m < 2) return 'under 2 min'; if (m < 60) return m + ' min';
    const t = Math.round(m / 5) * 5, h = Math.floor(t / 60), r = t % 60; return r ? `${h} h ${r} min` : `${h} h`; };

  const map = L.map('driveMap', { scrollWheelZoom: false });
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
  const layer = L.layerGroup().addTo(map);
  const pinIcon = L.divIcon({ className: '', html: '<div class="drive-pin"></div>', iconSize: [34, 34], iconAnchor: [17, 41], popupAnchor: [0, -44] });
  let origin = null, originMarker = null, markers = {};

  function popup(d) {
    return `<div class="drive-popup">
      <h4 class="h6 fw-bold mb-1">${esc(d.name)}</h4>
      <p class="small text-secondary mb-2">${esc(d.org)}</p>
      <p class="small mb-1"><strong>${nice(d.date)}</strong> · ${esc(d.time)}</p>
      <p class="small text-secondary mb-3">${esc(d.address)}${d.dist != null ? ' · ' + d.dist.toFixed(1) + ' km away, about ' + mins(d.dist) + ' by car' : ''}</p>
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
      .map(d => ({ ...d, dist: origin && d.lat !== null ? km(origin[0], origin[1], d.lat, d.lng) : null }))
      // Drives with no map location cannot be measured, so a distance search leaves them out.
      .filter(d => (!origin || (d.dist !== null && d.dist <= radius)) && (!from || d.date >= from))
      .sort((a, b) => origin ? a.dist - b.dist : day(a.date) - day(b.date));

    layer.clearLayers(); markers = {};
    const list = $('#driveList'); list.innerHTML = '';

    found.forEach(d => {
      if (d.lat !== null) {
        const m = L.marker([d.lat, d.lng], { icon: pinIcon, title: d.name }).bindPopup(popup(d), { maxWidth: 260 }).addTo(layer);
        m.on('mouseover', () => m.openPopup()).on('popupopen', () => setActive(d.id));
        markers[d.id] = m;
      }
      const dt = day(d.date);
      list.insertAdjacentHTML('beforeend', `
        <div class="list-item d-flex align-items-center gap-3" data-id="${d.id}" tabindex="0" role="button" aria-label="Show ${esc(d.name)} on the map">
          <div class="list-item-icon finder-day"><span>${dt.getDate()}<small>${fmt(d.date, { month: 'short' })}</small></span></div>
          <div class="flex-grow-1 min-w-0">
            <h4 class="h6 fw-bold mb-1">${esc(d.name)}</h4>
            <p class="small text-secondary mb-1">${esc(d.address)}</p>
            <span class="small text-secondary">${fmt(d.date, { weekday: 'short' })} · ${esc(d.time)}</span>
            ${d.lat === null ? '<span class="small text-secondary d-block">Not shown on the map</span>' : ''}
            ${d.dist != null ? `<span class="small text-secondary ms-1">${d.dist.toFixed(1)} km · ~${mins(d.dist)} drive</span>` : ''}
          </div>
        </div>`);
    });

    if (!found.length) {
      list.innerHTML = `<div class="faq-empty"><h4 class="h6 fw-bold mb-1">No drives match yet</h4><p class="small text-secondary mb-0">Try a larger distance, clear the date, or search a nearby city.</p></div>`;
    }

    const pts = found.filter(d => d.lat !== null).slice(0, 5).map(d => [d.lat, d.lng]);
    if (origin) pts.push(origin);
    if (pts.length > 1) map.fitBounds(pts, { padding: [50, 50], maxZoom: 14 });
    else if (pts.length) map.setView(pts[0], 12);
    else if (!origin) map.setView([12.9, 122.7], 5);

    const since = from ? ` from ${dshort(from)}` : '';
    if (origin) say(found.length ? `${found.length} drive${found.length > 1 ? 's' : ''} within ${radius} km of ${label}${since}, closest first.` : `No drives within ${radius} km of ${label}${since}.`);
    else say(from ? `Showing ${found.length} drive${found.length === 1 ? '' : 's'}${since}. Search a place to see the closest ones.` : `Showing all ${found.length} upcoming drives. Search a place to see the closest ones.`);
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

  // book -> login/sign-up prompt
  document.addEventListener('click', e => {
    const b = e.target.closest('.js-book'); if (!b) return;
    const d = drives.find(x => x.id == b.dataset.id); if (!d) return;
    $('#bookDriveName').textContent = d.name;
    bootstrap.Modal.getOrCreateInstance('#bookModal').show();
  });

  // ---- Distance dropdown: custom list that drives the hidden <select id="fRadius"> ----
  (() => {
    const sel = $('#fRadius'), wrap = $('#fRadiusWrap'), btn = $('#fRadiusBtn'), menu = $('#fRadiusMenu');
    const valueEl = wrap.querySelector('.fd-select__value');
    const tick = '<svg class="fd-select__tick" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
    const opts = [...sel.options].map(o => ({ t: o.textContent.trim(), h: o.dataset.hint || '' }));
    menu.innerHTML = opts.map((o, i) =>
      `<li id="fRadiusOpt${i}" class="fd-select__opt" role="option" data-i="${i}"><span><b>${esc(o.t)}</b>${o.h ? `<small>${esc(o.h)}</small>` : ''}</span>${tick}</li>`).join('');
    const items = [...menu.children];
    let cur = Math.max(sel.selectedIndex, 0), act = cur;

    const paint = () => {
      items.forEach((li, i) => { li.setAttribute('aria-selected', i === cur); li.classList.toggle('is-active', i === act); });
      valueEl.textContent = opts[cur].t;
      menu.setAttribute('aria-activedescendant', items[act].id);
    };
    const isOpen = () => wrap.classList.contains('is-open');
    const open = () => { act = cur; paint(); wrap.classList.add('is-open'); btn.setAttribute('aria-expanded', 'true'); menu.focus({ preventScroll: true }); };
    const close = refocus => { wrap.classList.remove('is-open'); btn.setAttribute('aria-expanded', 'false'); if (refocus) btn.focus(); };
    const choose = i => {
      const changed = i !== cur;
      cur = i; sel.selectedIndex = i; paint(); close(true);
      if (changed) sel.dispatchEvent(new Event('change', { bubbles: true })); // existing listener re-runs the search
    };

    btn.addEventListener('click', () => isOpen() ? close(false) : open());
    btn.addEventListener('keydown', e => { if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); open(); } });
    menu.addEventListener('keydown', e => {
      const k = e.key;
      if (k === 'ArrowDown') act = Math.min(act + 1, items.length - 1);
      else if (k === 'ArrowUp') act = Math.max(act - 1, 0);
      else if (k === 'Home') act = 0;
      else if (k === 'End') act = items.length - 1;
      else if (k === 'Enter' || k === ' ') { e.preventDefault(); return choose(act); }
      else if (k === 'Escape') { e.preventDefault(); return close(true); }
      else if (k === 'Tab') return close(false);
      else return;
      e.preventDefault(); paint();
    });
    menu.addEventListener('mousemove', e => { const li = e.target.closest('.fd-select__opt'); if (li && +li.dataset.i !== act) { act = +li.dataset.i; paint(); } });
    menu.addEventListener('click', e => { const li = e.target.closest('.fd-select__opt'); if (li) choose(+li.dataset.i); });
    document.addEventListener('click', e => { if (isOpen() && !wrap.contains(e.target)) close(false); });
    paint();
  })();

  // ---- Date field: native picker underneath, friendly "Oct 14, 2026" on top ----
  (() => {
    const input = $('#fDate'), wrap = $('#fDateWrap'), text = $('#fDateText'), clear = $('#fDateClear');
    const paint = () => {
      const v = input.value;
      wrap.classList.toggle('has-value', !!v);
      clear.hidden = !v;
      text.textContent = v ? dshort(v) : 'Any date';
    };
    input.addEventListener('input', paint);
    input.addEventListener('change', paint);
    input.addEventListener('click', () => { try { input.showPicker(); } catch (_) { /* older browsers open on their own */ } });
    clear.addEventListener('click', () => {
      input.value = ''; paint();
      input.dispatchEvent(new Event('change', { bubbles: true }));
      input.focus();
    });
    paint();
  })();

  render('');
  setTimeout(() => map.invalidateSize(), 200);
})();
</script>

<style>
  /* ---- Distance dropdown + date field (match the search bar's inputs) ---- */
  .finder-v3__search .row { position: relative; z-index: 3; } /* menu floats above the chips + status line */
  .fd-select, .fd-date { position: relative; }
  .fd-select.is-open { z-index: 30; }

  .fd-select__btn,
  .fd-date {
    display: flex; align-items: center; gap: .55rem; width: 100%;
    min-height: 3rem; padding: .7rem .9rem;
    border: 1px solid rgba(166,50,47,.16); border-radius: var(--radius-md);
    background: rgba(255,255,255,.78); color: var(--text-primary);
    font: inherit; font-size: .92rem; text-align: left; cursor: pointer;
    transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
  }
  .fd-select__btn:hover, .fd-date:hover { border-color: rgba(166,50,47,.38); }
  .fd-select__btn:focus-visible,
  .fd-select.is-open .fd-select__btn,
  .fd-date:focus-within {
    outline: 0; background: #fff; border-color: var(--brand-primary);
    box-shadow: 0 0 0 .2rem rgba(166,50,47,.12), 0 12px 24px -18px rgba(126,38,36,.65);
  }
  .fd-select__icon, .fd-date__icon { color: var(--brand-primary); flex-shrink: 0; opacity: .85; }
  .fd-select__value { flex: 1; font-weight: 600; }
  .fd-select__chev { color: var(--text-secondary); flex-shrink: 0; transition: transform .25s var(--fd-ease); }
  .fd-select.is-open .fd-select__chev { transform: rotate(180deg); }

  .fd-select__menu {
    position: absolute; top: calc(100% + .45rem); left: 0; min-width: 100%; width: max-content; max-width: 16rem;
    margin: 0; padding: .35rem; list-style: none; outline: 0;
    background: #fff; border: 1px solid rgba(166,50,47,.14); border-radius: var(--radius-md);
    box-shadow: 0 22px 40px -22px rgba(75,26,24,.55);
    opacity: 0; visibility: hidden; transform: translateY(-6px);
    transition: opacity .18s ease, transform .22s var(--fd-ease), visibility 0s linear .22s;
  }
  .fd-select.is-open .fd-select__menu { opacity: 1; visibility: visible; transform: none; transition-delay: 0s; }
  .fd-select__opt {
    display: flex; align-items: center; justify-content: space-between; gap: 1rem;
    padding: .55rem .7rem; border-radius: .6rem; cursor: pointer; color: var(--text-primary);
  }
  .fd-select__opt b { display: block; font-size: .92rem; font-weight: 700; }
  .fd-select__opt small { display: block; margin-top: .1rem; color: var(--text-secondary); font-size: .72rem; }
  .fd-select__opt.is-active { background: var(--brand-primary-light); color: var(--brand-primary-dark); }
  .fd-select__tick { color: var(--brand-primary); flex-shrink: 0; opacity: 0; }
  .fd-select__opt[aria-selected="true"] .fd-select__tick { opacity: 1; }

  .fd-date__text { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 600; }
  .fd-date:not(.has-value) .fd-date__text { color: var(--text-muted); font-weight: 500; }
  .fd-date__native { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; border: 0; }
  .fd-date__clear {
    position: relative; z-index: 2; display: grid; place-items: center; flex-shrink: 0;
    width: 1.5rem; height: 1.5rem; padding: 0; border: 0; border-radius: 50%;
    color: var(--brand-primary-dark); background: var(--brand-primary-light); cursor: pointer;
    transition: background .2s ease, color .2s ease;
  }
  .fd-date__clear[hidden] { display: none; }
  .fd-date__clear:hover, .fd-date__clear:focus-visible { color: #fff; background: var(--brand-primary); outline: 0; }

  @media (prefers-reduced-motion: reduce) {
    .fd-select__menu, .fd-select__chev { transition: none; }
  }

  /* Enhancements */
  .finder-v3__search .btn-brand {
    transition: transform .2s ease, box-shadow .2s ease;
  }
  .finder-v3__search .btn-brand:hover {
    transform: translateY(-2px) scale(1.02);
    box-shadow: 0 12px 22px -14px rgba(126,38,36,.75), 0 0 0 4px rgba(166,50,47,.2);
  }
  .finder-v3__step-card,
  .finder-v3__check-card {
    transition: transform .3s ease, box-shadow .3s ease, background .3s ease;
  }
  .finder-v3__step-card:hover,
  .finder-v3__check-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 24px 45px -24px rgba(75,26,24,.55);
    background: rgba(255,255,255,.92);
  }

  /* ---- Scroll-reveal (transform/opacity only, so it stays smooth) ---- */
  .fd-reveal {
    opacity: 0;
    transform: translateY(22px);
    transition: opacity .6s ease, transform .6s cubic-bezier(.2,.7,.2,1);
    transition-delay: var(--fd-delay, 0ms);
  }
  .fd-reveal.in-view { opacity: 1; transform: none; }

  /* Intro card: soft entrance + lift on hover */
  @keyframes fdIntroIn {
    from { opacity: 0; transform: translateY(18px) scale(.985); }
    to   { opacity: 1; transform: none; }
  }
  .finder-v3 .about-original__story-card {
    animation: fdIntroIn .9s cubic-bezier(.22,1,.36,1) backwards;
    transition: transform .4s ease, box-shadow .4s ease;
  }
  .finder-v3 .about-original__story-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 34px 60px -30px rgba(75,26,24,.72);
  }

  /* Search bar + buttons */
  .finder-v3__search { transition: box-shadow .3s ease, transform .3s ease; }
  .finder-v3__search:focus-within {
    transform: translateY(-2px);
    box-shadow: 0 22px 44px -26px rgba(75,26,24,.5), 0 0 0 3px rgba(166,50,47,.12);
  }
  #fLocate { transition: transform .2s ease, box-shadow .2s ease; }
  #fLocate:hover { transform: translateY(-2px); box-shadow: 0 12px 22px -14px rgba(126,38,36,.55); }
  .faq-chip { transition: transform .2s ease, box-shadow .2s ease; }
  .faq-chip:hover { transform: translateY(-2px); box-shadow: 0 10px 18px -12px rgba(126,38,36,.55); }

  /* Map frame */
  .finder-v3__map-frame { transition: box-shadow .35s ease, transform .35s ease; }
  .finder-v3__map-frame:hover {
    transform: translateY(-3px);
    box-shadow: 0 28px 50px -30px rgba(75,26,24,.55);
  }

  /* Drive list items */
  .finder-list .list-item {
    transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
  }
  .finder-list .list-item:hover,
  .finder-list .list-item:focus-visible {
    transform: translateX(6px);
    box-shadow: 0 16px 30px -22px rgba(75,26,24,.55);
    border-color: rgba(166,50,47,.35);
  }
  .finder-list .list-item .finder-day { transition: transform .25s ease; }
  .finder-list .list-item:hover .finder-day { transform: scale(1.08) rotate(-4deg); }

  /* Checklist ticks pop on hover */
  .finder-v3__check-card li svg { transition: transform .25s ease; }
  .finder-v3__check-card li:hover svg { transform: scale(1.25); }

  /* FAQ */
  .finder-v3__faq .accordion-item { transition: transform .25s ease, box-shadow .25s ease; }
  .finder-v3__faq .accordion-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 26px -22px rgba(75,26,24,.5);
  }

  /* ---- Smoothness pass ---- */
  :root { --fd-ease: cubic-bezier(.22,1,.36,1); }
  html { scroll-behavior: smooth; }
  .fd-reveal {
    transform: translateY(28px);
    transition: opacity .9s var(--fd-ease), transform .9s var(--fd-ease);
    transition-delay: var(--fd-delay, 0ms);
    will-change: opacity, transform;
  }
  .fd-reveal.in-view { will-change: auto; }
  .finder-v3__search,
  #fLocate, .faq-chip,
  .finder-v3__map-frame,
  .finder-list .list-item, .finder-list .list-item .finder-day,
  .finder-v3__check-card li svg,
  .finder-v3__faq .accordion-item,
  .finder-v3__step-card, .finder-v3__check-card,
  .finder-v3 .about-original__story-card {
    transition-duration: .45s;
    transition-timing-function: var(--fd-ease);
  }

  /* ---- Text fade-in ---- */
  @keyframes fdTextIn {
    from { opacity: 0; transform: translateY(14px); }
    to   { opacity: 1; transform: none; }
  }
  .finder-v3 .about-original__story-content .faq-category-label,
  .finder-v3 .about-original__lead,
  .finder-v3 .about-original__anchor {
    animation: fdTextIn .9s var(--fd-ease) backwards;
  }
  .finder-v3 .about-original__story-content .faq-category-label { animation-delay: .25s; }
  .finder-v3 .about-original__lead { animation-delay: .95s; }
  .finder-v3 .about-original__anchor { animation-delay: 1.15s; }
  .fd-word {
    display: inline-block;
    animation: fdTextIn .8s var(--fd-ease) backwards;
    animation-delay: calc(.4s + var(--w, 0) * 70ms);
  }
  /* Card text settles in just after the card itself appears */
  .fd-reveal .glass-card > * {
    opacity: 0;
    transform: translateY(12px);
    transition: opacity .7s var(--fd-ease), transform .7s var(--fd-ease);
    transition-delay: calc(var(--fd-delay, 0ms) + 180ms + var(--k, 0) * 70ms);
  }
  .fd-reveal.in-view .glass-card > * { opacity: 1; transform: none; }
  .fd-reveal .glass-card > :nth-child(2) { --k: 1; }
  .fd-reveal .glass-card > :nth-child(3) { --k: 2; }
  .fd-reveal .glass-card > :nth-child(4) { --k: 3; }
  .fd-reveal .glass-card > :nth-child(5) { --k: 4; }

  @media (prefers-reduced-motion: reduce) {
    .fd-reveal { opacity: 1; transform: none; transition: none; }
    .finder-v3 .about-original__story-card,
    .finder-v3 .about-original__story-content .faq-category-label,
    .finder-v3 .about-original__lead,
    .finder-v3 .about-original__anchor,
    .fd-word { animation: none; }
    .fd-reveal .glass-card > * { opacity: 1; transform: none; transition: none; }
    html { scroll-behavior: auto; }
    .finder-v3 *, .finder-v3 *::before { transition-duration: .01ms !important; }
  }

  /* Tighten the empty space above the heading */
  .sec-v2.finder-v3 { padding-top: .75rem; }
  .finder-v3 .about-original__intro { padding-top: 1;padding-bottom: 5; }
</style>

<script>
(() => {
  // Word-by-word fade for the intro title
  const t = document.getElementById('find-drive-title');
  if (t && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const text = t.textContent.trim();
    t.setAttribute('aria-label', text);
    t.innerHTML = text.split(/\s+/).map((w, i) =>
      `<span class="fd-word" aria-hidden="true" style="--w:${i}">${w}</span>`).join(' ');
  }
  const els = document.querySelectorAll(
    '.finder-v3__search, .finder-v3__section-heading, .finder-v3__workspace > [class*="col-"], .finder-v3__faq'
  );
  if (!('IntersectionObserver' in window)) return;
  const io = new IntersectionObserver(entries => entries.forEach(e => {
    if (e.isIntersecting) { e.target.classList.add('in-view'); io.unobserve(e.target); }
  }), { threshold: 0.12 });
  els.forEach(el => {
    // stagger siblings inside the same row (step cards, checklists)
    const i = [...(el.parentElement?.children || [])].indexOf(el);
    el.style.setProperty('--fd-delay', (Math.max(i, 0) * 90) + 'ms');
    el.classList.add('fd-reveal');
    io.observe(el);
  });
})();
</script>

</x-landingPage.navigationAndFooter>
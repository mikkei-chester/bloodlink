// Find a Drive: day ribbon, list, map and filters. Data comes from <script id="finderData">
// (Member\DonationDriveController::publicIndex). Filters live in the address (?q=&type=&day=&km=) so a search can be shared.
(() => {
  const dataEl = document.getElementById('finderData');
  if (!dataEl) return;
  const data = JSON.parse(dataEl.textContent);
  const drives = data.drives;
  const $ = (s) => document.querySelector(s);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const isNarrow = () => window.matchMedia('(max-width: 991.98px)').matches;
  const typeLabel = (t) => t.replace('-', '−');
  const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`;

  /* ---------- Dates (date-only strings, compared as YYYY-MM-DD) ---------- */
  const parse = (d) => { const [y, m, day] = d.split('-').map(Number); return new Date(y, m - 1, day); };
  const iso = (dt) => `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
  const addDays = (d, n) => { const dt = parse(d); dt.setDate(dt.getDate() + n); return iso(dt); };
  const daysFrom = (a, b) => Math.round((parse(b) - parse(a)) / 86400000);
  const fmt = (d, o) => parse(d).toLocaleDateString('en-PH', o);
  const today = data.today;
  const relative = (d, ongoing) => {
    const n = daysFrom(today, d);
    if (ongoing || n === 0) return ['Today', 'is-soon'];
    if (n === 1) return ['Tomorrow', 'is-soon'];
    if (n < 7) return [`In ${n} days`, ''];
    return null;
  };

  /* ---------- Distance ---------- */
  const km = (a, b, c, d) => {
    const r = Math.PI / 180, x = (c - a) * r, y = (d - b) * r;
    const h = Math.sin(x / 2) ** 2 + Math.cos(a * r) * Math.cos(c * r) * Math.sin(y / 2) ** 2;
    return 12742 * Math.asin(Math.sqrt(h));
  };
  // Rough driving time from the straight-line distance (config/blood.php travel_estimate). An estimate, not a route.
  // City speed for the first stretch of road, open-road speed after it, and no time at all past max_km
  // (the trip may cross the sea). The same sums as NearbyFacilities::driveMinutes.
  const mins = (k) => {
    const t = data.travel;
    if (k > (t.max_km ?? Infinity)) return null;
    const road = k * t.road_factor, city = Math.min(road, t.city_km ?? Infinity);
    const m = Math.round(city / t.speed_kmh * 60 + (road - city) / (t.open_road_speed_kmh ?? t.speed_kmh) * 60);
    if (m < 2) return 'under 2 min';
    if (m < 60) return `${m} min`;
    const t = Math.round(m / 5) * 5, h = Math.floor(t / 60), r = t % 60;
    return r ? `${h} h ${r} min` : `${h} h`;
  };

  /* ---------- State ---------- */
  const params = new URLSearchParams(location.search);
  const state = {
    q: params.get('q') || '',
    type: params.get('type') || '',
    day: /^\d{4}-\d{2}-\d{2}$/.test(params.get('day') || '') ? params.get('day') : '',   // '' any day, or YYYY-MM-DD
    month: /^\d{4}-\d{2}$/.test(params.get('month') || '') ? params.get('month') : '',   // '' any month, or YYYY-MM
    radius: [10, 25, 50, 100].includes(+params.get('km')) ? +params.get('km') : 25,
    origin: null,
    originLabel: '',
    selected: null,
    view: 'list',
  };
  const syncUrl = () => {
    const p = new URLSearchParams();
    if (state.q && state.origin) p.set('q', state.q);
    if (state.type) p.set('type', state.type);
    if (state.month) p.set('month', state.month);
    if (state.day) p.set('day', state.day);
    if (state.origin && state.radius !== 25) p.set('km', state.radius);
    const qs = p.toString();
    history.replaceState(null, '', location.pathname + (qs ? `?${qs}` : ''));
  };

  /* ---------- Filtering ---------- */
  const detailUrl = (id) => data.driveUrl.replace('__ID__', encodeURIComponent(id));
  const withDistance = () => drives.map((d) => ({
    ...d,
    dist: state.origin && d.lat !== null ? km(state.origin[0], state.origin[1], d.lat, d.lng) : null,
  }));
  // Everything except the day, so the ribbon can count what each day would show.
  const baseMatches = () => withDistance().filter((d) =>
    (!state.origin || (d.dist !== null && d.dist <= state.radius)) &&
    (!state.type || d.types.length === 0 || d.types.includes(state.type)));
  const dayMatches = (d) => (!state.day || d.date === state.day) && (!state.month || d.date.startsWith(state.month));

  /* ---------- Map ---------- */
  let map = null, layer = null, meMarker = null, ring = null, markers = {};
  if (window.L) {
    map = L.map('driveMap', { scrollWheelZoom: false, zoomControl: true });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
    map.on('focus', () => map.scrollWheelZoom.enable());
    map.on('blur', () => map.scrollWheelZoom.disable());
    layer = L.layerGroup().addTo(map);
    map.setView([12.9, 122.7], 5);
  } else {
    $('#driveMap').classList.remove('is-waiting');
    $('#finderMapNote').hidden = false;
    $('#finderMapNote').textContent = 'The map could not load. The list still shows every drive.';
  }
  const pinIcon = (d, active) => L.divIcon({
    className: '',
    html: `<div class="fpin${active ? ' is-active' : ''}"></div>`,
    iconSize: [38, 38], iconAnchor: [19, 40], popupAnchor: [0, -38],
  });
  const popup = (d) => `<div class="fpop"><strong>${esc(d.name)}</strong><span>${esc(fmt(d.date, { weekday: 'short', month: 'short', day: 'numeric' }))}, ${esc(d.time)}<br>${esc(d.address)}</span><a href="${detailUrl(d.id)}">${d.spots === 0 ? 'View drive' : 'Sign up'}</a></div>`;

  /* ---------- Rendering ---------- */
  const ribbon = $('#fDays');
  // Month tabs with how many drives each has, and "Jump to Calendar" to pick one exact day.
  let calOpen = false;
  let view = null; // { y, m }: the month shown in the calendar
  let lastBase = [];
  let lastHtml = null;
  const isoDay = (y, m, d) => `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
  const monthOf = (d) => { const t = parse(d); return { y: t.getFullYear(), m: t.getMonth() }; };
  const monthIdx = (v) => v.y * 12 + v.m;
  const renderRibbon = (base) => {
    lastBase = base;
    $('#fWhen').hidden = base.length === 0;
    const perDay = new Map();
    const perMonth = new Map();
    base.forEach((d) => {
      perDay.set(d.date, (perDay.get(d.date) || 0) + 1);
      perMonth.set(d.date.slice(0, 7), (perMonth.get(d.date.slice(0, 7)) || 0) + 1);
    });
    const days = [...perDay.keys()].sort();
    if (!days.length) { ribbon.innerHTML = ''; lastHtml = ''; return; }
    const months = [...perMonth.keys()].sort();
    const first = monthOf(days[0]);
    const last = monthOf(days[days.length - 1]);
    if (!view || monthIdx(view) < monthIdx(first) || monthIdx(view) > monthIdx(last)) view = monthOf(state.day || days[0]);

    const allOn = !state.month && !state.day;
    let tabs = `<button type="button" class="when-tab" data-month="" aria-pressed="${allOn}">All <span class="when-n">${base.length}</span></button>`;
    months.forEach((m) => {
      tabs += `<button type="button" class="when-tab" data-month="${m}" aria-pressed="${state.month === m}">${esc(fmt(m + '-01', { month: 'short', year: 'numeric' }))} <span class="when-n">${perMonth.get(m)}</span></button>`;
    });

    const picked = state.day ? `<button type="button" class="when-picked" data-cal="clear" aria-label="Clear the chosen date">${esc(fmt(state.day, { weekday: 'short', month: 'short', day: 'numeric' }))} <span aria-hidden="true">✕</span></button>` : '';
    const jump = `<button type="button" class="when-jump" data-cal="toggle" aria-haspopup="dialog" aria-expanded="${calOpen}">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg>Jump to Calendar</button>`;

    let pop = '';
    if (calOpen) {
      const lead = new Date(view.y, view.m, 1).getDay();
      const count = new Date(view.y, view.m + 1, 0).getDate();
      let cells = ['S', 'M', 'T', 'W', 'T', 'F', 'S'].map((c) => `<span class="when-dow" aria-hidden="true">${c}</span>`).join('') + '<span></span>'.repeat(lead);
      for (let n = 1; n <= count; n++) {
        const d = isoDay(view.y, view.m, n);
        const c = perDay.get(d);
        const cls = d === today ? ' is-today' : '';
        cells += c
          ? `<button type="button" class="when-day has${cls}" data-day="${d}" aria-pressed="${state.day === d}" aria-label="${esc(fmt(d, { weekday: 'long', day: 'numeric', month: 'long' }))}: ${plural(c, 'drive', 'drives')}">${n}${c > 1 ? `<small aria-hidden="true">${c}</small>` : ''}</button>`
          : `<span class="when-day${cls}">${n}</span>`;
      }
      pop = `<div class="when-pop" role="dialog" aria-label="Choose a day">
          <div class="when-head">
            <button type="button" class="when-nav" data-cal="prev" aria-label="Previous month"${monthIdx(view) <= monthIdx(first) ? ' disabled' : ''}>‹</button>
            <b>${esc(new Date(view.y, view.m, 1).toLocaleDateString('en-PH', { month: 'long', year: 'numeric' }))}</b>
            <button type="button" class="when-nav" data-cal="next" aria-label="Next month"${monthIdx(view) >= monthIdx(last) ? ' disabled' : ''}>›</button>
          </div>
          <div class="when-grid">${cells}</div>
          <div class="when-foot"><span>Shaded days have drives</span></div>
        </div>`;
    }

    // Redraw only when something changed, keeping the tabs' scroll position and keyboard focus
    const html = `<div class="when-tabs">${tabs}</div><div class="when-side">${picked}${jump}${pop}</div>`;
    if (html === lastHtml) return;
    lastHtml = html;
    const t = ribbon.querySelector('.when-tabs');
    const left = t ? t.scrollLeft : 0;
    const act = document.activeElement;
    let again = null;
    if (act && ribbon.contains(act)) {
      if (act.dataset.cal) again = `[data-cal="${act.dataset.cal}"]`;
      else if (act.dataset.month !== undefined) again = `.when-tab[data-month="${act.dataset.month}"]`;
      else if (act.dataset.day) again = `.when-day[data-day="${act.dataset.day}"]`;
    }
    ribbon.innerHTML = html;
    const nt = ribbon.querySelector('.when-tabs');
    if (nt) {
      nt.scrollLeft = left;
      const on = nt.querySelector('.when-tab[aria-pressed="true"]');
      if (on) {
        const r = on.getBoundingClientRect(), box = nt.getBoundingClientRect();
        if (r.left < box.left) nt.scrollLeft -= box.left - r.left + 24;
        else if (r.right > box.right - 24) nt.scrollLeft += r.right - box.right + 48;
      }
    }
    if (again) ribbon.querySelector(again)?.focus({ preventScroll: true });
  };

  const renderCities = () => {
    const box = $('#fCities');
    if (state.origin || !drives.length) { box.innerHTML = ''; return; }
    const tally = {};
    drives.forEach((d) => { if (d.city) tally[d.city] = (tally[d.city] || 0) + 1; });
    const top = Object.entries(tally).sort((a, b) => b[1] - a[1]).slice(0, 5);
    if (top.length < 2) { box.innerHTML = ''; return; }
    box.innerHTML = '<span>Drives in</span>' + top.map(([c, n]) =>
      `<button type="button" class="finder-pill js-city" data-city="${esc(c)}">${esc(c)}<small>${n}</small></button>`).join('');
  };

  const emptyState = () => {
    if (!drives.length) {
      return `<div class="finder-empty"><h3>No drives are scheduled yet</h3>
        <p>Blood banks post drives as they plan them. Create an account and add your donor card, and BloodLink will tell you when your type is needed in your city.</p>
        <div class="finder-empty-actions"><a class="finder-signup" href="${data.registerUrl}">Create a free account</a><a class="finder-signup is-quiet" href="${data.orgUrl}">Post drives as a blood bank</a></div></div>`;
    }
    const actions = [];
    if (state.origin && state.radius < 100) actions.push('<button type="button" class="finder-signup is-quiet" data-act="wider">Search 100 km</button>');
    if (state.day || state.month) actions.push('<button type="button" class="finder-signup is-quiet" data-act="anyday">Any day</button>');
    actions.push('<button type="button" class="finder-signup" data-act="clear">Clear all filters</button>');
    return `<div class="finder-empty"><h3>No drives match these filters</h3><p>Try a wider distance, another day, or any blood type.</p><div class="finder-empty-actions">${actions.join('')}</div></div>`;
  };

  const row = (d) => {
    const rel = relative(d.date, d.ongoing);
    const dt = parse(d.date);
    const needs = d.types.length
      ? `<span>Needs</span>${d.types.map((t) => `<span class="finder-type${t === state.type ? ' is-match' : ''}">${esc(typeLabel(t))}</span>`).join('')}`
      : '<span>Every blood type welcome</span>';
    const spots = d.spots === null ? '' : d.spots === 0 ? '<span class="finder-spots is-full">Full</span>'
      : d.spots <= 10 ? `<span class="finder-spots">${plural(d.spots, 'place', 'places')} left</span>` : '';
    const time = d.dist !== null ? mins(d.dist) : null;
    const where = d.dist !== null ? `${d.dist.toFixed(1)} km away${time ? `, about ${time} by car` : ', far from here'}` : (d.lat === null ? 'Not on the map yet' : '');
    return `<article class="finder-row${state.selected === d.id ? ' is-active' : ''}" data-id="${d.id}">
        <button type="button" class="finder-row-main" aria-label="${esc(d.name)}, show on the map">
          <span class="finder-date" aria-hidden="true"><small>${esc(fmt(d.date, { weekday: 'short' }))}</small><b>${dt.getDate()}</b><small>${esc(fmt(d.date, { month: 'short' }))}</small></span>
          <span class="finder-copy">
            <span class="finder-copy-top"><strong>${esc(d.name)}</strong>${rel ? `<span class="finder-when ${rel[1]}">${rel[0]}</span>` : ''}</span>
            <span class="finder-org">${esc(d.org)}</span>
            <span class="finder-meta">${esc(d.time)}</span>
            <span class="finder-meta">${esc(d.address)}${where ? `<br>${where}` : ''}</span>
          </span>
        </button>
        <div class="finder-row-foot">
          <span class="finder-needs">${needs}${spots}</span>
          <a class="finder-signup${d.spots === 0 ? ' is-quiet' : ''}" href="${detailUrl(d.id)}" aria-label="${d.spots === 0 ? 'View' : 'Sign up for'} ${esc(d.name)}">${d.spots === 0 ? 'View drive' : 'Sign up'}</a>
        </div>
      </article>`;
  };

  const say = (html) => { $('#finderStatus').innerHTML = html; };
  const describe = (n) => {
    const parts = [];
    if (state.origin) parts.push(`within ${state.radius} km of ${esc(state.originLabel)}`);
    if (state.type) parts.push(`welcoming ${esc(typeLabel(state.type))}`);
    if (state.day) parts.push(`on ${esc(fmt(state.day, { weekday: 'long', month: 'long', day: 'numeric' }))}`);
    else if (state.month) parts.push(`in ${esc(fmt(state.month + '-01', { month: 'long', year: 'numeric' }))}`);
    const order = state.origin ? 'closest first' : 'soonest first';
    return `<strong>${plural(n, 'drive', 'drives')}</strong>${parts.length ? ' ' + parts.join(', ') : ''}${n > 1 ? `, ${order}` : ''}`;
  };

  let found = [];
  const render = ({ fit = true } = {}) => {
    const base = baseMatches();
    // A chosen day that no longer has drives (after a filter change) falls back to every day.
    if (state.month && !base.some((d) => d.date.startsWith(state.month))) state.month = '';
    if (state.day && !base.some((d) => d.date === state.day)) state.day = '';
    found = base.filter(dayMatches).sort((a, b) => (state.origin ? a.dist - b.dist : (a.date < b.date ? -1 : a.date > b.date ? 1 : 0)));
    if (!found.some((d) => d.id === state.selected)) state.selected = null;

    renderRibbon(base);
    renderCities();
    $('#fRadiusGroup').hidden = !state.origin;
    document.querySelectorAll('[data-radius]').forEach((b) => b.setAttribute('aria-pressed', String(+b.dataset.radius === state.radius)));
    $('#driveList').innerHTML = found.length ? found.map(row).join('') : emptyState();
    $('#tabList').textContent = found.length ? `List (${found.length})` : 'List';
    say(drives.length ? describe(found.length) : 'No drives scheduled yet');

    const offMap = found.filter((d) => d.lat === null).length;
    if (map) {
      const note = $('#finderMapNote');
      note.hidden = !offMap;
      note.textContent = offMap ? `${plural(offMap, 'drive has', 'drives have')} no map pin yet; ${offMap === 1 ? 'it is' : 'they are'} in the list.` : '';
      layer.clearLayers();
      markers = {};
      // The search radius is drawn around the chosen place, so the controls and the map show the same area
      if (ring) { map.removeLayer(ring); ring = null; }
      if (state.origin) ring = L.circle(state.origin, { radius: state.radius * 1000, color: '#A6322F', weight: 1.5, dashArray: '6 6', fillColor: '#A6322F', fillOpacity: .07, interactive: false }).addTo(map);
      found.forEach((d) => {
        if (d.lat === null) return;
        const m = L.marker([d.lat, d.lng], { icon: pinIcon(d, d.id === state.selected), title: d.name, riseOnHover: true }).bindPopup(popup(d), { maxWidth: 260 }).addTo(layer);
        m.on('click', () => select(d.id, { fromMap: true }));
        markers[d.id] = m;
      });
      if (fit) {
        const pts = found.filter((d) => d.lat !== null).map((d) => [d.lat, d.lng]);
        if (ring) map.fitBounds(ring.getBounds(), { padding: [24, 24], maxZoom: 13 });
        else if (pts.length > 1) map.fitBounds(pts, { padding: [48, 48], maxZoom: 13 });
        else if (pts.length) map.setView(pts[0], 13);
      }
    }
    syncUrl();
  };

  const select = (id, { fromMap = false } = {}) => {
    state.selected = id;
    document.querySelectorAll('.finder-row').forEach((el) => el.classList.toggle('is-active', +el.dataset.id === id));
    Object.entries(markers).forEach(([mid, m]) => {
      const d = found.find((x) => x.id === +mid);
      if (d) m.setIcon(pinIcon(d, +mid === id));
    });
    const rowEl = document.querySelector(`.finder-row[data-id="${id}"]`);
    if (fromMap) {
      if (rowEl && !isNarrow()) rowEl.scrollIntoView({ block: 'nearest', behavior: reduceMotion ? 'auto' : 'smooth' });
      return;
    }
    const m = markers[id];
    if (!m) return;
    if (isNarrow()) setView('map');
    map.flyTo(m.getLatLng(), Math.max(map.getZoom(), 13), { duration: reduceMotion ? 0 : 0.5 });
    m.openPopup();
  };

  /* ---------- List / map toggle (phones) ---------- */
  const setView = (view) => {
    state.view = view;
    $('#finderWork').dataset.view = view;
    document.querySelectorAll('.finder-tabs [role="tab"]').forEach((t) => t.setAttribute('aria-selected', String(t.dataset.view === view)));
    if (view === 'map' && map) window.setTimeout(() => map.invalidateSize(), 0);
  };
  document.querySelectorAll('.finder-tabs [role="tab"]').forEach((t) => t.addEventListener('click', () => setView(t.dataset.view)));
  $('.finder-tabs').addEventListener('keydown', (e) => {
    if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
    const next = state.view === 'list' ? 'map' : 'list';
    setView(next);
    document.querySelector(`.finder-tabs [data-view="${next}"]`).focus();
  });

  /* ---------- Place search ---------- */
  const setOrigin = (lat, lng, label) => {
    state.origin = [lat, lng];
    state.originLabel = label;
    if (map) {
      if (meMarker) map.removeLayer(meMarker);
      meMarker = L.marker(state.origin, { icon: L.divIcon({ className: '', html: '<div class="fme"></div>', iconSize: [18, 18] }), keyboard: false, interactive: false }).addTo(map);
    }
    render();
  };
  const clearOrigin = () => {
    state.origin = null; state.originLabel = ''; state.q = '';
    $('#fQuery').value = '';
    if (map && meMarker) { map.removeLayer(meMarker); meMarker = null; }
    render();
  };
  const search = async (q) => {
    q = q.trim();
    if (!q) { say('Type a city or address, or use Near me.'); $('#fQuery').focus(); return; }
    say('Finding that place…');
    try {
      const r = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=ph&q=' + encodeURIComponent(q));
      const j = await r.json();
      if (!j.length) { say(`Couldn’t find “${esc(q)}”. Check the spelling or try the nearest city.`); return; }
      state.q = q;
      setOrigin(+j[0].lat, +j[0].lon, j[0].display_name.split(',')[0]);
    } catch (e) {
      say('Place search is unavailable right now. Pick a city below or use Near me.');
    }
  };

  $('#finderForm').addEventListener('submit', (e) => { e.preventDefault(); search($('#fQuery').value); });
  $('#fLocate').addEventListener('click', () => {
    const btn = $('#fLocate');
    if (!navigator.geolocation) { say('This browser can’t share your location. Type a city instead.'); return; }
    btn.setAttribute('aria-busy', 'true');
    say('Finding your location…');
    navigator.geolocation.getCurrentPosition(
      (p) => { btn.removeAttribute('aria-busy'); state.q = ''; $('#fQuery').value = ''; setOrigin(p.coords.latitude, p.coords.longitude, 'you'); },
      () => { btn.removeAttribute('aria-busy'); say('Location is turned off for this site. Allow it in your browser, or type a city.'); },
      { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 }
    );
  });
  $('#fType').addEventListener('change', (e) => { state.type = e.target.value; render({ fit: false }); });
  $('#fClearPlace').addEventListener('click', clearOrigin);
  document.querySelectorAll('[data-radius]').forEach((b) => b.addEventListener('click', () => { state.radius = +b.dataset.radius; render(); }));
  $('#fCities').addEventListener('click', (e) => {
    const b = e.target.closest('.js-city');
    if (b) { $('#fQuery').value = b.dataset.city; search(b.dataset.city); }
  });
  ribbon.addEventListener('click', (e) => {
    const tab = e.target.closest('.when-tab');
    if (tab) { state.month = tab.dataset.month; state.day = ''; calOpen = false; render(); return; }
    const cell = e.target.closest('.when-day.has');
    if (cell) {
      state.day = state.day === cell.dataset.day ? '' : cell.dataset.day;
      state.month = state.day ? state.day.slice(0, 7) : '';
      calOpen = false;
      render();
      ribbon.querySelector('.when-jump')?.focus();
      return;
    }
    const act = e.target.closest('[data-cal]');
    if (!act) return;
    const what = act.dataset.cal;
    if (what === 'clear') { state.day = ''; state.month = ''; calOpen = false; render(); return; }
    if (what === 'prev' || what === 'next') {
      const t = new Date(view.y, view.m + (what === 'next' ? 1 : -1), 1);
      view = { y: t.getFullYear(), m: t.getMonth() };
      renderRibbon(lastBase);
      return;
    }
    if (what === 'toggle') {
      calOpen = !calOpen;
      if (calOpen) view = monthOf(state.day || (state.month ? state.month + '-01' : '') || today);
      renderRibbon(lastBase);
      if (calOpen) ribbon.querySelector('.when-day.has[aria-pressed="true"], .when-day.has')?.focus();
    }
  });
  const closeCal = () => { if (calOpen) { calOpen = false; renderRibbon(lastBase); } };
  document.addEventListener('click', (e) => { if (calOpen && !e.composedPath().includes(ribbon)) closeCal(); });
  document.addEventListener('focusin', (e) => { if (calOpen && !ribbon.contains(e.target)) closeCal(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && calOpen) { closeCal(); ribbon.querySelector('.when-jump')?.focus(); } });
  $('#driveList').addEventListener('click', (e) => {
    const act = e.target.closest('[data-act]');
    if (act) {
      if (act.dataset.act === 'wider') state.radius = 100;
      if (act.dataset.act === 'anyday') { state.day = ''; state.month = ''; }
      if (act.dataset.act === 'clear') { state.type = ''; $('#fType').value = ''; state.day = ''; state.month = ''; if (state.origin) { clearOrigin(); return; } }
      render();
      return;
    }
    const main = e.target.closest('.finder-row-main');
    if (main) select(+main.closest('.finder-row').dataset.id);
  });

  /* ---------- Start ---------- */
  $('#fType').value = state.type;
  render();
  if (state.q) { $('#fQuery').value = state.q; search(state.q); }
  if (map) window.setTimeout(() => map.invalidateSize(), 150);
})();

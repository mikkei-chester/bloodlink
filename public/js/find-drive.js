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
  const DAYS_SHOWN = 14;

  /* ---------- Dates (date-only strings, compared as YYYY-MM-DD) ---------- */
  const parse = (d) => { const [y, m, day] = d.split('-').map(Number); return new Date(y, m - 1, day); };
  const iso = (dt) => `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
  const addDays = (d, n) => { const dt = parse(d); dt.setDate(dt.getDate() + n); return iso(dt); };
  const daysFrom = (a, b) => Math.round((parse(b) - parse(a)) / 86400000);
  const fmt = (d, o) => parse(d).toLocaleDateString('en-PH', o);
  const today = data.today;
  const lastRibbonDay = addDays(today, DAYS_SHOWN - 1);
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
  const mins = (k) => {
    const m = Math.round(k * data.travel.road_factor / data.travel.speed_kmh * 60);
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
    day: params.get('day') || '',          // '' any day, 'later', or YYYY-MM-DD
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
  const dayMatches = (d) => !state.day || (state.day === 'later' ? d.date > lastRibbonDay : d.date === state.day);

  /* ---------- Map ---------- */
  let map = null, layer = null, meMarker = null, markers = {};
  if (window.L) {
    map = L.map('driveMap', { scrollWheelZoom: false, zoomControl: true });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
    map.on('focus', () => map.scrollWheelZoom.enable());
    map.on('blur', () => map.scrollWheelZoom.disable());
    layer = L.layerGroup().addTo(map);
    map.setView([12.9, 122.7], 5);
  } else {
    $('#finderMapNote').hidden = false;
    $('#finderMapNote').textContent = 'The map could not load. The list still shows every drive.';
  }
  const pinIcon = (d, active) => L.divIcon({
    className: '',
    html: `<div class="fpin${active ? ' is-active' : ''}"><span>${parse(d.date).getDate()}</span></div>`,
    iconSize: [38, 38], iconAnchor: [19, 40], popupAnchor: [0, -38],
  });
  const popup = (d) => `<div class="fpop"><strong>${esc(d.name)}</strong><span>${esc(fmt(d.date, { weekday: 'short', month: 'short', day: 'numeric' }))}, ${esc(d.time)}<br>${esc(d.address)}</span><a href="${detailUrl(d.id)}">${d.spots === 0 ? 'View drive' : 'Sign up'}</a></div>`;

  /* ---------- Rendering ---------- */
  const ribbon = $('#fDays');
  const renderRibbon = (base) => {
    const counts = {};
    let later = 0;
    base.forEach((d) => { if (d.date > lastRibbonDay) later++; else counts[d.date] = (counts[d.date] || 0) + 1; });
    let html = '';
    for (let i = 0; i < DAYS_SHOWN; i++) {
      const d = addDays(today, i);
      const n = counts[d] || 0;
      const dt = parse(d);
      const month = i === 0 || dt.getDate() === 1 ? `<span class="d-month">${esc(fmt(d, { month: 'short' }))}</span>` : '';
      const dots = n === 0 ? '' : n <= 3 ? '<i></i>'.repeat(n) : '<i></i><i></i><b>+' + (n - 2) + '</b>';
      const label = `${fmt(d, { weekday: 'long', day: 'numeric', month: 'long' })}: ${n ? plural(n, 'drive', 'drives') : 'no drives'}`;
      html += `<button type="button" class="finder-day-cell${i === 0 ? ' is-today' : ''}" data-day="${d}" aria-pressed="${state.day === d}" aria-label="${esc(label)}"${n ? '' : ' disabled'}>
          ${month}<span class="d-wk">${i === 0 ? 'Today' : esc(fmt(d, { weekday: 'short' }))}</span><span class="d-num">${dt.getDate()}</span><span class="d-dots" aria-hidden="true">${dots}</span></button>`;
    }
    html += `<button type="button" class="finder-day-cell is-later" data-day="later" aria-pressed="${state.day === 'later'}" aria-label="Later: ${plural(later, 'drive', 'drives')}"${later ? '' : ' disabled'}>
        <span class="d-wk">After</span><span class="d-num">${esc(fmt(lastRibbonDay, { month: 'short', day: 'numeric' }))}</span><span class="d-dots" aria-hidden="true">${later ? (later <= 3 ? '<i></i>'.repeat(later) : '<i></i><i></i><b>+' + (later - 2) + '</b>') : ''}</span></button>`;
    ribbon.innerHTML = html;
    $('#fAnyDay').hidden = !state.day;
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
    if (state.day) actions.push('<button type="button" class="finder-signup is-quiet" data-act="anyday">Any day</button>');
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
    const where = d.dist !== null ? `${d.dist.toFixed(1)} km away, about ${mins(d.dist)} by car` : (d.lat === null ? 'Not on the map yet' : '');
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
    if (state.day === 'later') parts.push(`after ${esc(fmt(lastRibbonDay, { month: 'long', day: 'numeric' }))}`);
    else if (state.day) parts.push(`on ${esc(fmt(state.day, { weekday: 'long', month: 'long', day: 'numeric' }))}`);
    const order = state.origin ? 'closest first' : 'soonest first';
    return `<strong>${plural(n, 'drive', 'drives')}</strong>${parts.length ? ' ' + parts.join(', ') : ''}${n > 1 ? `, ${order}` : ''}`;
  };

  let found = [];
  const render = ({ fit = true } = {}) => {
    const base = baseMatches();
    // A chosen day that no longer has drives (after a filter change) falls back to every day.
    if (state.day && !base.some(dayMatches)) state.day = '';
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
      found.forEach((d) => {
        if (d.lat === null) return;
        const m = L.marker([d.lat, d.lng], { icon: pinIcon(d, d.id === state.selected), title: d.name, riseOnHover: true }).bindPopup(popup(d), { maxWidth: 260 }).addTo(layer);
        m.on('click', () => select(d.id, { fromMap: true }));
        markers[d.id] = m;
      });
      if (fit) {
        const pts = found.filter((d) => d.lat !== null).map((d) => [d.lat, d.lng]);
        if (state.origin) pts.push(state.origin);
        if (pts.length > 1) map.fitBounds(pts, { padding: [48, 48], maxZoom: 13 });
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
  $('#fAnyDay').addEventListener('click', () => { state.day = ''; render(); });
  document.querySelectorAll('[data-radius]').forEach((b) => b.addEventListener('click', () => { state.radius = +b.dataset.radius; render(); }));
  $('#fCities').addEventListener('click', (e) => {
    const b = e.target.closest('.js-city');
    if (b) { $('#fQuery').value = b.dataset.city; search(b.dataset.city); }
  });
  ribbon.addEventListener('click', (e) => {
    const b = e.target.closest('.finder-day-cell');
    if (!b || b.disabled) return;
    state.day = state.day === b.dataset.day ? '' : b.dataset.day;
    render();
    document.querySelector(`.finder-day-cell[data-day="${CSS.escape(b.dataset.day)}"]`)?.focus();
  });
  $('#driveList').addEventListener('click', (e) => {
    const act = e.target.closest('[data-act]');
    if (act) {
      if (act.dataset.act === 'wider') state.radius = 100;
      if (act.dataset.act === 'anyday') state.day = '';
      if (act.dataset.act === 'clear') { state.type = ''; $('#fType').value = ''; state.day = ''; if (state.origin) { clearOrigin(); return; } }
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

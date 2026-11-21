<x-layouts.site>
  @push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('css/find-drive.css') }}">
  @endpush

  @php
    $months = config('blood.donation_interval_months');
    $orgRoute = Route::has('auth.registerOrganization') ? route('auth.registerOrganization') : route('register');
    $total = count($drives);
    $cityCount = collect($drives)->pluck('city')->filter()->unique()->count();
    $finder = [
      'drives' => $drives,
      'today' => $today,
      'driveUrl' => route('ui.donationDriveDetails', ['drive' => '__ID__']),
      'registerUrl' => route('register'),
      'orgUrl' => $orgRoute,
      'travel' => config('blood.travel_estimate'),
    ];
    // [heading, icon, items, tone]; the eligibility panel is tinted because it is a requirement, not a tip
    $ready = [
      ['The day before', '<svg class="ready-art" viewBox="0 0 72 72" aria-hidden="true" focusable="false"><ellipse cx="36" cy="67" rx="16" ry="3" fill="#7E2624" opacity=".14"/><path d="M50 52A24 24 0 1 1 30 10 19 19 0 0 0 50 52Z" fill="#F6C453" stroke="#2B1B1A" stroke-width="2.5" stroke-linejoin="round"/><path d="M20 34q3 3 6 0" fill="none" stroke="#2B1B1A" stroke-width="2" stroke-linecap="round"/><path d="M20 44q4 3 8 0" fill="none" stroke="#2B1B1A" stroke-width="2" stroke-linecap="round"/><circle cx="19" cy="40" r="3" fill="#F28B82" opacity=".6"/><path d="M57 14l1.9 4.5 4.5 1.9-4.5 1.9L57 26.800l-1.9-4.500-4.500-1.900 4.500-1.900Z" fill="#fff" stroke="#2B1B1A" stroke-width="2" stroke-linejoin="round"/></svg>', [["<span class=\"ready-num\">6h</span>", 'of sleep'], ["<svg class=\"ready-glyph\" viewBox=\"0 0 32 32\" aria-hidden=\"true\" focusable=\"false\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.9\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M8 6h16l-2 20a2 2 0 0 1-2 2h-8a2 2 0 0 1-2-2L8 6Z\"/><path d=\"M9.2 14c2.2 1.6 4.4 1.6 6.8 0s4.6-1.6 6.8 0\"/></svg>", 'extra water'], ["<span class=\"ready-num\">24h</span>", 'no alcohol']], ''],
      ['On the day', '<svg class="ready-art" viewBox="0 0 72 72" aria-hidden="true" focusable="false"><ellipse cx="36" cy="67" rx="16" ry="3" fill="#7E2624" opacity=".14"/><g fill="none" stroke-linecap="round"><path d="M36 7v7M36 58v7M7 36h7M58 36h7M15.500 15.500l5 5M51.500 51.500l5 5M15.500 56.500l5-5M51.500 20.500l5-5" stroke="#2B1B1A" stroke-width="7"/><path d="M36 7v7M36 58v7M7 36h7M58 36h7M15.500 15.500l5 5M51.500 51.500l5 5M15.500 56.500l5-5M51.500 20.500l5-5" stroke="#F6C453" stroke-width="3"/></g><circle cx="36" cy="36" r="17" fill="#F6C453" stroke="#2B1B1A" stroke-width="2.5"/><path d="M29 33q3-3.500 6 0M37 33q3-3.500 6 0M31 40q5 5 10 0" fill="none" stroke="#2B1B1A" stroke-width="2" stroke-linecap="round"/><circle cx="27.500" cy="39" r="3" fill="#F28B82" opacity=".6"/><circle cx="44.500" cy="39" r="3" fill="#F28B82" opacity=".6"/></svg>', [["<svg class=\"ready-glyph\" viewBox=\"0 0 32 32\" aria-hidden=\"true\" focusable=\"false\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.9\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><circle cx=\"16\" cy=\"17\" r=\"9\"/><circle cx=\"16\" cy=\"17\" r=\"4.5\"/><path d=\"M4 5v7a2.5 2.5 0 0 0 5 0V5M6.5 5v22M28 5c-2.5 2-3.5 5-3.5 8h3.5v14\"/></svg>", 'eat first'], ["<svg class=\"ready-glyph\" viewBox=\"0 0 32 32\" aria-hidden=\"true\" focusable=\"false\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.9\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><rect x=\"3.5\" y=\"7\" width=\"25\" height=\"18\" rx=\"3\"/><circle cx=\"11.5\" cy=\"15\" r=\"3\"/><path d=\"M6.5 22c.6-2.4 2.6-3.6 5-3.6s4.4 1.2 5 3.6M20 13h6M20 17.5h6\"/></svg>", 'bring a valid ID'], ["<svg class=\"ready-glyph\" viewBox=\"0 0 32 32\" aria-hidden=\"true\" focusable=\"false\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.9\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M11 5 4 9l3 7 3-1.5V27h12V14.5l3 1.5 3-7-7-4c-.6 2.4-2.6 3.6-5 3.6S11.6 7.4 11 5Z\"/></svg>", 'sleeves up']], ''],
      ['You can usually give if you', '<svg class="ready-art" viewBox="0 0 72 72" aria-hidden="true" focusable="false"><ellipse cx="36" cy="67" rx="16" ry="3" fill="#7E2624" opacity=".14"/><path d="M36 7C36 7 16 29 16 43a20 20 0 0 0 40 0C56 29 36 7 36 7Z" fill="#C94A44" stroke="#2B1B1A" stroke-width="2.5" stroke-linejoin="round"/><path d="M24 42c0 6 3.500 10.500 8 12.500" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".4"/><path d="m28 43 6 6 11-12" fill="none" stroke="#2B1B1A" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/><path d="m28 43 6 6 11-12" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>', [["<span class=\"ready-num\">16–65</span>", 'years old'], ["<span class=\"ready-num\">50 kg</span>", 'and feeling well'], ['<span class="ready-num">' . $months . '<small>mo</small></span>', 'since your last gift']], 'is-rule'],
    ];
    $questions = [
      ['Do I need an account to look?', 'No. Anyone can browse drives. You need a free account only to sign up, so the blood bank knows to expect you and BloodLink can remind you the day before.'],
      ['What happens to my location?', 'Near me uses your browser’s location only to sort drives by distance on your device; it is never sent to BloodLink. A city or address you type is looked up on OpenStreetMap to place it on the map.'],
      ['What does “Needs O−” mean?', 'The blood bank is short of that type, or the organizer asked for it. Every healthy donor is still welcome, whatever their type.'],
      ['How long does it take?', 'The donation itself takes 10 to 15 minutes. Plan about an hour with registration, a short health check and a rest afterwards.'],
    ];
  @endphp

  <main id="main" class="bl-landing finder-page" tabindex="-1">
    {{-- The page is a tool, so the search comes first --}}
    <section class="finder-top" aria-labelledby="find-drive-title">
      <div class="container-xl">
        <div class="finder-heading">
          <div>
            <h1 id="find-drive-title">Find a blood drive</h1>
            <p>Pick a day, or search your city to see the closest drives first.</p>
          </div>
        </div>

        {{-- One panel: where, which blood type, which city, and when --}}
        <div class="finder-panel">
        <form id="finderForm" class="finder-bar" role="search" autocomplete="off">
          <div class="finder-field finder-field-place">
            <label for="fQuery">Where</label>
            <div class="finder-input">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
              <input id="fQuery" name="q" type="search" placeholder="City or address" enterkeyhint="search">
              <button type="button" id="fLocate" class="finder-locate" aria-label="Near me: use my location">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="8"/><line x1="12" y1="1" x2="12" y2="4"/><line x1="12" y1="20" x2="12" y2="23"/><line x1="1" y1="12" x2="4" y2="12"/><line x1="20" y1="12" x2="23" y2="12"/></svg>
                <span>Near me</span>
              </button>
            </div>
          </div>
          <div class="finder-field">
            <label for="fType">Your blood type</label>
            <select id="fType" name="type" class="finder-select">
              <option value="">Any type</option>
              @foreach (\App\Support\DriveBloodTypes::ALL as $t)<option value="{{ $t }}">{{ str_replace('-', '−', $t) }}</option>@endforeach
            </select>
          </div>
          <button type="submit" class="btn btn-brand finder-go">Search</button>
        </form>

        <div class="finder-subbar">
          <div id="fRadiusGroup" class="finder-radius" role="group" aria-label="Distance from your search" hidden>
            <span>Within</span>
            @foreach ([10, 25, 50, 100] as $km)
              <button type="button" class="finder-pill" data-radius="{{ $km }}" aria-pressed="{{ $km === 25 ? 'true' : 'false' }}">{{ $km }} km</button>
            @endforeach
            <button type="button" id="fClearPlace" class="finder-link">Clear place</button>
          </div>
          <div id="fCities" class="finder-cities"></div>
          <p class="finder-total">
            @if ($total)
            <strong>{{ $total }}</strong> upcoming {{ $total === 1 ? 'drive' : 'drives' }} in {{ $cityCount }} {{ $cityCount === 1 ? 'city' : 'cities' }}
            @else
            No drives scheduled yet
            @endif
            </p>
        </div>
          <div class="finder-when-row" id="fWhen" aria-labelledby="days-title">
            <h2 id="days-title" class="finder-row-label">When</h2>
            <div id="fDays" class="when-cal" role="group" aria-labelledby="days-title"></div>
          </div>
        </div>
      </div>
    </section>

    {{-- List and map share one frame; on phones a toggle switches between them --}}
    <section class="finder-work-wrap" aria-label="Drives">
      <div class="container-xl">
        <div class="finder-tabs" role="tablist" aria-label="View drives as">
          <button type="button" role="tab" id="tabList" aria-controls="finderList" aria-selected="true" data-view="list">List</button>
          <button type="button" role="tab" id="tabMap" aria-controls="finderMapPane" aria-selected="false" data-view="map">Map</button>
        </div>

        <div id="finderWork" class="finder-work" data-view="list">
          <div id="finderList" class="finder-list-pane" role="tabpanel" aria-labelledby="tabList">
            <p id="finderStatus" class="finder-status" role="status" aria-live="polite">Loading drives…</p>
            <div id="driveList" class="finder-rows"></div>
          </div>
          <div id="finderMapPane" class="finder-map-pane" role="tabpanel" aria-labelledby="tabMap">
            <div id="driveMap" class="finder-map" role="region" aria-label="Map of blood drives"></div>
            <p id="finderMapNote" class="finder-map-note" hidden></p>
          </div>
        </div>
      </div>
    </section>

    <section class="section-space section-white finder-ready" aria-labelledby="ready-title">
      <div class="container-xl">
        <div class="finder-ready-head">
          <h2 class="section-title" id="ready-title">Before you go</h2>
          <p class="section-copy">A little preparation makes the visit easier. The blood bank checks you on the day and makes the final call.</p>
        </div>

        <div class="finder-ready-grid">
          @foreach ($ready as [$heading, $icon, $items, $tone])
            <article class="finder-ready-card {{ $tone }}">
              <div class="finder-ready-title">
                <span class="finder-ready-icon">{!! $icon !!}</span>
                <h3>{{ $heading }}</h3>
              </div>
              <ul class="ready-tiles">
                @foreach ($items as [$visual, $label])
                  <li class="ready-tile">{!! $visual !!}<span class="ready-label">{{ $label }}</span></li>
                @endforeach
              </ul>
              @if ($tone)
                <p class="finder-ready-note">At 16 or 17, a guardian must consent. Not sure? Ask the staff at the health check.</p>
              @endif
            </article>
          @endforeach
        </div>

        <div class="finder-faq">
          <div class="finder-faq-head">
            <h2 class="finder-faq-title" id="faq-title">Questions about drives</h2>
            <a class="text-arrow" href="{{ route('faq') }}">All questions</a>
          </div>
          <div class="accordion bl-accordion finder-faq-grid" id="finderFaq" aria-labelledby="faq-title">
            @foreach ($questions as $n => [$q, $a])
              <div class="accordion-item">
                <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#ff{{ $n }}" aria-expanded="false" aria-controls="ff{{ $n }}">{{ $q }}</button></h3>
                <div id="ff{{ $n }}" class="accordion-collapse collapse" data-bs-parent="#finderFaq"><div class="accordion-body">{{ $a }}</div></div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </section>

    @include('site.partials.closing', [
      'title' => 'No drive that suits you yet?',
      'text' => 'Create a free account and add your donor card. When a blood bank in your city is short of your type, BloodLink tells you. Hospitals and blood banks can post their own drives.',
      'steps' => [],
      'primary' => [route('register'), 'Create a free account'],
      'secondary' => [$orgRoute, 'Post drives as a blood bank'],
    ])
  </main>

  <script type="application/json" id="finderData">@json($finder)</script>

  @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="{{ asset('js/site.js') }}"></script>
    <script src="{{ asset('js/find-drive.js') }}"></script>
  @endpush
</x-layouts.site>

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
      ['The day before', '<path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5Z"/>', ['Sleep at least 6 hours', 'Drink extra water', 'Skip alcohol for 24 hours'], ''],
      ['On the day', '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>', ['Eat a proper meal first', 'Bring a valid government ID', 'Wear sleeves that roll above the elbow'], ''],
      ['You can usually give if you', '<path d="M12 3l7 3v6c0 4.5-3 8-7 9-4-1-7-4.5-7-9V6z"/><path d="M9 12l2 2 4-4"/>', ['Are 16 to 65 (16 and 17 with a guardian’s consent)', 'Weigh at least 50 kg and feel well', "Haven’t given whole blood in the last {$months} months"], 'is-rule'],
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
          <p class="finder-total">
            @if ($total)
              <strong>{{ $total }}</strong> upcoming {{ $total === 1 ? 'drive' : 'drives' }} in {{ $cityCount }} {{ $cityCount === 1 ? 'city' : 'cities' }}
            @else
              No drives scheduled yet
            @endif
          </p>
        </div>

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
        </div>
      </div>
    </section>

    {{-- The day ribbon: the next two weeks, a dot for each drive --}}
    <section class="finder-days-wrap" aria-labelledby="days-title">
      <div class="container-xl">
        <div class="finder-days-head">
          <h2 id="days-title">When can you go?</h2>
          <button type="button" id="fAnyDay" class="finder-link" hidden>Show every day</button>
        </div>
        <div id="fDays" class="finder-days" role="group" aria-labelledby="days-title"></div>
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
          <p class="section-copy">A little preparation makes the visit easier. The blood bank checks your health on the day and makes the final call.</p>
        </div>

        <div class="finder-ready-grid">
          @foreach ($ready as [$heading, $icon, $items, $tone])
            <article class="finder-ready-card {{ $tone }}">
              <div class="finder-ready-title">
                <span class="finder-ready-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg></span>
                <h3>{{ $heading }}</h3>
              </div>
              <ul>
                @foreach ($items as $item)<li>{{ $item }}</li>@endforeach
              </ul>
              @if ($tone)
                <p class="finder-ready-note">Not sure? Ask the staff at the health check.</p>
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

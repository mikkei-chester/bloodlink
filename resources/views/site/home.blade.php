<x-layouts.site>
  @push('styles')
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
  @endpush

  @php
    $orgRoute = Route::has('auth.registerOrganization') ? route('auth.registerOrganization') : route('register');
    $months = config('blood.donation_interval_months');
    $supplyRows = collect($supply);
    $totalUnits = $supplyRows->sum(3);
    $statusCounts = $supplyRows->countBy(1);
    $statusRows = [['Stable', 'Stable'], ['Low', 'Low'], ['Critical', 'Out of stock']];
    $legendClass = ['A+' => 'stock-a-pos', 'A-' => 'stock-a-neg', 'B+' => 'stock-b-pos', 'B-' => 'stock-b-neg', 'AB+' => 'stock-ab-pos', 'AB-' => 'stock-ab-neg', 'O+' => 'stock-o-pos', 'O-' => 'stock-o-neg'];
    $plural = fn ($n, $one, $many) => number_format($n).' '.($n === 1 ? $one : $many);
  @endphp

  <main id="main" class="bl-landing" tabindex="-1">
    <section class="hero-section" id="home" aria-labelledby="hero-title">
      <div class="hero-shell">
        <div class="hero-glow hero-glow-one" aria-hidden="true"></div>
        <div class="hero-glow hero-glow-two" aria-hidden="true"></div>
        <div class="hero-grid" aria-hidden="true"></div>
        <div class="hero-landscape hero-landscape-back" aria-hidden="true"></div>
        <div class="hero-landscape hero-landscape-front" aria-hidden="true"></div>
        <div class="hero-intro js-reveal">
          <h1 id="hero-title">Give blood.<br><span>Give tomorrow.</span></h1>
          <p>One small act can bring comfort, strength and hope to someone who needs it. Find a drive near you and give.</p>
          <div class="hero-actions">
            <a class="btn btn-brand" href="{{ route('find-drive') }}">Find a blood drive <span aria-hidden="true">↗</span></a>
            <a class="btn btn-soft" href="#mission">See how it works <span aria-hidden="true">↓</span></a>
          </div>
        </div>
        <aside class="hero-quote-deck" aria-label="Three BloodLink reflections on giving blood">
          <blockquote class="hero-quote-card quote-card-one">
            <p class="hero-quote-text">One generous visit can mean more tomorrows.</p>
            <cite class="hero-quote-credit">BloodLink</cite>
          </blockquote>
          <blockquote class="hero-quote-card quote-card-two">
            <p class="hero-quote-text">A small act today can carry hope much further.</p>
            <cite class="hero-quote-credit">BloodLink</cite>
          </blockquote>
          <blockquote class="hero-quote-card quote-card-three">
            <p class="hero-quote-text">Kindness can reach someone you may never meet.</p>
            <cite class="hero-quote-credit">BloodLink</cite>
          </blockquote>
        </aside>
      </div>

      <div class="hero-dashboard-wrap">
        <img class="hero-blood-art" src="{{ asset('imgs/blood-bag-tubing.png') }}" alt="" aria-hidden="true" fetchpriority="high">
        <div class="impact-dashboard js-reveal" aria-label="BloodLink totals and blood supply from verified blood banks">
          <div class="dashboard-sample-note" role="note"><span class="sample-label live-label">Live</span><span>Totals and stock from verified blood banks on BloodLink.</span></div>
          <div class="dashboard-top row g-0">
            <div class="dashboard-stat col-md-4">
              <span class="stat-label">Blood donated</span>
              <div class="stat-main"><strong>{{ number_format($stats['unitsDonated']) }}</strong><span class="stat-note">{{ $stats['unitsDonated'] === 1 ? 'bag' : 'bags' }}</span></div>
              <div class="stat-foot"><span class="mini-dot dot-green"></span> Whole blood, one bag per donation</div>
            </div>
            <div class="dashboard-stat col-md-4">
              <span class="stat-label">Donation drives</span>
              <div class="stat-main"><strong>{{ number_format($stats['drives']) }}</strong><span class="stat-note">{{ $stats['drives'] === 1 ? 'drive' : 'drives' }}</span></div>
              <div class="stat-foot"><span class="mini-dot dot-red"></span> {{ number_format($stats['upcomingDrives']) }} coming up</div>
            </div>
            <div class="dashboard-stat col-md-4">
              <span class="stat-label">Donors</span>
              <div class="stat-main"><strong>{{ number_format($stats['donors']) }}</strong><span class="stat-note">{{ $stats['donors'] === 1 ? 'donor' : 'donors' }}</span></div>
              <div class="stat-foot"><span class="mini-dot dot-blue"></span> With a BloodLink donor card</div>
            </div>
          </div>
          <div class="dashboard-bottom row g-0">
            <aside class="dashboard-side col-lg-3">
              <span class="stat-label">Next drives</span>
              <h2>{{ $plural($stats['upcomingDrives'], 'drive', 'drives') }} coming up</h2>
              <p>Sign up in a few taps and check in on the day with your QR code.</p>
              <a href="{{ route('find-drive') }}" class="dashboard-link">Find a drive <span aria-hidden="true">→</span></a>
            </aside>
            <div class="dashboard-chart col-lg-6">
              <div class="chart-heading"><div><span class="stat-label">Blood supply</span><h2>Bags in stock by blood type</h2></div><span class="chart-period">{{ $plural($totalUnits, 'bag', 'bags') }}</span></div>
              <div class="chart-area" role="img" aria-label="Bags in stock by blood type: @foreach ($supply as [$t, $st, $lv, $u]){{ $t }} {{ $u }}{{ $loop->last ? '' : ', ' }}@endforeach">
                <div class="chart-grid-line line-one"></div><div class="chart-grid-line line-two"></div><div class="chart-grid-line line-three"></div>
                <div class="chart-bars" aria-hidden="true">
                  @foreach ($supply as [$t, $st, $lv, $u])<span style="--bar: {{ max(4, $lv) }}%" title="{{ $t }}: {{ $u }}"></span>@endforeach
                </div>
              </div>
              <div class="chart-type-labels" aria-hidden="true">@foreach ($supply as [$t])<span>{{ $t }}</span>@endforeach</div>
            </div>
            <aside class="dashboard-progress col-lg-3">
              <span class="stat-label">Stock status</span>
              @foreach ($statusRows as [$key, $label])
                @php $n = $statusCounts[$key] ?? 0; @endphp
                <div class="progress-item progress-{{ strtolower($key) }}"><span>{{ $label }}</span><i><b style="width: {{ round($n / 8 * 100) }}%"></b></i><small>{{ $n }} of 8 types</small></div>
              @endforeach
            </aside>
          </div>
          <div class="dashboard-stock-row">
            <div class="chart-heading"><div><span class="stat-label">Blood inventory</span><h2>Stock trend by blood type</h2></div><span class="chart-period">Last 7 days</span></div>
            <p class="stock-chart-subtitle">Bags in stock at the end of each day · {{ implode('–', [Arr::first($trend['labels']), Arr::last($trend['labels'])]) }}</p>
            <canvas id="bloodStockChart" class="blood-stock-chart" data-trend='@json($trend)' role="img" aria-label="Line chart of bags in stock at the end of each of the last 7 days for the eight blood types, across verified blood banks.">Bags in stock per blood type over the last 7 days.</canvas>
            <ul class="stock-legend" id="bloodStockLegend" aria-label="Blood types shown in the chart">
              @foreach (array_keys($trend['series']) as $t)<li class="{{ $legendClass[$t] }}">{{ $t }}</li>@endforeach
            </ul>
          </div>
        </div>
      </div>
    </section>

    <section class="content-section mission-section section-space" id="mission" aria-labelledby="mission-title">
      <div class="container-xl">
        <div class="row align-items-center gx-lg-5 gy-5 split-row">
          <div class="col-lg-5 js-reveal">
            <h2 class="section-title" id="mission-title">A more caring way to <span>show up</span></h2>
            <p class="section-copy">Giving blood should feel clear, supported and close to home. BloodLink connects donors with verified hospitals and blood banks, so you always know where to go and what comes next.</p>
            <ul class="check-list row g-0">
              <li class="col-sm-6"><span aria-hidden="true">✓</span> Find a blood drive near you</li>
              <li class="col-sm-6"><span aria-hidden="true">✓</span> Get a donor card with your type</li>
              <li class="col-sm-6"><span aria-hidden="true">✓</span> Check in with a QR code</li>
              <li class="col-sm-6"><span aria-hidden="true">✓</span> Know when you can give again</li>
            </ul>
          </div>
          <div class="col-lg-7 js-reveal">
            <div class="image-panel image-panel-tall">
              <img src="{{ asset('imgs/lets-give-blood-together.webp') }}" alt="Two donors smiling and holding hands while giving blood" loading="lazy" decoding="async">
              <div class="image-shade" aria-hidden="true"></div>
              <div class="floating-note note-light"><span class="note-icon" aria-hidden="true">♥</span><div><strong>Care at every step</strong><small>Before, during and after your visit</small></div></div>
              <span class="image-caption">A place for every kind of helper</span>
            </div>
          </div>
        </div>

        <div class="row align-items-center gx-lg-5 gy-5 split-row split-row-reverse">
          <div class="col-lg-6 order-lg-1 js-reveal">
            <div class="image-panel image-panel-wide">
              <img src="{{ asset('imgs/360_F_2108496644_TUBCAkB6dngobnRlvSUzmbHX8SIIZ9jG.webp') }}" alt="A smiling donor holding a blood-drop sign after giving blood" loading="lazy" decoding="async">
              <div class="image-shade" aria-hidden="true"></div>
              <div class="floating-note note-metric"><span class="note-icon note-icon-solid" aria-hidden="true">✓</span><div><strong>Your visit, made simple</strong><small>Know what to expect before you arrive</small></div></div>
            </div>
          </div>
          <div class="col-lg-6 order-lg-2 js-reveal">
            <h2 class="section-title">From your first question to your <span>next visit</span></h2>
            <p class="section-copy">Create an account, pick a drive and give. BloodLink keeps your donation history and tells you when you can give again.</p>
            <div class="service-links">
              <a class="service-link" href="{{ route('register') }}"><span class="service-link-icon" aria-hidden="true">01</span><span><strong>Create your donor account</strong><small>Free, and it takes about two minutes.</small></span><span class="arrow-circle" aria-hidden="true">→</span></a>
              <a class="service-link" href="{{ route('find-drive') }}"><span class="service-link-icon" aria-hidden="true">02</span><span><strong>Sign up for a drive</strong><small>Browse upcoming drives on a map.</small></span><span class="arrow-circle" aria-hidden="true">→</span></a>
              <a class="service-link" href="{{ route('faq') }}"><span class="service-link-icon" aria-hidden="true">03</span><span><strong>Know what to expect</strong><small>Who can give, how often, and what happens on the day.</small></span><span class="arrow-circle" aria-hidden="true">→</span></a>
            </div>
            <a class="btn btn-brand mt-4" href="{{ route('register') }}">Become a donor <span aria-hidden="true">↗</span></a>
          </div>
        </div>
      </div>
    </section>

    <section class="features-section section-space" id="features" aria-labelledby="features-title">
      <div class="container-xl">
        <div class="section-heading text-center js-reveal">
          <h2 class="section-title" id="features-title">Small steps. <span>Meaningful impact.</span></h2>
          <p class="section-copy mx-auto">A thoughtful experience helps more people feel ready to give.</p>
        </div>
        <div class="feature-mosaic">
          <article class="mosaic-card mosaic-photo js-reveal">
            <img src="{{ asset('imgs/depositphotos_74090765-stock-photo-blood-donation-performed-outdoor.webp') }}" alt="A donor squeezing a red stress ball while giving blood" width="600" height="400" loading="lazy" decoding="async">
            <div class="mosaic-photo-content"><h3>Every donor deserves a warm welcome.</h3><p>Clear guidance. Thoughtful care. A better first step.</p></div>
          </article>
          <article class="mosaic-card mosaic-info js-reveal">
            <h3>Feel ready for your first donation.</h3>
            <p>Read who can give, how long it takes and what happens on the day. The blood bank makes the final check before you donate.</p>
            <a class="pill-link" href="{{ route('faq') }}">Read the FAQ</a>
            <ol class="mini-process" aria-label="Your visit">
              <li><span aria-hidden="true">1</span>Prepare</li>
              <li><span aria-hidden="true">2</span>Donate</li>
              <li><span aria-hidden="true">3</span>Recover</li>
            </ol>
          </article>
          <article class="mosaic-card mosaic-soft has-cover js-reveal">
            <figure class="mosaic-cover"><img src="{{ asset('imgs/positivity-puts-you-in-a-position-of-power.webp') }}" alt="A smiling woman" width="612" height="396" loading="lazy" decoding="async"></figure>
            <div class="mosaic-body">
              <div class="mosaic-icon" aria-hidden="true">♥</div>
              <h3>Support that puts people first.</h3>
              <p>Blood banks never see your email or phone number. BloodLink sends every message.</p>
              <a class="text-arrow" href="{{ route('about') }}">About BloodLink <span aria-hidden="true">→</span></a>
            </div>
          </article>
          <article class="mosaic-card mosaic-integration js-reveal">
            <img src="{{ asset('imgs/volunteers-campaign-blood-donation-three-volunteer-activists-poster-text-donate-137911012.webp') }}" alt="Volunteers holding a Donate Blood banner at a community drive" width="800" height="534" loading="lazy" decoding="async">
            <div class="integration-copy">
              <h3>Give together, close to home.</h3>
              <p>Community drives bring donation to schools, offices and neighborhoods.</p>
              <a class="pill-link" href="{{ route('find-drive') }}">Find a drive near you</a>
            </div>
          </article>
          <article class="mosaic-card mosaic-stat has-cover js-reveal">
            <figure class="mosaic-cover"><img src="{{ asset('imgs/hands-of-the-giver-and-the-recipient-to-donate-blood-blood-donation-concept-heart-medical-sign-give-blood-save-life-world-blood-donor-day-june-14-3d-eps10-illustration-vector.webp') }}" alt="Illustration of a donor’s arm joined to a patient’s arm by a heart-shaped blood line" width="607" height="350" loading="lazy" decoding="async"></figure>
            <div class="mosaic-body">
            <div class="stat-orbit" aria-hidden="true"><span>{{ str_pad($months, 2, '0', STR_PAD_LEFT) }}</span><small>months</small></div>
            <div class="stat-body">
              <h3>Give again every {{ $months }} months.</h3>
              <p>Each donation is one bag of whole blood. Your donor card shows the date you can next give, and BloodLink reminds you.</p>
              <div class="stat-months" aria-hidden="true">
                @for ($m = 1; $m <= $months; $m++)<span>Month {{ $m }}</span>@endfor
                <strong>Give again</strong>
              </div>
            </div>
            </div>
          </article>
        </div>
      </div>
    </section>

    <section class="services-section section-space" id="services" aria-labelledby="services-title">
      <div class="container-xl">
        <div class="services-heading js-reveal">
          <div>
            <h2 class="section-title" id="services-title">Ways we can help</h2>
            <p class="section-copy">Pick the one that fits you. Signing up is free.</p>
          </div>
          <div class="carousel-controls" aria-label="Scroll the options" hidden>
            <button class="carousel-button" type="button" data-scroll="prev" aria-label="Previous options">←</button>
            <button class="carousel-button" type="button" data-scroll="next" aria-label="More options">→</button>
          </div>
        </div>
        <div class="service-rail" id="serviceRail" aria-label="Ways BloodLink can help">
          @foreach ([
            ['donor', 'For donors', ['volunteers-campaign-blood-donation-three-volunteer-activists-poster-text-donate-137911012.webp', 'Volunteers holding a Donate Blood banner at a community drive'], 'Find a blood drive', 'See upcoming drives on a map and sign up for one near you.', route('find-drive'), 'Browse drives'],
            ['donor', 'For donors', ['section3.jpg', 'An arm connected to blood tubing shaped like a heart'], 'Become a donor', 'Get a donor card with your blood type and the date you can next give.', route('register'), 'Create a donor account'],
            ['patient', 'For patients', ['bag-with-blood-and-hand-of-donor-donation-concept.webp', 'Illustration of hands holding a blood bag'], 'Request blood', 'Ask a verified blood bank for blood for a patient and follow each step.', route('register'), 'Create an account to request'],
            ['bank', 'For blood banks', ['hero-img.webp', 'A bag of donated blood with its tubing'], 'Register a blood bank', 'Track stock bag by bag, run drives and call matching donors.', $orgRoute, 'Register your organization'],
          ] as [$tone, $tag, [$photo, $alt], $title, $text, $href, $cta])
            <article class="service-card service-{{ $tone }} js-reveal">
              <div class="service-art"><img src="{{ asset('imgs/'.$photo) }}" alt="{{ $alt }}" loading="lazy" decoding="async"><span class="art-tag">{{ $tag }}</span></div>
              <div class="service-body">
                <h3>{{ $title }}</h3>
                <p>{{ $text }}</p>
                <a href="{{ $href }}" class="service-cta">{{ $cta }} <span aria-hidden="true">→</span></a>
              </div>
            </article>
          @endforeach
        </div>
      </div>
    </section>

    <section class="stories-section section-space" id="stories" aria-labelledby="stories-title">
      <div class="container-xl">
        <div class="section-heading text-center js-reveal">
          <h2 class="section-title" id="stories-title">Made possible by <span>people like you.</span></h2>
          <p class="stories-intro">Short reflections from the BloodLink team on giving, guidance and community.</p>
        </div>
        <div class="testimonial-layout js-reveal">
          <button class="story-image" type="button" data-bs-toggle="modal" data-bs-target="#storyModal" aria-label="Open donor stories">
            <img src="{{ asset('imgs/Gemini_Generated_Image_xjclghxjclghxjcl.jpg') }}" alt="" loading="lazy" decoding="async">
            <span class="story-image-overlay"><span class="play-mark" aria-hidden="true">▶</span><span>Donor stories<br><small data-story-count>01 / 03</small></span></span>
          </button>
          <div class="testimonial-card story-carousel" data-story-carousel role="region" aria-roledescription="carousel" aria-label="Stories from the BloodLink team">
            <div class="story-viewport">
              <div class="story-track" data-story-track aria-live="polite">
                @foreach ([
                  ['Giving blood is a simple act of care. We’re here to make every step feel clearer, kinder and closer to home.', 'Our community promise'],
                  ['A thoughtful first step starts with clear information: what to expect, where to go, and when you can give again.', 'Guidance for every first visit'],
                  ['Every person who learns, shares or shows up helps bring a little more care into their community.', 'A shared commitment to care'],
                ] as $i => [$quote, $note])
                  <article class="story-slide" role="group" aria-roledescription="slide" aria-label="Story {{ $i + 1 }} of 3">
                    <div class="story-slide-copy">
                      <span class="quote-mark" aria-hidden="true">“</span>
                      <blockquote>{{ $quote }}</blockquote>
                    </div>
                    <div class="testimonial-bottom"><div class="testimonial-person"><span class="avatar-mark" aria-hidden="true"><x-brand-mark size="18" /></span><div><strong>The BloodLink team</strong><small>{{ $note }}</small></div></div></div>
                  </article>
                @endforeach
              </div>
            </div>
            <div class="story-carousel-controls">
              <button class="story-control" type="button" data-story-prev aria-label="Previous story">←</button>
              <div class="story-indicators" role="group" aria-label="Choose a story">
                <button class="story-dot is-active" type="button" data-story-to="0" aria-label="Show story 1" aria-current="true"></button>
                <button class="story-dot" type="button" data-story-to="1" aria-label="Show story 2" aria-current="false"></button>
                <button class="story-dot" type="button" data-story-to="2" aria-label="Show story 3" aria-current="false"></button>
              </div>
              <button class="story-control" type="button" data-story-next aria-label="Next story">→</button>
              <button class="story-control story-rotation-toggle" type="button" data-story-toggle aria-label="Pause automatic story rotation" aria-pressed="false"><span aria-hidden="true">Ⅱ</span></button>
            </div>
          </div>
        </div>
        <div class="impact-strip js-reveal">
          <div class="impact-tile impact-tile-warm">
            <div class="impact-avatars" aria-hidden="true"><i>B</i><i>L</i><i>+</i></div>
            <strong>Small acts bring care closer.</strong>
            <a href="{{ route('about') }}">See what guides us <span aria-hidden="true">→</span></a>
          </div>
          <div class="impact-tile impact-tile-red"><strong>{{ number_format($stats['organizations']) }}</strong><span>verified {{ $stats['organizations'] === 1 ? 'blood bank' : 'blood banks' }}</span><small>Each one approved by an administrator</small></div>
          <div class="impact-tile impact-tile-dark"><strong>8</strong><span>blood types matched</span><small>A, B, AB and O, positive and negative</small></div>
        </div>
      </div>
    </section>

    @include('site.partials.closing', [
      'title' => 'Make your next step a caring one.',
      'text' => 'Create your account, find a drive near you and give at your own pace. Hospitals and blood banks can join too, once an administrator verifies them.',
      'steps' => [
        [route('register'), 'Create your account', 'Free, about two minutes'],
        [route('find-drive'), 'Find a drive', 'Pick a date and place near you'],
        [route('faq'), 'Know what to expect', 'Read the common questions'],
      ],
      'primary' => [route('register'), 'Become a donor'],
      'secondary' => [$orgRoute, 'Register a blood bank'],
    ])
  </main>

  <div class="modal fade" id="storyModal" tabindex="-1" aria-labelledby="storyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content story-modal-content"><div class="modal-header border-0"><h2 class="modal-title fs-5" id="storyModalLabel">Donor stories</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><p>We’re gathering stories from people who make their communities stronger. In the meantime, read what to expect before you give.</p><a class="btn btn-brand" href="{{ route('faq') }}">Read the FAQ <span aria-hidden="true">↗</span></a></div></div></div>
  </div>

  @push('scripts')
    <script src="{{ asset('js/site.js') }}"></script>
    <script src="{{ asset('js/home.js') }}"></script>
  @endpush
</x-layouts.site>

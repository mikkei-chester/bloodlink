<x-layouts.site>
  @push('styles')
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
  @endpush

  @php
    $orgRoute = Route::has('auth.registerOrganization') ? route('auth.registerOrganization') : route('register');
    $months = config('blood.donation_interval_months');
    $plural = fn ($n, $one, $many) => number_format($n).' '.($n === 1 ? $one : $many);
    // Without any recorded stock the board still works as a type picker, but shows no levels
    $hasStock = collect($supply)->sum(3) > 0;
    // Bag fill is stock against the fullest type, with a floor so a tiny stockpile never looks full
    $bagScale = max(collect($supply)->max(3), config('blood.stock.low_units') * 4);
  @endphp

  <main id="main" class="bl-landing" tabindex="-1">
    <section class="hero-section" id="home" aria-labelledby="hero-title">
      <div class="hero-shell">
        {{-- A calm donor in a clinic, faded into a crimson wash so the type stays readable --}}
        <img class="hero-photo" src="{{ asset('imgs/hero-donor.jpg') }}" alt="A nurse in white gloves preparing a donor's arm at a blood drive" width="5484" height="3237" fetchpriority="high">

        <div class="container-xl hero-inner">
          <div class="hero-copy">
            <h1 id="hero-title">Give blood.<br>Give tomorrow.</h1>
            <p>One small act can bring comfort, strength and hope to someone who needs it. Find a drive near you and give.</p>
            <div class="hero-actions">
              <a class="btn btn-ghost-light" href="#mission">See how it works <span class="arrow" aria-hidden="true">→</span></a>
              <a class="btn btn-light-fill" href="{{ route('find-drive') }}">Find a blood drive</a>
            </div>
          </div>
        </div>

        {{-- Frosted dock: your blood type opens Find a Drive for it; three numbers say the platform is alive --}}
        <div class="container-xl hero-dock-wrap">
          <div class="hero-dock">
            <section class="dock-types" aria-labelledby="dock-types-title">
              <h2 id="dock-types-title">What’s your blood type?</h2>
              {{-- One shared outline; each bag below is clipped to it and filled in proportion to its stock --}}
              <svg class="bag-defs" width="0" height="0" aria-hidden="true" focusable="false"><defs><clipPath id="bagShape" clipPathUnits="objectBoundingBox"><path d="M0.15 0 L0.85 0 Q0.95 0 0.95 0.08 L1 0.86 Q1 1 0.88 1 L0.12 1 Q0 1 0 0.86 L0.05 0.08 Q0.05 0 0.15 0 Z"/></clipPath></defs></svg>
              <ul class="bag-row">
                @foreach ($supply as $i => [$t, $st, $lv, $u])
                  @php
                    $tone = ! $hasStock ? 'nodata' : ($st === 'Stable' ? 'ok' : ($st === 'Low' ? 'low' : 'out'));
                    $word = $tone === 'ok' ? 'in stock' : ($tone === 'low' ? 'low' : 'needed');
                    $name = str_replace(['+', '-'], [' positive', ' negative'], $t);
                    $fill = $hasStock && $u > 0 ? min(97, max(11, (int) round(10 + 87 * $u / $bagScale))) : 0;
                  @endphp
                  <li>
                    <div class="bag bag-{{ $tone }}" style="--fill: {{ $fill }}%; --i: {{ $i }}" role="img"
                       aria-label="{{ $name }}{{ $hasStock ? ': '.$word.', '.$plural($u, 'bag', 'bags').' in stock' : '' }}">
                      <span class="bag-art" aria-hidden="true">
                        <span class="bag-body"><span class="bag-fill"></span></span>
                        <svg class="bag-line" viewBox="0 0 100 140" preserveAspectRatio="none" focusable="false"><path d="M15 0 L85 0 Q95 0 95 11.2 L100 120.4 Q100 140 88 140 L12 140 Q0 140 0 120.4 L5 11.2 Q5 0 15 0 Z" fill="none" stroke="currentColor" stroke-width="2.2" vector-effect="non-scaling-stroke"/><ellipse cx="50" cy="15" rx="10" ry="4.6" fill="none" stroke="currentColor" stroke-width="1.6" vector-effect="non-scaling-stroke"/></svg>
                        <b class="bag-type">{{ str_replace('-', '−', $t) }}</b>
                      </span>
                      @if ($hasStock)
                        <small class="bag-n" aria-hidden="true">{{ $tone === 'out' ? 'Needed' : number_format($u) }}</small>
                      @endif
                    </div>
                  </li>
                @endforeach
              </ul>
            </section>
            <dl class="dock-numbers" aria-label="BloodLink at a glance">
              <div><dd>{{ number_format($stats['unitsDonated']) }}</dd><dt>{{ $stats['unitsDonated'] === 1 ? 'bag donated' : 'bags donated' }}</dt></div>
              <div><dd>{{ number_format($stats['upcomingDrives']) }}</dd><dt>{{ $stats['upcomingDrives'] === 1 ? 'drive coming up' : 'drives coming up' }}</dt></div>
              <div><dd>{{ number_format($stats['organizations']) }}</dd><dt>{{ $stats['organizations'] === 1 ? 'verified blood bank' : 'verified blood banks' }}</dt></div>
            </dl>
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

    

    {{-- A story of a patient's family. Imagined from how the platform works, not a real person. --}}
    <section class="help-story section-space" id="story" aria-labelledby="story-title">
      <div class="container-xl">
        <div class="help-story-head js-reveal">
          <h2 id="story-title">They were not alone.</h2>
          <p>How BloodLink helps a family.</p>
        </div>

        <div class="help-story-card js-reveal">
          <span class="help-story-back" aria-hidden="true"></span>
          <img class="help-story-photo" src="{{ asset('imgs/story-donor.jpg') }}" alt="A donor resting in a chair while giving blood at a blood drive" width="1100" height="733" loading="lazy" decoding="async">
          <figure class="help-story-quote">
            <figcaption>Maria’s story</figcaption>
            <blockquote>“By the next day, it felt like the whole city was helping us.”</blockquote>
            <p>Her father needed O-negative blood for surgery. She posted a request, donors were told, and the blood arrived in time.</p>
          </figure>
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
          {{-- Photo-led cards: the photo is the card. On wide screens the hovered or focused card opens up and shows its one-line description. The title link is stretched over the whole card. --}}
          @foreach ([
            ['donor', 'For donors', ['volunteers-campaign-blood-donation-three-volunteer-activists-poster-text-donate-137911012.webp', 'Volunteers holding a Donate Blood banner at a community drive'], 'Find a blood drive', 'See upcoming drives on a map and sign up for one near you.', route('find-drive')],
            ['donor', 'For donors', ['section3.jpg', 'An arm connected to blood tubing shaped like a heart'], 'Become a donor', 'Get a donor card with your blood type and the date you can next give.', route('register')],
            ['patient', 'For patients', ['bag-with-blood-and-hand-of-donor-donation-concept.webp', 'Illustration of hands holding a blood bag'], 'Request blood', 'Ask a verified blood bank for blood for a patient and follow each step.', route('register')],
            ['bank', 'For blood banks', ['hero-img.webp', 'A bag of donated blood with its tubing'], 'Register a blood bank', 'Track stock bag by bag, run drives and call matching donors.', $orgRoute],
          ] as [$tone, $tag, [$photo, $alt], $title, $text, $href])
            <article class="service-card service-{{ $tone }} js-reveal">
              <img class="service-photo" src="{{ asset('imgs/'.$photo) }}" alt="{{ $alt }}" loading="lazy" decoding="async">
              <span class="service-go" aria-hidden="true">→</span>
              <div class="service-caption">
                <span class="service-eyebrow"><b>{{ sprintf('%02d', $loop->iteration) }}</b>{{ $tag }}</span>
                <h3><a href="{{ $href }}" class="service-cta">{{ $title }}</a></h3>
                <div class="service-desc"><div><p>{{ $text }}</p></div></div>
              </div>
            </article>
          @endforeach
        </div>
      </div>
    </section>

    {{-- A second story, from a donor's side. Imagined, not a real person. --}}
    <section class="help-story help-story-donor section-space" id="story-donor" aria-labelledby="story-donor-title">
      <div class="container-xl">
        <div class="help-story-head js-reveal">
          <h2 id="story-donor-title">Giving started with one sign-up.</h2>
          <p>How a first-time donor got started.</p>
        </div>

        <div class="help-story-card js-reveal">
          <span class="help-story-back" aria-hidden="true"></span>
          <img class="help-story-photo" src="{{ asset('imgs/story-first-gift.jpg') }}" alt="A donor’s arm during a donation, with the blood bag beside it" width="1100" height="733" loading="lazy" decoding="async">
          <figure class="help-story-quote">
            <figcaption>Daniel’s story</figcaption>
            <blockquote>“I never knew where to start. Now I know exactly when I can give again.”</blockquote>
            <p>He signed up for a drive near him, checked in with his QR code, and got a reminder when his {{ $months }}-month wait was over.</p>
          </figure>
        </div>

      </div>
    </section>

    <section class="features-section section-space" id="features" aria-labelledby="features-title">
      <div class="container-xl">
        <div class="section-heading text-center js-reveal">
          <h2 class="section-title" id="features-title">Small steps. <span>Meaningful impact.</span></h2>
        </div>
        {{-- Three cards, one idea each; the whole card is the link --}}
        <div class="impact-grid">
          <article class="impact-card impact-lead js-reveal">
            <img src="{{ asset('imgs/depositphotos_74090765-stock-photo-blood-donation-performed-outdoor.webp') }}" alt="A donor squeezing a red stress ball while giving blood" width="600" height="400" loading="lazy" decoding="async">
            <div class="impact-body">
              <h3>Your first donation, step by step.</h3>
              <p>Who can give, how long it takes, and what happens on the day.</p>
              <a class="impact-link" href="{{ route('faq') }}">Read the FAQ <span aria-hidden="true">→</span></a>
            </div>
          </article>

          <article class="impact-card impact-drives js-reveal">
            <div class="impact-body">
              <h3>Give close to home.</h3>
              <p>Find a blood drive in your city.</p>
              <a class="impact-link" href="{{ route('find-drive') }}">Find a drive <span aria-hidden="true">→</span></a>
            </div>
            <img src="{{ asset('imgs/volunteers-campaign-blood-donation-three-volunteer-activists-poster-text-donate-137911012.webp') }}" alt="Volunteers holding a Donate Blood banner at a community drive" width="800" height="534" loading="lazy" decoding="async">
          </article>

          <article class="impact-card impact-again js-reveal">
            <div class="impact-body">
              <h3>Give again every {{ $months }} months.</h3>
              <p>BloodLink reminds you when you can.</p>
              <a class="impact-link" href="{{ route('faq') }}#how-often">How reminders work <span aria-hidden="true">→</span></a>
            </div>
            <div class="impact-num" aria-hidden="true"><b>{{ str_pad($months, 2, '0', STR_PAD_LEFT) }}</b><small>months</small></div>
          </article>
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

  @push('scripts')
    <script src="{{ asset('js/site.js') }}"></script>
    <script src="{{ asset('js/home.js') }}"></script>
  @endpush
</x-layouts.site>

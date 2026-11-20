<x-layouts.site>
  @push('styles')
    <script>document.documentElement.classList.add('bl-home-page', 'bl-js');</script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
  @endpush

  @php
    $s = collect($supply);
    $shortest = $s->where(1, '!=', 'Stable')->sortBy(3)->first();
    $tone = ['Stable' => 'ok', 'Low' => 'warn', 'Critical' => 'crit'];
    $counts = $s->countBy(1);
    $totalUnits = $s->sum(3);
    $orgRoute = Route::has('auth.registerOrganization') ? route('auth.registerOrganization') : route('register');
    $months = config('blood.donation_interval_months');
    // Sample content: replace with real stories and approved quotes before launch.
    $stories = [
      ['Donating took less time than I expected, and I always knew what came next.', 'Sample donor', 'First-time donor'],
      ['We can see which blood types are low and ask matching donors for help in one place.', 'Sample coordinator', 'Blood bank staff'],
      ['Signing up for a drive near me was quick, and the check-in on the day was smooth.', 'Sample volunteer', 'Drive volunteer'],
    ];
    $faqs = [
      ['Who can donate blood?', 'Basic requirements are shown when you register. The blood bank makes the final decision on the day, after a short health check.'],
      ['How often can I give blood?', "You can donate again every {$months} months. Your donor card shows when you’re next eligible."],
      ['Do blood banks see my email or phone number?', 'No. Organizations see the details they need to match and schedule donors, but never a member’s email or phone number.'],
      ['How does a blood bank join?', 'Register your organization, upload your documents, and an administrator verifies it before it appears on BloodLink.'],
    ];
  @endphp

  <div class="bl-home">

    {{-- HERO --}}
    <section class="pt-4 pb-5" aria-labelledby="hero-title">
      <div class="container">
        <div class="bl-hero rounded-5 overflow-hidden px-3 px-md-5 pt-5" style="--bl-photo: url('{{ asset('imgs/hero-img.webp') }}')">
          <div class="text-center mx-auto bl-narrow">
            <a href="{{ route('find-drive') }}" class="bl-pill bl-pill--live text-decoration-none"><span class="bl-dot" aria-hidden="true"></span>{{ number_format($stats['organizations']) }} verified blood banks on BloodLink <i class="ph ph-arrow-right" aria-hidden="true"></i></a>
            <h1 id="hero-title" class="display-3 fw-bold mt-3">Give blood. <span class="text-crimson">Keep every blood type in stock.</span></h1>
            <p class="lead text-secondary mx-auto mt-3 mb-4 bl-lead">BloodLink connects donors with hospitals and blood banks. Find a drive, sign up in minutes, and help the right blood reach the right patient.</p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
              <a href="{{ route('register') }}" class="btn btn-crimson btn-lg">Become a donor <i class="ph ph-arrow-right ms-2" aria-hidden="true"></i></a>
              <a href="{{ $orgRoute }}" class="btn btn-outline-crimson btn-lg">Register a blood bank</a>
            </div>
            <ul class="list-unstyled d-flex flex-wrap justify-content-center gap-3 gap-md-4 small text-secondary mt-4 mb-0">
              @foreach (['Free to join', 'Takes about 2 minutes', 'Verified blood banks only'] as $t)<li><i class="ph ph-check-circle text-crimson" aria-hidden="true"></i> {{ $t }}</li>@endforeach
            </ul>
          </div>

          <div class="bl-win mt-5 mx-auto" role="img" aria-label="Preview of the BloodLink blood bank dashboard">
            <div class="bl-win__bar"><span></span><span></span><span></span><small>BloodLink · Blood bank dashboard</small></div>
            <div class="bl-win__body p-3 p-md-4">
              @if ($shortest)
                <div class="bl-alert d-flex align-items-center gap-3 mb-3"><i class="ph ph-warning-circle fs-4" aria-hidden="true"></i><span class="flex-grow-1"><strong>{{ $shortest[0] }} is {{ $shortest[1] === 'Critical' ? 'out of stock' : 'running low' }}.</strong> <span class="d-none d-md-inline">Ask matching donors nearby to give.</span></span><span class="bl-fake-btn">Call donors</span></div>
              @endif
              <div class="row g-3">
                @foreach ([['Units donated', $stats['unitsDonated'], 'ph-drop'], ['Registered donors', $stats['donors'], 'ph-users'], ['Blood drives', $stats['drives'], 'ph-calendar-check']] as [$l, $v, $ic])
                  <div class="col-4"><div class="bl-card p-2 p-md-3 h-100"><span class="text-secondary small d-flex align-items-center gap-1"><i class="ph {{ $ic }} text-crimson d-none d-md-inline" aria-hidden="true"></i>{{ $l }}</span><div class="bl-num mt-1">{{ number_format($v) }}</div></div></div>
                @endforeach
                <div class="col-md-8"><div class="bl-card p-3 h-100">
                  <div class="d-flex justify-content-between"><span class="small fw-semibold">Blood supply by type</span><span class="small text-secondary">{{ number_format($totalUnits) }} units</span></div>
                  <div class="bl-chart mt-3">@foreach ($supply as [$t, $st, $lv, $u])<div class="bl-chart__col"><span style="height: {{ max(4, $lv) }}%"></span><small>{{ $t }}</small></div>@endforeach</div>
                </div></div>
                <div class="col-md-4"><div class="bl-card p-3 h-100">
                  <span class="small fw-semibold">Stock status</span>
                  @foreach (['Stable', 'Low', 'Critical'] as $k)
                    <div class="d-flex justify-content-between small mt-3"><span class="text-secondary">{{ $k }}</span><span class="badge rounded-pill bl-status bl-status--{{ $tone[$k] }}">{{ $counts[$k] ?? 0 }} of 8</span></div>
                  @endforeach
                </div></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    {{-- TRUST STRIP --}}
    <section class="pb-5">
      <div class="container text-center">
        <p class="text-secondary mb-3">Matching all eight blood types across {{ $stats['cities'] }} {{ $stats['cities'] === 1 ? 'city' : 'cities' }}</p>
        <ul class="list-unstyled d-flex flex-wrap justify-content-center gap-2 mb-0">@foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $t)<li><span class="badge rounded-pill bl-chip bl-chip--lg">{{ $t }}</span></li>@endforeach</ul>
      </div>
    </section>

    {{-- HOW IT WORKS --}}
    <section id="how-it-works" class="py-5" aria-labelledby="how-title">
      <div class="container">
        <div class="text-center mb-5 bl-reveal"><span class="bl-pill">How it works</span><h2 id="how-title" class="display-6 fw-bold mt-3">Three steps from sign-up to saving lives</h2></div>
        <ol class="row g-4 list-unstyled mb-0 bl-steps bl-reveal">
          @foreach ([['ph-user-plus', 'Register', 'Create an account and complete a quick donor card.'], ['ph-calendar-check', 'Find a drive', 'Pick a drive near you, or answer a blood request.'], ['ph-heart', 'Donate', "Give in about 10–15 minutes. You can give again every {$months} months."]] as $i => [$ic, $t, $d])
            <li class="col-md-4"><div class="bl-card p-4 h-100 text-center position-relative"><span class="bl-step-n">{{ $i + 1 }}</span><i class="ph {{ $ic }} bl-ico bl-ico--lg" aria-hidden="true"></i><h3 class="h5 fw-bold mt-3">{{ $t }}</h3><p class="text-secondary mb-0">{{ $d }}</p></div></li>
          @endforeach
        </ol>
      </div>
    </section>

    {{-- FEATURE ROWS --}}
    <section class="py-5" aria-labelledby="donors-title">
      <div class="container">
        <div class="row align-items-center g-5 mb-5 pb-lg-4">
          <div class="col-lg-5 bl-reveal">
            <span class="bl-pill">For donors</span>
            <h2 id="donors-title" class="display-6 fw-bold mt-3">Giving blood, made <span class="text-crimson">simple</span></h2>
            <p class="text-secondary">Everything a donor needs, from your first sign-up to every donation after it.</p>
            <ul class="list-unstyled bl-rows">
              @foreach ([['ph-identification-card', 'A donor card with your blood type'], ['ph-calendar-check', 'Drive sign-up and QR check-in'], ['ph-clock-counter-clockwise', 'Donation history and next eligible date'], ['ph-megaphone', 'Blood requests for people you care about']] as [$ic, $tx])
                <li class="d-flex align-items-center gap-3"><i class="ph {{ $ic }} bl-ico" aria-hidden="true"></i><span class="flex-grow-1">{{ $tx }}</span></li>
              @endforeach
            </ul>
            <a href="{{ route('register') }}" class="btn btn-crimson">Create a donor account</a>
          </div>
          <div class="col-lg-7 bl-reveal"><div class="bl-photo rounded-5">
            <img class="bl-photo__img" src="{{ asset('imgs/lets-give-blood-together.webp') }}" alt="Two donors smiling and holding hands while they give blood" width="612" height="395" loading="lazy" decoding="async">
            <div class="bl-glass rounded-4 p-3 bl-float bl-float--a" aria-hidden="true"><div class="d-flex align-items-center gap-2"><span class="badge rounded-pill bl-chip">O+</span><strong>Donor card</strong></div><div class="small text-secondary mt-2">You can donate now</div><div class="bl-fake-btn mt-2">Find a drive</div></div>
            <div class="bl-glass rounded-4 p-3 bl-float bl-float--c d-none d-md-block" aria-hidden="true"><div class="small text-secondary">Next step</div><strong>Sign up for a drive</strong></div>
          </div></div>
        </div>

        <div class="row align-items-center g-5 flex-lg-row-reverse">
          <div class="col-lg-5 bl-reveal">
            <span class="bl-pill">For blood banks</span>
            <h2 class="display-6 fw-bold mt-3">Stock and drives in <span class="text-crimson">one place</span></h2>
            <p class="text-secondary">Know what’s on the shelf, what’s about to expire, and who to call.</p>
            <ul class="list-unstyled bl-rows">
              @foreach ([['ph-drop', 'Stock by blood type, with every movement recorded'], ['ph-hourglass-medium', 'Alerts for low stock and units expiring soon'], ['ph-phone-call', 'Donor calls to matching donors nearby'], ['ph-qr-code', 'Drives with QR check-in and reports']] as [$ic, $tx])
                <li class="d-flex align-items-center gap-3"><i class="ph {{ $ic }} bl-ico" aria-hidden="true"></i><span class="flex-grow-1">{{ $tx }}</span></li>
              @endforeach
            </ul>
            <a href="{{ $orgRoute }}" class="btn btn-crimson">Register your organization</a>
          </div>
          <div class="col-lg-7 bl-reveal"><div class="bl-photo rounded-5">
            <img class="bl-photo__img" src="{{ asset('imgs/depositphotos_74090765-stock-photo-blood-donation-performed-outdoor.webp') }}" alt="A donor squeezing a red stress ball while giving blood" width="600" height="400" loading="lazy" decoding="async">
            <div class="bl-glass rounded-4 p-3 bl-float bl-float--b" aria-hidden="true"><span class="small text-secondary">Units in stock</span><div class="bl-num">{{ number_format($totalUnits) }}</div></div>
            <div class="bl-glass rounded-4 p-3 bl-float bl-float--d d-none d-md-block" aria-hidden="true"><span class="badge rounded-pill bl-status bl-status--warn">Low</span> <strong>{{ $shortest[0] ?? 'All types' }}</strong><div class="small text-secondary mt-1">{{ $shortest ? 'Ask donors to give' : 'Stable supply' }}</div></div>
          </div></div>
        </div>
        <p class="small text-secondary text-center mt-4 mb-0">Interface cards are illustrations. Totals are live from verified blood banks.</p>
      </div>
    </section>

    {{-- FEATURE GRID --}}
    <section class="py-5" aria-labelledby="features-title">
      <div class="container">
        <div class="text-center mb-5 bl-reveal"><span class="bl-pill">Features</span><h2 id="features-title" class="display-6 fw-bold mt-3">Powerful features for <span class="text-crimson">every donation</span></h2></div>
        <div class="row g-3 bl-reveal">
          @foreach ([['ph-shield-check', 'Verified blood banks', 'Only organizations approved by an administrator appear on BloodLink.', 'dark', 4], ['ph-bell-ringing', 'Low-stock and expiry alerts', 'Know when a type runs low or units are about to expire.', '', 4], ['ph-phone-call', 'Donor calls', 'Ask matching donors nearby for help, with a confirmation before anything is sent.', '', 4], ['ph-map-pin', 'Find drives near you', 'Browse drives on a map and sign up in a few taps.', '', 4], ['ph-qr-code', 'QR check-in', 'Check donors in quickly and record every donation.', '', 4], ['ph-clipboard-text', 'Audit trail', 'Administrators can review who did what, and when.', '', 4]] as [$ic, $t, $d, $v, $w])
            <div class="col-sm-6 col-lg-{{ $w }}"><div class="bl-card {{ $v ? 'bl-card--dark' : '' }} p-4 h-100"><i class="ph {{ $ic }} bl-ico {{ $v ? 'bl-ico--light' : '' }}" aria-hidden="true"></i><h3 class="h5 fw-bold mt-3">{{ $t }}</h3><p class="mb-0 {{ $v ? '' : 'text-secondary' }}">{{ $d }}</p></div></div>
          @endforeach
        </div>
      </div>
    </section>

    {{-- COMMUNITY --}}
    <section class="py-5" aria-labelledby="community-title">
      <div class="container text-center">
        <span class="bl-pill bl-pill--white bl-reveal">{{ number_format($stats['donors']) }} donors and counting</span>
        <h2 id="community-title" class="visually-hidden">Our community</h2>
        <div class="row g-0 align-items-center justify-content-center mt-4 mb-5 bl-reveal">
          <div class="col-4 col-lg-3 bl-stat"><div class="bl-num">{{ number_format($stats['donors']) }}</div><small class="text-secondary">Registered donors</small></div>
          <div class="col-4 col-lg-3"><div class="bl-stat bl-stat--hi"><div class="bl-num">{{ number_format($stats['unitsDonated']) }}</div><small>Units donated</small></div></div>
          <div class="col-4 col-lg-3 bl-stat"><div class="bl-num">{{ number_format($stats['drives']) }}</div><small class="text-secondary">Blood drives</small></div>
        </div>
        <div class="row g-3 text-start bl-reveal">
          @foreach ($stories as [$q, $n, $r])
            <div class="col-md-4"><figure class="bl-card p-4 h-100 mb-0"><i class="ph ph-quotes bl-ico" aria-hidden="true"></i><blockquote class="mt-3 mb-4">{{ $q }}</blockquote><figcaption class="d-flex align-items-center gap-3"><span class="bl-avatar">{{ substr($n, 7, 1) }}</span><span><strong class="d-block">{{ $n }}</strong><small class="text-secondary">{{ $r }}</small></span></figcaption></figure></div>
          @endforeach
        </div>
      </div>
    </section>

    {{-- FAQ --}}
    <section class="py-5" aria-labelledby="faq-title">
      <div class="container bl-narrow">
        <div class="text-center mb-4 bl-reveal"><span class="bl-pill">FAQ</span><h2 id="faq-title" class="display-6 fw-bold mt-3">Questions, answered</h2></div>
        <div class="accordion bl-faq bl-reveal" id="blFaq">
          @foreach ($faqs as $i => [$q, $a])
            <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button {{ $i ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $i }}" aria-expanded="{{ $i ? 'false' : 'true' }}" aria-controls="faq{{ $i }}">{{ $q }}</button></h3>
              <div id="faq{{ $i }}" class="accordion-collapse collapse {{ $i ? '' : 'show' }}" data-bs-parent="#blFaq"><div class="accordion-body text-secondary">{{ $a }}</div></div></div>
          @endforeach
        </div>
        <p class="text-center mt-4 mb-0"><a href="{{ route('faq') }}" class="bl-inline">See all questions</a></p>
      </div>
    </section>

    {{-- CTA --}}
    <section class="pb-5" aria-labelledby="cta-title">
      <div class="container">
        <div class="bl-cta rounded-5 text-center text-white p-4 p-md-5 position-relative bl-reveal">
          <span class="bl-cta__dot bl-cta__dot--l d-none d-md-flex" aria-hidden="true"><i class="ph ph-drop"></i></span>
          <span class="bl-cta__dot bl-cta__dot--r d-none d-md-flex" aria-hidden="true"><i class="ph ph-heart"></i></span>
          <h2 id="cta-title" class="display-6 fw-bold">Ready to give blood?</h2>
          <p class="mx-auto mb-4 bl-cta__text">Create an account in about two minutes and find a drive near you.</p>
          <div class="d-flex flex-wrap justify-content-center gap-3"><a href="{{ route('register') }}" class="btn btn-light bl-btn-light">Get started</a><a href="{{ route('find-drive') }}" class="btn bl-btn-ghost">Find a drive</a></div>
        </div>
      </div>
    </section>
  </div>

  <script>
    (function () {
      var els = document.querySelectorAll('.bl-reveal');
      if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { els.forEach(function (e) { e.classList.add('in'); }); return; }
      var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }); }, { threshold: 0.12 });
      els.forEach(function (e) { io.observe(e); });
    })();
  </script>
</x-layouts.site>
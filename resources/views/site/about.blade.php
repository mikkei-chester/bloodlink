<x-layouts.site>
  @push('styles')
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    {{-- ?v= is the file's save time: the service worker serves /css stale-while-revalidate, so without it a visitor's first visit after a change shows the old stylesheet --}}
    <link rel="stylesheet" href="{{ asset('css/about.css') }}?v={{ filemtime(public_path('css/about.css')) }}">
  @endpush

  @php
    $orgRoute = Route::has('auth.registerOrganization') ? route('auth.registerOrganization') : route('register');
    $months = config('blood.donation_interval_months');
    // The path of one bag, as BloodLink records it. Each stop says who does it.
    $journey = [
      ['Donor', 'Signs up for a drive', 'A member finds a drive near them and signs up. BloodLink reminds them the day before.'],
      ['Donor', 'Checks in and gives', 'Staff scan the donor’s QR code, the health check is done, and one bag is collected.'],
      ['Blood bank', 'The bag gets its number', 'Every bag is recorded on its own, with where it came from and the day it expires.'],
      ['Blood bank', 'Kept and watched', 'Stock is counted by blood type. Low stock and bags close to expiry raise an alert.'],
      ['Patient', 'Released to a patient', 'A family’s request is confirmed by the blood bank, and the bag is released to it.'],
    ];
    // Illustrations in the same chunky outlined style as the journey sprites: dark outline, flat fills, a soft shadow underneath
    // What each figure says when you hover over it (the same facts as the step text, in a few words)
    $says = ['Found a drive near me. Signing up!', 'Scan the code, and one bag is collected.', 'Bag 003. Logged with its expiry date.', 'Counting by type. I’ll flag low stock.', 'Released to the patient’s request.'];
    $principles = [
      ['Safety first', 'Blood banks check every donor. BloodLink never replaces that.', '<svg class="about-principle-art" viewBox="0 0 72 72" aria-hidden="true" focusable="false"><ellipse cx="36" cy="67" rx="17" ry="3" fill="#7E2624" opacity=".14"/><path d="M36 8 58 16v19c0 14-9.5 23-22 29C23.5 58 14 49 14 35V16Z" fill="#6FA3D4"/><path d="M36 8 14 16v19c0 14 9.500 23 22 29Z" fill="#92BEE6"/><path d="M36 8 58 16v19c0 14-9.5 23-22 29C23.5 58 14 49 14 35V16Z" fill="none" stroke="#2B1B1A" stroke-width="2.5" stroke-linejoin="round"/><path d="m25 37 8 8 14-16" fill="none" stroke="#2B1B1A" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/><path d="m25 37 8 8 14-16" fill="none" stroke="#fff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/></svg>'],
      ['Every bag traced', 'Each bag has its own number, from donor to patient.', '<svg class="about-principle-art" viewBox="0 0 72 72" aria-hidden="true" focusable="false"><ellipse cx="36" cy="67" rx="17" ry="3" fill="#7E2624" opacity=".14"/><path d="M42 13c11-3 17 2 16 14v14" fill="none" stroke="#2B1B1A" stroke-width="6.5" stroke-linecap="round"/><path d="M42 13c11-3 17 2 16 14v14" fill="none" stroke="#D9534F" stroke-width="3" stroke-linecap="round"/><rect x="30" y="8" width="12" height="11" rx="3" fill="#E9ECF2" stroke="#2B1B1A" stroke-width="2.5"/><rect x="19" y="17" width="34" height="46" rx="9" fill="#C94A44" stroke="#2B1B1A" stroke-width="2.5"/><path d="M25 26v20" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".35"/><rect x="25" y="36" width="22" height="14" rx="3" fill="#fff" stroke="#2B1B1A" stroke-width="2"/><text x="36" y="46.5" text-anchor="middle" font-size="9.5" font-weight="800" fill="#2B1B1A" font-family="ui-sans-serif,system-ui,sans-serif">003</text></svg>'],
      ['Private by default', 'Blood banks never see your email or phone number.', '<svg class="about-principle-art" viewBox="0 0 72 72" aria-hidden="true" focusable="false"><ellipse cx="36" cy="67" rx="17" ry="3" fill="#7E2624" opacity=".14"/><path d="M24 33V26a12 12 0 0 1 24 0v7" fill="none" stroke="#2B1B1A" stroke-width="10" stroke-linecap="round"/><path d="M24 33V26a12 12 0 0 1 24 0v7" fill="none" stroke="#C7D0DA" stroke-width="5" stroke-linecap="round"/><rect x="15" y="31" width="42" height="31" rx="8" fill="#F3C25B" stroke="#2B1B1A" stroke-width="2.5"/><path d="M21 40v14" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".45"/><circle cx="36" cy="43.5" r="4.5" fill="#2B1B1A"/><rect x="34" y="45" width="4" height="9" rx="2" fill="#2B1B1A"/></svg>'],
      ['Verified partners', 'Only organizations an administrator has approved.', '<svg class="about-principle-art" viewBox="0 0 72 72" aria-hidden="true" focusable="false"><ellipse cx="36" cy="69" rx="17" ry="2.5" fill="#7E2624" opacity=".14"/><path d="m27 46-6 19 9-5 5 7 4-21Z" fill="#C94A44" stroke="#2B1B1A" stroke-width="2.5" stroke-linejoin="round"/><path d="m45 46 6 19-9-5-5 7-4-21Z" fill="#E36B64" stroke="#2B1B1A" stroke-width="2.5" stroke-linejoin="round"/><circle cx="36" cy="30" r="21" fill="#6DBE98" stroke="#2B1B1A" stroke-width="2.5"/><circle cx="36" cy="30" r="14.5" fill="#8ED3B0" stroke="#2B1B1A" stroke-width="2"/><path d="m28.5 30.5 5.5 5.5 10-11" fill="none" stroke="#2B1B1A" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/><path d="m28.5 30.5 5.5 5.5 10-11" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>'],
    ];
    // The first four lines of the drive page's eligibility list (resources/views/member/drives/show.blade.php), so the panel shows what a donor really sees
    $eligibility = ['Weigh at least 50 kg (110 lbs)', 'Feeling well and in good health', 'No tattoo or piercing in the last 12 months', 'Had a full meal within the last 4 hours'];
    $shelfLife = config('blood.shelf_life_days');
    // A drawn tick for the checklist (the same shapes as the stamp on the tabs)
    $tick = '<svg class="about-tick" viewBox="0 0 22 22" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="11"/><path d="m6.5 11.5 3 3 6-6.5"/></svg>';
    $heroLead = 'BloodLink connects donors, patients and verified blood banks, so the right blood reaches the right patient in time. It started in Davao, with a team that saw how hard it was to find a donor in an emergency.';
    $team = [['Mike Chester Dumail', 'Founder & CEO'], ['Jeric Semillano', 'Medical Director'], ['Shaniah Tiffany Painaga', 'Head of Partnerships'], ['Zhea Confesor', 'Donor Experience Lead']];
    $initials = fn ($name) => collect(explode(' ', $name))->filter()->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
  @endphp

  <main id="main" class="bl-landing about-page" tabindex="-1">
    {{-- Hero: the statement on the left, a short text on the right --}}
    <section class="about-hero" aria-labelledby="about-title">
      <img class="about-hero-photo" src="{{ asset('imgs/about-hero.jpg') }}" alt="Two open hands holding a light blue ribbon with a red blood drop" width="2400" height="1384" fetchpriority="high">
      <div class="container-xl about-hero-inner">
        <div class="about-hero-copy">
          <h1 id="about-title">Blood can’t be made. It can only be given.</h1>
          <p class="about-lead">{{ $heroLead }}</p>
        </div>
      </div>

      {{-- Numbered row along the foot of the hero: what the BloodLink team holds to (plain text, hover effect only) --}}
      <nav class="container-xl about-tabs" aria-label="What the BloodLink team values">
        <ul>
          @foreach (['Safety first', 'Every bag traced', 'Private by default', 'Verified partners'] as $i => $value)
            <li class="about-tab"><span class="about-tab-idx">{{ sprintf('%02d', $i + 1) }}.</span>{{ $value }}</li>
          @endforeach
        </ul>
      </nav>
    </section>

    {{-- Story --}}
    <section class="about-story section-space" aria-labelledby="story-title">
      <div class="container-xl">
        <div class="about-story-grid">
          <figure class="about-photo">
            <img src="{{ asset('imgs/lets-give-blood-together.webp') }}" alt="Two donors smiling and holding hands while giving blood" width="612" height="395" loading="lazy" decoding="async">
            <figcaption>None of it works without the people who show up.</figcaption>
          </figure>
          <div class="about-story-copy">
            <h2 class="section-title" id="story-title">Why we built BloodLink</h2>
            <p>When a patient needs blood, the hard part is rarely willingness. It is knowing who has the right type, where it is, and who can give in time. Families make call after call, blood banks keep lists by hand, and donors who want to help don’t know when they are needed.</p>
            <p>We built BloodLink to put those pieces in one place. Blood banks see what is running low and can ask matching donors in their city. Donors see drives near them and know when they can give again. Families can follow their request from the moment it is sent.</p>
            <ul class="about-facts">
              <li><strong>Started in Davao</strong> by a small team frustrated by how hard it was to find donors in an emergency.</li>
              <li><strong>Shaped with blood banks</strong> that use it for stock, drives and requests every day.</li>
              <li><strong>Built for donors first:</strong> a quick sign-up, a clear next step, and a reminder every {{ $months }} months.</li>
            </ul>
          </div>
        </div>
      </div>
    </section>

    {{-- The journey of one bag: the page's one bold moment --}}
    <section id="journey" class="about-journey" aria-labelledby="journey-title">
      <div class="container-xl">
        <div class="about-journey-head on-dark">
          <h2 id="journey-title">The journey of one bag</h2>
          <p>From the moment someone signs up to the moment a patient receives it, BloodLink records each step.</p>
        </div>
        <ol class="about-path" data-path>
          @foreach ($journey as $i => [$who, $title, $text])
            <li class="about-stop">
              <figure class="about-scene"><img src="{{ asset('imgs/journey/step-'.($i + 1).'.png') }}" alt="" width="{{ [302, 410, 360, 395, 324][$i] }}" height="340" loading="lazy" decoding="async"><span class="about-say" aria-hidden="true">{{ $says[$i] }}</span></figure>
              <div class="about-stop-rail" aria-hidden="true"><span class="about-stop-dot">{{ $i + 1 }}</span></div>
              <span class="about-who about-who-{{ Str::slug($who) }}">{{ $who }}</span>
              <h3>{{ $title }}</h3>
              <p>{{ $text }}</p>
            </li>
          @endforeach
        </ol>
      </div>
    </section>

    {{-- Principles: one blood-bag unit label. The tear-off stub holds the four promises as tabs; the label shows the part of the app that keeps the one you pick. Without JavaScript every panel is shown, one after another. The people, bag number and dates are examples. --}}
    <section class="section-space section-white" aria-labelledby="principles-title">
      <div class="container-xl">
        <div class="about-values-head js-reveal">
          <h2 class="section-title about-principles-title" id="principles-title">What we hold ourselves to</h2>
          <p>Pick one promise and see the part of BloodLink that keeps it.</p>
        </div>

        <div class="about-label js-reveal" data-proof>
          <div class="about-label-head">
            <span class="about-label-brand"><x-brand-mark size="22" /> BloodLink</span>
            <span class="about-label-unit">BL-7-{{ now()->toDisplay()->format('Y') }}-000003</span>
          </div>

          <div class="about-label-stub" role="tablist" aria-label="Our four promises">
            @foreach ($principles as $i => [$title, $text, $icon])
              <button class="about-proof-tab" type="button" role="tab" id="proof-tab-{{ $i + 1 }}" aria-controls="proof-panel-{{ $i + 1 }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" @if ($i > 0) tabindex="-1" @endif>
                <span class="about-principle-icon">{!! $icon !!}</span>
                <span class="about-proof-name"><strong>{{ $title }}</strong><span class="about-proof-text">{{ $text }}</span></span>
                <svg class="about-stamp" viewBox="0 0 26 26" aria-hidden="true" focusable="false"><circle cx="13" cy="13" r="11"/><path d="m8 13.5 3.5 3.5 7-8"/></svg>
              </button>
            @endforeach
          </div>

          <div class="about-label-main">
            <div class="about-proof-panel" role="tabpanel" id="proof-panel-1" aria-labelledby="proof-tab-1">
              <p class="about-proof-caption">What a donor sees on a drive page</p>
              <ul class="about-rows">
                @foreach ($eligibility as $item)
                  <li>{!! $tick !!}{{ $item }}</li>
                @endforeach
              </ul>
              <p class="about-staffrow">Health check by blood bank staff, at the drive</p>
              <p class="about-proof-note"><b>The guide helps you decide.</b> The decision is made by the people at the drive. BloodLink never replaces that check.</p>
            </div>

            <div class="about-proof-panel" role="tabpanel" id="proof-panel-2" aria-labelledby="proof-tab-2">
              <p class="about-proof-caption">The trail of the bag on this label <span class="about-example">Example</span></p>
              <p class="about-printed"><span>Type O+</span><span>{{ config('blood.bag_volume_ml') }} mL</span><span>Expires {{ $shelfLife }} days after collection</span></p>
              <ol class="about-trace">
                <li><span class="about-trace-dot" aria-hidden="true"></span><div><strong>Received</strong><small>Drive donation, one bag, with the day it was collected</small></div></li>
                <li><span class="about-trace-dot" aria-hidden="true"></span><div><strong>In stock</strong><small>Counted with the other bags of its blood type</small></div></li>
                <li><span class="about-trace-dot" aria-hidden="true"></span><div><strong>Issued</strong><small>To a confirmed request, the bag closest to expiry first</small></div></li>
              </ol>
              <p class="about-proof-note"><b>Every change writes a record.</b> A blood bank can look a bag up by its number, or see every bag one donor gave and where each went.</p>
            </div>

            <div class="about-proof-panel" role="tabpanel" id="proof-panel-3" aria-labelledby="proof-tab-3">
              <p class="about-proof-caption">A donor, as a blood bank sees them <span class="about-example">Example</span></p>
              <div class="about-person-row">
                <span class="about-avatar" aria-hidden="true">MR</span>
                <div><strong>Maria R.</strong><small>Davao City</small></div>
                <span class="about-chip-ok">Donor card</span>
              </div>
              <dl class="about-fields">
                <div><dt>Email</dt><dd><span class="about-redact" aria-hidden="true"></span> Not shown to blood banks</dd></div>
                <div><dt>Phone</dt><dd><span class="about-redact" aria-hidden="true"></span> Not shown to blood banks</dd></div>
              </dl>
              <p class="about-proof-note"><b>BloodLink sends every message to donors.</b> A blood bank asks, and BloodLink delivers. It only sees a name, a city and a donor card.</p>
            </div>

            <div class="about-proof-panel" role="tabpanel" id="proof-panel-4" aria-labelledby="proof-tab-4">
              <p class="about-proof-caption">An organization's application <span class="about-example">Example</span></p>
              <p class="about-steps"><span class="about-pill is-done">Applied</span><i aria-hidden="true">→</i><span class="about-pill is-done">Document reviewed</span><i aria-hidden="true">→</i><span class="about-pill is-done">Approved by an administrator</span></p>
              <p class="about-steps"><span class="about-pill">An approved organization can later be suspended. It is shown the reason.</span></p>
              <p class="about-proof-note"><b>Until it is approved,</b> an organization cannot open its pages, post a drive or answer a request.</p>
            </div>
          </div>

          <div class="about-label-foot">
            <span>Example label. Bag numbers look like BL-organization-year-sequence.</span>
            <span class="about-barcode" aria-hidden="true"></span>
          </div>
        </div>
      </div>
    </section>

    {{-- Team --}}
    <section class="section-space about-team" aria-labelledby="team-title">
      <div class="container-xl">
        <div class="about-team-head">
          <h2 class="section-title" id="team-title">The people behind BloodLink</h2>
          <p class="section-copy">BloodLink supports UN Sustainable Development Goal 3: good health and well-being for everyone.</p>
        </div>
        <ul class="about-people">
          @foreach ($team as $i => [$name, $role])
            <li class="about-person about-person-{{ $i + 1 }}">
              <span class="about-person-pin" aria-hidden="true"></span>
              <span class="about-person-meta" aria-hidden="true"><span>BLOODLINK TEAM</span><span>#{{ sprintf('%02d', $i + 1) }}</span></span>
              <span class="about-person-mark" aria-hidden="true">{{ $initials($name) }}</span>
              <strong>{{ $name }}</strong>
              <span class="about-person-role">{{ $role }}</span>
              <span class="about-person-foot" aria-hidden="true"><i></i></span>
            </li>
          @endforeach
        </ul>
      </div>
    </section>

    @include('site.partials.closing', [
      'title' => 'Want to join the mission?',
      'text' => "Become a donor and give every {$months} months, or bring your hospital or blood bank onto BloodLink.",
      'steps' => [],
      'primary' => [route('register'), 'Become a donor'],
      'secondary' => [$orgRoute, 'Register a blood bank'],
    ])
  </main>

  @push('scripts')
    <script src="{{ asset('js/site.js') }}"></script>
    <script src="{{ asset('js/about.js') }}"></script>
  @endpush
</x-layouts.site>

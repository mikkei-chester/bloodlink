<x-layouts.site>
  @push('styles')
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('css/about.css') }}">
  @endpush

  @php
    $orgRoute = Route::has('auth.registerOrganization') ? route('auth.registerOrganization') : route('register');
    $months = config('blood.donation_interval_months');
    $numbers = [
      [$stats['organizations'], $stats['organizations'] === 1 ? 'verified blood bank' : 'verified blood banks', 'Each one approved by an administrator'],
      [$stats['donors'], $stats['donors'] === 1 ? 'registered donor' : 'registered donors', 'With a BloodLink donor card'],
      [$stats['drives'], $stats['drives'] === 1 ? 'blood drive' : 'blood drives', 'Posted by verified blood banks'],
      [$stats['cities'], $stats['cities'] === 1 ? 'city' : 'cities', 'With a verified blood bank'],
    ];
    // The path of one bag, as BloodLink records it. Each stop says who does it.
    $journey = [
      ['Donor', 'Signs up for a drive', 'A member finds a drive near them and signs up. BloodLink reminds them the day before.'],
      ['Donor', 'Checks in and gives', 'Staff scan the donor’s QR code, the health check is done, and one bag is collected.'],
      ['Blood bank', 'The bag gets its number', 'Every bag is recorded on its own, with where it came from and the day it expires.'],
      ['Blood bank', 'Kept and watched', 'Stock is counted by blood type. Low stock and bags close to expiry raise an alert.'],
      ['Patient', 'Released to a patient', 'A family’s request is confirmed by the blood bank, and the bag is released to it.'],
    ];
    $principles = [
      ['Safety first', 'Blood banks screen every donor on the day and make the final call. BloodLink never replaces that check.'],
      ['Every bag accounted for', 'Each bag has its own number, and every intake, release and discard is recorded, so it can be traced both ways.'],
      ['Privacy by default', 'Blood banks never see a member’s email or phone number, and donors never see who asked for blood. BloodLink sends every message.'],
      ['Verified partners only', 'An organization appears on BloodLink only after an administrator has checked its documents.'],
    ];
    $team = [['Mike Chester Dumail', 'Founder & CEO'], ['Jeric Semillano', 'Medical Director'], ['Shaniah Tiffany Painaga', 'Head of Partnerships'], ['Zhea Confesor', 'Donor Experience Lead']];
    $initials = fn ($name) => collect(explode(' ', $name))->filter()->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
  @endphp

  <main id="main" class="bl-landing about-page" tabindex="-1">
    {{-- Hero: the statement on the left, live numbers on the right --}}
    <section class="about-hero" aria-labelledby="about-title">
      <div class="container-xl">
        <div class="about-hero-grid">
          <div class="about-hero-copy">
            <h1 id="about-title">Blood can’t be made. It can only be given.</h1>
            <p class="about-lead">BloodLink connects donors, patients and verified blood banks, so the right blood reaches the right patient in time. It started in Davao, with a team that saw how hard it was to find a donor in an emergency.</p>
            <div class="about-actions">
              <a class="btn btn-brand" href="{{ route('register') }}">Become a donor</a>
              <a class="btn btn-soft" href="#journey">See how it works</a>
            </div>
          </div>

          <aside class="about-numbers" aria-labelledby="numbers-title">
            <h2 id="numbers-title" class="about-numbers-title">BloodLink today</h2>
            <dl>
              @foreach ($numbers as [$value, $label, $note])
                <div class="about-number">
                  <dt><strong data-count="{{ $value }}">{{ number_format($value) }}</strong> {{ $label }}</dt>
                  <dd>{{ $note }}</dd>
                </div>
              @endforeach
            </dl>
            <p class="about-numbers-foot">Counted live from the platform.</p>
          </aside>
        </div>
      </div>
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
              <figure class="about-scene"><img src="{{ asset('imgs/journey/step-'.($i + 1).'.png') }}" alt="" width="{{ [302, 410, 360, 395, 324][$i] }}" height="340" loading="lazy" decoding="async"></figure>
              <div class="about-stop-rail" aria-hidden="true"><span class="about-stop-dot">{{ $i + 1 }}</span></div>
              <span class="about-who about-who-{{ Str::slug($who) }}">{{ $who }}</span>
              <h3>{{ $title }}</h3>
              <p>{{ $text }}</p>
            </li>
          @endforeach
        </ol>
      </div>
    </section>

    {{-- Principles --}}
    <section class="section-space section-white" aria-labelledby="principles-title">
      <div class="container-xl">
        <div class="about-principles">
          <div class="about-principles-head">
            <h2 class="section-title" id="principles-title">What we hold ourselves to</h2>
            <p class="section-copy">Four rules the platform is built around, and what each one means in practice.</p>
          </div>
          <dl class="about-principle-list">
            @foreach ($principles as [$title, $text])
              <div class="about-principle">
                <dt>{{ $title }}</dt>
                <dd>{{ $text }}</dd>
              </div>
            @endforeach
          </dl>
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
              <span class="about-person-mark" aria-hidden="true">{{ $initials($name) }}</span>
              <strong>{{ $name }}</strong>
              <span>{{ $role }}</span>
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

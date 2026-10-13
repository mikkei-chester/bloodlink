@php
  $supportEmail = 'support@BLOODLINK.example'; // TODO: replace with your real support address
  $arrow = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>';

  // [key, title, svg icon markup, [[question, answer], ...]]
  $categories = [
    ['general', 'General', '<path d="M12 2C9 7 5 11.5 5 15.5A7 7 0 0 0 19 15.5C19 11.5 15 7 12 2Z"/>', [
      ['What is BloodLink?', 'BloodLink is a donation platform that connects generous blood donors with hospitals and patients in need — so donors feel prepared, patients get help faster, and clinics stay stocked.'],
      ['Is BloodLink free to use?', 'Yes. Creating an account, donating, and requesting blood are all completely free for donors, patients, and partner hospitals.'],
      ['Which areas does BloodLink currently cover?', 'We\'re actively growing our network of partner hospitals and donor centers. Sign up and set your location to see requests and drives near you.'],
      ['Which blood types are needed most?', 'All types are needed, but O− is the universal donor type and is often in short supply. The supply pulse on our home page shows which types are low right now.'],
    ]],
    ['donate', 'Donating Blood', '<path d="M4 14c0-4 3-6 3-6s3 2 3 6a3 3 0 0 1-6 0z"/><path d="M13 15h4a3 3 0 0 0 3-3v-2"/>', [
      ['Am I eligible to donate blood?', 'Most donors aged 17–65, weighing at least 50kg, in good general health, and carrying a valid ID are eligible. Your local clinic will confirm eligibility with a short screening on the day.'],
      ['How long does a donation take?', 'The donation itself takes about 10–15 minutes. With registration, a short screening, and recovery time, plan for around 45 minutes to an hour total.'],
      ['How often can I donate?', 'Whole blood donors can typically donate every 8–12 weeks, depending on local guidelines. Your donation history is tracked in your account so you always know when you\'re next eligible.'],
      ['Does donating hurt or have side effects?', 'Most donors feel a brief pinch and nothing else. Some experience mild light-headedness afterward — staying hydrated and resting for a few minutes after donating helps a lot.'],
      ['Can I donate if I take medication or recently got a tattoo?', 'Sometimes. It depends on the medication and how recent the tattoo is. Tell the screening staff on the day and they will advise you — they make the final call to keep you and patients safe.'],
    ]],
    ['request', 'Requesting Blood', '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 2v4M16 2v4M3 10h18"/>', [
      ['How do I post a blood request?', 'Log in, go to "Request Donation," and fill in the blood type, units needed, hospital, and urgency. Your request becomes visible to nearby donors immediately.'],
      ['How quickly will donors respond?', 'It depends on your blood type, location, and urgency. The blood bank you send the request to confirms its priority, and donors who see it on the open requests page can offer to help.'],
      ['Is my personal information kept private?', 'Donors only see what\'s needed to help — blood type, general location, and urgency. Full contact details are shared only once you and a donor agree to coordinate.'],
    ]],
    ['account', 'Account &amp; Safety', '<rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>', [
      ['How do I create an account?', 'Click "Sign up," enter your name, email, and a password, then verify your email. You can optionally add your blood type to get notified when it\'s urgently needed nearby.'],
      ['I forgot my password. What do I do?', 'On the login page, select "Forgot password?" and follow the emailed reset link to choose a new one.'],
      ['How is my medical and personal data protected?', 'Your information is encrypted and only shared with verified hospitals and donors involved in a donation you\'ve agreed to. You can review or delete your data from your profile at any time.'],
    ]],
  ];
  $total = collect($categories)->sum(fn ($c) => count($c[3]));
@endphp

<x-landingPage.navigationAndFooter>
  <!-- PAGE HEADER -->
  <section class="container pt-5 pb-4 mt-4 text-center">
    <p class="faq-category-label justify-content-center mb-2 reveal">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.5-3 4.5" stroke-linecap="round"/><circle cx="12" cy="17.5" r=".6" fill="currentColor" stroke="none"/></svg>
      Help Center
    </p>
    <h1 class="fw-bold display-6 mb-3 reveal">Frequently Asked Questions</h1>
    <p class="text-secondary mx-auto mb-4 reveal" style="max-width:560px;">
      Everything you need to know about donating, requesting blood, and managing your BloodLink account. Can't find your answer? Reach out and we'll help directly.
    </p>

    <!-- SEARCH -->
    <div class="faq-search mx-auto reveal" role="search">
      <svg class="faq-search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg>
      <input id="faqSearch" type="search" class="form-control" placeholder="Search {{ $total }} questions…" aria-label="Search frequently asked questions" autocomplete="off">
      <button id="faqClear" type="button" class="faq-search-clear" aria-label="Clear search" hidden>&times;</button>
    </div>
    <p id="faqStatus" class="small text-secondary mt-2 mb-0" aria-live="polite"></p>

    <!-- CATEGORY SHORTCUTS -->
    <nav class="d-flex flex-wrap justify-content-center gap-2 mt-4 reveal" aria-label="FAQ categories">
      @foreach ($categories as [$key, $title, $icon, $items])
        <a href="#faq-{{ $key }}" class="faq-chip">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">{!! $icon !!}</svg>
          {!! $title !!} <span class="faq-chip-count">{{ count($items) }}</span>
        </a>
      @endforeach
    </nav>
  </section>

  <!-- FAQ ACCORDIONS -->
  <section class="container pb-5 mb-4" style="max-width:820px;">

    @foreach ($categories as $c => [$key, $title, $icon, $items])
      <div class="faq-group {{ $loop->last ? '' : 'mb-5' }}" id="faq-{{ $key }}">
        <h2 class="faq-category-label mb-3 reveal">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">{!! $icon !!}</svg>
          {!! $title !!}
        </h2>
        <div class="accordion faq-accordion reveal" id="accordion-{{ $key }}">
          @foreach ($items as $i => [$q, $a])
            @php $id = $key.($i + 1); $open = $c === 0 && $i === 0; @endphp
            <div class="accordion-item faq-item">
              <h3 class="accordion-header">
                <button class="accordion-button {{ $open ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $id }}" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="{{ $id }}">{{ $q }}</button>
              </h3>
              <div id="{{ $id }}" class="accordion-collapse collapse {{ $open ? 'show' : '' }}" data-bs-parent="#accordion-{{ $key }}">
                <div class="accordion-body">{{ $a }}</div>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    @endforeach

    <!-- EMPTY STATE -->
    <div id="faqEmpty" class="faq-empty" hidden>
      <h2 class="h5 fw-bold mb-2">No questions match "<span id="faqTerm"></span>"</h2>
      <p class="text-secondary small mb-3">Try a shorter or different word, or browse by category.</p>
      <div class="d-flex gap-2 justify-content-center flex-wrap">
        <button type="button" id="faqReset" class="btn btn-outline-brand fw-bold btn-sm px-3">Clear search</button>
        <a href="mailto:{{ $supportEmail }}" class="btn btn-brand fw-bold btn-sm px-3">Ask our team</a>
      </div>
    </div>
  </section>

  <!-- STILL HAVE QUESTIONS CTA -->
  <section class="container pb-5 mb-3">
    <div class="bg-brand rounded-4 p-4 p-md-5 d-flex align-items-center justify-content-between flex-wrap gap-4 reveal content-card">
      <div class="d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:56px; height:56px; background:rgba(255,255,255,.25);">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M12 2C9 7 5 11.5 5 15.5A7 7 0 0 0 19 15.5C19 11.5 15 7 12 2Z" opacity=".9"/><path d="M12 8c-1.6 2.2-3 4.2-3 6a3 3 0 0 0 6 0c0-1.8-1.4-3.8-3-6Z" fill="#7a231d"/></svg>
        </div>
        <div>
          <h2 class="h4 fw-bold text-white mb-1">Still have questions?</h2>
          <p class="text-white-50 small mb-0">Reach out and our team will help you directly</p>
        </div>
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <a href="mailto:{{ $supportEmail }}" class="btn btn-outline-light fw-bold rounded-3 px-4 py-2">Contact us</a>
        <a href="{{ route('register') }}" class="btn btn-light fw-bold rounded-3 px-4 py-2 d-inline-flex align-items-center gap-2 text-brand">Become a donor {!! $arrow !!}</a>
      </div>
    </div>
  </section>

  <!-- BACK TO TOP -->
  <button id="backToTop" type="button" aria-label="Back to top">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="6 11 12 5 18 11"/></svg>
  </button>

  <script>
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Sticky nav shadow + back to top
    const nav = document.getElementById('mainNav');
    const backToTop = document.getElementById('backToTop');
    window.addEventListener('scroll', () => {
      if (nav) nav.classList.toggle('nav-scrolled', window.scrollY > 24);
      backToTop.classList.toggle('show', window.scrollY > 500);
    }, { passive: true });
    backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }));

    // Scroll-reveal (shared behavior with the landing page)
    const revealObserver = new IntersectionObserver((entries) => {
      entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in-view'); revealObserver.unobserve(e.target); } });
    }, { threshold: 0.15 });
    document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));

    // Live search
    const input = document.getElementById('faqSearch');
    const clearBtn = document.getElementById('faqClear');
    const status = document.getElementById('faqStatus');
    const empty = document.getElementById('faqEmpty');
    const groups = [...document.querySelectorAll('.faq-group')];
    const items = [...document.querySelectorAll('.faq-item')].map(el => ({ el, text: el.textContent.toLowerCase() }));

    function filterFaq() {
      const q = input.value.trim().toLowerCase();
      const words = q.split(/\s+/).filter(Boolean);
      let shown = 0;
      items.forEach(({ el, text }) => {
        const match = words.every(w => text.includes(w));
        el.hidden = !match;
        if (match) shown++;
      });
      groups.forEach(g => { g.hidden = !g.querySelector('.faq-item:not([hidden])'); });
      clearBtn.hidden = !q;
      empty.hidden = shown > 0;
      document.getElementById('faqTerm').textContent = input.value.trim();
      status.textContent = q ? `${shown} ${shown === 1 ? 'result' : 'results'} found` : '';
    }
    input.addEventListener('input', filterFaq);
    input.addEventListener('keydown', e => { if (e.key === 'Escape') { input.value = ''; filterFaq(); } });
    const reset = () => { input.value = ''; filterFaq(); input.focus(); };
    clearBtn.addEventListener('click', reset);
    document.getElementById('faqReset').addEventListener('click', reset);

    // Deep link: /faq#donate2 opens that question (runs once the layout's Bootstrap bundle has loaded)
    document.addEventListener('DOMContentLoaded', () => {
      const target = location.hash && document.querySelector(location.hash + '.accordion-collapse');
      if (target) {
        bootstrap.Collapse.getOrCreateInstance(target).show();
        target.closest('.faq-item').scrollIntoView({ block: 'center' });
      }
    });
  </script>
</x-landingPage.navigationAndFooter>
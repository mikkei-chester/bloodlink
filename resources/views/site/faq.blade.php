@php
  $supportEmail = 'support@BLOODLINK.example'; // TODO: replace with your real support address
  $arrow = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>';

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
      ['How often can I donate?', 'Whole blood donors in the Philippines can usually give every 3 months. BloodLink counts 3 months from your last recorded donation. Your donation history is tracked in your account so you always know when you\'re next eligible.'],
      ['Does donating hurt or have side effects?', 'Most donors feel a brief pinch and nothing else. Some experience mild light-headedness afterward — staying hydrated and resting for a few minutes after donating helps a lot.'],
      ['Can I donate if I take medication or recently got a tattoo?', 'Sometimes. It depends on the medication and how recent the tattoo is. Tell the screening staff on the day and they will advise you — they make the final call to keep you and patients safe.'],
    ]],
    ['request', 'Requesting Blood', '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 2v4M16 2v4M3 10h18"/>', [
      ['How do I post a blood request?', 'Log in, go to "Request Donation," and fill in the blood type, the number of bags needed, the date you need them by and the hospital, and attach the request from the doctor. The blood bank reviews it and sets its priority, and donors can see the need right away.'],
      ['How quickly will donors respond?', 'It depends on your blood type, location, and how soon the blood is needed. The blood bank you send the request to sets its priority, and donors who see it on the open requests page can offer to help.'],
      ['Is my personal information kept private?', 'Donors only see what\'s needed to help — blood type, general location, and the priority the blood bank set. Full contact details are shared only once you and a donor agree to coordinate.'],
    ]],
    ['account', 'Account &amp; Safety', '<rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>', [
      ['How do I create an account?', 'Click "Sign up," enter your name, email, and a password, then verify your email. You can optionally add your blood type to get notified when it\'s urgently needed nearby.'],
      ['I forgot my password. What do I do?', 'On the login page, select "Forgot password?" and follow the emailed reset link to choose a new one.'],
      ['How is my medical and personal data protected?', 'Your information is encrypted and only shared with verified hospitals and donors involved in a donation you\'ve agreed to. You can review or delete your data from your profile at any time.'],
    ]],
  ];
  $total = collect($categories)->sum(fn ($c) => count($c[3]));
@endphp

<x-layouts.site>
  <main class="faq-modern">
    <section class="faq-modern__hero" aria-labelledby="faqTitle">
      <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
          <div class="col-lg-7">
            <p class="faq-modern__eyebrow reveal">Your questions, answered.</p>
            <h1 id="faqTitle" class="faq-modern__title faq-modern__title--home reveal" data-split>Answers for every step of the<br><span class="text-brand">donation journey.</span></h1>
            <p class="faq-modern__lead reveal">Find clear answers about donating, requesting blood, and keeping your BloodLink account safe. Search the library or browse by topic.</p>
            <div class="faq-modern__search faq-search reveal" role="search">
              <svg class="faq-search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg>
              <input id="faqSearch" type="search" class="form-control" placeholder="Search {{ $total }} questions…" aria-label="Search frequently asked questions" autocomplete="off">
              <button id="faqClear" type="button" class="faq-search-clear" aria-label="Clear search" hidden>&times;</button>
            </div>
            <p id="faqStatus" class="faq-modern__status small mb-0" aria-live="polite"></p>
          </div>
          <div class="col-lg-5 d-none d-lg-block">
            <div class="faq-modern__hero-card faq-modern__hero-photo reveal" aria-hidden="true">
              <img src="{{ asset('imgs/lets-give-blood-together.webp') }}" alt="People coming together to support blood donation" width="900" height="700" loading="lazy">
              <div class="faq-modern__hero-photo-tint"></div>
              <div class="faq-modern__hero-orbit"></div>
              <span class="faq-modern__drop faq-modern__drop--one"></span><span class="faq-modern__drop faq-modern__drop--two"></span>
              <span class="faq-modern__hero-frame faq-modern__hero-frame--one"></span><span class="faq-modern__hero-frame faq-modern__hero-frame--two"></span>
              <div class="faq-modern__hero-photo-copy"><span class="faq-modern__hero-photo-kicker">BloodLink help center</span><strong>Need a quick answer?</strong><span>Start with a topic below.</span><div class="faq-modern__hero-lines"><i></i><i></i><i></i></div></div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="faq-modern__workspace container" aria-label="Frequently asked questions">
      <div class="row g-4 g-xl-5 align-items-start">
        <aside class="col-lg-3 faq-modern__sidebar">
          <div class="faq-modern__sidebar-inner">
            <p class="faq-modern__side-label">Browse topics</p>
            <nav class="faq-modern__categories" aria-label="FAQ categories">
              @foreach ($categories as [$key, $title, $icon, $items])
                <a href="#faq-{{ $key }}" class="faq-modern__category">
                  <span class="faq-modern__category-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">{!! $icon !!}</svg></span>
                  <span class="faq-modern__category-copy"><strong>{!! $title !!}</strong><small>{{ count($items) }} {{ count($items) === 1 ? 'question' : 'questions' }}</small></span><span class="faq-modern__category-arrow">↗</span>
                </a>
              @endforeach
            </nav>
            <div class="faq-modern__help-card"><span class="faq-modern__help-kicker">Still unsure?</span><strong>Ask our team directly.</strong><a href="mailto:{{ $supportEmail }}">Contact support <span aria-hidden="true">↗</span></a></div>
          </div>
        </aside>

        <div class="col-lg-9">
          <div class="faq-modern__list-head reveal"><div><p class="faq-modern__side-label mb-1">Knowledge base</p><h2 class="faq-modern__list-title">Common questions, clearly answered.</h2></div><span class="faq-modern__count">{{ $total }} answers</span></div>
          @foreach ($categories as $c => [$key, $title, $icon, $items])
            <section class="faq-group faq-modern__group {{ $loop->last ? '' : 'mb-4' }}" id="faq-{{ $key }}">
              <h3 class="faq-modern__group-title reveal"><span class="faq-modern__group-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">{!! $icon !!}</svg></span>{!! $title !!}<span class="faq-modern__group-rule"></span></h3>
              <div class="accordion faq-accordion faq-modern__accordion reveal" id="accordion-{{ $key }}">
                @foreach ($items as $i => [$q, $a])
                  @php $id = $key.($i + 1); $open = $c === 0 && $i === 0; @endphp
                  <div class="accordion-item faq-item faq-modern__item">
                    <h4 class="accordion-header"><button class="accordion-button {{ $open ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $id }}" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="{{ $id }}"><span class="faq-modern__question-index">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span><span>{{ $q }}</span></button></h4>
                    <div id="{{ $id }}" class="accordion-collapse collapse {{ $open ? 'show' : '' }}" data-bs-parent="#accordion-{{ $key }}"><div class="accordion-body">{{ $a }}</div></div>
                  </div>
                @endforeach
              </div>
            </section>
          @endforeach
          <div id="faqEmpty" class="faq-empty faq-modern__empty" hidden><h2 class="h5 fw-bold mb-2">No questions match “<span id="faqTerm"></span>”</h2><p class="text-secondary small mb-3">Try another keyword or browse one of the topics.</p><div class="d-flex gap-2 justify-content-center flex-wrap"><button type="button" id="faqReset" class="btn btn-outline-brand fw-bold btn-sm px-3">Clear search</button><a href="mailto:{{ $supportEmail }}" class="btn btn-brand fw-bold btn-sm px-3">Ask our team</a></div></div>
        </div>
      </div>
    </section>

    <section class="container faq-modern__cta-wrap pb-5"><div class="faq-modern__cta reveal"><div class="faq-modern__cta-copy"><div class="faq-modern__cta-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 2C9 7 5 11.5 5 15.5A7 7 0 0 0 19 15.5C19 11.5 15 7 12 2Z"/></svg></div><div><p class="faq-modern__side-label">Need a human?</p><h2 class="h4 fw-bold text-white mb-1">Still have questions?</h2><p class="text-white-50 small mb-0">Our team is happy to help you find the right next step.</p></div></div><div class="d-flex gap-2 flex-wrap"><a href="mailto:{{ $supportEmail }}" class="btn btn-outline-light fw-bold rounded-3 px-4 py-2">Contact us</a><a href="{{ route('register') }}" class="btn btn-light fw-bold rounded-3 px-4 py-2 d-inline-flex align-items-center gap-2 text-brand">Become a donor {!! $arrow !!}</a></div></div></section>
  </main>

  <button id="backToTop" type="button" aria-label="Back to top"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="6 11 12 5 18 11"/></svg></button>

  <script nonce="{{ Vite::cspNonce() }}">
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const nav = document.getElementById('mainNav');
    const backToTop = document.getElementById('backToTop');
    window.addEventListener('scroll', () => { if (nav) nav.classList.toggle('nav-scrolled', window.scrollY > 24); backToTop.classList.toggle('show', window.scrollY > 500); }, { passive: true });
    backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }));
    const revealObserver = new IntersectionObserver(entries => entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in-view'); revealObserver.unobserve(e.target); } }), { threshold: .15 });
    document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));

    const input = document.getElementById('faqSearch');
    const clearBtn = document.getElementById('faqClear');
    const status = document.getElementById('faqStatus');
    const empty = document.getElementById('faqEmpty');
    const groups = [...document.querySelectorAll('.faq-group')];
    const items = [...document.querySelectorAll('.faq-item')].map(el => ({ el, text: el.textContent.toLowerCase() }));
    function filterFaq() {
      const q = input.value.trim().toLowerCase(); const words = q.split(/\s+/).filter(Boolean); let shown = 0;
      items.forEach(({ el, text }) => { const match = words.every(w => text.includes(w)); el.hidden = !match; if (match) shown++; });
      groups.forEach(g => { g.hidden = !g.querySelector('.faq-item:not([hidden])'); });
      clearBtn.hidden = !q; empty.hidden = shown > 0; document.getElementById('faqTerm').textContent = input.value.trim(); status.textContent = q ? `${shown} ${shown === 1 ? 'result' : 'results'} found` : '';
    }
    input.addEventListener('input', filterFaq); input.addEventListener('keydown', e => { if (e.key === 'Escape') { input.value = ''; filterFaq(); } });
    const reset = () => { input.value = ''; filterFaq(); input.focus(); }; clearBtn.addEventListener('click', reset); document.getElementById('faqReset').addEventListener('click', reset);
    document.addEventListener('DOMContentLoaded', () => { const target = location.hash && document.querySelector(location.hash + '.accordion-collapse'); if (target) { bootstrap.Collapse.getOrCreateInstance(target).show(); target.closest('.faq-item').scrollIntoView({ block: 'center' }); } });
  </script>
  <script nonce="{{ Vite::cspNonce() }}">
    // Motion polish: stagger sibling reveals + word-by-word titles
    (() => {
      document.querySelectorAll('.row, .about-original__story-content, .faq-modern__hero .col-lg-7').forEach(group => {
        [...group.children].filter(c => c.classList.contains('reveal'))
          .forEach((c, i) => c.style.setProperty('--fd-delay', Math.min(i, 5) * 100 + 'ms'));
      });
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      document.querySelectorAll('[data-split]').forEach(el => {
        let w = 0;
        el.setAttribute('aria-label', el.textContent.replace(/\s+/g, ' ').trim());
        const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT), nodes = [];
        while (walker.nextNode()) nodes.push(walker.currentNode);
        nodes.forEach(n => {
          if (!n.textContent.trim()) return;
          const frag = document.createDocumentFragment();
          n.textContent.split(/(\s+)/).forEach(part => {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.append(' '); return; }
            const s = document.createElement('span');
            s.className = 'fd-word'; s.setAttribute('aria-hidden', 'true');
            s.style.setProperty('--w', w++); s.textContent = part; frag.append(s);
          });
          n.replaceWith(frag);
        });
      });
    })();
  </script>
</x-layouts.site>
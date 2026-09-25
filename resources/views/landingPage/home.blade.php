<x-landingPage.navigationAndFooter>
 <!-- HERO -->
  <section class="container py-5 my-4">
    <div class="row align-items-center g-5">
      <div class="col-md-6 text-center text-md-start">
        <h1 class="display-4 fw-bold mb-0">Donate Blood</h1>
        <h1 class="display-4 fw-bold text-brand mb-4">Save lives.</h1>
        <p class="text-secondary mb-4 col-11 col-md-9 mx-auto mx-md-0">
          LifeLink connects generous donors with hospitals in need. Your donation can bring hope and healing to those who need it most.
        </p>
        <div class="d-flex gap-3 justify-content-center justify-content-md-start flex-wrap">
          <a href="{{ route('register') }}" class="btn btn-brand fw-bold px-4 py-3 rounded-3">Become a Donor</a>
          <a href="#why-donate" class="btn btn-outline-brand fw-bold px-4 py-3 rounded-3 d-inline-flex align-items-center gap-2">
            Learn more
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
          </a>
        </div>
      </div>

      <div class="col-md-6 d-flex justify-content-center">
        <div class="medallion rounded-circle overflow-hidden">
          <img src="{{ asset('imgs/hero pic.webp') }}" alt="Blood donor photo" class="w-100 h-100" style="object-fit: cover;">
        </div>
      </div>
    </div>
  </section>

  

  <!-- STATS -->
  <section id="stats" class="bg-brand py-5">
    <div class="container">
      <div class="row text-center text-white">
        <div class="col-6 col-md-3 hero-stat-col py-3 py-md-0">
          <h2 class="fw-bold hero-stat-number" data-count="25000">0+</h2>
          <p class="text-white-50 small mb-0">Units of Blood Donated</p>
        </div>
        <div class="col-6 col-md-3 hero-stat-col py-3 py-md-0">
          <h2 class="fw-bold hero-stat-number" data-count="15000">0+</h2>
          <p class="text-white-50 small mb-0">Units of Blood Donated</p>
        </div>
        <div class="col-6 col-md-3 hero-stat-col py-3 py-md-0">
          <h2 class="fw-bold hero-stat-number" data-count="120">0+</h2>
          <p class="text-white-50 small mb-0">Units of Blood Donated</p>
        </div>
        <div class="col-6 col-md-3 hero-stat-col py-3 py-md-0">
          <h2 class="fw-bold hero-stat-number" data-count="1000">0+</h2>
          <p class="text-white-50 small mb-0">Units of Blood Donated</p>
        </div>
      </div>
    </div>
  </section>

  <!-- JOIN THE MOVEMENT -->
  <section id="movement" class="container py-5 my-4">
    <div class="text-center mx-auto mb-5 reveal" style="max-width:640px;">
      <h2 class="fw-bold display-6 mb-3">Join the Movement</h2>
      <p class="text-secondary mb-0">
        Together, we build stronger communities. Be part of the mission — give blood, share life, and inspire others to do the same.
      </p>
    </div>

    <div class="row g-4">
      <!-- Give Blood -->
      <div class="col-md-4 reveal">
        <div class="movement-card rounded-4">
          <div class="img-placeholder has-photo position-absolute top-0 start-0 w-100 h-100">
            <img src="{{ asset('imgs/portrait-smiling-young-man-giving-260nw-2159253047.jpg') }}" alt="Smiling donor giving blood">
          </div>
          <div class="overlay"></div>
          <div class="card-copy">
            <h3 class="fw-bold h4 mb-2">Give Blood</h3>
            <p class="small mb-3" style="opacity:.9;">Cause a life-saving ripple effect. Every donation counts.</p>
            <a href="#" class="learn-link">
              Learn more
              <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
          </div>
        </div>
      </div>

      <!-- Raise Awareness -->
      <div class="col-md-4 reveal">
        <div class="movement-card rounded-4">
          <div class="img-placeholder has-photo position-absolute top-0 start-0 w-100 h-100">
            <img src="{{ asset('imgs/volunteers-campaign-blood-donation-three-volunteer-activists-poster-text-donate-137911012.webp') }}" alt="Volunteers campaigning for blood donation">
          </div>
          <div class="overlay"></div>
          <div class="card-copy">
            <h3 class="fw-bold h4 mb-2">Raise Awareness</h3>
            <p class="small mb-3" style="opacity:.9;">Spread the word. Help us educate and inspire others.</p>
            <a href="#" class="learn-link">
              Learn more
              <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
          </div>
        </div>
      </div>

      <!-- Volunteer -->
      <div class="col-md-4 reveal">
        <div class="movement-card rounded-4">
          <div class="img-placeholder has-photo position-absolute top-0 start-0 w-100 h-100">
            <img src="{{ asset('imgs/patient-smiling-doctor-nurse-working-background-portrait-senior-clinic-49895184.webp') }}" alt="Patient with a smiling doctor and nurse">
          </div>
          <div class="overlay"></div>
          <div class="card-copy">
            <h3 class="fw-bold h4 mb-2">Volunteer</h3>
            <p class="small mb-3" style="opacity:.9;">Donate your time. Support our drives and events.</p>
            <a href="#" class="learn-link">
              Learn more
              <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- WHY DONATE BLOOD -->
  <section id="why-donate" class="container py-5 my-4">
    <div class="row g-4">

      <!-- Why Donate Blood copy + supply pulse -->
      <div class="col-md-6 reveal">
        <h2 class="fw-bold h3 mb-3">Why Donate Blood</h2>
        <p class="text-secondary mb-4">
          Blood cannot be manufactured — it can only come from generous donors. Every donation ensures patients in emergencies, surgeries, and cancer treatments receive the care they need.
        </p>

        <div class="bg-white rounded-4 p-4 content-card">
          <p class="fw-bold small text-uppercase text-secondary mb-3" style="letter-spacing:.03em;">Supply pulse</p>

          <div class="d-flex flex-column gap-3">
            <div class="d-flex align-items-center gap-3">
              <span class="small fw-semibold" style="width:38px;">O+</span>
              <div class="progress flex-grow-1" style="height:7px;">
                <div class="progress-bar bg-success" style="width:78%;"></div>
              </div>
              <span class="small fw-semibold text-success" style="width:52px;">Stable</span>
            </div>
            <div class="d-flex align-items-center gap-3">
              <span class="small fw-semibold" style="width:38px;">O−</span>
              <div class="progress flex-grow-1" style="height:7px;">
                <div class="progress-bar bg-danger" style="width:22%;"></div>
              </div>
              <span class="small fw-semibold text-danger" style="width:52px;">Critical</span>
            </div>
            <div class="d-flex align-items-center gap-3">
              <span class="small fw-semibold" style="width:38px;">A+</span>
              <div class="progress flex-grow-1" style="height:7px;">
                <div class="progress-bar bg-success" style="width:82%;"></div>
              </div>
              <span class="small fw-semibold text-success" style="width:52px;">Stable</span>
            </div>
            <div class="d-flex align-items-center gap-3">
              <span class="small fw-semibold" style="width:38px;">A−</span>
              <div class="progress flex-grow-1" style="height:7px;">
                <div class="progress-bar bg-warning" style="width:45%;"></div>
              </div>
              <span class="small fw-semibold text-warning-emphasis" style="width:52px;">Low</span>
            </div>
            <div class="d-flex align-items-center gap-3">
              <span class="small fw-semibold" style="width:38px;">B+</span>
              <div class="progress flex-grow-1" style="height:7px;">
                <div class="progress-bar bg-success" style="width:70%;"></div>
              </div>
              <span class="small fw-semibold text-success" style="width:52px;">Stable</span>
            </div>
            <div class="d-flex align-items-center gap-3">
              <span class="small fw-semibold" style="width:38px;">B−</span>
              <div class="progress flex-grow-1" style="height:7px;">
                <div class="progress-bar bg-warning" style="width:40%;"></div>
              </div>
              <span class="small fw-semibold text-warning-emphasis" style="width:52px;">Low</span>
            </div>
            <div class="d-flex align-items-center gap-3">
              <span class="small fw-semibold" style="width:38px;">AB+</span>
              <div class="progress flex-grow-1" style="height:7px;">
                <div class="progress-bar bg-success" style="width:74%;"></div>
              </div>
              <span class="small fw-semibold text-success" style="width:52px;">Stable</span>
            </div>
            <div class="d-flex align-items-center gap-3">
              <span class="small fw-semibold" style="width:38px;">AB−</span>
              <div class="progress flex-grow-1" style="height:7px;">
                <div class="progress-bar bg-danger" style="width:18%;"></div>
              </div>
              <span class="small fw-semibold text-danger" style="width:52px;">Critical</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Give blood, save lives image -->
      <div class="col-md-6 reveal">
        <div class="img-placeholder has-photo rounded-4 position-relative" style="height:100%; min-height:22rem;">
          <img src="{{ asset('imgs/360_F_2108496644_TUBCAkB6dngobnRlvSUzmbHX8SIIZ9jG.webp') }}" alt="Donor giving blood">
        </div>
      </div>

      <!-- Two donors image -->
      <div class="col-md-6 reveal">
        <div class="img-placeholder has-photo rounded-4 d-flex flex-column align-items-center justify-content-center" style="height:100%; min-height:22rem;">
          <img src="{{ asset('imgs/depositphotos_74090765-stock-photo-blood-donation-performed-outdoor.webp') }}" alt="">
        </div>
      </div>

      <!-- Who You Help -->
      <div class="col-md-6 d-flex flex-column justify-content-center reveal">
        <h2 class="fw-bold h3 mb-3">Who You Help</h2>
        <p class="text-secondary mb-4">
          Your gift supports accident victims, mothers during childbirth, children with anemia, and countless others who depend on blood transfusions to survive.
        </p>
        <div class="d-flex gap-3 flex-wrap">
          <div class="rounded-circle d-flex align-items-center justify-content-center process-icon" style="width:56px; height:56px; background:#f3c6c1;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="#7a231d"><path d="M3 13l2-6a2 2 0 0 1 2-1.4h10a2 2 0 0 1 2 1.4l2 6v5a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-1H6v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><circle cx="7" cy="16.5" r="1.5" fill="#f3c6c1"/><circle cx="17" cy="16.5" r="1.5" fill="#f3c6c1"/></svg>
          </div>
          <div class="rounded-circle d-flex align-items-center justify-content-center process-icon" style="width:56px; height:56px; background:#f3c6c1;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="#7a231d"><circle cx="12" cy="6" r="3"/><path d="M9 11c-3 0-5 2-5 6v2h5v-3a3 3 0 0 1 6 0v3h5v-2c0-4-2-6-5-6z"/><circle cx="12" cy="19.5" r="2" fill="#7a231d"/></svg>
          </div>
          <div class="rounded-circle d-flex align-items-center justify-content-center process-icon" style="width:56px; height:56px; background:#f3c6c1;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="#7a231d"><path d="M4 20l3-1 10-10-2-2L5 17z"/><path d="M15 5l2 2 2-2-2-2z"/></svg>
          </div>
          <div class="rounded-circle d-flex align-items-center justify-content-center process-icon" style="width:56px; height:56px; background:#f3c6c1;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="#7a231d"><circle cx="8" cy="9" r="2.4"/><circle cx="16" cy="9" r="2.4"/><path d="M12 9c-4 0-7 3-7 7v1a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-1c0-4-3-7-7-7z"/></svg>
          </div>
        </div>
      </div>

    </div>
  </section>

  <!-- ANNOUNCEMENT BAR -->
  <div class="bg-brand py-3">
    <div class="container d-flex align-items-center justify-content-between flex-wrap gap-3">
      <div class="d-flex align-items-center gap-3">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8"><path d="M12 21s-7.5-4.6-10-9.1C.5 8.4 2.3 5 5.8 5c2 0 3.4 1.1 4.2 2.4C10.8 6.1 12.2 5 14.2 5c3.5 0 5.3 3.4 3.8 6.9C19.5 16.4 12 21 12 21z"/></svg>
        <p class="text-white mb-0 small">
          One donation can save up to three lives<br class="d-none d-sm-block">
          Be a hero. Donate today.
        </p>
      </div>
      <button type="button" class="btn btn-outline-light btn-sm fw-semibold rounded-2 px-3">Learn more</button>
    </div>
  </div>

  <!-- ABOUT US -->
  <section id="about" class="container py-5 my-4">
    <div class="row g-5 align-items-center">

      <!-- image -->
      <div class="col-md-6 reveal">
        <div class="img-placeholder has-photo rounded-4" style="height:100%; min-height:26rem;">
          <img src="{{ asset('imgs/lets-give-blood-together.webp') }}" alt="Let's give blood together">
        </div>
      </div>

      <!-- copy -->
      <div class="col-md-6 reveal">
        <p class="text-brand fw-bold small mb-2 d-inline-flex align-items-center gap-1" style="letter-spacing:.03em;">
          About Us
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </p>
        <h2 class="fw-bold mb-3" style="font-size:2.1rem; line-height:1.25;">Care that starts before the needle and lasts after you leave.</h2>
        <p class="text-secondary mb-4">
          LifeLink is a donation platform built around safety, clarity, and follow-through — so donors feel prepared, patients get help faster, and clinics stay stocked.
        </p>

        <div class="d-flex flex-column gap-3">
          <div class="ps-3" style="border-left:3px solid var(--brand-primary);">
            <h3 class="h6 fw-bold mb-1">Screened and Guided</h3>
            <p class="text-secondary small mb-0">Eligibility checks and prep tips before every appointment.</p>
          </div>
          <div class="ps-3" style="border-left:3px solid var(--brand-primary);">
            <h3 class="h6 fw-bold mb-1">Screened and Guided</h3>
            <p class="text-secondary small mb-0">Eligibility checks and prep tips before every appointment.</p>
          </div>
          <div class="ps-3" style="border-left:3px solid var(--brand-primary);">
            <h3 class="h6 fw-bold mb-1">Screened and Guided</h3>
            <p class="text-secondary small mb-0">Eligibility checks and prep tips before every appointment.</p>
          </div>
        </div>
      </div>

    </div>
  </section>

  <!-- HOW BLOOD DONATION WORK -->
  <section id="how-it-works" class="container py-5 my-4">
    <h2 class="fw-bold text-center mb-5 reveal">How Blood Donation Work?</h2>

    <div class="row g-4 text-center mb-5">
      <div class="col-md-4 reveal">
        <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3 process-icon" style="width:88px; height:88px; background:#eeb9b4;">
          <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#7a231d" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6.5 8-6.5" /><path d="M15 18l2.5 2.5L22 15.5"/></svg>
        </div>
        <h3 class="h6 fw-bold mb-2">Register</h3>
        <p class="text-secondary small mb-0 mx-auto" style="max-width:220px;">Fill out a quick form and meet our basic requirements</p>
      </div>
      <div class="col-md-4 reveal">
        <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3 process-icon" style="width:88px; height:88px; background:#eeb9b4;">
          <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#7a231d" stroke-width="1.8"><path d="M4 14c0-4 3-6 3-6s3 2 3 6a3 3 0 0 1-6 0z"/><path d="M13 15h4a3 3 0 0 0 3-3v-2"/></svg>
        </div>
        <h3 class="h6 fw-bold mb-2">Donate</h3>
        <p class="text-secondary small mb-0 mx-auto" style="max-width:220px;">A safe and simple process that takes about 10-15 minutes</p>
      </div>
      <div class="col-md-4 reveal">
        <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3 process-icon" style="width:88px; height:88px; background:#eeb9b4;">
          <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#7a231d" stroke-width="1.8"><path d="M20.5 8.5c0 5-8.5 10.5-8.5 10.5S3.5 13.5 3.5 8.5a4.5 4.5 0 0 1 8.5-2 4.5 4.5 0 0 1 8.5 2z"/><path d="M2 12h4l2-4 3 7 2-5 1.5 2H22"/></svg>
        </div>
        <h3 class="h6 fw-bold mb-2">Save Lives</h3>
        <p class="text-secondary small mb-0 mx-auto" style="max-width:220px;">Your donation goes to those who need it most</p>
      </div>
    </div>
  </section>

  <!-- TESTIMONIALS -->
  <section id="testimonials" class="container pb-5 mb-4">
    <h2 class="fw-bold text-center mb-5 reveal">Lives You Can in Touch</h2>

    <div id="testimonialSlider">
      <div class="testimonial-slide active row g-4 justify-content-center mb-4">
        <div class="col-md-5">
          <div class="d-flex rounded-4 overflow-hidden content-card" style="height:15rem;">
            <div class="img-placeholder has-photo d-flex flex-column align-items-center justify-content-center" style="width:42%;">
               <img src="{{ asset('imgs/portrait-of-smiling-woman-patient-looking-on-webcam-sitting-on-chair-in-waiting-room-of-stomatological-clinic-stomatologist-assistant-typing-on-pc-in-dental-office-while-doctor-working-in-background.webp') }}" alt="">
            </div>
            <div class="bg-brand text-white p-4 position-relative" style="width:58%;">
              <span class="d-block fw-bold" style="font-size:2.6rem; line-height:1; color:rgba(255,255,255,.35);">&ldquo;</span>
              <p class="small mb-0 mt-2" style="opacity:.92;">The blood that I received really saved me. I'm grateful for every donor who made this possible for my family.</p>
            </div>
          </div>
        </div>
        <div class="col-md-5">
          <div class="d-flex rounded-4 overflow-hidden content-card" style="height:15rem;">
            <div class="img-placeholder has-photo d-flex flex-column align-items-center justify-content-center" style="width:42%;">
              <img src="{{ asset('imgs/patient-smiling-doctor-nurse-working-background-portrait-senior-clinic-49895184.webp') }}" alt="">
            </div>
            <div class="bg-brand text-white p-4 position-relative" style="width:58%;">
              <span class="d-block fw-bold" style="font-size:2.6rem; line-height:1; color:rgba(255,255,255,.35);">&ldquo;</span>
              <p class="small mb-0 mt-2" style="opacity:.92;">The blood that I received really saved me. I'm grateful for every donor who made this possible for my family.</p>
            </div>
          </div>
        </div>
      </div>

      <div class="testimonial-slide row g-4 justify-content-center mb-4">
        <div class="col-md-5">
          <div class="d-flex rounded-4 overflow-hidden content-card" style="height:15rem;">
            <div class="img-placeholder d-flex flex-column align-items-center justify-content-center" style="width:42%;">
              <img src="{{ asset('imgs/positivity-puts-you-in-a-position-of-power.webp') }}" alt="">
            </div>
            <div class="bg-brand text-white p-4 position-relative" style="width:58%;">
              <span class="d-block fw-bold" style="font-size:2.6rem; line-height:1; color:rgba(255,255,255,.35);">&ldquo;</span>
              <p class="small mb-0 mt-2" style="opacity:.92;">Waiting on a transfusion was terrifying. Knowing a stranger's donation was on the way made all the difference.</p>
            </div>
          </div>
        </div>
        <div class="col-md-5">
          <div class="d-flex rounded-4 overflow-hidden content-card" style="height:15rem;">
            <div class="img-placeholder d-flex flex-column align-items-center justify-content-center" style="width:42%;">
              <img src="{{ asset('imgs/portrait-of-a-smiling-young-businessman.webp') }}" alt="">
            </div>
            <div class="bg-brand text-white p-4 position-relative" style="width:58%;">
              <span class="d-block fw-bold" style="font-size:2.6rem; line-height:1; color:rgba(255,255,255,.35);">&ldquo;</span>
              <p class="small mb-0 mt-2" style="opacity:.92;">My son needed blood after surgery. LifeLink's donors gave him a second chance at a normal childhood.</p>
            </div>
          </div>
        </div>
      </div>

      <div class="testimonial-slide row g-4 justify-content-center mb-4">
        <div class="col-md-5">
          <div class="d-flex rounded-4 overflow-hidden content-card" style="height:15rem;">
            <div class="img-placeholder has-photo d-flex flex-column align-items-center justify-content-center" style="width:42%;">
              <img src="{{ asset('imgs/its-a-good-day-to-make-some-smart-connections.webp') }}" alt="">
            </div>
            <div class="bg-brand text-white p-4 position-relative" style="width:58%;">
              <span class="d-block fw-bold" style="font-size:2.6rem; line-height:1; color:rgba(255,255,255,.35);">&ldquo;</span>
              <p class="small mb-0 mt-2" style="opacity:.92;">Donating felt like such a small act, but hearing it helped save a life made it feel enormous.</p>
            </div>
          </div>
        </div>
        <div class="col-md-5">
          <div class="d-flex rounded-4 overflow-hidden content-card" style="height:15rem;">
            <div class="img-placeholder d-flex flex-column align-items-center justify-content-center" style="width:42%;">
              <img src="{{ asset('imgs/run-your-company-with-confidence.webp') }}" alt="">
            </div>
            <div class="bg-brand text-white p-4 position-relative" style="width:58%;">
              <span class="d-block fw-bold" style="font-size:2.6rem; line-height:1; color:rgba(255,255,255,.35);">&ldquo;</span>
              <p class="small mb-0 mt-2" style="opacity:.92;">The clinic staff and the whole process were reassuring from check-in to recovery. I'll be back to donate again.</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div id="testiDots" class="d-flex justify-content-center gap-2">
      <button type="button" class="testi-dot active" data-slide="0" aria-label="Show testimonial 1"></button>
      <button type="button" class="testi-dot" data-slide="1" aria-label="Show testimonial 2"></button>
      <button type="button" class="testi-dot" data-slide="2" aria-label="Show testimonial 3"></button>
    </div>
  </section>

  <!-- BE A HERO CTA -->
  <section class="container pb-5 mb-3">
    <div class="bg-brand rounded-4 p-4 p-md-5 d-flex align-items-center justify-content-between flex-wrap gap-4 reveal content-card">
      <div class="d-flex align-items-center gap-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:56px; height:56px; background:rgba(255,255,255,.25);">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="#fff"><path d="M12 2C9 7 5 11.5 5 15.5A7 7 0 0 0 19 15.5C19 11.5 15 7 12 2Z" opacity=".9"/><path d="M12 8c-1.6 2.2-3 4.2-3 6a3 3 0 0 0 6 0c0-1.8-1.4-3.8-3-6Z" fill="#7a231d"/></svg>
        </div>
        <div>
          <h2 class="h4 fw-bold text-white mb-1">Be a hero Today</h2>
          <p class="text-white-50 small mb-0">Your blood can bring hope, healing, and life</p>
        </div>
      </div>
      <a href="{{ route('register') }}" class="btn btn-light fw-bold rounded-3 px-4 py-2 d-inline-flex align-items-center gap-2 text-brand">
        Become a donor
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
      </a>
    </div>
  </section>

  <!-- FOOTER -->
  <footer class="bg-brand pt-5 pb-4">
    <div class="container">
      <div class="row g-4 pb-4">
        <div class="col-md-4">
          <div class="d-flex align-items-center gap-2 mb-3">
            <svg width="28" height="28" viewBox="0 0 34 34" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M17 3C9 3 3 8.8 3 16.2c0 8.4 8 12.6 14 14.6 6-2 14-6.2 14-14.6C31 8.8 25 3 17 3Z" fill="#fff"/>
              <circle cx="17" cy="14.5" r="3.4" fill="#7a231d"/>
              <path d="M17 18.2c-3.4 0-6.2 2-6.2 5.6h12.4c0-3.6-2.8-5.6-6.2-5.6Z" fill="#7a231d"/>
            </svg>
            <span class="text-white fw-bold">LIFELINK</span>
          </div>
          <p class="text-white-50 small mb-0" style="max-width:26rem;">
            LifeLink connects generous donors with hospitals in need, so patients get help faster and clinics stay stocked.
          </p>
        </div>

        <div class="col-6 col-md-2">
          <h3 class="text-white small fw-bold text-uppercase mb-3" style="letter-spacing:.04em;">Company</h3>
          <ul class="list-unstyled d-flex flex-column gap-2">
            <li><a href="{{ route('about') }}" class="text-white-50 small">About Us</a></li>
            <li><a href="#how-it-works" class="text-white-50 small">How It Works</a></li>
            <li><a href="{{ route('faq') }}" class="text-white-50 small">FAQ</a></li>
          </ul>
        </div>

        <div class="col-6 col-md-2">
          <h3 class="text-white small fw-bold text-uppercase mb-3" style="letter-spacing:.04em;">Get Involved</h3>
          <ul class="list-unstyled d-flex flex-column gap-2">
            <li><a href="{{ route('register') }}" class="text-white-50 small">Become a Donor</a></li>
            <li><a href="#" class="text-white-50 small">Volunteer</a></li>
            <li><a href="#" class="text-white-50 small">Partner With Us</a></li>
          </ul>
        </div>

        <div class="col-md-4">
          <h3 class="text-white small fw-bold text-uppercase mb-3" style="letter-spacing:.04em;">Stay Updated</h3>
          <p class="text-white-50 small mb-3">Get news on drives and urgent supply needs.</p>
          <div class="d-flex gap-2">
            <input type="email" class="form-control form-control-sm rounded-2" placeholder="Your email" style="max-width:12rem;">
            <button type="button" class="btn btn-light btn-sm fw-bold text-brand rounded-2">Subscribe</button>
          </div>
        </div>
      </div>

      <hr class="border-white-50 opacity-25">

      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-2">
        <p class="text-white-50 small mb-0">© 2026 LifeLink. All rights reserved.</p>
        <div class="d-flex gap-3">
          <a href="#" class="text-white-50"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M13 22v-8h3l.5-4H13V7.5C13 6.4 13.4 6 14.6 6H16V2.2C15.6 2.1 14.4 2 13 2 9.9 2 8 3.9 8 7v3H5v4h3v8h5z"/></svg></a>
          <a href="#" class="text-white-50"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M22 5.9c-.7.3-1.5.6-2.3.7.8-.5 1.5-1.3 1.8-2.3-.8.5-1.7.8-2.6 1a4.1 4.1 0 0 0-7 3.7A11.6 11.6 0 0 1 3.4 4.6a4.1 4.1 0 0 0 1.3 5.5c-.6 0-1.3-.2-1.8-.5v.1c0 2 1.4 3.6 3.3 4a4 4 0 0 1-1.8.1 4.1 4.1 0 0 0 3.8 2.9A8.3 8.3 0 0 1 2 18.4a11.6 11.6 0 0 0 6.3 1.8c7.5 0 11.7-6.3 11.7-11.7v-.5c.8-.6 1.5-1.3 2-2.1z"/></svg></a>
          <a href="#" class="text-white-50"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4.2" fill="#7a231d"/><circle cx="17.2" cy="6.8" r="1.2" fill="#7a231d"/></svg></a>
        </div>
      </div>
    </div>
  </footer>

  <!-- BACK TO TOP -->
  <button id="backToTop" type="button" aria-label="Back to top">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="6 11 12 5 18 11"/></svg>
  </button>

  
  
  
  
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // 1. Sticky nav shadow on scroll
    const nav = document.getElementById('mainNav');
    const backToTop = document.getElementById('backToTop');
    window.addEventListener('scroll', () => {
      const scrolled = window.scrollY > 24;
      nav.classList.toggle('nav-scrolled', scrolled);
      backToTop.classList.toggle('show', window.scrollY > 500);
    });

    backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

    // 2. Scroll-reveal animation
    const revealEls = document.querySelectorAll('.reveal');
    const revealObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('in-view');
          revealObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15 });
    revealEls.forEach(el => revealObserver.observe(el));

    // 3. Animated stat counters
    const statEls = document.querySelectorAll(".hero-stat-number");
    const animateCount = (el) => {
      const target = parseInt(el.dataset.count, 10);
      const duration = 1400;
      const start = performance.now();
      const step = (now) => {
        const progress = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        const value = Math.round(eased * target);
        el.textContent = value.toLocaleString() + '+';
        if (progress < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    };
    const statObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          animateCount(entry.target);
          statObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.4 });
    statEls.forEach(el => statObserver.observe(el));

    // 4. Testimonial slider
    const slides = document.querySelectorAll('.testimonial-slide');
    const dots = document.querySelectorAll('.testi-dot');
    let activeSlide = 0;
    let sliderTimer;

    function showSlide(i) {
      slides.forEach((s, idx) => s.classList.toggle('active', idx === i));
      dots.forEach((d, idx) => d.classList.toggle('active', idx === i));
      activeSlide = i;
    }

    function startAutoplay() {
      sliderTimer = setInterval(() => showSlide((activeSlide + 1) % slides.length), 6000);
    }

    dots.forEach(dot => {
      dot.addEventListener('click', () => {
        clearInterval(sliderTimer);
        showSlide(parseInt(dot.dataset.slide, 10));
        startAutoplay();
      });
    });

    startAutoplay();
  </script>
</x-landingPage.navigationAndFooter>
 

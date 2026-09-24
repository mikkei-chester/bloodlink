<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="LifeLink connects generous blood donors with hospitals in need — register, donate, and help save lives.">
<title>LifeLink — Donate Blood, Save Lives</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 34 34'%3E%3Cpath d='M17 3C9 3 3 8.8 3 16.2c0 8.4 8 12.6 14 14.6 6-2 14-6.2 14-14.6C31 8.8 25 3 17 3Z' fill='%237a231d'/%3E%3Ccircle cx='17' cy='14.5' r='3.4' fill='%23fff'/%3E%3Cpath d='M17 18.2c-3.4 0-6.2 2-6.2 5.6h12.4c0-3.6-2.8-5.6-6.2-5.6Z' fill='%23fff'/%3E%3C/svg%3E">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/landingPage.css') }}">

</head>
<body class="marketing">

  <!-- NAVBAR -->
  <nav id="mainNav" class="navbar navbar-expand-md bg-brand py-3 sticky-top">
    <div class="container">
      <a href="{{ url('/') }}" class="navbar-brand d-flex align-items-center gap-2 text-white fw-bold">
        <svg width="32" height="32" viewBox="0 0 34 34" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M17 3C9 3 3 8.8 3 16.2c0 8.4 8 12.6 14 14.6 6-2 14-6.2 14-14.6C31 8.8 25 3 17 3Z" fill="#fff"/>
          <circle cx="17" cy="14.5" r="3.4" fill="#7a231d"/>
          <path d="M17 18.2c-3.4 0-6.2 2-6.2 5.6h12.4c0-3.6-2.8-5.6-6.2-5.6Z" fill="#7a231d"/>
        </svg>
        <span>LIFELINK</span>
      </a>

      <button class="navbar-toggler bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#navContent" aria-controls="navContent" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navContent">
        <ul class="navbar-nav ms-auto align-items-md-center gap-md-4 gap-2 mt-3 mt-md-0">
          <li class="nav-item"><a href="{{ url('/') }}" class="nav-link text-white-50">Home</a></li>
          <li class="nav-item"><a href="{{ route('about') }}" class="nav-link text-white-50">About</a></li>
          <li class="nav-item"><a href="{{ route('faq') }}" class="nav-link text-white-50">FAQ</a></li>
          <li class="nav-item">
            <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm fw-semibold rounded-2 px-3">Log In</a>
          </li>
          <li class="nav-item">
            <a href="{{ route('register') }}" class="btn btn-light fw-bold rounded-2 d-inline-flex align-items-center gap-2">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="#7a231d"><path d="M12 2C9 7 5 11.5 5 15.5A7 7 0 0 0 19 15.5C19 11.5 15 7 12 2Z"/></svg>
              Donate
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  {{ $slot }}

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
            <li><a href="about.html" class="text-white-50 small">About Us</a></li>
            <li><a href="index.html#how-it-works" class="text-white-50 small">How It Works</a></li>
            <li><a href="faq.html" class="text-white-50 small">FAQ</a></li>
          </ul>
        </div>

        <div class="col-6 col-md-2">
          <h3 class="text-white small fw-bold text-uppercase mb-3" style="letter-spacing:.04em;">Get Involved</h3>
          <ul class="list-unstyled d-flex flex-column gap-2">
            <li><a href="signup.html" class="text-white-50 small">Become a Donor</a></li>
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

</body>
</html>
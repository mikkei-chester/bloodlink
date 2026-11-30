<x-layouts.site>
  @push('styles')
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('css/faq.css') }}">
  @endpush

  @php
    $supportEmail = config('services.support_email');
    $months = config('blood.donation_interval_months');
    $orgRoute = Route::has('auth.registerOrganization') ? route('auth.registerOrganization') : route('register');
    // [key, topic, items: [anchor, question, short answer, detail]]. Each answer leads with the short answer.
    $topics = [
      ['about', 'About BloodLink', [
        ['what-is-bloodlink', 'What is BloodLink?', 'A place where donors, patients and blood banks meet.', 'Donors find drives and sign up, patients and families ask a blood bank for blood, and blood banks keep track of their stock and ask matching donors for help.'],
        ['is-it-free', 'Is BloodLink free?', 'Yes, for everyone.', 'Creating an account, signing up for drives and requesting blood cost nothing, for donors, patients and partner organizations alike.'],
        ['where', 'Which areas does BloodLink cover?', 'Any city with a verified blood bank on BloodLink.', 'Find a Drive shows every upcoming drive on a map. Search by city or use your location to see the closest first.'],
        ['which-types', 'Which blood types are needed most?', 'Every type, but O− often runs short.', 'O− can be given to patients of any type, so blood banks use it quickly. The home page shows how many bags of each type verified blood banks have today.'],
      ]],
      ['giving', 'Giving blood', [
        ['eligible', 'Can I donate blood?', 'Most healthy adults can.', 'You can usually donate if you are 16 to 65 (16 and 17 with a guardian’s consent), weigh at least 50 kg, feel well on the day and bring a valid ID. The blood bank confirms with a short health check, and its decision is final.'],
        ['how-long', 'How long does it take?', 'About an hour, door to door.', 'The donation itself takes 10 to 15 minutes. Registration, the health check and a short rest afterwards make up the rest.'],
        ['how-often', 'How often can I donate?', "Every {$months} months.", "BloodLink counts {$months} months from your last recorded donation, shows the date on your donor card, and sends you a reminder when you can give again."],
        ['does-it-hurt', 'Does it hurt?', 'A quick pinch, then nothing.', 'Some people feel light-headed afterwards. Eat a proper meal beforehand, drink water, and rest for a few minutes after you give.'],
        ['medication-tattoo', 'Can I donate if I take medication or recently got a tattoo?', 'Sometimes. The staff will tell you.', 'It depends on the medicine and how recent the tattoo or piercing is. Mention it at the health check; the staff decide on the day to keep you and the patient safe.'],
        ['sign-up', 'How do I sign up for a drive?', 'Pick one on Find a Drive and choose Sign up.', 'You will be asked to log in or create a free account. On the day, show the QR code on your donor card or on the drive page to check in.'],
      ]],
      ['asking', 'Asking for blood', [
        ['request', 'How do I request blood for a patient?', 'Log in and open Request Blood.', 'Choose a blood bank, then enter the patient’s blood type, how many bags, the date you need them by and the hospital, and attach the doctor’s request. The blood bank reviews it and confirms its priority.'],
        ['after-request', 'What happens after I send a request?', 'You can follow every step in My Requests.', 'Each step shows its date: sent, priority confirmed, waiting for stock if the type is short, then released or closed. If the blood bank is short, BloodLink asks matching donors in its city and shows other facilities that have the type.'],
        ['cancel-request', 'Can I cancel a request, or ask more than one blood bank?', 'Yes, cancel what you no longer need.', 'Each request goes to one blood bank. If you send the same need to more than one, cancel the others in My Requests once you have the blood. When one releases bags, the others are asked to confirm you still need theirs; nothing is cancelled for you.'],
        ['donors-see-name', 'Will donors see my name?', 'No.', 'Donors see the blood type needed, the blood bank and the priority it set, never who asked for the blood.'],
      ]],
      ['account', 'Your account and privacy', [
        ['create-account', 'How do I create an account?', 'Get Involved, then Donor / Requester.', 'Enter your name, email, city and a password, and accept the terms. A phone number is optional. Add your blood type later, on your donor card.'],
        ['forgot-password', 'I forgot my password. What now?', 'Use “Forgot your password?” on the login page.', 'Follow the link in the email we send you. Choosing a new password signs you out on every device.'],
        ['who-sees-contact', 'Do blood banks see my email or phone number?', 'No, never.', 'Organizations see what they need to match and schedule donors, such as your name, city and blood type. BloodLink sends every message for them.'],
        ['delete-account', 'Can I delete my account?', 'Yes, with one exception.', 'Open your profile and choose Delete account. Your open blood requests are cancelled. The owner of an organization that already has records cannot delete that account; an administrator can suspend the organization instead.'],
      ]],
      ['blood-banks', 'For blood banks', [
        ['join', 'How does a hospital or blood bank join?', 'Register, upload your documents, and wait for approval.', 'An administrator checks your documents. If something is missing you will see a note, and you can send a new document from the same page. Until you are approved, your organization does not appear on BloodLink.'],
        ['what-can-banks-do', 'What can a blood bank do on BloodLink?', 'Run stock, drives and requests in one place.', 'Record every bag with its own number, get alerts for low stock and bags close to expiry, post drives with QR check-in, review requests and set their priority, and ask matching donors in your city to give.'],
        ['staff', 'Can our staff have their own logins?', 'Yes.', 'The owner and managers add staff by name and work email. Each person gets an email to choose a password, and the activity log shows who did what.'],
      ]],
    ];
    $total = collect($topics)->sum(fn ($t) => count($t[2]));
    $popular = ['how-often', 'does-it-hurt', 'who-sees-contact', 'request'];
    $byAnchor = collect($topics)->flatMap(fn ($t) => collect($t[2])->mapWithKeys(fn ($q) => [$q[0] => $q[1]]));
  @endphp

  <main id="main" class="bl-landing faq-page" tabindex="-1">
    <section class="faq-head" aria-labelledby="faq-title">
      <div class="container-xl">
        <h1 id="faq-title">How can we help?</h1>
        <p class="faq-lead">Answers about giving blood, asking for it, and keeping your account private.</p>

        <div class="faq-search" role="search">
          <label for="faqSearch" class="visually-hidden">Search the questions</label>
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg>
          <input id="faqSearch" type="search" placeholder="Search, for example “tattoo”" autocomplete="off" enterkeyhint="search">
          <button id="faqClear" type="button" class="faq-search-clear" hidden>Clear</button>
        </div>

        <div class="faq-popular">
          <span>People often ask</span>
          @foreach ($popular as $anchor)
            <a class="faq-popular-link" href="#{{ $anchor }}" data-open="{{ $anchor }}">{{ $byAnchor[$anchor] }}</a>
          @endforeach
        </div>
      </div>
    </section>

    <section class="faq-body" aria-label="Questions and answers">
      <div class="container-xl">
        <div class="faq-layout">
          <nav class="faq-nav" aria-label="Topics">
            <ul>
              @foreach ($topics as [$key, $title, $items])
                <li><a href="#topic-{{ $key }}" data-topic="{{ $key }}"><span>{{ $title }}</span><small data-total="{{ count($items) }}">{{ count($items) }}</small></a></li>
              @endforeach
            </ul>
          </nav>

          <div class="faq-content">
            <p id="faqStatus" class="faq-status" role="status" aria-live="polite">{{ $total }} questions in {{ count($topics) }} topics</p>

            @foreach ($topics as [$key, $title, $items])
              <section class="faq-topic" id="topic-{{ $key }}" aria-labelledby="topic-{{ $key }}-title">
                <h2 id="topic-{{ $key }}-title">{{ $title }}</h2>
                @foreach ($items as [$anchor, $q, $short, $detail])
                  <details class="faq-q" id="{{ $anchor }}">
                    <summary><span class="faq-q-text" data-hl>{{ $q }}</span><span class="faq-q-icon" aria-hidden="true"></span></summary>
                    <div class="faq-a">
                      <p class="faq-a-short" data-hl>{{ $short }}</p>
                      <p class="faq-a-detail" data-hl>{{ $detail }}</p>
                      <button type="button" class="faq-copy" data-copy="{{ $anchor }}">Copy link to this answer</button>
                    </div>
                  </details>
                @endforeach
              </section>
            @endforeach

            <div id="faqEmpty" class="faq-empty" hidden>
              <h2>Nothing matches “<span id="faqTerm"></span>”</h2>
              <p>Try a shorter word, such as “tattoo” or “password”, or browse the topics.</p>
              <button type="button" id="faqReset" class="btn btn-soft">Show all questions</button>
            </div>
          </div>
        </div>

        <div class="faq-more">
          <div class="faq-more-card">
            <h2>A question about your own health?</h2>
            <p>Ask the staff at the health check on the day. They know your situation and make the final call, which no FAQ can.</p>
            <a class="text-arrow" href="{{ route('find-drive') }}">Find a drive near you</a>
          </div>
          <div class="faq-more-card">
            <h2>Still need help?</h2>
            @if ($supportEmail)
              <p>Write to us and we will get back to you.</p>
              <a class="text-arrow" href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
            @else
              <p>For a drive, contact the blood bank running it: its contact person and number are on the drive’s page.</p>
              <a class="text-arrow" href="{{ route('about') }}">Learn more about BloodLink</a>
            @endif
          </div>
        </div>
      </div>
    </section>

    @include('site.partials.closing', [
      'title' => 'Ready when you are.',
      'text' => 'Create a free account to sign up for drives and request blood, or bring your hospital or blood bank onto BloodLink.',
      'steps' => [],
      'primary' => [route('register'), 'Create a free account'],
      'secondary' => [$orgRoute, 'Register a blood bank'],
    ])
  </main>

  @push('scripts')
    <script src="{{ asset('js/site.js') }}"></script>
    <script src="{{ asset('js/faq.js') }}"></script>
  @endpush
</x-layouts.site>

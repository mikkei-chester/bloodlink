<x-layouts.site>
  @php
    $supportEmail = config('services.support_email'); // SUPPORT_EMAIL in .env; empty hides the address
    $sections = [
      'what' => 'What BloodLink is',
      'account' => 'Your account',
      'donors' => 'Donors',
      'requesters' => 'Requesters',
      'organizations' => 'Organizations',
      'conduct' => 'Acceptable use',
      'limits' => 'Limits',
      'changes' => 'Changes',
      'contact' => 'Contact',
    ];
  @endphp

  @include('site.partials.legal-style')

  <main id="main" class="legal" tabindex="-1">
    <div class="legal-wrap">
      <div class="legal-eyebrow">BloodLink</div>
      <h1>Terms of Service</h1>
      <p class="legal-updated">Last updated: October 14, 2026</p>

      <div class="legal-note">
        BloodLink is a student capstone project. In a medical emergency, do not wait for a response here: go to the nearest hospital or call your local emergency number.
      </div>

      <div class="legal-card">
        <nav class="legal-toc" aria-label="Sections">
          @foreach ($sections as $id => $label)
            <a href="#{{ $id }}">{{ $label }}</a>
          @endforeach
        </nav>

        <h2 id="what">1. What BloodLink is</h2>
        <p>BloodLink is a platform that connects people who want to donate blood, people who need blood, and verified organizations such as hospitals and blood banks. By creating an account or using the site you agree to these terms.</p>
        <p>BloodLink is not a blood bank, a hospital or a medical provider. It does not collect, test, store or release blood. Those are done by the organizations on the platform, under their own rules and the law.</p>

        <h2 id="account">2. Your account</h2>
        <ul>
          <li>Give accurate information and keep it up to date.</li>
          <li>One account is for one person. Keep your password to yourself; you are responsible for what is done with your account.</li>
          <li>An account is one of three kinds: a member (a donor, a requester, or both), an organization account, or an administrator. An organization or administrator account cannot also donate or request blood; use a separate personal account for that.</li>
          <li>If you are under 18, use BloodLink with the consent of a parent or guardian.</li>
          <li>You can delete your account at any time in Account Settings.</li>
        </ul>

        <h2 id="donors">3. If you donate</h2>
        <ul>
          <li>Donation is voluntary and unpaid. Do not ask for or accept payment for blood.</li>
          <li>The donor card and blood type you submit must be your own and true. You can offer to help only on requests your blood type can be given to.</li>
          <li>The blood bank decides on the day whether you can donate, after its own screening. Being verified on BloodLink, signing up for a drive, or offering to help a request does not guarantee that you will be accepted.</li>
          <li>The dates BloodLink shows for when you can donate again are a guide. Follow the blood bank's advice.</li>
          <li>If you sign up or offer to help and cannot come, cancel so that others can be counted on.</li>
        </ul>

        <h2 id="requesters">4. If you request blood</h2>
        <ul>
          <li>Post a request only for a real need, with a genuine doctor's request or other proof.</li>
          <li>The blood bank you choose reviews the document, sets the priority and decides whether and when units can be released. BloodLink cannot guarantee that a request will be filled, or how quickly.</li>
          <li>The blood bank can close a request once its needed-by date has passed.</li>
          <li>Fees, if any, for processing or testing are set by the blood bank and are between you and the blood bank.</li>
        </ul>

        <h2 id="organizations">5. If you register an organization</h2>
        <ul>
          <li>You confirm that you are authorized to act for the organization and that the documents you submit are genuine.</li>
          <li>An administrator reviews each registration. Approval on BloodLink is not a license or an endorsement.</li>
          <li>You are responsible for donor screening, for the safety of the blood you collect and release, and for keeping your stock records accurate.</li>
          <li>Use the personal information of donors and requesters only to handle their donation or request, and keep it confidential.</li>
        </ul>

        <h2 id="conduct">6. Acceptable use</h2>
        <p>Do not:</p>
        <ul>
          <li>post false requests, false documents or false donation records;</li>
          <li>buy, sell or broker blood through the platform;</li>
          <li>use another person's account, or try to see information that is not meant for you;</li>
          <li>harass other users or contact them for anything other than a donation or request;</li>
          <li>interfere with the site or try to break its security.</li>
        </ul>
        <p>We may reject a donor card or an organization, suspend or remove an account, or suspend an organization, that breaks these terms. A suspended account cannot sign in, and a suspended organization's portal is closed and it is hidden from members. Nothing is deleted by suspending, and an administrator can reinstate it. You are emailed the reason.</p>

        <h2 id="limits">7. Limits of the service</h2>
        <ul>
          <li>The site is provided as it is. It may be unavailable at times and may contain errors.</li>
          <li>Stock levels, drive details and request statuses are entered by the organizations. Confirm anything important with the organization directly.</li>
          <li>Nothing on BloodLink is medical advice.</li>
          <li>To the extent the law allows, BloodLink and its developers are not liable for loss or harm arising from a donation, a request, or reliance on information on the site.</li>
        </ul>

        <h2 id="changes">8. Changes to these terms</h2>
        <p>We may update these terms. The date at the top shows the latest version. If you keep using BloodLink after a change, you accept the updated terms. These terms are governed by the laws of the Republic of the Philippines.</p>

        <h2 id="contact">9. Contact</h2>
        @if ($supportEmail)
          <p>Questions about these terms: <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.</p>
        @else
          <p>BloodLink has not published a support address yet. Until it does, ask the blood bank or organization you are dealing with.</p>
        @endif
        <p>How we handle your information is described in the <a href="{{ route('privacy') }}">Privacy Policy</a>.</p>
      </div>
    </div>
  </main>
</x-layouts.site>

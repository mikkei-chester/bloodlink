<x-layouts.site>
  @php
    $supportEmail = config('services.support_email'); // SUPPORT_EMAIL in .env; empty hides the address
    $sections = [
      'collect' => 'What we collect',
      'use' => 'How we use it',
      'who' => 'Who can see it',
      'location' => 'Your location',
      'others' => 'Other services',
      'keep' => 'Storage and deletion',
      'rights' => 'Your rights',
      'contact' => 'Contact',
    ];
  @endphp

  @include('site.partials.legal-style')

  <main id="main" class="legal" tabindex="-1">
    <div class="legal-wrap">
      <div class="legal-eyebrow">BloodLink</div>
      <h1>Privacy Policy</h1>
      <p class="legal-updated">Last updated: November 20, 2026</p>

      <div class="legal-note">
        BloodLink is a student capstone project. This policy describes how the system handles information as it is built today. It follows the principles of the Philippine Data Privacy Act of 2012 (Republic Act No. 10173).
      </div>

      <div class="legal-card">
        <nav class="legal-toc" aria-label="Sections">
          @foreach ($sections as $id => $label)
            <a href="#{{ $id }}">{{ $label }}</a>
          @endforeach
        </nav>

        <h2 id="collect">1. What we collect</h2>
        <p>We collect only what the service needs to connect donors, requesters and blood banks.</p>
        <table>
          <thead><tr><th>When you</th><th>We collect</th></tr></thead>
          <tbody>
            <tr><td>Create an account</td><td>Your name, email address, city, an optional phone number, an optional profile picture, and your password. The password is stored in a scrambled (hashed) form that nobody, including us, can read. We also note the date and time you agreed to the Terms of Service and this Privacy Policy. We email you a link to confirm that the address is yours and note when you used it; until then BloodLink sends you no other email.</td></tr>
            <tr><td>Appearance settings</td><td>The text size, sidebar colour, reduce motion and high contrast choices you make under Account Settings. They only change how BloodLink looks for you.</td></tr>
            <tr><td>Submit a donor card</td><td>Your blood type and the photo or file of your ID or donor card.</td></tr>
            <tr><td>Request blood</td><td>The blood type and number of bags needed, the hospital and city, the reason, the date it is needed by, and the doctor's request or other proof document you upload.</td></tr>
            <tr><td>Donate</td><td>The blood bank records the date and blood type of your donation (one bag), the bag's number, and the drive or request it was for, or the blood bank where you gave it.</td></tr>
            <tr><td>Use your check-in code</td><td>A random code, made the first time your donor card or a drive you signed up for is shown. Its QR code lets blood bank staff find your account at a drive. The code says nothing about you by itself, and only blood bank staff can open the page it leads to.</td></tr>
            <tr><td>Sign up for a drive or offer to help a request</td><td>That you did so, and when.</td></tr>
            <tr><td>Register an organization</td><td>The organization's name, type, city, contact number, representative, storage facility details, map location and its verification document.</td></tr>
            <tr><td>Be added to an organization's staff</td><td>Your name and work email, entered by the organization's owner or a manager, your role there, who added you, and, if you are removed, when. Your actions for the organization are recorded under your name and shown in its activity log; after removal they stay there, but you can no longer sign in.</td></tr>
            <tr><td>Post a donation drive</td><td>The drive's title, date, place and street address, and optionally a contact person's name and number. These are shown to members so they can find the drive and ask about it, so enter a work number and only with that person's agreement.</td></tr>
            <tr><td>Sign in, or try to</td><td>For each attempt: the date and time, whether it worked, the IP address, a short device name such as "Chrome on Windows" (never the full browser identification), and which sign-in tab you used. A wrong email is kept only as typed, with no account attached. Never the password. You see your own history under Account Settings; administrators see every account's; an organization's owner and managers see their own team's. An administrator account is also emailed (and sees a notification) when it is signed in to from a device it has not used before, or when its sign-in is locked after repeated wrong passwords. Entries are deleted after 180 days, or with your account.</td></tr>
            <tr><td>Use the site while signed in</td><td>A record of key actions (for example "request posted" or "donor card approved") and the notifications sent to you.</td></tr>
          </tbody>
        </table>
        <p>A blood type, a medical reason and a doctor's document are sensitive personal information. We ask for them only because a blood bank cannot act on a request or accept a donor without them.</p>

        <h2 id="use">2. How we use it</h2>
        <ul>
          <li>To run your account and let you sign in.</li>
          <li>To send your blood request to the blood bank you chose, so it can review the document, confirm the priority and release units.</li>
          <li>To let blood banks verify donors and record donations.</li>
          <li>To show you your own history: requests, donations, sign-ups and activity.</li>
          <li>To notify you when something changes, such as a request being fulfilled, in BloodLink and by email unless you turn email off in Account Settings.</li>
          <li>If you have a donor card and are marked available, to tell you once after each donation when the waiting time is over and you can donate again. Press "Pause for now" on your donor card to stop these and the blood-needed messages below.</li>
          <li>If you have a donor card, are marked available and can give again, to tell you when a blood bank in your city needs blood your type can give. We use your city, blood type and last donation date for this; the person who needs the blood is never named.</li>
          <li>On the same terms, to tell you once when a blood bank posts a donation drive in your city that you could give at by its date. You can turn these off under "Tell me about new drives in my city" in Account Settings.</li>
          <li>If you sign up for a drive, to remind you the day before and again on the morning of the drive.</li>
          <li>If you post a blood request that has not been filled, to warn you the day before its need-by date, so you still have time to ask another facility.</li>
          <li>To let administrators verify organizations and donor cards and keep the platform safe.</li>
        </ul>
        <p>We do not sell your information, and we do not use it for advertising.</p>

        <h2 id="who">3. Who can see it</h2>
        <table>
          <thead><tr><th>Who</th><th>What they can see</th></tr></thead>
          <tbody>
            <tr><td>Other donors</td><td>On the open requests page they see only the need: blood type, number of bags, hospital, city, the priority the blood bank set and the needed-by date. They never see the requester's name or contact details.</td></tr>
            <tr><td>The blood bank you send a request to</td><td>Your name, your email or phone, the request details and the proof document. If you cancel the request, it is told. If you receive the same blood type on another of your requests while this one is still open, it is told that, so it can confirm you still need the bags; it is not told which blood bank released them.</td></tr>
            <tr><td>A blood bank you offer to help or whose drive you sign up for</td><td>Your name and the blood type on your donor card.</td></tr>
            <tr><td>Blood bank staff logging a donation</td><td>They can find a member by name, by the exact email the member gives them, or by scanning the member's check-in code, to attach the donation to the right account. They see your name, city, the blood type on your donor card and whether your last donation was long enough ago, never your email or phone. Messages to donors are sent by BloodLink, not by the blood bank.</td></tr>
            <tr><td>A blood bank, in its own downloads</td><td>A blood bank can download its records as a spreadsheet: the requests sent to it (with the requester's name), its stock movements, and who donated at its drives. Administrators can download organizations and requests, without the requester's name.</td></tr>
            <tr><td>Blood banks and administrators, where your name is listed</td><td>Your profile picture, if you added one. Other members never see it.</td></tr>
            <tr><td>Administrators</td><td>Account details, donor card files and organization documents, in order to verify them, and the record of actions on the platform. To look into a complaint they can also open any blood request (including which account posted it, but never its notes or document) and any donation drive (counts only, no donor names).</td></tr>
          </tbody>
        </table>
        <p>Uploaded documents are kept in private storage. They are not reachable by a public link; the site shows a request's document only to the blood bank handling it, and donor card and organization documents only to administrators who verify them.</p>

        <h2 id="location">4. Your location</h2>
        <p>Some pages can show how far a blood bank or drive is from you. This happens only if you allow it in your browser. The distance is worked out on your own device. Your location is not sent to BloodLink and is not saved. You can withdraw the permission in your browser at any time.</p>

        <h2 id="others">5. Other services the site relies on</h2>
        <ul>
          <li><strong>Maps.</strong> Map images come from OpenStreetMap. When a map loads, their servers receive your device's internet address, as with any website. When you type a city or address on Find a Drive, or an organization searches for a place while posting a drive, the words typed are sent to OpenStreetMap's search service.</li>
          <li><strong>Fonts, icons and scripts.</strong> BloodLink serves these itself; no outside content network is contacted for them.</li>
          <li><strong>Email.</strong> Notification emails are sent through the mail service the site is set up with, which receives your email address and the message.</li>
          <li><strong>Google Calendar.</strong> Only if you click "Google Calendar" on a drive: your browser opens Google with that drive's public details (name, date, place). BloodLink sends nothing about you. The ".ics" calendar file is made by BloodLink and goes only to your device.</li>
          <li><strong>Google Maps and Street View.</strong> Only if you click "Street View" or "Google Maps" on a drive: your browser opens Google Maps at the drive's map pin. BloodLink sends nothing about you, and no Google code runs on BloodLink's pages.</li>
          <li><strong>Cookies.</strong> BloodLink uses only essential cookies, to keep you signed in and to protect forms. It does not use advertising or tracking cookies.</li>
          <li><strong>Files saved on your device.</strong> Your browser keeps copies of BloodLink's public files (styles, scripts, icons, pictures from these pages) and a "You're offline" page, so the site opens faster and can tell you when the connection drops. Organization and administrator pages are never kept this way. If you are a member, the last copy of your own dashboard, drives, requests, donation history and donor card you viewed is also kept on your device, so they still open without a connection; a kept page is marked "Saved copy", may be out of date, and cannot send anything. Those copies are deleted when you sign out, when someone else signs in on the same device, after 7 days, or when you choose "Remove saved pages" in Account Settings, and they are never sent anywhere. Signing out also tells your browser to clear the BloodLink pages it has stored. If you are a member, your check-in code (the same one in your check-in QR) is also kept on your phone while you are signed in, so the QR can be shown at a drive without a connection; it stays on your phone and is removed when you sign out or choose "Remove from this phone". You can also install BloodLink on your home screen; it is the same website and collects nothing more.</li>
        </ul>

        <h2 id="keep">6. Storage and deletion</h2>
        <ul>
          <li>You can change your name, email, phone and city in your profile, and your password in Account Settings.</li>
          <li>You can delete your account in Account Settings. This removes your account and your donor card, and cancels your open blood requests, telling the blood bank. An organization that has nothing recorded yet is removed with its owner's account. Once it has stock, drives, requests or staff, the owner's account cannot be deleted; an administrator can suspend the organization instead.</li>
          <li>Blood requests and donation records are kept after an account is deleted, with the name removed from them. Blood banks need these records to trace where each unit of blood came from and where it went.</li>
          <li>The record of actions on the platform keeps the wording of past entries, which can include a name or email address, also after the account is deleted.</li>
          <li>We keep information for as long as the account exists, or as long as a blood bank needs the related record.</li>
        </ul>

        <h2 id="rights">7. Your rights</h2>
        <p>Under the Data Privacy Act you have the right to be informed about how your data is used, to see it, to correct it, to object to its use, to have it erased or blocked, and to complain to the National Privacy Commission. Most of these you can do yourself from your profile and Account Settings. For anything else, contact us.</p>

        <h2 id="contact">8. Contact</h2>
        @if ($supportEmail)
          <p>Questions about this policy or about your information: <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.</p>
        @else
          <p>BloodLink has not published a support address yet. Until it does, ask the blood bank or organization you are dealing with.</p>
        @endif
        <p>See also our <a href="{{ route('terms') }}">Terms of Service</a>.</p>
      </div>
    </div>
  </main>
</x-layouts.site>

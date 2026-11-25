{{--
    Account Settings (members): the pages BloodLink keeps on this device so they open without a connection
    (public/sw.js, SAVED_PATHS), and a button that deletes them now. They are also deleted when you sign out,
    when someone else signs in on this device, and after 7 days.
--}}
<div class="fda-panel mb-3" style="height:auto;" id="savedPages">
    <h2><i class="ph ph-cloud-slash"></i> Pages saved on this device</h2>
    <p class="hint">So your dashboard, drives, requests, donation history and donor card still open when you have no signal, BloodLink keeps the last copy you viewed on this device only. It is marked "Saved copy", may be out of date, and cannot send anything. Signing out removes these copies, and you can remove them now.</p>
    <button type="button" class="fda-btn" data-clear-saved-pages><i class="ph ph-trash"></i> Remove saved pages</button>
    <p class="in-note mt-2 mb-0" data-saved-pages-done role="status" hidden style="font-size:.86rem;color:var(--bl-text-2);"><i class="ph-fill ph-check-circle" aria-hidden="true" style="color:#2E7D42;"></i> Removed. Pages you open from now on are saved again.</p>
</div>

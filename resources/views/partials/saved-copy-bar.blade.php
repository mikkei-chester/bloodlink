{{--
    "You are looking at a saved copy": shown (by resources/js/app.js) only when the service worker answered a
    member's page from the copy it kept on this phone because the live page could not load
    (it writes data-saved-at on <html>; see public/sw.js). Hidden otherwise. While it shows, forms are not sent.
    The member dashboard includes it itself (['inline' => true], under its header band) and the layout skips it
    there: on phones the band continues the top bar, and a bar above it would cut the two apart.
--}}
@if (($inline ?? false) || ! request()->routeIs('dashboard'))
<div class="saved-copy-bar" id="savedCopyBar" role="status" hidden>
    <i class="ph ph-cloud-slash" aria-hidden="true"></i>
    <p>
        <strong>Saved copy</strong> from <span data-saved-when></span>. It may be out of date, and nothing can be sent until BloodLink is reachable again.
    </p>
    <button type="button" class="saved-copy-retry" data-saved-retry>Try again</button>
</div>
@endif

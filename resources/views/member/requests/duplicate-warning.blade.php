{{--
    Shown on the request form (and again on its review step) when the member already has an open request
    for the chosen blood type. It only warns: the new one may be for another patient. The page script
    fills in the list and shows it.
--}}
<div class="ob-alert ob-alert-warning mb-3" data-duplicate role="status" hidden>
    <i class="ph-fill ph-warning" aria-hidden="true"></i>
    <div>
        <div>You already have an open request for <span data-duplicate-type></span>.</div>
        <div style="font-weight:400;" data-duplicate-list></div>
        <div style="font-weight:400;">If this is for the same need, check it in <a href="{{ route('ui.my-requests') }}" style="color:inherit; text-decoration:underline;">My Requests</a> first. If it is a different need, you can still send this one.</div>
    </div>
</div>

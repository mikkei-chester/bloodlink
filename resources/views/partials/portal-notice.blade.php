{{--
    One-off note after signing in on a login tab that does not match the account
    (AuthenticatedSessionController::store flashes `portal_notice`). Included by the three signed-in layouts.
--}}
@if (session('portal_notice'))
    <div class="alert alert-info d-flex align-items-start gap-2 mb-3" role="status">
        <i class="ph-fill ph-info mt-1" aria-hidden="true"></i>
        <span>{{ session('portal_notice') }}</span>
    </div>
@endif

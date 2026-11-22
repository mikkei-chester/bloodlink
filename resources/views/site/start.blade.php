{{--
    Where a guest lands when the installed app opens (Site\StartController, the manifest's start_url):
    three ways in, instead of dropping the person on the sign-in form. Signed-in people never see it;
    the controller sends them to their own portal. Self-contained look in public/css/start.css; it
    does not load site.css or landingPage.css.
--}}
<x-guest-layout>
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/start.css') }}">
    @endpush

    <main class="start-shell">
        <div class="start-card">
            <div class="start-brand">
                <span class="start-mark" aria-hidden="true"><x-brand-mark size="44" /></span>
                <h1 class="start-name">{{ strtoupper(config('app.name', 'BloodLink')) }}</h1>
                <p class="start-tagline">Give blood. Find blood. Connect with the people and places that need it.</p>
            </div>

            <nav class="start-actions" aria-label="Get started">
                <a href="{{ route('login') }}" class="btn btn-primary btn-lg start-btn">
                    <i class="ph ph-sign-in" aria-hidden="true"></i> Sign in
                </a>
                <a href="{{ route('register') }}" class="btn btn-outline-primary btn-lg start-btn">
                    <i class="ph ph-user-plus" aria-hidden="true"></i> Create a donor or requester account
                </a>
                <a href="{{ route('auth.registerOrganization') }}" class="btn btn-outline-primary btn-lg start-btn">
                    <i class="ph ph-buildings" aria-hidden="true"></i> Register a hospital or blood bank
                </a>
            </nav>

            <p class="start-foot">
                Just looking? <a href="{{ route('find-drive') }}">Find a blood drive</a> without an account.
            </p>
            <p class="start-legal">
                <a href="{{ route('terms') }}">Terms</a> &middot; <a href="{{ route('privacy') }}">Privacy</a>
            </p>
        </div>
    </main>
</x-guest-layout>

{{--
    The signed-in app's typeface: Plus Jakarta Sans, self-hosted (public/vendor/fonts), the same face as the public site,
    so a person moving between the two does not see the letters change. To go back to the system font, delete this
    @include from the three signed-in layouts; nothing else depends on it. Chart.js text keeps its own default.
--}}
<link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
<style>
    :root { --bs-body-font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
    body { font-family: var(--bs-body-font-family); }
</style>

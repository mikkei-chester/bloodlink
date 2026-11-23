{{--
    Chart.js (205 KB), loaded only by a page that draws a chart. It used to sit in the organization and admin
    layouts, so every page of those portals downloaded, parsed and ran it for nothing. Include this before the
    page's own chart script (the `@push('scripts')` that calls `new Chart`); `@once` keeps it to one copy when a
    page includes it from two places (the demand panel and the admin dashboard both do).

    @include('partials.chartjs')
--}}
@once
    @push('scripts')
        <script src="{{ asset('vendor/chart.js-4.4.4/chart.umd.min.js') }}"></script>
    @endpush
@endonce

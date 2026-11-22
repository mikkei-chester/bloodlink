<x-layouts.organization heading="Insights" subheading="What your own records show about requests, drive sign-ups and stock">

    @include('organization.partials.ui')

    <div class="ob" style="max-width: 62rem; margin: 0 auto;">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">{{ $org->org_name }}</div>
                <h1>Insights</h1>
                <p class="ob-head-sub">Counted from {{ $org->org_name }}'s own records over the period you pick. These describe what happened; they never change how a request is handled.</p>
            </div>
        </div>

        @include('partials.insights-body')
    </div>

</x-layouts.organization>

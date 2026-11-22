<x-layouts.admin heading="Insights" subheading="What the platform's own records show">

    @include('admin.partials.ui')

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Admin console</div>
                <h1>Insights</h1>
                <p class="ob-head-sub">Counted from every organization's records over the period you pick. These describe what happened; they never rank an organization or change how a request is handled.</p>
            </div>
        </div>

        @include('partials.insights-body')
    </div>

</x-layouts.admin>

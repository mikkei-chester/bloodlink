<x-layouts.admin heading="Sign-ins" subheading="Who signed in, who failed, and from where">

    @php $isFiltered = $result || $search !== '' || $days !== 30; @endphp

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Admin console</div>
                <h1>Sign-ins</h1>
                <p class="ob-head-sub">{{ number_format($events->total()) }} attempt{{ $events->total() === 1 ? '' : 's' }} in the last {{ $days }} day{{ $days === 1 ? '' : 's' }}{{ $isFiltered ? ' matching the filters' : '' }}, newest first. Kept for {{ $retention }} days.</p>
            </div>
        </div>

        @include('admin.partials.ui')
        @include('partials.sign-in-summary', ['showUnknown' => true])

        <div class="ob-panel">
            <form method="GET" action="{{ route('admin.sign-ins.index') }}" class="ad-toolbar mt-0">
                <input type="search" name="q" class="ob-input form-control search" placeholder="Search a name, email or IP address..." value="{{ $search }}" aria-label="Search sign-ins">
                <select name="result" class="ob-input form-select" style="width:auto;" aria-label="Result">
                    <option value="">All results</option>
                    @foreach (\App\Models\LoginEvent::RESULTS as $key => [$label])
                        <option value="{{ $key }}" @selected($result === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="days" class="ob-input form-select" style="width:auto;" aria-label="Period">
                    @foreach ([1 => 'Last 24 hours', 7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'] as $value => $label)
                        <option value="{{ $value }}" @selected($days === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="ob-btn ob-btn-primary"><i class="ph ph-funnel"></i> Filter</button>
                @if ($isFiltered)
                    <a href="{{ route('admin.sign-ins.index') }}" class="ob-btn">Clear</a>
                @endif
            </form>

            @include('partials.sign-in-table', ['showAccount' => true, 'accountLink' => true, 'emptyText' => $isFiltered ? 'No sign-ins match these filters.' : 'No sign-ins recorded yet.'])
        </div>

        <div class="mt-3 ob-pagination">{{ $events->links() }}</div>

    </div>

</x-layouts.admin>

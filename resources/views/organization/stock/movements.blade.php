<x-layouts.organization heading="Stock Movements" subheading="Every unit in and out of stock">

    <div class="ob">

        <a href="{{ route('organization.stock.index') }}" class="ob-back"><i class="bi bi-chevron-left"></i> Back to blood stock</a>

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">{{ $org->org_name }}</div>
                <h1>Stock movements</h1>
                <p class="ob-head-sub">{{ number_format($movements->total()) }} movement{{ $movements->total() === 1 ? '' : 's' }}{{ $type || $bloodType ? ' match the filter' : ' on record' }}. Every intake, dispatch and discard is logged by the system.</p>
            </div>

            <a href="{{ route('organization.exports.movements') }}" class="ob-btn"><i class="bi bi-filetype-csv"></i> Export CSV</a>
            <form method="GET" action="{{ route('organization.stock.movements') }}" class="d-flex gap-2 flex-wrap">
                <select name="type" class="ob-input form-select" style="width:auto;" aria-label="Movement type">
                    <option value="">All types</option>
                    @foreach ($types as $option)
                        <option value="{{ $option }}" @selected($type === $option)>{{ \App\Models\StockMovement::LABELS[$option] ?? ucfirst(strtolower($option)) }}</option>
                    @endforeach
                </select>
                <select name="blood_type" class="ob-input form-select" style="width:auto;" aria-label="Blood type">
                    <option value="">All blood types</option>
                    @foreach ($bloodTypes as $option)
                        <option value="{{ $option }}" @selected($bloodType === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <button type="submit" class="ob-btn ob-btn-primary">Filter</button>
                @if ($type || $bloodType)
                    <a href="{{ route('organization.stock.movements') }}" class="ob-btn">Clear</a>
                @endif
            </form>
        </div>

        @include('organization.partials.ui')

        <div class="ob-panel">
            <div class="table-responsive">
                <table class="ob-table">
                    <thead>
                        <tr>
                            <th>Blood type</th>
                            <th>Movement</th>
                            <th>Units</th>
                            <th>Reference</th>
                            <th>Recorded by</th>
                            <th>When</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($movements as $mv)
                            <tr>
                                <td><span class="ob-bt">{{ $mv->blood_type }}</span></td>
                                <td>{{ $mv->label }}</td>
                                <td style="font-weight:700; font-variant-numeric: tabular-nums;">{{ $mv->change > 0 ? '+' : '' }}{{ $mv->change }}</td>
                                <td class="ob-muted">{{ $mv->reference ?? '—' }}</td>
                                <td>{{ $mv->actor?->name ?? 'System' }}</td>
                                <td class="ob-muted" title="{{ $mv->created_at->diffForHumans() }}">{{ $mv->created_at->toDisplay()->format('M j, Y · g:i A') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center ob-muted py-4">No stock movements {{ $type || $bloodType ? 'match this filter' : 'yet' }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3 ob-pagination">{{ $movements->links() }}</div>

    </div>

</x-layouts.organization>

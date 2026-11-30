<x-layouts.admin heading="Requests" subheading="Blood requests across every organization">

    @php
        $statusBadges = [
            'open' => ['Pending', 'ob-badge-amber'],
            'awaiting_stock' => ['Awaiting stock', 'ob-badge-blue'],
            'fulfilled' => ['Fulfilled', 'ob-badge-green'],
            'expired' => ['Expired', 'ob-badge-grey'],
            'cancelled' => ['Cancelled', 'ob-badge-grey'],
        ];
        $isFiltered = $status || $type || $organizationId || $search !== '';
        $tabs = ['' => ['All', $counts->sum()]];
        foreach (\App\Support\RequestStatuses::FILTERS as $key) {
            $tabs[$key] = [$statusBadges[$key][0], (int) ($counts[$key] ?? 0)];
        }
        // Tabs keep the other filters, so a count always matches what the tab then shows.
        $keep = array_filter(['type' => $type, 'organization' => $organizationId, 'q' => $search], fn ($v) => $v !== null && $v !== '');
    @endphp

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Admin console</div>
                <h1>Requests</h1>
                <p class="ob-head-sub">
                    {{ number_format($requests->total()) }} request{{ $requests->total() === 1 ? '' : 's' }}{{ $isFiltered ? ' match the filters' : ' sent to organizations' }}.
                    Read-only: only the blood bank handling a request can change it, and nobody's name is listed here.
                </p>
            </div>
            <a href="{{ route('admin.exports.requests') }}" class="ob-btn"><i class="ph ph-file-csv"></i> Export CSV</a>
        </div>

        @include('admin.partials.ui')

        <div class="ob-panel">
            <div class="ad-tabs mb-3">
                @foreach ($tabs as $key => [$label, $count])
                    <a href="{{ route('admin.requests.index', $keep + ($key ? ['status' => $key] : [])) }}" class="ad-tab {{ ($status ?? '') === $key ? 'active' : '' }}" @if (($status ?? '') === $key) aria-current="true" @endif>
                        {{ $label }} <span class="cnt">{{ $count }}</span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.requests.index') }}" class="ad-toolbar mt-0">
                @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                <input type="search" name="q" class="ob-input form-control search" value="{{ $search }}" placeholder="Request number, hospital or city..." aria-label="Search by request number, hospital or city">
                <select name="type" class="ob-input form-select" style="width:auto;" aria-label="Blood type needed">
                    <option value="">Any blood type</option>
                    @foreach ($bloodTypes as $bt)
                        <option value="{{ $bt }}" @selected($type === $bt)>{{ $bt }}</option>
                    @endforeach
                </select>
                <select name="organization" class="ob-input form-select" style="width:auto; max-width:16rem;" aria-label="Organization">
                    <option value="">Any organization</option>
                    @foreach ($organizations as $id => $name)
                        <option value="{{ $id }}" @selected($organizationId === $id)>{{ $name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="ob-btn ob-btn-primary"><i class="ph ph-funnel"></i> Filter</button>
                @if ($isFiltered)
                    <a href="{{ route('admin.requests.index') }}" class="ob-btn">Clear</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="ob-table">
                    <thead>
                        <tr>
                            <th>Request</th>
                            <th>Organization</th>
                            <th>Blood</th>
                            <th>Priority</th>
                            <th>Where</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($requests as $req)
                            @php [$statusLabel, $statusClass] = $statusBadges[$req->status] ?? [ucfirst($req->status), 'ob-badge-grey']; @endphp
                            <tr id="request-{{ $req->id }}">
                                <td>
                                    <a href="{{ route('admin.requests.show', $req) }}" class="ad-name">#{{ $req->id }}</a>
                                    <div class="ob-muted" title="{{ $req->created_at->diffForHumans() }}">{{ $req->created_at->toDisplay()->format('M j, Y') }}</div>
                                </td>
                                <td>{{ $req->organization->org_name ?? 'Deleted organization' }}</td>
                                <td><span class="ob-bt">{{ $req->blood_type_needed }}</span> <span class="ob-muted">&times; {{ $req->units_needed }}</span></td>
                                <td>{{ $req->effective_urgency ? ucfirst($req->effective_urgency) : 'Not set yet' }}</td>
                                <td>
                                    {{ $req->hospital_location ?: 'Not given' }}
                                    <div class="ob-muted">{{ $req->city }}</div>
                                </td>
                                <td><span class="ob-badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                                <td class="text-end"><a href="{{ route('admin.requests.show', $req) }}" class="ob-btn ob-btn-sm">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center ob-muted py-4">{{ $isFiltered ? 'No requests match these filters.' : 'No blood requests have been sent yet.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3 ob-pagination">{{ $requests->links() }}</div>

    </div>

</x-layouts.admin>

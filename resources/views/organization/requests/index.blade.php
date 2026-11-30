<x-layouts.organization heading="Blood Requests" subheading="Review, prioritize, and dispatch incoming blood requests">

    @php
        $statusBadges = [
            'open' => ['Pending', 'ob-badge-amber'],
            'awaiting_stock' => ['Awaiting stock', 'ob-badge-blue'],
            'fulfilled' => ['Fulfilled', 'ob-badge-green'],
            'expired' => ['Expired', 'ob-badge-grey'],
            'cancelled' => ['Cancelled', 'ob-badge-grey'],
        ];

        $filterStatus = request('status', 'all');
        $filterUrgency = request('urgency', 'all');
        $filterType = request('blood_type', 'all');
        $filterSearch = request('search', '');
        $isFiltered = $filterStatus !== 'all' || $filterUrgency !== 'all' || $filterType !== 'all' || $filterSearch;

        $tabs = [
            'all' => 'All',
            'open' => 'Pending',
            'awaiting_stock' => 'Awaiting stock',
            'fulfilled' => 'Fulfilled',
            'expired' => 'Expired',
            'cancelled' => 'Cancelled',
        ];
    @endphp

    <style>
        /* Status tabs with counts */
        .br-tabs { display: flex; gap: .4rem; flex-wrap: wrap; }
        .br-tab { display: inline-flex; align-items: center; gap: .45rem; border: 1px solid var(--bl-border-strong); background: #fff; color: var(--bl-text-2); font-size: .82rem; font-weight: 600; padding: .4rem .8rem; border-radius: 999px; text-decoration: none; }
        .br-tab:hover { border-color: #7A231D; color: #7A231D; }
        .br-tab.active { background: #7A231D; border-color: #7A231D; color: #fff; }
        .br-tab .cnt { font-size: .72rem; font-weight: 700; background: var(--bl-neutral); color: var(--bl-text-2); border-radius: 999px; padding: 0 .45rem; font-variant-numeric: tabular-nums; }
        .br-tab.active .cnt { background: rgba(255,255,255,.22); color: #fff; }

        .br-toolbar { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; margin: .9rem 0; }
        .br-toolbar .search { flex: 1 1 220px; }

        .br-name { font-weight: 700; color: var(--bl-text); text-decoration: none; }
        a.br-name:hover { color: #7A231D; }
        .br-links a { font-size: .78rem; font-weight: 600; color: #7A231D; text-decoration: none; margin-right: .7rem; white-space: nowrap; }
        .br-links a:hover { text-decoration: underline; }
        .br-urgent { color: #7A231D; font-weight: 700; }
        .br-action-select { border: 1px solid var(--bl-border-strong); border-radius: 8px; font-size: .8rem; padding: .3rem 1.8rem .3rem .6rem; width: auto; }
    </style>

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">{{ $org->org_name }} &middot; {{ now()->toDisplay()->format('l, F j') }}</div>
                <h1>Blood requests</h1>
                <p class="ob-head-sub">
                    @if (($counts['open'] ?? 0) > 0)
                        {{ $counts['open'] }} pending. Confirm a request's priority first; dispatch unlocks after that.
                    @else
                        No requests are pending. A request expires on the date its requester set.
                    @endif
                </p>
            </div>
            <a href="{{ route('organization.exports.requests') }}" class="ob-btn"><i class="ph ph-file-csv"></i> Export CSV</a>
            <a href="{{ route('organization.stock.index') }}" class="ob-btn"><i class="ph ph-drop-half"></i> Check stock</a>
        </div>

        @include('organization.partials.ui')

        <div class="ob-panel">

            <!-- Status tabs -->
            <div class="br-tabs">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('organization.requests.index', array_merge(request()->query(), ['status' => $key, 'page' => null])) }}"
                       class="br-tab {{ $filterStatus === $key ? 'active' : '' }}" @if ($filterStatus === $key) aria-current="true" @endif>
                        {{ $label }} <span class="cnt">{{ $counts[$key] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>

            <!-- Filters -->
            <form method="GET" action="{{ route('organization.requests.index') }}" class="br-toolbar">
                <input type="hidden" name="status" value="{{ $filterStatus }}">
                <input type="search" name="search" value="{{ $filterSearch }}" class="ob-input form-control search" placeholder="Search by requester name..." aria-label="Search by requester name">
                <select name="urgency" class="ob-input form-select" style="width:auto;" aria-label="Priority">
                    <option value="all" @selected($filterUrgency === 'all')>All priorities</option>
                    <option value="unset" @selected($filterUrgency === 'unset')>Not set yet</option>
                    @foreach (['low', 'medium', 'critical'] as $u)
                        <option value="{{ $u }}" @selected($filterUrgency === $u)>{{ ucfirst($u) }}</option>
                    @endforeach
                </select>
                <select name="blood_type" class="ob-input form-select" style="width:auto;" aria-label="Blood type">
                    <option value="all" @selected($filterType === 'all')>All blood types</option>
                    @foreach ($bloodTypes as $type)
                        <option value="{{ $type }}" @selected($filterType === $type)>{{ $type }}</option>
                    @endforeach
                </select>
                <button type="submit" class="ob-btn ob-btn-primary"><i class="ph ph-funnel"></i> Filter</button>
                @if ($isFiltered)
                    <a href="{{ route('organization.requests.index') }}" class="ob-btn">Clear</a>
                @endif
            </form>

            <!-- Requests -->
            <div class="table-responsive">
                <table class="ob-table">
                    <thead>
                        <tr>
                            <th>Requester</th>
                            <th>Type</th>
                            <th>Units</th>
                            <th>Urgency</th>
                            <th>Status</th>
                            <th>Needed by</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($requests as $req)
                            @php
                                [$statusLabel, $statusClass] = $statusBadges[$req->status] ?? [ucfirst($req->status), 'ob-badge-grey'];
                                $urgency = $req->effective_urgency;
                                $daysLeft = $req->expires_at ? (int) floor(now()->localDate()->diffInDays($req->expires_at->copy()->startOfDay(), false)) : null;
                                $suggested = $req->suggestedPriority();
                                $isActive = $req->isOpen();
                                // The requester got this type on another request since sending this one.
                                $checkFirst = $req->receivedElsewhereAt() !== null;
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('organization.requests.show', $req) }}" class="br-name">{{ $req->requester->name ?? 'Deleted account' }}</a>
                                    <div class="ob-muted">
                                        @if ($req->requester)
                                            {{ $req->requester->phone ?: $req->requester->email }} &middot;
                                        @endif
                                        posted {{ $req->created_at->toDisplay()->format('M j') }}
                                    </div>
                                    <div class="br-links">
                                        <a href="{{ route('organization.requests.show', $req) }}">Full details</a>
                                        @if ($req->document_path)
                                            <a href="{{ route('organization.requests.document', $req) }}" target="_blank" rel="noopener">Proof document</a>
                                        @endif
                                    </div>
                                </td>
                                <td><span class="ob-bt">{{ $req->blood_type_needed }}</span></td>
                                <td>{{ $req->units_needed }}</td>
                                <td>
                                    @if ($urgency)
                                        <div style="font-weight:600;">{{ ucfirst($urgency) }}</div>
                                        <div class="ob-muted">set by your staff</div>
                                    @else
                                        <div style="font-weight:600;">Not set</div>
                                        <div class="ob-muted">suggested {{ ucfirst($suggested) }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="ob-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                    @if ($checkFirst)
                                        <div class="br-urgent mt-1" style="font-size:.8rem;" title="This requester received {{ $req->blood_type_needed }} blood on another request. Confirm they still need these bags.">Check before releasing</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($req->expires_at)
                                        <div>{{ $req->expires_at->format('M j, Y') }}</div>
                                        @if ($isActive && $daysLeft !== null)
                                            <div class="{{ $daysLeft <= 5 ? 'br-urgent' : 'ob-muted' }}" style="font-size:.8rem;">
                                                {{ $daysLeft > 0 ? $daysLeft . ' day' . ($daysLeft === 1 ? '' : 's') . ' left' : ($daysLeft === 0 ? 'Today' : abs($daysLeft) . ' day' . (abs($daysLeft) === 1 ? '' : 's') . ' overdue') }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="ob-muted">No date set</span>
                                    @endif
                                </td>
                                <td>
                                    {{-- A closed request has nothing left to do. --}}
                                    @if (! $isActive)
                                        <span class="ob-muted">—</span>
                                    {{-- Step 1: set the priority (pre-filled with the suggestion) --}}
                                    @elseif (! $req->priority_confirmed)
                                        <form method="POST" action="{{ route('organization.requests.priority', $req) }}" class="d-flex gap-2">
                                            @csrf
                                            <select name="confirmed_urgency" class="form-select br-action-select" aria-label="Priority to confirm">
                                                @foreach (['low', 'medium', 'critical'] as $u)
                                                    <option value="{{ $u }}" @selected($suggested === $u)>{{ ucfirst($u) }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="ob-btn ob-btn-primary ob-btn-sm"><i class="ph ph-check"></i> Confirm</button>
                                        </form>
                                    {{-- Step 2: dispatch (only after priority is confirmed) --}}
                                    @else
                                        @php
                                            $availableNow = (int) ($stockByType[$req->blood_type_needed] ?? 0);
                                            $enough = $availableNow >= $req->units_needed;
                                        @endphp
                                        <div class="d-flex gap-2 flex-wrap">
                                            <form method="POST" action="{{ route('organization.requests.dispatch', $req) }}" @if ($checkFirst) data-confirm="This requester has received {{ $req->blood_type_needed }} blood on another request. Release only if they confirmed they still need these bags. Continue?" @endif>
                                                @csrf
                                                <button type="submit" class="ob-btn ob-btn-sm {{ $enough ? 'ob-btn-primary' : '' }}" title="Release units, soonest expiry first">
                                                    <i class="{{ \App\Support\Icons::classes($req->status === 'awaiting_stock' ? 'arrow-repeat' : 'box-arrow-up') }}"></i>
                                                    {{ $req->status === 'awaiting_stock' ? 'Retry dispatch' : 'Dispatch' }}
                                                </button>
                                            </form>
                                            @if ($daysLeft !== null && $daysLeft < 0)
                                                <form method="POST" action="{{ route('organization.requests.expire', $req) }}">
                                                    @csrf
                                                    <button type="submit" class="ob-btn ob-btn-sm">Mark expired</button>
                                                </form>
                                            @endif
                                        </div>
                                        <div class="ob-muted mt-1">{{ $availableNow }} of {{ $req->units_needed }} {{ $req->blood_type_needed }} in stock</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div style="font-weight:700;">No requests found</div>
                                    <div class="ob-muted">{{ $isFiltered ? 'Clear the filters to see more.' : 'Blood requests sent to your organization will appear here.' }}</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3 ob-pagination">{{ $requests->appends(request()->query())->links() }}</div>

    </div>

</x-layouts.organization>

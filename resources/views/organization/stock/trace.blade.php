<x-layouts.organization heading="Trace a Bag" subheading="Where a bag came from and where it went">

    @php
        $statusMeta = [
            'available' => ['In stock', 'ob-badge-green'],
            'used' => ['Issued', 'ob-badge-blue'],
            'expired' => ['Discarded', 'ob-badge-grey'],
            'removed' => ['Removed', 'ob-badge-amber'],
        ];
    @endphp

    <style>
        .tr-steps { list-style: none; margin: 0; padding: 0; }
        .tr-step { display: flex; gap: .8rem; padding: .7rem 0; position: relative; }
        .tr-step:not(:last-child)::before { content: ''; position: absolute; left: 17px; top: 2.6rem; bottom: -.2rem; width: 2px; background: var(--bl-track); }
        .tr-dot { width: 36px; height: 36px; border-radius: 50%; background: var(--bl-crimson-tint); color: var(--bl-crimson); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .tr-step .t { font-weight: 700; }
    </style>

    <div class="ob">

        <a href="{{ route('organization.stock.index') }}" class="ob-back"><i class="ph ph-caret-left"></i> Back to blood stock</a>

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">{{ $org->org_name }}</div>
                <h1>Trace a bag</h1>
                <p class="ob-head-sub">Find a bag by its number to see where it came from and where it went, or list every bag one donor gave you, for a recall.</p>
            </div>
        </div>

        @include('organization.partials.ui')

        <div class="row g-3 mb-3">
            <div class="col-lg-6">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head"><p class="ob-panel-title"><i class="ph ph-barcode"></i> Find a bag</p></div>
                    <form method="GET" action="{{ route('organization.stock.trace') }}" class="d-flex gap-2">
                        <label class="visually-hidden" for="bagInput">Unit number</label>
                        <input type="search" name="bag" id="bagInput" value="{{ $q }}" class="ob-input form-control" placeholder="Unit number, or its last digits" autocomplete="off" @if ($q === '' && ! $donor) autofocus @endif>
                        <button type="submit" class="ob-btn ob-btn-primary">Find</button>
                    </form>
                    <div class="ob-hint">The number on the bag's label, e.g. BL-3-2026-000012.</div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head"><p class="ob-panel-title"><i class="ph ph-arrow-counter-clockwise"></i> Look back from a donor</p></div>
                    <form method="GET" action="{{ route('organization.stock.trace') }}" id="donorForm" class="position-relative">
                        <label class="visually-hidden" for="donorSearch">Donor</label>
                        <input type="text" id="donorSearch" class="ob-input form-control" placeholder="Search by name, or the exact email the donor gives you" autocomplete="off" value="{{ $donor?->name }}">
                        <input type="hidden" name="donor" id="donorId" value="{{ $donor?->id }}">
                        <div id="donorResults" class="list-group position-absolute w-100" style="z-index: 10; display:none;"></div>
                    </form>
                    <div class="ob-hint">Lists every bag this donor gave you and where each one went. The search is recorded in your activity log.</div>
                </div>
            </div>
        </div>

        @if ($q !== '' && ! $bag)
            <div class="ob-panel mb-3">
                @if ($matches->isEmpty())
                    @include('partials.empty-state', ['icon' => 'search', 'title' => 'No bag of yours matches "'.$q.'"', 'text' => 'Check the number on the label. Only bags recorded by your organization can be traced here.'])
                @else
                    <div class="ob-panel-head"><p class="ob-panel-title">{{ $matches->count() }} bags match "{{ $q }}"</p></div>
                    @foreach ($matches as $m)
                        <a href="{{ route('organization.stock.trace', ['unit' => $m->id]) }}" class="ob-item text-decoration-none" style="color:inherit;">
                            <span class="ob-bt">{{ $m->blood_type }}</span>
                            <span class="fw-semibold me-auto">{{ $m->unit_number }}</span>
                            <span class="ob-badge {{ $statusMeta[$m->status][1] ?? 'ob-badge-grey' }}">{{ $statusMeta[$m->status][0] ?? ucfirst($m->status) }}</span>
                        </a>
                    @endforeach
                @endif
            </div>
        @endif

        @if ($bag)
            <div class="ob-panel mb-3" id="bagHistory">
                <div class="ob-panel-head">
                    <p class="ob-panel-title"><span class="ob-bt">{{ $bag->blood_type }}</span> {{ $bag->unit_number }}</p>
                    <span class="ob-badge {{ $statusMeta[$bag->status][1] ?? 'ob-badge-grey' }}">{{ $statusMeta[$bag->status][0] ?? ucfirst($bag->status) }}</span>
                </div>
                <p class="ob-muted">{{ $bag->volume_ml }} mL of whole blood.</p>
                <ol class="tr-steps">
                    @foreach ($history as $step)
                        <li class="tr-step">
                            <span class="tr-dot"><i class="{{ \App\Support\Icons::classes($step['icon']) }}" aria-hidden="true"></i></span>
                            <div>
                                <div class="t">
                                    @if ($step['link'])<a href="{{ $step['link'] }}" class="ob-link">{{ $step['title'] }}</a>@else{{ $step['title'] }}@endif
                                </div>
                                @if ($step['detail'])<div>{{ $step['detail'] }}</div>@endif
                                @if ($step['date'])<div class="ob-muted">{{ $step['date'] }}</div>@endif
                            </div>
                        </li>
                    @endforeach
                </ol>
                @if ($bag->donor)
                    <a href="{{ route('organization.stock.trace', ['donor' => $bag->donor_id]) }}" class="ob-btn ob-btn-sm mt-2"><i class="ph ph-arrow-counter-clockwise"></i> Every bag from {{ $bag->donor->name }}</a>
                @endif
            </div>
        @endif

        @if ($donor)
            <div class="ob-panel mb-3" id="lookBack">
                <div class="ob-panel-head">
                    <p class="ob-panel-title"><i class="ph ph-user"></i> {{ $donor->name }}</p>
                    <span class="ob-muted">{{ $donorBags->count() }} bag{{ $donorBags->count() === 1 ? '' : 's' }} given to you</span>
                </div>
                @if ($donorBags->isEmpty())
                    @include('partials.empty-state', ['icon' => 'droplet', 'title' => 'No bags from this donor', 'text' => 'Nothing they gave was recorded by your organization as theirs. Walk-in bags have no account linked.'])
                @else
                    @php $inStock = $donorBags->where('status', 'available'); @endphp
                    @if ($inStock->isNotEmpty())
                        <div class="ob-alert ob-alert-warning" role="note"><i class="ph-fill ph-warning"></i>
                            <span>{{ $inStock->count() }} of these {{ $inStock->count() === 1 ? 'is' : 'are' }} still in stock. If they must not be used, take them out with
                                <a href="{{ route('organization.stock.count', ['blood_type' => $inStock->first()->blood_type]) }}" class="ob-link">Correct a count</a> (reason: Other).</span>
                        </div>
                    @endif
                    <div class="table-responsive">
                        <table class="ob-table">
                            <thead><tr><th>Bag</th><th>Received</th><th>Status</th><th>Where it went</th></tr></thead>
                            <tbody>
                                @foreach ($donorBags as $b)
                                    <tr>
                                        <td><a href="{{ route('organization.stock.trace', ['unit' => $b->id]) }}" class="ob-link">{{ $b->unit_number }}</a> <span class="ob-bt">{{ $b->blood_type }}</span></td>
                                        <td class="ob-muted">{{ $b->created_at->toDisplay()->format('M j, Y') }}</td>
                                        <td><span class="ob-badge {{ $statusMeta[$b->status][1] ?? 'ob-badge-grey' }}">{{ $statusMeta[$b->status][0] ?? ucfirst($b->status) }}</span></td>
                                        <td>
                                            @if ($b->dispatchedRequest)
                                                <a href="{{ route('organization.requests.show', $b->dispatchedRequest) }}" class="ob-link">Request #{{ $b->dispatchedRequest->id }}</a>
                                                <span class="ob-muted">{{ $b->dispatchedRequest->hospital_location }}</span>
                                            @elseif ($b->status === 'used')
                                                <span class="ob-muted">Outside a BloodLink request</span>
                                            @else
                                                <span class="ob-muted">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            // Donor picker: the same search as Record intake; choosing a donor opens their look-back.
            const input = document.getElementById('donorSearch');
            const idField = document.getElementById('donorId');
            const results = document.getElementById('donorResults');
            const form = document.getElementById('donorForm');
            let debounce;

            input.addEventListener('input', () => {
                clearTimeout(debounce);
                const q = input.value.trim();
                if (q.length < 2) { results.style.display = 'none'; return; }
                debounce = setTimeout(() => {
                    fetch(`{{ route('organization.donors.search') }}?q=${encodeURIComponent(q)}`, { headers: { 'Accept': 'application/json' } })
                        .then((res) => { if (!res.ok) throw new Error(res.status); return res.json(); })
                        .then((records) => {
                            results.replaceChildren();
                            if (records.length === 0) {
                                const none = document.createElement('div');
                                none.className = 'list-group-item ob-muted';
                                none.textContent = 'No member matches.';
                                results.append(none);
                            }
                            records.forEach((record) => {
                                const item = document.createElement('button');
                                item.type = 'button';
                                item.className = 'list-group-item list-group-item-action';
                                item.textContent = `${record.display} · ${record.city || 'City not set'}`;
                                item.addEventListener('click', () => {
                                    idField.value = record.id;
                                    input.value = record.name;
                                    results.style.display = 'none';
                                    form.submit();
                                });
                                results.append(item);
                            });
                            results.style.display = 'block';
                        })
                        .catch(() => {
                            const failed = document.createElement('div');
                            failed.className = 'list-group-item text-danger';
                            failed.textContent = 'Couldn\'t search right now. Try again.';
                            results.replaceChildren(failed);
                            results.style.display = 'block';
                        });
                }, 300);
            });

            document.addEventListener('click', (e) => {
                if (!results.contains(e.target) && e.target !== input) results.style.display = 'none';
            });
        })();
    </script>
    @endpush

</x-layouts.organization>

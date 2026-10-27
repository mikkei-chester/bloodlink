<x-layouts.organization heading="Correct a Count" subheading="Compare the bags on record with the shelf">

    <div class="ob">

        <a href="{{ route('organization.stock.index') }}" class="ob-back"><i class="bi bi-chevron-left"></i> Back to blood stock</a>

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">{{ $org->org_name }}</div>
                <h1>Correct a count</h1>
                <p class="ob-head-sub">Tick the bags that are not on the shelf or cannot be used. They leave stock with the reason you give, and the change is logged under your name.</p>
            </div>
        </div>

        @include('organization.partials.ui')

        @if ($mismatches !== [])
            <div class="ob-panel mb-3" id="counterPanel">
                <div class="ob-panel-head">
                    <p class="ob-panel-title"><i class="bi bi-exclamation-triangle-fill"></i> Counter out of step</p>
                </div>
                <p class="ob-muted">The stock counter should always equal the bags on record. These do not, so the stock page shows the wrong number. Fixing sets the counter to the bags on record.</p>
                <div class="d-flex flex-column gap-2">
                    @foreach ($mismatches as $type => [$counter, $available])
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="ob-bt">{{ $type }}</span>
                            <span>Counter says {{ $counter }}, {{ $available }} bag{{ $available === 1 ? '' : 's' }} on record</span>
                            <form method="POST" action="{{ route('organization.stock.count.counter') }}" class="ms-auto" data-confirm="Set the {{ $type }} counter to {{ $available }}?">
                                @csrf
                                <input type="hidden" name="blood_type" value="{{ $type }}">
                                <button type="submit" class="ob-btn ob-btn-sm">Fix the {{ $type }} counter</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="d-flex flex-wrap gap-2 mb-3" role="navigation" aria-label="Blood type">
            @foreach ($bloodTypes as $type)
                <a href="{{ route('organization.stock.count', ['blood_type' => $type]) }}"
                   class="ob-btn ob-btn-sm {{ $type === $bloodType ? 'ob-btn-primary' : '' }}"
                   @if ($type === $bloodType) aria-current="page" @endif>
                    {{ $type }} <span style="opacity:.75;">({{ (int) ($bagsByType[$type] ?? 0) }})</span>
                </a>
            @endforeach
        </div>

        <div class="ob-panel">
            <div class="ob-panel-head">
                <p class="ob-panel-title"><i class="bi bi-clipboard-check"></i> {{ $bloodType }} bags on record</p>
                <span class="ob-muted">{{ $bags->count() }} bag{{ $bags->count() === 1 ? '' : 's' }}, nearest expiry first</span>
            </div>

            @if ($bags->isEmpty())
                @include('partials.empty-state', [
                    'icon' => 'droplet',
                    'title' => "No {$bloodType} bags on record",
                    'text' => 'Found bags the system does not know about? Add them with Record intake.',
                ])
            @else
                <form method="POST" action="{{ route('organization.stock.count.correct') }}" id="countForm" data-confirm="Take the ticked {{ $bloodType }} bags out of stock?">
                    @csrf
                    <input type="hidden" name="blood_type" value="{{ $bloodType }}">

                    <div class="table-responsive">
                        <table class="ob-table">
                            <thead>
                                <tr>
                                    <th style="width:1%;"><input type="checkbox" class="form-check-input" id="countSelectAll" aria-label="Tick every bag"></th>
                                    <th>Bag</th>
                                    <th>Expires</th>
                                    <th>Source</th>
                                    <th>Volume</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bags as $bag)
                                    <tr>
                                        <td><input type="checkbox" class="form-check-input" name="unit_ids[]" value="{{ $bag->id }}" id="bag{{ $bag->id }}" @checked(in_array((string) $bag->id, old('unit_ids', []), true))></td>
                                        <td><label for="bag{{ $bag->id }}" style="font-weight:600;">{{ $bag->unit_number }}</label></td>
                                        <td class="{{ $bag->expires_at->lt(now()->localDate()) ? 'text-danger' : 'ob-muted' }}">{{ $bag->expires_at->format('M j, Y') }}</td>
                                        <td class="ob-muted">{{ ucfirst(str_replace('_', ' ', $bag->source)) }}@if ($bag->donor) &middot; {{ $bag->donor->name }}@endif</td>
                                        <td class="ob-muted">{{ $bag->volume_ml }} mL</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @error('unit_ids')<div class="text-danger small mt-2">{{ $message }}</div>@enderror

                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label class="ob-label" for="countReason">Reason</label>
                            <select name="reason" id="countReason" class="ob-input form-select" required>
                                @foreach ($reasons as $value => $label)
                                    <option value="{{ $value }}" @selected(old('reason') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="ob-label" for="countNote">Note <span class="ob-muted">(needed for Other)</span></label>
                            <input type="text" name="note" id="countNote" value="{{ old('note') }}" maxlength="150" class="ob-input form-control" placeholder="e.g. bag cracked in the refrigerator">
                            @error('note')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <p class="ob-hint">Expired bags are better taken out with Discard on the stock page, so they count as wastage.</p>
                    <button type="submit" class="ob-btn ob-btn-primary"><i class="bi bi-dash-circle"></i> Take ticked bags out of stock</button>
                </form>
            @endif
        </div>

    </div>

    @push('scripts')
    <script>
        (function () {
            document.querySelectorAll('form[data-confirm]').forEach((form) => {
                form.addEventListener('submit', (e) => {
                    if (!confirm(form.dataset.confirm)) e.preventDefault();
                });
            });

            const all = document.getElementById('countSelectAll');
            if (all) {
                const boxes = document.querySelectorAll('input[name="unit_ids[]"]');
                all.addEventListener('change', () => boxes.forEach((b) => { b.checked = all.checked; }));
            }
        })();
    </script>
    @endpush

</x-layouts.organization>

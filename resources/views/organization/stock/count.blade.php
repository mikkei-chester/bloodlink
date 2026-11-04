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
                <form method="POST" action="{{ route('organization.stock.count.correct') }}" id="countForm" data-blood-type="{{ $bloodType }}">
                    @csrf
                    <input type="hidden" name="blood_type" value="{{ $bloodType }}">

                    @if ($bags->count() > 8)
                        <div class="mb-2" style="max-width: 320px;">
                            <label class="ob-label" for="bagFilter">Find a bag number</label>
                            <input type="search" id="bagFilter" class="ob-input form-control" placeholder="e.g. 000123" autocomplete="off" inputmode="search">
                        </div>
                    @endif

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
                                    <tr data-bag="{{ strtolower($bag->unit_number) }}">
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
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <button type="submit" class="ob-btn ob-btn-primary" id="countSubmit" @disabled(old('unit_ids') === null)><i class="bi bi-dash-circle"></i> Take ticked bags out of stock</button>
                        <span class="ob-muted" id="countTicked" role="status" aria-live="polite">Tick the bags that are not on the shelf.</span>
                    </div>
                </form>
            @endif
        </div>

    </div>

    @push('scripts')
    <script>
        (function () {
            // Counter fixes: confirm, then show the button as working so it is not pressed twice.
            document.querySelectorAll('form[data-confirm]').forEach((form) => {
                form.addEventListener('submit', (e) => {
                    if (!confirm(form.dataset.confirm)) { e.preventDefault(); return; }
                    form.querySelector('button[type="submit"]').disabled = true;
                });
            });

            const form = document.getElementById('countForm');
            if (!form) return;

            const boxes = [...form.querySelectorAll('input[name="unit_ids[]"]')];
            const all = document.getElementById('countSelectAll');
            const submit = document.getElementById('countSubmit');
            const ticked = document.getElementById('countTicked');
            const reason = document.getElementById('countReason');
            const note = document.getElementById('countNote');
            const bagWord = (n) => n === 1 ? 'bag' : 'bags';

            // The button only works once a bag is ticked, and says how many (error prevention, feedback).
            function sync() {
                const n = boxes.filter((b) => b.checked).length;
                submit.disabled = n === 0;
                submit.lastChild.textContent = n === 0 ? ' Take ticked bags out of stock' : ` Take ${n} ${bagWord(n)} out of stock`;
                ticked.textContent = n === 0 ? 'Tick the bags that are not on the shelf.' : `${n} of ${boxes.length} ticked.`;
                const visible = boxes.filter((b) => !b.closest('tr').hidden);
                all.checked = visible.length > 0 && visible.every((b) => b.checked);
            }
            boxes.forEach((b) => b.addEventListener('change', sync));

            // "Tick all" ticks only the bags the filter shows.
            all.addEventListener('change', () => {
                boxes.filter((b) => !b.closest('tr').hidden).forEach((b) => { b.checked = all.checked; });
                sync();
            });

            const filter = document.getElementById('bagFilter');
            if (filter) {
                filter.addEventListener('input', () => {
                    const q = filter.value.trim().toLowerCase();
                    boxes.forEach((b) => { const row = b.closest('tr'); row.hidden = q !== '' && !row.dataset.bag.includes(q); });
                    sync();
                });
            }

            // Other needs a note: say so before the form is sent.
            function syncNote() { note.required = reason.value === 'other'; }
            reason.addEventListener('change', syncNote);
            syncNote();

            // Name the count and the reason in the confirmation.
            form.addEventListener('submit', (e) => {
                const n = boxes.filter((b) => b.checked).length;
                const why = reason.options[reason.selectedIndex].text;
                if (!confirm(`Take ${n} ${form.dataset.bloodType} ${bagWord(n)} out of stock (${why})?`)) { e.preventDefault(); return; }
                submit.disabled = true;
            });

            sync();
        })();
    </script>
    @endpush

</x-layouts.organization>

<x-dynamic-component :component="$layout" heading="Donor Card" subheading="The status of this donor card">

    @php
        $states = [
            'pending' => [
                'icon' => 'bi-hourglass-split', 'tone' => 'pending', 'badge' => 'Pending verification',
                'title' => 'Almost there',
                'text' => 'This donor card has been submitted and is waiting for review. A notification is sent as soon as it is decided.',
            ],
            'approved' => [
                'icon' => 'bi-patch-check-fill', 'tone' => 'approved', 'badge' => 'Verified donor',
                'title' => 'Verified',
                'text' => 'This is a verified donor on BloodLink. Thank you for saving lives.',
            ],
            'rejected' => [
                'icon' => 'bi-x-circle-fill', 'tone' => 'rejected', 'badge' => 'Not approved',
                'title' => 'Donor card not approved',
                'text' => 'This donor card was not approved.',
            ],
        ];
        $state = $states[$donor->verification_status] ?? $states['pending'];
        $isOwner = $donor->user_id === auth()->id();
    @endphp

    <style>
        .fdc-wrap { max-width: 46rem; margin: 0 auto; }
        .fdc-card { background: #fff; border: 1px solid var(--bl-border); border-radius: 20px; overflow: hidden; }
        .fdc-top { background: #7A231D; color: #fff; padding: 1.6rem 1.75rem; display: flex; align-items: center; gap: 1.1rem; position: relative; overflow: hidden; }
        .fdc-top::after { content: ''; position: absolute; right: -60px; top: -60px; width: 200px; height: 200px; border-radius: 50%; background: rgba(255,255,255,.07); }
        .fdc-avatar { width: 72px; height: 72px; border-radius: 50%; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; font-weight: 800; border: 3px solid rgba(255,255,255,.35); position: relative; z-index: 1; }
        .fdc-top .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .76rem; letter-spacing: .05em; }
        .fdc-top h1 { font-weight: 800; font-size: 1.5rem; margin: .15rem 0 0; letter-spacing: -0.01em; }
        .fdc-type { margin-left: auto; background: #fff; border-radius: 14px; padding: .55rem 1rem; text-align: center; position: relative; z-index: 1; }
        .fdc-type .t { color: var(--bl-muted); font-size: .62rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        .fdc-type .v { color: #A6322F; font-size: 1.5rem; font-weight: 800; line-height: 1.1; }
        .fdc-body { padding: 1.5rem 1.75rem; }
        .fdc-state { display: flex; align-items: flex-start; gap: .9rem; border-radius: 14px; padding: 1rem 1.1rem; margin-bottom: 1.25rem; }
        .fdc-state .ic { font-size: 1.5rem; line-height: 1; }
        .fdc-state .t { font-weight: 800; }
        .fdc-state .s { font-size: .86rem; margin-top: .15rem; }
        .fdc-state.pending { background: #FEF3D6; color: #92700F; }
        .fdc-state.approved { background: #DFF3E6; color: #2F7B4C; }
        .fdc-state.rejected { background: #FBE3E1; color: #A6322F; }
        .fdc-badge { display: inline-block; font-size: .72rem; font-weight: 700; padding: .2rem .65rem; border-radius: 999px; background: rgba(255,255,255,.6); margin-bottom: .3rem; }
        .fdc-row { display: flex; justify-content: space-between; gap: 1rem; padding: .6rem 0; border-bottom: 1px solid var(--bl-divider); font-size: .9rem; }
        .fdc-row:last-child { border-bottom: 0; }
        .fdc-row .k { color: var(--bl-muted); }
        .fdc-row .v { font-weight: 600; color: var(--bl-text); text-align: right; }
        .fdc-btn { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .6rem 1.2rem; font-weight: 700; font-size: .88rem; text-decoration: none; display: inline-flex; align-items: center; gap: .4rem; }
        .fdc-btn:hover { background: #611B16; color: #fff; }
        .fdc-btn-outline { background: #fff; border: 1px solid var(--bl-border-strong); color: var(--bl-text-2); border-radius: 10px; padding: .6rem 1.2rem; font-weight: 600; font-size: .88rem; text-decoration: none; display: inline-flex; align-items: center; gap: .4rem; }
        .fdc-btn-outline:hover { background: var(--bl-hover); color: var(--bl-text-2); }
        .fdc-avail { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; border: 1px solid var(--bl-border); border-radius: 14px; padding: .9rem 1rem; background: var(--bl-inset); }
        .fdc-avail-s { font-size: .84rem; color: var(--bl-muted); margin-top: .15rem; max-width: 32rem; }
        .fdc-avail-note { font-size: .84rem; margin: -.4rem 0 1rem; color: var(--bl-muted); }
        .fdc-avail-note.is-error { color: #A12B24; font-weight: 600; }
    </style>

    <div class="fdc-wrap">

        @if (session('success'))
            <div class="alert alert-success"><i class="ph-fill ph-check-circle"></i> {{ session('success') }}</div>
        @endif

        <div class="fdc-card">
            <div class="fdc-top">
                <div class="fdc-avatar">{{ strtoupper(substr($donor->user->name ?? 'D', 0, 1)) }}</div>
                <div style="position:relative;z-index:1;">
                    <div class="eyebrow"><i class="ph ph-identification-card"></i> DONOR CARD</div>
                    <h1>{{ $donor->user->name ?? 'Donor' }}</h1>
                </div>
                <div class="fdc-type">
                    <div class="t">Blood type</div>
                    <div class="v">{{ $donor->blood_type }}</div>
                </div>
            </div>

            <div class="fdc-body">
                <div class="fdc-state {{ $state['tone'] }}">
                    <i class="{{ \App\Support\Icons::classes($state['icon']) }} ic"></i>
                    <div>
                        <span class="fdc-badge">{{ $state['badge'] }}</span>
                        <div class="t">{{ $state['title'] }}</div>
                        <div class="s">{{ $state['text'] }}</div>
                        @if ($isOwner && $donor->verification_status === 'pending')
                            {{-- A card waiting for review holds nothing back (DonorAlerts leaves out only rejected cards). --}}
                            <div class="s mt-2"><strong>You do not have to wait to give.</strong> You can already sign up for drives, offer to help with open requests and get alerts when your type is needed. Your card is verified automatically the first time a blood bank records your donation.</div>
                        @endif
                        @if ($donor->verification_status === 'rejected' && $donor->rejection_note)
                            <div class="s"><strong>Reason:</strong> {{ $donor->rejection_note }}</div>
                        @endif
                    </div>
                </div>

                <div class="mb-3">
                    <div class="fdc-row"><span class="k">Blood type</span><span class="v">{{ $donor->blood_type }}</span></div>
                    <div class="fdc-row"><span class="k">Last donation</span><span class="v">{{ $donor->last_donation_date ? $donor->last_donation_date->format('M j, Y') : 'None on record' }}</span></div>
                    <div class="fdc-row"><span class="k">Card submitted</span><span class="v">{{ $donor->created_at->toDisplay()->format('M j, Y') }}</span></div>
                    @if ($donor->verified_at)
                        <div class="fdc-row"><span class="k">{{ $donor->verification_status === 'rejected' ? 'Reviewed' : 'Verified' }}</span><span class="v">{{ $donor->verified_at->toDisplay()->format('M j, Y') }}</span></div>
                    @endif
                </div>

                @if ($isOwner && $donor->verification_status !== 'rejected')
                    {{-- The donor's own control over being asked to donate (user control and freedom). --}}
                    @php
                        // Both wordings live here once; the page swaps between them the moment the button is pressed.
                        $availWords = [
                            'on' => [
                                'title' => 'Available to donate',
                                'text' => 'BloodLink tells you when a blood bank in your city needs your type, and when you can give again after a donation.',
                                'button' => 'Pause for now',
                                'class' => 'fdc-btn-outline',
                            ],
                            'off' => [
                                'title' => 'Not available to donate',
                                'text' => 'BloodLink will not ask you to donate. Turn this back on whenever you are ready.',
                                'button' => 'I can donate again',
                                'class' => 'fdc-btn',
                            ],
                        ];
                        $availNow = $availWords[$donor->is_available ? 'on' : 'off'];
                    @endphp
                    <form method="POST" action="{{ route('donors.availability', $donor) }}" class="fdc-avail mb-3" id="availabilityForm"
                          data-optimistic data-words="{{ json_encode($availWords) }}" data-available="{{ $donor->is_available ? 1 : 0 }}">
                        @csrf
                        <input type="hidden" name="is_available" value="{{ $donor->is_available ? 0 : 1 }}">
                        <div>
                            <div class="fw-bold" data-avail-title>{{ $availNow['title'] }}</div>
                            <div class="fdc-avail-s" data-avail-text>{{ $availNow['text'] }}</div>
                        </div>
                        <button type="submit" class="{{ $availNow['class'] }}" data-avail-button>{{ $availNow['button'] }}</button>
                    </form>
                    <p class="fdc-avail-note" id="availabilityNote" role="status" aria-live="polite" hidden></p>
                @endif

                @if ($isOwner)
                    <div class="mb-3">@include('partials.checkin-qr', ['user' => auth()->user()])</div>
                @endif

                <div class="d-flex flex-wrap gap-2">
                    @if ($isOwner)
                        @if ($donor->verification_status === 'rejected')
                            <a href="{{ route('donors.create') }}" class="fdc-btn"><i class="ph ph-arrows-clockwise"></i> Submit a new donor card</a>
                        @elseif ($donor->verification_status === 'approved')
                            <a href="{{ route('requests.index') }}" class="fdc-btn"><i class="ph ph-heartbeat"></i> Help a request</a>
                        @endif
                        <a href="{{ route('dashboard') }}" class="fdc-btn-outline"><i class="ph ph-arrow-left"></i> Back to dashboard</a>
                    @else
                        <a href="{{ route('admin.donors.index') }}" class="fdc-btn-outline"><i class="ph ph-arrow-left"></i> Back to donors</a>
                    @endif
                </div>
            </div>
        </div>

    </div>

    @if ($isOwner && $donor->verification_status !== 'rejected')
    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        // The switch changes the moment it is pressed; app.js sends it in the background
        // (data-optimistic) and the card goes back to how it was if the server says no.
        (function () {
            const form = document.getElementById('availabilityForm');
            const note = document.getElementById('availabilityNote');
            if (!form) return;

            const words = JSON.parse(form.dataset.words);
            const title = form.querySelector('[data-avail-title]');
            const text = form.querySelector('[data-avail-text]');
            const button = form.querySelector('[data-avail-button]');
            const field = form.querySelector('[name="is_available"]');
            let before = null;

            const show = (available) => {
                const w = words[available ? 'on' : 'off'];
                title.textContent = w.title;
                text.textContent = w.text;
                button.textContent = w.button;
                button.className = w.class;
                field.value = available ? 0 : 1; // the next press asks for the opposite
                form.dataset.available = available ? 1 : 0;
            };

            const say = (message, isError) => {
                note.textContent = message;
                note.classList.toggle('is-error', !!isError);
                note.hidden = !message;
            };

            form.addEventListener('bl:optimistic', () => {
                before = form.dataset.available === '1';
                show(!before);
                say('');
            });
            form.addEventListener('bl:confirmed', (event) => say(event.detail.message, false));
            form.addEventListener('bl:rolledback', (event) => {
                show(before);
                say(event.detail.message, true);
            });
        })();
    </script>
    @endpush
    @endif

</x-dynamic-component>

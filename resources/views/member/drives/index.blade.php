<x-layouts.member heading="Find a Donation Drive" subheading="Discover upcoming blood donation drives near you and help save lives in your community.">

    @php
        $tips = [
            ['icon' => 'bi-cup-straw', 'text' => 'Drink plenty of water in the hours before you donate.'],
            ['icon' => 'bi-egg-fried', 'text' => 'Eat a healthy, iron-rich meal. Avoid fatty food beforehand.'],
            ['icon' => 'bi-moon-stars', 'text' => 'Get a full night\'s sleep before your donation.'],
            ['icon' => 'bi-person-vcard', 'text' => 'Bring a valid ID and, if you have one, your donor card.'],
            ['icon' => 'bi-person-arms-up', 'text' => 'Wear a shirt with sleeves that roll up easily.'],
            ['icon' => 'bi-clock-history', 'text' => 'Plan for 45 to 60 minutes, including rest and refreshments.'],
        ];

        $eligibility = [
            'Aged 16 to 65 years old',
            'Weigh at least 50 kg (110 lbs)',
            'Feeling well and in good health',
            'No tattoo or piercing in the last 12 months',
            'Had a full meal within the last 4 hours',
            'Not currently pregnant or breastfeeding',
        ];

        $cities = collect($drives)->pluck('city')->unique()->sort()->values();
        $signedUpCount = collect($drives)->where('signed_up', true)->count();
    @endphp

    <style>
        .fd-card { display: flex; align-items: center; gap: 1rem; background: #fff; border: 1px solid var(--bl-border); border-radius: 14px; padding: .9rem 1.1rem; margin-bottom: .6rem; transition: border-color .15s ease, box-shadow .15s ease; }
        .fd-card:hover { border-color: #E0D6D0; box-shadow: 0 6px 16px rgba(28,28,30,.06); }
        .fd-card.mine { border-color: #BFE0C8; }
        .fd-title { font-weight: 700; font-size: 1rem; color: var(--bl-text); text-decoration: none; }
        a.fd-title:hover { color: #7A231D; }
        .fd-types { display: flex; gap: .3rem; flex-wrap: wrap; margin-top: .35rem; align-items: center; }
        .fd-side { flex-shrink: 0; text-align: right; }
        @media (max-width: 575.98px) { .fd-card { flex-wrap: wrap; } .fd-side { width: 100%; text-align: left; } }

        .fd-tabs { display: flex; gap: .4rem; margin-bottom: .8rem; }
        .fd-tabs button { flex: 1; background: var(--bl-hover); border: 1px solid var(--bl-border); color: var(--bl-text-2); border-radius: 8px; padding: .4rem .5rem; font-size: .8rem; font-weight: 600; }
        .fd-tabs button.active { background: #7A231D; border-color: #7A231D; color: #fff; }
        .fd-list { list-style: none; margin: 0; padding: 0; }
        .fd-list li { display: flex; align-items: flex-start; gap: .6rem; font-size: .84rem; color: var(--bl-text-2); padding: .3rem 0; }
        .fd-list i { color: #7A231D; margin-top: .1rem; flex-shrink: 0; width: 1.1rem; text-align: center; }
        .fd-list.ok i { color: #2E7D42; }
        .fd-fact { text-align: center; flex: 1; }
        .fd-fact .n { font-size: 1.25rem; font-weight: 700; }
        .fd-fact .l { font-size: .72rem; color: var(--bl-muted); line-height: 1.25; }
    </style>

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Donate</div>
                <h1>Find a donation drive</h1>
                <p class="ob-head-sub">
                    <span id="fdCount">{{ count($drives) }} upcoming drive{{ count($drives) === 1 ? '' : 's' }}</span>{{ $signedUpCount > 0 ? ', ' . $signedUpCount . ' you signed up for' : '' }}.
                    Sign up so the organizer expects you; walk-ins are welcome too.
                </p>
            </div>
        </div>

        @include('member.partials.ui')

        <div class="row g-3">
            <div class="col-lg-8">

                <!-- Filters: results update as you type -->
                <div class="mb-toolbar mb-3">
                    <input type="search" id="fdSearch" class="ob-input form-control search" placeholder="Search by drive, organizer or city..." aria-label="Search drives">
                    <select id="fdCity" class="ob-input form-select" style="width:auto;" aria-label="City">
                        <option value="">All cities</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city }}">{{ $city }}</option>
                        @endforeach
                    </select>
                    <select id="fdDate" class="ob-input form-select" style="width:auto;" aria-label="When">
                        <option value="">Any date</option>
                        <option value="today">Today</option>
                        <option value="week">Next 7 days</option>
                        <option value="month">Next 30 days</option>
                    </select>
                    <button type="button" class="ob-btn" id="fdClear" style="display:none;">Clear</button>
                </div>

                <div id="fdList">
                    @foreach ($drives as $drive)
                        <div class="fd-card {{ $drive['signed_up'] ? 'mine' : '' }}"
                             data-name="{{ strtolower($drive['name'] . ' ' . $drive['org'] . ' ' . $drive['city']) }}"
                             data-city="{{ $drive['city'] }}"
                             data-date="{{ $drive['date_iso'] }}">
                            <div class="mb-date">
                                <span class="m">{{ $drive['month'] }}</span>
                                <span class="d">{{ $drive['day'] }}</span>
                            </div>
                            <div class="me-auto" style="min-width:0;">
                                <a href="{{ route('ui.donationDriveDetails', $drive['id']) }}" class="fd-title">{{ $drive['name'] }}</a>
                                @if ($drive['is_today'])
                                    <span class="ob-badge ob-badge-green ms-1"><i class="ph ph-broadcast"></i> Today</span>
                                @elseif ($drive['featured'])
                                    <span class="ob-badge ob-badge-amber ms-1">Soonest</span>
                                @endif
                                <div class="mb-meta mt-1">
                                    <span><i class="ph ph-buildings"></i> {{ $drive['org'] }}</span>
                                    <span><i class="ph ph-map-pin"></i> {{ $drive['city'] }}</span>
                                    <span><i class="ph ph-clock"></i> {{ $drive['weekday'] }}, {{ $drive['time'] }}</span>
                                </div>
                                <div class="mb-meta mt-1">
                                    <span><i class="ph ph-users"></i>
                                        {{ $drive['signup_count'] }}{{ $drive['max_signups'] ? ' of ' . $drive['max_signups'] . ' places taken' : ' signed up' }}
                                    </span>
                                </div>
                            </div>
                            <div class="fd-side">
                                @if ($drive['signed_up'])
                                    <div class="ob-badge ob-badge-green mb-2"><i class="ph-fill ph-check-circle"></i> You're signed up</div>
                                @elseif ($drive['is_full'])
                                    <div class="ob-badge ob-badge-grey mb-2">No places left</div>
                                @elseif (! $drive['signups_open'])
                                    <div class="ob-badge ob-badge-grey mb-2">Sign-up closed, walk in</div>
                                @endif
                                <div>
                                    <a href="{{ route('ui.donationDriveDetails', $drive['id']) }}" class="ob-btn ob-btn-sm {{ ! $drive['signed_up'] && $drive['signups_open'] && ! $drive['is_full'] ? 'ob-btn-primary' : '' }}">
                                        {{ ! $drive['signed_up'] && $drive['signups_open'] && ! $drive['is_full'] ? 'Details and sign-up' : 'View details' }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if (count($drives) === 0)
                    <div class="ob-panel mb-empty">
                        <i class="ph ph-calendar-x"></i>
                        <div class="t">No drives are scheduled right now</div>
                        <div>Blood banks post new drives here. In the meantime you can <a href="{{ route('requests.index') }}" class="ob-link">help an open request</a>.</div>
                    </div>
                @endif

                <div class="ob-panel mb-empty" id="fdEmpty" style="display:none;">
                    <i class="ph ph-magnifying-glass"></i>
                    <div class="t">No drives match</div>
                    <div>Try a different city or a wider date range.</div>
                </div>
            </div>

            <!-- Before you go -->
            <div class="col-lg-4">
                <div class="ob-panel mb-3">
                    <p class="ob-panel-title mb-2"><i class="ph ph-lightbulb"></i> Before you donate</p>
                    <div class="fd-tabs" role="tablist">
                        <button type="button" class="active" data-fd-tab="tips" role="tab">Tips</button>
                        <button type="button" data-fd-tab="elig" role="tab">Am I eligible?</button>
                    </div>
                    <ul class="fd-list" data-fd-pane="tips">
                        @foreach ($tips as $tip)
                            <li><i class="{{ \App\Support\Icons::classes($tip['icon']) }}"></i> <span>{{ $tip['text'] }}</span></li>
                        @endforeach
                    </ul>
                    <ul class="fd-list ok" data-fd-pane="elig" style="display:none;">
                        @foreach ($eligibility as $item)
                            <li><i class="ph-fill ph-check-circle"></i> <span>{{ $item }}</span></li>
                        @endforeach
                    </ul>
                </div>

                <div class="ob-panel">
                    <p class="ob-panel-title mb-2"><i class="ph ph-heart"></i> What one donation does</p>
                    <div class="d-flex gap-2">
                        <div class="fd-fact"><div class="n">3</div><div class="l">people helped, at most</div></div>
                        <div class="fd-fact"><div class="n">10–15</div><div class="l">minutes for the draw</div></div>
                        <div class="fd-fact"><div class="n">2</div><div class="l">months before you can give again</div></div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            const cards = Array.from(document.querySelectorAll('#fdList .fd-card'));
            const search = document.getElementById('fdSearch');
            const city = document.getElementById('fdCity');
            const date = document.getElementById('fdDate');
            const clear = document.getElementById('fdClear');
            const countLabel = document.getElementById('fdCount');
            const emptyMsg = document.getElementById('fdEmpty');

            const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

            function applyFilters() {
                const term = search.value.trim().toLowerCase();

                // Date filter: today, the next 7 days, or the next 30 days.
                const today = new Date();
                const until = new Date();
                until.setDate(today.getDate() + ({ today: 0, week: 6, month: 29 }[date.value] ?? 0));

                let visible = 0;
                cards.forEach((card) => {
                    const show = card.dataset.name.includes(term)
                        && (!city.value || card.dataset.city === city.value)
                        && (!date.value || (card.dataset.date >= iso(today) && card.dataset.date <= iso(until)));
                    card.style.display = show ? '' : 'none';
                    if (show) visible++;
                });

                const filtered = term || city.value || date.value;
                countLabel.textContent = `${visible} ${filtered ? 'matching' : 'upcoming'} drive${visible === 1 ? '' : 's'}`;
                clear.style.display = filtered ? '' : 'none';
                emptyMsg.style.display = cards.length > 0 && visible === 0 ? '' : 'none';
            }

            search.addEventListener('input', applyFilters);
            city.addEventListener('change', applyFilters);
            date.addEventListener('change', applyFilters);
            clear.addEventListener('click', () => {
                search.value = '';
                city.value = '';
                date.value = '';
                applyFilters();
            });

            // Tips / eligibility tabs
            document.querySelectorAll('[data-fd-tab]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('[data-fd-tab]').forEach((b) => b.classList.toggle('active', b === btn));
                    document.querySelectorAll('[data-fd-pane]').forEach((pane) => {
                        pane.style.display = pane.dataset.fdPane === btn.dataset.fdTab ? '' : 'none';
                    });
                });
            });
        })();
    </script>
    @endpush
</x-layouts.member>

<x-landingPage.sidebar heading="Find a Donation Drive" subheading="Discover upcoming blood donation drives near you and help save lives in your community.">

    @php
        // Placeholder data — replace with a real `drives` table query once one exists.
        $drives = [
            [
                'name' => 'Cebu City Medical Center Blood Drive', 'org' => 'Cebu City Medical Center', 'city' => 'Cebu City',
                'date' => 'Dec 10, 2025', 'time' => '8:00 AM – 4:00 PM',
                'distance' => 1.2, 'featured' => true, 'types' => ['A+','A-','B+','B-','O+','O-','AB+','AB-'],
            ],
            [
                'name' => 'Vicente Sotto Memorial Medical Center Drive', 'org' => 'VSMMC', 'city' => 'Cebu City',
                'date' => 'Dec 12, 2025', 'time' => '9:00 AM – 3:00 PM',
                'distance' => 2.8, 'featured' => false, 'types' => ['A+','B+','O+','AB+'],
            ],
            [
                'name' => "Cebu Doctors' University Hospital Drive", 'org' => 'CDU Hospital', 'city' => 'Mandaue City',
                'date' => 'Dec 15, 2025', 'time' => '8:00 AM – 2:00 PM',
                'distance' => 3.6, 'featured' => false, 'types' => ['A+','A-','B+','B-','O+','O-'],
            ],
            [
                'name' => 'Red Cross Cebu Chapter Mobile Drive', 'org' => 'Cebu Red Cross', 'city' => 'Cebu City',
                'date' => 'Dec 18, 2025', 'time' => '8:00 AM – 4:00 PM',
                'distance' => 4.5, 'featured' => false, 'types' => ['O+','O-','A+','B+'],
            ],
            [
                'name' => 'Mandaue City Health Office Drive', 'org' => 'Mandaue City Health Office', 'city' => 'Mandaue City',
                'date' => 'Dec 20, 2025', 'time' => '9:00 AM – 3:00 PM',
                'distance' => 6.3, 'featured' => false, 'types' => ['A+','A-','B+','O+'],
            ],
        ];

        $tips = [
            ['icon' => 'bi-cup-straw', 'text' => 'Drink plenty of water in the hours before you donate.'],
            ['icon' => 'bi-egg-fried', 'text' => 'Eat a healthy, iron-rich meal — avoid fatty foods beforehand.'],
            ['icon' => 'bi-moon-stars', 'text' => 'Get a full night\'s sleep before your donation.'],
            ['icon' => 'bi-person-vcard', 'text' => 'Bring a valid ID and, if you have one, your donor card.'],
            ['icon' => 'bi-bandaid', 'text' => 'Wear a shirt with sleeves that roll up easily.'],
            ['icon' => 'bi-clock-history', 'text' => 'Plan for about 45–60 minutes, including rest and refreshments.'],
        ];

        $eligibility = [
            'Aged 16–65 years old',
            'Weigh at least 50 kg (110 lbs)',
            'Feeling well and in good health',
            'No tattoo or piercing in the last 12 months',
            'Had a full meal within the last 4 hours',
            'Not currently pregnant or breastfeeding',
        ];

        $impactStats = [
            ['value' => '3', 'label' => 'lives saved per donation'],
            ['value' => '10–15', 'label' => 'minutes for the actual draw'],
            ['value' => '56', 'label' => 'days before you can donate again'],
        ];
    @endphp

    <style>
        .fdd { color: #1C1C1E; }

        /* Banner — matches the dashboard's welcome banner styling */
        .fdd-banner { position: relative; overflow: visible; background: #7A231D; border-radius: 20px; padding: 2.1rem 2.25rem; }
        .fdd-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fdd-banner h1 { color: #fff; font-weight: 800; font-size: 1.9rem; margin: .3rem 0 .6rem; letter-spacing: -0.01em; }
        .fdd-banner p { color: rgba(255,255,255,.82); max-width: 32rem; margin: 0; }
        .fdd-banner .art { position: absolute; right: 1.75rem; top: 50%; transform: translateY(-50%); }
        .fdd-banner .art-icon {
            width: 64px; height: 64px; border-radius: 50%;
            background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.28);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 1.6rem;
        }
        @media (max-width: 767.98px) { .fdd-banner .art { display: none; } }

        /* Search bar */
        .fdd-search-row { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: .6rem; display: flex; flex-wrap: wrap; gap: .6rem; }
        .fdd-search-row .search-field { flex: 1 1 220px; position: relative; }
        .fdd-search-row .search-field i { position: absolute; top: 50%; left: .9rem; transform: translateY(-50%); color: #9A968F; }
        .fdd-search-row input[type="text"] { width: 100%; border: 1px solid #EFEAE6; border-radius: 10px; padding: .6rem .9rem .6rem 2.6rem; font-size: .875rem; }
        .fdd-search-row select { border: 1px solid #EFEAE6; border-radius: 10px; padding: .6rem .9rem; font-size: .875rem; flex: 0 0 auto; }
        .fdd-search-row .btn-search { background: #7A231D; color: #fff; border: 0; border-radius: 10px; padding: .6rem 1.3rem; font-weight: 600; font-size: .875rem; white-space: nowrap; }
        .fdd-search-row .btn-search:hover { background: #611B16; color: #fff; }

        .fdd-count { color: #6B6862; font-size: .875rem; }
        .fdd-sort select { border: 1px solid #EFEAE6; border-radius: 8px; padding: .3rem .6rem; font-size: .8rem; }

        /* Drive card grid — rows & columns of cards */
        .fdd-list-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 1rem; }

        /* Drive card — picture on top, content below, footer row at the bottom */
        .fdd-card { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; transition: box-shadow .15s ease, transform .15s ease; }
        .fdd-card:hover { box-shadow: 0 8px 20px rgba(28,28,30,.06); transform: translateY(-1px); }
        .fdd-card-img { width: 100%; height: 130px; position: relative; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); display: flex; align-items: center; justify-content: center; }
        .fdd-card-img i { color: #fff; font-size: 2.1rem; opacity: .85; }
        .fdd-card-img .featured-tag { position: absolute; top: 8px; left: 8px; background: #C0362D; color: #fff; font-size: .65rem; font-weight: 700; padding: .15rem .5rem; border-radius: 4px; }
        .fdd-card-content { flex: 1; padding: 1rem 1rem .25rem; }
        .fdd-card-content .name { font-weight: 700; font-size: .95rem; }
        .fdd-card-content .meta { color: #6B6862; font-size: .8rem; margin-top: .2rem; }
        .fdd-tags { margin-top: .5rem; display: flex; flex-wrap: wrap; gap: .3rem; }
        .fdd-tag { background: #FBE3E1; color: #A6322F; font-size: .68rem; font-weight: 700; padding: .15rem .5rem; border-radius: 999px; }

        /* Footer row: distance column + button column */
        .fdd-card-footer { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .85rem 1rem; border-top: 1px solid #F1EDE9; margin-top: .75rem; }
        .fdd-card-footer .dist { color: #6B6862; font-size: .8rem; }
        .fdd-btn-outline { border: 1px solid #7A231D; color: #7A231D; background: #fff; border-radius: 8px; font-size: .78rem; font-weight: 600; padding: .35rem .8rem; white-space: nowrap; }
        .fdd-btn-outline:hover { background: #7A231D; color: #fff; }

        /* Right column panels — matches dashboard's .ls-panel */
        .fdd-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.25rem 1.35rem; }
        .fdd-panel-title { font-weight: 700; font-size: 1.0625rem; display: flex; align-items: center; gap: .4rem; margin-bottom: 0; }

        /* Tips / advice panel */
        .fdd-tips-list { list-style: none; margin: 1rem 0 0; padding: 0; display: flex; flex-direction: column; gap: .8rem; }
        .fdd-tips-list li { display: flex; align-items: flex-start; gap: .65rem; font-size: .84rem; color: #4A4744; }
        .fdd-tips-list .tip-icon { flex-shrink: 0; width: 30px; height: 30px; border-radius: 8px; background: #FBE3E1; color: #A6322F; display: flex; align-items: center; justify-content: center; font-size: .95rem; }

        /* Eligibility checklist panel */
        .fdd-elig-list { list-style: none; margin: 1rem 0 0; padding: 0; display: flex; flex-direction: column; gap: .65rem; }
        .fdd-elig-list li { display: flex; align-items: flex-start; gap: .55rem; font-size: .84rem; color: #4A4744; }
        .fdd-elig-list i { color: #3E8E5A; font-size: 1rem; margin-top: .1rem; flex-shrink: 0; }

        /* Impact stat panel */
        .fdd-impact { background: #7A231D; border-radius: 16px; padding: 1.25rem 1.35rem; color: #fff; }
        .fdd-impact .fdd-panel-title { color: #fff; }
        .fdd-impact-grid { margin-top: 1rem; display: grid; grid-template-columns: repeat(3, 1fr); gap: .6rem; text-align: center; }
        .fdd-impact-grid .stat-value { font-weight: 800; font-size: 1.2rem; line-height: 1.1; }
        .fdd-impact-grid .stat-label { color: rgba(255,255,255,.78); font-size: .68rem; margin-top: .25rem; line-height: 1.25; }
        .fdd-impact-grid .stat-item + .stat-item { border-left: 1px solid rgba(255,255,255,.22); }
    </style>

    <div class="fdd">

        <!-- Banner -->
        <div class="fdd-banner mb-4">
            <div class="eyebrow"><i class="bi bi-geo-alt-fill"></i> FIND DONATION DRIVE</div>
            <h1>Find a Donation Drive</h1>
            <p>Discover upcoming blood donation drives near you and help save lives in your community.</p>
            <div class="art">
                <span class="art-icon"><i class="bi bi-geo-alt-fill"></i></span>
            </div>
        </div>

        <!-- Search + filter bar -->
        <div class="fdd-search-row mb-3">
            <div class="search-field">
                <i class="bi bi-search"></i>
                <input type="text" id="fddSearch" placeholder="Search by location, hospital, or event name...">
            </div>
            <select id="fddLocationFilter">
                <option value="">Location</option>
                @foreach (collect($drives)->pluck('city')->unique() as $city)
                    <option value="{{ $city }}">{{ $city }}</option>
                @endforeach
            </select>
            <select id="fddDateFilter">
                <option value="">Date</option>
                <option value="today">Today</option>
                <option value="week">This Week</option>
                <option value="month">This Month</option>
            </select>
            <button type="button" class="btn-search" onclick="applyFilters()">
                <i class="bi bi-search"></i> Search
            </button>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">

                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="fdd-count" id="fddCount">Showing {{ count($drives) }} donation drives</span>
                    <div class="fdd-sort d-flex align-items-center gap-2">
                        <span class="fdd-count mb-0">Sort by</span>
                        <select id="fddSort" onchange="applySort()">
                            <option value="closest">Closest</option>
                            <option value="soonest">Soonest</option>
                        </select>
                    </div>
                </div>

                <div id="fddList" class="fdd-list-grid">
                    @foreach ($drives as $i => $drive)
                        <div class="fdd-card"
                             data-index="{{ $i }}"
                             data-name="{{ strtolower($drive['name']) }}"
                             data-city="{{ $drive['city'] }}"
                             data-distance="{{ $drive['distance'] }}"
                             data-types="{{ implode(',', $drive['types']) }}">
                            <div class="fdd-card-img">
                                @if($drive['featured'])
                                    <span class="featured-tag">Featured</span>
                                @endif
                                <i class="bi bi-hospital"></i>
                            </div>
                            <div class="fdd-card-content">
                                <div class="name">{{ $drive['name'] }}</div>
                                <div class="meta"><i class="bi bi-geo-alt"></i> {{ $drive['org'] }}, {{ $drive['city'] }}</div>
                                <div class="meta"><i class="bi bi-calendar3"></i> {{ $drive['date'] }} &nbsp;&middot;&nbsp; {{ $drive['time'] }}</div>
                                <div class="fdd-tags">
                                    @foreach ($drive['types'] as $type)
                                        <span class="fdd-tag">{{ $type }}</span>
                                    @endforeach
                                </div>
                            </div>
                            <div class="fdd-card-footer">
                                <div class="dist"><i class="bi bi-geo-alt-fill"></i> {{ $drive['distance'] }} km</div>
                                <a href="{{route('ui.donationDriveDetails')}}">
                                    <button type="button" class="fdd-btn-outline" onclick="">
                                        View Details <i class="bi bi-chevron-right"></i>
                                    </button>
                                </a>
                                
                            </div>
                        </div>
                    @endforeach
                </div>

                <p id="fddEmpty" class="text-secondary text-center py-4" style="display:none;">
                    No drives match your filters — try widening your search.
                </p>
            </div>

            <div class="col-lg-4">
                <div class="fdd-panel mb-3">
                    <p class="fdd-panel-title"><i class="bi bi-lightbulb text-primary"></i> Tips Before You Donate</p>
                    <ul class="fdd-tips-list">
                        @foreach ($tips as $tip)
                            <li>
                                <span class="tip-icon"><i class="bi {{ $tip['icon'] }}"></i></span>
                                <span>{{ $tip['text'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="fdd-panel mb-3">
                    <p class="fdd-panel-title"><i class="bi bi-clipboard2-check text-primary"></i> Am I Eligible to Donate?</p>
                    <ul class="fdd-elig-list">
                        @foreach ($eligibility as $item)
                            <li><i class="bi bi-check-circle-fill"></i> <span>{{ $item }}</span></li>
                        @endforeach
                    </ul>
                </div>

                <div class="fdd-impact">
                    <p class="fdd-panel-title"><i class="bi bi-heart-fill"></i> Your Impact</p>
                    <div class="fdd-impact-grid">
                        @foreach ($impactStats as $stat)
                            <div class="stat-item">
                                <div class="stat-value">{{ $stat['value'] }}</div>
                                <div class="stat-label">{{ $stat['label'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        const drives = @json($drives);

        // TODO: point this at the real drive-details route once one exists,
        // e.g. window.location.href = `/donation-drives/${drives[i].id}`.
        window.viewDrive = function (i) {
            console.log('View details for:', drives[i].name);
        };

        const cards = Array.from(document.querySelectorAll('#fddList .fdd-card'));
        const countLabel = document.getElementById('fddCount');
        const emptyMsg = document.getElementById('fddEmpty');

        window.applyFilters = function () {
            const term = document.getElementById('fddSearch').value.trim().toLowerCase();
            const location = document.getElementById('fddLocationFilter').value;

            let visible = 0;
            cards.forEach((card) => {
                const matchesTerm = card.dataset.name.includes(term);
                const matchesCity = !location || card.dataset.city === location;

                const show = matchesTerm && matchesCity;
                card.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            countLabel.textContent = `Showing ${visible} donation drive${visible === 1 ? '' : 's'}`;
            emptyMsg.style.display = visible === 0 ? 'block' : 'none';
        };

        window.clearFilters = function () {
            document.getElementById('fddSearch').value = '';
            document.getElementById('fddLocationFilter').value = '';
            document.getElementById('fddDateFilter').value = '';
            applyFilters();
        };

        window.applySort = function () {
            const mode = document.getElementById('fddSort').value;
            const list = document.getElementById('fddList');
            const sorted = cards.slice().sort((a, b) => {
                if (mode === 'closest') {
                    return parseFloat(a.dataset.distance) - parseFloat(b.dataset.distance);
                }
                return parseInt(a.dataset.index) - parseInt(b.dataset.index); // "soonest" = original date order
            });
            sorted.forEach(card => list.appendChild(card));
        };
    </script>
    @endpush
</x-landingPage.sidebar>
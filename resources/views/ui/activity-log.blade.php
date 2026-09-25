<x-landingPage.sidebar heading="Activity Log" subheading="Track your recent activities and account actions">

    @php
        // Placeholder — replace with the authenticated user's real activity log,
        // e.g. auth()->user()->activities()->latest()->get().
        $activities = [
            ['icon' => 'box-arrow-in-right', 'label' => 'Logged In', 'desc' => 'You logged in to your account', 'type' => 'account', 'color' => 'success', 'when' => 'Aug 19, 2026 · 8:49 AM'],
            ['icon' => 'file-earmark-plus', 'label' => 'Donation Request Posted', 'desc' => 'You posted a new donation request to Cebu City Medical Center', 'type' => 'request', 'color' => 'primary', 'when' => 'Aug 18, 2026 · 3:12 PM'],
            ['icon' => 'pencil-square', 'label' => 'Profile Updated', 'desc' => 'You updated your profile information', 'type' => 'account', 'color' => 'warning', 'when' => 'Aug 17, 2026 · 11:05 AM'],
            ['icon' => 'droplet-fill', 'label' => 'Donation Completed', 'desc' => 'You completed a blood donation at Vicente Sotto Memorial Medical Center', 'type' => 'donation', 'color' => 'success', 'when' => 'Aug 12, 2026 · 9:30 AM'],
            ['icon' => 'box-arrow-right', 'label' => 'Logged Out', 'desc' => 'You logged out of your account', 'type' => 'account', 'color' => 'muted', 'when' => 'Aug 11, 2026 · 6:40 PM'],
        ];

        $typeLabels = ['all' => 'All', 'account' => 'Account', 'request' => 'Requests', 'donation' => 'Donations'];
        $counts = collect($activities)->countBy('type');
    @endphp

    <style>
        .fdd { color: #1C1C1E; }

        /* Banner */
        .fdd-banner { position: relative; overflow: visible; background: #7A231D; border-radius: 20px; padding: 2.1rem 2.25rem; }
        .fdd-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fdd-banner h1 { color: #fff; font-weight: 800; font-size: 1.9rem; margin: .3rem 0 .6rem; letter-spacing: -0.01em; }
        .fdd-banner p { color: rgba(255,255,255,.82); max-width: 32rem; margin: 0; }
        .fdd-banner .art { position: absolute; right: 1.75rem; top: 50%; transform: translateY(-50%); }
        .fdd-banner .art-icon { width: 64px; height: 64px; border-radius: 50%; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.28); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.6rem; }
        @media (max-width: 767.98px) { .fdd-banner .art { display: none; } }

        /* Filter pills */
        /* Filter pills */
        .fdd-filter-pills { display: flex; flex-wrap: wrap; gap: .5rem; }
        .fdd-pill { background: #fff; border: 1px solid #EFEAE6; color: #6B6862; border-radius: 999px; padding: .4rem 1rem; font-size: .8rem; font-weight: 600; display: inline-flex; align-items: center; gap: .4rem; }
        .fdd-pill .count { background: #F1EDE9; color: #6B6862; border-radius: 999px; padding: 0 .45rem; font-size: .72rem; }
        .fdd-pill.active { background: #7A231D; border-color: #7A231D; color: #fff; }
        .fdd-pill.active .count { background: rgba(255,255,255,.22); color: #fff; }

        /* Table panel */
        .fdd-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; overflow: hidden; padding: 0; }
        .fdd-log-table { width: 100%; border-collapse: collapse; }
        .fdd-log-table thead th { text-align: left; color: #9A968F; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; padding: .9rem 1.1rem; border-bottom: 1px solid #F1EDE9; }
        .fdd-log-table tbody tr { border-bottom: 1px solid #F5F2EF; }
        .fdd-log-table tbody tr:last-child { border-bottom: 0; }
        .fdd-log-table td { padding: .85rem 1.1rem; vertical-align: middle; font-size: .85rem; }

        .fdd-log-activity { display: flex; align-items: center; gap: .65rem; }
        .fdd-log-icon { width: 34px; height: 34px; border-radius: 9px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: .9rem; }
        .fdd-ico-success { background: #DFF3E6; color: #2F7B4C; }
        .fdd-ico-primary { background: #FBE3E1; color: #A6322F; }
        .fdd-ico-warning { background: #FEF3D6; color: #92700F; }
        .fdd-ico-muted { background: #F1EDE9; color: #6B6862; }
        .fdd-log-activity .label { font-weight: 700; }

        .fdd-log-table .desc { color: #6B6862; }
        .fdd-log-table .when { color: #9A968F; white-space: nowrap; }

        .fdd-empty { text-align: center; color: #6B6862; padding: 2rem 0; font-size: .85rem; }
    </style>

    <div class="fdd">

        <!-- Banner -->
        <div class="fdd-banner mb-4">
            <div class="eyebrow"><i class="bi bi-clock-history"></i> ACTIVITY LOG</div>
            <h1>Activity Log</h1>
            <p>Track your recent activities and account actions.</p>
            <div class="art"><span class="art-icon"><i class="bi bi-clock-history"></i></span></div>
        </div>

        <!-- Filter pills -->
        <div class="fdd-filter-pills mb-3" id="fddLogFilters">
            <button type="button" class="fdd-pill active" data-type="all">All <span class="count">{{ count($activities) }}</span></button>
            @foreach (['account', 'request', 'donation'] as $type)
                <button type="button" class="fdd-pill" data-type="{{ $type }}">
                    {{ $typeLabels[$type] }} <span class="count">{{ $counts[$type] ?? 0 }}</span>
                </button>
            @endforeach
        </div>

        <div class="fdd-panel">
            <table class="fdd-log-table">
                <thead>
                    <tr>
                        <th>Activity</th>
                        <th>Description</th>
                        <th>Date &amp; Time</th>
                    </tr>
                </thead>
                <tbody id="fddLogList">
                    @foreach ($activities as $a)
                        <tr data-type="{{ $a['type'] }}">
                            <td>
                                <div class="fdd-log-activity">
                                    <div class="fdd-log-icon fdd-ico-{{ $a['color'] }}"><i class="bi bi-{{ $a['icon'] }}"></i></div>
                                    <span class="label">{{ $a['label'] }}</span>
                                </div>
                            </td>
                            <td class="desc">{{ $a['desc'] }}</td>
                            <td class="when">{{ $a['when'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p class="fdd-empty" id="fddLogEmpty" style="display:none;">No activity in this category yet.</p>
        </div>

    </div>

    @push('scripts')
    <script>
        (function () {
            const pills = document.querySelectorAll('#fddLogFilters .fdd-pill');
            const items = Array.from(document.querySelectorAll('#fddLogList tr'));
            const emptyMsg = document.getElementById('fddLogEmpty');

            pills.forEach((pill) => {
                pill.addEventListener('click', () => {
                    pills.forEach(p => p.classList.remove('active'));
                    pill.classList.add('active');

                    const type = pill.dataset.type;
                    let visible = 0;
                    items.forEach((item) => {
                        const show = type === 'all' || item.dataset.type === type;
                        item.style.display = show ? '' : 'none';
                        if (show) visible++;
                    });
                    emptyMsg.style.display = visible === 0 ? 'block' : 'none';
                });
            });
        })();
    </script>
    @endpush
</x-landingPage.sidebar>
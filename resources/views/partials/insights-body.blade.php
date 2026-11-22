{{--
    The insights panels, shared by the organization and admin pages. Variables: $requests, $drives,
    $stock, $activity, $signIns (null when the viewer may not see sign-ins), $orgs (admin only),
    $days, $auditUrl, $signInsUrl, $baseUrl. Every figure is read from BloodLink's own records;
    a percentage with fewer than Insights::MIN_CASES cases behind it shows "Not enough data".
--}}
@use('App\Support\Insights')
@php
    $pct = fn (?int $v) => $v === null ? 'Not enough data' : $v.'%';
    $tile = function (string $label, string $value, string $caption, string $icon, string $bg, string $fg) {
        return compact('label', 'value', 'caption', 'icon', 'bg', 'fg');
    };
    $typeMax = max(1, (int) $requests['by_type']->max('posted'));
    $sourceNames = ['drive' => 'Drive donors', 'walk_in' => 'Walk-in donors', 'transfer' => 'Transfers in'];
    $sourceMax = max(1, (int) collect($stock['sources'])->max());
@endphp

<style>
    .in-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(10.5rem, 1fr)); gap: .75rem; margin-bottom: 1rem; }
    .in-tiles .ob-kpi-value { font-size: 1.4rem; }
    .in-tiles .ob-kpi-value.small { font-size: 1.05rem; padding-top: .3rem; }
    .in-tab { display: inline-flex; align-items: center; border: 1px solid var(--bl-border-strong); background: #fff; color: var(--bl-text-2); font-size: .82rem; font-weight: 600; padding: .4rem .8rem; border-radius: 999px; text-decoration: none; }
    .in-tab:hover { border-color: var(--bl-crimson); color: var(--bl-crimson); }
    .in-tab.active { background: var(--bl-crimson); border-color: var(--bl-crimson); color: #fff; }
    .in-note { color: var(--bl-muted); font-size: .8rem; margin: .6rem 0 0; }
    .in-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
    @media (max-width: 767.98px) { .in-grid { grid-template-columns: 1fr; } }
    .in-sub { font-size: .7rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--bl-muted); margin: 0 0 .4rem; }
    .in-row { display: flex; justify-content: space-between; gap: 1rem; padding: .35rem 0; border-bottom: 1px solid var(--bl-divider); font-size: .86rem; }
    .in-row:last-child { border-bottom: 0; }
    .in-row b { font-variant-numeric: tabular-nums; }
    .in-bar-label { width: 7.5rem; font-size: .84rem; color: var(--bl-text-2); flex-shrink: 0; }
</style>

<nav class="d-flex gap-2 flex-wrap mb-3" aria-label="Period">
    @foreach (Insights::PERIODS as $value => $label)
        <a href="{{ $baseUrl }}?days={{ $value }}" class="in-tab {{ $days === $value ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
</nav>

{{-- ============ Blood requests ============ --}}
<section class="ob-panel mb-3" aria-labelledby="inReq">
    <div class="ob-panel-head">
        <h2 class="ob-panel-title" id="inReq"><i class="ph ph-clipboard-text"></i> Blood requests</h2>
    </div>

    @if ($requests['posted'] === 0)
        @include('partials.empty-state', ['icon' => 'clipboard-text', 'title' => 'No requests in this period', 'text' => 'Requests posted in the last '.$days.' days will be counted here.'])
    @else
        <div class="in-tiles">
            @foreach ([
                $tile('Posted', number_format($requests['posted']), 'in the period', 'ph-paper-plane-tilt', 'var(--bl-crimson-tint)', 'var(--bl-crimson)'),
                $tile('Released', $pct($requests['fulfilled_percent']), $requests['closed'].' closed (released or expired)', 'ph-check-circle', '#DCEEE0', '#1F5C36'),
                $tile('Median time to release', Insights::duration($requests['median_hours_to_release']), $requests['released_count'].' released', 'ph-timer', '#DCE9F7', '#1F4E7C'),
                $tile('Waiting for a priority', number_format($requests['waiting_for_priority']), $requests['oldest_waiting'] ? 'oldest '.$requests['oldest_waiting']->diffForHumans(null, true) : 'none waiting', 'ph-hourglass', '#FCF3D9', '#7A5200'),
            ] as $t)
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background: {{ $t['bg'] }}; color: {{ $t['fg'] }};"><i class="ph {{ $t['icon'] }}"></i></span>
                    <div>
                        <div class="ob-kpi-label">{{ $t['label'] }}</div>
                        <div class="ob-kpi-value {{ strlen($t['value']) > 8 ? 'small' : '' }}">{{ $t['value'] }}</div>
                        <div class="ob-kpi-caption">{{ $t['caption'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="in-grid">
            <div>
                <h3 class="in-sub">By status</h3>
                @include('partials.status-bar', ['segments' => \App\Support\RequestStatuses::segments($requests['by_status']), 'what' => 'Requests by status'])
            </div>
            <div>
                <h3 class="in-sub">By blood type (requests posted)</h3>
                @foreach ($requests['by_type'] as $row)
                    <div class="ob-bar-row">
                        <span class="ob-bt">{{ $row['type'] }}</span>
                        <div class="ob-bar-track"><div class="ob-bar-fill" style="width: {{ $row['posted'] / $typeMax * 100 }}%;"></div></div>
                        <span class="ob-bar-num">{{ $row['posted'] }}</span>
                        <span class="ob-bar-flag">@if ($row['expired'] > 0)<span class="ob-badge ob-badge-red">{{ $row['expired'] }} expired</span>@endif</span>
                    </div>
                @endforeach
            </div>
        </div>

        @if ($requests['demo'] > 0)
            <p class="in-note"><i class="ph ph-info"></i> {{ $requests['demo'] }} of these {{ $requests['posted'] }} requests come from demo or simulated accounts. They are not real demand.</p>
        @endif
    @endif
</section>

{{-- ============ Drive sign-ups ============ --}}
<section class="ob-panel mb-3" aria-labelledby="inDrv">
    <div class="ob-panel-head">
        <h2 class="ob-panel-title" id="inDrv"><i class="ph ph-megaphone"></i> Drive sign-ups</h2>
    </div>

    @if ($drives['signups'] === 0 && $drives['bags'] === 0)
        @include('partials.empty-state', ['icon' => 'megaphone', 'title' => 'No drive sign-ups in this period', 'text' => 'Sign-ups for drives dated in the last '.$days.' days will be counted here.'])
    @else
        <div class="in-tiles">
            @foreach ([
                $tile('Sign-ups', number_format($drives['signups']), $drives['drives_held'].' drives held', 'ph-user-plus', '#DCE9F7', '#1F4E7C'),
                $tile('Showed up', $pct($drives['show_up_percent']), $drives['attended'].' of '.$drives['expected'].' signed up, drives over', 'ph-user-check', '#DCEEE0', '#1F5C36'),
                $tile('Cancelled', $pct($drives['cancel_percent']), $drives['cancelled'].' cancelled sign-ups', 'ph-user-minus', '#FCF3D9', '#7A5200'),
                $tile('Bags from drives', number_format($drives['bags']), $drives['walk_ups'].' donors without a sign-up', 'ph-drop', 'var(--bl-crimson-tint)', 'var(--bl-crimson)'),
            ] as $t)
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background: {{ $t['bg'] }}; color: {{ $t['fg'] }};"><i class="ph {{ $t['icon'] }}"></i></span>
                    <div>
                        <div class="ob-kpi-label">{{ $t['label'] }}</div>
                        <div class="ob-kpi-value {{ strlen($t['value']) > 8 ? 'small' : '' }}">{{ $t['value'] }}</div>
                        <div class="ob-kpi-caption">{{ $t['caption'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="in-grid">
            <div>
                <h3 class="in-sub">Places taken</h3>
                <div class="in-row"><span>Drives with a sign-up limit</span><b>{{ $drives['limited_drives'] }}</b></div>
                <div class="in-row"><span>Share of those places taken</span><b>{{ $pct($drives['fill_percent']) }}</b></div>
                <div class="in-row"><span>No-shows (signed up, did not donate)</span><b>{{ $drives['no_shows'] }}</b></div>
            </div>
            <div>
                <h3 class="in-sub">Show-up rate and reminders</h3>
                <div class="in-row"><span>Got a reminder ({{ $drives['reminded']['cases'] }})</span><b>{{ $pct($drives['reminded']['percent']) }}</b></div>
                <div class="in-row"><span>No reminder ({{ $drives['unreminded']['cases'] }})</span><b>{{ $pct($drives['unreminded']['percent']) }}</b></div>
                <p class="in-note">A comparison, not proof: people who sign up on the day of a drive never get a reminder, so the two groups differ.</p>
            </div>
        </div>
    @endif
</section>

{{-- ============ Stock changes ============ --}}
<section class="ob-panel mb-3" aria-labelledby="inStk">
    <div class="ob-panel-head">
        <h2 class="ob-panel-title" id="inStk"><i class="ph ph-drop-half"></i> Stock changes</h2>
    </div>

    @if ($stock['intake'] === 0 && $stock['dispatched'] === 0 && $stock['discarded'] === 0 && $stock['alerts_opened'] === 0)
        @include('partials.empty-state', ['icon' => 'drop-half', 'title' => 'No stock changes in this period', 'text' => 'Bags taken in, issued or discarded in the last '.$days.' days will be counted here.'])
    @else
        <div class="in-tiles">
            @foreach ([
                $tile('Bags in', number_format($stock['intake']), 'recorded intake', 'ph-arrow-down', '#DCEEE0', '#1F5C36'),
                $tile('Bags issued', number_format($stock['dispatched']), 'to requests and transfers', 'ph-arrow-up', '#DCE9F7', '#1F4E7C'),
                $tile('Wastage', $stock['wastage_percent'] === null ? 'Not enough data' : $stock['wastage_percent'].'%', $stock['discarded'].' bags discarded or expired', 'ph-trash', '#FCF3D9', '#7A5200'),
                $tile('Stock alerts', number_format($stock['alerts_opened']), $stock['alerts_open_now'].' open now', 'ph-warning', 'var(--bl-crimson-tint)', 'var(--bl-crimson)'),
            ] as $t)
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background: {{ $t['bg'] }}; color: {{ $t['fg'] }};"><i class="ph {{ $t['icon'] }}"></i></span>
                    <div>
                        <div class="ob-kpi-label">{{ $t['label'] }}</div>
                        <div class="ob-kpi-value {{ strlen($t['value']) > 8 ? 'small' : '' }}">{{ $t['value'] }}</div>
                        <div class="ob-kpi-caption">{{ $t['caption'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="in-grid">
            <div>
                <h3 class="in-sub">Where bags came from</h3>
                @forelse ($stock['sources'] as $source => $n)
                    <div class="ob-bar-row">
                        <span class="in-bar-label">{{ $sourceNames[$source] ?? $source }}</span>
                        <div class="ob-bar-track"><div class="ob-bar-fill" style="width: {{ $n / $sourceMax * 100 }}%;"></div></div>
                        <span class="ob-bar-num">{{ $n }}</span>
                    </div>
                @empty
                    <p class="ob-muted mb-0">No bags taken in during this period.</p>
                @endforelse
            </div>
            <div>
                <h3 class="in-sub">Alerts and corrections</h3>
                <div class="in-row"><span>Median time an alert stayed open</span><b>{{ Insights::duration($stock['median_alert_hours']) }}</b></div>
                <div class="in-row"><span>Count corrections made</span><b>{{ $stock['corrections'] }}</b></div>
                <div class="in-row"><span>Types alerted most</span><b>{{ $stock['alert_types'] ? collect($stock['alert_types'])->map(fn ($n, $t) => $t.' ('.$n.')')->join(', ') : 'None' }}</b></div>
            </div>
        </div>
        <p class="in-note">Wastage is bags discarded or expired as a share of bags taken in, as on the stock page.</p>
    @endif
</section>

{{-- ============ Who did what ============ --}}
<section class="ob-panel mb-3" aria-labelledby="inAct">
    <div class="ob-panel-head">
        <h2 class="ob-panel-title" id="inAct"><i class="ph ph-notebook"></i> Who did what</h2>
        <a href="{{ $auditUrl }}" class="ob-link">Open the {{ $orgs ?? false ? 'audit' : 'activity' }} log</a>
    </div>

    @if ($activity['total'] === 0)
        @include('partials.empty-state', ['icon' => 'notebook', 'title' => 'No activity in this period', 'text' => 'Actions recorded in the last '.$days.' days will be counted here.'])
    @else
        <div class="in-grid">
            <div>
                <h3 class="in-sub">{{ number_format($activity['total']) }} actions, by kind</h3>
                @foreach (\App\Support\AuditCategories::labels() as $key => $label)
                    <div class="in-row"><span>{{ $label }}</span><b>{{ number_format($activity['by_category'][$key] ?? 0) }}</b></div>
                @endforeach
                @if ($activity['by_system'] > 0)
                    <div class="in-row"><span>Done by BloodLink itself (scheduled jobs)</span><b>{{ number_format($activity['by_system']) }}</b></div>
                @endif
            </div>
            <div>
                <h3 class="in-sub">Most common actions</h3>
                @foreach ($activity['top_actions'] as $action => $n)
                    <div class="in-row"><span>{{ $action }}</span><b>{{ number_format($n) }}</b></div>
                @endforeach
                @if ($activity['top_people'])
                    <h3 class="in-sub mt-3">Most active people</h3>
                    @foreach ($activity['top_people'] as $name => $n)
                        <div class="in-row"><span>{{ $name }}</span><b>{{ number_format($n) }}</b></div>
                    @endforeach
                @endif
            </div>
        </div>
    @endif
</section>

{{-- ============ Sign-ins ============ --}}
@if ($signIns)
    @php $s = $signIns['summary']; @endphp
    <section class="ob-panel mb-3" aria-labelledby="inSign">
        <div class="ob-panel-head">
            <h2 class="ob-panel-title" id="inSign"><i class="ph ph-sign-in"></i> Sign-ins</h2>
            @if ($signInsUrl)<a href="{{ $signInsUrl }}" class="ob-link">Open the sign-in record</a>@endif
        </div>

        <div class="in-tiles">
            @foreach ([
                $tile('Signed in', number_format($s['signins']), 'successful, in the period', 'ph-sign-in', '#DCEEE0', '#1F5C36'),
                $tile('Failed or locked out', number_format($s['failed'] + $s['locked']), $s['locked'].' stopped by the limit', 'ph-warning', '#FCF3D9', '#7A5200'),
                $tile('Active accounts', number_format($signIns['active_30']), $signIns['active_7'].' in the last 7 days', 'ph-users', '#DCE9F7', '#1F4E7C'),
                $tile('Other tab', number_format($s['wrong_tab']), 'signed in on a different tab than their portal', 'ph-arrows-left-right', 'var(--bl-neutral)', 'var(--bl-text-2)'),
            ] as $t)
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background: {{ $t['bg'] }}; color: {{ $t['fg'] }};"><i class="ph {{ $t['icon'] }}"></i></span>
                    <div>
                        <div class="ob-kpi-label">{{ $t['label'] }}</div>
                        <div class="ob-kpi-value">{{ $t['value'] }}</div>
                        <div class="ob-kpi-caption">{{ $t['caption'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        @isset($signIns['dormant'])
            <h3 class="in-sub">Team members with no sign-in in 30 days</h3>
            @if ($signIns['dormant'])
                <p class="mb-0" style="font-size:.86rem;">{{ implode(', ', $signIns['dormant']) }}. <span class="ob-muted">Remove staff who no longer need access from the Staff page.</span></p>
            @else
                <p class="ob-muted mb-0">Everyone on the team has signed in within 30 days.</p>
            @endif
        @endisset

        @isset($signIns['most_failed'])
            <h3 class="in-sub">Most failed attempts</h3>
            @forelse ($signIns['most_failed'] as $row)
                <div class="in-row"><span>{{ $row['who'] }}</span><b>{{ $row['n'] }}</b></div>
            @empty
                <p class="ob-muted mb-0">No failed attempts in this period.</p>
            @endforelse
        @endisset
    </section>
@endif

{{-- ============ Organizations side by side (admin) ============ --}}
@isset($orgs)
    <section class="ob-panel mb-3" aria-labelledby="inOrg">
        <div class="ob-panel-head">
            <h2 class="ob-panel-title" id="inOrg"><i class="ph ph-buildings"></i> Organizations side by side</h2>
        </div>
        <div class="table-responsive">
            <table class="ob-table">
                <thead>
                    <tr>
                        <th scope="col">Organization</th>
                        <th scope="col" class="text-end">Requests</th>
                        <th scope="col" class="text-end">Released</th>
                        <th scope="col" class="text-end">Median time to release</th>
                        <th scope="col" class="text-end">Wastage</th>
                        <th scope="col" class="text-end">Open alerts</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orgs as $row)
                        <tr>
                            <td style="font-weight: 600;">{{ $row['name'] }}</td>
                            <td class="text-end">{{ $row['posted'] }}</td>
                            <td class="text-end">{{ $pct($row['fulfilled_percent']) }}</td>
                            <td class="text-end">{{ Insights::duration($row['median_hours']) }}</td>
                            <td class="text-end">{{ $row['wastage_percent'] === null ? 'Not enough data' : $row['wastage_percent'].'%' }}</td>
                            <td class="text-end">{{ $row['open_alerts'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center ob-muted py-4">No approved organizations yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="in-note">A description of what each organization's records show, not a ranking. A short time to release can simply mean it had stock on hand.</p>
    </section>
@endisset

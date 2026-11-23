{{--
    Blood demand over time and the forecast for the next period (App\Support\DemandForecast).
    Expects $forecast (DemandForecast::all()), $forecastScope (who the numbers cover) and
    $forecastDemo (DemandForecast::demoRequests(), demo requests in scope).
    The page must load Chart.js.
--}}
@php
    // Request status colours, shared by every chart in the app (validated palette).
    $demandStatuses = \App\Support\RequestStatuses::ALL;
    // Months filled from imported monthly totals (bloodlink:import-demand) get a neutral series of their own:
    // the outcome of those requests is not known, so they must not borrow a status colour.
    $imports = collect($forecast)->first()['imports'] ?? ['bags' => 0, 'months' => 0, 'sources' => []];
    if ($imports['bags'] > 0) {
        $demandStatuses['imported'] = ['Imported total', '#8C877E'];
    }
    $demandSeries = collect($demandStatuses)->map(fn ($s, $key) => ['key' => $key, 'label' => $s[0], 'color' => $s[1]])->values();
    $periodNames = ['month' => ['Monthly', 'month', 'months'], 'quarter' => ['Quarterly', 'quarter', 'quarters'], 'year' => ['Yearly', 'year', 'years']];
@endphp

<style>
    .df-toggle { display: inline-flex; border: 1px solid var(--bl-border-strong); border-radius: 8px; overflow: hidden; }
    .df-toggle button { border: 0; background: #fff; color: var(--bl-text-2); font-size: .78rem; font-weight: 600; padding: .3rem .7rem; }
    .df-toggle button + button { border-left: 1px solid var(--bl-border-strong); }
    .df-toggle button.active { background: #7A231D; color: #fff; }
    .df-headline { display: flex; align-items: baseline; gap: .5rem; flex-wrap: wrap; margin: .2rem 0 .6rem; }
    .df-headline .num { font-size: 1.6rem; font-weight: 800; color: var(--bl-text); font-variant-numeric: tabular-nums; }
    .df-legend { display: flex; flex-wrap: wrap; gap: .3rem .9rem; list-style: none; padding: 0; margin: 0 0 .5rem; font-size: .76rem; color: var(--bl-text-2); }
    .df-legend .sw { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: .35rem; vertical-align: -1px; }
    .df-legend .sw.fc { background: rgba(107,104,98,.18); border: 1.5px dashed var(--bl-muted); }
    .df-chart { position: relative; height: 240px; }
    .df-types { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .4rem; margin-top: .8rem; }
    .df-type { border: 1px solid var(--bl-neutral); border-radius: 10px; padding: .4rem .55rem; display: flex; align-items: center; justify-content: space-between; font-size: .8rem; }
    .df-type strong { font-variant-numeric: tabular-nums; }
    .df-table { font-size: .8rem; margin-top: .6rem; }
    .df-table th, .df-table td { padding: .3rem .5rem; text-align: right; font-variant-numeric: tabular-nums; }
    .df-table th:first-child, .df-table td:first-child { text-align: left; }
    .df-demo { background: #FCF3D9; color: #7A5200; border-radius: 10px; padding: .5rem .8rem; font-size: .82rem; font-weight: 600; margin: 0 0 .6rem; display: flex; gap: .5rem; align-items: flex-start; }
    .df-accuracy { font-size: .8rem; color: var(--bl-text-2); margin: -.3rem 0 .6rem; }
    @media (max-width: 575.98px) { .df-types { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>

<div class="ob-panel" id="demandPanel">
    <div class="ob-panel-head">
        <p class="ob-panel-title"><i class="ph ph-chart-line-up"></i> Blood demand and forecast</p>
        <div class="df-toggle" role="group" aria-label="Period">
            @foreach ($periodNames as $kind => [$name])
                <button type="button" data-period="{{ $kind }}" class="{{ $kind === 'month' ? 'active' : '' }}" aria-pressed="{{ $kind === 'month' ? 'true' : 'false' }}">{{ $name }}</button>
            @endforeach
        </div>
    </div>

    @if (($forecastDemo ?? 0) > 0)
        <p class="df-demo" role="note"><i class="ph-fill ph-warning"></i>
            <span>Includes {{ $forecastDemo }} demo request{{ $forecastDemo === 1 ? '' : 's' }} made up for testing. These numbers are not real demand.</span></p>
    @endif

    @if ($imports['bags'] > 0)
        <p class="ob-muted mb-2" role="note"><i class="ph ph-database"></i>
            Months before this organization's own requests are filled from imported monthly totals ({{ number_format($imports['bags']) }} bags over {{ $imports['months'] }} month{{ $imports['months'] === 1 ? '' : 's' }}), shown as "Imported total" because what became of those requests is not known.
            Source: {{ implode('; ', $imports['sources']) }}.</p>
    @endif

    @foreach ($forecast as $kind => $f)
        <div data-period-view="{{ $kind }}" @if ($kind !== 'month') hidden @endif>
            <div class="df-headline">
                @if ($f['forecast'] !== null)
                    <span class="num">{{ rtrim(rtrim(number_format($f['forecast'], 1), '0'), '.') }}</span>
                    @if ($f['model']['key'] === 'average')
                        <span class="ob-muted">bags expected in {{ $f['forecastLabel'] }}, the average of the last {{ $f['window'] }} complete {{ $periodNames[$kind][2] }}</span>
                    @else
                        <span class="ob-muted">bags expected in {{ $f['forecastLabel'] }}, from the {{ strtolower($f['model']['label']) }} model, which missed by the least when tested on past months</span>
                    @endif
                @else
                    <span class="num">&mdash;</span>
                    <span class="ob-muted">Not enough data for a forecast yet: it needs {{ $f['window'] }} complete {{ $periodNames[$kind][2] }} of requests ({{ $f['completePeriods'] }} so far).</span>
                @endif
            </div>
            @if ($f['comparison'])
                @php $c = $f['comparison']; @endphp
                <details class="df-accuracy">
                    <summary style="cursor:pointer;">
                        @if ($c['fallback'])
                            Model comparison: not enough history yet
                        @else
                            Model comparison: {{ count($c['models']) }} models tested on {{ $c['tests'] }} past months
                        @endif
                    </summary>
                    @if ($c['fallback'])
                        <p class="mb-1">{{ $c['note'] }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table df-table mb-1">
                                <thead><tr><th>Model</th><th>Missed by (bags a month)</th><th>Missed by (% of bags)</th><th>Next month</th></tr></thead>
                                <tbody>
                                    @foreach ($c['models'] as $key => $scores)
                                        <tr>
                                            <td>{{ $scores['label'] }}@if ($key === $c['winner']) <strong>(used)</strong>@endif</td>
                                            <td>{{ rtrim(rtrim(number_format($scores['mae'], 1), '0'), '.') }}</td>
                                            <td>{{ rtrim(rtrim(number_format($scores['wape'], 1), '0'), '.') }}%</td>
                                            <td>{{ rtrim(rtrim(number_format($scores['next'], 1), '0'), '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="mb-1">
                            Each model forecast every month from {{ $c['from'] }} to {{ $c['to'] }} using only the months before it, and was scored on how far it missed.
                            A model replaces the 3-month average only if it missed by at least {{ (int) (\App\Support\Forecasting\ModelComparison::MARGIN * 100) }}% less.
                            @if ($c['note']) {{ $c['note'] }} @endif
                            @foreach ($c['excluded'] as $key => $why) The {{ strtolower(\App\Support\Forecasting\DemandModels::MODELS[$key]['label']) }} model is not scored yet: it {{ $why }}. @endforeach
                            @if (($forecastDemo ?? 0) > 0) This history includes demo requests, so the comparison shows how the methods behave, not real demand. @endif
                        </p>
                    @endif
                </details>
            @endif
            @if ($f['accuracy'] && $f['model']['key'] === 'average')
                <p class="df-accuracy">
                    Tested on the past {{ $f['accuracy']['tests'] }} {{ $periodNames[$kind][2] }}, this forecast was off by
                    {{ rtrim(rtrim(number_format($f['accuracy']['error'], 1), '0'), '.') }} bags on average.
                    Guessing "the same as the {{ $periodNames[$kind][1] }} before" was off by {{ rtrim(rtrim(number_format($f['accuracy']['naiveError'], 1), '0'), '.') }}.
                    A guide for planning, not a promise.
                </p>
            @endif
        </div>
    @endforeach

    <ul class="df-legend">
        @foreach ($demandStatuses as [$label, $color])
            <li><span class="sw" style="background: {{ $color }};"></span>{{ $label }}</li>
        @endforeach
        <li><span class="sw fc"></span>Forecast</li>
    </ul>
    <div class="df-chart" data-chart-wait><canvas id="demandChart" role="img" aria-label="Bags of blood requested per period, by what became of the request, with the forecast for the next period. The same numbers are in the table below."></canvas></div>
    <p class="ob-muted mt-2 mb-0">{{ $forecastScope }} Bags are counted in the period the request was posted. The current period is still running.</p>

    @foreach ($forecast as $kind => $f)
        <div data-period-view="{{ $kind }}" @if ($kind !== 'month') hidden @endif>
            @if ($f['forecastByType'])
                <div class="df-types" aria-label="Forecast by blood type for {{ $f['forecastLabel'] }}">
                    @foreach ($f['forecastByType'] as $type => $units)
                        <div class="df-type"><span class="ob-bt">{{ $type }}</span><strong>{{ rtrim(rtrim(number_format($units, 1), '0'), '.') }}</strong></div>
                    @endforeach
                </div>
            @endif
            <details class="mt-2">
                <summary class="ob-muted" style="cursor:pointer;">Show the numbers as a table</summary>
                <div class="table-responsive">
                    <table class="table df-table mb-0">
                        <thead>
                            <tr><th>{{ ucfirst($periodNames[$kind][1]) }}</th>@foreach ($demandStatuses as [$label])<th>{{ $label }}</th>@endforeach<th>Total</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($f['labels'] as $i => $label)
                                <tr>
                                    <td>{{ $label }}{{ $label === $f['current'] ? ' (so far)' : '' }}</td>
                                    @foreach (array_keys($demandStatuses) as $status)<td>{{ $f['series'][$status][$i] }}</td>@endforeach
                                    <td><strong>{{ $f['totals'][$i] }}</strong></td>
                                </tr>
                            @endforeach
                            <tr><td>{{ $f['forecastLabel'] }} (forecast)</td><td colspan="{{ count($demandStatuses) }}"></td><td><strong>{{ $f['forecast'] ?? '—' }}</strong></td></tr>
                        </tbody>
                    </table>
                </div>
            </details>
        </div>
    @endforeach
</div>

@include('partials.chartjs')
@push('scripts')
<script nonce="{{ Vite::cspNonce() }}">
    (function () {
        const canvas = document.getElementById('demandChart');
        if (!canvas) return;
        // The placeholder (app.scss, [data-chart-wait]) goes away once the chart is drawn, or if it cannot be:
        // the table under the chart holds the same numbers.
        const drawn = () => canvas.parentElement.classList.add('is-drawn');
        if (typeof Chart === 'undefined') { drawn(); return; }

        const data = @json($forecast);
        const statuses = @json($demandSeries);

        const build = (kind) => {
            const f = data[kind];
            const labels = f.labels.map((l) => l === f.current ? l + ' (so far)' : l).concat([f.forecastLabel + ' (forecast)']);
            const datasets = statuses.map((s) => ({
                label: s.label,
                data: f.series[s.key].concat([null]),
                backgroundColor: s.color,
                borderColor: '#fff', borderWidth: 1,
                borderRadius: 4, borderSkipped: 'start',
                stack: 'demand', maxBarThickness: 34,
            }));
            datasets.push({
                label: 'Forecast',
                data: f.labels.map(() => null).concat([f.forecast]),
                backgroundColor: 'rgba(107,104,98,.18)',
                borderColor: '#6B6862', borderWidth: 1.5,
                borderRadius: 4, borderSkipped: 'start',
                stack: 'demand', maxBarThickness: 34,
            });
            return { labels, datasets };
        };

        const chart = new Chart(canvas, {
            type: 'bar',
            data: build('month'),
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        padding: 10, boxPadding: 4,
                        filter: (item) => item.raw !== null && item.raw !== 0,
                        callbacks: { label: (item) => ` ${item.dataset.label}: ${item.raw} bag${item.raw === 1 ? '' : 's'}` },
                    },
                },
                scales: {
                    x: { stacked: true, grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkip: true } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0, maxTicksLimit: 5 }, grid: { color: '#F1EDE9' }, border: { display: false } },
                },
            },
        });

        drawn();

        const panel = document.getElementById('demandPanel');
        panel.querySelectorAll('[data-period]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const kind = btn.dataset.period;
                panel.querySelectorAll('[data-period]').forEach((b) => {
                    b.classList.toggle('active', b === btn);
                    b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
                });
                panel.querySelectorAll('[data-period-view]').forEach((el) => { el.hidden = el.dataset.periodView !== kind; });
                const next = build(kind);
                chart.data.labels = next.labels;
                chart.data.datasets = next.datasets;
                chart.update();
            });
        });
    })();
</script>
@endpush

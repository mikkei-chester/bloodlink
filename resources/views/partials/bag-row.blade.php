{{--
    Stock by blood type as a row of bags, for phones (the organization dashboard shows the bars from 768px up).
    A bag fills in proportion to the bags on hand; the type, the count and the state are words under it, so colour
    is never the only signal. States come from App\Support\StockStatus (never a threshold here). No pulsing or
    glow: an out bag is empty and says "Out". The fill rises once and stops (also under Reduce motion).

    @include('partials.bag-row', ['stockStatus' => $stockStatus, 'bloodTypes' => $bloodTypes])
--}}
@php
    $bagScale = max(1, collect($stockStatus)->max('units'), config('blood.stock.low_units') * 4);
    $bagTone = ['out_of_stock' => 'out', 'critical' => 'low', 'low' => 'low'];
    $bagWord = ['out_of_stock' => 'Out', 'critical' => 'Critical', 'low' => 'Low'];
@endphp
<style>
    .bag-defs { position: absolute; }
    .bag-row { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1.1rem .5rem; margin: 0; padding: 0; list-style: none; }
    .bag { display: flex; flex-direction: column; align-items: center; gap: .3rem; min-width: 0; text-align: center; }
    .bag-art { position: relative; display: block; width: 100%; max-width: 46px; padding-bottom: 11px; }
    /* the tube leaving the bottom of the bag */
    .bag-art::after { content: ""; position: absolute; bottom: 0; left: 50%; width: 7px; height: 12px; margin-left: -3.5px; border-radius: 0 0 3px 3px; background: var(--bl-border-strong); }
    .bag-body { position: relative; display: block; width: 100%; aspect-ratio: 100 / 140; overflow: hidden; background: var(--bl-track); clip-path: url(#bagShape); }
    .bag-fill { position: absolute; right: 0; bottom: 0; left: 0; height: var(--fill, 0%); background: linear-gradient(180deg, #C4423C 0%, #8F2A26 100%); animation: bag-rise 1s cubic-bezier(.2, .7, .2, 1) both; animation-delay: calc(var(--i, 0) * 70ms + 150ms); }
    .bag-low .bag-fill { background: linear-gradient(180deg, #E2A24A 0%, #B9791F 100%); }
    .bag-line { position: absolute; top: 0; left: 0; width: 100%; height: auto; aspect-ratio: 100 / 140; overflow: visible; color: var(--bl-border-strong); pointer-events: none; }
    .bag-out .bag-line { color: var(--bl-crimson); }
    .bag-n { font-size: .95rem; font-weight: 800; font-variant-numeric: tabular-nums; line-height: 1.1; }
    .bag-state { min-height: 1em; font-size: .8125rem; font-weight: 700; line-height: 1.1; color: var(--bl-text-2); }
    .bag-out .bag-state { color: var(--bl-crimson); }
    @keyframes bag-rise { from { height: 0%; } }
    html[data-motion="reduce"] .bag-fill { animation: none; }
    @media (prefers-reduced-motion: reduce) { .bag-fill { animation: none; } }
</style>
{{-- One shared outline; each bag is clipped to it and filled in proportion to its stock --}}
<svg class="bag-defs" width="0" height="0" aria-hidden="true" focusable="false"><defs><clipPath id="bagShape" clipPathUnits="objectBoundingBox"><path d="M0.15 0 L0.85 0 Q0.95 0 0.95 0.08 L1 0.86 Q1 1 0.88 1 L0.12 1 Q0 1 0 0.86 L0.05 0.08 Q0.05 0 0.15 0 Z"/></clipPath></defs></svg>
<ul class="bag-row">
    @foreach ($bloodTypes as $type)
        @php
            $st = $stockStatus[$type];
            $units = (int) $st['units'];
            $tone = $bagTone[$st['status']] ?? 'ok';
            $fill = $units > 0 ? min(97, max(11, (int) round(10 + 87 * $units / $bagScale))) : 0;
        @endphp
        {{-- A plain list item (a role on the li would stop it being one); the drawing is hidden and one sentence is read instead. --}}
        <li class="bag bag-{{ $tone }}" style="--fill: {{ $fill }}%; --i: {{ $loop->index }};">
            <span class="visually-hidden">{{ $type }}: {{ $units }} bag{{ $units === 1 ? '' : 's' }}{{ isset($bagWord[$st['status']]) ? ', ' . strtolower($st['label']) : '' }}</span>
            <span class="bag-art" aria-hidden="true">
                <span class="bag-body"><span class="bag-fill"></span></span>
                <svg class="bag-line" viewBox="0 0 100 140" preserveAspectRatio="none" focusable="false"><path d="M15 0 L85 0 Q95 0 95 11.2 L100 120.4 Q100 140 88 140 L12 140 Q0 140 0 120.4 L5 11.2 Q5 0 15 0 Z" fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke"/><ellipse cx="50" cy="15" rx="10" ry="4.6" fill="none" stroke="currentColor" stroke-width="1.5" vector-effect="non-scaling-stroke"/></svg>
            </span>
            <span class="ob-bt" aria-hidden="true">{{ $type }}</span>
            <span class="bag-n" aria-hidden="true">{{ $units }}</span>
            <span class="bag-state" aria-hidden="true">{{ $bagWord[$st['status']] ?? '' }}</span>
        </li>
    @endforeach
</ul>

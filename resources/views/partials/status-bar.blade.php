{{--
    One stacked bar with a legend underneath: how a total splits across statuses.
    Uses the .ob-stack / .ob-legend styles from organization.partials.ui.

    @include('partials.status-bar', ['segments' => \App\Support\RequestStatuses::segments($counts), 'what' => 'Requests by status'])

    $segments is a list of [label, count, colour]; $what names the chart for screen readers.
--}}
@php $segmentTotal = collect($segments)->sum(fn ($s) => $s[1]); @endphp
<div class="ob-stack" role="img" aria-label="{{ $what }}: {{ collect($segments)->map(fn ($s) => $s[1] . ' ' . strtolower($s[0]))->join(', ') }}">
    @foreach ($segments as [$label, $count, $fill])
        @if ($count > 0)
            <span style="flex: {{ $count }} 1 0; background: {{ $fill }};" title="{{ $label }}: {{ $count }} of {{ $segmentTotal }}"></span>
        @endif
    @endforeach
</div>
<ul class="ob-legend">
    @foreach ($segments as [$label, $count, $fill])
        <li><span class="sw" style="background: {{ $fill }};"></span> {{ $label }} <span class="num">{{ $count }}</span></li>
    @endforeach
</ul>

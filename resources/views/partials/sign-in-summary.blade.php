{{-- The last 30 days of sign-ins as tiles. $summary comes from App\Support\LoginHistory::summary(). --}}
@php
    $tiles = [
        ['Signed in', $summary['signins'], 'ph-sign-in', '#DCEEE0', '#1F5C36', 'times'],
        ['Wrong password', $summary['failed'], 'ph-warning', '#FCF3D9', '#7A5200', 'attempts'],
        ['Locked out', $summary['locked'], 'ph-lock-key', 'var(--bl-crimson-tint)', 'var(--bl-crimson)', 'times'],
        ['New devices', $summary['new_devices'], 'ph-device-mobile', '#DCE9F7', '#1F4E7C', 'sign-ins'],
    ];
    if ($showUnknown ?? false) {
        $tiles[] = ['Unknown emails', $summary['unknown'], 'ph-question', 'var(--bl-neutral)', 'var(--bl-text-2)', 'attempts'];
    }
@endphp
<div class="row g-3 mb-3">
    @foreach ($tiles as [$label, $value, $icon, $bg, $fg, $unit])
        <div class="col-6 col-lg">
            <div class="ob-kpi">
                <span class="ob-kpi-icon" style="background: {{ $bg }}; color: {{ $fg }};"><i class="ph {{ $icon }}"></i></span>
                <div>
                    <div class="ob-kpi-label">{{ $label }}</div>
                    <div class="ob-kpi-value">{{ number_format($value) }}</div>
                    <div class="ob-kpi-caption">last 30 days</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

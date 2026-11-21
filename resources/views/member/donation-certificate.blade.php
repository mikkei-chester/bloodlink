{{-- A standalone page so it prints on its own (no sidebar); literal colours, as it does not load app.scss. --}}
@php
    $ordinal = function (int $n): string {
        $suffix = in_array($n % 100, [11, 12, 13], true) ? 'th' : (['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th');

        return $n.$suffix;
    };
    $bags = $donation['units'].' bag'.($donation['units'] === 1 ? '' : 's');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Donation certificate · {{ $donation['id'] }} · BloodLink</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #F4EFEA; font-family: Georgia, 'Times New Roman', serif; color: #2B2522; }
        .toolbar { display: flex; gap: .6rem; justify-content: center; flex-wrap: wrap; padding: 1rem; font-family: system-ui, sans-serif; }
        .toolbar button, .toolbar a { font: 600 .9rem system-ui, sans-serif; border-radius: 10px; padding: .6rem 1.1rem; cursor: pointer; text-decoration: none; }
        .toolbar button { background: #7A231D; color: #fff; border: 0; }
        .toolbar a { background: #fff; color: #3D3633; border: 1px solid #CFC6BF; }
        .sheet { max-width: 960px; margin: 0 auto 2rem; background: #fff; border: 10px solid #7A231D; outline: 2px solid #E9C9C3; outline-offset: -22px; padding: 3.2rem 3.5rem; text-align: center; }
        .brand { display: inline-flex; align-items: center; gap: .55rem; color: #7A231D; font: 800 1.05rem system-ui, sans-serif; letter-spacing: .06em; }
        .eyebrow { margin-top: 1.6rem; font: 700 .8rem system-ui, sans-serif; letter-spacing: .22em; text-transform: uppercase; color: #8A5A52; }
        h1 { font-size: 2.6rem; font-weight: 400; margin: .4rem 0 1.4rem; color: #7A231D; text-wrap: balance; }
        .lead { font-size: 1.05rem; color: #5E5652; margin: 0; }
        .name { font-size: 2.2rem; margin: .5rem 0 .9rem; border-bottom: 1px solid #D9CCC5; display: inline-block; padding: 0 1.5rem .4rem; }
        .what { font-size: 1.12rem; line-height: 1.65; max-width: 44rem; margin: 0 auto; text-wrap: pretty; }
        .what strong { color: #7A231D; }
        .count { margin-top: 1.4rem; display: inline-block; background: #FBEDEA; color: #7A231D; border-radius: 999px; padding: .45rem 1.1rem; font: 700 .9rem system-ui, sans-serif; }
        .foot { display: flex; justify-content: space-between; gap: 1rem; margin-top: 2.6rem; font: .78rem system-ui, sans-serif; color: #6B6360; text-align: left; flex-wrap: wrap; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { margin: 0; max-width: none; }
        }
        @media (max-width: 600px) {
            .sheet { padding: 2rem 1.25rem; border-width: 6px; outline-offset: -14px; }
            h1 { font-size: 1.8rem; }
            .name { font-size: 1.6rem; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" id="printCertificate">Print or save as PDF</button>
        <a href="{{ route('ui.donation-history') }}">Back to my donations</a>
    </div>

    <main class="sheet">
        <div class="brand"><x-brand-mark size="28" /> BLOODLINK</div>
        <div class="eyebrow">Certificate of blood donation</div>
        <h1>Thank you for giving blood</h1>
        <p class="lead">This is to thank</p>
        <div class="name">{{ $user->name }}</div>
        <p class="what">
            who gave <strong>{{ $bags }}</strong> of whole blood, type <strong>{{ $donation['type'] }}</strong>,
            on <strong>{{ $donation['date'] }}</strong> at <strong>{{ $donation['org'] }}</strong>{{ $donation['city'] && $donation['city'] !== '—' ? ', '.$donation['city'] : '' }}
            ({{ strtolower($donation['kind']) === 'blood request' ? 'a donation for a patient\'s blood request' : $donation['drive'] }}).
        </p>
        <div class="count">Your {{ $ordinal($number) }} donation recorded on BloodLink{{ $total > 1 ? ' · '.$total.' in all' : '' }}</div>

        <div class="foot">
            <span>Reference {{ $donation['id'] }} · issued {{ now()->toDisplay()->format('M j, Y') }}</span>
            <span>Made by BloodLink from the blood bank's own record of the donation. It is a thank-you, not a medical record.</span>
        </div>
    </main>

    <script nonce="{{ Vite::cspNonce() }}">
        document.getElementById('printCertificate').addEventListener('click', () => window.print());
    </script>
</body>
</html>

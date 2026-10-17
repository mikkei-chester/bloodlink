{{--
    A member's drive check-in QR code. Blood bank staff scan it (or type the code) to open the member
    on their check-in page and log the donation. Expects $user, the signed-in member.
--}}
@php
    $checkinCode = $user->checkinCode();
    $checkinUrl = route('organization.checkin', $checkinCode);
@endphp

<div class="ck-qr">
    <div class="ck-qr-img" data-qr="{{ $checkinUrl }}" role="img" aria-label="Check-in QR code"></div>
    <div>
        <div class="ck-qr-title"><i class="bi bi-qr-code-scan"></i> Your check-in code</div>
        <div class="ck-qr-code">{{ implode('-', str_split($checkinCode, 5)) }}</div>
        <div class="ck-qr-text">Show this at a drive or blood bank. Staff scan it to find you and log your donation. Only blood bank staff can open it.</div>
    </div>
</div>

@once
    @push('scripts')
    <style>
        .ck-qr { display: flex; gap: 1rem; align-items: center; border: 1px solid var(--bl-border); border-radius: 14px; padding: .9rem 1rem; background: #fff; }
        .ck-qr-img { width: 116px; height: 116px; flex-shrink: 0; background: #fff; }
        .ck-qr-img svg { width: 100%; height: 100%; display: block; }
        .ck-qr-title { font-weight: 800; color: var(--bl-text); font-size: .92rem; }
        .ck-qr-title i { color: var(--bl-crimson-accent); }
        .ck-qr-code { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 800; font-size: 1.15rem; letter-spacing: .08em; color: var(--bl-crimson); margin: .15rem 0; }
        .ck-qr-text { color: var(--bl-muted); font-size: .8rem; }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js" integrity="sha384-mZT2gIty7ZDdOGkxfP6joZcYdMW1Jvj9dRlfpTmaJAKKXTqzygtB22k7FLe+KZC1" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script>
        document.querySelectorAll('[data-qr]').forEach((el) => {
            if (typeof qrcode === 'undefined') { el.textContent = ''; return; }
            const qr = qrcode(0, 'M');
            qr.addData(el.dataset.qr);
            qr.make();
            el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
        });
    </script>
    @endpush
@endonce

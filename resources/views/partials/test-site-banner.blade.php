{{-- Shown on every page of a test copy (config app.test_site), never on the real site. --}}
@if (config('app.test_site'))
    <div role="note" style="background:#FFF3CD;color:#4A3200;border-bottom:1px solid #E9D48A;text-align:center;font:600 13px/1.4 system-ui,-apple-system,'Segoe UI',sans-serif;padding:6px 12px;padding-top:calc(6px + env(safe-area-inset-top, 0px))">
        Test site: the organizations, people and bags here are made up. Do not enter real personal or medical details.
    </div>
@endif

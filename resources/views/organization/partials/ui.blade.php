{{-- Shared look for the organization portal pages: slim header, white tiles and panels. --}}
<style>
    .ob { color: var(--bl-text); }

    /* Page header */
    .ob-head { display: flex; align-items: center; gap: .85rem; flex-wrap: wrap; margin-bottom: 1rem; }
    .ob-head h1 { font-weight: 800; font-size: 1.45rem; margin: 0; letter-spacing: -0.01em; }
    .ob-eyebrow { font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--bl-faint); }
    .ob-head-sub { color: var(--bl-muted); font-size: .84rem; margin: .1rem 0 0; }
    .ob-avatar { width: 48px; height: 48px; border-radius: 12px; flex-shrink: 0; background: var(--bl-crimson); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; font-weight: 800; }
    .ob-back { display: inline-flex; align-items: center; gap: .35rem; color: var(--bl-muted); font-size: .84rem; font-weight: 600; text-decoration: none; margin-bottom: .6rem; }
    .ob-back:hover { color: var(--bl-crimson); }

    /* Buttons */
    .ob-btn { border: 1px solid var(--bl-border-strong); background: #fff; color: var(--bl-text-2); border-radius: 10px; padding: .5rem .95rem; font-size: .84rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: .4rem; white-space: nowrap; }
    .ob-btn:hover { background: var(--bl-hover); color: var(--bl-text); }
    .ob-btn-primary { background: var(--bl-crimson); border-color: var(--bl-crimson); color: #fff; }
    .ob-btn-primary:hover { background: var(--bl-crimson-hover); border-color: var(--bl-crimson-hover); color: #fff; }
    .ob-btn-sm { padding: .35rem .7rem; font-size: .78rem; border-radius: 8px; }
    .ob-link { font-size: .8rem; font-weight: 700; color: var(--bl-crimson); text-decoration: none; white-space: nowrap; }
    .ob-link:hover { color: var(--bl-crimson-hover); text-decoration: underline; }

    /* KPI tiles */
    .ob-kpi { position: relative; display: flex; align-items: flex-start; gap: .85rem; width: 100%; height: 100%; background: #fff; border: 1px solid var(--bl-border); border-radius: 14px; padding: 1rem 1.1rem; color: inherit; text-decoration: none; text-align: left; transition: box-shadow .15s ease, border-color .15s ease; }
    a.ob-kpi:hover, button.ob-kpi:hover { border-color: #E0D6D0; box-shadow: 0 6px 16px rgba(28,28,30,.06); color: inherit; }
    /* A tile that opens a page shows an arrow, so it reads differently from a tile that only informs (signifier). */
    a.ob-kpi, button.ob-kpi { padding-right: 2rem; }
    a.ob-kpi::after, button.ob-kpi::after { content: "\F285"; font-family: "bootstrap-icons"; position: absolute; top: 1rem; right: .9rem; font-size: .8rem; line-height: 1; color: var(--bl-muted); transition: color .15s ease, transform .15s ease; }
    a.ob-kpi:hover::after, a.ob-kpi:focus-visible::after, button.ob-kpi:hover::after, button.ob-kpi:focus-visible::after { color: var(--bl-crimson); transform: translateX(2px); }
    .ob-kpi-icon { width: 40px; height: 40px; border-radius: 10px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1.05rem; }
    .ob-kpi-label { font-size: .7rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--bl-muted); }
    .ob-kpi-value { font-size: 1.75rem; font-weight: 700; line-height: 1.15; }
    .ob-kpi-caption { font-size: .78rem; color: var(--bl-muted); margin-top: .1rem; }

    /* Panels */
    .ob-panel { background: #fff; border: 1px solid var(--bl-border); border-radius: 14px; padding: 1.1rem 1.25rem; }
    .ob-panel-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: .8rem; }
    .ob-panel-title { font-weight: 700; font-size: .98rem; margin: 0; display: flex; align-items: center; gap: .45rem; }
    .ob-panel-title i { color: var(--bl-crimson-accent); }
    .ob-muted { color: var(--bl-muted); font-size: .8rem; }

    /* Tables */
    .ob-table { width: 100%; margin: 0; font-size: .86rem; }
    .ob-table thead th { color: var(--bl-muted); font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; padding: .5rem .6rem; border-bottom: 1px solid var(--bl-neutral); white-space: nowrap; }
    .ob-table tbody td { padding: .6rem; border-bottom: 1px solid var(--bl-divider); vertical-align: middle; }
    .ob-table tbody tr:last-child td { border-bottom: 0; }
    .ob-table th:first-child, .ob-table td:first-child { padding-left: 0; }
    .ob-table th:last-child, .ob-table td:last-child { padding-right: 0; }

    /* Chips and badges */
    .ob-bt { display: inline-flex; min-width: 38px; height: 26px; padding: 0 .45rem; align-items: center; justify-content: center; border-radius: 7px; background: var(--bl-crimson-tint); color: var(--bl-crimson); font-weight: 800; font-size: .78rem; }
    .ob-badge { font-size: .72rem; font-weight: 700; padding: .22rem .6rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; }
    .ob-badge-amber { background: #FCF3D9; color: #7A5200; }
    .ob-badge-blue { background: #DCE9F7; color: #1F4E7C; }
    .ob-badge-green { background: #DCEEE0; color: #1F5C36; }
    .ob-badge-grey { background: var(--bl-neutral); color: var(--bl-text-2); }
    .ob-badge-red { background: var(--bl-crimson-tint); color: var(--bl-crimson); }

    /* Charts drawn in HTML: bars by blood type (one hue, length carries the amount),
       a stacked bar with its legend (partials.status-bar), and ranked list rows. */
    .ob-bar-row { display: flex; align-items: center; gap: .7rem; padding: .3rem 0; }
    .ob-bar-track { flex: 1; height: 10px; background: var(--bl-track); border-radius: 4px; overflow: hidden; }
    .ob-bar-fill { height: 100%; min-width: 2px; background: var(--bl-crimson-accent); border-radius: 0 4px 4px 0; }
    .ob-bar-num { width: 30px; text-align: right; font-weight: 700; font-size: .88rem; font-variant-numeric: tabular-nums; }
    .ob-bar-flag { width: 92px; text-align: right; }
    .ob-bar-flag .ob-badge { font-size: .66rem; padding: .15rem .45rem; }
    .ob-stack { display: flex; gap: 2px; height: 10px; border-radius: 4px; overflow: hidden; margin-bottom: .7rem; }
    .ob-stack span { min-width: 6px; }
    .ob-legend { list-style: none; margin: 0; padding: 0; }
    .ob-legend li { display: flex; align-items: center; gap: .5rem; padding: .22rem 0; font-size: .84rem; color: var(--bl-text-2); }
    .ob-legend .sw { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
    .ob-legend .num { margin-left: auto; font-weight: 700; color: var(--bl-text); font-variant-numeric: tabular-nums; }
    .ob-legend.inline { display: flex; gap: 1.1rem; flex-wrap: wrap; }
    .ob-legend.inline .line { width: 16px; height: 3px; border-radius: 2px; }
    .ob-item { display: flex; align-items: center; gap: .75rem; padding: .5rem 0; border-bottom: 1px solid var(--bl-divider); }
    .ob-item:last-child { border-bottom: 0; }

    /* Empty panel (partials.empty-state) */
    .ob-empty { text-align: center; padding: 1.5rem 1rem; color: var(--bl-muted); font-size: .84rem; }
    .ob-empty > i { font-size: 1.6rem; color: var(--bl-faint); }
    .ob-empty .t { font-weight: 700; color: var(--bl-text); margin-top: .4rem; }

    /* Forms */
    .ob-label { font-size: .76rem; font-weight: 700; color: var(--bl-text-2); margin-bottom: .25rem; }
    .ob-input { border: 1px solid var(--bl-border-strong); border-radius: 10px; font-size: .88rem; padding: .55rem .8rem; }
    .form-select.ob-input { padding-right: 2.25rem; }
    .ob-input:focus { border-color: var(--bl-crimson); box-shadow: 0 0 0 3px rgba(122,35,29,.12); }
    .ob-hint { color: var(--bl-muted); font-size: .76rem; margin-top: .25rem; }

    /* Flash messages */
    .ob-alert { border-radius: 10px; padding: .6rem .9rem; font-size: .86rem; font-weight: 600; margin-bottom: 1rem; display: flex; align-items: flex-start; gap: .5rem; }
    .ob-alert-success { background: #DCEEE0; color: #1F5C36; }
    .ob-alert-danger { background: var(--bl-crimson-tint); color: var(--bl-crimson); }
    .ob-alert-warning { background: #FCF3D9; color: #7A5200; }

    /* Pagination */
    .ob-pagination .page-link { color: var(--bl-crimson); border-color: var(--bl-border); font-size: .84rem; font-weight: 600; }
    .ob-pagination .page-item.active .page-link { background: var(--bl-crimson); border-color: var(--bl-crimson); color: #fff; }
</style>

@if (session('success'))
    <div class="ob-alert ob-alert-success"><i class="bi bi-check-circle-fill"></i> <span>{{ session('success') }}</span></div>
@endif

@if (session('error'))
    <div class="ob-alert ob-alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <span>{{ session('error') }}</span></div>
@endif

@if ($errors->any())
    <div class="ob-alert ob-alert-danger">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div>
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    </div>
@endif

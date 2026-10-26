{{-- The admin pages use the same look as the organization portal, plus a few admin-only pieces. --}}
<style>
    /* Status tabs with counts */
    .ad-tabs { display: flex; gap: .4rem; flex-wrap: wrap; }
    .ad-tab { display: inline-flex; align-items: center; gap: .45rem; border: 1px solid var(--bl-border-strong); background: #fff; color: var(--bl-text-2); font-size: .82rem; font-weight: 600; padding: .4rem .8rem; border-radius: 999px; text-decoration: none; }
    .ad-tab:hover { border-color: var(--bl-crimson); color: var(--bl-crimson); }
    .ad-tab.active { background: var(--bl-crimson); border-color: var(--bl-crimson); color: #fff; }
    .ad-tab .cnt { font-size: .72rem; font-weight: 700; background: var(--bl-neutral); color: var(--bl-text-2); border-radius: 999px; padding: 0 .45rem; font-variant-numeric: tabular-nums; }
    .ad-tab.active .cnt { background: rgba(255,255,255,.22); color: #fff; }

    .ad-toolbar { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; margin: .9rem 0; }
    .ad-toolbar .search { flex: 1 1 220px; }

    /* Person / organization cell */
    .ad-who { display: flex; align-items: center; gap: .65rem; min-width: 0; }
    .ad-initial { width: 34px; height: 34px; border-radius: 50%; flex-shrink: 0; background: var(--bl-track); color: var(--bl-crimson); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: .82rem; }
    .ad-initial.sq { border-radius: 9px; }
    .ad-name { font-weight: 700; color: var(--bl-text); text-decoration: none; }
    a.ad-name:hover { color: var(--bl-crimson); }
    .ad-doc { font-size: .8rem; font-weight: 600; color: var(--bl-crimson); text-decoration: none; white-space: nowrap; }
    .ad-doc:hover { text-decoration: underline; }

    /* A row opened from a dashboard link (#org-12, #donor-7) is scrolled into view and tinted. */
    tr[id] { scroll-margin-top: 5rem; }
    tr:target td { background: var(--bl-crimson-tint); }
</style>

@include('organization.partials.ui')

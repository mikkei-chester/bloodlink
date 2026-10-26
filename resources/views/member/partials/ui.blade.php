{{-- Shared look for the member (donor / requester) pages. Builds on the styles used by the other portals. --}}
<style>
    /* Filter tabs with counts */
    .mb-tabs { display: flex; gap: .4rem; flex-wrap: wrap; }
    .mb-tab { display: inline-flex; align-items: center; gap: .45rem; border: 1px solid var(--bl-border-strong); background: #fff; color: var(--bl-text-2); font-size: .82rem; font-weight: 600; padding: .4rem .8rem; border-radius: 999px; text-decoration: none; cursor: pointer; }
    .mb-tab:hover { border-color: var(--bl-crimson); color: var(--bl-crimson); }
    .mb-tab.active { background: var(--bl-crimson); border-color: var(--bl-crimson); color: #fff; }
    .mb-tab .cnt { font-size: .72rem; font-weight: 700; background: var(--bl-neutral); color: var(--bl-text-2); border-radius: 999px; padding: 0 .45rem; font-variant-numeric: tabular-nums; }
    .mb-tab.active .cnt { background: rgba(255,255,255,.22); color: #fff; }

    .mb-toolbar { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; }
    .mb-toolbar .search { flex: 1 1 220px; }

    /* List rows */
    .mb-row { display: flex; align-items: center; gap: .85rem; padding: .7rem 0; border-bottom: 1px solid var(--bl-divider); }
    .mb-row:last-child { border-bottom: 0; }
    .mb-row-title { font-weight: 700; font-size: .92rem; }
    .mb-icon { width: 36px; height: 36px; border-radius: 10px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: .95rem; background: var(--bl-track); color: var(--bl-crimson); }
    .mb-bt-lg { min-width: 46px; height: 40px; border-radius: 10px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; padding: 0 .4rem; background: var(--bl-crimson); color: #fff; font-weight: 800; font-size: .95rem; }
    .mb-date { flex-shrink: 0; width: 50px; text-align: center; background: var(--bl-hover); border-radius: 10px; padding: .4rem 0; line-height: 1.1; }
    .mb-date .m { display: block; font-size: .64rem; font-weight: 800; text-transform: uppercase; color: var(--bl-crimson-accent); }
    .mb-date .d { display: block; font-size: 1.15rem; font-weight: 800; }
    .mb-meta { color: var(--bl-muted); font-size: .8rem; display: flex; flex-wrap: wrap; gap: .1rem .8rem; }
    .mb-meta i { color: var(--bl-faint); }
    .mb-empty { text-align: center; padding: 2.25rem 1rem; color: var(--bl-muted); }
    .mb-empty i { font-size: 1.8rem; color: #C9C2BB; }
    .mb-empty .t { font-weight: 700; color: var(--bl-text); margin-top: .5rem; }

    /* Key / value rows */
    .mb-kv { display: flex; justify-content: space-between; gap: 1rem; padding: .45rem 0; border-bottom: 1px solid var(--bl-divider); font-size: .88rem; }
    .mb-kv:last-child { border-bottom: 0; }
    .mb-kv .k { color: var(--bl-muted); }
    .mb-kv .v { font-weight: 600; text-align: right; overflow-wrap: anywhere; }

    /* Pop-ups */
    .mb-modal .modal-content { border: 0; border-radius: 16px; }
    .mb-modal .modal-header { border-bottom: 1px solid var(--bl-neutral); padding: 1rem 1.25rem; }
    .mb-modal .modal-title { font-weight: 800; font-size: 1.05rem; display: flex; align-items: center; gap: .5rem; }
    .mb-modal .modal-title i { color: var(--bl-crimson-accent); }
    .mb-modal .modal-body { padding: 1.1rem 1.25rem; }
    .mb-modal .modal-footer { border-top: 1px solid var(--bl-neutral); padding: .8rem 1.25rem; }
    .mb-block { background: var(--bl-inset); border: 1px solid var(--bl-neutral); border-radius: 12px; padding: .8rem 1rem; }
    .mb-block-title { font-size: .7rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--bl-muted); margin-bottom: .3rem; }

    /* Steps */
    .mb-steps { list-style: none; margin: 0; padding: 0; }
    .mb-steps li { display: flex; gap: .65rem; padding: .35rem 0; font-size: .84rem; color: var(--bl-text-2); }
    .mb-steps .dot { width: 22px; height: 22px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: .72rem; font-weight: 800; background: var(--bl-neutral); color: var(--bl-muted); }
    .mb-steps li.done .dot { background: #DCEEE0; color: #1F5C36; }
    .mb-steps li.current .dot { background: var(--bl-crimson); color: #fff; }
    .mb-steps li.closed .dot { background: #EDE3F2; color: #6B4685; }
    .mb-steps li.current strong { color: var(--bl-crimson); }
    .mb-steps strong { display: block; color: var(--bl-text); font-size: .86rem; }
</style>

@include('organization.partials.ui')

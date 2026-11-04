{{--
    Shared by the three dashboards (member, organization, admin), on top of the portal's own ui partial.
    Wrap the page in <div class="ob db">. Pieces:
      .db-next   one "what to do next" card at the top (member)
      .db-strip  the day's numbers in one bar; a linked number is an <a class="db-stat"> and shows a chevron
      .db-fold   a <details> section that stays closed until opened (trends, forecast, system health)
    Motion: press feedback and one short entrance. html[data-motion="reduce"] and the device setting stop it (app.scss).
--}}
<style>
    .db { --db-ease-out: cubic-bezier(.23, 1, .32, 1); }

    /* Readable sizes on every dashboard: nothing under 13px */
    .db .ob-head { margin-bottom: 1.25rem; }
    .db .ob-head-sub { font-size: .9rem; }
    .db .ob-panel-title { font-size: 1.05rem; }
    .db .ob-muted { font-size: .875rem; }
    .db .ob-link { font-size: .875rem; }

    /* Press feedback: whatever you tap answers at once */
    .db .ob-btn,
    .db a.db-stat,
    .db a.db-next { transition: transform 120ms var(--db-ease-out), background-color 150ms ease, border-color 150ms ease, box-shadow 150ms ease; }
    .db .ob-btn:active,
    .db a.db-stat:active { transform: scale(.97); }
    .db a.db-next:active { transform: scale(.99); }

    /* ---------- Next step ---------- */
    .db-next {
        display: flex; align-items: center; flex-wrap: wrap; gap: 1rem 1.25rem;
        margin-bottom: 1rem; padding: 1.25rem 1.5rem;
        background: #fff; border: 1px solid var(--bl-border); border-radius: 16px;
        color: inherit; text-decoration: none;
        animation: dbRise 260ms var(--db-ease-out) both;
    }
    a.db-next:hover { border-color: var(--bl-border-strong); box-shadow: 0 10px 24px -18px rgba(28, 28, 30, .35); color: inherit; }
    a.db-next:focus-visible { outline: 2px solid var(--bl-crimson); outline-offset: 2px; }
    .db-next-icon {
        display: grid; place-items: center; flex-shrink: 0; width: 52px; height: 52px;
        border-radius: 14px; font-size: 1.35rem;
        background: var(--bl-crimson-tint); color: var(--bl-crimson-accent);
    }
    .db-next-icon.is-ready { background: #DCEEE0; color: #2E7D42; }
    .db-next-icon.is-wait { background: var(--bl-track); color: var(--bl-text-2); }
    .db-next-icon .ob-bt { min-width: 0; height: auto; padding: 0; background: none; font-size: 1.05rem; }
    .db-next-body { flex: 1 1 16rem; min-width: 0; }
    .db-next-title { margin: 0; font-size: 1.2rem; font-weight: 800; line-height: 1.3; letter-spacing: -.01em; }
    .db-next-text { margin: .25rem 0 0; font-size: .95rem; color: var(--bl-text-2); }
    .db-next-meta { display: flex; align-items: center; flex-wrap: wrap; gap: .5rem .75rem; margin-top: .6rem; }
    .db-next-status {
        display: inline-flex; align-items: center; gap: .4rem; padding: .2rem .65rem;
        font-size: .85rem; font-weight: 700; color: var(--bl-text-2);
        background: var(--bl-neutral); border-radius: 999px; white-space: nowrap;
    }
    .db-next-status .dot { width: .5rem; height: .5rem; border-radius: 50%; }
    .db-steps { display: flex; gap: 4px; width: 9rem; }
    .db-steps span { flex: 1; height: 6px; border-radius: 3px; background: var(--bl-track); }
    .db-next-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
    .db-next .ob-btn { min-height: 44px; padding-inline: 1.1rem; font-size: .9rem; }
    @keyframes dbRise { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }

    /* ---------- Summary strip ---------- */
    .db-strip {
        display: grid; grid-template-columns: repeat(var(--db-cols, 4), minmax(0, 1fr));
        margin-bottom: 1rem; overflow: hidden;
        background: #fff; border: 1px solid var(--bl-border); border-radius: 14px;
    }
    /* Hairlines on the left and top; the strip's edge clips the outer ones, so wrapped rows still divide cleanly */
    .db-stat { position: relative; display: block; min-width: 0; padding: .95rem 1.15rem; color: inherit; text-decoration: none; box-shadow: -1px -1px 0 var(--bl-divider); }
    a.db-stat:hover { background: var(--bl-hover); color: inherit; }
    a.db-stat:focus-visible { outline: 2px solid var(--bl-crimson); outline-offset: -2px; }
    .db-stat-label { font-size: .8125rem; font-weight: 600; color: var(--bl-muted); }
    .db-stat-value { display: flex; align-items: center; gap: .35rem; margin-top: .1rem; font-size: 1.45rem; font-weight: 700; line-height: 1.2; font-variant-numeric: tabular-nums; }
    .db-stat-value.is-word { font-size: 1.15rem; line-height: 1.45; }
    a.db-stat .db-stat-value::after { content: "\F285"; font-family: "bootstrap-icons"; font-size: .75rem; color: var(--bl-faint); transition: transform 150ms ease, color 150ms ease; }
    a.db-stat:hover .db-stat-value::after { color: var(--bl-crimson); transform: translateX(2px); }
    .db-stat-caption { margin-top: .15rem; font-size: .8125rem; color: var(--bl-muted); }
    .db-meter { height: 5px; margin-top: .45rem; overflow: hidden; border-radius: 4px; background: var(--bl-crimson-tint); }
    .db-meter span { display: block; height: 100%; min-width: 4px; border-radius: 4px; background: var(--bl-crimson-accent); }
    @media (max-width: 991.98px) {
        .db-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .db-strip > .db-stat:last-child:nth-child(odd) { grid-column: 1 / -1; }
    }

    @media (hover: none) {
        a.db-next:hover { box-shadow: none; }
    }
</style>

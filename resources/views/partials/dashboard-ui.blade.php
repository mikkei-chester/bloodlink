{{--
    Shared by the three dashboards (member, organization, admin), on top of the portal's own ui partial.
    Wrap the page in <div class="ob db">. Pieces:
      .db-next   one "what to do next" card at the top (member)
      .db-strip  the day's numbers in one bar; a linked number is an <a class="db-stat"> and shows a chevron
      .db-fold   a <details> section that stays closed until opened (trends, forecast, system health)
      .db-act    layer 1, "act now": a tinted band whose rows are white (add to an .ob-panel); .db-ref is layer 3, a quieter reference panel
      .db-top    on a .row: panels keep their own height; .db-date is a month-over-day block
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

    /* ---------- Layers (redesign 2026-11-22) ----------
       Layer 1 "act now" leads the page: a tinted band whose rows are white and carry their own button.
       Layer 2 (strip, working panels) keeps the plain white card. Layer 3 "reference" steps back: a smaller
       title with no icon, a lighter border, so panels read at three weights instead of one. */
    .db .db-act { background: var(--bl-crimson-tint); border-color: rgba(166, 50, 47, .3); padding: 1.15rem 1.25rem 1.25rem; box-shadow: 0 16px 28px -24px rgba(122, 35, 29, .6); }
    .db .db-act .ob-panel-title { font-size: 1.2rem; font-weight: 800; }
    .db .db-act .ob-item { margin-bottom: .5rem; padding: .8rem 1rem; background: #fff; border: 1px solid rgba(166, 50, 47, .14); border-radius: 12px; }
    .db .db-act .ob-item:last-child { margin-bottom: 0; }
    .db .db-act .da-sub { color: var(--bl-text-2); }
    .db .db-ref { padding: .95rem 1.1rem; border-color: var(--bl-divider); }
    .db .db-ref .ob-panel-title { font-size: .9rem; font-weight: 700; color: var(--bl-text-2); }
    .db .db-ref .ob-panel-title .ph { display: none; }
    .db .db-ref .ob-panel-head { margin-bottom: .4rem; }
    /* A short panel keeps its own height instead of stretching to its neighbour and showing empty white */
    .db .row.db-top { align-items: flex-start; }
    /* Stock states in a list read as a plain word; the pink pill repeated on every out-of-stock row shouted */
    .db .ob-bar-flag .ob-badge { padding: 0; background: transparent; font-size: .8125rem; font-weight: 700; }
    .db .ob-bar-flag { width: 6.25rem; }

    /* Phones: a row's button drops under its text (aligned with it) instead of squeezing the words into a narrow column */
    @media (max-width: 575.98px) {
        .db .db-act .ob-item { flex-wrap: wrap; }
        .db .db-act .ob-item > .me-auto { flex: 1 1 calc(100% - 3.5rem); }
        .db .db-act .ob-item > .ob-btn,
        .db .db-act .ob-item > form,
        .db .db-act .ob-item > .ob-muted { margin-left: calc(40px + .75rem); }
    }

    /* Phones: the page header continues the top bar. One band in the person's sidebar colour (so Crimson, Dark crimson and
       Charcoal all hold), the name and date in white, the buttons restyled for a dark ground. Nothing is added; this is the
       header that was already there. Inner pages keep their plain header. White text uses the --sb-* tokens, which hold 4.5:1. */
    @media (max-width: 767.98px) {
        .db .ob-head { margin: -.75rem -.75rem 1rem; padding: .35rem 1rem 1.35rem; background: var(--sb-bg); border-radius: 0 0 22px 22px; }
        .db .ob-head h1 { color: var(--sb-text-strong); }
        .db .ob-head-sub { color: var(--sb-muted); }
        .db .ob-head .ob-avatar,
        .db .ob-head .md-avatar { background: var(--sb-line); color: var(--sb-text-strong); }
        .db .ob-head .ob-btn { background: transparent; border-color: rgba(255, 255, 255, .6); color: var(--sb-text-strong); }
        .db .ob-head .ob-btn:hover,
        .db .ob-head .ob-btn:active { background: var(--sb-hover); color: var(--sb-text-strong); }
        /* The one filled button on the band is white, so it still stands out on the colour */
        .db .ob-head .ob-btn-primary { background: var(--sb-badge-bg); border-color: var(--sb-badge-bg); color: var(--sb-active-text); }
        .db .ob-head .ob-btn-primary:hover,
        .db .ob-head .ob-btn-primary:active { background: var(--sb-active-bg); color: var(--sb-active-text); }
    }

    /* One line of context under the lead band */
    .db-line { margin: 0 0 1rem; font-size: .9rem; }

    /* A date block: month over day */
    .db-date { align-self: flex-start; flex-shrink: 0; width: 48px; padding: .35rem 0; text-align: center; line-height: 1.1; background: var(--bl-hover); border-radius: 10px; }
    .db-date .m { display: block; font-size: .72rem; font-weight: 800; text-transform: uppercase; color: var(--bl-crimson-accent); }
    .db-date .d { display: block; font-size: 1.2rem; font-weight: 800; font-variant-numeric: tabular-nums; }

    /* The member's lead card: tinted, a larger title; a calm one (waiting period) keeps the white card */
    .db-next.is-lead { padding: 1.5rem 1.75rem; background: var(--bl-crimson-tint); border-color: rgba(166, 50, 47, .3); box-shadow: 0 16px 28px -24px rgba(122, 35, 29, .6); }
    .db-next.is-lead .db-next-icon { background: #fff; }
    .db-next.is-lead .db-next-icon.is-ready { color: #2E7D42; }
    .db-next.is-lead .db-next-title,
    .db-next.is-calm .db-next-title { font-size: 1.5rem; }
    .db-next .db-meter { width: 12rem; margin-top: 0; }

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
    a.db-stat .db-stat-value::after { content: "\e13a"; font-family: "Phosphor"; font-size: .75rem; color: var(--bl-faint); transition: transform 150ms ease, color 150ms ease; }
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

    /* ---------- Attention list (things to act on) ---------- */
    .db .db-count {
        display: inline-flex; align-items: center; justify-content: center; min-width: 1.6rem; height: 1.6rem; padding: 0 .45rem;
        font-size: .8125rem; font-weight: 800; color: #fff; background: var(--bl-crimson); border-radius: 999px; font-variant-numeric: tabular-nums;
    }
    /* Items arrive one after another, once, so the list reads top to bottom */
    .db-attn .ob-item { padding: .7rem 0; animation: dbRise 240ms var(--db-ease-out) both; animation-delay: calc(var(--i, 0) * 45ms); }
    .db-todo-icon { display: grid; place-items: center; flex-shrink: 0; width: 40px; height: 40px; border-radius: 11px; font-size: 1.15rem; }
    .db-todo-title { display: flex; align-items: center; flex-wrap: wrap; gap: .35rem; font-weight: 700; font-size: .95rem; }
    .db-attn .ob-btn { min-height: 40px; }
    /* Nothing to do: say so, calmly */
    .db-clear { display: flex; align-items: center; gap: .85rem; margin-bottom: 1rem; padding: .9rem 1.25rem; background: #fff; border: 1px solid var(--bl-border); border-radius: 14px; }
    .db-clear .ph-fill { font-size: 1.6rem; color: #2E7D42; animation: dbPop 320ms var(--db-ease-out) both; }
    .db-clear strong { display: block; font-size: .95rem; }
    @keyframes dbPop { from { opacity: 0; transform: scale(.85); } to { opacity: 1; transform: none; } }

    /* A panel with nothing in it is one slim line, not a tall box: the same weight as the fact it states.
       Used when a panel is empty, so an empty one never takes the room a full one needs. */
    .db-slim { display: flex; align-items: center; flex-wrap: wrap; gap: .5rem 1rem; margin-bottom: 1rem; padding: .8rem 1.25rem; background: #fff; border: 1px solid var(--bl-border); border-radius: 14px; }
    .db-slim > .ph { font-size: 1.35rem; color: var(--bl-faint); flex-shrink: 0; }
    .db-slim-text { flex: 1 1 14rem; min-width: 0; }
    .db-slim-text strong { display: block; font-size: .95rem; }
    .db-slim .ob-btn { min-height: 40px; }

    /* Several things of one kind become one row: a label for the kind, then a chip for each */
    .db-group-chips { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem .5rem; }
    .db-group-chips .ob-bt { height: 28px; }
    .db-group-line { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem .6rem; }
    .db-group-line + .db-group-line { margin-top: .5rem; }
    /* The status is a plain word, so only the blood types read as chips (a pink badge beside pink chips looked like one kind of thing) */
    .db-group-line .ob-badge { min-width: 6rem; padding: 0; justify-content: flex-start; background: transparent; color: var(--bl-text-2); font-size: .8125rem; }
    .db-group { animation: dbRise 240ms var(--db-ease-out) both; animation-delay: calc(var(--i, 0) * 45ms); }

    /* Phones: the header's avatar stays beside the name (the buttons wrap under both), and a wide table
       gives up its quieter columns (their values move under the name) instead of scrolling sideways
       past the status */
    @media (max-width: 575.98px) {
        .db .ob-head > .me-auto { flex: 1 1 calc(100% - 4.5rem); min-width: 0; }
        .db .od-hide-sm { display: none; }
    }
    @media (min-width: 576px) { .db .od-show-sm { display: none; } }

    /* Bars by blood type grow in once, one after another */
    .db-grow .ob-bar-fill { transform-origin: left center; animation: dbGrow 560ms var(--db-ease-out) both; animation-delay: calc(var(--i, 0) * 35ms); }
    @keyframes dbGrow { from { transform: scaleX(0); } to { transform: scaleX(1); } }

    /* ---------- Fold: a section that stays closed until opened ---------- */
    .db-fold { margin-bottom: 1rem; }
    .db-fold > summary {
        display: flex; align-items: center; gap: .85rem; min-height: 60px; padding: .85rem 1.25rem;
        list-style: none; cursor: pointer; user-select: none;
        background: #fff; border: 1px solid var(--bl-border); border-radius: 14px;
        transition: background-color 150ms ease, border-color 150ms ease;
    }
    .db-fold > summary::-webkit-details-marker { display: none; }
    .db-fold > summary:hover { background: var(--bl-hover); }
    .db-fold > summary:focus-visible { outline: 2px solid var(--bl-crimson); outline-offset: 2px; }
    .db-fold-icon { display: grid; place-items: center; flex-shrink: 0; width: 40px; height: 40px; border-radius: 11px; font-size: 1.15rem; background: var(--bl-track); color: var(--bl-text-2); }
    .db-fold-title { display: block; font-weight: 700; font-size: 1.05rem; }
    .db-fold-hint { display: block; font-size: .875rem; color: var(--bl-muted); }
    .db-fold-toggle { display: inline-flex; align-items: center; gap: .35rem; margin-left: auto; font-size: .875rem; font-weight: 700; color: var(--bl-crimson); white-space: nowrap; }
    .db-fold-toggle .ph { transition: transform 220ms var(--db-ease-out); }
    .db-fold[open] .db-fold-toggle .ph { transform: rotate(180deg); }
    .db-fold .when-open { display: none; }
    .db-fold[open] .when-open { display: inline; }
    .db-fold[open] .when-closed { display: none; }
    .db-fold-body { padding-top: .75rem; }
    /* Slide open where the browser can animate to the content's height; elsewhere it simply opens */
    @supports (interpolate-size: allow-keywords) {
        .db-fold { interpolate-size: allow-keywords; }
        .db-fold::details-content { height: 0; overflow: clip; transition: height 300ms var(--db-ease-out), content-visibility 300ms allow-discrete; }
        .db-fold[open]::details-content { height: auto; }
    }
</style>

@pushOnce('scripts')
<script nonce="{{ Vite::cspNonce() }}">
    // A fold remembers whether it was left open (per browser; nothing is sent anywhere).
    document.querySelectorAll('details.db-fold[data-remember]').forEach((fold) => {
        const key = 'bl.fold.' + fold.dataset.remember;
        try { if (localStorage.getItem(key) === 'open') fold.open = true; } catch (e) {}
        fold.addEventListener('toggle', () => {
            try { localStorage.setItem(key, fold.open ? 'open' : 'closed'); } catch (e) {}
            // Charts drawn while the fold was closed had no size; fit them now.
            if (fold.open && window.Chart) Object.values(Chart.instances).forEach((c) => c.resize());
        });
    });

</script>
@endPushOnce

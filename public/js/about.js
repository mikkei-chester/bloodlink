// About: play "the journey of one bag", step by step.
// Step k lights its dot and fades in its sprite while the line travels on to step k+1;
// the last sprite appears when the line arrives.
// Wide screens (steps side by side): the whole sequence plays on a timer once the section comes into view.
// Phones (steps stacked): each step plays as it scrolls into view, so the sequence follows the reader.
// Without JavaScript, or with reduced motion, every step is simply shown.
(() => {
  const path = document.querySelector('[data-path]');
  if (!path || !('IntersectionObserver' in window)) return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const stops = [...path.querySelectorAll('.about-stop')];
  const step = parseFloat(getComputedStyle(path).getPropertyValue('--step')) * 1000 || 650;
  const stacked = window.matchMedia('(max-width: 991.98px)').matches;

  // Hide the steps instantly (no fade-out) before the sequence starts
  path.classList.add('is-arming');
  path.setAttribute('data-animate', '');
  void path.offsetWidth;
  path.classList.remove('is-arming');

  const reach = (i) => {
    const stop = stops[i];
    if (!stop || stop.classList.contains('is-reached')) return;
    stop.classList.add('is-reached', 'is-shown');
    // The segment after this stop starts drawing now and reaches the next stop one step later
    if (i < stops.length - 1) stop.classList.add('is-passed');
  };

  if (stacked) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        io.unobserve(entry.target);
        // Never skip a step: any earlier step that has not played yet plays first, a moment apart
        const i = stops.indexOf(entry.target);
        const due = stops.slice(0, i + 1).map((_, k) => k).filter((k) => !stops[k].classList.contains('is-reached'));
        due.forEach((k, n) => window.setTimeout(() => reach(k), n * 200));
      });
    }, { rootMargin: '0px 0px -20% 0px' });
    stops.forEach((s) => io.observe(s));
    return;
  }

  const io = new IntersectionObserver((entries) => {
    if (!entries.some((e) => e.isIntersecting)) return;
    io.disconnect();
    window.requestAnimationFrame(() => stops.forEach((_, i) => window.setTimeout(() => reach(i), i * step)));
  }, { rootMargin: '0px 0px -25% 0px' });
  io.observe(path);
})();


// Promises: pick a tab and its panel opens. Arrow keys move between tabs. Without this script every panel is shown.
(() => {
  const root = document.querySelector('[data-proof]');
  if (!root) return;
  const tabs = [...root.querySelectorAll('[role="tab"]')];
  const show = (i, focus) => {
    tabs.forEach((tab, j) => {
      const on = i === j;
      tab.setAttribute('aria-selected', on ? 'true' : 'false');
      tab.tabIndex = on ? 0 : -1;
      document.getElementById(tab.getAttribute('aria-controls')).hidden = !on;
    });
    if (focus) tabs[i].focus();
  };
  tabs.forEach((tab, i) => {
    tab.addEventListener('click', () => show(i));
    tab.addEventListener('keydown', (e) => {
      const step = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key];
      if (!step) return;
      e.preventDefault();
      show((i + step + tabs.length) % tabs.length, true);
    });
  });
  root.setAttribute('data-ready', '');
  show(0);
})();

// BloodLink home page: the services rail. Reveal on scroll is in site.js.
(() => {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  /* ---------- Services rail arrows ---------- */
  // Shown only when the cards don't all fit; each arrow is disabled at its end of the row.
  const serviceRail = document.getElementById('serviceRail');
  const railControls = document.querySelector('.carousel-controls');
  if (serviceRail && railControls) {
    const prev = railControls.querySelector('[data-scroll="prev"]');
    const next = railControls.querySelector('[data-scroll="next"]');
    const sync = () => {
      const max = serviceRail.scrollWidth - serviceRail.clientWidth;
      railControls.hidden = max < 4;
      prev.disabled = serviceRail.scrollLeft <= 2;
      next.disabled = serviceRail.scrollLeft >= max - 2;
    };
    [prev, next].forEach((button) => button.addEventListener('click', () => {
      const direction = button === next ? 1 : -1;
      const card = serviceRail.querySelector('.service-card');
      const step = card ? card.getBoundingClientRect().width + 18 : serviceRail.clientWidth * 0.8;
      serviceRail.scrollBy({ left: direction * step, behavior: reduceMotion ? 'auto' : 'smooth' });
    }));
    serviceRail.addEventListener('scroll', sync, { passive: true });
    if ('ResizeObserver' in window) new ResizeObserver(sync).observe(serviceRail);
    else window.addEventListener('resize', sync, { passive: true });
    sync();
  }
  /* ---------- Cursor light on the service cards ---------- */
  // Decorative only: a soft highlight follows the pointer over the photo (CSS --mx/--my). Mouse and pen only, and not with reduced motion.
  if (serviceRail && !reduceMotion && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    serviceRail.addEventListener('pointermove', (event) => {
      const card = event.target.closest('.service-card');
      if (!card) return;
      const box = card.getBoundingClientRect();
      card.style.setProperty('--mx', `${event.clientX - box.left}px`);
      card.style.setProperty('--my', `${event.clientY - box.top}px`);
    }, { passive: true });
  }
})();

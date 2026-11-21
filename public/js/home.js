// BloodLink home page: the stock trend chart, the services rail and the Stories carousel. Reveal on scroll is in site.js.
(() => {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  /* ---------- Blood-stock line chart: bags in stock per type, last 7 days (data from LandingPageController) ---------- */
  const stockChart = document.getElementById('bloodStockChart');
  let trend = null;
  try { trend = stockChart ? JSON.parse(stockChart.dataset.trend || 'null') : null; } catch (e) { trend = null; }
  if (stockChart && trend && trend.labels && trend.series) {
    const stockSeries = Object.keys(trend.series).map((label) => ({ label, values: trend.series[label] }));
    const weekdayLabels = trend.labels;
    const highest = Math.max(0, ...stockSeries.flatMap((s) => s.values));
    // Round the top of the scale up to a tidy number so the axis reads 0 / half / top.
    const step = highest <= 10 ? 2 : Math.pow(10, Math.floor(Math.log10(highest)));
    const scaleMax = Math.max(4, Math.ceil(highest / step) * step);
    const drawStockChart = () => {
      const bounds = stockChart.getBoundingClientRect();
      const width = Math.floor(bounds.width);
      const height = Math.floor(bounds.height);
      const context = stockChart.getContext('2d');
      if (!context || width < 1 || height < 1) return;

      const pixelRatio = Math.max(1, window.devicePixelRatio || 1);
      stockChart.width = Math.round(width * pixelRatio);
      stockChart.height = Math.round(height * pixelRatio);
      context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
      context.clearRect(0, 0, width, height);

      const rootStyle = getComputedStyle(document.documentElement);
      const gridColor = rootStyle.getPropertyValue('--border-color').trim() || '#EEE1DF';
      const labelColor = rootStyle.getPropertyValue('--text-muted').trim() || '#A79D9B';
      const legendItems = Array.from(document.querySelectorAll('#bloodStockLegend li'));
      const left = 27, right = 7, top = 7, bottom = 17;
      const plotWidth = Math.max(1, width - left - right);
      const plotHeight = Math.max(1, height - top - bottom);

      context.font = '7px system-ui, sans-serif';
      context.fillStyle = labelColor;
      context.textAlign = 'right';
      context.textBaseline = 'middle';
      context.setLineDash([2, 3]);
      [scaleMax, scaleMax / 2, 0].forEach((value) => {
        const y = top + (1 - value / scaleMax) * plotHeight;
        context.beginPath();
        context.moveTo(left, y);
        context.lineTo(width - right, y);
        context.strokeStyle = gridColor;
        context.lineWidth = 1;
        context.stroke();
        context.fillText(String(value), left - 5, y);
      });
      context.setLineDash([]);

      context.textAlign = 'center';
      context.textBaseline = 'top';
      weekdayLabels.forEach((label, index) => {
        const x = left + (index / (weekdayLabels.length - 1)) * plotWidth;
        context.fillText(label, x, height - bottom + 5);
      });

      stockSeries.forEach((series, seriesIndex) => {
        const legendItem = legendItems[seriesIndex];
        const color = legendItem ? getComputedStyle(legendItem).color : '#A6322F';
        const point = (value, index) => [
          left + (index / (series.values.length - 1)) * plotWidth,
          top + (1 - value / scaleMax) * plotHeight
        ];
        context.beginPath();
        context.strokeStyle = color;
        context.lineWidth = 1.5;
        context.lineJoin = 'round';
        context.lineCap = 'round';
        series.values.forEach((value, index) => {
          const [x, y] = point(value, index);
          if (index === 0) context.moveTo(x, y);
          else context.lineTo(x, y);
        });
        context.stroke();
        series.values.forEach((value, index) => {
          const [x, y] = point(value, index);
          context.beginPath();
          context.arc(x, y, 1.8, 0, Math.PI * 2);
          context.fillStyle = color;
          context.fill();
        });
      });
    };

    drawStockChart();
    if ('ResizeObserver' in window) {
      new ResizeObserver(drawStockChart).observe(stockChart.parentElement);
    } else {
      window.addEventListener('resize', drawStockChart, { passive: true });
    }
  }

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

  /* ---------- Stories carousel ---------- */
  const carousel = document.querySelector('[data-story-carousel]');
  if (carousel) {
    const track = carousel.querySelector('[data-story-track]');
    const slides = Array.from(track.children);
    const dots = Array.from(carousel.querySelectorAll('[data-story-to]'));
    const toggle = carousel.querySelector('[data-story-toggle]');
    const counter = document.querySelector('[data-story-count]');
    const interval = 6500;
    let index = 0;
    let timer = null;
    let userPaused = reduceMotion; // reduced motion: no automatic rotation until the visitor presses play
    let hovered = false;
    let focused = false;

    const pad = (n) => String(n).padStart(2, '0');
    const show = (next) => {
      index = (next + slides.length) % slides.length;
      track.style.transform = `translateX(-${index * 100}%)`;
      slides.forEach((slide, i) => {
        const active = i === index;
        slide.setAttribute('aria-hidden', active ? 'false' : 'true');
        slide.inert = !active;
      });
      dots.forEach((dot, i) => {
        dot.classList.toggle('is-active', i === index);
        dot.setAttribute('aria-current', i === index ? 'true' : 'false');
      });
      if (counter) counter.textContent = `${pad(index + 1)} / ${pad(slides.length)}`;
    };

    const stop = () => { window.clearInterval(timer); timer = null; };
    const sync = () => {
      stop();
      if (!userPaused && !hovered && !focused && !document.hidden) {
        timer = window.setInterval(() => show(index + 1), interval);
      }
    };
    const updateToggle = () => {
      if (!toggle) return;
      toggle.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
      toggle.setAttribute('aria-label', userPaused ? 'Start automatic story rotation' : 'Pause automatic story rotation');
      toggle.querySelector('span').textContent = userPaused ? '▶' : 'Ⅱ';
    };
    const goTo = (i) => { show(i); sync(); }; // a manual move restarts the countdown

    carousel.querySelector('[data-story-prev]')?.addEventListener('click', () => goTo(index - 1));
    carousel.querySelector('[data-story-next]')?.addEventListener('click', () => goTo(index + 1));
    dots.forEach((dot) => dot.addEventListener('click', () => goTo(Number(dot.dataset.storyTo))));
    toggle?.addEventListener('click', () => { userPaused = !userPaused; updateToggle(); sync(); });

    carousel.addEventListener('mouseenter', () => { hovered = true; sync(); });
    carousel.addEventListener('mouseleave', () => { hovered = false; sync(); });
    carousel.addEventListener('focusin', () => { focused = true; sync(); });
    carousel.addEventListener('focusout', (e) => { if (!carousel.contains(e.relatedTarget)) { focused = false; sync(); } });
    carousel.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') { e.preventDefault(); goTo(index - 1); }
      if (e.key === 'ArrowRight') { e.preventDefault(); goTo(index + 1); }
    });
    document.addEventListener('visibilitychange', sync);

    show(0);
    updateToggle();
    sync();
  }
})();

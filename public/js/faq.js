// FAQ: search with highlighted matches, topic list that follows the reader, popular-question shortcuts,
// open-by-link (/faq#how-often) and "Copy link to this answer". Questions are native <details>, so the page works without this file.
(() => {
  const input = document.getElementById('faqSearch');
  if (!input) return;
  const $ = (s) => document.querySelector(s);
  const esc = (s) => s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const clearBtn = $('#faqClear');
  const status = $('#faqStatus');
  const empty = $('#faqEmpty');
  const topics = [...document.querySelectorAll('.faq-topic')];
  const navLinks = [...document.querySelectorAll('.faq-nav a[data-topic]')];
  const questions = [...document.querySelectorAll('.faq-q')].map((el) => {
    const parts = [...el.querySelectorAll('[data-hl]')].map((node) => ({ node, text: node.textContent }));
    // Search the question and its answer only, not the "Copy link" button
    return { el, parts, haystack: parts.map((p) => p.text).join(' ').toLowerCase() };
  });
  const defaultStatus = status.textContent;
  const AUTO_OPEN_MAX = 5;   // a short result list opens, so you can see why each one matched
  let openBeforeSearch = null;
  let timer = null;

  const highlight = (text, words) => {
    if (!words.length) return esc(text);
    const pattern = new RegExp(`(${words.map((w) => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|')})`, 'gi');
    return text.split(pattern).map((part, i) => (i % 2 ? `<mark>${esc(part)}</mark>` : esc(part))).join('');
  };

  const filter = () => {
    const q = input.value.trim().toLowerCase();
    const words = q.split(/\s+/).filter((w) => w.length > 1);
    if (q && !openBeforeSearch) openBeforeSearch = questions.filter(({ el }) => el.open).map(({ el }) => el);

    let shown = 0;
    questions.forEach((item) => {
      const match = !words.length || words.every((w) => item.haystack.includes(w));
      item.el.hidden = !match;
      item.parts.forEach(({ node, text }) => { node.innerHTML = highlight(text, match ? words : []); });
      if (match) shown++;
    });
    topics.forEach((t) => { t.hidden = !t.querySelector('.faq-q:not([hidden])'); });
    navLinks.forEach((a) => {
      const topic = document.getElementById(`topic-${a.dataset.topic}`);
      const n = topic.querySelectorAll('.faq-q:not([hidden])').length;
      a.querySelector('small').textContent = words.length ? n : a.querySelector('small').dataset.total;
      a.classList.toggle('is-empty', words.length > 0 && n === 0);
    });

    if (words.length) {
      const visible = questions.filter(({ el }) => !el.hidden);
      visible.forEach(({ el }) => { el.open = shown <= AUTO_OPEN_MAX; });
      status.textContent = shown ? `${shown} ${shown === 1 ? 'answer' : 'answers'} for “${input.value.trim()}”` : '';
    } else {
      // Back to the full list: restore what was open before searching
      if (openBeforeSearch) questions.forEach(({ el }) => { el.open = openBeforeSearch.includes(el); });
      openBeforeSearch = null;
      status.textContent = defaultStatus;
    }
    clearBtn.hidden = !q;
    empty.hidden = shown > 0;
    $('#faqTerm').textContent = input.value.trim();
  };

  const reset = () => { input.value = ''; filter(); input.focus(); };
  input.addEventListener('input', () => { window.clearTimeout(timer); timer = window.setTimeout(filter, 120); });
  input.addEventListener('keydown', (e) => { if (e.key === 'Escape') reset(); });
  clearBtn.addEventListener('click', reset);
  $('#faqReset')?.addEventListener('click', reset);

  /* Open one question and bring it into view (popular links, addresses like /faq#how-often) */
  const openQuestion = (id, { focus = false } = {}) => {
    const el = document.getElementById(id);
    if (!el || !el.classList.contains('faq-q')) return false;
    if (input.value) { input.value = ''; filter(); }
    el.open = true;
    el.scrollIntoView({ block: 'start', behavior: reduceMotion ? 'auto' : 'smooth' });
    if (focus) el.querySelector('summary').focus({ preventScroll: true });
    return true;
  };
  document.querySelectorAll('[data-open]').forEach((a) => a.addEventListener('click', (e) => {
    e.preventDefault();
    history.replaceState(null, '', `#${a.dataset.open}`);
    openQuestion(a.dataset.open, { focus: true });
  }));
  if (location.hash) openQuestion(decodeURIComponent(location.hash.slice(1)));
  window.addEventListener('hashchange', () => openQuestion(decodeURIComponent(location.hash.slice(1))));

  /* Copy a link straight to an answer */
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-copy]');
    if (!btn) return;
    const url = `${location.origin}${location.pathname}#${btn.dataset.copy}`;
    try {
      await navigator.clipboard.writeText(url);
      btn.textContent = 'Link copied';
    } catch (err) {
      history.replaceState(null, '', `#${btn.dataset.copy}`);
      btn.textContent = 'Copy the address from your browser bar';
    }
    btn.classList.add('is-done');
    window.setTimeout(() => { btn.textContent = 'Copy link to this answer'; btn.classList.remove('is-done'); }, 2500);
  });

  /* The topic list follows the section being read */
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const key = entry.target.id.replace('topic-', '');
        navLinks.forEach((a) => {
          const active = a.dataset.topic === key;
          a.classList.toggle('is-active', active);
          // On phones the topics are a sideways row: keep the active one in view without moving the page
          const row = a.closest('ul');
          if (active && row.scrollWidth > row.clientWidth) row.scrollTo({ left: Math.max(0, a.parentElement.offsetLeft - 16), behavior: reduceMotion ? 'auto' : 'smooth' });
        });
      });
    }, { rootMargin: '-30% 0px -60% 0px' });
    topics.forEach((t) => io.observe(t));
  }
})();

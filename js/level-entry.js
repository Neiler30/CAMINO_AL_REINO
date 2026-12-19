// The book is mounted twice, but only its first appearance triggers the entry cue.
(() => {
  'use strict';
  const key = 'camino:level-entry';
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const game = new URL('jugar', document.baseURI);
  let portal, timer, fallback;
  let art;
  function prepare() {
    if (art || reduced.matches) return;
    window.audio?.prepareSound('enter');
    art = document.createElement('div');
    art.className = 'lp-land';
    art.innerHTML = `
      <img class="lp-sky" src="imgs/mobile/world/v4/genesis-dawn-v1.webp" alt="">
      <div class="lp-sun"></div>
      <img class="lp-cloud lp-cloud-left" src="imgs/mobile/world/cloud-v2.webp" alt="">
      <img class="lp-cloud lp-cloud-right" src="imgs/mobile/world/cloud-v2.webp" alt="">
      <div class="lp-seal">
        <img src="imgs/mobile/icons/bible-v1.webp" alt="">
        <i></i><i></i><i></i><i></i>
        <strong></strong>
      </div>`;
    for (const img of art.querySelectorAll('img')) {
      img.decode?.().catch(() => { img.hidden = true; });
    }
  }

  function levelOf(url) {
    const query = url.searchParams;
    if (url.origin !== game.origin || url.pathname !== game.pathname ||
        query.get('modo') !== 'aventura' || query.get('section') !== 'game') return;
    const level = query.get('level');
    return /^[1-9]\d*$/.test(level) ? level : null;
  }

  function clear() {
    clearTimeout(timer);
    clearTimeout(fallback);
    portal?.remove();
    portal = null;
    art = null;
  }

  function mount(level, phase) {
    portal = document.createElement('dialog');
    portal.className = 'level-portal ' + phase;
    portal.setAttribute('aria-label', 'Entrando al nivel ' + level);
    prepare();
    art.querySelector('strong').textContent = 'Nivel ' + level;
    portal.append(art);
    portal.addEventListener('cancel', event => event.preventDefault());
    document.body.append(portal);
    portal.showModal();
  }

  // Preheat the landscape only on intent, including touch and keyboard.
  function target(event) {
    const anchor = event.target.closest('a[href]');
    if (!anchor || anchor.hidden || anchor.hasAttribute('download') ||
        (anchor.target && anchor.target !== '_self')) return;
    const level = levelOf(new URL(anchor.href));
    if (level) return { level, href: anchor.href };
  }

  function warm(event) {
    if (reduced.matches || !target(event)) return;
    prepare();
  }
  document.addEventListener('adventure-preview', prepare);
  document.addEventListener('pointerdown', warm);
  document.addEventListener('focusin', warm);

  document.addEventListener('click', async event => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey ||
        event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = target(event);
    if (!link || !window.HTMLDialogElement) return;
    event.preventDefault();
    if (portal) return;
    if(window.CampaignHearts && !await CampaignHearts.canEnter())return;
    if(portal)return;
    if(reduced.matches){location.assign(link.href);return;}
    mount(link.level, 'lp-enter');
    window.audio?.stopSound('victory', .1);
    window.audio?.playSound('enter');
    timer = setTimeout(() => {
      try {
        sessionStorage.setItem(key, JSON.stringify({level:link.level, at:Date.now()}));
      } catch {}
      location.assign(link.href);
      fallback = setTimeout(clear, 5000);
    }, 620);
  });

  window.addEventListener('pagehide', clear);
  const level = levelOf(new URL(location.href));
  let cue;
  try {
    cue = JSON.parse(sessionStorage.getItem(key));
    sessionStorage.removeItem(key);
  } catch {}
  if (!level || cue?.level !== level || Date.now() - cue.at > 12000 || reduced.matches) return;

  mount(level, 'lp-arrive');
  function reveal() {
    if (!portal || portal.classList.contains('lp-reveal')) return;
    portal.classList.add('lp-reveal');
    timer = setTimeout(clear, 460);
  }
  window.addEventListener('adventure-ready', reveal, {once:true});
  fallback = setTimeout(reveal, 1600);
})();

(() => {
  const queue = [...document.querySelectorAll('.dispatch[data-pending]')];
  const blockers = ['modalGlobalOverlay', 'adminMessageOverlay']
    .map(id => document.getElementById(id)).filter(Boolean);
  const observer = new MutationObserver(next);
  function next() {
    observer.disconnect();
    if (!queue.length) {
      window.showNextAdminAlert?.();
      return;
    }
    const active = blockers.find(el => getComputedStyle(el).display !== 'none');
    if (active) {
      observer.observe(active, { attributes: true, attributeFilter: ['style', 'class'] });
      return;
    }
    queue.shift().showModal();
  }

  document.querySelectorAll('[data-preview-release]').forEach(button => {
    button.addEventListener('click', () => {
      document.getElementById('aviso-' + button.dataset.previewRelease)?.showModal();
    });
  });

  document.querySelectorAll('dialog.dispatch:not([data-studio])').forEach(dialog => {
    const art = dialog.querySelector('.dispatch-cover img');
    if (dialog.dataset.kind === 'manual') {
      const fallback = () => { art.src = 'imgs/mobile/dispatch-dove-v1.webp'; };
      art.addEventListener('error', fallback, {once:true});
      if (art.complete && !art.naturalWidth) fallback();
    }
    dialog.querySelectorAll('[data-close]').forEach(btn => btn.addEventListener('click', () => dialog.close()));
    const link = dialog.querySelector('a.dispatch-accept');
    if (!dialog.dataset.pending) {
      link.addEventListener('click', () => dialog.close());
      return;
    }
    // Opening a detail dismisses just this notice for the current visit.
    const acknowledge = () => fetch('php/api/release_seen.php', {
      method: 'POST', keepalive: true, cache: 'no-store',
      headers: { 'X-CSRF-Token': dialog.dataset.token },
      body: new URLSearchParams({ id: dialog.dataset.pending, kind: dialog.dataset.kind || 'release' })
    }).catch(() => {});
    let goingToHistory = false;
    dialog.addEventListener('close', () => {
      if (goingToHistory) return;
      acknowledge();
      next();
    }, {once: true});
    link?.addEventListener('click', event => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      if (goingToHistory) return;
      goingToHistory = true;
      link.setAttribute('aria-busy', 'true');
      // Give the session time to record this visit before the player comes back.
      Promise.race([acknowledge(), new Promise(resolve => setTimeout(resolve, 1000))])
        .then(() => location.assign(link.href));
    });
  });
  if (queue.length) {
    window.addEventListener('pageshow', event => {
      if (event.persisted) location.reload();
    });
    next();
  }
})();

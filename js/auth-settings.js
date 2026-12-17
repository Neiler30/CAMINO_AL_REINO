(() => {
  const overlay = document.getElementById('authSettingsOverlay');
  if (!overlay) return;

  function syncPreference(name) {
    const enabled = localStorage.getItem(name === 'music' ? 'musicEnabled' : 'soundEnabled') !== 'false';
    const title = name === 'music' ? 'Música' : 'Efectos de sonido';
    const status = document.getElementById(name === 'music' ? 'authMusicStatus' : 'authSoundStatus');
    const toggle = document.getElementById(name === 'music' ? 'authMusicSwitch' : 'authSoundSwitch');
    if (status) status.textContent = name === 'music' ? (enabled ? 'Activada' : 'Desactivada') : (enabled ? 'Activados' : 'Desactivados');
    if (toggle) {
      toggle.classList.toggle('is-on', enabled);
      toggle.setAttribute('aria-label', title + (enabled ? ' activada' : ' desactivada'));
    }
  }

  window.toggleAuthSettings = function(forceOpen) {
    const isOpen = overlay.classList.contains('is-open');
    const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : !isOpen;
    overlay.classList.toggle('is-open', shouldOpen);
    overlay.setAttribute('aria-hidden', shouldOpen ? 'false' : 'true');
    document.body.classList.toggle('auth-settings-open', shouldOpen);
    if (shouldOpen) {
      syncPreference('music');
      syncPreference('sound');
    }
  };

  window.toggleAuthPreference = function(name) {
    if (name !== 'music' && name !== 'sound') return;
    const key = name === 'music' ? 'musicEnabled' : 'soundEnabled';
    const enabled = localStorage.getItem(key) === 'false';
    localStorage.setItem(key, String(enabled));
    if (window.audio) {
      if (name === 'music' && typeof audio.updateMusicState === 'function') audio.updateMusicState(enabled);
      if (name === 'sound' && typeof audio.updateSoundState === 'function') audio.updateSoundState(enabled);
    }
    syncPreference(name);
  };

  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') window.toggleAuthSettings(false);
  });
})();

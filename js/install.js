(() => {
  const btn = document.getElementById('installBtn');
  const status = document.getElementById('installStatus');
  const steps = document.getElementById('instructions');
  const devices = steps.querySelector('.devices');
  const buttons = devices.querySelectorAll('button');
  const standalone = window.matchMedia('(display-mode: standalone)');
  let promptEvent = null;
  let installed = standalone.matches || navigator.standalone === true;

  function select(id) {
    buttons.forEach(button => {
      const panel = document.getElementById(button.getAttribute('aria-controls'));
      panel.hidden = panel.id !== id;
      panel.querySelector('h3').hidden = true;
      button.setAttribute('aria-pressed', String(!panel.hidden));
    });
  }
  buttons.forEach(button => button.addEventListener('click', () => select(button.getAttribute('aria-controls'))));
  select('android');
  devices.hidden = false;

  function showInstalled() {
    installed = true;
    promptEvent = null;
    btn.hidden = steps.hidden = true;
    document.getElementById('installTitle').textContent = '¡Juego instalado!';
    status.textContent = 'Toca el icono de Camino al Reino en tu dispositivo para abrir la pantalla de inicio de sesión.';
  }
  if (installed) return showInstalled();
  if (!window.isSecureContext) {
    status.textContent = 'Para instalar el juego, abre esta página con HTTPS.';
    steps.hidden = true;
    return;
  }

  function manual() {
    if (installed || promptEvent) return;
    status.textContent = 'Elige tu dispositivo y sigue los pasos. Después, abre el juego desde su icono.';
  }
  manual();
  window.addEventListener('pwa-unavailable', manual);
  window.addEventListener('appinstalled', showInstalled);
  standalone.addEventListener?.('change', () => { if (standalone.matches) showInstalled(); });
  window.addEventListener('beforeinstallprompt', event => {
    if (installed) return;
    event.preventDefault();
    promptEvent = event;
    btn.hidden = false;
    status.textContent = 'Instala el juego para abrirlo directamente desde su icono.';
  });
  btn.addEventListener('click', async () => {
    if (!promptEvent) return;
    const current = promptEvent;
    promptEvent = null;
    btn.disabled = true;
    try {
      await current.prompt();
      const choice = await current.userChoice;
      if (!installed && !promptEvent) {
        if (choice.outcome === 'accepted') status.textContent = 'Instalación solicitada. Revisa el aviso de tu navegador.';
        else manual();
      }
    } catch {
      manual();
    } finally {
      btn.hidden = !promptEvent;
      btn.disabled = false;
    }
  });
})();

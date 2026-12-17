(() => {
  const btn = document.getElementById('installBtn');
  const status = document.getElementById('installStatus');
  const steps = document.getElementById('instructions');
  const devices = steps.querySelector('.devices');
  const buttons = devices.querySelectorAll('button');
  const standalone = window.matchMedia('(display-mode: standalone)');
  let promptEvent = null;
  let installed = false;
  let selectedDevice = null;

  function select(id) {
    buttons.forEach(button => {
      const panel = document.getElementById(button.getAttribute('aria-controls'));
      panel.hidden = panel.id !== id;
      panel.querySelector('h3').hidden = true;
      button.setAttribute('aria-pressed', String(!panel.hidden));
    });
  }
  buttons.forEach(button => button.addEventListener('click', () => {
    selectedDevice = button.getAttribute('aria-controls');
    select(selectedDevice);
  }));
  select('android');
  devices.hidden = false;

  function showInstalled() {
    installed = true;
    promptEvent = null;
    btn.hidden = steps.hidden = true;
    document.getElementById('installTitle').textContent = '¡Juego instalado!';
    status.textContent = 'Abre Camino al Reino desde su icono para iniciar sesión.';
  }
  if (standalone.matches || navigator.standalone === true) return showInstalled();
  window.addEventListener('appinstalled', showInstalled);
  standalone.addEventListener?.('change', () => { if (standalone.matches) showInstalled(); });

  // El evento nativo puede llegar tarde o no existir. La guía siempre está disponible.
  function guide() {
    const ios = /iPhone|iPad|iPod/i.test(navigator.userAgent) ||
      (/Macintosh/i.test(navigator.userAgent) && navigator.maxTouchPoints > 1);
    const device = ios ? 'ios' : /Android/i.test(navigator.userAgent) ? 'android' : 'pc';
    const id = selectedDevice || device;
    select(id);
    steps.open = true;
    status.textContent = id === 'ios'
      ? 'Usa el botón Compartir de Safari y sigue los pasos de abajo.'
      : 'Para instalarlo desde el menú de tu navegador, sigue estos pasos.';
    devices.querySelector('[aria-pressed="true"]').focus({ preventScroll: true });
    steps.scrollIntoView({ block: 'nearest' });
  }

  if (!window.isSecureContext) {
    status.textContent = 'La instalación requiere una conexión HTTPS.';
    btn.lastChild.textContent = 'Abrir con HTTPS';
    btn.addEventListener('click', () => { location.protocol = 'https:'; });
    return;
  }
  window.addEventListener('beforeinstallprompt', event => {
    if (installed) return;
    event.preventDefault();
    promptEvent = event;
    status.textContent = 'Pulsa «Instalar ahora» y confirma en tu navegador.';
  });
  btn.addEventListener('click', async () => {
    if (installed || btn.disabled) return;
    if (!promptEvent) return guide();
    const current = promptEvent;
    promptEvent = null;
    btn.disabled = true;
    try {
      await current.prompt();
      const choice = await current.userChoice;
      if (installed || promptEvent) return;
      if (choice.outcome === 'accepted') {
        status.textContent = 'Instalación solicitada. Revisa el aviso de tu navegador.';
      } else {
        status.textContent = 'Instalación cancelada. Puedes volver a intentarlo cuando quieras.';
      }
    } catch {
      if (!installed) guide();
    } finally {
      btn.disabled = false;
    }
  });
})();

(() => {
  if (!window.isSecureContext || !('serviceWorker' in navigator)) return;
  navigator.serviceWorker.register('service-worker.js', { updateViaCache: 'none' }).catch(error => {
    console.warn('No se pudo preparar el acceso sin conexión.', error);
    window.dispatchEvent(new Event('pwa-unavailable'));
  });
})();

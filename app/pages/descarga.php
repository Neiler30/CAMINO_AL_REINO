<?php
$page = 'download';
require dirname(__DIR__, 2).'/includes/public-page.php';
?>
<main class="install-main">
  <section class="paper install-card" aria-labelledby="installTitle">
    <img src="imgs/app-192.png" class="app-icon" alt="">
    <h1 id="installTitle">Instala Camino al Reino</h1>
    <p id="installStatus" role="status">Una vez instalado, toca el icono del juego para iniciar sesión.</p>
    <button class="btn gold" id="installBtn" hidden type="button"><svg aria-hidden="true"><use href="#download"/></svg>Instalar ahora</button>
    <div id="instructions">
      <h2>Cómo instalarlo</h2>
      <div class="devices" role="group" aria-label="Dispositivo" hidden>
        <button type="button" aria-controls="android">Android</button>
        <button type="button" aria-controls="ios">iPhone / iPad</button>
        <button type="button" aria-controls="pc">PC / Mac</button>
      </div>
      <div id="android">
        <h3>Android</h3>
        <ol>
          <li>Abre esta página en <b>Chrome</b>.</li>
          <li>Toca el menú <b>⋮</b> y elige <b>Agregar a la pantalla principal</b>.</li>
          <li>Selecciona <b>Instalar</b> y confirma.</li>
        </ol>
      </div>
      <div id="ios">
        <h3>iPhone / iPad</h3>
        <ol>
          <li>Abre esta página en <b>Safari</b> y toca <b>Compartir</b> <svg width="18" height="20" viewBox="0 0 20 22" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8H2V20H18V8H14M10 14V2M5 7L10 2L15 7"/></svg>.</li>
          <li>Elige <b>Agregar a inicio</b> o <b>Añadir a pantalla de inicio</b>.</li>
          <li>Activa <b>Abrir como app web</b> si aparece y toca <b>Agregar</b>.</li>
        </ol>
      </div>
      <div id="pc">
        <h3>PC / Mac</h3>
        <ol>
          <li>Abre esta página en <b>Chrome o Edge</b>.</li>
          <li>Pulsa el icono de instalación de la barra de direcciones o busca <b>Instalar Camino al Reino</b> en el menú del navegador.</li>
          <li>Confirma con <b>Instalar</b>.</li>
        </ol>
      </div>
    </div>
    <small>Necesitas conexión a internet para jugar.</small>
  </section>
</main>
<?php include dirname(__DIR__, 2).'/includes/public-footer.php'; ?>

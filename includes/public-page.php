<?php
require_once __DIR__.'/../app/studio.php';
$installPage = $page === 'download';
$docsPage = $page === 'documentation';
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="author" content="<?= CAR_STUDIO ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="description" content="Explora la Biblia con preguntas, historias y desafíos en Camino al Reino. Conoce los personajes y los niveles disponibles e instala el juego en tu dispositivo.">
<title><?= $docsPage ? 'Guía y versiones' : ($installPage ? 'Instalar el juego' : 'Una aventura por la Biblia') ?> · Camino al Reino</title>
<?php include __DIR__.'/pwa-head.php'; ?>
<link rel="stylesheet" href="css/public.css?v=6">
<?php if ($docsPage): ?>
<link rel="stylesheet" href="css/documentation.css?v=1">
<link rel="stylesheet" href="css/release-dialog.css?v=4">
<script src="js/documentation.js?v=1" defer></script>
<?php else: ?>
<script src="js/<?= $installPage ? 'install' : 'info' ?>.js?v=4" defer></script>
<?php endif ?>
</head>
<body class="<?= $page ?>">
<svg aria-hidden="true" width="0" height="0" style="position:absolute">
    <symbol id="download" viewBox="0 0 24 24">
        <path fill="currentColor" d="M9 2h6v8h4l-7 7-7-7h4zM2 15h3v4h14v-4h3v5q0 2-2 2H4q-2 0-2-2z"/>
    </symbol>
</svg>
<header class="site-nav">
  <nav class="wrap" aria-label="Navegación principal">
    <a class="brand" href="info"><img src="imgs/mobile/icons/home-logo-v1.webp" alt="Camino al Reino"></a>
    <?php if ($docsPage): ?>
      <?php if (($_GET['desde'] ?? '') === 'juego'): ?>
        <a href="inicio">‹ Volver a Inicio</a>
      <?php else: ?>
        <a href="info">Información</a>
      <?php endif ?>
      <a class="btn gold" href="#versiones">Versiones</a>
    <?php elseif ($installPage): ?>
      <a class="btn blue" href="info"><span aria-hidden="true">‹</span> Volver a la información</a>
    <?php else: ?>
      <a href="#recorrido">Cómo se juega</a>
      <a class="nav-extra" href="documentacion">Guía y versiones</a>
      <a class="btn gold install-link" href="descarga"><svg aria-hidden="true"><use href="#download"/></svg>Instalar</a>
    <?php endif ?>
  </nav>
</header>

<?php

session_start();



// Incluir conexion a base de datos

include_once 'php/includes/db.php';

require_once 'php/includes/user_badge.php';



// Estado de autenticacion

$isLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_logged_in']);

$userName = 'Peregrino';

$userLevel = 1;

$userXP = 0;

$userPoints = 0;

$userAvatar = 'peregrino';



if ($isLoggedIn) {

    $userId = $_SESSION['user_id'];

    $stmt = $conn->prepare("SELECT username, level, xp, points, avatar, sexo FROM users WHERE id = ?");

    $stmt->bind_param("i", $userId);

    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows > 0) {

        $userData = $result->fetch_assoc();

        $userName = (string)($userData['username'] ?? 'Peregrino');

        $userLevel = (int) ($userData['level'] ?? 1);

        $userXP = (int) ($userData['xp'] ?? 0);

        $userPoints = (int) ($userData['points'] ?? 0);

        $userAvatar = $userData['avatar'] ?? 'peregrino';

    }

    $stmt->close();

}

$isAdminUser = $isLoggedIn ? user_badge_is_admin($conn, (int)$userId) : false;

$displayUserName = user_badge_render_name($userName, $isAdminUser, ['glow' => true]);



// El nivel del jugador corresponde directamente al nivel en el mapa

$currentLevel = $isLoggedIn ? max(1, $userLevel) : 1;



// Obtener progreso de estrellas por nivel

$levelProgress = [];

if ($isLoggedIn) {

    // Crear tabla si no existe para evitar error en la primera carga

    $conn->query("CREATE TABLE IF NOT EXISTS user_level_progress (

        user_id INT NOT NULL,

        level_id INT NOT NULL,

        stars DECIMAL(2,1) DEFAULT 0,

        score INT DEFAULT 0,

        completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

        PRIMARY KEY (user_id, level_id)

    )");



    $stmt = $conn->prepare("SELECT level_id, stars FROM user_level_progress WHERE user_id = ?");

    $stmt->bind_param("i", $userId);

    $stmt->execute();

    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {

        $levelProgress[$row['level_id']] = $row['stars'];

    }

    $stmt->close();

}



require_once dirname(__DIR__, 2) . '/php/includes/journey.php';
require_once dirname(__DIR__, 2) . '/php/includes/campaign.php';

$journeyCatalog = journey_catalog();
require_once dirname(__DIR__, 2) . '/php/includes/wisdom.php';
wisdom_map($conn, $journeyCatalog);

$journeySnapshot = journey_progress($conn, $isLoggedIn ? (int)$userId : null);
$testamentGuide = campaign_guide_id($conn,$isLoggedIn?(int)$userId:0,$userData['sexo']??'');
$campaign=campaign_context($conn,$journeySnapshot,$isLoggedIn?(int)$userId:0,$testamentGuide,$journeyCatalog);
$campaignPreview=$campaign['preview']!=='';
$testamentActor=$campaign['settings']['crossing']['actor'];
header('Cache-Control: private, no-store');
header_remove('Access-Control-Allow-Origin');

?>

<!DOCTYPE html>

<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">

<meta name="theme-color" content="#125f94">

<title>El Camino · Camino al Reino</title>

<link rel="icon" href="imgs/icono.jpg">

<link rel="stylesheet" href="css/style.css">

<link rel="stylesheet" href="css/game-ui.css">

<link rel="stylesheet" href="css/kingdom-mobile.css?v=9">

<link rel="stylesheet" href="css/realm-cartoon.css?v=14">

<link rel="stylesheet" href="css/adventure-mobile.css?v=1">

<link rel="stylesheet" href="css/saga-map.css?v=2">
<link rel="stylesheet" href="css/saga-world-v3.css?v=11">
<link rel="stylesheet" href="css/saga-landmarks.css?v=1">
<link rel="stylesheet" href="css/campaign.css?v=5">
<?php if($campaign['guides']): ?><link rel="stylesheet" href="css/peregrino.css?v=2"><?php endif; ?>
<?php if($campaign['opening']): ?>
<link rel="preload" as="image" href="imgs/mobile/world/v4/genesis-dawn-v1.webp">
<?php endif; ?>

<script src="js/audio.js?v=16"></script>

<style><?= user_badge_render_styles() ?></style>

<link rel="stylesheet" href="css/victory-results.css?v=5"><link rel="stylesheet" href="css/level-preview.css?v=2">
<link rel="stylesheet" href="css/wisdom.css?v=1">
<link rel="stylesheet" href="css/level-entry.css?v=1">
<script src="js/level-entry.js?v=3" defer></script>
<?php if($isLoggedIn&&!$campaignPreview): ?><meta name="story-token" content="<?= identity_csrf() ?>"><link rel="stylesheet" href="css/stories.css?v=4"><script defer src="js/stories.js?v=10"></script><link rel="stylesheet" href="css/balance.css?v=3"><script defer src="js/campaign-hearts.js?v=3"></script><?php endif; ?>
</head>

<body class="kingdom-page kingdom-map kingdom-saga game-shared-page<?= $campaign['opening']?' campaign-arrival':'' ?><?= $campaignPreview?' campaign-preview':'' ?>">

<div class="game-container">

<?php $gameHudActive = 'camino'; include dirname(__DIR__, 2) . '/includes/game_hud.php'; ?>

<main class="saga" aria-label="El Camino, mundo de la aventura bíblica">

  <header class="saga-header">
    <button id="saga-previous-book" class="saga-book-arrow" type="button" aria-label="Explorar libro anterior" title="Libro anterior"><span aria-hidden="true">‹</span></button>

    <button id="saga-open-atlas" class="saga-book-button" type="button" aria-label="Abrir atlas de libros" aria-haspopup="dialog">

      <img src="imgs/mobile/icons/path-v1.webp" width="43" height="43" alt="">

      <span><span id="saga-book-mode" class="saga-eyebrow">EL CAMINO</span><span id="saga-book-name" class="saga-book-name">Génesis</span></span><span class="saga-chevron" aria-hidden="true">⌄</span>

    </button>

    <div class="saga-book-score"><span id="saga-book-stars">0 / 90</span><img src="imgs/xp-ui.webp" width="21" height="21" alt="estrellas"><small id="saga-book-number">Libro 1 de 66</small></div>
    <button id="saga-next-book" class="saga-book-arrow" type="button" aria-label="Explorar libro siguiente" title="Libro siguiente"><span aria-hidden="true">›</span></button>

    <progress id="saga-book-progress" max="30" value="0" aria-label="Niveles superados del libro"></progress>

  </header>

  <div class="saga-viewport">
    <?php if($isLoggedIn&&!$campaignPreview): ?>
      <button id="heart-map" type="button" data-heart-hud aria-haspopup="dialog"><img src="imgs/mobile/icons/heart-v1.webp" alt=""><span data-heart-time>…</span></button>
    <?php endif; ?>

    <div id="mapWrapper" class="saga-scroll" tabindex="0" aria-label="Mapa del libro. Desliza para explorar. Usa las flechas del encabezado para visitar otros libros.">

      <div id="saga-world" class="saga-world"></div>

    </div>


    <button id="saga-locate" class="saga-locate" type="button" aria-label="Volver a mi nivel actual"><img src="imgs/mobile/characters/<?= $journeySnapshot['avatar'] ?>-portrait-v1.webp" width="42" height="42" alt=""><span>Mi nivel</span></button>

    <span id="saga-scroll-hint" class="saga-scroll-hint">↑ Desliza y descubre el camino</span>

    <div id="saga-announcement" class="saga-announcement" role="status" aria-live="polite"></div>

  </div>

  <footer class="saga-footer">

    <a id="saga-continue" class="journey-play" href="<?= $isLoggedIn ? 'jugar?modo=aventura&amp;section=game&amp;level=' . (int)$currentLevel : 'entrar' ?>"><span id="saga-continue-text"><?= $isLoggedIn ? 'Continuar mi aventura' : 'Entrar para jugar' ?></span><span aria-hidden="true">▶</span></a>

    <span id="saga-current-label">Tu siguiente paso te espera</span>

  </footer>

</main>

<?php if($campaign['opening']): ?>
<dialog id="campaign-opening" class="campaign-opening" aria-labelledby="creation-title" aria-describedby="creation-subtitle">
  <div class="creation-scene">
    <div class="creation-sun" aria-hidden="true"></div>
    <div class="creation-clouds" aria-hidden="true"></div>
    <div class="creation-motes" aria-hidden="true"></div>
    <header class="creation-heading">
      <p class="creation-kicker"></p>
      <h2 id="creation-title" tabindex="-1" autofocus></h2>
      <p id="creation-subtitle" hidden></p>
    </header>
    <div class="creation-cast">
      <div class="creation-guide"><img alt=""><canvas hidden aria-hidden="true"></canvas></div>
      <div class="creation-emblem" aria-hidden="true"></div>
      <?php include dirname(__DIR__, 2) . "/includes/campaign-controls.php"; ?>
      <button type="button" class="creation-dialogue" aria-label="Completar texto o continuar">
        <span class="creation-speaker"></span>
        <span class="creation-text" aria-hidden="true"></span>
        <span class="creation-arrow" aria-hidden="true"></span>
      </button>
      <span class="sr-only" role="status" id="campaign-reader"></span>
    </div>
    <footer class="creation-controls">
      <div class="creation-steps" aria-hidden="true"></div>
      <button type="button" class="journey-play creation-next">Continuar</button>
      <button type="button" class="creation-skip">Omitir introducción</button>
      <p class="creation-error" role="alert" hidden></p>
    </footer>
  </div>
</dialog>
<?php endif; ?>
<?php if($campaign['guides']): ?>
<template id="peregrino-template">
  <section class="pg-stage" aria-label="Guía de Peregrino">
    <div class="pg-shade" aria-hidden="true"></div>
    <div class="pg-ring" aria-hidden="true"></div>
    <div class="pg-label" aria-hidden="true"></div>
    <div class="pg-actor" aria-hidden="true">
      <div class="pg-staff">
        <svg viewBox="0 0 28 210" preserveAspectRatio="none">
          <defs><linearGradient id="pg-wood"><stop stop-color="#7c3617"/><stop offset=".34" stop-color="#e29041"/><stop offset=".72" stop-color="#ae5320"/><stop offset="1" stop-color="#5f250f"/></linearGradient></defs>
          <path fill="url(#pg-wood)" stroke="#52240e" stroke-width="1.7" d="M10 207 Q13 120 8 35 C8 20 -2 5 10 2 Q26 -1 24 16 Q17 44 18 86 L17 206 Q14 211 10 207Z"/>
          <path fill="none" stroke="#ffc56f" stroke-width="2" stroke-linecap="round" d="M9 13 Q9 6 16 6"/>
          <path fill="#ffc64b" stroke="#9b4c12" stroke-width="1" d="M8 29L21 28L20 34L9 35Z"/>
        </svg>
      </div>
      <div class="pg-sprite"><img alt=""><canvas hidden></canvas></div>
    </div>
    <div class="pg-panel">
      <button type="button" class="creation-dialogue" aria-label="Mostrar la frase completa">
        <span class="creation-speaker"></span><span class="creation-text"></span>
        <span class="pg-pages" aria-hidden="true"></span>
      </button>
      <div class="pg-actions">
        <?php include dirname(__DIR__, 2) . '/includes/campaign-controls.php'; ?>
        <button type="button" class="pg-dismiss">Omitir</button>
      </div>
      <span role="status" class="pg-reader"></span>
    </div>
  </section>
</template>
<?php endif; ?>
<dialog id="testament-crossing" class="testament-crossing" aria-labelledby="testament-title" aria-describedby="testament-copy testament-speech">
  <div class="testament-scene">
    <div class="testament-sky" aria-hidden="true"></div>
    <div class="testament-star" aria-hidden="true"></div>
    <div class="testament-clouds" aria-hidden="true"></div>
    <div class="testament-prologue">
      <span>Malaquías</span>
      <small>Fin del Antiguo Testamento</small>
    </div>
    <div class="testament-heading">
      <h2 id="testament-title"><span>Nuevo</span> Testamento</h2>
      <p id="testament-copy">Evangelio según Mateo</p>
    </div>
    <form method="dialog" class="testament-actions">
      <div class="testament-conversation">
        <div class="testament-guide" data-guide="<?= htmlspecialchars($testamentActor['id']) ?>">
          <img data-poster="<?= htmlspecialchars($testamentActor['poster']) ?>" alt="<?= htmlspecialchars($testamentActor['name']) ?>">
          <canvas hidden aria-hidden="true"></canvas>
        </div>
        <div id="testament-speech"><strong></strong><span></span></div>
      </div>
      <button class="journey-play" value="enter" autofocus>Entrar en Mateo</button>
      <button class="testament-back" value="back">Volver a Malaquías</button>
    </form>
  </div>
</dialog>

<dialog id="level-preview" class="journey-preview saga-preview" aria-labelledby="level-preview-title">

  <button type="button" class="journey-close" aria-label="Cerrar ficha del nivel">×</button>

  <img id="level-preview-art" class="journey-preview-art" src="imgs/mobile/icons/bible-v1.webp" width="88" height="88" alt="">

  <span class="journey-eyebrow" id="level-preview-book"></span>

  <h2 id="level-preview-title"></h2>

  <div id="level-preview-stars" class="journey-preview-stars is-revealed"></div><p id="level-preview-record"></p>
  <div id="wisdom-preview" hidden>
    <img src="imgs/mobile/icons/wisdom-bolt-v1.svg" width="35" height="41" alt="">
    <div><strong>Desafío de Sabiduría</strong><span>1 de las 10 preguntas es especial</span></div>
    <p>Relaciona las pistas del pasaje. Si fallas, pierdes una vida como en cualquier otra pregunta.</p>
  </div>

  <p id="level-preview-description"></p>

  <span id="level-preview-rewards" class="saga-level-rewards">Repetir conserva tu mejor marca. Los premios dependen del resultado.</span>

  <a id="level-preview-play" class="journey-play" href="entrar">Jugar</a>

</dialog>

<dialog id="saga-atlas" class="saga-atlas" aria-labelledby="saga-atlas-title">

  <div class="saga-atlas-heading"><img src="imgs/mobile/icons/path-v1.webp" width="54" height="54" alt=""><div><span class="saga-eyebrow">EXPLORA LAS ESCRITURAS</span><h2 id="saga-atlas-title">Atlas del Camino</h2></div><button class="journey-close" type="button" aria-label="Cerrar atlas">×</button></div>

  <p class="saga-atlas-intro">Un mismo camino, muchas historias por descubrir.</p>

  <label class="sr-only" for="saga-book-search">Buscar un libro</label><input id="saga-book-search" type="search" placeholder="Busca un libro…" autocomplete="off">

  <div id="saga-atlas-books" class="saga-atlas-books"></div>

  <p id="saga-search-empty" hidden>No encontramos ese libro.</p>

  <p class="saga-atlas-note">Explora libremente. Los niveles se abren al avanzar.</p>

</dialog>

<noscript><div class="saga-no-script">Activa JavaScript para explorar el mapa. <a href="inicio">Volver al inicio</a></div></noscript>

</div>

<script id="journey-data" type="application/json"><?= json_encode(['catalog'=>$journeyCatalog, 'player'=>$journeySnapshot], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<script src="js/saga/model-v3.js?v=2" defer></script>

<script src="js/saga/scenery-v3.js?v=5" defer></script>

<script src="js/saga/view.js?v=8" defer></script>

<script id="campaign-data" type="application/json"><?= json_encode($campaign,JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR) ?></script>
<?php if($campaign['opening'] || $campaign['guides']): ?><script src="js/saga/voice.js?v=7" defer></script><?php endif; ?>
<script src="js/saga/campaign.js?v=6" defer></script>
<?php if($campaign['guides']): ?><script src="js/saga/peregrino.js?v=4" defer></script><?php endif; ?>
<script src="js/saga/controller.js?v=21" defer></script>

</body>

</html>


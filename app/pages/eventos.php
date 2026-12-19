<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ./'); exit; }
require_once dirname(__DIR__, 2) . '/php/includes/db.php';
require_once dirname(__DIR__, 2) . '/php/includes/evento_player.php';
evento_ensure_schema($conn);
$eventNow = (int)$conn->query('SELECT UNIX_TIMESTAMP() AS now_ts')->fetch_assoc()['now_ts'];
$rows = $conn->query('SELECT id,nombre,tipo,activo,configuracion,fecha_inicio,fecha_fin,personaje,fondo,UNIX_TIMESTAMP(fecha_inicio) AS event_start_ts,UNIX_TIMESTAMP(fecha_fin) AS event_end_ts FROM eventos WHERE activo=1 AND fecha_fin>NOW() ORDER BY '.EV_ORDER)->fetch_all(MYSQLI_ASSOC);
header('Cache-Control: private,no-store');
$groups = ['live'=>[], 'future'=>[]];
$items=$rows?st_settings($conn)['items']:[];
foreach ($rows as $row) { $view=event_player_view($row,'',$eventNow,$items); if (isset($groups[$view['state']])) $groups[$view['state']][]=$view; }
$initialTab = $groups['live'] || !$groups['future'] ? 'live' : 'future';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#145c96">
<title>Eventos · Camino al Reino</title>
<link rel="icon" href="imgs/icono.jpg">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/game-ui.css">
<link rel="stylesheet" href="css/kingdom-mobile.css?v=9">
<link rel="stylesheet" href="css/realm-cartoon.css?v=14">
<link rel="stylesheet" href="css/events-mobile.css?v=2">
<script src="js/audio.js?v=16"></script>
</head>
<body class="kingdom-page kingdom-events game-shared-page event-hub-page">
<div class="game-container">
<?php $gameHudActive='home'; include dirname(__DIR__, 2) . '/includes/game_hud.php'; ?>
<main class="central-scene event-scene">
    <header class="event-heading"><a class="event-back" href="inicio" aria-label="Volver al inicio">‹</a><div><small>ALGO NUEVO TE ESPERA</small><h1>Eventos del Reino</h1></div><img src="imgs/mobile/icons/events-v1.webp" alt="" width="70" height="70"></header>
    <div class="event-tabs" role="tablist" aria-label="Estado de los eventos">
    <?php foreach (['live'=>'En curso','future'=>'Próximamente'] as $key=>$label): ?><button type="button" role="tab" id="event-tab-<?= $key ?>" aria-controls="event-panel-<?= $key ?>" aria-selected="<?= $initialTab===$key?'true':'false' ?>" tabindex="<?= $initialTab===$key?'0':'-1' ?>" data-event-tab="<?= $key ?>"><?= $label ?><span><?= count($groups[$key]) ?></span></button><?php endforeach; ?>
    </div>
    <?php foreach ($groups as $key=>$views): ?>
    <section class="event-panel" id="event-panel-<?= $key ?>" role="tabpanel" aria-labelledby="event-tab-<?= $key ?>" <?= $initialTab!==$key?'hidden':'' ?> tabindex="0">
        <?php if ($views): ?>
            <?php foreach ($views as $index=>$view) event_player_card($view,false,$index===0 && $initialTab===$key); ?>
            <p class="event-footnote"><img src="imgs/mobile/icons/bible-v1.webp" alt="" width="26" height="26">Una historia que descubrir. Un camino que compartir.</p>
        <?php else: ?>
            <div class="event-empty"><img src="imgs/mobile/icons/<?= $key==='future'?'events':'path' ?>-v1.webp" alt="" width="110" height="110"><h2><?= $key==='future'?'La próxima aventura está por llegar':'Un momento para seguir tu camino' ?></h2><p><?= $key==='future'?'Aquí aparecerán los próximos eventos del Reino.':'No hay eventos en curso. Tu aventura continúa en el Camino.' ?></p><a class="event-primary" href="<?= $key==='future'?'inicio':'camino' ?>"><?= $key==='future'?'Volver al inicio':'Ir al Camino' ?><span aria-hidden="true">›</span></a></div>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>
</main>
</div>
<script src="js/events-mobile.js?v=3" defer></script>
</body>
</html>

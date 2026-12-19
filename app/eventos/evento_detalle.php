<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../'); exit; }
require_once dirname(__DIR__) . '/../php/includes/db.php';
require_once dirname(__DIR__) . '/../php/includes/evento_player.php';
evento_ensure_schema($conn);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) { header('Location: ../eventos'); exit; }
$query=$conn->prepare('SELECT id,nombre,tipo,activo,configuracion,fecha_inicio,fecha_fin,personaje,fondo,UNIX_TIMESTAMP(fecha_inicio) AS event_start_ts,UNIX_TIMESTAMP(fecha_fin) AS event_end_ts FROM eventos WHERE id=? LIMIT 1');
$query->bind_param('i',$id); $query->execute(); $row=$query->get_result()->fetch_assoc(); $query->close();
if (!$row || empty($row['activo'])) { header('Location: ../eventos'); exit; }
$eventNow=(int)$conn->query('SELECT UNIX_TIMESTAMP() AS now_ts')->fetch_assoc()['now_ts'];
$view=event_player_view($row,'../',$eventNow,st_settings($conn)['items']);
$progress=ev_progress($conn,(int)$_SESSION['user_id'],$row,evento_decode_config($row['configuracion']));
header('Cache-Control: private,no-store');
function event_date_label(string $value): string { $date=DateTimeImmutable::createFromFormat('Y-m-d H:i:s',$value); return $date ? $date->format('d/m/Y · H:i') : 'Por confirmar'; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#145c96">
<title><?= event_player_escape($view['name']) ?> · Eventos del Reino</title>
<link rel="icon" href="../imgs/icono.jpg">
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/game-ui.css">
<link rel="stylesheet" href="../css/kingdom-mobile.css?v=9">
<link rel="stylesheet" href="../css/realm-cartoon.css?v=14">
<link rel="stylesheet" href="../css/events-mobile.css?v=2">
<script src="../js/audio.js?v=16"></script>
</head>
<body class="kingdom-page kingdom-events game-shared-page event-hub-page event-detail-screen">
<div class="game-container">
<?php $gameHudActive='home'; $gameHudBasePath='../'; include dirname(__DIR__) . '/../includes/game_hud.php'; ?>
<main class="central-scene event-scene">
    <header class="event-detail-heading"><a class="event-back" href="../eventos" aria-label="Volver a eventos">‹</a><span>EVENTOS DEL REINO</span><button type="button" class="event-info" data-event-sheet="dates" aria-label="Ver calendario del evento"><img src="../imgs/mobile/icons/events-v1.webp" alt="" width="40" height="40"></button></header>
    <?php event_player_card($view,true,true); ?>
    <?php if(isset($progress['claimed'])||($view['state']==='live'&&$view['delivery']!=='info')): ?>
    <section class="event-guide event-claim">
      <?php if(isset($progress['claimed'])): ?>
       <strong>Premio recibido · <?=event_player_escape(event_date_label($progress['claimed']))?></strong>
       <p><?=event_player_escape($progress['summary'])?></p>
      <?php else: ?>
       <?php if(isset($progress['goal'])): ?>
       <strong>Tu avance · <?=$progress['value']?> / <?=$progress['goal']?></strong>
       <progress value="<?=min($progress['value'],$progress['goal'])?>" max="<?=$progress['goal']?>" aria-label="Progreso del evento"></progress>
       <?php endif; ?>
       <?php if($progress['ready']): ?>
       <button type="button" class="event-primary" id="event-claim" data-id="<?=$id?>" data-version="<?=ev_version($row)?>" data-csrf="<?=identity_csrf()?>"><?=$view['chests']?'Abrir y reclamar':'Reclamar premio'?></button>
       <p role="status"></p>
       <?php else: ?><p>Completa la meta y regresa antes del cierre para reclamar tu premio.</p><?php endif; ?>
      <?php endif; ?>
    </section>
    <?php endif; ?>
    <section class="event-guide" aria-labelledby="event-guide-title"><div class="event-guide-title"><img src="<?= event_player_escape($view['icon']) ?>" alt="" width="50" height="50"><div><small>LA AVENTURA CONTINÚA</small><h2 id="event-guide-title"><?= $view['type']==='clanes'?'En compañía, es mejor':($view['type']==='recompensas'?'Tus tesoros del Reino':'Una historia a la vez') ?></h2></div></div>
        <p><?= $view['type']==='clanes'?'Visita tu clan y comparte la aventura con tus compañeros.':($view['type']==='recompensas'?'Visita tu colección y descubre los premios que has conseguido durante tu aventura.':'Recorre el Camino, responde preguntas y continúa desde tu nivel actual.') ?></p>
        <?php if ($view['facts']): ?><dl class="event-facts"><?php foreach ($view['facts'] as $fact): ?><div><dt><?= event_player_escape($fact['label']) ?></dt><dd><?= event_player_escape($fact['value']) ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
        <button type="button" class="event-schedule" data-event-sheet="dates"><img src="../imgs/mobile/icons/events-v1.webp" alt="" width="34" height="34"><span><small><?= $view['state']==='future'?'Comienza':'Disponible hasta' ?></small><strong><?= event_player_escape(event_date_label($view['dates'][$view['state']==='future'?0:1])) ?></strong></span><span aria-hidden="true">›</span></button>
    </section>
    <div class="event-departure" data-event-state="<?= $view['state'] ?>" data-start="<?= $view['start'] ?>" data-end="<?= $view['end'] ?>" data-now="<?= $view['now'] ?>">
        <?php if ($view['state']==='live'): ?><a class="event-primary" href="<?= event_player_escape($view['target']) ?>" data-event-enter><?= event_player_escape($view['cta']) ?><span aria-hidden="true">›</span></a><small>Continúas con tu progreso y las recompensas habituales.</small>
        <?php else: ?><p class="event-unavailable" data-state-message><?= $view['state']==='future'?'La aventura abrirá cuando comience el evento.':'Este evento ha terminado. Pronto habrá más aventuras.' ?></p><a class="event-primary" href="../eventos">Ver otros eventos <span aria-hidden="true">›</span></a><?php endif; ?>
    </div>
</main>
</div>
<dialog class="event-sheet" id="event-sheet-dates" aria-labelledby="event-dates-title"><div class="event-sheet-handle" aria-hidden="true"></div><button class="event-sheet-close" type="button" aria-label="Cerrar panel">×</button><img class="event-sheet-art" src="../imgs/mobile/icons/events-v1.webp" alt="" width="94" height="94"><small>RESERVA UN MOMENTO</small><h2 id="event-dates-title">Calendario del evento</h2><p><?= event_player_escape($view['name']) ?></p><dl class="event-calendar"><div><dt>Comienza</dt><dd><?= event_player_escape(event_date_label($view['dates'][0])) ?></dd></div><div><dt>Termina</dt><dd><?= event_player_escape(event_date_label($view['dates'][1])) ?></dd></div></dl><p class="event-sheet-muted">Fechas y horas del calendario del juego.</p><button type="button" class="event-primary event-sheet-close">Entendido</button></dialog>
<dialog class="event-sheet" id="event-sheet-rewards" aria-labelledby="event-rewards-title"><div class="event-sheet-handle" aria-hidden="true"></div><button class="event-sheet-close" type="button" aria-label="Cerrar panel">×</button><img class="event-sheet-art" src="../imgs/mobile/daily/chest-open-v1.webp" alt="" width="110" height="100"><small>TESOROS DEL EVENTO</small><h2 id="event-rewards-title"><span id="event-prize-title">Premios del evento</span></h2><?php event_player_reward_strip($view); ?><p id="event-prize-body"><?=event_player_escape($view['task'])?> <?php if($view['delivery']!=='info'): ?>Un premio por jugador. Los cofres se abren juntos. Los compañeros que ya tengas se conservan sin duplicarse.<?php endif; ?></p><button type="button" class="event-primary event-sheet-close">Entendido</button></dialog>
<script src="../js/events-mobile.js?v=3" defer></script>
</body>
</html>

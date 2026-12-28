<?php
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/player_identity.php';
require_once __DIR__.'/../includes/modales.php';
require_once __DIR__.'/../includes/modal-card.php';
require_once __DIR__.'/includes/release_windows.php';
require_once __DIR__.'/includes/notice_studio.php';
auth_require_admin($conn, '../index.php');
$csrf=identity_csrf();
$releases=release_windows(car_releases());
modales_ensure_schema($conn);
release_schema($conn);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=$_POST['action']??'';
    if (!identity_same_origin() || !hash_equals($csrf,(string)($_POST['csrf']??''))) {
        http_response_code(403);
        exit('Recarga el panel para renovar la sesión.');
    }
    $version=$action==='release_window';
    $ok=false;
    require_once __DIR__.'/../php/includes/pulse_notices.php';
    $savedId=(int)($_POST['id']??0);
    $transaction=in_array($action,['save','pause','enable'],true);
    try {
        if($transaction)$conn->begin_transaction();
        $message=match ($action) {
            'release_window'=>notice_update($conn,$releases,$_POST),
            'save'=>studio_save($conn,$_POST,$_FILES['cover']??null,$savedId),
            'delete','pause','enable'=>studio_action($conn,$_POST),
            default=>throw new InvalidArgumentException('Acción desconocida.')
        };
        if($transaction){
            kp_modal_notice($conn,$savedId);
            $conn->commit();
            kp_after_publication($conn);
        }
        $ok=true;
    } catch (InvalidArgumentException $e) {
        if($transaction)$conn->rollback();
        $message=$e->getMessage();
    } catch (Throwable $e) {
        if($transaction)$conn->rollback();
        error_log('Estudio de avisos '.$e->getCode());
        $message='No se pudo guardar el aviso. Revisa los datos y vuelve a intentarlo.';
    }
    if ($ok && $action==='delete')kp_modal_notice($conn,$savedId);
    if ($ok || $action!=='save') $_SESSION['notice_flash']=$message;
    if ($action==='save') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok'=>$ok,'message'=>$message]);
    } else {
        header('Location: modales'.($version?'#publicaciones':'#manuales'),true,303);
    }
    exit;
}

$events=$conn->query('SELECT id,nombre FROM eventos ORDER BY nombre')->fetch_all(MYSQLI_ASSOC);
$players=$conn->query('SELECT id,username FROM users ORDER BY username')->fetch_all(MYSQLI_ASSOC);
$modals=$conn->query('SELECT m.*,e.nombre AS event_name,
    (SELECT COUNT(*) FROM global_modal_seen s WHERE s.modal_id=m.id) AS seen
    FROM modales_globales m LEFT JOIN eventos e ON e.id=m.evento_id ORDER BY m.id DESC')->fetch_all(MYSQLI_ASSOC);
$templates=studio_templates();
$covers=[];
foreach ($templates as [$label,$art]) $covers['imgs/mobile/'.$art.'.webp']=$label;
$covers+=['imgs/mobile/dispatch-welcome-v1.webp'=>'Bienvenida','imgs/mobile/dispatch-v1.webp'=>'Mensaje del Reino'];
$destinations=modal_destinations();
$nowLocal=modal_now();
$counts=['Activo'=>0,'Programado'=>0,'Pausado'=>0,'Vencido'=>0];
foreach ($modals as &$m) {
    if ($m['evento_id']) $m['destination']='evento';
    $m['state']=match(true) {
        $m['expires_at'] && $m['expires_at']<=$nowLocal=>'Vencido',
        !(int)$m['activo']=>'Pausado',
        $m['scheduled_at']>$nowLocal=>'Programado',
        default=>'Activo'
    };
    $counts[$m['state']]++;
    if (str_starts_with($m['imagen']??'','imgs/mobile/notices/')) $covers[$m['imagen']]='Portada #'.$m['id'];
}
unset($m);
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$displayDate=static fn($v)=>$v?substr($v,8,2).'/'.substr($v,5,2).'/'.substr($v,0,4).' · '.substr($v,11,5):'';
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Avisos y mensajes · Administración</title>
<?php require __DIR__.'/includes/theme.php'; ?>
<link rel="stylesheet" href="../css/release-dialog.css?v=4">
<link rel="stylesheet" href="css/release-board.css?v=1">
<link rel="stylesheet" href="css/notice-studio.css?v=1">
</head>
<body class="admin-app" data-admin-page="modales">
<div class="wrapper">
<?php require __DIR__.'/includes/navigation.php'; ?>
<div id="content">
<nav class="top-navbar">
<button type="button" class="admin-menu-toggle" aria-controls="sidebar" aria-expanded="false" aria-label="Abrir menú">☰</button>
<h1>Avisos y mensajes</h1>
</nav>
<?php require __DIR__.'/includes/toolbar.php'; ?>
<main class="main-container studio" id="admin-workspace" tabindex="-1">
<p><a href="pulse"><strong>Kingdom Pulse</strong> · Historial de envíos</a> · Al publicar, cada dispositivo vinculado de los destinatarios recibirá un aviso. Se respeta el horario de descanso. Guardar pausado no envía nada.</p>
<nav class="ns-tabs" aria-label="Tipo de aviso">
<a href="#manuales"><img src="../imgs/mobile/icons/events-v1.webp" alt="">Modales</a>
<a href="#publicaciones"><img src="../imgs/mobile/icons/bible-v1.webp" alt="">Versiones</a>
<a href="#mensajes"><img src="../imgs/mobile/icons/clan-v1.webp" alt="">Comunicados</a>
</nav>
<?php if(isset($_SESSION['notice_flash'])): ?>
<p class="news-flash" role="status"><?= $h($_SESSION['notice_flash']) ?></p>
<?php unset($_SESSION['notice_flash']);endif ?>
<section id="manuales">
<header class="ns-hero">
<div><small>INICIO DEL JUEGO</small>
<h2>Tablón del Reino</h2>
<p>Prepara los mensajes que verán los jugadores al entrar.</p>
<button type="button" class="gold" data-new>＋ Crear modal</button></div>
</header>
<div class="ns-heading"><h3>Empezar con una plantilla</h3><button data-show>Ver todas (<?=count($templates)?>)</button></div>
<div class="ns-templates">
<?php foreach($templates as $i=>[$label,$art]): ?>
<button data-template="<?= $i ?>"><img src="../imgs/mobile/<?= $h($art) ?>.webp" alt=""><span><?= $h($label) ?></span></button>
<?php endforeach ?>
</div>
<div class="ns-heading"><h3>Mis modales</h3><span>Hora de Colombia</span></div>
<div class="ns-filters"><input type="search" placeholder="Buscar avisos" aria-label="Buscar por título, mensaje o evento" id="ns-find">
<select id="ns-filter" aria-label="Filtrar por estado"><option value="">Todos (<?=count($modals)?>)</option>
<?php foreach($counts as $state=>$n): ?><option value="<?=$state?>"><?=$state?>s (<?=$n?>)</option><?php endforeach ?>
</select></div>
<div class="ns-list">
<?php foreach($modals as $i=>$m): ?>
<article data-index="<?=$i?>" data-state="<?=$m['state']?>">
<img loading="lazy" src="<?= $h(modal_image($m['imagen']??'','../')) ?>" referrerpolicy="no-referrer" alt="">
<div><b class="ns-state"><?=$m['state']?></b> <small>#<?=$m['id']?> · <?= $m['modo_envio']==='login'?'Cada entrada':'Una vez por cuenta' ?></small>
<h4><?= $h($m['titulo']) ?></h4>
<p><?= $h($m['event_name']??$destinations[$m['destination']]??'') ?> · <?= $m['seen'] ?> cierres únicos</p>
<small><?= $m['scheduled_at']?'Desde '.$displayDate($m['scheduled_at']).' · ':'' ?><?= $m['expires_at']?'Hasta '.$displayDate($m['expires_at']):'Sin vencimiento' ?></small></div>
<form method="post" class="ns-actions">
<input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?=$m['id']?>"><input type="hidden" name="revision" value="<?=$m['revision']?>">
<button type="button" data-edit>Editar</button>
<button type="button" data-view>Vista previa</button>
<button type="button" data-copy>Duplicar</button>
<?php if ($m['state']!=='Vencido'): ?><button name="action" value="<?=$m['activo']?'pause':'enable'?>"><?=$m['activo']?'Pausar':'Activar'?></button><?php endif ?>
<button name="action" class="danger" value="delete">Eliminar</button>
</form>
</article>
<?php endforeach ?>
</div>
<div id="ns-empty" hidden><img src="../imgs/mobile/icons/events-v1.webp" alt=""><strong><?= $modals?'No hay coincidencias':'Aún no tienes modales propios' ?></strong>
<p><?= $modals?'Prueba con otro título o estado.':'Elige una plantilla o crea tu primer aviso desde cero.' ?></p></div>
</section>
<section data-version hidden><?php require __DIR__.'/includes/release_board.php'; ?></section>
<?php require __DIR__.'/includes/notice_editor.php'; ?>
</main>
</div></div>
<dialog class="dispatch manual-notice" data-studio aria-label="Vista previa del aviso"><?php modal_card([], '../'); ?></dialog>
<script id="ns-data" type="application/json"><?= json_encode(compact('templates','modals','nowLocal','csrf'), JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script src="js/admin-shell.js?v=3" defer></script>
<script src="js/admin-phone-preview.js?v=2" defer></script>
<script src="../js/pulse-dispatch.js?v=1" data-key="<?= $h($csrf) ?>" defer></script>
<script src="js/notice-studio.js?v=2" defer></script>
</body></html>

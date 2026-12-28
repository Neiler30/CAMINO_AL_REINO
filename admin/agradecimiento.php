<?php
declare(strict_types=1);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/gratitude.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private,no-store');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$uid=(int)($_SESSION['user_id']??0);
if($_SERVER['REQUEST_METHOD']!=='GET'){
 header('Content-Type: application/json; charset=utf-8');
 if($_SERVER['REQUEST_METHOD']!=='POST'||!auth_is_admin($conn)||!identity_same_origin()||!campaign_csrf_ok()){
  http_response_code(403);exit('{"error":"Acceso denegado."}');
 }
 try{echo st_json(thanks_admin($conn,$uid,$_POST,$_FILES['audio']??[]));}
 catch(Throwable $e){
  http_response_code(409);
  try{thanks_log($conn,$uid,'error',['code'=>$e->getCode()]);}catch(Throwable){}
  echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'Revisa la carga y la edición actual.']);
 }
 exit;
}
auth_require_admin($conn,'../index.php');
try{$ev=thanks_event($conn);}catch(mysqli_sql_exception $e){
 if($e->getCode()!==1146)throw $e;
 http_response_code(503);exit('Falta instalar la migración del evento de agradecimiento.');
}
$script=thanks_script();
$h=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$when=fn($s)=>$s?(new DateTimeImmutable('@'.$s))->setTimezone(new DateTimeZone('America/Bogota'))->format('d/m/Y H:i:s'):'Sin activar';
$stats=st_one($conn,"SELECT COUNT(*) eligible,COUNT(c.user_id) claimed,SUM(IF(c.user_id IS NULL,EXISTS(SELECT 1 FROM achievement_inventory i WHERE i.user_id=u.id AND kind='title' AND item_key=?),c.prior_owner)) owners FROM users u LEFT JOIN gratitude_claims c ON c.user_id=u.id WHERE u.suspended=0 AND u.is_test=0 AND UNIX_TIMESTAMP(u.created_at)<?",[THANKS_TITLE,thanks_end()]);
$remaining=$stats['eligible']-$stats['claimed'];
$errors=st_one($conn,"SELECT COUNT(*) n FROM gratitude_log WHERE action='error'")['n'];
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Gracias por caminar con nosotros · Eventos</title>
<?php require __DIR__.'/includes/theme.php'; ?><link rel="stylesheet" href="css/player-center.css?v=1">
<link rel="stylesheet" href="../css/gratitude.css?v=3"><script defer src="js/admin-shell.js?v=2"></script>
<script defer src="../js/gratitude.js?v=3" data-studio="<?=CAR_STUDIO?>" data-logo="<?=CAR_STUDIO_LOGO?>"></script></head>
<body class="admin-app" data-admin-page="agradecimiento"><div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
<nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-label="Abrir menú">☰</button><h1 class="page-title">Regalo del creador</h1></nav>
<main id="admin-workspace" class="pc th-admin" data-admin-thanks data-now="<?=$ev['now']?>" data-end="<?=$ev['ends']?>" data-token="<?=$h(identity_csrf())?>" data-rev="<?=$ev['revision']?>">
<header class="pc-banner"><div><small><?=CAR_STUDIO?> · gracias2026 · 1.6.0</small><h2>Gracias por caminar con nosotros</h2><strong>Joven explorador · Edición limitada</strong></div>
<img style="width:min(240px,60%);height:auto" alt="Joven explorador" src="../imgs/mobile/appearance/titles/named/title1.png"></header>
<section class="pc-box"><h3><?=match($ev['status']){'scheduled'=>'Sin activar','active'=>'Activo','closed'=>'Finalizado'}?> · <span id="remaining"></span></h3>
<p>Inicio · <?=$when($ev['started'])?> · Cierre · <?=$when(thanks_end()-1)?> · America/Bogota</p>
<dl class="th-stats">
<?php foreach(['Elegibles'=>$stats['eligible'],'Confirmados'=>$stats['claimed'],'Propietarios previos'=>$stats['owners'],
 'Pendientes'=>$ev['status']==='active'?$remaining:0,'Sin reclamar al cierre'=>$ev['status']==='closed'&&$ev['started']?$remaining:0,'Errores'=>$errors] as $label=>$value):?>
<div><dt><?=$label?></dt><dd><?=(int)$value?></dd></div>
<?php endforeach;?></dl>
<p>La simulación calcula los derechos actuales. Registrar pendientes conserva los recibos anteriores y no entrega recursos.</p>
<button class="pc-btn" data-op="simulate">Simular</button> <button class="pc-btn" data-op="review">Registrar pendientes</button>
<?php if($ev['status']==='scheduled'): ?><button class="pc-btn" data-op="activate">Activar edición limitada</button><?php endif;?>
<p role="status" id="report"></p></section>
<details class="pc-box"><summary>Guion oficial y marcas por párrafo</summary><ol><?php foreach($script['lines'] as $line):?><li><?=$h($line)?></li><?php endforeach;?></ol></details>
<?php foreach(TOUR_ACTORS as $actor):
 $preview=thanks_payload($conn,$uid,$actor);$live=$preview['voice'];$draft=$ev['voices'][$actor]['draft']??null;
 $clip=$draft??$live;$preview['draft']=$draft; ?>
<section class="pc-box" data-actor="<?=$actor?>"><h3><?=$h(ucfirst($actor))?> · <?=$live['src']?'Voz publicada':'Solo subtítulos'?></h3>
<small>Audio de agradecimiento · MP3</small>
<script type="application/json"><?=json_encode($preview,JSON_HEX_TAG|JSON_THROW_ON_ERROR)?></script>
<?php foreach(['Publicada'=>$live,'Borrador'=>$draft] as $name=>$v):if(empty($v['src']))continue;?>
<p><?=$name?> · <?=$v['seconds']?> s</p><audio controls preload="none" src="../<?=$h($v['src'])?>"></audio>
<?php endforeach;?>
<p><label>Subir o reemplazar MP3 (máx. <?=round(tour_limit()/1000000,2)?> MB) <input type="file" accept="audio/mpeg,.mp3"></label></p>
<label>Inicio de cada párrafo en segundos, separado por espacios
<input type="text" value="<?=$h(implode(' ',$clip['marks']))?>"></label>
<p><button data-op="preview" class="pc-btn">Ensayar publicación</button> <button data-op="draft" class="pc-btn">Guardar borrador</button>
<?php if($draft):?><button data-op="try" class="pc-btn">Ensayar borrador</button> <button data-op="publish" class="pc-btn">Publicar voz</button><?php endif;?></p>
<p role="status"></p></section>
<?php endforeach;?>
<section class="pc-box"><h3>Historial de operaciones</h3>
<?php foreach(st_rows($conn,'SELECT * FROM gratitude_log ORDER BY id DESC LIMIT 60') as $r):?>
<details><summary><?=$when($r['stamp'])?> · <?=$h($r['action'])?> · Cuenta <?=(int)$r['actor']?></summary><?=$h($r['detail'])?></details>
<?php endforeach;?></section></main></div></div></body></html>

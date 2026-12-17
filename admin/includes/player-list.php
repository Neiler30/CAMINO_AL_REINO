<?php
require_once __DIR__.'/../../php/includes/ranks.php';
$filters=[''=>'Todas las cuentas','online'=>'Últimos 5 minutos','active'=>'Activos en 30 días','new'=>'Registro en 7 días','test'=>'Pruebas','admin'=>'Administradores','suspended'=>'Suspendidas','debt'=>'Saldo negativo','normal'=>'Jugadores normales'];
$rules=[''=>'1','online'=>'last_active>NOW()-INTERVAL 5 MINUTE','active'=>'last_active>NOW()-INTERVAL 30 DAY','new'=>'created_at>NOW()-INTERVAL 7 DAY','test'=>'is_test=1','admin'=>'is_admin=1','suspended'=>'suspended=1','debt'=>'is_test=0 AND points<0','normal'=>'is_test=0 AND is_admin=0 AND suspended=0'];
$order=['recent'=>['Actividad reciente','last_active DESC'],'new'=>['Más recientes','created_at DESC'],'name'=>['Nombre','username ASC'],'level'=>['Campaña','level DESC'],'xp'=>['XP','xp DESC'],'points'=>['Puntos','points DESC'],'wisdom'=>['Sabiduría','sabiduria DESC']];
$term=mb_substr(trim((string)($_GET['q']??'')),0,100);
$filter=(string)($_GET['filter']??'');$sort=(string)($_GET['sort']??'recent');
$where=$rules[$filter]??'1';$by=$order[$sort][1]??'last_active DESC';
$args=[];
if($term!==''){$where.=' AND (LOCATE(?,username) OR LOCATE(?,email) OR LOCATE(?,player_id))';$args=[$term,$term,$term];}
$total=st_one($conn,"SELECT COUNT(*) n FROM users WHERE $where",$args)['n'];
$pages=max(1,(int)ceil($total/20));$page=min($pages,max(1,(int)($_GET['page']??1)));
$rows=st_rows($conn,"SELECT ".PC_USER.",last_active>NOW()-INTERVAL 5 MINUTE online,
 (SELECT COUNT(*) FROM user_level_progress WHERE user_id=users.id AND stars>0) completed
 FROM users WHERE $where ORDER BY $by,id LIMIT 20 OFFSET ".(($page-1)*20),$args);
$counts=st_one($conn,'SELECT COUNT(*) total,SUM(is_test) tests,SUM(is_admin) admins,SUM(suspended) paused,
 SUM(last_active>NOW()-INTERVAL 5 MINUTE) online,SUM(last_active>NOW()-INTERVAL 30 DAY) active,SUM(created_at>NOW()-INTERVAL 7 DAY) fresh FROM users');
$art=array_column(character_catalog(),'assets','id');
$link=fn($p)=>admin_escape('?'.http_build_query(['q'=>$term,'filter'=>$filter,'sort'=>$sort,'page'=>$p]));
?>
<main id="admin-workspace" class="pc pc-list">
<header class="pc-banner">
 <img src="../imgs/mobile/icons/profile-v1.webp" alt="">
 <div><small>COMUNIDAD · CAMINO AL REINO</small><h2>Jugadores</h2><p>Gestiona el camino, los recursos y la colección de cada cuenta.</p></div>
 <button type="button" class="gold" onclick="openCreateUserModal()">＋ Nuevo jugador</button>
</header>
<div class="pc-counts"><?php foreach([['total','Cuentas',''],['active','Activos · 30 días','active'],['fresh','Nuevos · 7 días','new'],['online','En línea · 5 min','online'],['paused','Suspendidas','suspended'],['tests','Pruebas','test'],['admins','Admins','admin']] as [$k,$label,$v]):?>
<a href="?filter=<?=$v?>" class="<?=$filter===$v?'chosen':''?>"><strong><?= (int)$counts[$k]?></strong><?=$label?></a>
<?php endforeach;?></div>
<form class="pc-flex pc-tools">
<input type="search" placeholder="Nombre, correo o ID del jugador" aria-label="Buscar jugador" name="q" value="<?=admin_escape($term)?>">
<select name="filter" aria-label="Filtro" onchange="this.form.submit()"><?php foreach($filters as $k=>$v):?><option value="<?=$k?>" <?=$filter===$k?'selected':''?>><?=$v?></option><?php endforeach;?></select>
<select name="sort" aria-label="Ordenar" onchange="this.form.submit()"><?php foreach($order as $k=>$v):?><option value="<?=$k?>" <?=$sort===$k?'selected':''?>><?=$v[0]?></option><?php endforeach;?></select>
<button>Buscar</button><a class="pc-btn pale" href="usuarios">Limpiar</a></form>
<div class="pc-head"><b><?=$total?> resultados</b><button type="button" onclick="openGlobalAlert()" class="pale">Enviar comunicado</button></div>
<?php foreach($rows as $u):
$url='jugador.php?player='.rawurlencode($u['player_id']);$portrait=$art[$u['avatar']]['portrait']??$art['peregrino']['portrait'];?>
<article class="pc-person">
 <img class="pc-face" src="../<?=admin_escape($portrait)?>" alt="">
 <div><h3><?=admin_escape($u['username'])?></h3><small>ID <?=admin_escape($u['player_id'])?> · <?=$u['is_admin']?'Admin':($u['is_test']?'Prueba':'Jugador')?></small>
 <p><?=admin_escape($u['email'])?></p></div>
 <div><b><?=realm_rank((int)$u['points'])['name']?> · <?=number_format($u['xp'])?> XP</b><p>Campaña · Nivel <?=$u['level']?></p><small><?=$u['completed']?> / 1.980 completados</small></div>
 <div><b><?=number_format($u['points'])?> pts</b><p><?=number_format($u['sabiduria'])?> sabiduría</p></div>
 <div><span class="pc-tag <?=$u['suspended']?'bad':($u['online']?'good':'')?>"><?=$u['suspended']?'Suspendida':($u['online']?'Actividad reciente':'Sin conexión')?></span><p><?=admin_escape($u['last_active']?:'Sin actividad')?></p></div>
 <div class="pc-flex"><a class="pc-btn" href="<?=$url?>">Detalles del jugador</a>
 <button type="button" class="pale" title="Enviar aviso" aria-label="Enviar aviso" onclick="sendAdminAlert(<?=(int)$u['id']?>,<?=admin_escape(json_encode($u['username']))?>,<?= (int)$u['online']?>)">✉</button></div>
</article>
<?php endforeach;?>
<?php if(!$rows):?><p class="pc-box">No hay jugadores con esos filtros.</p><?php endif;?>
<footer class="pc-head"><?php if($page>1):?><a class="pc-btn pale" href="<?=$link($page-1)?>">Anterior</a><?php endif;?><span>Página <?=$page?> de <?=$pages?></span><?php if($page<$pages):?><a class="pc-btn" href="<?=$link($page+1)?>">Siguiente</a><?php endif;?></footer>
</main>

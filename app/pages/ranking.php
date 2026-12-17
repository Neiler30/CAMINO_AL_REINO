<?php
session_start();
header('Cache-Control: no-store, private');

// Incluir conexión a base de datos
include_once 'php/includes/db.php';
require_once 'php/includes/user_badge.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header('Location: ./');
    exit();
}

// Obtener información del usuario
$userId = $_SESSION['user_id'];
$stmtUser = $conn->prepare("SELECT username, level, avatar, xp, points, is_test FROM users WHERE id = ?");
$stmtUser->bind_param("i", $userId);
$stmtUser->execute();
$resultUser = $stmtUser->get_result();
$userData = $resultUser->fetch_assoc();
$userName = $userData ? (string)$userData['username'] : 'Peregrino';
$userLevel = $userData['level'] ?? 1;
$userAvatar = $userData['avatar'] ?? 'peregrino';
$isAdminUser = user_badge_is_admin($conn, (int)$userId);
$displayUserName = user_badge_render_name($userName, $isAdminUser, ['glow' => true]);
$stmtUser->close();

// Obtener top 10 jugadores por puntos (ranking global)
$stmt = $conn->prepare("SELECT id, player_id, username, level, points, xp, avatar, is_admin FROM users WHERE is_test=0 ORDER BY points DESC, id ASC LIMIT 10");
$stmt->execute();
$result = $stmt->get_result();
$topPlayers = [];
while ($row = $result->fetch_assoc()) {
    $topPlayers[] = $row;
}
$stmt->close();

// Obtener top 10 clanes por puntos (suma de puntos de miembros)
$stmtClans = $conn->prepare("
    SELECT g.id, g.name, g.shield_id, SUM(u.points) as total_points, COUNT(gm.user_id) as member_count 
    FROM groups g 
    JOIN group_members gm ON g.id = gm.group_id 
    JOIN users u ON gm.user_id = u.id AND u.is_test=0 
    WHERE g.is_active = 1 
    GROUP BY g.id 
    ORDER BY total_points DESC, g.id ASC 
    LIMIT 10
");
$stmtClans->execute();
$resultClans = $stmtClans->get_result();
$topClans = [];
while ($row = $resultClans->fetch_assoc()) {
    $topClans[] = $row;
}
$stmtClans->close();

require_once dirname(__DIR__, 2).'/php/includes/characters.php';
require_once dirname(__DIR__, 2).'/php/includes/ranks.php';
require_once dirname(__DIR__, 2).'/php/includes/auth.php';
$rankingPreview=auth_is_admin($conn)&&!empty($_SESSION['ranking_preview']);
if($rankingPreview){require_once dirname(__DIR__, 2).'/php/includes/ranking_preview.php';$topPlayers=ranking_preview_players();}
function hall_escape($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function hall_number($v){return number_format((int)$v,0,',','.');}
require_once dirname(__DIR__, 2).'/php/includes/discipline.php';
$rules=ds_rules($conn);
function hall_debt(int $balance):string{
 global $rules;
 return ds_debt($balance,$rules)?'<span class="ds-label">Deudor · '.hall_number($balance).' pts</span>':'';
}
$gp=gp_summary($conn,(int)$userId);$myPoints=(int)$userData['points'];$myRank=realm_rank($myPoints);$next=$myRank['next'];
$q=$conn->prepare('SELECT COUNT(*)+1 position FROM users WHERE is_test=0 AND (points>? OR (points=? AND id<?))');$q->bind_param('iii',$myPoints,$myPoints,$userId);$q->execute();$myPosition=(int)$q->get_result()->fetch_assoc()['position'];$q->close();
function hall_player(array $p,bool $clans):array {
 $rank=$clans?realm_clan_rank((int)$p['total_points']):realm_rank((int)$p['points']);
 return ['debt'=>$clans?'':hall_debt((int)$p['points']),'name'=>$clans?$p['name']:$p['username'],'art'=>$clans?'imgs/mobile/clans/shield-'.max(1,min(6,(int)$p['shield_id'])).'-v1.webp':character_asset($p['avatar'],'portrait'),'score'=>(int)($clans?$p['total_points']:$p['points']),'rank'=>$rank,'body'=>$clans?null:character_asset($p['avatar'],'still'),'href'=>($clans||!empty($p['preview']))?null:'perfil?player_id='.rawurlencode($p['player_id']),'detail'=>$clans?$p['member_count'].' miembros':''];
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#153d53"><title>Salón de la Fama · Camino al Reino</title><link rel="icon" href="imgs/icono.jpg"><link rel="stylesheet" href="css/game-ui.css"><link rel="stylesheet" href="css/kingdom-mobile.css?v=9"><link rel="stylesheet" href="css/realm-cartoon.css?v=14"><link rel="stylesheet" href="css/ranking-hall.css?v=2"><script src="js/ranking-hall.js?v=2" defer></script><script src="js/audio.js?v=11"></script></head>
<body class="kingdom-page kingdom-ranking game-shared-page hall-page">
<?php $gameHudActive='ranking';include dirname(__DIR__, 2).'/includes/game_hud.php'; ?>
<main class="hall-world" id="hall-main">
<header class="hall-heading"><small>HUELLAS QUE INSPIRAN</small><h1>Salón de la Fama</h1><p>Cada paso cuenta. Cada historia inspira.</p></header>
<?php if($rankingPreview): ?><p class="hall-demo-note">VISTA DE PRUEBA · 15 jugadores ficticios<br><small>Solo tú ves esta lista. Desactívala en Ajustes.</small></p><?php endif; ?>
<div class="hall-tabs" role="tablist" aria-label="Clasificación"><button id="tab-players" role="tab" aria-selected="true" aria-controls="hall-players" data-board="players"><img src="imgs/mobile/icons/profile-v1.webp" alt="">Jugadores</button><button id="tab-clans" role="tab" aria-selected="false" aria-controls="hall-clans" data-board="clans" tabindex="-1"><img src="imgs/mobile/icons/clan-v1.webp" alt="">Clanes</button></div>
<?php foreach(['players'=>$topPlayers,'clans'=>$topClans] as $board=>$entries):$clans=$board==='clans'; ?>
<section id="hall-<?= $board ?>" class="hall-board" role="tabpanel" aria-labelledby="tab-<?= $board ?>" <?= $clans?'hidden':'' ?>>
<div class="hall-podium" aria-label="Los tres primeros">
<?php foreach([1,0,2] as $i):if(!isset($entries[$i]))continue;$p=hall_player($entries[$i],$clans); ?>
<article class="hall-winner <?= $p['debt']?'ds-debt '.$rules['appearance']:'' ?> place-<?= $i+1 ?><?= !$clans?' has-body':'' ?>">
<?php if($i===0): ?><img class="hall-crown" src="imgs/mobile/icons/crown-v1.webp" alt="Primer puesto"><?php endif; ?>
<<?= $p['href']?'a href="'.hall_escape($p['href']).'"':'div' ?> class="hall-winner-person" data-mini="1" data-look="<?= $clans||!empty($entries[$i]['preview'])?'':hall_escape($entries[$i]['player_id']) ?>"><img class="<?= $clans?'hall-portrait':'hall-body' ?>" src="<?= hall_escape($clans?$p['art']:$p['body']) ?>" alt="" width="90" height="124"><strong><?= hall_escape($p['name']) ?></strong></<?= $p['href']?'a':'div' ?>>
<div class="hall-step"><span class="hall-place"><?= $i+1 ?></span><strong><?= hall_number($p['score']) ?><small>pts</small></strong><img src="<?= $p['rank']['asset'] ?>" alt="<?= hall_escape($p['rank']['name']) ?>" width="48" height="48"></div>
</article><?php endforeach; ?>
<?php if(!$entries): ?><div class="hall-empty"><img src="imgs/mobile/icons/clan-v1.webp" alt=""><h2>Una historia por comenzar</h2><p>Los clanes activos aparecerán aquí con los puntos de sus miembros.</p><a href="clanes">Explorar clanes →</a></div><?php endif; ?>
</div>
<div class="hall-list-heading"><div><small>CLASIFICACIÓN GLOBAL</small><h2><?= $clans?'Comunidades del Reino':'Peregrinos destacados' ?></h2></div><button class="hall-guide-trigger" data-guide="<?= $board ?>" aria-haspopup="dialog">Ver rangos</button></div>
<p class="hall-rule"><?= $clans?'Suma de puntos de los miembros · Clanes activos':'Puntos actuales · Mayor puntuación primero' ?></p>
<ol class="hall-list" start="4">
<?php foreach(array_slice($entries,3) as $i=>$entry):$p=hall_player($entry,$clans);$mine=!$clans&&(int)$entry['id']===(int)$userId; ?>
<li class="hall-row <?= $p['debt']?'ds-debt '.$rules['appearance']:'' ?><?= $mine?' is-you':'' ?>"><span class="hall-row-place"><?= $i+4 ?></span><img class="hall-row-avatar" data-look="<?= $clans||!empty($entry['preview'])?'':hall_escape($entry['player_id']) ?>" src="<?= hall_escape($p['art']) ?>" alt="" width="46" height="46" loading="lazy"><div class="hall-row-name"><?php if($p['href']): ?><a href="<?= hall_escape($p['href']) ?>"><?= hall_escape($p['name']) ?></a><?php else: ?><strong><?= hall_escape($p['name']) ?></strong><?php endif; ?><?php if($clans): ?><small><?= $p['detail'] ?> · <?= hall_escape($p['rank']['name']) ?></small><?php elseif($mine): ?><small>Tú</small><?php endif; ?></div><div class="hall-row-score"><strong><?= hall_number($p['score']) ?></strong><small>pts</small></div><img class="hall-row-rank" src="<?= $p['rank']['asset'] ?>" alt="<?= hall_escape($p['rank']['name']) ?>" width="36" height="36" loading="lazy"></li>
<?php endforeach; ?></ol>
<?php if(count($entries)>0&&count($entries)<=3): ?><p class="hall-rule">Estas son todas las <?= $clans?'comunidades':'historias' ?> del ranking por ahora.</p><?php endif; ?>
</section><?php endforeach; ?>
<section class="hall-personal" aria-labelledby="my-rank-title"><img src="<?= $myRank['asset'] ?>" alt="" width="72" height="72"><div><small><?= $rankingPreview?'TU POSICIÓN REAL':'MI POSICIÓN' ?></small><h2 id="my-rank-title"><?= !empty($userData['is_test'])?'Prueba':'#'.hall_number($myPosition) ?> <span>· <?= hall_escape($myRank['name']) ?></span></h2><strong><?= hall_number($myPoints) ?> pts</strong></div><a href="perfil" aria-label="Ver mi perfil">Mi perfil ›</a><div class="hall-personal-progress"><p>Mejor rango · <?= hall_escape($gp['best']??realm_rank(max(0,$myPoints))["name"]) ?> · Récord <?=hall_number(max($myPoints,$gp['record']))?> pts</p><div><span><?= $next?'Camino a '.hall_escape($next['name']):'¡La cima del camino!' ?></span><strong><?= $next?hall_number(max(0,$next['min']-$myPoints)).' pts restantes':'Rango máximo' ?></strong></div><progress value="<?= $next?max(0,$myPoints-$myRank['min']):1 ?>" max="<?= $next?max(1,$next['min']-$myRank['min']):1 ?>" aria-label="Progreso hacia el siguiente rango"></progress></div></section>
<p class="hall-footer"><?= $rankingPreview?'Vista de prueba · 15 jugadores ficticios.':'Top 10 · Se actualiza al entrar al salón.' ?></p>
</main>
<dialog id="hall-guide" class="hall-guide" aria-labelledby="hall-guide-title"><button type="button" class="hall-guide-close" aria-label="Cerrar rangos">×</button><img class="hall-guide-art" src="imgs/mobile/icons/ranking-v1.webp" alt=""><small>UN CAMINO DE CRECIMIENTO</small><h2 id="hall-guide-title">Los rangos del Reino</h2><p>Tu rango refleja lo que has recorrido.</p><?php foreach(['players'=>array_merge([['name'=>'Deudor','min'=>-1,'asset'=>'imgs/mobile/ranking/debtor-v1.webp']],realm_ranks()),'clans'=>realm_clan_ranks()] as $type=>$ranks): ?><div class="hall-ranks" data-ranks="<?= $type ?>"><?php foreach($ranks as $r): ?><div><img src="<?= $r['asset'] ?>" alt="" width="66" height="66" loading="lazy"><strong><?= hall_escape($r['name']) ?></strong><small><?= $r['name']==='Deudor'?'Menos de 0 pts':hall_number($r['min']).'+ '.'pts' ?></small></div><?php endforeach; ?></div><?php endforeach; ?><p class="hall-guide-note">Los jugadores compiten por puntos. Los clanes suman los puntos de sus miembros. Los empates mantienen primero el registro más antiguo.</p></dialog>
</body></html>

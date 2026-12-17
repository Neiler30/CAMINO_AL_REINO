<?php
session_start();
if(!isset($_SESSION['user_id'])){header('Location: ./');exit;}
require_once dirname(__DIR__, 2).'/php/includes/db.php';
require_once dirname(__DIR__, 2).'/php/includes/profile_view.php';
header('Cache-Control: no-store, private');identity_csrf();
$targetUserId=isset($_GET['player_id'])?identity_internal_id($conn,$_GET['player_id']):(isset($_GET['user_id'])?0:(int)$_SESSION['user_id']);
$profile=$targetUserId?profile_read($conn,$targetUserId):null;
if(!$profile){http_response_code(404);exit('<!doctype html><html lang="es"><meta charset="utf-8"><title>Jugador no encontrado</title><p>No encontramos ese jugador.</p><a href="comunidad">Volver a la comunidad</a></html>');}
$isOwnProfile=$targetUserId===(int)$_SESSION['user_id'];$userAvatar=$profile['avatar'];$profilePlayerId=$profile['player_id'];$userNameRaw=$profile['username'];
$availableAvatars=array_column(character_catalog(),'name','id');
$rewards=$profile['rewards'];$next=$profile['next_rank'];$remaining=$next?max(0,$next[1]-$profile['points']):0;
$friendState='none';$requestId=null;
if(!$isOwnProfile){$q=$conn->prepare("SELECT id,requester_id,receiver_id,status FROM friends WHERE ((requester_id=? AND receiver_id=?) OR (requester_id=? AND receiver_id=?)) AND status IN ('pendiente','aceptada') ORDER BY id DESC LIMIT 1");$me=(int)$_SESSION['user_id'];$q->bind_param('iiii',$me,$targetUserId,$targetUserId,$me);$q->execute();$friend=$q->get_result()->fetch_assoc();$q->close();if($friend){$requestId=(int)$friend['id'];$friendState=$friend['status']==='aceptada'?'friends':((int)$friend['requester_id']===$me?'sent':'received');}}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#145c96">
<title><?= profile_escape($profile['username']) ?> · Camino al Reino</title><link rel="icon" href="imgs/icono.jpg">
<link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/game-ui.css"><link rel="stylesheet" href="css/kingdom-mobile.css?v=9"><link rel="stylesheet" href="css/realm-cartoon.css?v=14"><link rel="stylesheet" href="css/character-select.css?v=6"><link rel="stylesheet" href="css/companions.css?v=2"><script defer src="js/characters/reveal.js?v=2"></script><link rel="preload" as="image" href="<?= profile_escape(character_asset($userAvatar)) ?>"><link rel="stylesheet" href="css/player-identity.css?v=1"><link rel="stylesheet" href="css/profile-mobile.css?v=3">
<style><?= user_badge_render_styles() ?></style>
<script src="js/audio.js?v=11"></script>
<?php if($isOwnProfile): ?>
<meta name="story-token" content="<?=identity_csrf()?>"><link rel="stylesheet" href="css/vault.css?v=4">
<script defer src="js/vault-scene.js?v=4"></script><script defer src="js/vault.js?v=4"></script>
<?php endif; ?>
</head>
<body class="kingdom-page kingdom-profile game-shared-page profile-world">
<div class="game-container">
<?php $gameHudActive='profile';include dirname(__DIR__, 2).'/includes/game_hud.php'; ?>
<main class="central-scene profile-world-scroll">
<?php if(!$isOwnProfile): ?><nav class="profile-context"><a href="comunidad" aria-label="Volver a la comunidad">‹</a><span>COMPAÑERO DEL REINO</span></nav><?php endif; ?>
<?php $wtProfile=$isOwnProfile?$wtSelf:(wt_looks($conn,[$profilePlayerId])[$profilePlayerId]??[]); ?>
<section class="profile-hero" <?=empty($wtProfile['backdrop'])?'':'style="--profile-bg:url('.profile_escape($wtProfile['backdrop']).')"'?> aria-label="Personaje e identidad del jugador">
    <div class="profile-top-row">
        <div class="character-stage profile-character-stage">
            <div class="character-shadow" aria-hidden="true"></div>
            <div class="idle-character" id="profile-character"><img src="<?= profile_escape(character_asset($userAvatar)) ?>" alt="<?= profile_escape($availableAvatars[$userAvatar]) ?>" width="320" height="440"><canvas width="320" height="440" hidden aria-hidden="true"></canvas></div>
            <div class="profile-character-caption"><span>COMPAÑERO DE AVENTURA</span><strong id="profile-character-name"><?= profile_escape($availableAvatars[$userAvatar]) ?></strong></div>
            <?php if($isOwnProfile): ?><button type="button" class="character-change" onclick="openAvatarModal()">Cambiar <span aria-hidden="true">›</span></button><?php endif; ?>
        </div>
        <div class="profile-identity-stage">
            <span class="profile-player-kicker"><?= $isOwnProfile?'TU AVENTURA':'SU AVENTURA' ?></span>
            <h1 class="profile-player-name"><?= user_badge_render_name($profile['username'],!empty($profile['is_admin']),['compact'=>true]) ?></h1>
            <span class="profile-level">Campaña <?= $profile['level'] ?> <span>· <?= profile_escape($profile['book']) ?></span></span>
            <?php if($profile['title']): ?><p class="profile-equipped-title"><?= profile_escape($profile['title']) ?></p><?php endif; ?>
            <div class="profile-identity"><button type="button" id="copy-player-id" data-player-id="<?= $profilePlayerId ?>" aria-label="Copiar ID de jugador <?= $profilePlayerId ?>"><span>ID</span><b><?= $profilePlayerId ?></b><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="12" height="13" rx="2"/><path d="M15 8V3H3v13h5"/></svg></button><?php if($isOwnProfile): ?><button type="button" class="rename-player" id="rename-player">Editar nombre</button><?php endif; ?></div>
            <?php if(!empty($wtProfile['frame'])): ?><div class="wt-profile-frame"><img src="<?=profile_escape(character_asset($profile['avatar'],'portrait'))?>" alt=""><img src="<?=profile_escape($wtProfile['frame'])?>" alt="Marco equipado"></div><?php endif; ?>
            <div class="profile-rank"><img src="<?= profile_escape($profile['rank_asset']) ?>" alt="" width="54" height="54"><div><small>RANGO ACTUAL</small><strong><?= profile_escape($profile['rank']) ?></strong></div></div>
            <dl class="profile-stats">
            <?php foreach([['xp','Experiencia','xp-ui.webp'],['sabiduria','Sabiduría','sabiduria-ui.webp'],['points','Puntos','puntos-ui.webp']] as [$key,$label,$asset]): ?><div><dt><img src="imgs/<?= $asset ?>" alt="" width="34" height="34"><span><?= $label ?></span></dt><dd><?= number_format($profile[$key],0,',','.') ?></dd></div><?php endforeach; ?>
            <div><dt><img src="imgs/mobile/icons/ranking-v1.webp" alt="" width="34" height="34"><span>Clasificación</span></dt><dd><?= !empty($profile['is_test'])?'Prueba':'#'.number_format($profile['position'],0,',','.') ?></dd></div>
            </dl>
        </div>
    </div>
    <?php if($profile['points']<0): ?>
    <div class="gp-debt"><?= $isOwnProfile?'Gana '.number_format(-$profile['points'],0,',','.').($profile['points']===-1?' punto':' puntos').' para salir de Deudor y volver a '.profile_escape($next[0]).'.':'Deudor' ?></div>
    <?php else: ?><div class="profile-rank-progress"><div><span><?= $next?'Camino a '.profile_escape($next[0]):'Rango máximo' ?></span><strong><?= $next?number_format($remaining,0,',','.').' pts restantes':'¡Has alcanzado el rango más alto!' ?></strong></div><progress value="<?= $next?max(0,$profile['points']-$profile['rank_start']):1 ?>" max="<?= $next?max(1,$next[1]-$profile['rank_start']):1 ?>" aria-label="Progreso de rango"></progress></div><?php endif; ?>
</section>
<div class="profile-content">
    <?php if($isOwnProfile):
      $gx=$profile['experience'];
      $paid=$conn->prepare("SELECT code FROM growth_marks WHERE user_id=? AND code LIKE 'pass-%' AND claimed IS NOT NULL");
      $paid->bind_param('i',$targetUserId);$paid->execute();
      $received=array_column($paid->get_result()->fetch_all(MYSQLI_ASSOC),'code');$paid->close();
      $pendingPass=0;
      foreach($gx['steps'] as $index=>$threshold)if($gx['xp']>=$threshold&&!in_array('pass-'.$index,$received,true))$pendingPass++;
    ?>
    <a href="premios#experience" class="gp-experience">
      <img src="imgs/xp-ui.webp" alt="" width="42"><div><b>Pase del Reino</b> · <?= number_format($gx['xp'],0,',','.') ?> XP
      <?php if($gx['next']): ?><progress aria-label="Avance hacia la próxima meta de XP" value="<?= $gx['xp'] ?>" max="<?= $gx['next'] ?>"></progress>
      <small>Faltan <?= number_format($gx['next']-$gx['xp'],0,',','.') ?> XP para la próxima meta</small><?php else: ?><small>¡Todas las metas alcanzadas!</small><?php endif; ?><?php if($pendingPass): ?><small class="gp-ready-count"><?= $pendingPass===1?'1 premio listo para reclamar':$pendingPass.' premios listos para reclamar' ?></small><?php endif; ?></div>›
    </a>
    <div class="gp-links"><a href="premios#treasures">Tesoros de Sabiduría</a><a href="premios#rewards">Mis premios</a></div>
    <?php
    $wtBenefits=st_rows($conn,"SELECT item_key FROM achievement_inventory WHERE user_id=? AND kind='benefit'",[$targetUserId]);
    if($wtBenefits):
      $wtItems=wt_rules($conn)['items']; ?>
      <details class="wt-benefits"><summary>Beneficios permanentes · <?=count($wtBenefits)?></summary>
      <?php foreach($wtBenefits as $piece): $perk=$wtItems[$piece['item_key']]??null;if(!$perk)continue; ?>
        <p><?=profile_escape($perk['name'])?> · XP ×<?=profile_escape((string)$perk['factor'])?></p>
      <?php endforeach; ?>Se aplica el mayor multiplicador de campaña.</details>
    <?php endif; ?>
    <div class="gp-links"><a href="#look">Mi apariencia</a><a href="premios#bag">Inventario</a></div>
    <nav class="profile-social-links" aria-label="Tu comunidad">
        <a href="comunidad"><img src="imgs/mobile/clans/invite-v1.webp" alt="" width="58" height="58"><span><strong>Amigos</strong><small><?= $profile['friends'] ?> compañeros<?= $profile['requests']?' · '.$profile['requests'].' solicitudes':'' ?></small></span><b aria-hidden="true">›</b></a>
        <a href="clanes"><img src="<?= $profile['clan']?'imgs/mobile/clans/shield-'.max(1,min(6,(int)$profile['clan']['shield_id'])).'-v1.webp':'imgs/mobile/icons/clan-v1.webp' ?>" alt="" width="58" height="58"><span><strong><?= $profile['clan']?profile_escape($profile['clan']['name']):'Tu clan' ?></strong><small><?= $profile['clan']?'Tu comunidad':'Encuentra tu equipo' ?></small></span><b aria-hidden="true">›</b></a>
    </nav>
    <?php else: ?>
    <section class="profile-social-visitor"><img src="imgs/mobile/clans/invite-v1.webp" alt="" width="56" height="56"><div><strong><?= $friendState==='friends'?'Compañeros de aventura':'Comparte el camino' ?></strong><small><?= $profile['clan']?profile_escape($profile['clan']['name']):'Una historia para compartir' ?></small></div><button type="button" id="profile-friend-action" data-state="<?= $friendState ?>" data-player-id="<?= $profilePlayerId ?>" data-request-id="<?= $requestId??'' ?>" <?= in_array($friendState,['friends','sent'])?'disabled':'' ?>><?= ['none'=>'Agregar','friends'=>'Amigos','sent'=>'Enviada','received'=>'Aceptar'][$friendState] ?></button></section>
    <?php endif; ?>
    <section class="profile-collection" aria-labelledby="profile-collection-title">
        <header><div><small>HISTORIAS QUE DEJAN HUELLA</small><h2 id="profile-collection-title"><?= $isOwnProfile?'Tu vitrina':'Sus logros' ?></h2></div><span class="profile-earned-count"><?= count($rewards) ?><small>conseguidos</small></span></header>
        <div class="profile-trophy-shelf">
        <?php for($i=0;$i<3;$i++):$reward=$profile['featured'][$i]??null; ?>
            <?php if($reward): ?><button type="button" class="profile-trophy" data-collection-open aria-label="Ver <?= profile_escape($reward['name']) ?>"><img src="<?= profile_reward_art($reward) ?>" alt="" width="70" height="70"><strong><?= profile_escape($reward['name']) ?></strong><small>Conseguido</small></button>
            <?php else: ?><div class="profile-trophy is-empty" aria-label="Espacio para un futuro logro"><img src="imgs/mobile/icons/ranking-v1.webp" alt="" width="70" height="70"><span class="profile-lock" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span><small>Por descubrir</small></div><?php endif; ?>
        <?php endfor; ?>
        </div>
        <?php if(!$rewards): ?><div class="profile-first-achievement"><strong><?= $isOwnProfile?'Aquí empieza tu colección':'Una aventura que comienza' ?></strong><p><?= $isOwnProfile?'Avanza en el Camino y consulta las metas en Premios para conseguir tu primer logro.':'Sus logros aparecerán aquí cuando los consiga.' ?></p></div><?php endif; ?>
        <div class="profile-collection-footer"><?php if($isOwnProfile): ?><a href="premios#showcase"><?= $rewards?'Explorar mi colección':'Descubrir las metas' ?><span aria-hidden="true">›</span></a><?php elseif($rewards): ?><button type="button" data-collection-open>Ver su colección <span aria-hidden="true">›</span></button><?php else: ?><span>Todo gran viaje empieza con un primer paso.</span><?php endif; ?></div>
    </section>
    <p class="profile-since">En el Camino desde <?= date('m/Y',strtotime($profile['created_at'])) ?></p>
</div>
</main>
</div>
<?php include dirname(__DIR__, 2).'/includes/profile-character-selector.php';include dirname(__DIR__, 2).'/includes/profile-name-dialog.php'; ?>
<dialog class="identity-sheet profile-collection-dialog" id="profile-collection-dialog" aria-labelledby="profile-all-rewards"><div class="identity-handle" aria-hidden="true"></div><button class="identity-close" type="button" aria-label="Cerrar colección">×</button><img src="imgs/mobile/icons/ranking-v1.webp" alt="" width="84" height="84"><small>LOGROS CONSEGUIDOS</small><h2 id="profile-all-rewards">Una historia de conquistas</h2><div class="profile-all-rewards"><?php foreach($rewards as $reward): ?><article><img src="<?= profile_reward_art($reward) ?>" alt="" width="48" height="48" loading="lazy"><div><strong><?= profile_escape($reward['name']) ?></strong><p><?= profile_escape($reward['description']) ?></p><small>Conseguido · <?= $reward['claimed_at']?date('d/m/Y',strtotime($reward['claimed_at'])):'En tu colección' ?></small></div></article><?php endforeach; ?></div></dialog>
<script src="js/player-identity.js?v=2" defer></script><script src="js/profile-mobile.js?v=1" defer></script>
<?php if($isOwnProfile): ?><dialog id="wt-look" aria-label="Mi apariencia"><div id="wt-look-body"></div></dialog><?php endif; ?>
</body></html>

<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ./');
    exit();
}

require_once 'php/includes/db.php';
require_once 'php/includes/social_helpers.php';
require_once 'php/includes/user_badge.php';

$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT username, level, avatar FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$userAvatar = $user['avatar'] ?? 'peregrino';
$isAdminUser = user_badge_is_admin($conn, (int)$userId);
$displayUserName = user_badge_render_name((string)$user['username'], $isAdminUser, ['glow' => true]);
$stmt->close();

$userGroupId = get_user_group($conn, $userId);
$userInGroup = $userGroupId !== null;

// Obtener si el usuario es líder del clan
$isLeader = false;
if ($userInGroup) {
    $leaderStmt = $conn->prepare("SELECT role FROM group_members WHERE user_id = ? AND group_id = ?");
    $leaderStmt->bind_param("ii", $userId, $userGroupId);
    $leaderStmt->execute();
    $leaderResult = $leaderStmt->get_result();
    $leaderData = $leaderResult->fetch_assoc();
    $isLeader = $leaderData && $leaderData['role'] === 'líder';
    $leaderStmt->close();
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#145c96">
<title>Mi clan · Camino al Reino</title>
<link rel="icon" href="imgs/icono.jpg">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/game-ui.css">
<link rel="stylesheet" href="css/kingdom-mobile.css?v=9">
<link rel="stylesheet" href="css/realm-cartoon.css?v=14">
<link rel="stylesheet" href="css/clans-mobile.css?v=2">
<script src="js/audio.js?v=11"></script>
</head>
<body class="kingdom-page kingdom-clans game-shared-page">
<div class="game-container">
<?php $gameHudActive = 'home'; include dirname(__DIR__, 2) . '/includes/game_hud.php'; ?>
<main class="central-scene clan-scene" id="clan-main">
  <section class="clan-camp" aria-labelledby="clan-title">
    <div class="clan-camp-top"><a href="inicio" aria-label="Volver a inicio">‹</a><span>JUNTOS EN EL CAMINO</span><button type="button" data-action="help" aria-label="Acerca de los clanes">?</button></div>
    <button type="button" class="clan-standard" id="clan-standard" aria-label="Ver escudo del clan"><img id="clan-emblem" src="imgs/mobile/icons/clan-v1.webp" alt="" width="126" height="134"><span id="clan-emblem-hint" hidden>Cambiar escudo</span></button>
    <div class="clan-camp-copy"><span id="clan-kicker">TU AVENTURA, EN COMPAÑÍA</span><h1 id="clan-title"><?php echo $userInGroup ? 'Tu clan' : 'Encuentra tu clan'; ?></h1><p id="clan-description">Un mismo propósito. Un camino compartido.</p></div>
  </section>
  <div class="clan-content">
    <div class="clan-menu" id="clan-menu"></div>
    <div id="clan-status" class="clan-status" role="status">Preparando el campamento…</div>
    <section id="clan-discover" hidden aria-labelledby="discover-title">
      <div class="clan-section-heading"><h2 id="discover-title">Clanes para ti</h2><span id="clan-count"></span></div>
      <label class="clan-search"><img src="imgs/mobile/clans/discover-v1.webp" alt=""><input type="search" id="clan-search" placeholder="Busca tu clan por nombre" aria-label="Buscar clan por nombre" maxlength="100"></label>
      <div id="clan-invitations"></div>
      <div class="clan-list" id="clan-list"></div>
    </section>
    <section id="clan-roster" hidden aria-labelledby="roster-title">
      <div class="clan-rank"><img src="imgs/mobile/icons/ranking-v1.webp" alt="" width="52" height="52"><div><small>RANGO DEL CLAN</small><strong id="clan-rank-name"></strong><span id="clan-rank-next"></span></div><strong id="clan-total-points"></strong><progress id="clan-rank-progress" max="100" value="0" aria-label="Avance al próximo rango"></progress></div>
      <div class="clan-tabs" role="tablist" aria-label="Compañeros del clan"><button type="button" id="tab-members" role="tab" aria-selected="true" aria-controls="members-panel">Compañeros <span id="members-count"></span></button><button type="button" id="tab-requests" role="tab" aria-selected="false" aria-controls="requests-panel" tabindex="-1" hidden>Solicitudes <span id="requests-count"></span></button></div>
      <div id="members-panel" role="tabpanel" aria-labelledby="tab-members"><h2 class="clan-sr-only" id="roster-title">Miembros del clan</h2><div id="clan-members" class="clan-list"></div></div>
      <div id="requests-panel" role="tabpanel" aria-labelledby="tab-requests" hidden><div id="clan-requests" class="clan-list"></div></div>
      <button type="button" class="clan-leave" data-action="leave">Salir de este clan</button>
    </section>
  </div>
</main>
</div>
<dialog class="clan-sheet" id="clan-sheet" aria-labelledby="clan-sheet-title"><div class="clan-sheet-handle" aria-hidden="true"></div><header><div><small>CAMINO AL REINO</small><h2 id="clan-sheet-title"></h2></div><button type="button" class="clan-close" aria-label="Cerrar panel">×</button></header><div id="clan-sheet-body"></div><p id="clan-sheet-error" role="alert"></p></dialog>
<script id="clan-player" type="application/json"><?php echo json_encode(['playerId'=>identity_public_id($conn,(int)$userId),'groupId'=>$userGroupId ? (int)$userGroupId : null],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?></script>
<script src="js/clans.js?v=6" defer></script>
</body>
</html>

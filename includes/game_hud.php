<?php
$gameHudActive = $gameHudActive ?? 'home';
$gameHudPrefix = $gameHudBasePath ?? '';
require_once __DIR__ . '/../php/includes/auth.php';
require_once __DIR__ . '/../php/includes/characters.php';
require_once __DIR__.'/../php/includes/achievements.php';
require_once __DIR__.'/../php/includes/vault_look.php';
$wtSelf=isset($conn,$_SESSION['user_id'])?array_values(wt_looks($conn,[(int)$_SESSION['user_id']],true))[0]??[]:[];

if(empty($campaignPreview)&&!empty($_SESSION['user_id'])&&isset($conn)){ach_visit($conn,(int)$_SESSION['user_id']);}
$gameHudIsAdmin = isset($conn) && $conn instanceof mysqli && auth_is_admin($conn);
$gameHudUser = [
    'username' => (string)($userName ?? $userNameRaw ?? $_SESSION['username'] ?? 'Peregrino'),
    'level' => (int)($userLevel ?? 1),
    'avatar' => (string)($userAvatar ?? 'peregrino')
];
if (!empty($_SESSION['user_id']) && isset($conn) && $conn instanceof mysqli && ((!isset($userLevel) || !isset($userAvatar) || (!isset($userName) && !isset($userNameRaw))) || (isset($isOwnProfile) && !$isOwnProfile))) {
    $gameHudQuery = $conn->prepare('SELECT username, level, avatar FROM users WHERE id = ? LIMIT 1');
    if ($gameHudQuery) {
        $gameHudQuery->bind_param('i', $_SESSION['user_id']);
        if ($gameHudQuery->execute()) {
            $gameHudResult = $gameHudQuery->get_result();
            if ($gameHudResult && ($gameHudRow = $gameHudResult->fetch_assoc())) {
                $gameHudUser['username'] = (string)($gameHudRow['username'] ?? $gameHudUser['username']);
                $gameHudUser['level'] = (int)($gameHudRow['level'] ?? $gameHudUser['level']);
                $gameHudUser['avatar'] = (string)($gameHudRow['avatar'] ?? 'peregrino');
            }
        }
        $gameHudQuery->close();
    }
}
$gameHudUser['avatar'] = preg_match('/^[a-zA-Z0-9_-]+$/', $gameHudUser['avatar']) ? $gameHudUser['avatar'] : 'peregrino';
$gameHudNameSafe = htmlspecialchars($gameHudUser['username'], ENT_QUOTES, 'UTF-8');
$gameHudAvatarSafe = htmlspecialchars($gameHudUser['avatar'], ENT_QUOTES, 'UTF-8');
$gameHudActive = in_array($gameHudActive, ['camino', 'profile', 'home', 'ranking', 'rewards'], true) ? $gameHudActive : 'home';
?>
<?php include_once __DIR__ . '/mobile-icons.php'; ?>
<link rel="stylesheet" href="<?= $gameHudPrefix ?>css/vault-look.css?v=9">
<script src="<?= $gameHudPrefix ?>js/vault-look.js?v=8" data-look-self="<?=htmlspecialchars(json_encode($wtSelf),ENT_QUOTES,'UTF-8')?>" data-base="<?= $gameHudPrefix ?>" data-token="<?=identity_csrf()?>" defer></script>
<header class="game-shared-top" aria-label="Barra del juego" data-base-path="<?= htmlspecialchars($gameHudPrefix, ENT_QUOTES, 'UTF-8') ?>">
    <a class="game-hud-player" href="<?= $gameHudPrefix ?>perfil" aria-label="Perfil de <?= $gameHudNameSafe ?>, nivel <?= (int)$gameHudUser['level'] ?>">
        <img src="<?= htmlspecialchars($gameHudPrefix.character_asset($gameHudUser['avatar'],'portrait'),ENT_QUOTES,'UTF-8') ?>" alt="" width="42" height="42" onerror="this.src='<?= $gameHudPrefix ?>imgs/personajes/perfil_peregrino.png'">
        <span><strong><?= $gameHudNameSafe ?></strong><small class="wt-level">Nivel <?= (int)$gameHudUser['level'] ?></small></span>
    </a>
    <a class="game-hud-brand" href="<?= $gameHudPrefix ?>inicio" aria-label="Inicio de Camino al Reino"><img src="<?= $gameHudPrefix ?>imgs/icono-ui.webp" alt="Camino al Reino"></a>
    <div class="game-hud-actions">
        <button type="button" class="game-hud-action" data-ui-sound="notification" onclick="openGameNotifications()" aria-label="Notificaciones">
            <svg class="ui-icon" aria-hidden="true"><use href="#ui-bell"></use></svg><span id="gameHudNotifBadge" class="game-hud-badge" hidden>0</span>
        </button>
        <?php include __DIR__.'/game-settings-button.php'; ?>
    </div>
</header>

<nav class="game-shared-bottom" aria-label="Navegación principal">
    <?php
    $gameHudLinks = [
        'camino' => ['camino', 'hud_camino-ui.webp', 'Camino'],
        'profile' => ['perfil', 'hud_perfil-ui.webp', 'Perfil'],
        'home' => ['inicio', 'icono-ui.webp', 'Inicio'],
        'ranking' => ['ranking', 'hud_ranking-ui.webp', 'Ranking'],
        'rewards' => ['premios', 'hud_premios-ui.webp', 'Premios']
    ];
    foreach ($gameHudLinks as $key => [$href, $asset, $label]):
        $activeClass = $gameHudActive === $key ? ' is-active' : '';
    ?>
        <a data-gp-mark="<?= $key ?>" class="game-hud-nav-item<?= $activeClass ?><?= $key === 'home' ? ' is-home' : '' ?>" href="<?= $gameHudPrefix . $href ?>" aria-label="<?= $label ?>"<?= $gameHudActive === $key ? ' aria-current="page"' : '' ?>>
            <img class="realm-nav-art" src="<?= $gameHudPrefix ?>imgs/mobile/icons/<?= ['camino'=>'path','profile'=>'profile','home'=>'home-logo','ranking'=>'ranking','rewards'=>'gift'][$key] ?>-v1.webp" width="56" height="56" alt=""><span><?= $label ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php include __DIR__.'/game-settings-panel.php'; ?>

<div class="game-hud-overlay" id="gameHudNotifications" aria-hidden="true" onclick="if(event.target===this) closeGameHudPanel('gameHudNotifications')">
    <section class="game-hud-panel" role="dialog" aria-modal="true" aria-labelledby="gameHudNotificationsTitle">
        <button class="game-hud-close" type="button" aria-label="Cerrar" onclick="closeGameHudPanel('gameHudNotifications')">×</button>
        <div class="game-hud-kicker">AVISOS DEL REINO</div><h2 id="gameHudNotificationsTitle">Notificaciones</h2>
        <div class="game-hud-notification-list" id="gameHudNotificationList"><p class="game-hud-empty">Cargando mensajes del reino…</p></div>
    </section>
</div>
<link rel="stylesheet" href="<?= $gameHudPrefix ?>css/game-dialog.css?v=1">
<link rel="stylesheet" href="<?= $gameHudPrefix ?>css/admin-entry.css?v=2">
<link rel="stylesheet" href="<?= $gameHudPrefix ?>css/player-identity.css?v=1">
<link rel="stylesheet" href="<?= $gameHudPrefix ?>css/discipline.css?v=2">
<script src="<?= $gameHudPrefix ?>js/discipline.js?v=2" defer></script>
<script src="<?= $gameHudPrefix ?>js/game-dialog.js?v=4" defer></script>
<script src="<?= $gameHudPrefix ?>js/game-hud.js?v=22" defer></script>
<link rel="stylesheet" href="<?= $gameHudPrefix ?>css/progression.css?v=7">
<?php if(empty($campaignPreview)&&!empty($_SESSION['user_id'])): ?>
<?php if(empty($isDemoMode)&&empty($_SESSION['campaign_test_user'])) include __DIR__.'/guide-hud.php'; ?>
<link rel="stylesheet" href="<?= $gameHudPrefix ?>css/reward-show.css?v=9">
<script src="<?= $gameHudPrefix ?>js/reward-show.js?v=9" data-player="<?= (int)$_SESSION['user_id'] ?>" data-token="<?= identity_csrf() ?>" defer></script>
<script src="<?= $gameHudPrefix ?>js/progression.js?v=13" data-base="<?= $gameHudPrefix ?>" data-token="<?=identity_csrf()?>" defer></script>
<?php endif; ?>

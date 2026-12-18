<?php
require_once dirname(__DIR__, 2).'/php/includes/characters.php';
if (!session_id()) session_start();
include_once 'php/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ./');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$userName = 'Jugador';
$userAvatar = 'peregrino';
$userLevel = 1;

$stmt = $conn->prepare('SELECT username, avatar, level FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($result && $result->num_rows > 0) {
    $rowUser = $result->fetch_assoc();
    $userName  = (string)($rowUser['username'] ?? $userName);
    $userAvatar = $rowUser['avatar'] ?? 'peregrino';
    $userLevel  = (int)($rowUser['level'] ?? 1);
}
$stmt->close();

$roomParam = isset($_GET['room']) ? strtoupper(trim((string)$_GET['room'])) : '';

/* ── helpers ── */
$findActiveRoomForUser = function (mysqli $conn, int $userId): ?string {
    $stmt = $conn->prepare("
        SELECT gs.room_code
        FROM game_sessions gs
        LEFT JOIN game_session_players gsp
            ON gs.id = gsp.session_id AND gsp.user_id = ?
        WHERE gs.status IN ('waiting','complete','loading','in_game')
          AND (gsp.user_id IS NOT NULL OR gs.host_id = ?)
        ORDER BY gs.id DESC
        LIMIT 1
    ");
    $stmt->bind_param('ii', $userId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $room = ($result && $result->num_rows > 0)
        ? (string)$result->fetch_assoc()['room_code']
        : null;
    $stmt->close();
    return $room;
};

$buildRoomData = function (mysqli $conn, int $userId, string $roomCode): array {
    $stmt = $conn->prepare('SELECT id, host_id, status, config FROM game_sessions WHERE room_code = ? LIMIT 1');
    $stmt->bind_param('s', $roomCode);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result || $result->num_rows === 0) { $stmt->close(); return ['success' => false]; }

    $row = $result->fetch_assoc();
    $stmt->close();

    $sessionId = (int)$row['id'];
    $hostId    = (int)$row['host_id'];

    $stmt = $conn->prepare('SELECT id FROM game_session_players WHERE session_id = ? AND user_id = ? LIMIT 1');
    $stmt->bind_param('ii', $sessionId, $userId);
    $stmt->execute();
    $isMember = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$isMember && $hostId === $userId) {
        $stmt = $conn->prepare("
            INSERT INTO game_session_players (session_id, user_id, ready)
            SELECT ?, ?, 1 FROM DUAL
            WHERE NOT EXISTS (
                SELECT 1 FROM game_session_players WHERE session_id = ? AND user_id = ?
            )
        ");
        $stmt->bind_param('iiii', $sessionId, $userId, $sessionId, $userId);
        $stmt->execute();
        $stmt->close();
        $isMember = true;
    }

    if (!$isMember) return ['success' => false];

    $_SESSION['room_id'] = $sessionId;

    $stmt = $conn->prepare("
        SELECT u.player_id, u.username, u.avatar, gsp.ready, gsp.user_id
        FROM game_session_players gsp
        JOIN users u ON gsp.user_id = u.id
        WHERE gsp.session_id = ?
        ORDER BY (gsp.user_id = ?) DESC, gsp.joined_at, gsp.id
    ");
    $stmt->bind_param('ii', $sessionId, $hostId);
    $stmt->execute();
    $playersResult = $stmt->get_result();
    $players = [];
    while ($player = $playersResult->fetch_assoc()) {
        $players[] = [
            'name'    => (string)$player['username'],
            'avatar'  => ($player['avatar'] ?? 'peregrino'),
            'ready'   => (bool)$player['ready'],
            'player_id' => $player['player_id'],
        ];
    }
    $stmt->close();

    $config = json_decode((string)($row['config'] ?? '{}'), true);
    if (!is_array($config)) $config = [];

    return [
        'success' => true,
        'room'    => [
            'code'    => $roomCode,
            'status'  => (string)$row['status'],
            'players' => $players,
            'is_host' => ($hostId === $userId),
            'config'  => $config,
        ],
    ];
};

$currentRoom = $roomParam !== '' ? $roomParam : ($findActiveRoomForUser($conn, $userId) ?? '');
if ($currentRoom === '') {
    header('Location: jugar?modo=sala');
    exit;
}

$roomData = $buildRoomData($conn, $userId, $currentRoom);
if (($roomData['success'] ?? false) !== true) {
    $fallback = $findActiveRoomForUser($conn, $userId);
    if ($fallback !== null && $fallback !== '') {
        header('Location: combate?room=' . urlencode($fallback));
        exit;
    }
    header('Location: jugar?modo=sala');
    exit;
}

$isHost = (bool)$roomData['room']['is_host'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Combate Multijugador - Camino al Reino</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/game-ui.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="imgs/icono.jpg" type="image/jpeg">
<link rel="stylesheet" href="css/kingdom-mobile.css?v=9">
<meta name="theme-color" content="#153d53">
<link rel="stylesheet" href="css/realm-cartoon.css?v=14">
<link rel="stylesheet" href="css/combat-mobile.css?v=3">
</head>
<body class="kingdom-page kingdom-combat game-shared-page">
<div class="game-container">
    <?php $gameHudActive = 'home'; include dirname(__DIR__, 2) . '/includes/game_hud.php'; ?>

    <main class="combat-layout" data-room="<?=htmlspecialchars($currentRoom)?>" data-player="<?=identity_public_id($conn,$userId)?>" data-host="<?=$isHost?1:0?>">
        <section class="arena-banner" aria-label="Marcador de la sala">
            <div id="playersRoster" class="combat-roster"></div>
        </section>
        <div class="round-strip">
            <strong id="roundText">Preparando…</strong>
            <span id="stageLabel">En juego</span>
            <time id="seconds" role="timer">—</time>
            <div class="timer-wrapper"><div id="timerBar"></div></div>
        </div>
        <section class="question-card">
            <div class="subject"><span id="category"></span><span id="difficulty"><i aria-hidden="true"></i><b></b></span></div>
            <p id="qText">¡Prepárate!</p></section>
        <section id="review" role="status" hidden>
            <header><strong id="verdict"></strong><b id="award"></b></header>
            <div id="mistake"></div>
            <div id="solution"></div>
            <p id="reason"></p>
            <div class="citation"><img src="imgs/mobile/icons/bible-v1.webp" alt=""><span id="passage"></span></div>
        </section>
        <div class="round-feedback">
            <div id="statusText" role="status"></div>
            <button id="dismiss" type="button" aria-label="Cerrar aviso de oportunidad" hidden>×</button>
        </div>
        <div id="answers"></div>
        <footer class="combat-footer">
            <div id="powers" hidden>
                <button id="hintBtn"><img src="imgs/mobile/icons/bible-v1.webp" alt="">Pista</button>
                <button id="halfBtn">50/50</button>
            </div>
            <button id="exitBtn"><?=$isHost?'Cerrar sala':'Salir del reto'?></button>
        </footer>
    </main>
</div>
<div id="loadingOverlay" class="overlay-full">
    <div class="arena-scene">
        <div class="arena-kicker" id="matchType">Sala</div>
        <h2 class="arena-ribbon" id="loadingTitle">¡Prepárate!</h2>
        <div class="countdown-big" role="timer"><span id="loadingCount">…</span></div>
        <div class="room-countdown-team">
            <?php foreach (array_slice($roomData['room']['players'],0,4) as $companion): ?>
                <div><img src="<?=htmlspecialchars(character_asset($companion['avatar']))?>" alt="">
                <strong><?=htmlspecialchars($companion['name'])?></strong></div>
            <?php endforeach; ?>
        </div>
        <p id="loadingSub">Reuniendo a los jugadores…</p>
    </div>
</div>

<div id="resultOverlay" class="overlay-full" role="dialog" aria-modal="true" aria-labelledby="resultTitle" hidden>
    <div class="arena-scene">
        <div class="arena-kicker" id="resultKicker"></div>
        <h2 class="arena-ribbon" id="resultTitle"></h2>
        <div class="champions" id="champions"></div>
        <div id="resultLead"></div>
        <section class="standings">
            <h3>Resultados de la sala</h3>
            <ol id="places"></ol>
            <div class="earnings">
                <strong id="resultText"></strong>
                <span id="breakdown"></span>
            </div>
        </section>
        <button id="resultBtn">Volver a la sala</button>
    </div>
</div>

<script src="js/room-combat.js?v=2" defer></script>
</body>
</html>

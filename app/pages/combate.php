<?php
require_once dirname(__DIR__, 2).'/php/includes/characters.php';
if (!session_id()) session_start();
include_once 'php/includes/db.php';
require_once dirname(__DIR__,2).'/php/includes/room_studio.php';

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
            'clan'    => rs_room_clan($conn,$hostId,$config),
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
<link rel="stylesheet" href="css/combat-mobile.css?v=6">
<link rel="stylesheet" href="css/room-stage.css?v=2">
</head>
<body class="kingdom-page kingdom-combat game-shared-page">
<div class="game-container">
    <?php $gameHudActive = 'home'; include dirname(__DIR__, 2) . '/includes/game_hud.php'; ?>

    <?php $combatPlayerId=identity_public_id($conn,$userId); include dirname(__DIR__,2).'/includes/room-arena.php'; ?>
<script src="js/room-stage.js?v=2" defer></script>
<script src="js/audio.js?v=17" data-effects-only></script>
<link rel="stylesheet" href="css/balance.css?v=3"><script src="js/room-combat.js?v=10" defer></script>
</body>
</html>

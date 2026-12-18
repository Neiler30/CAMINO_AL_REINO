<?php
if (!session_id()) {
    session_start();
}
if (__FILE__ === ($_SERVER['SCRIPT_FILENAME'] ?? '') && !isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/combat_room_helpers.php';
require_once __DIR__.'/../includes/room_studio.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$serverNowMs = (int)round(microtime(true) * 1000);

$room_code = strtoupper(trim((string)($_GET['room_code'] ?? $_POST['room_code'] ?? '')));
if ($room_code === '' || strlen($room_code) !== 6) {
    echo json_encode(['success' => false, 'message' => 'Codigo de sala invalido']);
    exit;
}

$stmt = $conn->prepare('SELECT id, host_id, status, config FROM game_sessions WHERE room_code = ? LIMIT 1');
$stmt->bind_param('s', $room_code);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'Sala no encontrada']);
    exit;
}

$row = $result->fetch_assoc();
$session_id = (int)$row['id'];
$host_id = (int)$row['host_id'];
$roomStatus = (string)$row['status'];
$stmt->close();

$stmt2 = $conn->prepare('SELECT id FROM game_session_players WHERE session_id = ? AND user_id = ? LIMIT 1');
$stmt2->bind_param('ii', $session_id, $user_id);
$stmt2->execute();
$is_member = $stmt2->get_result()->num_rows > 0;
$stmt2->close();

if (!$is_member && $host_id === $user_id) {
    $stmtFixHost = $conn->prepare("
        INSERT INTO game_session_players (session_id, user_id, ready)
        SELECT ?, ?, 1
        FROM DUAL
        WHERE NOT EXISTS (
            SELECT 1 FROM game_session_players WHERE session_id = ? AND user_id = ?
        )
    ");
    $stmtFixHost->bind_param('iiii', $session_id, $user_id, $session_id, $user_id);
    $stmtFixHost->execute();
    $stmtFixHost->close();
    $is_member = true;
}

if (!$is_member) {
    echo json_encode(['success' => false, 'message' => 'No tienes acceso a esta sala']);
    exit;
}

$_SESSION['room_id'] = $session_id;

$stmt3 = $conn->prepare("
    SELECT u.player_id, u.username, u.avatar, gsp.ready, gsp.user_id
    FROM game_session_players gsp
    JOIN users u ON gsp.user_id = u.id
    WHERE gsp.session_id = ?
    ORDER BY (gsp.user_id = ?) DESC, gsp.joined_at, gsp.id
");
$stmt3->bind_param('ii', $session_id, $host_id);
$stmt3->execute();
$playersResult = $stmt3->get_result();
$players = [];
$hostName = '';
while ($player = $playersResult->fetch_assoc()) {
    $playerUserId = (int)$player['user_id'];
    if ($playerUserId === $host_id && $hostName === '') {
        $hostName = (string)$player['username'];
    }
    $players[] = [
        'name' => (string)$player['username'],
        'avatar' => ($player['avatar'] ?? 'peregrino'),
        'ready' => (bool)$player['ready'],
        'player_id' => $player['player_id'],
    ];
}
$stmt3->close();

$config = decode_room_config($row['config'] ?? '{}');
$roomSync = sync_room_loading_state($conn, $session_id, $roomStatus, $config, $serverNowMs);

echo json_encode([
    'success' => true,
    'server_time_ms' => $serverNowMs,
    'room' => [
        'code' => $room_code,
        'status' => $roomSync['status'],
        'host' => $hostName,
        'players' => $players,
        'is_host' => ($host_id === $user_id),
        'clan' => rs_room_clan($conn,$host_id,$config),
        'config' => room_public_config($roomSync['config']),
        'countdown' => $roomSync['countdown'],
    ],
]);

$conn->close();
?>

<?php
require_once __DIR__.'/../includes/room_balance.php';
if (!session_id()) {
    session_start();
}
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$raw = file_get_contents('php://input');
$json = json_decode($raw ?: '', true);
if (!is_array($json)) {
    $json = [];
}

$room_code = strtoupper(trim((string)($_POST['room_code'] ?? $json['room_code'] ?? '')));
if ($room_code === '' || strlen($room_code) !== 6) {
    echo json_encode(['success' => false, 'message' => 'Codigo de sala invalido']);
    exit;
}

$conn->begin_transaction();
$stmt = $conn->prepare('SELECT id, host_id, status, config FROM game_sessions WHERE room_code = ? LIMIT 1 FOR UPDATE');
$stmt->bind_param('s', $room_code);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'Sala no encontrada']);
    exit;
}

$room = $result->fetch_assoc();
$session_id = (int)$room['id'];
$host_id = (int)$room['host_id'];
$current_status = (string)$room['status'];
$config = json_decode((string)($room['config'] ?? '{}'), true);
if (!is_array($config)) {
    $config = [];
}
$max_jugadores = max(1, (int)($config['max_jugadores'] ?? 4));
$stmt->close();

if ($host_id === $user_id) {
    rb_abandon($conn,$session_id);
    // Si sale el host, cerrar sala completa siempre.
    $stmt = $conn->prepare('DELETE FROM game_session_players WHERE session_id = ?');
    $stmt->bind_param('i', $session_id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare('DELETE FROM game_sessions WHERE id = ?');
    $stmt->bind_param('i', $session_id);
    $stmt->execute();
    $stmt->close();

    if (isset($_SESSION['room_id']) && (int)$_SESSION['room_id'] === $session_id) {
        unset($_SESSION['room_id']);
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Sala cerrada por el host']);
    exit;
}

$stmt = $conn->prepare('SELECT id FROM game_session_players WHERE session_id = ? AND user_id = ?');
$stmt->bind_param('ii', $session_id, $user_id);
$stmt->execute();
$is_member = $stmt->get_result()->num_rows > 0;
$stmt->close();
if (!$is_member) {
    echo json_encode(['success' => false, 'message' => 'No estas en esta sala']);
    exit;
}

rb_abandon($conn,$session_id);
$stmt = $conn->prepare('DELETE FROM game_session_players WHERE session_id = ? AND user_id = ?');
$stmt->bind_param('ii', $session_id, $user_id);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare('SELECT COUNT(DISTINCT user_id) AS total FROM game_session_players WHERE session_id = ?');
$stmt->bind_param('i', $session_id);
$stmt->execute();
$remaining = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

if ($remaining <= 0) {
    $stmt = $conn->prepare('DELETE FROM game_sessions WHERE id = ?');
    $stmt->bind_param('i', $session_id);
    $stmt->execute();
    $stmt->close();
} else {
    if ($current_status === 'in_game' || $current_status === 'loading') {
        $newStatus = $current_status;
    } else {
        $newStatus = ($remaining >= $max_jugadores) ? 'complete' : 'waiting';
    }

    $stmt = $conn->prepare('UPDATE game_sessions SET status = ? WHERE id = ?');
    $stmt->bind_param('si', $newStatus, $session_id);
    $stmt->execute();
    $stmt->close();
}

if (isset($_SESSION['room_id']) && (int)$_SESSION['room_id'] === $session_id) {
    unset($_SESSION['room_id']);
}

$conn->commit();
echo json_encode(['success' => true, 'message' => 'Saliste de la sala']);
?>
<?php
if (!session_id()) {
    session_start();
}
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/player_identity.php';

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

$room_code = strtoupper(trim((string)($json['room_code'] ?? $_POST['room_code'] ?? '')));
$target_user_id = identity_target_id($conn,$json ?: $_POST);

if ($room_code === '' || strlen($room_code) !== 6) {
    echo json_encode(['success' => false, 'message' => 'Codigo de sala invalido']);
    exit;
}

if ($target_user_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Amigo invalido']);
    exit;
}

if ($target_user_id === $user_id) {
    echo json_encode(['success' => false, 'message' => 'No puedes invitarte a ti mismo']);
    exit;
}

if (!identity_same_pool($conn,$user_id,$target_user_id)) {
    echo json_encode(['success'=>false,'message'=>'Las cuentas de prueba juegan en salas separadas.']);
    exit;
}
$checkNotificationsTable = $conn->query("SHOW TABLES LIKE 'notifications'");
if (!$checkNotificationsTable || $checkNotificationsTable->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Sistema de notificaciones no disponible']);
    exit;
}

// Validar sala y que el solicitante sea el host.
$stmt = $conn->prepare("SELECT id, host_id, status, config FROM game_sessions WHERE room_code = ? LIMIT 1");
$stmt->bind_param("s", $room_code);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'Sala no encontrada']);
    exit;
}
$room = $result->fetch_assoc();
$stmt->close();

$session_id = (int)$room['id'];
$host_id = (int)$room['host_id'];
$room_status = (string)$room['status'];

if ($host_id !== $user_id) {
    echo json_encode(['success' => false, 'message' => 'Solo el host puede invitar']);
    exit;
}

if (!in_array($room_status, ['waiting', 'complete'], true)) {
    echo json_encode(['success' => false, 'message' => 'La sala ya no permite invitaciones']);
    exit;
}

$config = json_decode((string)($room['config'] ?? '{}'), true);
if (!is_array($config)) {
    $config = [];
}
require_once __DIR__.'/../includes/room_studio.php';
try {
    $config=rs_validate_config($config,rs_read($conn)['rules']);
    if($config['mode']==='cooperativo')rs_check_clan($conn,$host_id,[$target_user_id]);
} catch(DomainException $e){
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    exit;
}
$max_jugadores = $config['max_jugadores'];

$stmt = $conn->prepare("SELECT COUNT(*) AS player_count FROM game_session_players WHERE session_id = ?");
$stmt->bind_param("i", $session_id);
$stmt->execute();
$player_count = (int)$stmt->get_result()->fetch_assoc()['player_count'];
$stmt->close();

if ($player_count >= $max_jugadores) {
    echo json_encode(['success' => false, 'message' => 'La sala ya esta llena']);
    exit;
}

// Validar que sea amigo aceptado.
$stmt = $conn->prepare("
    SELECT id
    FROM friends
    WHERE status = 'aceptada'
      AND ((requester_id = ? AND receiver_id = ?) OR (requester_id = ? AND receiver_id = ?))
    LIMIT 1
");
$stmt->bind_param("iiii", $user_id, $target_user_id, $target_user_id, $user_id);
$stmt->execute();
$is_friend = $stmt->get_result()->num_rows > 0;
$stmt->close();

if (!$is_friend) {
    echo json_encode(['success' => false, 'message' => 'Solo puedes invitar amigos agregados']);
    exit;
}

// Validar que el amigo este online.
$stmt = $conn->prepare("
    SELECT username,
           CASE WHEN TIMESTAMPDIFF(SECOND, last_active, NOW()) < 300 THEN 1 ELSE 0 END AS is_online
    FROM users
    WHERE id = ?
    LIMIT 1
");
$stmt->bind_param("i", $target_user_id);
$stmt->execute();
$target_result = $stmt->get_result();
if ($target_result->num_rows === 0) {
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'Usuario no encontrado']);
    exit;
}
$target_user = $target_result->fetch_assoc();
$stmt->close();

if ((int)$target_user['is_online'] !== 1) {
    echo json_encode(['success' => false, 'message' => 'Ese amigo no esta online ahora']);
    exit;
}

// Evitar invitar a alguien que ya esta en la sala.
$stmt = $conn->prepare("SELECT id FROM game_session_players WHERE session_id = ? AND user_id = ? LIMIT 1");
$stmt->bind_param("ii", $session_id, $target_user_id);
$stmt->execute();
$already_in_room = $stmt->get_result()->num_rows > 0;
$stmt->close();

if ($already_in_room) {
    echo json_encode(['success' => false, 'message' => 'Ese amigo ya esta en tu sala']);
    exit;
}

// Evitar invitar a alguien que ya tiene otra sala activa.
$stmt = $conn->prepare("
    SELECT gs.room_code
    FROM game_sessions gs
    JOIN game_session_players gsp ON gs.id = gsp.session_id
    WHERE gsp.user_id = ?
      AND gs.status IN ('waiting', 'complete', 'loading', 'in_game')
    ORDER BY gs.id DESC
    LIMIT 1
");
$stmt->bind_param("i", $target_user_id);
$stmt->execute();
$active_room_result = $stmt->get_result();
if ($active_room_result->num_rows > 0) {
    $active_room_code = (string)$active_room_result->fetch_assoc()['room_code'];
    if ($active_room_code !== $room_code) {
        $stmt->close();
        echo json_encode(['success' => false, 'message' => 'Ese amigo ya tiene una sala activa']);
        exit;
    }
}
$stmt->close();

// Evitar duplicados de invitacion pendientes.
$stmt = $conn->prepare("
    SELECT id
    FROM notifications
    WHERE user_id = ?
      AND type = 'room_invite'
      AND related_id = ?
      AND is_read = 0
    LIMIT 1
");
$stmt->bind_param("ii", $target_user_id, $session_id);
$stmt->execute();
$has_pending_invite = $stmt->get_result()->num_rows > 0;
$stmt->close();

if ($has_pending_invite) {
    echo json_encode(['success' => false, 'message' => 'Ya hay una invitacion pendiente para este amigo']);
    exit;
}

// Obtener nombre del host para el mensaje.
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$host_name_row = $stmt->get_result()->fetch_assoc();
$stmt->close();
$host_name = $host_name_row['username'] ?? 'Un amigo';

$message = $host_name . ' te invito a la sala ' . $room_code;

$stmt = $conn->prepare("INSERT INTO notifications (user_id, type, message, related_id) VALUES (?, 'room_invite', ?, ?)");
$stmt->bind_param("isi", $target_user_id, $message, $session_id);
$ok = $stmt->execute();
$stmt->close();

if (!$ok) {
    echo json_encode(['success' => false, 'message' => 'No se pudo enviar la invitacion']);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Invitacion enviada a ' . ($target_user['username'] ?? 'tu amigo')
]);

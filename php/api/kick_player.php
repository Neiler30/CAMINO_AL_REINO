<?php
if (!session_id()) session_start();
header('Content-Type: application/json');

// Include database connection
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/player_identity.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$room_code = strtoupper(trim((string)($data['room_code'] ?? '')));
$kick_user_id = identity_internal_id($conn,$data['player_id'] ?? null);

if (empty($room_code) || strlen($room_code) != 6) {
    echo json_encode(['success' => false, 'message' => 'Código de sala inválido']);
    exit;
}

if ($kick_user_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID de jugador inválido']);
    exit;
}

$conn->begin_transaction();
// Get session_id and check if user is host
$stmt = $conn->prepare("SELECT gs.id, gs.host_id FROM game_sessions gs WHERE gs.room_code = ? AND gs.status IN ('waiting','complete') FOR UPDATE");
$stmt->bind_param("s", $room_code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'Sala no encontrada']);
    $stmt->close();
    exit;
}

$row = $result->fetch_assoc();
$session_id = $row['id'];
$host_id = $row['host_id'];
$stmt->close();

if ($host_id != $user_id) {
    echo json_encode(['success' => false, 'message' => 'Solo el host puede expulsar jugadores']);
    exit;
}

// Verificar que el jugador a expulsar esté en la sala
$stmt = $conn->prepare("SELECT user_id FROM game_session_players WHERE session_id = ? AND user_id = ?");
$stmt->bind_param("ii", $session_id, $kick_user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'El jugador no pertenece a esta sala']);
    $stmt->close();
    exit;
}
$stmt->close();

// Cannot kick yourself
if ($kick_user_id == $user_id) {
    echo json_encode(['success' => false, 'message' => 'No puedes expulsarte a ti mismo']);
    exit;
}

// Remove the player
$stmt = $conn->prepare("DELETE FROM game_session_players WHERE session_id = ? AND user_id = ?");
$stmt->bind_param("ii", $session_id, $kick_user_id);
if ($stmt->execute()) {
    $stmt->close();

    // Recalcular estado de la sala tras la expulsión.
    $stmt = $conn->prepare("SELECT config FROM game_sessions WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $session_id);
    $stmt->execute();
    $roomRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $config = json_decode((string)($roomRow['config'] ?? '{}'), true);
    if (!is_array($config)) {
        $config = [];
    }
    $maxJugadores = max(1, (int)($config['max_jugadores'] ?? 4));

    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM game_session_players WHERE session_id = ?");
    $stmt->bind_param("i", $session_id);
    $stmt->execute();
    $total = (int)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    $newStatus = ($total >= $maxJugadores) ? 'complete' : 'waiting';
    $stmt = $conn->prepare("UPDATE game_sessions SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $newStatus, $session_id);
    $stmt->execute();
    $stmt->close();

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Jugador expulsado']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al expulsar al jugador']);
}
?>

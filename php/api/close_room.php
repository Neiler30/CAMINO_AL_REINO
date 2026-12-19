<?php
require_once __DIR__.'/../includes/room_balance.php';
if (!session_id()) session_start();
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH'])) header('Content-Type: application/json');

// Include database connection
require_once __DIR__ . '/../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get room_code from POST or JSON
$raw = file_get_contents('php://input');
$json = json_decode($raw ?: '', true);
if (!is_array($json)) {
    $json = [];
}
$room_code = strtoupper(trim((string)($_POST['room_code'] ?? $json['room_code'] ?? '')));

if (empty($room_code) || strlen($room_code) != 6) {
    echo json_encode(['success' => false, 'message' => 'Código de sala inválido']);
    exit;
}

$conn->begin_transaction();
// Check if room exists and user is host
$stmt = $conn->prepare("SELECT id FROM game_sessions WHERE room_code = ? AND host_id = ? AND status IN ('waiting', 'complete', 'loading', 'in_game') FOR UPDATE");
$stmt->bind_param("si", $room_code, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'No eres el host de esta sala o la sala no existe']);
    $stmt->close();
    exit;
}

$session_id = $result->fetch_assoc()['id'];
$stmt->close();

rb_abandon($conn,$session_id);
// Delete players and session
$stmt = $conn->prepare("DELETE FROM game_session_players WHERE session_id = ?");
$stmt->bind_param("i", $session_id);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare("DELETE FROM game_sessions WHERE id = ?");
$stmt->bind_param("i", $session_id);
$stmt->execute();
$stmt->close();

$conn->commit();
echo json_encode(['success' => true, 'message' => 'Sala cerrada exitosamente']);
?>

<?php
if (!session_id()) session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    $data = [];
}
$room_code = strtoupper(trim((string)($data['room_code'] ?? $_POST['room_code'] ?? '')));

if (empty($room_code)) {
    echo json_encode(['success' => false, 'message' => 'Código de sala requerido']);
    exit;
}

// Get session_id
$stmt = $conn->prepare("SELECT id FROM game_sessions WHERE room_code = ?");
$stmt->bind_param("s", $room_code);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'Sala no encontrada']);
    exit;
}
$session_id = $result->fetch_assoc()['id'];
$stmt->close();

$stmt = $conn->prepare("SELECT id FROM game_session_players WHERE session_id = ? AND user_id = ?");
$stmt->bind_param("ii", $session_id, $user_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'No perteneces a esta sala']);
    exit;
}
$stmt->close();

// Toggle ready status
$stmt = $conn->prepare("UPDATE game_session_players SET ready = NOT ready WHERE session_id = ? AND user_id = ?");
$stmt->bind_param("ii", $session_id, $user_id);
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true, 'message' => 'Estado listo actualizado']);
?>

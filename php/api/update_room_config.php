<?php
if (!session_id()) session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$user_id = $_SESSION['user_id'];
$room_code = strtoupper(trim($_POST['room_code'] ?? ''));

if (empty($room_code)) {
    echo json_encode(['success' => false, 'message' => 'Código de sala requerido']);
    exit;
}

// A full lobby is still editable until countdown starts. Lock the room so a
// simultaneous start cannot be overwritten by a configuration save.
$conn->begin_transaction();
$stmt = $conn->prepare("SELECT id FROM game_sessions WHERE room_code = ? AND host_id = ? AND status IN ('waiting', 'complete') FOR UPDATE");
$stmt->bind_param("si", $room_code, $user_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
if (!$room) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'No eres el host o la sala no está en espera']);
    $stmt->close();
    exit;
}
$stmt->close();

require_once __DIR__.'/../includes/room_questions.php';
$config = room_settings([
    'mode' => $_POST['modo'] ?? 'puntuacion',
    'tematica' => $_POST['tematica'] ?? 'completa',
    'tipo_preguntas' => $_POST['tipo_preguntas'] ?? 'mixto',
    'dificultad' => $_POST['dificultad'] ?? 'media',
    'num_preguntas' => (int)($_POST['num_preguntas'] ?? 10),
    'tiempo_por_pregunta' => (int)($_POST['tiempo_por_pregunta'] ?? 30),
    'max_jugadores' => (int)($_POST['max_jugadores'] ?? 2),
    'num_vidas' => (int)($_POST['num_vidas'] ?? 3),
    'num_rondas' => (int)($_POST['num_rondas'] ?? 5),
    'vida_inicial' => (int)($_POST['vida_inicial'] ?? 1),
    'objetivo_aciertos' => (int)($_POST['objetivo_aciertos'] ?? 15),
    'activar_poderes' => isset($_POST['activar_poderes']),
    'bonus_velocidad' => isset($_POST['bonus_velocidad']),
    'sistema_vidas' => isset($_POST['sistema_vidas'])
]);
$config['max_jugadores'] = max(2, min(10, $config['max_jugadores']));
$sessionId = (int)$room['id'];
$countStmt = $conn->prepare('SELECT COUNT(*) AS total FROM game_session_players WHERE session_id = ?');
$countStmt->bind_param('i', $sessionId);
$countStmt->execute();
$playerCount = (int)$countStmt->get_result()->fetch_assoc()['total'];
$countStmt->close();
if ($config['max_jugadores'] < $playerCount) {
    $conn->rollback();
    echo json_encode(['success'=>false, 'message'=>'La capacidad no puede ser menor que el equipo que ya está en la sala.']);
    exit;
}
$nextStatus = $playerCount >= $config['max_jugadores'] ? 'complete' : 'waiting';
$config_json = json_encode($config);

$stmt = $conn->prepare("UPDATE game_sessions SET config = ?, status = ? WHERE id = ? AND host_id = ? AND status IN ('waiting', 'complete')");
$stmt->bind_param("ssii", $config_json, $nextStatus, $sessionId, $user_id);
if ($stmt->execute()) {
    $conn->commit();
    echo json_encode(['success' => true]);
} else {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Error al actualizar configuración']);
}
$stmt->close();
?>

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

require_once __DIR__.'/../includes/room_studio.php';
$sessionId=(int)$room['id'];
$stmt=$conn->prepare('SELECT user_id FROM game_session_players WHERE session_id=?');
$stmt->execute([$sessionId]);
$members=array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC),'user_id');
$playerCount=count($members);
try {
    $config=rs_post_config($conn,(int)$user_id,$_POST,$members);
} catch(DomainException $e){
    $conn->rollback();
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);exit;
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

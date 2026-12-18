<?php
if (!session_id()) session_start();
if (__FILE__ === $_SERVER['SCRIPT_FILENAME'] && !isset($_SERVER['HTTP_X_REQUESTED_WITH'])) header('Content-Type: application/json');

// Include database connection
require_once __DIR__ . '/../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Check if user already has an active room (como jugador o como host).
$stmt = $conn->prepare("
    SELECT gs.id
    FROM game_sessions gs
    LEFT JOIN game_session_players gsp
      ON gs.id = gsp.session_id
     AND gsp.user_id = ?
    WHERE gs.status IN ('waiting', 'complete', 'loading', 'in_game')
      AND (gsp.user_id IS NOT NULL OR gs.host_id = ?)
    LIMIT 1
");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Ya tienes una sala activa']);
    $stmt->close();
    return;
}
$stmt->close();

// Generate unique 6-character room code
function generateRoomCode() {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

$room_code = generateRoomCode();

// Check if code already exists (unlikely but safe)
$stmt = $conn->prepare("SELECT id FROM game_sessions WHERE room_code = ?");
$stmt->bind_param("s", $room_code);
$stmt->execute();
$result = $stmt->get_result();
while ($result->num_rows > 0) {
    $room_code = generateRoomCode();
    $stmt->bind_param("s", $room_code);
    $stmt->execute();
    $result = $stmt->get_result();
}
$stmt->close();


require_once __DIR__.'/../includes/room_studio.php';
require_once __DIR__.'/../includes/discipline.php';
if(ds_block($conn,(int)$user_id,'room')){echo json_encode(['success'=>false,'message'=>'Tienes un descanso temporal en Sala.']);exit;}
try {
    $config=rs_post_config($conn,(int)$user_id,$_POST);
} catch(DomainException $e){
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);exit;
}
$config_json = json_encode($config);

// Insert new room
$stmt = $conn->prepare("INSERT INTO game_sessions (room_code, host_id, status, config) VALUES (?, ?, 'waiting', ?)");
$stmt->bind_param("sis", $room_code, $user_id, $config_json);
if ($stmt->execute()) {
    $session_id = $conn->insert_id;
    // Add host to players
    $stmt2 = $conn->prepare("INSERT INTO game_session_players (session_id, user_id, ready) VALUES (?, ?, 1)");
    $stmt2->bind_param("ii", $session_id, $user_id);
    $stmt2->execute();
    $stmt2->close();
    $_SESSION['room_id'] = $session_id;
    echo json_encode(['success' => true, 'room_code' => $room_code]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al crear la sala']);
}
$stmt->close();
?>

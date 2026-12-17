<?php
if (!session_id()) {
    session_start();
}
if (__FILE__ === ($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    header('Content-Type: application/json');
}

require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
require_once __DIR__.'/../includes/discipline.php';
if(ds_block($conn,$user_id,'room')){echo st_json(['success'=>false,'message'=>'Tienes un descanso temporal en Sala.']);exit;}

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

// Si ya tiene una sala activa distinta, bloquear (como jugador o como host).
$stmt = $conn->prepare("
    SELECT gs.room_code
    FROM game_sessions gs
    LEFT JOIN game_session_players gsp
      ON gs.id = gsp.session_id
     AND gsp.user_id = ?
    WHERE (gsp.user_id IS NOT NULL OR gs.host_id = ?)
      AND gs.status IN ('waiting', 'complete', 'loading', 'in_game')
    ORDER BY gs.id DESC
    LIMIT 1
");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$activeResult = $stmt->get_result();
if ($activeResult->num_rows > 0) {
    $activeRoom = (string)$activeResult->fetch_assoc()['room_code'];
    if ($activeRoom !== $room_code) {
        $stmt->close();
        echo json_encode(['success' => false, 'message' => 'Ya tienes una sala activa']);
        exit;
    }
}
$stmt->close();

$stmt = $conn->prepare("SELECT id, host_id, status, config FROM game_sessions WHERE room_code = ? LIMIT 1");
$stmt->bind_param("s", $room_code);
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
$status = (string)$row['status'];
$config = json_decode((string)($row['config'] ?? '{}'), true);
if (!is_array($config)) {
    $config = [];
}
$max_jugadores = max(1, (int)($config['max_jugadores'] ?? 4));
$stmt->close();

require_once __DIR__.'/../includes/player_identity.php';
if (!identity_same_pool($conn,$host_id,$user_id)) {
    echo json_encode(['success'=>false,'message'=>'Las cuentas de prueba juegan en salas separadas.']);
    exit;
}

// Si ya esta dentro, permitir reingreso aunque no este en waiting.
$stmt = $conn->prepare("SELECT id FROM game_session_players WHERE session_id = ? AND user_id = ?");
$stmt->bind_param("ii", $session_id, $user_id);
$stmt->execute();
$alreadyInRoom = $stmt->get_result()->num_rows > 0;
$stmt->close();
if ($alreadyInRoom) {
    $_SESSION['room_id'] = $session_id;
    echo json_encode(['success' => true, 'message' => 'Ya estas en la sala', 'room_code' => $room_code]);
    exit;
}

if ($host_id === $user_id) {
    // Recuperar membresia del host si su fila se perdio.
    $stmt = $conn->prepare("
        INSERT INTO game_session_players (session_id, user_id, ready)
        SELECT ?, ?, 1
        FROM DUAL
        WHERE NOT EXISTS (
            SELECT 1 FROM game_session_players WHERE session_id = ? AND user_id = ?
        )
    ");
    $stmt->bind_param("iiii", $session_id, $user_id, $session_id, $user_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['room_id'] = $session_id;
    echo json_encode(['success' => true, 'message' => 'Host reingresado a su sala', 'room_code' => $room_code]);
    exit;
}

if ($status !== 'waiting') {
    echo json_encode(['success' => false, 'message' => 'Sala no disponible']);
    exit;
}

$stmt = $conn->prepare("SELECT COUNT(*) AS player_count FROM game_session_players WHERE session_id = ?");
$stmt->bind_param("i", $session_id);
$stmt->execute();
$player_count = (int)$stmt->get_result()->fetch_assoc()['player_count'];
$stmt->close();

if ($player_count >= $max_jugadores) {
    echo json_encode(['success' => false, 'message' => 'Sala llena']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO game_session_players (session_id, user_id, ready) VALUES (?, ?, 1)");
$stmt->bind_param("ii", $session_id, $user_id);
$ok = $stmt->execute();
$stmt->close();
if (!$ok) {
    echo json_encode(['success' => false, 'message' => 'Error al unirse a la sala']);
    exit;
}

if (($player_count + 1) >= $max_jugadores) {
    $stmt = $conn->prepare("UPDATE game_sessions SET status = 'complete' WHERE id = ?");
    $stmt->bind_param("i", $session_id);
    $stmt->execute();
    $stmt->close();
}

$_SESSION['room_id'] = $session_id;
echo json_encode(['success' => true, 'message' => 'Unido a la sala exitosamente', 'room_code' => $room_code]);
?>
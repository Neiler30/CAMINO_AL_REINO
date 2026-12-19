<?php
require_once __DIR__.'/../includes/room_balance.php';
if (!session_id()) {
    session_start();
}
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/combat_room_helpers.php';
require_once __DIR__ . '/../includes/room_studio.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    $data = [];
}
$room_code = strtoupper(trim((string)($data['room_code'] ?? $_POST['room_code'] ?? '')));

if ($room_code === '') {
    echo json_encode(['success' => false, 'message' => 'Codigo de sala requerido']);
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

$row = $result->fetch_assoc();
$session_id = (int)$row['id'];
$host_id = (int)$row['host_id'];
$status = (string)$row['status'];
$config = json_decode((string)($row['config'] ?? '{}'), true);
if (!is_array($config)) {
    $config = [];
}
$stmt->close();

if ($host_id !== $user_id) {
    echo json_encode(['success' => false, 'message' => 'Solo el host puede iniciar el juego']);
    exit;
}

if ($status === 'in_game') {
    echo json_encode(['success' => false, 'message' => 'La partida ya esta en curso']);
    exit;
}

if ($status === 'loading') {
    echo json_encode(['success' => false, 'message' => 'La partida ya se esta iniciando']);
    exit;
}

if ($status !== 'waiting' && $status !== 'complete') {
    echo json_encode(['success' => false, 'message' => 'La sala no esta lista para iniciar']);
    exit;
}

require_once __DIR__.'/../includes/discipline.php';
if(ds_block($conn,$user_id,'room')||st_one($conn,"SELECT 1 FROM game_session_players p JOIN discipline_bans b ON b.user_id=p.user_id
 WHERE p.session_id=? AND b.status='active' AND b.ends>UNIX_TIMESTAMP() AND JSON_VALUE(b.settings,'$.room')=1 LIMIT 1",[$session_id])){
 echo st_json(['success'=>false,'message'=>'Hay participantes con un descanso temporal. Inténtalo más tarde.']);exit;
}
// Asegurar que el host siga presente en game_session_players.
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

// Verificar que hay al menos 2 jugadores
$stmtPlayers = $conn->prepare("SELECT COUNT(DISTINCT user_id) AS total_players FROM game_session_players WHERE session_id = ?");
$stmtPlayers->bind_param('i', $session_id);
$stmtPlayers->execute();
$players = $stmtPlayers->get_result()->fetch_assoc();
$stmtPlayers->close();

$totalPlayers = (int)($players['total_players'] ?? 0);

if ($totalPlayers < 2) {
    echo json_encode(['success' => false, 'message' => 'Se necesitan al menos 2 jugadores para iniciar']);
    exit;
}

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos']);
    exit;
}

try {
    $studio=rs_read($conn);
    $config=rs_validate_config($config,$studio['rules'],$totalPlayers);
    if($config['mode']==='cooperativo'){
        $stmt=$conn->prepare('SELECT user_id FROM game_session_players WHERE session_id=?');
        $stmt->execute([$session_id]);
        rs_check_clan($conn,$host_id,array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC),'user_id'));
    }
    $questions=room_questions($config,$studio);
    $questionsJson=rs_encode_game($questions);
    $config['match_id'] = bin2hex(random_bytes(8));
    rb_start($conn,$session_id,$config);
} catch(DomainException $e){
    $conn->rollback();
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);exit;
}
$config['num_preguntas'] = count($questions);
$config['hits'] = 0;
$initialLives = $config['mode']==='eliminacion' || !empty($config['sistema_vidas'])
    ? ($config['mode']==='duelo' ? $config['vida_inicial'] : $config['num_vidas']) : null;

// Marcar todos los jugadores como "ready" automáticamente
$stmtMarkReady = $conn->prepare("UPDATE game_session_players SET ready = 1 WHERE session_id = ?");
if (!$stmtMarkReady) {
    echo json_encode(['success' => false, 'message' => 'Error preparing statement: ' . $conn->error]);
    exit;
}
$stmtMarkReady->bind_param('i', $session_id);
$stmtMarkReady->execute();
$stmtMarkReady->close();

if (empty($questionsJson) || $questionsJson === 'null') {
    echo json_encode(['success' => false, 'message' => 'No hay preguntas disponibles']);
    exit;
}

$serverNowMs = (int)round(microtime(true) * 1000);

// Resetear estado de jugadores
$hasLastAnswerText = game_session_players_has_last_answer_text($conn);
$resetSql = $hasLastAnswerText
    ? "UPDATE game_session_players SET score = 0, lives = ?, has_answered_current_question = 0, last_answer_correct = NULL, last_answer_text = NULL WHERE session_id = ?"
    : "UPDATE game_session_players SET score = 0, lives = ?, has_answered_current_question = 0, last_answer_correct = NULL WHERE session_id = ?";

$stmtReset = $conn->prepare($resetSql);
if (!$stmtReset) {
    echo json_encode(['success' => false, 'message' => 'Error preparing reset: ' . $conn->error]);
    exit;
}
$stmtReset->bind_param('ii', $initialLives, $session_id);
$stmtReset->execute();
$stmtReset->close();

// Dar margen para llegar desde el vestíbulo. El último en llegar adelanta el inicio.
$config['arrivals'] = [];
$config['totals'] = [];
$config['countdown_started_at_ms'] = $serverNowMs + 3500;
$config['countdown_duration_ms'] = 5000;
$config['countdown_end_at_ms'] = $config['countdown_started_at_ms'] + $config['countdown_duration_ms'];
$config = clear_question_resolution($config);

$stmt = $conn->prepare("UPDATE game_sessions SET status = 'loading', current_question_index = 0, question_start_time = NULL, questions_json = ?, combat_start_time = ?, config = ? WHERE id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Error preparing update: ' . $conn->error]);
    exit;
}
$configJson = json_encode($config, JSON_UNESCAPED_UNICODE);
$stmt->bind_param('sisi', $questionsJson, $serverNowMs, $configJson, $session_id);
if ($stmt->execute()) {
    $conn->commit();
    error_log("start_game: session_id={$session_id} set to loading with countdown_end=" . $config['countdown_end_at_ms']);
    echo json_encode([
        'success' => true,
        'message' => 'Partida iniciada'
    ]);
} else {
    error_log('start_game: execute failed: ' . $stmt->error);
    echo json_encode(['success' => false, 'message' => 'Error al iniciar el juego']);
}
$stmt->close();
?>

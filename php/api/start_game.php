<?php
if (!session_id()) {
    session_start();
}
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/combat_room_helpers.php';
require_once __DIR__ . '/../includes/questions_repository.php';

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

$stmt = $conn->prepare('SELECT id, host_id, status, config FROM game_sessions WHERE room_code = ? LIMIT 1');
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

// Cargar preguntas desde base de datos
$level = isset($config['nivel']) ? (int)$config['nivel'] : 1;
$numQuestions = isset($config['num_preguntas']) ? (int)$config['num_preguntas'] : 10;
$numQuestions = max(1, $numQuestions);

questions_ensure_schema($conn);
questions_seed_books($conn);

$questions = [];
[$bookEntry, $relativeLevel] = questions_map_global_level_to_book($level);
$book = questions_get_book_by_slug($conn, (string)$bookEntry['slug']);
if ($book) {
    $questions = questions_fetch_for_game_with_fallback($conn, (string)$book['slug'], (int)$book['id'], $relativeLevel, $numQuestions);
}

if (count($questions) === 0) {
    echo json_encode(['success' => false, 'message' => 'No hay preguntas disponibles']);
    exit;
}

// Marcar todos los jugadores como "ready" automáticamente
$stmtMarkReady = $conn->prepare("UPDATE game_session_players SET ready = 1 WHERE session_id = ?");
if (!$stmtMarkReady) {
    echo json_encode(['success' => false, 'message' => 'Error preparing statement: ' . $conn->error]);
    exit;
}
$stmtMarkReady->bind_param('i', $session_id);
$stmtMarkReady->execute();
$stmtMarkReady->close();

$questionsJson = json_encode($questions, JSON_UNESCAPED_UNICODE);

if (empty($questionsJson) || $questionsJson === 'null') {
    echo json_encode(['success' => false, 'message' => 'No hay preguntas disponibles']);
    exit;
}

$serverNowMs = (int)round(microtime(true) * 1000);

// Resetear estado de jugadores
$hasLastAnswerText = game_session_players_has_last_answer_text($conn);
$resetSql = $hasLastAnswerText
    ? "UPDATE game_session_players SET score = 0, has_answered_current_question = 0, last_answer_correct = NULL, last_answer_text = NULL WHERE session_id = ?"
    : "UPDATE game_session_players SET score = 0, has_answered_current_question = 0, last_answer_correct = NULL WHERE session_id = ?";

$stmtReset = $conn->prepare($resetSql);
if (!$stmtReset) {
    echo json_encode(['success' => false, 'message' => 'Error preparing reset: ' . $conn->error]);
    exit;
}
$stmtReset->bind_param('i', $session_id);
$stmtReset->execute();
$stmtReset->close();

// Cambiar estado del juego a 'loading' para iniciar countdown
// Preparar valores de countdown en config para sincronizar clientes y evitar condiciones de carrera
$countdownDuration = isset($config['countdown_duration_ms']) ? (int)$config['countdown_duration_ms'] : 5000;
if ($countdownDuration <= 0) $countdownDuration = 5000;
$config['countdown_started_at_ms'] = $serverNowMs;
$config['countdown_duration_ms'] = $countdownDuration;
$config['countdown_end_at_ms'] = $serverNowMs + $countdownDuration;
$config = clear_question_resolution($config);

$stmt = $conn->prepare("UPDATE game_sessions SET status = 'loading', current_question_index = 0, questions_json = ?, combat_start_time = ?, config = ? WHERE id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Error preparing update: ' . $conn->error]);
    exit;
}
$configJson = json_encode($config, JSON_UNESCAPED_UNICODE);
$stmt->bind_param('sisi', $questionsJson, $serverNowMs, $configJson, $session_id);
if ($stmt->execute()) {
    error_log("start_game: session_id={$session_id} set to loading with countdown_end=" . ($serverNowMs + $countdownDuration));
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

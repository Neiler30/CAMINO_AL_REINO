<?php
if (!session_id()) {
    session_start();
}
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/combat_room_helpers.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$serverNowMs = (int)round(microtime(true) * 1000);

$room_code = strtoupper(trim((string)($_GET['room_code'] ?? '')));
if ($room_code === '') {
    echo json_encode(['success' => false, 'message' => 'Codigo de sala requerido']);
    exit;
}

$stmt = $conn->prepare('SELECT id, host_id, status, config, current_question_index, questions_json, combat_start_time, question_start_time FROM game_sessions WHERE room_code = ? LIMIT 1');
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
$roomStatus = (string)$row['status'];
$stmt->close();

$stmt = $conn->prepare('SELECT id FROM game_session_players WHERE session_id = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('ii', $session_id, $user_id);
$stmt->execute();
$isMember = $stmt->get_result()->num_rows > 0;
$stmt->close();

if (!$isMember && $host_id === $user_id) {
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
    $isMember = true;
}

if (!$isMember) {
    echo json_encode(['success' => false, 'message' => 'No tienes acceso a esta sala']);
    exit;
}

$_SESSION['room_id'] = $session_id;

$config = decode_room_config($row['config'] ?? '{}');
$roomSync = sync_room_loading_state($conn, $session_id, $roomStatus, $config, $serverNowMs);
$roomStatus = $roomSync['status'];
$config = $roomSync['config'];

$hasLastAnswerText = game_session_players_has_last_answer_text($conn);
$lastAnswerTextSelect = $hasLastAnswerText
    ? 'gsp.last_answer_text'
    : 'NULL AS last_answer_text';

$playersSql = "
    SELECT
        u.player_id, u.username,
        u.avatar,
        gsp.score,
        gsp.has_answered_current_question,
        gsp.last_answer_correct,
        {$lastAnswerTextSelect},
        gsp.lives,
        gsp.user_id
    FROM game_session_players gsp
    JOIN users u ON gsp.user_id = u.id
    WHERE gsp.session_id = ?
    ORDER BY (gsp.user_id = ?) DESC, gsp.joined_at, gsp.id
";

$stmt = $conn->prepare($playersSql);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Error al cargar jugadores']);
    exit;
}

$stmt->bind_param('ii', $session_id, $user_id);
$stmt->execute();
$playersResult = $stmt->get_result();
$players = [];
while ($player = $playersResult->fetch_assoc()) {
    $players[] = [
        'player_id' => $player['player_id'],
        'name' => (string)$player['username'],
        'avatar' => ($player['avatar'] ?? 'peregrino'),
        'score' => (int)$player['score'],
        'has_answered' => (bool)$player['has_answered_current_question'],
        'last_correct' => $player['last_answer_correct'] !== null ? (bool)$player['last_answer_correct'] : null,
        'last_answer_text' => $player['last_answer_text'] !== null ? (string)$player['last_answer_text'] : null,
        'lives' => $player['lives'] !== null ? (int)$player['lives'] : null,
    ];
}
$stmt->close();

$currentQuestionIndex = (int)$row['current_question_index'];
$questionsJson = (string)($row['questions_json'] ?? '');
$questionStartTime = $row['question_start_time'] !== null ? (int)$row['question_start_time'] : null;

$questionTimeLimit = isset($config['tiempo_por_pregunta']) ? (int)$config['tiempo_por_pregunta'] : 20;
if ($questionTimeLimit <= 0) {
    $questionTimeLimit = 20;
}
$questionTimeLimitMs = $questionTimeLimit * 1000;

$decodedQuestions = json_decode($questionsJson, true);
if (!is_array($decodedQuestions)) {
    $decodedQuestions = [];
}

$configuredTotalQuestions = isset($config['num_preguntas']) ? (int)$config['num_preguntas'] : 10;
$totalQuestions = max(count($decodedQuestions), max(1, $configuredTotalQuestions));

$currentQuestion = null;
$answersLocked = false;
$winnerUserId = 0;
$resolvedAtMs = 0;
$timeRemainingMs = 0;

if ($roomStatus === 'in_game' && !empty($decodedQuestions) && $currentQuestionIndex < count($decodedQuestions)) {
    $questionRow = $decodedQuestions[$currentQuestionIndex];
    $currentQuestion = [
        'index' => $currentQuestionIndex,
        'total' => $totalQuestions,
        'question' => (string)($questionRow['pregunta'] ?? ''),
        'options' => (array)($questionRow['opciones'] ?? []),
        'correct_answer' => (string)($questionRow['respuesta_correcta'] ?? ''),
        'justification' => (string)($questionRow['justificacion'] ?? ''),
    ];

    if ($questionStartTime === null || $questionStartTime <= 0) {
        $questionStartTime = $serverNowMs;
        $stmt = $conn->prepare('UPDATE game_sessions SET question_start_time = ? WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('ii', $questionStartTime, $session_id);
            $stmt->execute();
            $stmt->close();
        }
    }

    $questionEndTime = $questionStartTime + $questionTimeLimitMs;
    $timeRemainingMs = max(0, $questionEndTime - $serverNowMs);

    $winnerUserId = get_resolved_by_user_id($config, $currentQuestionIndex);
    $resolvedAtMs = isset($config['resolved_at_ms']) ? (int)$config['resolved_at_ms'] : 0;
    $questionResolvedByCorrect = ($winnerUserId > 0);
    $answersLocked = $questionResolvedByCorrect;

    $allAnswered = true;
    foreach ($players as $player) {
        if (!$player['has_answered']) {
            $allAnswered = false;
            break;
        }
    }

    $shouldAdvanceQuestion = false;

    if ($questionResolvedByCorrect) {
        // Mantener la ronda visible y bloqueada hasta que el contador termine
        // para que todos alcancen a ver quien acerto y los puntos ganados.
        $shouldAdvanceQuestion = ($timeRemainingMs <= 0);
    } elseif ($allAnswered || $timeRemainingMs <= 0) {
        $shouldAdvanceQuestion = true;
    }

    if ($shouldAdvanceQuestion) {
        $answersLocked = true;
        $nextIndex = $currentQuestionIndex + 1;

        $stmt = $conn->prepare('UPDATE game_sessions SET current_question_index = ?, question_start_time = NULL WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('ii', $nextIndex, $session_id);
            $stmt->execute();
            $stmt->close();
        }

        $config = clear_question_resolution($config);
        persist_room_config($conn, $session_id, $config);

        $resetPlayersSql = $hasLastAnswerText
            ? 'UPDATE game_session_players SET has_answered_current_question = 0, last_answer_correct = NULL, last_answer_text = NULL WHERE session_id = ?'
            : 'UPDATE game_session_players SET has_answered_current_question = 0, last_answer_correct = NULL WHERE session_id = ?';

        $stmt = $conn->prepare($resetPlayersSql);
        if ($stmt) {
            $stmt->bind_param('i', $session_id);
            $stmt->execute();
            $stmt->close();
        }

        foreach ($players as &$player) {
            $player['has_answered'] = false;
            $player['last_correct'] = null;
            $player['last_answer_text'] = null;
        }
        unset($player);

        if ($nextIndex >= count($decodedQuestions) || $nextIndex >= $totalQuestions) {
            $stmt = $conn->prepare("UPDATE game_sessions SET status = 'complete' WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param('i', $session_id);
                $stmt->execute();
                $stmt->close();
            }
            $roomStatus = 'complete';
        }

        $currentQuestionIndex = $nextIndex;
        $currentQuestion = null;
        $questionStartTime = null;
        $winnerUserId = 0;
    }
} elseif ($roomStatus === 'in_game' && $currentQuestionIndex >= $totalQuestions) {
    $stmt = $conn->prepare("UPDATE game_sessions SET status = 'complete' WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param('i', $session_id);
        $stmt->execute();
        $stmt->close();
    }
    $roomStatus = 'complete';
}

echo json_encode([
    'success' => true,
    'server_time_ms' => $serverNowMs,
    'room' => [
        'code' => $room_code,
        'status' => $roomStatus,
        'is_host' => ($host_id === $user_id),
        'config' => room_public_config($config),
        'countdown' => $roomSync['countdown'],
    ],
    'combat' => [
        'current_question_index' => $currentQuestionIndex,
        'total_questions' => $totalQuestions,
        'question' => $currentQuestion,
        'question_start_time_ms' => $questionStartTime,
        'question_time_limit_ms' => $questionTimeLimitMs,
        'time_remaining_ms' => $timeRemainingMs,
        'answers_locked' => $answersLocked,
        'winner_player_id' => $winnerUserId ? identity_public_id($conn,$winnerUserId) : null,
        'resolved_at_ms' => $resolvedAtMs,
    ],
    'players' => $players,
]);

$conn->close();
?>

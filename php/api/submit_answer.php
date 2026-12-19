<?php
require_once __DIR__.'/../includes/room_balance.php';
if (!session_id()) {
    session_start();
}
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/combat_room_helpers.php';
require_once __DIR__ . '/../includes/room_catalog.php';
require_once __DIR__ . '/../includes/economia.php';
economia_bootstrap($conn);

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    $data = $_POST;
}

$room_code = strtoupper(trim((string)($data['room_code'] ?? '')));
$answer = isset($data['answer']) ? trim((string)$data['answer']) : '';

if ($room_code === '') {
    echo json_encode(['success' => false, 'message' => 'Codigo de sala requerido']);
    exit;
}

$hasLastAnswerText = game_session_players_has_last_answer_text($conn);

try {
    $conn->begin_transaction();

    $stmt = $conn->prepare('SELECT id, status, config, current_question_index, questions_json, question_start_time FROM game_sessions WHERE room_code = ? LIMIT 1 FOR UPDATE');
    if (!$stmt) {
        throw new RuntimeException('No se pudo bloquear la sala');
    }
    $stmt->bind_param('s', $room_code);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        $stmt->close();
        throw new RuntimeException('Sala no encontrada');
    }

    $row = $result->fetch_assoc();
    $stmt->close();

    $session_id = (int)$row['id'];
    $roomStatus = (string)$row['status'];
    $config = decode_room_config($row['config'] ?? '{}');
    $currentQuestionIndex = (int)$row['current_question_index'];
    $questionsJson = (string)($row['questions_json'] ?? '');

    if ($roomStatus !== 'in_game') {
        throw new RuntimeException('La partida ya terminó.');
    }

    $serverNowMs = (int)round(microtime(true)*1000);
    $start = (int)$row['question_start_time'];
    $duration = max(1,(int)($config['tiempo_por_pregunta']??20))*1000;
    if (($data['match_id']??null)!==($config['match_id']??'') || ($data['index']??null)!==$currentQuestionIndex) {
        throw new RuntimeException('La ronda ya cambió.');
    }
    if (!$start || $serverNowMs >= $start+$duration || isset($config['round_end'])) {
        throw new RuntimeException('Se acabó el tiempo.');
    }
    if ($questionsJson === '') {
        throw new RuntimeException('No hay preguntas disponibles');
    }

    if (is_question_resolved_by_correct_answer($config, $currentQuestionIndex)) {
        throw new RuntimeException('Tu rival ya acertó.');
    }

    $stmt = $conn->prepare('SELECT has_answered_current_question, score, lives FROM game_session_players WHERE session_id = ? AND user_id = ? LIMIT 1 FOR UPDATE');
    if (!$stmt) {
        throw new RuntimeException('No se pudo bloquear al jugador');
    }
    $stmt->bind_param('ii', $session_id, $user_id);
    $stmt->execute();
    $playerResult = $stmt->get_result();
    if ($playerResult->num_rows === 0) {
        $stmt->close();
        throw new RuntimeException('No eres parte de esta sala');
    }

    $playerRow = $playerResult->fetch_assoc();
    $stmt->close();

    if ($playerRow['lives']!==null && (int)$playerRow['lives']<=0) throw new RuntimeException('No te quedan vidas.');
    $rivals = gp_rows($conn,'SELECT COUNT(*) n FROM game_session_players WHERE session_id=? AND user_id<>?',[$session_id,$user_id]);
    if (!(int)$rivals[0]['n']) throw new RuntimeException('La partida ya terminó.');
    $hasAnswered = (bool)$playerRow['has_answered_current_question'];
    $currentScore = (int)$playerRow['score'];

    if ($hasAnswered) {
        throw new RuntimeException('Ya has respondido esta pregunta');
    }

    $questions = rs_decode_game($questionsJson);
    if (!is_array($questions) || !isset($questions[$currentQuestionIndex])) {
        throw new RuntimeException('Pregunta no disponible');
    }

    $currentQuestion = $questions[$currentQuestionIndex];
    $correctAnswer = trim((string)($currentQuestion['respuesta_correcta'] ?? ''));
    if ($correctAnswer === '') {
        throw new RuntimeException('La pregunta no tiene una respuesta valida');
    }

    if (!in_array($answer,$currentQuestion['opciones'],true)) throw new RuntimeException('Opción no válida.');
    $isCorrect = ($answer === $correctAnswer);
    $fast = !empty($config['bonus_velocidad']) && ($serverNowMs-$start)*2<$duration;
    $award = $isCorrect ? ($fast ? 15 : 10) : 0;
    rb_answer($conn,$config,$currentQuestionIndex,$user_id,$isCorrect,$serverNowMs-$start);
    $newScore = $currentScore + $award;
    $correctValue = $isCorrect ? 1 : 0;

    $updateSql = $hasLastAnswerText
        ? 'UPDATE game_session_players SET score = ?, has_answered_current_question = 1, last_answer_correct = ?, last_answer_text = ? WHERE session_id = ? AND user_id = ?'
        : 'UPDATE game_session_players SET score = ?, has_answered_current_question = 1, last_answer_correct = ? WHERE session_id = ? AND user_id = ?';

    $stmt = $conn->prepare($updateSql);
    if (!$stmt) {
        throw new RuntimeException('No se pudo guardar la respuesta');
    }

    if ($hasLastAnswerText) {
        $stmt->bind_param('iisii', $newScore, $correctValue, $answer, $session_id, $user_id);
    } else {
        $stmt->bind_param('iiii', $newScore, $correctValue, $session_id, $user_id);
    }

    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('No se pudo guardar la respuesta');
    }
    $stmt->close();

    if ($isCorrect) {
        $config['award'] = $award;
        $config['hits'] = 1 + ($config['hits']??0);
        $config = mark_question_resolved($config, $currentQuestionIndex, $user_id, $serverNowMs);
        $wisdom=0;
        // Only legacy rounds still issue wisdom immediately. No score-to-rank conversion.
        if(empty($config['balanceV'])){
            $sabiduriaCorrecta = economia_get_config($conn, 'sabiduria_respuesta_correcta', 2);
            ach_q($conn,'SELECT id FROM users WHERE id=? FOR UPDATE',[$user_id]);
            $used=(int)gp_rows($conn,"SELECT SUM(delta) n FROM growth_log WHERE user_id=? AND source='room' AND resource='sabiduria' AND created_at>=CURRENT_DATE",[$user_id])[0]['n'];
            $GLOBALS['gp_operation']="room-{$config['match_id']}-$currentQuestionIndex";
            $wisdom = max(0,min($sabiduriaCorrecta,economia_get_config($conn,'sala_tope',20)-$used));
            if (!ganarSabiduria($conn,$user_id,$wisdom,'Respuesta correcta en sala '.$room_code)) $wisdom = 0;
        }
        $totals = $config['totals'][$user_id] ?? ['hits'=>0,'bonus'=>0,'wisdom'=>0];
        $totals['hits']++;
        $totals['bonus'] += $award - 10;
        $totals['wisdom'] += $wisdom;
        $config['totals'][$user_id] = $totals;
        if (!persist_room_config($conn, $session_id, $config)) {
            throw new RuntimeException('No se pudo cerrar la pregunta');
        }

    } elseif ($playerRow['lives']!==null) {
        ach_q($conn,'UPDATE game_session_players SET lives=GREATEST(0,lives-1) WHERE session_id=? AND user_id=?',[$session_id,$user_id]);
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'correct' => $isCorrect,
        'award' => $award,
        'score' => $newScore,
        'question_locked' => $isCorrect,
        'winner_player_id' => $isCorrect ? identity_public_id($conn,$user_id) : null,
    ]);
} catch (Throwable $e) {
    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        error_log('submit_answer: rollback failed: ' . $rollbackError->getMessage());
    }

    $message = $e instanceof RuntimeException
        ? $e->getMessage()
        : 'No se pudo enviar la respuesta';

    error_log('submit_answer: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $message]);
}

$conn->close();
?>

<?php
require_once __DIR__.'/../includes/room_balance.php';
if (!session_id()) {
    session_start();
}
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/combat_room_helpers.php';
require_once __DIR__.'/../includes/characters.php';
require_once __DIR__.'/../includes/room_questions.php';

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

$conn->begin_transaction();
$stmt = $conn->prepare('SELECT id, host_id, status, config, current_question_index, questions_json, combat_start_time, question_start_time FROM game_sessions WHERE room_code = ? LIMIT 1 FOR UPDATE');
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
$serverNowMs = (int)round(microtime(true)*1000);
// La fila de la sala está bloqueada. Cada jugador se cuenta una vez, incluso con varias pestañas.
if ($roomStatus==='loading' && isset($config['arrivals']) && !isset($config['arrivals'][$user_id])) {
    $config['arrivals'][$user_id] = true;
    $members = $conn->prepare('SELECT COUNT(*) FROM game_session_players WHERE session_id=?');
    $members->execute([$session_id]);
    $expected = (int)$members->get_result()->fetch_row()[0];
    $members->close();
    if (count($config['arrivals']) >= $expected || $serverNowMs >= $config['countdown_started_at_ms']) {
        unset($config['arrivals']);
        $config['countdown_started_at_ms'] = min($config['countdown_started_at_ms'], $serverNowMs);
        $config['countdown_end_at_ms'] = $config['countdown_started_at_ms'] + $config['countdown_duration_ms'];
    }
    persist_room_config($conn,$session_id,$config);
}
$roomSync = sync_room_loading_state($conn, $session_id, $roomStatus, $config, $serverNowMs);
$roomStatus = $roomSync['status'];
$config = $roomSync['config'];

if(!empty($config['balanceV']) && in_array($roomStatus,['loading','in_game'],true)
    && ($config['seen'][$user_id]??0)<=time()-10){
    $config['seen'][$user_id]=time();
    persist_room_config($conn,$session_id,$config);
}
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
$memberLives=[];
$art = array_column(character_catalog(),'assets','id');
while ($player = $playersResult->fetch_assoc()) {
    $memberLives[(int)$player['user_id']]=$player['lives']===null||(int)$player['lives']>0;
    $players[] = [
        'player_id' => $player['player_id'],
        'name' => (string)$player['username'],
        'portrait' => $art[$player['avatar']]['portrait'] ?? $art['peregrino']['portrait'],
        'still' => $art[$player['avatar']]['still'] ?? $art['peregrino']['still'],
        'totals' => $config['totals'][$player['user_id']] ?? ['hits'=>0,'bonus'=>0,'wisdom'=>0],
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

$decodedQuestions = rs_decode_game($questionsJson);
if (!is_array($decodedQuestions)) {
    $decodedQuestions = [];
}

$reviewMs = 10000;
$totalQuestions = count($decodedQuestions);
$currentQuestion = null;
$answersLocked = false;
$winnerUserId = 0;
$resolvedAtMs = 0;
$timeRemainingMs = 0;
$canPlay = static fn($p)=>$p['lives']===null || $p['lives']>0;

if ($roomStatus==='in_game' && isset($decodedQuestions[$currentQuestionIndex])) {
    if (!$questionStartTime) {
        $questionStartTime = $serverNowMs;
        $conn->prepare('UPDATE game_sessions SET question_start_time=? WHERE id=?')->execute([$questionStartTime,$session_id]);
    }
    $timeRemainingMs = max(0,$questionStartTime+$questionTimeLimitMs-$serverNowMs);
    $winnerUserId = get_resolved_by_user_id($config,$currentQuestionIndex);
    $active = array_filter($players,$canPlay);
    $pending = array_filter($active,static fn($p)=>!$p['has_answered']);
    $alone = count($players)<2;
    // Un fallo deja a los demás el tiempo restante, incluso con una sola vida rival.
    $answersLocked = $winnerUserId || !$pending || !$timeRemainingMs || $alone || isset($config['round_end']);
    if ($answersLocked && !isset($config['round_end'])) {
        $config['round_end'] = $alone ? 'left' : ($winnerUserId ? 'hit' : ($pending ? 'timeout':'miss'));
        $config['resolved_at_ms'] = $serverNowMs;
        persist_room_config($conn,$session_id,$config);
    }
    $resolvedAtMs = (int)($config['resolved_at_ms']??0);
    if ($answersLocked && $serverNowMs >= $resolvedAtMs+$reviewMs) {
        $currentQuestionIndex++;
        $goal = ($config['mode']??'')==='cooperativo' && ($config['hits']??0)>=$config['objetivo_aciertos'];
        if ($currentQuestionIndex >= $totalQuestions || $goal || count($active)<2) {
            rb_settle($conn,$session_id,$config,$memberLives);
            persist_room_config($conn,$session_id,$config);
            foreach(array_keys($memberLives) as $k=>$uid){
                if(isset($config['totals'][$uid]))$players[$k]['totals']=$config['totals'][$uid];
            }
            $roomStatus = 'complete';
            $conn->prepare("UPDATE game_sessions SET status='complete',current_question_index=?,question_start_time=NULL WHERE id=?")
                ->execute([$currentQuestionIndex,$session_id]);
        } else {
            $config = clear_question_resolution($config);
            $conn->prepare('UPDATE game_sessions SET current_question_index=?,question_start_time=?,config=? WHERE id=?')
                ->execute([$currentQuestionIndex,$serverNowMs,json_encode($config,JSON_THROW_ON_ERROR),$session_id]);
            $reset = 'UPDATE game_session_players SET has_answered_current_question=0,last_answer_correct=NULL';
            if ($hasLastAnswerText) $reset .= ',last_answer_text=NULL';
            $conn->prepare($reset.' WHERE session_id=?')->execute([$session_id]);
            foreach ($players as &$p) {
                $p['has_answered']=false;
                $p['last_correct']=$p['last_answer_text']=null;
            }
            unset($p);
            $winnerUserId = $resolvedAtMs = 0;
            $answersLocked = false;
            $questionStartTime = $serverNowMs;
            $timeRemainingMs = $questionTimeLimitMs;
        }
    }
    if ($roomStatus==='in_game') {
        $q = $decodedQuestions[$currentQuestionIndex];
        $currentQuestion = [
            'index'=>$currentQuestionIndex,'total'=>$totalQuestions,'question'=>$q['pregunta'],'options'=>$q['opciones'],
            'difficulty'=>$q['dificultad']??'media',
            'category'=>ROOM_CATEGORIES[$q['tipo']??'']??'Sala','testament'=>($q['testamento']??'')==='nuevo'?'NT':'AT',
        ];
        if ($answersLocked) {
            $currentQuestion['correct_answer']=$q['respuesta_correcta'];
            $currentQuestion['justification']=$q['justificacion']??'';
            $currentQuestion['reference']=$q['referencia']??'';
        } elseif (!empty($config['activar_poderes'])) {
            // La ayuda es estable si se recarga la página.
            $others = array_values(array_diff($q['opciones'],[$q['respuesta_correcta']]));
            $keep = $others[crc32($config['match_id'].'-'.$currentQuestionIndex)%count($others)];
            $currentQuestion['half']=array_values(array_diff($others,[$keep]));
            $currentQuestion['hint']=isset($q['formato'])
                ? 'La respuesta empieza por «'.mb_strtoupper(mb_substr($q['respuesta_correcta'],0,1)).'».'
                : (($q['tipo']??'')==='versiculos'
                ? 'Busca el capítulo '.preg_replace('/.* (\d+):.*/','$1',$q['referencia'])
                : 'Lee '.($q['referencia']??'el pasaje'));
        }
    }
}
if($roomStatus==='complete')$config['myRoomBalance']=rb_wallet($conn,$user_id);
$conn->commit();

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
        'review_ms' => $reviewMs,
        'winner_player_id' => $winnerUserId ? identity_public_id($conn,$winnerUserId) : null,
        'resolved_at_ms' => $resolvedAtMs,
    ],
    'players' => $players,
]);

$conn->close();
?>

<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

if (!session_id()) session_start();
header('Content-Type: application/json; charset=utf-8');

// Incluir conexión a base de datos
require_once __DIR__ . '/../includes/db.php';

require_once __DIR__ . '/../includes/economia.php';
economia_bootstrap($conn);
require_once __DIR__.'/../includes/characters.php';
require_once __DIR__.'/../includes/stories.php';
header_remove('Access-Control-Allow-Origin');



// Obtener datos del cuerpo de la solicitud (JSON)
$input = file_get_contents('php://input');
$data = json_decode($input, true);
if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

// A public or internal ID is not a credential. Only the authenticated session owns progress.
$userId = null;
if (isset($_SESSION['user_id'])) {
    $userId = (int)$_SESSION['user_id'];
}

if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}
$levelId = isset($data['level']) ? (int)$data['level'] : 0;

header('Cache-Control: no-store, private');
$attempt=(string)($data['attempt_id']??'');
if($_SERVER['REQUEST_METHOD']!=='POST'||!campaign_csrf_ok()||!preg_match('/^[a-f0-9]{64}$/D',$attempt)||!isset($data['correct_answers'])||filter_var($data['correct_answers'],FILTER_VALIDATE_INT)===false||(int)$data['correct_answers']<0||(int)$data['correct_answers']>10||$levelId<1){http_response_code(400);echo json_encode(['success'=>false,'message'=>'Partida inválida. Vuelve a abrir el nivel.']);exit;}
$conn->begin_transaction();
try {
$lock=$conn->prepare('SELECT level FROM users WHERE id=? FOR UPDATE');$lock->bind_param('i',$userId);$lock->execute();$maxLevel=(int)$lock->get_result()->fetch_assoc()['level'];
$receipt=$conn->prepare('SELECT payload FROM level_result_receipts WHERE user_id=? AND attempt_id=?');$receipt->bind_param('is',$userId,$attempt);$receipt->execute();$prior=$receipt->get_result()->fetch_assoc();
if($prior){$conn->commit();echo $prior['payload'];exit;}
$run=st_attempt($conn,$userId,$attempt);
st_check($run['level']===$levelId&&$levelId<=$maxLevel);
$answers=$run['answers'];
st_check(!$run['lives']||count($answers)===$run['count'],'El nivel aún no termina.');
$data['lost']=!$run['lives'];
$verified=0;foreach($answers as $i=>$answer){if(!is_string($answer)||!in_array($answer,$run['questions'][$i]['opciones'],true)){throw new RuntimeException('Invalid answer');}$verified+=(int)($answer===$run['questions'][$i]['respuesta_correcta']);}
$data['correct_answers']=$verified;
$run['wisdom_result'] = wisdom_result($run, $answers);
$beforeCharacters=array_column(array_filter(character_collection($conn,$userId,false),fn($c)=>$c['state']!=='locked'),'id');
// Remover total_questions ya que siempre son 10

// Calcular estrellas basado en aciertos (10 preguntas por nivel)
if (isset($data['correct_answers'])) {
    $correctAnswers = (int)$data['correct_answers'];
    // Sistema de medias estrellas
    if ($correctAnswers == 10) {
        $stars = 3.0;
    } elseif ($correctAnswers == 9) {
        $stars = 2.5;
    } elseif ($correctAnswers == 8) {
        $stars = 2.0;
    } elseif ($correctAnswers == 7) {
        $stars = 1.5;
    } elseif ($correctAnswers == 6) {
        $stars = 1.0;
    } elseif ($correctAnswers == 5) {
        $stars = 0.5;
    } else {
        $stars = 0.0;
    }
} else {
    $stars = isset($data['stars']) ? (float)$data['stars'] : 0.0;
}

if(!empty($data['lost']))$stars=0.0;
// Calcular puntos y XP
$existing = null;
$pointsAwarded = 0;
$xpEarned = 0;
$isFirstTime = false;

if (isset($data['correct_answers'])) {
    // Verificar si es primera vez
    $stmt = $conn->prepare("SELECT stars FROM user_level_progress WHERE user_id = ? AND level_id = ?");
    $stmt->bind_param("ii", $userId, $levelId);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing = $result->fetch_assoc();
    $stmt->close();

    $isFirstTime = empty($existing) || (float)$existing['stars']===0.0;
    $GLOBALS['gp_operation']=$attempt;

    $rules=economy_read($conn);
    $payout=economy_payout($rules,$stars,$isFirstTime?null:(float)$existing['stars']);
    $pointsAwarded=$payout['points'];
    require_once __DIR__.'/../includes/vault.php';
    $xpEarned=wt_campaign($conn,$userId,(int)$payout['xp']);
} else {
    $pointsAwarded = isset($data['points']) ? (int)$data['points'] : 0;
    $xpEarned = isset($data['xp']) ? (int)$data['xp'] : 0;
}

if ($levelId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Nivel inválido']);
    exit;
}

// Determinar estrellas y puntos a guardar
$starsToSave = $stars;
$scoreToSave = $pointsAwarded; // Ahora score es los puntos awarded

// Si ya existe, mantener el mejor resultado
if ($existing) {
    if ($existing['stars'] > $stars) {
        $starsToSave = $existing['stars'];
        // Si mantenemos estrellas anteriores, no award puntos de nuevo
        $scoreToSave = 0;
        $xpEarned = 0; // Tampoco XP
    }
    // Para puntos, siempre mantener el mayor acumulado? No, puntos son awarded por completion
    // Pero según lógica, puntos solo primera vez o bonus
}

// 2. Guardar o actualizar en user_level_progress
$stmt = $conn->prepare("INSERT INTO user_level_progress (user_id, level_id, stars, score, completed_at) VALUES (?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE stars = GREATEST(stars, VALUES(stars)), score = score + VALUES(score), completed_at = NOW()");
$stmt->bind_param("iidi", $userId, $levelId, $starsToSave, $scoreToSave);
$saved = $stmt->execute();
$stmt->close();

if ($saved) {
    // 3. Actualizar nivel máximo (XP/Puntos se registran con helper de economía)
    $stmt = $conn->prepare("SELECT level FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    $userRow = $res->fetch_assoc();
    $stmt->close();
    
    $currentMaxLevel = $userRow['level'] ?? 1;
    $newMaxLevel = $currentMaxLevel;
    
    // Si completó el nivel actual (al menos 1 estrella), desbloquear el siguiente
    if ($stars > 0 && $levelId == $currentMaxLevel) {
        $newMaxLevel = $currentMaxLevel + 1;
    }
    
    $stmt = $conn->prepare("UPDATE users SET level = ? WHERE id = ?");
    $stmt->bind_param("ii", $newMaxLevel, $userId);
    $stmt->execute();
    $stmt->close();

    require_once __DIR__.'/../includes/progression_campaign.php';
    $before=(float)($existing['stars']??0);
    registrarPuntosNivel($conn,$userId,$levelId,$pointsAwarded);
    ganarXP($conn,$userId,(int)$xpEarned,'Nivel '.$levelId);
    $breakdown=gp_campaign($conn,$userId,$levelId,$stars,$before,$rules,$run,$attempt);
    $sabiduriaEarned=array_sum($breakdown);
    // 4. ACTUALIZAR RACHA DE VICTORIAS (solo si sacó exactamente 3 estrellas completas)
    if ($stars == 3.0) {
        // Obtener racha actual
        $stmt = $conn->prepare("SELECT current_streak, best_streak, last_level_id FROM user_win_streaks WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $streakData = $result->fetch_assoc();
        $stmt->close();

        if (!$streakData) {
            // Crear registro inicial de racha
            $stmt = $conn->prepare("INSERT INTO user_win_streaks (user_id, current_streak, best_streak, last_level_id, last_win_date) VALUES (?, 1, 1, ?, NOW())");
            $stmt->bind_param("ii", $userId, $levelId);
            $stmt->execute();
            $stmt->close();
        } else {
            // Verificar si es un nivel diferente (evitar contar el mismo nivel múltiples veces)
            if ($streakData['last_level_id'] != $levelId) {
                $newStreak = $streakData['current_streak'] + 1;
                $bestStreak = max($newStreak, $streakData['best_streak']);

                $stmt = $conn->prepare("UPDATE user_win_streaks SET current_streak = ?, best_streak = ?, last_level_id = ?, last_win_date = NOW() WHERE user_id = ?");
                $stmt->bind_param("iiii", $newStreak, $bestStreak, $levelId, $userId);
                $stmt->execute();
                $stmt->close();


            }
        }
    } elseif ($stars >= 0.5) {
        // Si completó pero con menos de 3 estrellas completas, resetear racha
        $stmt = $conn->prepare("UPDATE user_win_streaks SET current_streak = 0, last_level_id = ?, last_win_date = NOW() WHERE user_id = ?");
        if ($stmt) {
            $stmt->bind_param("ii", $levelId, $userId);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    $newAchievements=ach_level($conn,$userId,$levelId,$attempt,$stars,$existing,$run,$answers);
    $result = [
        'achievements' => $newAchievements,
        'success' => true,
        'attempt_stars' => $stars,
        'previous_stars' => (float)($existing['stars']??0),
        'first_completion' => $isFirstTime,
        'improved' => $stars>(float)($existing['stars']??0),
        'previous_max_level' => $currentMaxLevel,
        'new_level_unlocked' => $newMaxLevel>$currentMaxLevel,
        'book_completed' => $newMaxLevel>$currentMaxLevel && $levelId%30===0,
        'correct_answers' => $correctAnswers,
        'answered' => count($answers),
        'lost' => !empty($data['lost']),
        'wisdom_challenge' => $run['wisdom_result'],
        'level' => $levelId,
        'stars' => $starsToSave,
        'passed' => $stars >= 0.5,
        'new_max_level' => $newMaxLevel,
        'xp_earned' => (int)$xpEarned,
        'points_earned' => $pointsAwarded,
        'wisdom_sources'=>$breakdown, 'operation'=>$attempt,
        'sabiduria_earned' => $sabiduriaEarned
    ];
    $result['characters_available']=array_values(array_map(fn($c)=>['id'=>$c['id'],'name'=>$c['name']],array_filter(character_collection($conn,$userId,false),fn($c)=>$c['state']==='claimable'&&!in_array($c['id'],$beforeCharacters,true))));
    $result['used_aids']=!empty($run['uses']);
    ach_q($conn,"UPDATE story_runs SET status='finished',payload=? WHERE user_id=? AND attempt=?",[st_json(['uses'=>$run['uses'],'effects'=>$run['effects'],'lives'=>$run['lives']]),$userId,$attempt]);
    st_event($conn,$userId,'finish-'.$attempt,'aid_result',['level'=>$levelId,'assisted'=>$result['used_aids'],'stars'=>$stars]);
    $result['streak']=(int)(ach_state($conn,$userId)['perfect_current']??0);
    if($result['passed']&&ds_rules($conn)['resetWin']&&!ds_active($conn,$userId,time()))ds_set_cycle($conn,$userId,0);
    $payload=json_encode($result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $q=$conn->prepare('INSERT INTO level_result_receipts(user_id,attempt_id,level_id,payload) VALUES(?,?,?,?)');$q->bind_param('isis',$userId,$attempt,$levelId,$payload);$q->execute();$conn->commit();echo $payload;
} else {
    echo json_encode(['success' => false, 'message' => 'Error al guardar progreso: ' . $conn->error]);
}

}catch(DomainException $e){$conn->rollback();http_response_code(409);echo st_json(['success'=>false,'message'=>$e->getMessage()]);}
catch(Throwable $e){$conn->rollback();error_log('Level result: '.$e->getMessage());http_response_code(500);echo json_encode(['success'=>false,'message'=>'No pudimos confirmar el resultado. Puedes reintentar con seguridad.']);}
$conn->close();
?>

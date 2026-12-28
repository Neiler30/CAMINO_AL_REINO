<?php
require_once __DIR__ . '/economia.php';

function daily_reward_days(): array {
    return ['monday','tuesday','wednesday','thursday','friday','saturday','sunday'];
}
function daily_reward_catalog(?mysqli $db=null): array {
    return economy_calendar($db?economy_read($db):economy_defaults());
}
function daily_reward_clock(?DateTimeImmutable $at = null): array {
    $now = ($at ?? new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->setTimezone(new DateTimeZone('America/Bogota'));
    return ['now'=>$now,'day'=>(int)$now->format('N'),'date'=>$now->format('Y-m-d'),'week'=>$now->modify('monday this week')->format('Y-m-d'),'next'=>$now->modify('tomorrow')->setTime(0,0)];
}
function daily_reward_wallet(mysqli $conn, int $userId, bool $lock = false): array {
    $stmt = $conn->prepare('SELECT xp, points, sabiduria, level FROM users WHERE id = ?' . ($lock ? ' FOR UPDATE' : ''));
    $stmt->bind_param('i',$userId);$stmt->execute();$row=$stmt->get_result()->fetch_assoc();$stmt->close();
    if (!$row) throw new RuntimeException('Usuario no disponible');
    return array_map('intval',$row);
}
function daily_reward_week(mysqli $conn, int $userId, string $week, bool $lock = false): array {
    $stmt=$conn->prepare('SELECT * FROM daily_rewards WHERE user_id = ? AND week_start = ?'.($lock?' FOR UPDATE':''));
    $stmt->bind_param('is',$userId,$week);$stmt->execute();$row=$stmt->get_result()->fetch_assoc();$stmt->close();
    return $row ?: array_merge(['user_id'=>$userId,'week_start'=>$week,'bonus_claimed'=>0],array_fill_keys(daily_reward_days(),0));
}
function daily_reward_snapshot(mysqli $conn, int $userId, ?DateTimeImmutable $at = null): array {
    $clock=daily_reward_clock($at);$days=daily_reward_days();$rules=economy_read($conn);$catalog=economy_calendar($rules);
    $wallet=daily_reward_wallet($conn,$userId);$week=daily_reward_week($conn,$userId,$clock['week']);
    $claimed=0;$missed=0;$firstSix=true;
    foreach($days as $i=>$day){$claimed+=(int)(bool)$week[$day];if($i+1<$clock['day']&&!$week[$day])$missed++;if($i<6&&!$week[$day])$firstSix=false;}
    $today=!$week[$days[$clock['day']-1]];$bonus=$clock['day']===7&&$firstSix&&!$week['bonus_claimed'];
    $bonusReward=economy_week($rules);
    $available=['points'=>$today?$catalog[$clock['day']]['points']:0,'xp'=>$today?$catalog[$clock['day']]['xp']:0,'sabiduria'=>0];
    if($bonus)foreach($bonusReward as $key=>$value)$available[$key]+=$value;
    return [
        'success'=>true,'user_id'=>$userId,'server_date'=>$clock['date'],'server_now'=>$clock['now']->format(DATE_ATOM),'timezone'=>'America/Bogota',
        'week_start'=>$clock['week'],'next_reset_at'=>$clock['next']->format(DATE_ATOM),'reset_seconds'=>$clock['next']->getTimestamp()-$clock['now']->getTimestamp(),
        'week_data'=>$week,'current_day'=>$clock['day'],'can_claim_today'=>$today,'can_claim_bonus'=>$bonus,
        'current_reward'=>$catalog[$clock['day']],'available_reward'=>$available,'bonus_reward'=>$bonusReward,
        'bonus_status'=>$week['bonus_claimed']?'claimed':($bonus?'available':($missed?'missed':'in_progress')),
        'claimed_days'=>$claimed,'missed_days'=>$missed,'day_rewards'=>array_values($catalog),
        'day_names'=>['Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'],'wallet'=>$wallet
    ];
}
function daily_reward_claim(mysqli $conn, int $userId, ?DateTimeImmutable $at = null): array {
    $clock=daily_reward_clock($at);$days=daily_reward_days();
    $conn->begin_transaction();
    try {
        // Serialize claims across all sessions, including the first day of a week.
        $previous=daily_reward_wallet($conn,$userId,true);$rules=economy_read($conn);$week=daily_reward_week($conn,$userId,$clock['week'],true);
        $column=$days[$clock['day']-1];$claimDay=!$week[$column];$firstSix=true;
        foreach(array_slice($days,0,6) as $day)if(!$week[$day])$firstSix=false;
        $bonus=$clock['day']===7&&$firstSix&&!$week['bonus_claimed'];
        $earned=daily_reward_credit_locked($conn,$userId,$clock,$week,$rules,$claimDay,$bonus);
        $state=daily_reward_snapshot($conn,$userId,$clock['now']);$conn->commit();
        return ['success'=>true,'already_claimed'=>!$claimDay&&!$bonus,'points_earned'=>$earned['points'],'xp_earned'=>$earned['xp'],'sabiduria_earned'=>$earned['sabiduria'],'bonus_claimed'=>$bonus,'day'=>$clock['day'],'wallet'=>$state['wallet'],'previous_wallet'=>$previous,'state'=>$state];
    } catch(Throwable $e){$conn->rollback();throw $e;}
}

// Both callers hold the account and week locks. The caller owns commit/rollback.
function daily_reward_credit_locked(mysqli $conn,int $userId,array $clock,array $week,array $rules,bool $claimDay,bool $bonus):array {
    $column=daily_reward_days()[$clock['day']-1];
    $catalog=economy_calendar($rules);
    if (($claimDay && $week[$column]) || ($bonus && $week['bonus_claimed'])) {
        throw new DomainException('Este premio ya fue entregado.');
    }
    if(!isset($week['id'])){
        $stmt=$conn->prepare('INSERT INTO daily_rewards (user_id, week_start) VALUES (?, ?)');
        $stmt->bind_param('is',$userId,$clock['week']);$stmt->execute();$stmt->close();
    }
    $earned=['points'=>$claimDay?$catalog[$clock['day']]['points']:0,'xp'=>$claimDay?$catalog[$clock['day']]['xp']:0,'sabiduria'=>0];
    if($bonus)foreach(economy_week($rules) as $k=>$v)$earned[$k]+=$v;
    if($claimDay||$bonus){
        if($earned['points']&&!registrarPuntosNivel($conn,$userId,0,$earned['points']))throw new RuntimeException('No se pudieron guardar los puntos');
        if($earned['xp']&&!ganarXP($conn,$userId,$earned['xp'],'Recompensa diaria '.$clock['date']))throw new RuntimeException('No se pudo guardar la experiencia');
        if($earned['sabiduria']&&!ganarSabiduria($conn,$userId,$earned['sabiduria'],'Bonus semanal '.$clock['week']))throw new RuntimeException('No se pudo guardar la sabiduría');
        // The column is from a fixed server-side list, never a request value.
        $fields=$claimDay?["$column = 1"]:[];
        if($bonus)$fields[]='bonus_claimed = 1';
        $stmt=$conn->prepare('UPDATE daily_rewards SET '.implode(', ',$fields).' WHERE user_id = ? AND week_start = ?');
        $stmt->bind_param('is',$userId,$clock['week']);$stmt->execute();$stmt->close();
    }
    return $earned;
}

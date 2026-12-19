<?php
declare(strict_types=1);
require_once __DIR__.'/balance.php';

function rb_day():string {
    return (new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('Y-m-d');
}
function rb_options(array $rules,string $mode,bool $requested):array {
    $available=$rules['enabled']&&!in_array($mode,$rules['disabled'],true);
    return ['on'=>$available&&$requested,'rate'=>$rules['rate'],'cap'=>$rules['cap'],'min'=>$rules['minPlayers']];
}
// The session is locked first, then the match, then users in ascending order.
function rb_start(mysqli $db,int $session,array &$cfg):void {
    $rules=bal_rules($db);
    $ranking=rb_options($rules,$cfg['mode'],!empty($cfg['ranking']['on']));
    $ids=array_map('intval',array_column(gp_rows($db,'SELECT user_id FROM game_session_players WHERE session_id=? ORDER BY user_id FOR UPDATE',[$session]),'user_id'));
    if(count(array_unique($ids))!==count($ids)||count($ids)<2)throw new DomainException('Se necesitan cuentas distintas.');
    if($ranking['on']&&($cfg['ranking']!=$ranking||count($ids)<$ranking['min']))
        throw new DomainException('Revisa los puntos de ranking y el mínimo de participantes en Ajustar.');
    $cfg['ranking']=$ranking;
    $cfg['balanceV']=1;
    $cfg['seen']=[];
    unset($cfg['void']);
    ach_q($db,'INSERT INTO room_balance(match_id,session_id,mode,ranked,roster,rules) VALUES(?,?,?,?,?,?)',
        [$cfg['match_id'],$session,$cfg['mode'],(int)$ranking['on'],implode(',',$ids),json_encode($ranking,JSON_THROW_ON_ERROR)]);
}
function rb_answer(mysqli $db,array $cfg,int $i,int $uid,bool $hit,int $elapsed):void {
    if(empty($cfg['balanceV']))return;
    ach_q($db,'INSERT INTO room_receipts(match_id,round_num,user_id,hit,elapsed_ms) VALUES(?,?,?,?,?)',
        [$cfg['match_id'],$i,$uid,(int)$hit,max(0,$elapsed)]);
}
function rb_abandon(mysqli $db,int $session):void {
    ach_q($db,"UPDATE room_balance SET state='abandoned' WHERE session_id=? AND state='playing'",[$session]);
}
function rb_settle(mysqli $db,int $session,array &$cfg,array $members):void {
    if(empty($cfg['balanceV']))return; // Pre-migration matches have already received their credits.
    $id=$cfg['match_id'];
    $match=gp_rows($db,'SELECT * FROM room_balance WHERE match_id=? AND session_id=? FOR UPDATE',[$id,$session])[0]??null;
    if(!$match||$match['state']!=='playing'){
        $cfg['void']=!$match||$match['state']!=='finished';
        return;
    }
    $ids=array_keys($members);
    sort($ids,SORT_NUMERIC);
    $absent=false;
    foreach($members as $uid=>$alive){
        if($alive&&($cfg['seen'][$uid]??0)<time()-45)$absent=true;
    }
    if(count($ids)<2||$match['roster']!==implode(',',$ids)||$absent||($cfg['round_end']??'')==='left'){
        rb_abandon($db,$session);
        $cfg['void']=true;
        bal_event($db,null,'abandoned',0,"Partida $id · salida o desconexión");
        return;
    }
    $rules=json_decode($match['rules'],true,16,JSON_THROW_ON_ERROR);
    $policy=bal_rules($db);
    $day=rb_day();
    $hits=[];$fast=[];$misses=[];
    foreach(gp_rows($db,'SELECT * FROM room_receipts WHERE match_id=? ORDER BY round_num FOR UPDATE',[$id]) as $r){
        $uid=(int)$r['user_id'];
        if(!$r['hit']){$misses[$uid]=1;continue;}
        $hits[$uid][]=(int)$r['round_num'];
        if($r['elapsed_ms']<450)$fast[$uid]=1+($fast[$uid]??0);
    }
    $flag='';
    if($rules['on']&&$policy['alert']){
        $prior=(int)gp_rows($db,"SELECT COUNT(*) n FROM room_balance WHERE roster=? AND ranked=1 AND state='finished' AND created_at>=NOW()-INTERVAL 1 HOUR",[$match['roster']])[0]['n'];
        if(max([0,...array_values($fast)])>=3)$flag='Tres o más aciertos en menos de 450 ms';
        elseif($prior+1>=$policy['repeat']&&count($hits)===1&&array_sum(array_map('count',$hits))>=3)
            $flag='Grupo repetido con un único anotador · '.(count($misses)?'fallos rivales':'sin respuestas rivales');
        if($flag)bal_event($db,(int)array_key_first($hits),'review',0,"$id · $flag");
    }
    $wisdomRate=economia_get_config($db,'sabiduria_respuesta_correcta',2);
    $wisdomLimit=economia_get_config($db,'sala_tope',20);
    foreach($ids as $uid){
        ach_q($db,'SELECT id FROM users WHERE id=? FOR UPDATE',[$uid]);
        $earned=0;$limited=false;
        if($rules['on']){
            ach_q($db,'INSERT IGNORE INTO room_allowance(day_key,user_id) VALUES(?,?)',[$day,$uid]);
            $row=gp_rows($db,'SELECT points,capped FROM room_allowance WHERE day_key=? AND user_id=? FOR UPDATE',[$day,$uid])[0];
            $earned=(int)$row['points'];
        }
        $used=(int)gp_rows($db,"SELECT SUM(delta) n FROM growth_log WHERE user_id=? AND source='room' AND resource='sabiduria' AND created_at>=CURRENT_DATE FOR UPDATE",[$uid])[0]['n'];
        $total=&$cfg['totals'][$uid];
        $total??=['hits'=>0,'bonus'=>0];
        $total['ranking']=$total['wisdom']=0;
        foreach($hits[$uid]??[] as $i){
            $points=$rules['on']&&$earned+$rules['rate']<=$rules['cap']?$rules['rate']:0;
            $wisdom=max(0,min($wisdomRate,$wisdomLimit-$used));
            $op="room-$id-$i";
            $ref="Sala $id · Ronda ".($i+1);
            if($points)gp_change($db,$uid,'points',$points,'room',$ref,null,$op);
            if($wisdom){
                gp_change($db,$uid,'sabiduria',$wisdom,'room',$ref,null,$op);
                economia_log($db,$uid,'sabiduria',$wisdom,$ref);
            }
            ach_q($db,'UPDATE room_receipts SET points=?,wisdom=? WHERE match_id=? AND round_num=? AND user_id=?',[$points,$wisdom,$id,$i,$uid]);
            $earned+=$points;$used+=$wisdom;
            $total['ranking']+=$points;$total['wisdom']+=$wisdom;
        }
        if($rules['on']){
            $limited=$earned+$rules['rate']>$rules['cap'];
            ach_q($db,'UPDATE room_allowance SET points=?,capped=GREATEST(capped,?) WHERE day_key=? AND user_id=?',[$earned,(int)$limited,$day,$uid]);
            if($limited&&!$row['capped']&&$policy['notify'])
                bal_notice($db,$uid,'Alcanzaste el límite diario de ranking en Sala. Sigue jugando y vuelve a sumar a medianoche de Bogotá.');
        }
        $total['limited']=$limited;
        if($total['ranking'])bal_event($db,$uid,'ranking',$total['ranking'],"Partida $id");
        unset($total);
    }
    ach_q($db,"UPDATE room_balance SET state='finished',flag=? WHERE match_id=?",[$flag,$id]);
}

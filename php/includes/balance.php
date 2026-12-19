<?php
declare(strict_types=1);
require_once __DIR__.'/economia.php';

// All operations below run under the existing users row lock, except config reads.
function bal_rules(mysqli $db,bool $lock=false):array {
    $row=gp_rows($db,'SELECT revision,rules FROM balance_settings WHERE id=1'.($lock?' FOR UPDATE':''))[0];
    return ['revision'=>(int)$row['revision']]+json_decode($row['rules'],true,32,JSON_THROW_ON_ERROR)+[
        'enabled'=>true,'default'=>false,'disabled'=>[],'rate'=>2,'cap'=>100,'minPlayers'=>2,
        'repeat'=>4,'alert'=>true,'capacity'=>3,'minutes'=>10,'shop'=>true,
        'prices'=>[15,30,40,55,70,85],'notify'=>true
    ];
}
function bal_event(mysqli $db,?int $uid,string $kind,int $amount,string $detail='',int $cost=0,?int $actor=null):void {
    ach_q($db,'INSERT INTO balance_events(user_id,kind,amount,cost,actor,detail) VALUES(?,?,?,?,?,?)',
        [$uid,$kind,$amount,$cost,$actor,$detail]);
}
function bal_notice(mysqli $db,int $uid,string $text):void {
    ach_q($db,"INSERT INTO notifications(user_id,type,message) VALUES(?,'progression',?)",[$uid,$text]);
}
function bal_save_heart(mysqli $db,int $uid,array &$h,int $count,string $kind,string $detail='',int $cost=0,?int $actor=null):void {
    if($count<0||$count>$h['capacity'])throw new DomainException('Cantidad de corazones fuera de rango.');
    $delta=$count-$h['count'];
    $h['count']=$count;
    $h['next']=$count===$h['capacity']?null:($h['next']??$h['now']+$h['interval']);
    $h['revision']++;
    ach_q($db,'UPDATE campaign_hearts SET hearts=?,capacity=?,next_at=?,revision=? WHERE user_id=?',
        [$count,$h['capacity'],$h['next'],$h['revision'],$uid]);
    bal_event($db,$uid,$kind,$delta,"$count/{$h['capacity']} · ".$detail,$cost,$actor);
}
function bal_hearts(mysqli $db,int $uid):array {
    $cfg=bal_rules($db);
    $max=$cfg['capacity'];
    $balance=(int)gp_rows($db,'SELECT sabiduria FROM users WHERE id=? FOR UPDATE',[$uid])[0]['sabiduria'];
    ach_q($db,'INSERT IGNORE INTO campaign_hearts(user_id,hearts,capacity) VALUES(?,?,?)',[$uid,$max,$max]);
    $r=gp_rows($db,'SELECT *,UNIX_TIMESTAMP() AS clock FROM campaign_hearts WHERE user_id=? FOR UPDATE',[$uid])[0];
    $h=['now'=>(int)$r['clock'],'count'=>(int)$r['hearts'],'capacity'=>$max,'interval'=>60*$cfg['minutes'],
        'next'=>$r['next_at']===null?null:(int)$r['next_at'],'revision'=>(int)$r['revision'],
        'policy'=>$cfg['revision'],'balance'=>$balance,'prices'=>$cfg['prices'],'shop'=>$cfg['shop']];
    if((int)$r['capacity']!==$max){
        bal_save_heart($db,$uid,$h,min($max,$h['count']),'capacity','Cambio de capacidad');
    }
    if($h['next']!==null && $h['now']>=$h['next']){
        $gain=min($max-$h['count'],1+intdiv($h['now']-$h['next'],$h['interval']));
        $h['next']+=$gain*$h['interval'];
        $fromZero=!$h['count'];
        bal_save_heart($db,$uid,$h,$h['count']+$gain,'regen','Recuperación gratuita');
        if($cfg['notify']&&($fromZero||$h['count']===$max)){
            bal_notice($db,$uid,$h['count']===$max?'¡Tus corazones están completos! Continúa la aventura.':'¡Recuperaste vida! Ya puedes volver al Camino.');
        }
    }
    return $h;
}
function bal_buy(mysqli $db,int $uid,array $quote):array {
    $h=bal_hearts($db,$uid);
    $n=$quote['quantity']??0;
    $missing=$h['capacity']-$h['count'];
    if(!$h['shop']||!$missing||!in_array($n,[1,$missing],true)||
        ($quote['revision']??null)!==$h['revision']||($quote['policy']??null)!==$h['policy']||
        ($quote['balance']??null)!==$h['balance']||($quote['cost']??null)!==$h['prices'][$n-1]){
        return $h+['warning'=>'Tu saldo o tus vidas cambiaron. Revisa el importe antes de confirmar.'];
    }
    $cost=$h['prices'][$n-1];
    if($cost>$h['balance'])return $h+['warning'=>'Sabiduría insuficiente. Puedes esperar gratis.'];
    gp_change($db,$uid,'sabiduria',-$cost,'hearts','Recuperación de corazones',null,'hearts-'.$h['revision']);
    $h['balance']-=$cost;
    bal_save_heart($db,$uid,$h,$h['count']+$n,'purchase','Sabiduría',$cost);
    return $h;
}

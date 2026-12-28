<?php
declare(strict_types=1);
require_once __DIR__.'/pulse_rules.php';
require_once __DIR__.'/pulse_fcm.php';

function kp_user(mysqli $db,int $uid):?array {
    return gp_rows($db,"SELECT id,username,sexo,level,points,is_test,session_epoch,UNIX_TIMESTAMP(COALESCE(last_active,created_at)) last_play FROM users WHERE id=? AND suspended=0",[$uid])[0]??null;
}
function kp_rank(mysqli $db,int $uid,int $points):array {
    $r=gp_rows($db,"SELECT COUNT(*) n,MIN(points) target FROM users WHERE is_test=0 AND (points>? OR (points=? AND id<?))",[$points,$points,$uid])[0];
    return [1+$r['n'],max(0,(int)$r['target']-$points)];
}
function kp_pending(mysqli $db,int $uid):array {
    // gp_pending may refresh the achievement cache. Never persist gameplay writes from a notification scan.
    $db->begin_transaction();
    try {return gp_pending($db,$uid,gp_config($db));}
    finally {$db->rollback();}
}
function kp_candidates(mysqli $db,int $uid,array $cfg,array $prefs,int $now):array {
    $u=kp_user($db,$uid);
    if(!$u)return [];
    $l=$cfg['limits'];$date=daily_reward_clock()['date'];$out=[];
    $vars=['player_name'=>$u['username'],'guide'=>kp_guide($db,$uid,$u['sexo'])['name']];
    $add=function($reason,$key,$extra=[],$dest=null,$due=null)use(&$out,$cfg,$vars,$prefs,$now){
        [$cat,$path,,,,$transaction]=KP_MESSAGES[$reason];
        $t=$cfg['templates'][$reason];
        if(!$t['enabled']||!$cfg['rules'][$cat]['enabled']||!in_array($cat,$prefs['categories']['enabled'],true))return;
        $cat=$t['category'];
        $rule=$cfg['rules'][$cat];
        if(!$rule['enabled']||!in_array($cat,$prefs['categories']['enabled'],true))return;
        $map=[];
        foreach($vars+$extra as $k=>$v)$map['{'.$k.'}']=(string)$v;
        if($t['guide']!=='auto')$map['{guide}']=ucfirst($t['guide']);
        if($t['target']!=='auto')$dest=KP_PATHS[$t['target']];
        if(isset($extra['pending_rewards'])&&$extra['pending_rewards']>1&&!str_contains($t['title'].$t['message'],'{pending_rewards}'))$t['message'].=' Pendientes · {pending_rewards}';
        $out[hash('sha256',$reason.'|'.$key)]=[$cat,$reason,mb_substr(strtr($t['title'],$map),0,150),
            mb_substr(strtr($t['message'],$map),0,480),$dest??$path,$due??$now,$t['priority']==='auto'?$rule['priority']:$t['priority'],(int)!$transaction,
            kp_visual($t,$vars['guide'],$dest??$path,$extra['rarity']??null)];
    };
    $sequence=function($name,$key,$delay,$extra=[],$dest=null)use($db,$uid,$add,$cfg){
        $first=gp_rows($db,"SELECT sent FROM pulse_jobs WHERE user_id=? AND dedupe=?",[$uid,hash('sha256',$name.'|'.$key)])[0]['sent']??0;
        if(!$first)$add($name,$key,$extra,$dest);
        elseif($cfg['rules'][$name]['max']>1)$add($name.'_again',$key,$extra,$dest,$first+$delay*3600);
    };
    $p=kp_pending($db,$uid);
    if($p['daily'])$sequence('daily',$date,$l['dailyDelay']);
    $total=$p['gifts']+$p['pass']['pending']+$p['appearance']['total'];
    if($total){
        $first=gp_rows($db,"SELECT MIN(sent) t FROM pulse_jobs WHERE user_id=? AND reason='gifts' AND sent>?",[$uid,$now-$l['giftPeriod']*3600])[0]['t'];
        $key=$first?:intdiv($now,86400);
        $dest=$p['gifts']?'premios#rewards':($p['pass']['pending']?'premios#experience':'perfil#look');
        $extra=['pending_rewards'=>$total];
        if(!$first)$add('gifts',$key,$extra,$dest);
        elseif($cfg['rules']['gifts']['max']>1)$add('gifts_again',$key,$extra,$dest,$first+3600*$l['giftDelay']);
    }
    $earned=gp_rows($db,"SELECT d.id,d.name,d.rarity FROM user_reward_progress p JOIN reward_definitions d ON d.id=p.reward_id WHERE p.user_id=? AND p.status='unlocked' AND d.active=1 AND d.catalog='official-v2' AND UNIX_TIMESTAMP(p.unlocked_at)>=? ORDER BY p.unlocked_at DESC,d.id DESC LIMIT 1",[$uid,max((int)$prefs['first_seen'],$now-86400)])[0]??null;
    if($earned)$add('achievement',$earned['id'],['achievement_name'=>$earned['name'],'rarity'=>$earned['rarity']]);
    [$rank,$diff]=kp_rank($db,$uid,(int)$u['points']);
    if(!$u['is_test']&&$diff>0){
        $extra=['rank_position'=>$rank,'points_difference'=>$diff];
        if(isset($prefs['last_rank'])&&$rank>$prefs['last_rank']&&$u['points']>=$prefs['last_points'])$add('passed',$date,$extra);
        elseif($diff<=$l['near'])$add('near',$rank.'-'.$u['points'],$extra);
    }
    $h=gp_rows($db,'SELECT * FROM campaign_hearts WHERE user_id=?',[$uid])[0]??null;
    $rules=bal_rules($db);$canPlay=!$h||$h['hearts']>0||($h['next_at']&&$h['next_at']<=$now);
    if($h&&$h['next_at']&&$rules['notify']){
        $full=$h['next_at']+max(0,$rules['capacity']-$h['hearts']-1)*60*$rules['minutes'];
        if($full>=$prefs['first_seen']&&$full>$now-43200&&$full>$u['last_play'])$add('hearts',$full,[],null,$full);
    }
    $level=max(1,(int)$u['level']);
    $campaign=json_decode(file_get_contents(__DIR__.'/../../data/public-campaign.json'),true);
    if($canPlay&&$level<=$campaign['levels']&&$u['last_play']<=$now-3600*$l['inactive']){
        $n=$level;
        foreach($campaign['books'] as $book){
            if($n<=$book['levels']){$add('campaign',$level,['book_name'=>$book['name'],'current_level'=>$level],'camino?descanso='.$level);break;}
            $n-=$book['levels'];
        }
    }
    foreach(gp_rows($db,"SELECT id,nombre,UNIX_TIMESTAMP(fecha_inicio) a,UNIX_TIMESTAMP(fecha_fin) b FROM eventos WHERE activo=1 AND fecha_fin>NOW() AND fecha_inicio<=DATE_ADD(NOW(), INTERVAL 24 HOUR)") as $event){
        $id=(int)$event['id'];$v=['event_name'=>$event['nombre']];
        if(in_array($id,$p['events'],true))$add('event_gift',$id,$v,'eventos/detalle?id='.$id);
        elseif($event['a']>$now)$add('upcoming',$id,$v,'eventos/detalle?id='.$id);
        elseif($event['b']-$now<=$l['ending']*3600)$add('closing',$id,$v,'eventos/detalle?id='.$id);
        elseif($now-$event['a']<86400)$add('started',$id,$v,'eventos/detalle?id='.$id);
    }
    foreach(gp_rows($db,"SELECT id FROM group_invitations WHERE invited_user_id=? AND EXISTS (SELECT 1 FROM groups g WHERE g.id=group_invitations.group_id AND g.is_active=1) AND status='pendiente' AND (expires_at IS NULL OR expires_at>NOW()) AND NOT EXISTS (SELECT 1 FROM group_members WHERE user_id=?)",[$uid,$uid]) as $invite)$add('invite',$invite['id']);
    $types=['group_accept'=>'activity','join_accept'=>'activity','clan_mission'=>'mission','clan_goal'=>'goal','game_release'=>'news'];
    foreach(gp_rows($db,"SELECT id,type,related_id,message FROM notifications WHERE user_id=? AND (is_read=0 OR type='game_release') AND UNIX_TIMESTAMP(created_at)>=? AND (scheduled_at IS NULL OR scheduled_at<=NOW()) AND type IN ('group_accept','join_accept','clan_mission','clan_goal','game_release') ORDER BY id DESC LIMIT 10",[$uid,max($now-86400,(int)$prefs['first_seen'])]) as $r){
        if($r['type']==='game_release')$add('news',(int)$r['related_id'],['release_name'=>mb_substr($r['message'],0,215)],'documentacion#publicacion-'.(int)$r['related_id']);
        elseif(gp_rows($db,'SELECT 1 FROM group_members WHERE user_id=? AND group_id=?',[$uid,$r['related_id']]))$add($types[$r['type']],$r['id']);
    }
    return $out;
}
function kp_allowed(mysqli $db,int $uid,array $job,array $cfg,array $prefs,int $now):bool {
    $at=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('America/Bogota'));
    $clock=$at->format('H:i');$midnight=$at->setTime(0,0)->getTimestamp();
    $cat=$job['category'];$rule=$cfg['rules'][$cat];$l=$cfg['limits'];
    if(!$rule['enabled']||!in_array($cat,$prefs['categories']['enabled'],true)||kp_rest($cfg,$clock)||kp_rest($prefs['categories']+$cfg,$clock))return false;
    $r=gp_rows($db,"SELECT MAX(sent) recent,MAX(IF(category=?,sent,NULL)) last_cat,SUM(sent>=? AND category=?) n,SUM(sent>=? AND promo=1) promos FROM pulse_jobs WHERE user_id=? AND sent IS NOT NULL AND category!='test'",[$cat,$midnight,$cat,$midnight,$uid])[0];
    if($job['promo']&&(int)$r['promos']>=$l['promo'])return false;
    return $r['n']<$rule['max'] && $now-$r['recent']>=$l['gap']*60 && $now-$r['last_cat']>=$rule['hours']*3600;
}
function kp_send(mysqli $db,int $uid,int $jobId,?int $device=null,?array $visual=null,?Closure $transport=null):void {
    $job=gp_rows($db,"SELECT *,UNIX_TIMESTAMP() server_now FROM pulse_jobs WHERE id=? AND user_id=? AND status='pending' AND due<=UNIX_TIMESTAMP()",[$jobId,$uid])[0]??null;
    if(!$job)return;
    if($device===null&&$visual===null){
        $cfg=kp_config($db);$prefs=kp_prefs($db,$uid);
        // Keep scheduling and receipts on the same clock on shared hosting.
        $now=(int)$job['server_now'];
        if(!kp_allowed($db,$uid,$job,$cfg,$prefs,$now))return;
        $fresh=kp_candidates($db,$uid,$cfg,$prefs,$now)[$job['dedupe']]??null;
        if(!$fresh||$fresh[0]!==$job['category']||$fresh[5]>$now){
            ach_q($db,"UPDATE pulse_jobs SET status='cancelled',modified=UNIX_TIMESTAMP() WHERE id=? AND status='pending'",[$jobId]);return;
        }
        $visual=$fresh[8];$job['priority']=$fresh[6];
        ach_q($db,"UPDATE pulse_jobs SET title=?,message=?,destination=?,priority=? WHERE id=? AND status='pending'",[$fresh[2],$fresh[3],$fresh[4],$fresh[6],$jobId]);
    }
    if($visual)kp_rich_schema($db);
    if(!ach_q($db,"UPDATE pulse_jobs SET status='sending',modified=UNIX_TIMESTAMP() WHERE id=? AND status='pending'",[$jobId])->affected_rows)return;
    $ok=0;$err='no_device';
    foreach(gp_rows($db,"SELECT d.id,d.token,d.token_hash FROM pulse_devices d JOIN users u ON u.id=d.user_id AND u.session_epoch=d.epoch AND u.suspended=0 WHERE d.user_id=? AND d.state='active' AND (? IS NULL OR d.id=?)",[$uid,$device,$device]) as $d){
        $ticket=bin2hex(random_bytes(32));
        ach_q($db,"INSERT INTO pulse_deliveries(job_id,device_id,token_hash,ticket,created) VALUES(?,?,?,?,UNIX_TIMESTAMP())",[$jobId,$d['id'],$d['token_hash'],hash('sha256',$ticket)]);
        if($visual)ach_q($db,'INSERT INTO pulse_visual(delivery_id,payload) VALUES(?,?)',[$db->insert_id,json_encode($visual,JSON_THROW_ON_ERROR)]);
        $err=($transport??'pulse_fcm')($d['token'],$ticket,$job['priority']);
        if($err==='accepted')$ok++;
        elseif(in_array($err,['UNREGISTERED','SENDER_ID_MISMATCH','INVALID_ARGUMENT'],true))kp_remove($db,(int)$d['id'],'invalid',$d['token_hash'],$err);
        ach_q($db,"UPDATE pulse_deliveries SET accepted=IF(?,UNIX_TIMESTAMP(),NULL),error=? WHERE job_id=? AND device_id=?",[(int)($err==='accepted'),$err==='accepted'?null:$err,$jobId,$d['id']]);
    }
    ach_q($db,"UPDATE pulse_jobs SET status=?,sent=IF(?,UNIX_TIMESTAMP(),NULL),error=?,modified=UNIX_TIMESTAMP() WHERE id=?",[$ok?'sent':'failed',$ok,$ok?null:$err,$jobId]);
}
function kp_remove(mysqli $db,int $id,string $state,?string $hash=null,?string $error=null):void {
    ach_q($db,'UPDATE pulse_devices SET state=?,token=NULL,token_hash=NULL,challenge=NULL,error=? WHERE id=? AND (? IS NULL OR token_hash=?)',[$state,$error,$id,$hash,$hash]);
}
function kp_scan(mysqli $db,int $uid,bool $send):void {
    $prefs=kp_prefs($db,$uid);$cfg=kp_config($db);$now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetch_row()[0];
    $candidates=kp_candidates($db,$uid,$cfg,$prefs,$now);
    foreach(gp_rows($db,"SELECT id,dedupe FROM pulse_jobs WHERE user_id=? AND status='pending' AND category!='test' AND reason NOT LIKE 'notice-%'",[$uid]) as $old){
        if(!isset($candidates[$old['dedupe']]))ach_q($db,"UPDATE pulse_jobs SET status='cancelled',modified=? WHERE id=? AND status='pending'",[$now,$old['id']]);
    }
    foreach($candidates as $hash=>$values){
        ach_q($db,"INSERT INTO pulse_jobs(user_id,dedupe,category,reason,title,message,destination,due,priority,promo,status,modified) VALUES(?,?,?,?,?,?,?,?,?,?,'pending',?)
            ON DUPLICATE KEY UPDATE category=IF(status IN ('pending','cancelled'),VALUES(category),category),due=IF(status IN ('pending','cancelled'),VALUES(due),due),
            status=IF(status='cancelled' AND sent IS NULL,'pending',status)",[$uid,$hash,...array_slice($values,0,8),$now]);
    }
    if(!$send)return;
    foreach(gp_rows($db,"SELECT id FROM pulse_jobs WHERE user_id=? AND status='pending' AND category!='test' AND reason NOT LIKE 'notice-%' AND due<=? ORDER BY FIELD(priority,'high','normal','low'),promo,id",[$uid,$now]) as $j)kp_send($db,$uid,(int)$j['id']);
    if(!gp_rows($db,"SELECT 1 FROM pulse_jobs WHERE user_id=? AND reason='passed' AND status='pending'",[$uid])){
        $u=kp_user($db,$uid);
        if($u)ach_q($db,'UPDATE pulse_preferences SET last_rank=?,last_points=? WHERE user_id=?',[kp_rank($db,$uid,$u['points'])[0],$u['points'],$uid]);
    }
}

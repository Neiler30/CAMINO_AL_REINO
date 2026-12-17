<?php
declare(strict_types=1);
require_once __DIR__.'/player_engine.php';

const DS_LABELS=['suspend'=>'Aplicar suspensión','extend'=>'Ampliar','reduce'=>'Reducir','date'=>'Cambiar fin','remove'=>'Retirar suspensión','clear'=>'Reiniciar advertencias','refund'=>'Devolver puntos','rules'=>'Publicar reglas'];
function ds_date(int $n):string{return (new DateTimeImmutable('@'.$n))->setTimezone(new DateTimeZone('America/Bogota'))->format('Y-m-d H:i:s');}
function ds_status(array $b,int $now):string{return $b['status']==='active'&&$b['ends']<=$now?'served':$b['status'];}
function ds_detail(mysqli $db,int $uid,int $page=0):array{
 ds_sync($db,$uid);
 $u=pc_user($db,$uid);$now=time();$cfg=ds_rules($db);
 $cycle=ds_cycle($db,$uid,$now);$ban=ds_active($db,$uid,$now);
 $next=ds_warning($cfg,$cycle['strikes']);$debt=ds_debt($u['points'],$cfg);
 $offset=30*$page;
 $bans=st_rows($db,"SELECT * FROM discipline_bans WHERE user_id=? ORDER BY id DESC LIMIT 31 OFFSET $offset",[$uid]);
 $events=st_rows($db,"SELECT d.*,u.username FROM discipline_log d LEFT JOIN users u ON u.id=d.actor WHERE d.user_id=? ORDER BY d.id DESC LIMIT 31 OFFSET $offset",[$uid]);
 $exits=st_rows($db,"SELECT level_id,abandoned_at,penalty_points,points_before,points_after FROM abandonment_history WHERE user_id=? ORDER BY id DESC LIMIT 31 OFFSET $offset",[$uid]);
 $more=max(count($bans),count($events),count($exits))>30;
 foreach(['bans','events','exits'] as $k)$$k=array_slice($$k,0,30);
 $player=array_intersect_key($u,array_flip(['username','player_id','points','is_test','is_admin','avatar']));
 return compact('player','now','cycle','ban','next','debt','bans','events','exits','more','page')+['actions'=>DS_LABELS];
}
function ds_report(mysqli $db,array $in):array{
 $cfg=ds_rules($db);$now=time();$max=count($cfg['stages']);
 $from=$in['from']??'';$to=$in['to']??'';
 foreach([$from,$to] as $date)if($date!=='')st_check(is_string($date)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)&&date('Y-m-d',strtotime($date))===$date);
 st_check(!$to||!$from||$from<=$to,'Revisa el intervalo de fechas.');
 $a=$from?:'1970-01-01';$z=$to?:'2099-12-31';
 $stats=st_one($db,"SELECT COUNT(DISTINCT IF(status='active' AND ends>?,b.user_id,NULL)) active,
 COUNT(IF(origin='auto',1,NULL)) automatic,COUNT(IF(origin='admin',1,NULL)) manual,
 COUNT(IF(status='removed',1,NULL)) removed,COUNT(IF(status='served' OR (status='active' AND ends<=?),1,NULL)) served
 FROM discipline_bans b JOIN users u ON u.id=b.user_id WHERE u.is_test=0",[$now,$now]);
 $stats+=st_one($db,"SELECT COUNT(IF(u.points<0,1,NULL)) negative,COUNT(IF(c.expires>? AND c.strikes=1 AND c.strikes<?,1,NULL)) first_warning,
 COUNT(IF(c.expires>? AND c.strikes=? AND c.strikes>0,1,NULL)) last_warning
 FROM users u LEFT JOIN discipline_cycles c ON c.user_id=u.id WHERE u.is_test=0",[$now,$max,$now,$max-1]);
 $stats+=st_one($db,"SELECT COUNT(*) today FROM abandonment_history h JOIN users u ON u.id=h.user_id WHERE is_test=0 AND abandoned_at>=CURDATE()");
 $series=st_rows($db,"SELECT DATE(abandoned_at) day,COUNT(*) total,SUM(penalty_points) cost FROM abandonment_history h JOIN users u ON u.id=h.user_id
 WHERE is_test=0 AND abandoned_at>=? AND abandoned_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY day ORDER BY day",[$a,$z]);
 $stats['period']=array_sum(array_column($series,'total'));$stats['points']=array_sum(array_column($series,'cost'));
 $where=['u.is_test=0'];$args=[];
 $status=$in['status']??'active';$origin=$in['origin']??'';
 $filter=match($status){
  'active'=>"b.status='active' AND b.ends>$now",'served'=>"(b.status='served' OR (b.status='active' AND b.ends<=$now))",
  'removed'=>"b.status='removed'",'first'=>"c.expires>$now AND c.strikes=1 AND c.strikes<$max",'last'=>"c.expires>$now AND c.strikes=".($max-1)." AND c.strikes>0",
  'negative'=>'u.points<0','history'=>'b.id IS NOT NULL','all'=>'1',default=>throw new DomainException('Estado no válido.')};
 $where[]=$filter;$history=in_array($status,['history','removed','served'],true);
 if($origin){$where[]='b.origin=?';$args[]=$origin;}
 if($q=trim((string)($in['q']??''))){$where[]='(LOCATE(?,u.username)>0 OR u.player_id=?)';array_push($args,$q,$q);}
 if($reason=trim((string)($in['reason']??''))){$where[]='LOCATE(?,b.reason)>0';$args[]=$reason;}
 if($from||$to){$where[]='COALESCE(b.started,c.opened) BETWEEN UNIX_TIMESTAMP(?) AND UNIX_TIMESTAMP(DATE_ADD(?,INTERVAL 1 DAY))-1';array_push($args,$a,$z);}
 $page=max(0,min(1000000,(int)($in['page']??0)));$offset=25*$page;
 $rows=st_rows($db,"SELECT u.player_id,u.username,u.avatar,u.points,IF(c.expires>$now,c.strikes,0) strikes,b.reason,b.origin,b.status,b.started,b.ends,b.strikes ban_strikes
 FROM users u LEFT JOIN discipline_cycles c ON c.user_id=u.id LEFT JOIN discipline_bans b ON b.user_id=u.id ".($history?'':"AND b.status='active' AND b.ends>$now")."
 WHERE ".implode(' AND ',$where)." ORDER BY b.started DESC,u.id LIMIT 26 OFFSET $offset",$args);
 $more=count($rows)>25;$rows=array_slice($rows,0,25);
 $versions=st_rows($db,'SELECT r.*,u.username FROM discipline_rules r LEFT JOIN users u ON u.id=r.actor ORDER BY revision DESC');
 $portraits=array_column(array_map(fn($c)=>['id'=>$c['id'],'image'=>$c['assets']['portrait']??''],character_catalog()),'image','id');
 return compact('stats','rows','versions','cfg','page','more','now','portraits')+['trend'=>array_slice($series,-30)];
}
function ds_admin(mysqli $db,int $actor,array $input):array{
 $apply=($input['action']??'')==='apply';
 st_check($apply||($input['action']??'')==='preview');
 if($apply){
  $ticket=$_SESSION['ds_preview']??[];unset($_SESSION['ds_preview']);
  st_check(($ticket['until']??0)>=time()&&hash_equals($ticket['token'],(string)($input['ticket']??'')),'Revisa otra vez los cambios.');
  $input=$ticket['input'];
 }
 $type=$input['type']??'';st_check(isset(DS_LABELS[$type]));
 $reason=pc_text($input['reason']??'',200);
 $db->begin_transaction();
 try{
  $admin=pc_user($db,$actor,true);st_check($admin['is_admin']&&!$admin['is_test']&&!$admin['suspended']);
  $now=time();$changes=[];$uid=0;
  if($type==='rules'){
   $cfg=ds_rules($db,true);$next=ds_validate($input['config']);
   st_check($input['config']['revision']===$cfg['revision'],'Otra persona publicó cambios. Actualiza las reglas.');
   foreach($next as $k=>$v)if($cfg[$k]!==$v)$changes[]=[$k,$cfg[$k],$v];
   st_check($changes,'No hay cambios.');
   if($apply)ach_q($db,'INSERT INTO discipline_rules(config,actor,reason) VALUES(?,?,?)',[st_json($next),$actor,$reason]);
  }else{
   $uid=identity_internal_id($db,(string)$input['player']);$u=ds_user($db,$uid);
   st_check(!$u['is_admin']||$uid===$actor,'Otro administrador es de solo lectura.');
   ds_expire($db,$u,$now);$cfg=ds_rules($db,true);
   $cycle=ds_cycle($db,$uid,$now);$ban=ds_active($db,$uid,$now);$before=(int)$u['points'];$after=$before;
   $amount=$input['amount']??0;$ends=$input['end']??0;
   if(in_array($type,['suspend','extend','reduce'],true)){
    pc_int($amount,1,525600);
    $ends=($type==='suspend'?$now:(int)($ban['ends']??0))+($type==='reduce'?-1:1)*60*$amount;
    if($apply)$ends=$ticket['ends'];
   }
   if(in_array($type,['suspend','extend','reduce','date'],true))pc_int($ends,$now+1,$now+31536000);
   if($type==='suspend'){
    st_check(!$ban,'Ya existe una suspensión activa.');
    $changes[]=['Suspensión',null,ds_date($ends)];
    if($apply)ds_suspend($db,$u,$cfg,$now,$ends,$reason,$cycle['strikes'],0,$actor);
   }elseif($type==='refund'){
    pc_int($amount,1,1000000);
    $total=(int)st_one($db,'SELECT SUM(penalty_points) total FROM abandonment_history WHERE user_id=?',[$uid])['total'];
    $paid=(int)st_one($db,"SELECT SUM(balance_after-balance_before) total FROM discipline_log WHERE user_id=? AND kind='refund'",[$uid])['total'];
    st_check($amount<=$total-$paid,'El máximo pendiente de devolución es '.max(0,$total-$paid).' puntos.');
    $after+=$amount;pc_int($after,-2147483647,2147483647);
    $changes[]=['Puntos',$before,$after];
    if($apply){
     gp_change($db,$uid,'points',$amount,'refund',$reason,$actor);
     economia_log($db,$uid,'admin_points',$amount,'Reintegro disciplina');
    }
   }elseif($type==='clear'){
    st_check($cycle['strikes'],'Sin advertencias vigentes.');
    $changes[]=['Advertencias',$cycle['strikes'],0];
    if($apply)ds_set_cycle($db,$uid,0);
   }else{
    st_check($ban,'La suspensión ya no está activa.');
    $snapshot=json_decode($ban['settings'],true);
    $changes[]=['Fin del descanso',ds_date($ban['ends']),$type==='remove'?'Retirado':ds_date($ends)];
    if($apply){
     if($type==='remove'){
      ach_q($db,"UPDATE discipline_bans SET status='removed' WHERE id=?",[$ban['id']]);
      ds_set_cycle($db,$uid,0);
      ds_notify($db,$uid,'return','Se retiró tu suspensión. Puedes volver a jugar.',$snapshot);
     }else{
      ach_q($db,'UPDATE discipline_bans SET ends=? WHERE id=?',[$ends,$ban['id']]);
      if($cycle['strikes']&&$ban['origin']==='auto')ds_set_cycle($db,$uid,$cycle['strikes'],$cycle['opened'],$ends);
      ds_notify($db,$uid,'clock','Tu descanso se modificó. Termina el '.ds_date($ends).' (Bogotá).',$snapshot);
     }
    }
   }
   if($apply){
    ds_log($db,$u,$type,$reason,compact('changes','cycle','ban','cfg'),$actor,null,$after);
    pc_log($db,$uid,$actor,bin2hex(random_bytes(16)),'Disciplina · '.DS_LABELS[$type],$reason,$changes);
   }
  }
  $version=hash('sha256',st_json([$actor,$uid,$cfg,$cycle??null,$ban??null,$before??null,$changes]));
  if($apply){
   st_check(hash_equals($ticket['version'],$version),'Cambió el estado. Revisa otra vez.');
   $db->commit();return ['ok'=>true];
  }
  $db->rollback();$token=bin2hex(random_bytes(16));
  $_SESSION['ds_preview']=compact('input','version','token')+['ends'=>$ends??null,'until'=>time()+300];
  return compact('changes','token');
 }catch(Throwable $e){$db->rollback();throw $e;}
}

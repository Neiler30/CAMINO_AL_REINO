<?php
declare(strict_types=1);
require_once __DIR__.'/stories.php';
function ds_defaults():array{
 return ['enabled'=>true,'hours'=>24,'renew'=>false,'resetWin'=>false,'streak'=>true,'campaign'=>true,'room'=>false,
  'recoverMinutes'=>1440,'interrupted'=>'expire','notify'=>true,'guide'=>false,
  'debt'=>true,'threshold'=>0,'appearance'=>'silver',
  'stages'=>[
   ['cost'=>25,'minutes'=>0,'type'=>'warning','notify'=>true,'title'=>'¿Dejar este desafío?','text'=>'Si abandonas, perderás {coste}. Al llegar a {limite} se aplicará un descanso de {pausa}.'],
   ['cost'=>50,'minutes'=>0,'type'=>'last','notify'=>true,'title'=>'¡Última advertencia!','text'=>'Este será el abandono {numero}. Perderás {coste}. Uno más supondrá un descanso de {pausa}.'],
   ['cost'=>75,'minutes'=>15,'type'=>'stop','notify'=>true,'title'=>'¿Abandonar nuevamente?','text'=>'Este será el abandono {numero}. Perderás {coste} y tendrás que esperar {duracion} para volver a jugar.']
  ]];
}
function ds_rules(mysqli $db,bool $lock=false):array{
 $r=st_one($db,'SELECT revision,config FROM discipline_rules ORDER BY revision DESC LIMIT 1'.($lock?' LOCK IN SHARE MODE':''));
 return ['debt'=>true,'threshold'=>0]+json_decode($r['config'],true,16,JSON_THROW_ON_ERROR)+['revision'=>(int)$r['revision']];
}
function ds_validate(array $v):array{
 $d=ds_defaults();$v['debt']=true;$v['threshold']=0;
 foreach($d as $k=>$sample)st_check(isset($v[$k])&&gettype($sample)===gettype($v[$k]),'Falta el campo '.$k);
 $v=array_intersect_key($v,$d);
 st_check($v['campaign']||$v['room'],'Selecciona al menos un modo.');
 st_check($v['hours']>=1&&$v['hours']<=8760&&$v['recoverMinutes']>=1&&$v['recoverMinutes']<=43200,'Revisa el período o la recuperación.');
 st_check(in_array($v['interrupted'],['expire','keep'],true)&&in_array($v['appearance'],['silver','slate'],true)&&abs($v['threshold'])<=1000000);
 st_check(array_is_list($v['stages'])&&count($v['stages'])>=1&&count($v['stages'])<=30,'Utiliza entre una y treinta etapas.');
 foreach($v['stages'] as &$s){
  st_check(is_array($s)&&is_int($s['cost']??null)&&$s['cost']>=0&&$s['cost']<=1000000,'Revisa los puntos.');
  st_check(is_int($s['minutes']??null)&&$s['minutes']>=0&&$s['minutes']<=525600&&is_bool($s['notify']??null),'Duración no válida.');
  st_check(in_array($s['type']??null,['warning','last','stop'],true));
  foreach(['title'=>70,'text'=>320] as $k=>$len)st_check(is_string($s[$k]??null)&&trim($s[$k])!==''&&mb_strlen($s[$k])<=$len,'Completa el título y mensaje de cada etapa.');
  $s=array_intersect_key($s,$d['stages'][0]);
 }
 unset($s);
 st_check(end($v['stages'])['minutes']>0,'La última etapa debe incluir una suspensión.');
 return $v;
}
function ds_units(int $n,string $one,string $many=''):string{return $n.' '.($n===1?$one:($many?:$one.'s'));}
function ds_debt(int $balance,array $cfg):int{return max(0,-$balance);}
function ds_log(mysqli $db,array $u,string $kind,string $reason,array $snapshot,?int $actor=null,?string $attempt=null,?int $after=null):void{
 ach_q($db,'INSERT INTO discipline_log(user_id,actor,attempt,kind,reason,balance_before,balance_after,snapshot,test_account) VALUES(?,?,?,?,?,?,?,?,?)',
 [$u['id'],$actor,$attempt,$kind,$reason,$u['points'],$after??$u['points'],st_json($snapshot),$u['is_test']]);
}
function ds_notify(mysqli $db,int $uid,string $type,string $message,array $cfg):void{
 if($cfg['notify'])ach_q($db,'INSERT INTO notifications(user_id,type,message) VALUES(?,?,?)',[$uid,'discipline_'.$type,$message]);
}
function ds_user(mysqli $db,int $uid):array{
 $u=st_one($db,'SELECT id,player_id,sexo,points,is_test,is_admin FROM users WHERE id=? FOR UPDATE',[$uid]);
 st_check($u);return $u;
}
function ds_cycle(mysqli $db,int $uid,int $now):array{
 $c=st_one($db,'SELECT strikes,opened,expires FROM discipline_cycles WHERE user_id=? AND expires>?',[$uid,$now]);
 return $c?array_map('intval',$c):['strikes'=>0,'opened'=>0,'expires'=>0];
}
function ds_set_cycle(mysqli $db,int $uid,int $n,int $opened=0,int $expires=0):void{
 if(!$n){ach_q($db,'DELETE FROM discipline_cycles WHERE user_id=?',[$uid]);return;}
 ach_q($db,'INSERT INTO discipline_cycles VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE strikes=VALUES(strikes),opened=VALUES(opened),expires=VALUES(expires)',[$uid,$n,$opened,$expires]);
}
function ds_active(mysqli $db,int $uid,int $now):?array{
 return st_one($db,"SELECT * FROM discipline_bans WHERE user_id=? AND status='active' AND ends>? ORDER BY ends DESC LIMIT 1",[$uid,$now]);
}
// Caller has the user lock. Expiry is effective by timestamp even without a worker.
function ds_expire(mysqli $db,array $u,int $now):void{
 $uid=(int)$u['id'];
 foreach(st_rows($db,"SELECT * FROM discipline_bans WHERE user_id=? AND status='active' AND ends<=? FOR UPDATE",[$uid,$now]) as $b){
  $cfg=json_decode($b['settings'],true);
  ach_q($db,"UPDATE discipline_bans SET status='served' WHERE id=?",[$b['id']]);
  ds_set_cycle($db,$uid,0);
  ds_log($db,$u,'served','Suspensión cumplida',['ban'=>$b['id'],'ends'=>$b['ends'],'revision'=>$cfg['revision']]);
  ds_notify($db,$uid,'return','¡Tu camino continúa! Tu suspensión temporal ha finalizado. Ya puedes volver a jugar.',$cfg);
 }
}
function ds_sync(mysqli $db,int $uid):void{
 if(!st_one($db,"SELECT 1 FROM discipline_bans WHERE user_id=? AND status='active' AND ends<=UNIX_TIMESTAMP() LIMIT 1",[$uid]))return;
 $db->begin_transaction();
 try{ds_expire($db,ds_user($db,$uid),time());$db->commit();}catch(Throwable $e){$db->rollback();throw $e;}
}
function ds_block(mysqli $db,int $uid,string $mode):?array{
 $b=ds_active($db,$uid,time());
 if(!$b||!json_decode($b['settings'],true)[$mode])return null;
 return ['start'=>(int)$b['started'],'end'=>(int)$b['ends'],'reason'=>$b['reason']];
}
function ds_suspend(mysqli $db,array $u,array $cfg,int $now,int $ends,string $reason,int $n,int $cost,?int $actor=null,bool $send=true):int{
 $uid=(int)$u['id'];
 st_check($ends>$now&&!ds_active($db,$uid,$now),'Ya hay una suspensión activa o la fecha venció.');
 $id=(int)ach_q($db,"INSERT INTO discipline_bans(user_id,origin,reason,started,ends,settings,strikes,penalty,actor) VALUES(?,?,?,?,?,?,?,?,?)",
 [$uid,$actor?'admin':'auto',$reason,$now,$ends,st_json($cfg),$n,$cost,$actor])->insert_id;
 if($send)ds_notify($db,$uid,'stop','Suspensión temporal · '.$reason.' Podrás volver a jugar en '.ds_units((int)ceil(($ends-$now)/60),'minuto').'.',$cfg);
 return $id;
}
function ds_warning(array $cfg,int $count):array{
 $steps=$cfg['stages'];$max=count($steps);$i=min($count,$max-1);$s=$steps[$i];
 $next=$i;while(!$steps[$next]['minutes'])$next++;
 $vars=['{coste}'=>ds_units($s['cost'],'punto'),'{numero}'=>(string)($count+1),'{limite}'=>ds_units($count+1+$next-$i,'abandono'),
  '{pausa}'=>ds_units($steps[$next]['minutes'],'minuto'),'{duracion}'=>ds_units($s['minutes'],'minuto'),'{ciclo}'=>ds_units($cfg['hours'],'hora')];
 $w=['count'=>$count,'limit'=>$max,'number'=>$count+1,'penalty'=>$s['cost'],'minutes'=>$s['minutes'],'kind'=>$s['type'],'title'=>strtr($s['title'],$vars),'message'=>strtr($s['text'],$vars),
 'streak'=>$cfg['streak'],'notify'=>$s['notify'],'scope'=>implode(' y ',array_filter([$cfg['campaign']?'Campaña':'',$cfg['room']?'Sala':'']))];
 if(!$cfg['enabled'])$w=array_replace($w,['kind'=>'warning','penalty'=>0,'minutes'=>0,'message'=>'Puedes salir sin penalización.','title'=>'¿Salir de la partida?','streak'=>false,'notify'=>false]);
 return $w;
}
function ds_exit(mysqli $db,int $uid,array $in):array{
 $token=$in['attempt_id']??'';$level=(int)($in['level_id']??0);
 st_check(is_string($token)&&preg_match('/^[0-9a-f]{64}$/D',$token)&&in_array($in['action']??'',['quote','confirm'],true));
 $db->begin_transaction();
 try{
  $u=ds_user($db,$uid);$now=time();$before=(int)$u['points'];
  $prior=st_one($db,'SELECT balance_after FROM discipline_log WHERE user_id=? AND attempt=?',[$uid,$token]);
  if($prior){$db->commit();return ['success'=>true,'already'=>true,'new_points'=>$prior['balance_after']];}
  ds_expire($db,$u,$now);
  $cfg=ds_rules($db,true);$cycle=ds_cycle($db,$uid,$now);
  $run=st_attempt($db,$uid,$token);
  $index=count($run['answers']);$correct=0;
  st_check($run['level']===$level&&$run['lives']>0&&$index<$run['count'],'La partida ya terminó. Vuelve al resultado.');
  foreach($run['answers'] as $i=>$a)$correct+=(int)($run['questions'][$i]['respuesta_correcta']===$a);
  $warning=ds_warning($cfg,$cycle['strikes']);
  $blocked=ds_active($db,$uid,$now);
  st_check(!$blocked,'Ya tienes un descanso activo. Conservaremos la partida para cuando vuelvas.');
  $quote=hash('sha256',st_json([$token,$cycle,$cfg['revision'],$index,$correct,$before,$warning]));
  if($in['action']==='quote'){
   $db->commit();
   return $warning+compact('quote','index','correct','before','level')+['enabled'=>$cfg['enabled'],'total'=>$run['count'],'success'=>true,'guideArt'=>$cfg['guide']?character_asset(campaign_sex_guide($u['sexo']??'')??'peregrino','portrait'):null,'guide'=>$cfg['guide']&&$cycle['strikes']===0?campaign_sex_guide($u['sexo']??'')??'peregrino':null];
  }
  st_check(hash_equals($quote,(string)($in['quote']??'')),'Las condiciones cambiaron. Revisa la nueva advertencia antes de confirmar.');
  $cost=$warning['penalty'];$after=$before-$cost;$ban=null;
  ach_q($db,"UPDATE story_runs SET status='abandoned',payload='{}' WHERE attempt=? AND user_id=?",[$token,$uid]);
  if($cfg['enabled']){
   $n=$warning['number'];$opened=$cycle['opened']?:$now;$expires=$cycle['expires']?:$now+$cfg['hours']*3600;
   if($cfg['renew'])$expires=$now+$cfg['hours']*3600;
   gp_change($db,$uid,'points',-$cost,'penalty',$token,null,$token);
   if($cfg['streak']){
    ach_q($db,'UPDATE user_win_streaks SET current_streak=0 WHERE user_id=?',[$uid]);
    $stats=ach_state($db,$uid);$stats['answer_current']=0;$stats['perfect_current']=0;ach_save($db,$uid,$stats);
   }
   if($warning['minutes']){
    $ends=$now+60*$warning['minutes'];
    $ban=ds_suspend($db,$u,$cfg,$now,$ends,'Has alcanzado el límite de abandonos.',$n,$cost,null,$warning['notify']);
    $expires=$ends;
   }elseif($warning['notify'])ds_notify($db,$uid,$warning['kind'],'Abandono '.$n.' de '.$warning['limit'].' · Descuento de '.ds_units($cost,'punto').'.',$cfg);
   ds_set_cycle($db,$uid,$n,$opened,$expires);
   ach_q($db,'INSERT INTO abandonment_history(user_id,level_id,current_question,total_questions,correct_answers,penalty_points,points_before,points_after,streak_reset) VALUES(?,?,?,?,?,?,?,?,?)',
    [$uid,$level,$index,$run['count'],$correct,$cost,$before,$after,(int)$cfg['streak']]);
   ach_q($db,'INSERT INTO abandonment_tracking(user_id,abandonment_count,last_abandonment,last_reset_date,total_abandonments) VALUES(?,?,NOW(),CURDATE(),1) ON DUPLICATE KEY UPDATE abandonment_count=VALUES(abandonment_count),last_abandonment=NOW(),last_reset_date=CURDATE(),total_abandonments=total_abandonments+1',[$uid,$n]);
  }
  ds_log($db,$u,$cfg['enabled']?'abandon':'exit','Salida confirmada',compact('level','index','correct','cycle','warning','cfg','ban'),null,$token,$after);
  $db->commit();return ['success'=>true,'new_points'=>$after,'penalty_points'=>$cost,'suspended'=>(bool)$ban];
 }catch(Throwable $e){$db->rollback();throw $e;}
}

// One recoverable attempt per level across tabs, devices and sessions. Caller holds the player lock.
function ds_resume(mysqli $db,int $uid,int $level):?string{
 $cfg=ds_rules($db);
 if($cfg['interrupted']==='expire'){
  ach_q($db,"UPDATE story_runs SET status='expired',payload='{}' WHERE user_id=? AND status='active' AND COALESCE(touched_at,created_at)<=DATE_SUB(NOW(),INTERVAL ? MINUTE)",[$uid,$cfg['recoverMinutes']]);
 }
 $r=st_one($db,"SELECT attempt FROM story_runs WHERE user_id=? AND level_id=? AND status='active' ORDER BY created_at DESC,attempt DESC LIMIT 1 FOR UPDATE",[$uid,$level]);
 return $r['attempt']??null;
}

function ds_lab(mysqli $db,array $u,string $mode,int $actor,string $reason):void{
 st_check($u['is_test']&&!$u['is_admin']&&in_array($mode,['ds0','ds1','ds2','dsLast','ds15','ds30','dsDone','dsDebt','dsNear'],true));
 $uid=(int)$u['id'];$now=time();$cfg=ds_rules($db);
 ach_q($db,"UPDATE discipline_bans SET status='removed' WHERE user_id=? AND status='active'",[$uid]);
 $n=match($mode){'ds1'=>1,'ds2'=>2,'dsLast'=>count($cfg['stages'])-1,default=>0};
 ds_set_cycle($db,$uid,$n,$now,$now+3600*$cfg['hours']);
 $duration=match($mode){'ds30'=>30,'ds15'=>900,'dsDone'=>-1,default=>0};
 if($duration){
  $start=$duration<0?$now-901:$now;
  $bid=ds_suspend($db,$u,$cfg,$start,$now+$duration,'Ensayo de laboratorio',0,0,$actor,false);
  if($duration<0)ach_q($db,"UPDATE discipline_bans SET status='served' WHERE id=?",[$bid]);
 }
 $after=match($mode){'dsDebt'=>min(-100,$cfg['threshold']-100),'dsNear'=>$cfg['threshold']-1,default=>$u['points']};
 if($after!==$u['points'])gp_change($db,$uid,'points',$after-$u['points'],'lab',$mode,$actor);
 ds_log($db,$u,'lab',$reason,compact('mode','cfg'),$actor,null,$after);
}

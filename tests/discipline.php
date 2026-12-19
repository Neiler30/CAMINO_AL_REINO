<?php
declare(strict_types=1);
// CLI integration test creates an isolated schema, copying catalogs only.
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/discipline_admin.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
function pc_expect($ok,$message){if(!$ok)throw new RuntimeException($message);echo "OK $message\n";}
$source=$conn->query('SELECT DATABASE()')->fetch_row()[0];
$test='car_ds_'.bin2hex(random_bytes(6));
$conn->query("CREATE DATABASE `$test` CHARACTER SET utf8mb4");
try{
 $conn->select_db($test);
 foreach($conn->query("SHOW TABLES FROM `$source`")->fetch_all() as [$name]){
  $conn->query("CREATE TABLE `$name` LIKE `$source`.`$name`");
  if(in_array($name,['balance_settings','discipline_rules','books','questions','reward_definitions','achievement_categories','achievement_meta','story_settings','story_editions','campaign_cinematics','config_economia'],true)){
   $conn->query("INSERT INTO `$name` SELECT * FROM `$source`.`$name`");
  }
 }
 $secret=bin2hex(random_bytes(16));
 $actor=identity_create_user($conn,'Admin QA','qa-admin@example.com',password_hash($secret,PASSWORD_DEFAULT))['id'];
 $player=identity_create_user($conn,'Peregrina de prueba','qa@example.com',password_hash(bin2hex(random_bytes(16)),PASSWORD_DEFAULT),'femenino','peregrina');
 $id=$player['id'];
 ach_q($conn,'UPDATE users SET is_admin=1 WHERE id=?',[$actor]);
 ach_q($conn,'UPDATE users SET is_test=1 WHERE id=?',[$id]);
 $uid=$id;$pid=$player['player_id'];
 $start=fn()=>st_tx($conn,$uid,fn()=>st_start($conn,$uid,1,array_fill(0,10,['opciones'=>['a','b','c','d'],'pregunta'=>'Prueba','respuesta_correcta'=>'c','justificacion'=>'Contexto','is_wisdom_challenge'=>false])));
 $ask=fn($token)=>ds_exit($conn,$uid,['action'=>'quote','attempt_id'=>$token,'level_id'=>1]);
 $exit=fn($token,$quote)=>ds_exit($conn,$uid,['action'=>'confirm','attempt_id'=>$token,'level_id'=>1,'quote'=>$quote['quote']]);
 $adminOp=function($type,$amount=0,$end=0,$cfg=[])use($conn,$actor,$pid){
  $r=ds_admin($conn,$actor,['player'=>$pid,'action'=>'preview','type'=>$type,'amount'=>$amount,'end'=>$end,'config'=>$cfg,'reason'=>'Ensayo aislado']);
  return ds_admin($conn,$actor,['action'=>'apply','ticket'=>$r['token']]);
 };
 $deny=function($f,$message){try{$f();}catch(DomainException $e){pc_expect(true,$message);return;}throw new Exception($message);};
 $balance=fn()=>pc_user($conn,$uid)['points'];
 $cfg=ds_rules($conn);pc_expect($cfg['hours']===24&&count($cfg['stages'])===3,'configuración');
 $token=$start();$q=$ask($token);$base=$balance();
 pc_expect($q['penalty']===25&&$base===$balance()&&!ds_cycle($conn,$uid,time())['strikes'],'cancelar no descuenta');
 st_tx($conn,$uid,fn()=>st_move($conn,$uid,'half',1,'admin','test','ds-use'));
 st_play($conn,$uid,['action'=>'use','attempt'=>$token,'index'=>0,'item'=>'half']);
 st_play($conn,$uid,['action'=>'answer','attempt'=>$token,'index'=>0,'answer'=>'c']);
 $saved=st_tx($conn,$uid,fn()=>ds_resume($conn,$uid,1));
 pc_expect($saved===$token&&st_attempt($conn,$uid,$saved)['answers']===['c']&&st_bag($conn,$uid)['half']===0,'recuperación de respuestas y ayudas');
 $deny(fn()=>$exit($token,$q),'rechaza advertencia antigua');
 foreach([25,50,75] as $i=>$cost){
  if($i)$token=$start();
  $q=$ask($token);$r=$exit($token,$q);
  pc_expect($q['penalty']===$cost&&$q['count']===$i&&$r['new_points']===($base-=$cost),'etapa '.($i+1));
  pc_expect($exit($token,$q)['already']&&$balance()===$base,'idempotencia');
 }
 $ban=ds_block($conn,$uid,'campaign');pc_expect($ban&&$ban['end']-$ban['start']===900&&!ds_block($conn,$uid,'room'),'suspensión de campaña');
 pc_expect(ds_report($conn,[])['stats']['active']==0&&ds_report($conn,[])['stats']['period']==0,'cuenta de prueba excluida');
 $adminOp('extend',10);pc_expect(ds_block($conn,$uid,'campaign')['end']===$ban['end']+600,'ampliar');
 $adminOp('reduce',5);pc_expect(ds_block($conn,$uid,'campaign')['end']===$ban['end']+300,'reducir');
 $deadline=time()+120;$adminOp('date',0,$deadline);pc_expect(ds_block($conn,$uid,'campaign')['end']===$deadline,'hora de fin');
 $adminOp('remove');pc_expect(!ds_block($conn,$uid,'campaign')&&$balance()===$base,'retirar sin reintegro');
 $adminOp('refund',150);pc_expect($balance()===$base+150,'reintegro aparte');
 $deny(fn()=>$adminOp('refund',1),'protección contra doble devolución');
 $adminOp('suspend',1);
 ach_q($conn,"UPDATE discipline_bans SET ends=UNIX_TIMESTAMP()-1 WHERE status='active'");
 ds_sync($conn,$uid);ds_sync($conn,$uid);
 pc_expect(!ds_block($conn,$uid,'campaign')&&(int)st_one($conn,"SELECT COUNT(*) n FROM notifications WHERE type='discipline_return'")['n']===2,'expiración y una sola notificación por evento');
 $token=$start();$q=$ask($token);
 $cfg['stages'][0]['cost']=400;$cfg['room']=true;
 $adminOp('rules',0,0,$cfg);
 $deny(fn()=>$exit($token,$q),'cambio de reglas entre consulta y salida');
 $exit($token,$ask($token));
 pc_expect($balance()<-300&&ds_debt($balance(),$cfg)>0&&!ds_debt(0,$cfg),'deuda sin recorte');
 $adminOp('clear');pc_expect(ds_cycle($conn,$uid,time())['strikes']===0,'reiniciar avisos');
 ds_set_cycle($conn,$uid,2,time()-90000,time()-1);
 pc_expect(!ds_cycle($conn,$uid,time())['strikes'],'vencimiento fuera de línea');
 $token=$start();
 ach_q($conn,"UPDATE story_runs SET touched_at=DATE_SUB(NOW(),INTERVAL 2 DAY) WHERE attempt=?",[$token]);
 pc_expect(!ds_resume($conn,$uid,1)&&$balance()<-300,'interrupción sin nueva penalización');
 foreach(['ds0','ds1','ds2','dsLast','ds15','ds30','dsDone','dsDebt','dsNear'] as $mode){
  st_tx($conn,$uid,fn()=>ds_lab($conn,pc_user($conn,$uid),$mode,$actor,'Ensayo'));
 }
 pc_expect(ds_debt($balance(),$cfg)===1,'escenarios del laboratorio');
 $deny(fn()=>ds_lab($conn,pc_user($conn,$actor),'ds30',$actor,'Ensayo'),'laboratorio solo para pruebas');
 pc_expect(count(ds_detail($conn,$uid)['events'])>=10,'auditoría');
}finally{
 $conn->select_db($source);
 if(preg_match('/^car_ds_[a-f0-9]{12}$/D',$test))$conn->query("DROP DATABASE `$test`");
}

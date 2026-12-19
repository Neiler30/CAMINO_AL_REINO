<?php
declare(strict_types=1);
// CLI integration test creates an isolated schema, copying catalogs only.
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/player_engine.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
function pc_expect($ok,$message){if(!$ok)throw new RuntimeException($message);echo "OK $message\n";}
$source=$conn->query('SELECT DATABASE()')->fetch_row()[0];
$test='car_qa_'.bin2hex(random_bytes(6));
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
 $catalog=pc_catalog($conn);
 $do=function($ops,$policy='only',$auth='')use($conn,$id,$actor,$catalog,$player){
   $d=['reason'=>'Prueba aislada','ops'=>$ops,'policy'=>$policy];
   $before=pc_state($conn,$id);
   $p=pc_process($conn,$id,$actor,['action'=>'preview']+$d,$catalog);
   if(pc_state($conn,$id)!==$before)throw new Exception('Cambios en vista previa');
   return pc_process($conn,$id,$actor,['action'=>'apply','ticket'=>$p['ticket'],'confirm'=>$player['player_id'],'auth'=>$auth]+$d,$catalog);
 };
 $read=fn()=>pc_read($conn,$id,$actor,$catalog);
 $reject=function($f,$msg){try{$f();}catch(DomainException $e){pc_expect(true,$msg);return;}throw new Exception($msg);};
 $reject(fn()=>pc_process($conn,$id,$id,['action'=>'preview'],$catalog),'sin privilegios');
 $reject(fn()=>$do([['type'=>'campaign','target'=>1980]]),'destino sin contenido');
 $do([['type'=>'campaign','target'=>162,'levels'=>range(1,161),'stars'=>2.5,'custom'=>[6=>0.5]],['type'=>'wallet','values'=>['points'=>-125,'xp'=>300,'sabiduria'=>25]],['type'=>'bag','values'=>array_fill_keys(ST_ITEMS,10)]],'metrics');
 $r=$read();
 pc_expect($r['u']['level']===162&&$r['books'][0]['state']==='bronze'&&$r['books'][1]['state']==='silver'&&$r['levels'][6]['stars']==0.5,'medias estrellas, Josué 12, bronce y plata');
 $reject(fn()=>$do([['type'=>'wallet','values'=>['xp'=>900,'points'=>-301]]]),'límite económico');
 pc_expect(pc_user($conn,$id)['xp']===300,'rollback');
 $do([['type'=>'campaign','levels'=>range(1,30),'stars'=>3]],'evaluate');
 pc_expect($read()['books'][0]['state']==='gold','medallón de oro');
 $defs=array_column(pc_defs($conn),null,'definition_key');
 $reward=(int)$defs['levels-30']['id'];
 $claim=ach_claim($conn,$id,$reward);ach_claim($conn,$id,$reward);
 pc_expect(isset($claim['rewards'])&&count(st_rows($conn,"SELECT * FROM user_characters WHERE character_id='noe' AND user_id=?",[$id]))===1,'logro natural y personaje');
 $do([['type'=>'character','mode'=>'equip','ids'=>['noe']]]);
 $reject(fn()=>$do([['type'=>'character','mode'=>'take','ids'=>['noe']]]),'protección del equipado');
 $do([['type'=>'character','mode'=>'take','ids'=>['noe'],'alternative'=>'peregrina']]);
 $do([['type'=>'story','mode'=>'prepare','ids'=>['arco']],['type'=>'cue','key'=>'first_level']]);
 $r=$read();pc_expect($r['stories'][0]['available']&&campaign_pending($r['states'],'first_level',true),'encuentro disponible y guía pendiente');
 st_dismiss($conn,$id,['tip'=>'bag']);
 $do([['type'=>'cue','key'=>'stories_bag']]);
 pc_expect($read()['states']['stories_bag']['status']==='not_started','reactivar tutorial de bolsa');
 $do([['type'=>'cue','key'=>'home']]);
 $r=$read();
 pc_expect($r['narrator']==='peregrina'&&$r['states']['home']['generation']===1,'voz independiente del avatar y reinicio específico');
 $old=['cue'=>'home','status'=>'completed','step'=>10,'generation'=>0];
 pc_expect(campaign_record($conn,$id,$old)['status']==='not_started','pestaña anterior no registra el tutorial');
 $old['generation']=1;
 pc_expect(campaign_record($conn,$id,$old)['status']==='completed','once pasos de Inicio');
 $snapshot=pc_user($conn,$id);
 $do([['type'=>'reset','keys'=>['tutorials']]]);
 $r=$read();
 pc_expect($r['states']['home']['status']==='not_started'&&$r['states']['nivel']['generation']===1&&$snapshot===pc_user($conn,$id),'reinicio solo de guías sin cambiar al jugador');
 $reject(fn()=>$do([['type'=>'cue','key'=>'stories_fake']]),'rechazar guía inexistente');
 $finishStory=function()use($conn,$id){
   $script=json_decode(st_one($conn,"SELECT script FROM story_editions WHERE id='arco'")['script'],true);
   st_visit($conn,$id,['id'=>'arco','action'=>'open']);
   foreach($script['steps'] as $i=>$line){
    $d=['id'=>'arco','action'=>'advance','step'=>$i];
    if(isset($line['correct']))$d['choice']=$line['correct'];
    $res=st_visit($conn,$id,$d);
    if(!empty($res['done']))break;
   }
 };
 $finishStory();
 $do([['type'=>'story','mode'=>'reset','ids'=>['arco']]]);
 $finishStory();
 pc_expect(st_bag($conn,$id)['shield']===11,'repetir Noé no duplica regalo');
 $do([['type'=>'story','mode'=>'eligible','ids'=>['arco']]]);
 $finishStory();
 pc_expect(st_bag($conn,$id)['shield']===12,'reactivación explícita de prueba');
 $do([['type'=>'story','mode'=>'correct','ids'=>['arco']]]);
 $do([['type'=>'story','mode'=>'reset','ids'=>['arco']]]);
 $do([['type'=>'wallet','mode'=>'delta','values'=>['points'=>25]]]);
 pc_expect(pc_user($conn,$id)['points']===-100,'saldos parciales');
 $undo=$read()['history'][0]['operation_id'];
 $do([['type'=>'undo','id'=>$undo]]);
 pc_expect(pc_user($conn,$id)['points']===-125,'reversión protegida');
 $reject(fn()=>$do([['type'=>'undo','id'=>$undo]]),'impedir doble reversión');
 $do([['type'=>'practice','level'=>156,'hits'=>10]]);
 pc_expect(!empty($read()['stats']['wisdom_correct']),'simular respuestas con el evaluador oficial');
 $xp=(int)$defs['levels-10']['id'];
 $do([['type'=>'reward','mode'=>'pending','ids'=>[$xp]]]);
 ach_claim($conn,$id,$xp);ach_claim($conn,$id,$xp);
 $do([['type'=>'reward','mode'=>'revoke','ids'=>[$xp]]]);
 $do([['type'=>'reward','mode'=>'claim','ids'=>[$xp]]]);
 pc_expect(pc_user($conn,$id)['xp']===320,'sin duplicación de XP');
 $qs=[['pregunta'=>'QA','opciones'=>['A','B','C','D'],'respuesta_correcta'=>'B','justificacion'=>'QA','pista'=>'QA','is_wisdom_challenge'=>false]];
 $attempt=st_tx($conn,$id,fn()=>st_start($conn,$id,1,array_fill(0,10,$qs[0])));
 st_play($conn,$id,['action'=>'use','attempt'=>$attempt,'item'=>'half','index'=>0]);
 pc_expect(st_bag($conn,$id)['half']===9,'consumo real de ayuda');
 pc_process($conn,$id,$actor,['action'=>'save','kind'=>'snapshot','name'=>'Antes de reiniciar'],$catalog);
 $save=$read()['saves'][0]['id'];
 $do([['type'=>'reset','keys'=>['all']]]);
 pc_expect(pc_user($conn,$id)['level']===1,'reinicio de prueba');
 $do([['type'=>'restore','id'=>$save]]);
 pc_expect(pc_user($conn,$id)['level']===7&&st_bag($conn,$id)['half']===9,'restauración íntegra');
 pc_expect(!st_rows($conn,'SELECT id FROM users WHERE is_test=0 AND id=?',[$id]),'exclusión de ranking');
 pc_expect(!identity_same_pool($conn,$actor,$id),'salas de prueba separadas');
 $suspend=[['type'=>'security','mode'=>'suspend']];
 $reject(fn()=>$do($suspend),'seguridad exige reautenticación');
 $do($suspend,'only',$secret);
 pc_expect(pc_user($conn,$id)['suspended']===1,'suspensión');
 $do([['type'=>'security','mode'=>'activate']],'only',$secret);
 pc_expect(pc_user($conn,$id)['suspended']===0&&pc_user($conn,$id)['session_epoch']===2,'reactivación y cierre de sesiones');
 $d=['reason'=>'Concurrencia','ops'=>[['type'=>'wallet','values'=>['xp'=>888]]]];
 $p=pc_process($conn,$id,$actor,['action'=>'preview']+$d,$catalog);
 pc_write($conn,$id,'xp',333);
 $reject(fn()=>pc_process($conn,$id,$actor,['action'=>'apply','ticket'=>$p['ticket']]+$d,$catalog),'edición concurrente rechazada');
}finally{
 $conn->select_db($source);
 if(preg_match('/^car_qa_[a-f0-9]{12}$/D',$test))$conn->query("DROP DATABASE `$test`");
}

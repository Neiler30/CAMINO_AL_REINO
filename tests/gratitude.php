<?php
declare(strict_types=1);
// CLI integration test creates an isolated schema, copying catalogs only.
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/discipline_admin.php';
require_once __DIR__.'/../php/includes/appearance_admin.php';
require_once __DIR__.'/../php/includes/vault_look.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
function pc_expect($ok,$message){if(!$ok)throw new RuntimeException($message);echo "OK $message\n";}
ob_start();
$source=$conn->query('SELECT DATABASE()')->fetch_row()[0];
$test='car_gift_'.bin2hex(random_bytes(6));
$conn->query("CREATE DATABASE `$test` CHARACTER SET utf8mb4");
try{
 $conn->select_db($test);
 foreach($conn->query("SHOW TABLES FROM `$source`")->fetch_all() as [$name]){
  $conn->query("CREATE TABLE `$name` LIKE `$source`.`$name`");
  if(in_array($name,['vault_versions','growth_rules','discipline_rules','books','questions','reward_definitions','achievement_categories','achievement_meta','story_settings','story_editions','campaign_cinematics','config_economia'],true)){
   $conn->query("INSERT INTO `$name` SELECT * FROM `$source`.`$name`");
  }
 }
 $secret=bin2hex(random_bytes(16));
 $actor=identity_create_user($conn,'Admin QA','qa-admin@example.com',password_hash($secret,PASSWORD_DEFAULT))['id'];
 $player=identity_create_user($conn,'Peregrina de prueba','qa@example.com',password_hash(bin2hex(random_bytes(16)),PASSWORD_DEFAULT),'femenino','peregrina');
 $id=$player['id'];
 ach_q($conn,'UPDATE users SET is_admin=1 WHERE id=?',[$actor]);

 require_once __DIR__.'/../php/includes/gratitude.php';
 foreach(range(1,2) as $_)foreach(explode(';',file_get_contents(__DIR__.'/../php/migrations/gratitude.sql')) as $sql)if(trim($sql))$conn->query($sql);
 $denied=function($fn){try{$fn();}catch(DomainException){return true;}return false;};
 $end=thanks_end();
 pc_expect(gmdate('Y-m-d H:i:s',$end)==='2026-12-26 05:00:00'&&thanks_status($end-60,$end-1)==='active'&&thanks_status($end-60,$end)==='closed','Límite exacto de Bogotá, sin reloj del cliente');
 pc_expect($denied(fn()=>thanks_claim($conn,$id))&&!thanks_payload($conn,$id)['offer'],'No hay regalo sin activar');
 pc_expect($denied(fn()=>thanks_admin($conn,$id,['op'=>'review','revision'=>0])),'No administra un jugador');
 foreach(TOUR_ACTORS as $who){
  $preview=thanks_payload($conn,$actor,$who);
  pc_expect($preview['actor']===$who&&count($preview['lines'])===11&&$preview['banner'],'Vista de '.$who);
 }
 pc_expect(!st_one($conn,'SELECT user_id FROM gratitude_claims'),'Vista previa sin entrega');
 (function()use($conn,$actor){
  $_SESSION['user_id']=$actor;
  ob_start();require __DIR__.'/../admin/agradecimiento.php';$html=ob_get_clean();
  pc_expect(substr_count($html,'data-op="preview"')===2&&str_contains($html,'data-op="simulate"')&&str_contains($html,'data-op="activate"'),'Panel de administración con dos narradores');
  if(getenv('CAR_SHOTS'))file_put_contents(getenv('CAR_SHOTS').'/car-th-preview.html',preg_replace('/data-token="[^"]*"/','data-token="qa"',$html));
  $_SESSION=[];session_destroy();
 })();
 $src=thanks_voice(thanks_event($conn),'peregrino');
 pc_expect($src['seconds']>65&&count(thanks_marks(implode(' ',$src['marks']),$src['seconds']))===11&&$denied(fn()=>thanks_marks('0 0',70)),'MP3 y marcas');
 $v=['actor'=>'peregrino','marks'=>implode(' ',$src['marks'])];
 thanks_admin($conn,$actor,['op'=>'draft','revision'=>0]+$v);
 thanks_admin($conn,$actor,['op'=>'publish','revision'=>1]+$v);
 thanks_admin($conn,$actor,['op'=>'review','revision'=>2]);
 thanks_admin($conn,$actor,['op'=>'activate','revision'=>3,'confirm'=>'DEKLAN STUDIO']);
 pc_expect($denied(fn()=>thanks_admin($conn,$actor,['op'=>'activate','revision'=>4,'confirm'=>'DEKLAN STUDIO'])),'Sin reactivación');
 $offer=thanks_payload($conn,$id);
 pc_expect($offer['offer']&&$offer['actor']==='peregrina'&&str_contains($offer['voice']['src'],'/peregrina/')&&$offer['voice']['seconds']>76,'Guía femenina con su propia voz y subtítulos');
 pc_expect($offer['voice']['marks'][6]===53.26&&$src['marks'][6]===48.2&&count(thanks_marks(implode(' ',$offer['voice']['marks']),$offer['voice']['seconds']))===11,'Tiempos independientes para las dos grabaciones');
 $cfg=wt_rules($conn);
 $limited=look_conditions($conn,$id,$cfg,[])[THANKS_KEY];
 pc_expect($limited['status']==='active'&&!$limited['canClaim']&&!isset(look_pending($conn,$id)['items'][THANKS_KEY]),'Estado de edición limitada sin cobro ordinario');
 $late=identity_create_user($conn,'Nuevo QA','newqa@example.com',password_hash($secret,PASSWORD_DEFAULT))['id'];
 look_grant($conn,$id,'title20',$cfg['items']['title20']);wt_title($conn,$id,'Caminante');
 $state=wt_state($conn,$id);$state['equipment']['frame']='frame1';wt_save($conn,$id,$state);
 $before=wt_wallet($conn,$id);
 // Dos conexiones independientes intentan confirmar la misma cuenta.
 $worker=<<<'PHP'
 $_SERVER['REQUEST_METHOD']='GET';
 require 'php/includes/db.php';
 require_once 'php/includes/gratitude.php';
 if(!preg_match('/^car_gift_[a-f0-9]{12}$/D',$argv[1]))exit(2);
 $conn->select_db($argv[1]);
 echo thanks_claim($conn,(int)$argv[2])['repeat']?'repeat':'new';
 PHP;
 $workers=[];
 for($i=0;$i<2;$i++){
  $process=proc_open([PHP_BINARY,'-r',$worker,$test,(string)$id],[1=>['pipe','w']],$pipes,dirname(__DIR__));
  $workers[]=[$process,$pipes[1]];
 }
 $out=[];
 foreach($workers as [$process,$pipe]){
  $out[]=trim(stream_get_contents($pipe));fclose($pipe);
  if(proc_close($process)!==0)throw new RuntimeException('Fallo de concurrencia');
 }
 sort($out);pc_expect($out===['new','repeat'],'Dos conexiones y un solo recibo');
 pc_expect(!thanks_payload($conn,$id)['offer']&&thanks_claim($conn,$id)['repeat']&&wt_state($conn,$id)['equipment']['frame']==='frame1'&&wt_wallet($conn,$id)===array_replace($before,['title'=>THANKS_TITLE]),'Equipo conservado y reintento de confirmación');
 ach_q($conn,"INSERT INTO achievement_inventory(user_id,kind,item_key) VALUES(?,'title',?)",[$actor,THANKS_TITLE]);
 thanks_claim($conn,$actor);
 pc_expect(st_one($conn,'SELECT prior_owner FROM gratitude_claims WHERE user_id=?',[$actor])['prior_owner']==1,'Propiedad anterior conservada');
 pc_expect(thanks_payload($conn,$late)['offer'],'Registro durante el evento sin niveles');
 $conn->query('UPDATE gratitude_event SET started=NULL');
 pc_expect($denied(fn()=>thanks_claim($conn,$late))&&thanks_claim($conn,$id)['repeat'],'Se revalida al confirmar y se recupera el recibo anterior');
 foreach([true,false] as $off){
  $view=wt_action($conn,$id,['action'=>'equip','op'=>bin2hex(random_bytes(16)),'code'=>THANKS_KEY,'off'=>$off,'revision'=>$cfg['revision']]);
  pc_expect(isset($view['owned'][THANKS_KEY])&&($view['equipment']['title']??'')===($off?'':THANKS_KEY),$off?'Se puede quitar el título tras la entrega':'Se puede volver a equipar sin reabrir el evento');
 }
 pc_expect($denied(fn()=>look_grant($conn,$late,'title1',$cfg['items']['title1']))&&$denied(fn()=>thanks_guard('title',THANKS_TITLE)),'Bloqueada la entrega ordinaria');
}finally{$conn->select_db($source);$conn->query("DROP DATABASE `$test`");}

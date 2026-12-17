<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/event_center.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
function okEv($v,$msg){if(!$v)throw new Exception($msg);echo "OK $msg\n";}
function denyEv($f,$msg){try{$f();}catch(DomainException $e){okEv(true,$msg);return;}throw new Exception($msg);}
$source=$conn->query('SELECT DATABASE()')->fetch_row()[0];
$test='car_ev_'.bin2hex(random_bytes(6));
$conn->query("CREATE DATABASE `$test` CHARACTER SET utf8mb4");
try{
 $conn->select_db($test);
 foreach($conn->query("SHOW TABLES FROM `$source`")->fetch_all() as [$name]){
  $conn->query("CREATE TABLE `$name` LIKE `$source`.`$name`");
  if(in_array($name,['books','reward_definitions','achievement_categories','achievement_meta','story_settings','campaign_cinematics','config_economia'],true))
   $conn->query("INSERT INTO `$name` SELECT * FROM `$source`.`$name`");
 }
 $make=fn($i)=>identity_create_user($conn,$i?'Ana del Valle':'Administrador QA',"event$i@example.com",password_hash(bin2hex(random_bytes(20)),PASSWORD_DEFAULT));
 $actor=$make(0)['id'];$uid=$make(1)['id'];
 ach_q($conn,'UPDATE users SET is_admin=1 WHERE id=?',[$actor]);
 $do=function($in)use($conn,$actor){
  $plan=ev_plan($conn,$actor,$in,false);
  $op=['reason'=>'Prueba aislada','ticket'=>$plan['ticket'],'confirm'=>(string)($in['id']??0)];
  $id=ev_commit($conn,$actor,$op)['id'];
  if(!$id)denyEv(fn()=>ev_commit($conn,$actor,$op),'ticket de un uso');
  return $id;
 };
 $date=fn($d)=>$conn->query("SELECT DATE_ADD(NOW(),INTERVAL $d DAY)")->fetch_row()[0];
 $base=['operation'=>'create','activo'=>1,'tipo'=>'libro','nombre'=>'Éxodo · Señal del cielo','fecha_inicio'=>$date(-4),'fecha_fin'=>$date(5),'delivery'=>'gift','cofres'=>2,'puntos'=>25,'xp'=>10,'bonus_xp'=>1.5,'premio'=>5,'half'=>1,'companion'=>'moises','personaje'=>'cast:moises','fondo'=>'imgs/mobile/world/sea-v2.webp'];
 $preview=ev_plan($conn,$actor,$base,true);
 okEv(str_contains($preview['html'],'moises-still')&&!ev_directory($conn)['events'],'vista previa sin escritura');
 foreach([['fecha_fin'=>$date(-5)],['puntos'=>-5],['target'=>'javascript:bad'],['personaje'=>'../bad'],['companion'=>'missing'],['delivery'=>'days','goal'=>20]] as $i=>$invalid)denyEv(fn()=>$do($invalid+$base),"validación $i");
 $id=$do($base);
 $row=fn($id)=>ev_directory($conn,$id)['events'][0];
 $op=fn($id,$action)=>['id'=>$id,'version'=>$row($id)['version'],'operation'=>$action];
 $claim=fn($id)=>ev_claim($conn,$uid,$id,$row($id)['version']);
 $stale=$op($id,'archive');
 $do($op($id,'pause'));denyEv(fn()=>$claim($id),'pausa');
 denyEv(fn()=>$do($stale),'edición obsoleta');
 $do($op($id,'publish'));
 $get=fn()=>st_one($conn,'SELECT points,xp,sabiduria FROM users WHERE id=?',[$uid]);
 $before=$get();okEv(!$claim($id)['already']&&$claim($id)['already'],'reintento sin duplicar');
 $after=$get();okEv($after['points']-$before['points']===50&&$after['xp']-$before['xp']===30&&$after['sabiduria']-$before['sabiduria']===10&&st_bag($conn,$uid)['half']===2,'cofres, XP, sabiduría y ayudas');
 okEv(st_one($conn,"SELECT 1 FROM user_characters WHERE character_id='moises' AND user_id=?",[$uid]),'personaje adquirido');
 okEv(count(ev_receipts($conn,$id,0,'Ana')['rows'])===1,'consulta de entregas');
 denyEv(fn()=>$do($op($id,'delete')),'protección de entregas');
 $do($op($id,'archive'));okEv($row($id)['state']==='archived','archivo');
 $do($op($id,'restore'));
 $do($op($id,'save')+['puntos'=>500]+$base);
 okEv($claim($id)['already']&&$get()===$after,'editar no vuelve a pagar');
 $next=$do(['fecha_inicio'=>$date(1),'nombre'=>'Una nueva alianza']+$base);
 denyEv(fn()=>$claim($next),'premio futuro');
 $info=$do(['delivery'=>'info','tipo'=>'racha','nombre'=>'Siete días de fe','personaje'=>'art:racha/peregrino-cartoon-v1.webp','fondo'=>'imgs/mobile/world/desert-v2.webp']+$base);
 denyEv(fn()=>$claim($info),'anuncio');
 $do($op($info,'delete'));
 $goal=$do(['delivery'=>'levels','nombre'=>'El jardín de la creación','from_level'=>1,'to_level'=>5,'goal'=>2,'fondo'=>'imgs/mobile/events/genesis-garden-v1.webp','personaje'=>'cast:peregrina']+$base);
 denyEv(fn()=>$claim($goal),'meta pendiente');
 foreach([1,1,8,2] as $i=>$level){
  if($i===3)denyEv(fn()=>$claim($goal),'repetición y fuera del rango');
  ach_q($conn,'INSERT INTO level_result_receipts(user_id,attempt_id,level_id,payload,created_at) VALUES(?,?,?,?,?)',[$uid,bin2hex(random_bytes(32)),$level,st_json(['success'=>true,'passed'=>true,'correct_answers'=>8,'points_earned'=>30]),$date($i-3)]);
 }
 okEv(!$claim($goal)['already'],'meta alcanzada');
 $event=$row($goal);
 foreach(['answers'=>32,'days'=>4] as $mode=>$value)okEv(ev_progress($conn,$uid,['id'=>999]+$event,['delivery'=>$mode,'goal'=>$value])['ready'],$mode);
 ach_q($conn,"INSERT INTO groups (name,leader_id) VALUES('Alianza',?)",[$uid]);
 $gid=$conn->insert_id;
 ach_q($conn,'INSERT INTO group_members(group_id,user_id,joined_at) VALUES(?,?,?)',[$gid,$uid,$date(-2)]);
 ach_q($conn,'UPDATE group_members SET joined_at=DATE_SUB(joined_at,INTERVAL 5 MINUTE) WHERE user_id=?',[$uid]);
 okEv(ev_progress($conn,$uid,['id'=>999]+$event,['delivery'=>'clan','goal'=>90])['value']===90,'puntos desde ingreso');
 $finish=$do(['nombre'=>'La sabiduría de Salomón','tipo'=>'conocimiento','personaje'=>'art:conocimiento/biblia-cartoon-v1.webp']+$base);
 ach_q($conn,'INSERT INTO modales_globales(titulo,mensaje,evento_id) VALUES("Prueba","Mensaje",?)',[$finish]);
 denyEv(fn()=>$do($op($finish,'delete')),'protección de avisos');
 $do($op($finish,'end'));denyEv(fn()=>$claim($finish),'cierre');
 okEv(count(ev_directory($conn)['log'])>=10,'auditoría');
}finally{
 $conn->select_db($source);
 if(preg_match('/^car_ev_[a-f0-9]{12}$/D',$test))$conn->query("DROP DATABASE `$test`");
}

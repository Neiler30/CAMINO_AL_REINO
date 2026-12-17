<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/clan_actions.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
function checkClan($ok,string $message):void{if(!$ok)throw new Exception($message);echo "OK $message\n";}
function denyClan(callable $f,string $message):void{try{$f();}catch(DomainException $e){checkClan(true,$message);return;}throw new Exception($message);}
$source=$conn->query('SELECT DATABASE()')->fetch_row()[0];
$test='car_cc_'.bin2hex(random_bytes(6));
$conn->query("CREATE DATABASE `$test` CHARACTER SET utf8mb4");
try{
 $conn->select_db($test);
 foreach($conn->query("SHOW TABLES FROM `$source`")->fetch_all() as [$name]){
  $conn->query("CREATE TABLE `$name` LIKE `$source`.`$name`");
  if(in_array($name,['books','reward_definitions','achievement_categories','achievement_meta','story_settings','campaign_cinematics','config_economia'],true))
   $conn->query("INSERT INTO `$name` SELECT * FROM `$source`.`$name`");
 }
 $make=fn($name,$i)=>identity_create_user($conn,$name,"clan$i@example.com",password_hash(bin2hex(random_bytes(20)),PASSWORD_DEFAULT));
 [$admin,$a,$b,$c,$d]=[$make('Administrador QA',0),$make('Ana del Valle',1),$make('Simón',2),$make('Ester',3),$make('Lucas',4)];
 $actor=$admin['id'];
 pc_write($conn,$c['id'],'is_test',1);
 ach_q($conn,'UPDATE users SET is_admin=1 WHERE id=?',[$actor]);
 $gid=0;
 $do=function($op)use($conn,&$gid,$actor){
  $req=['op'=>$op,'reason'=>'Prueba en esquema aislado'];
  $ticket=cc_process($conn,$gid,$actor,['action'=>'preview']+$req);
  $r=cc_process($conn,$gid,$actor,['action'=>'apply','confirm'=>(string)$gid,'ticket'=>$ticket['token']]+$req);
  return $r['id'];
 };
 $profile=['name'=>'Olivos del Reino','description'=>'Una comunidad de prueba','shield'=>2];
 $create=['type'=>'create','player'=>$a['player_id']]+$profile;
 denyClan(fn()=>cc_process($conn,0,$a['id'],['action'=>'preview','op'=>$create,'reason'=>'QA']),'jugador sin permiso');
 $gid=$do($create);
 $get=fn()=>cc_info($conn,$gid,$actor);
 checkClan($get()['group']['leader']===$a['player_id'],'alta y líder');
 $do(['type'=>'edit','name'=>'Luz de Belén','shield'=>5]+$profile);
 checkClan($get()['group']['name']==='Luz de Belén'&&$get()['group']['shield_id']===5,'nombre y estandarte');
 $do(['type'=>'add','player'=>$b['player_id']]);
 denyClan(fn()=>$do(['type'=>'add','player'=>$b['player_id']]),'miembro duplicado');
 $do(['type'=>'invite','player'=>$c['player_id']]);
 $inv=$get()['invites'][0]['id'];
 denyClan(fn()=>clan_respond($conn,$b['id'],$inv,true,true),'invitación de otro jugador');
 clan_respond($conn,$c['id'],$inv,true,true);
 checkClan($get()['group']['size']===3,'invitación aceptada en el juego');
 $ask=fn()=>ach_q($conn,'INSERT INTO group_join_requests(group_id,user_id) VALUES(?,?)',[$gid,$d['id']])->insert_id;
 $do(['type'=>'reject','id'=>$ask()]);
 $do(['type'=>'approve','id'=>$ask()]);
 checkClan($get()['group']['size']===4,'trámites de ingreso');
 $do(['type'=>'transfer','player'=>$b['player_id']]);
 checkClan($get()['group']['leader']===$b['player_id']&&count(array_filter($get()['members'],fn($m)=>$m['role']==='líder'))===1,'liderazgo único');
 denyClan(fn()=>$do(['type'=>'remove','players'=>[$b['player_id']]]),'protección de líder');
 $ids=array_column($get()['members'],'player_id');
 $bulk=fn($resource,$people=null)=>$do(['type'=>'resources','resource'=>$resource,'players'=>$people??$ids]);
 $wallet=['type'=>'wallet','mode'=>'add','values'=>['points'=>8500,'xp'=>200,'sabiduria'=>70]];
 denyClan(fn()=>$bulk($wallet,[$admin['player_id']]),'destinatario ajeno al clan');
 $bulk($wallet);
 checkClan($get()['group']['points']===25500&&$get()['group']['rank']['name']==='Creyente','ranking sin puntos de pruebas');
 $bulk(['type'=>'bag','mode'=>'add','values'=>array_fill_keys(ST_ITEMS,10)]);
 $bulk(['type'=>'bag','mode'=>'take','values'=>['hint'=>8]],[$b['player_id']]);
 denyClan(fn()=>$bulk(['type'=>'bag','mode'=>'take','values'=>['hint'=>6]],[$a['player_id'],$b['player_id']]),'sin inventario suficiente');
 checkClan(st_bag($conn,$a['id'])['hint']===10&&st_bag($conn,$b['id'])['hint']===2,'reversión de todo el lote');
 $bulk(['type'=>'character','item'=>'noe','mode'=>'give']);
 $bulk(['type'=>'character','item'=>'noe','mode'=>'take']);
 $rid=(int)array_column(pc_defs($conn),null,'definition_key')['levels-10']['id'];
 $bulk(['type'=>'reward','item'=>$rid,'mode'=>'pending']);
 ach_claim($conn,$a['id'],$rid);
 $bulk(['type'=>'reward','item'=>$rid,'mode'=>'claim']);
 checkClan(pc_user($conn,$a['id'])['xp']===220&&pc_user($conn,$b['id'])['xp']===220,'premio pendiente y entrega sin duplicar');
 $bulk(['type'=>'reward','item'=>$rid,'mode'=>'hide']);
 $bulk(['type'=>'reward','item'=>$rid,'mode'=>'trophy']);
 $do(['type'=>'message','message'=>'Bienvenidos al campamento','players'=>$ids]);
 checkClan((int)st_one($conn,"SELECT COUNT(*) n FROM notifications WHERE type='admin_alert'")['n']===4,'un aviso por destinatario');
 $do(['type'=>'remove','players'=>[$d['player_id']]]);
 $do(['type'=>'invite','player'=>$d['player_id']]);
 $do(['type'=>'cancel','id'=>$get()['invites'][0]['id']]);
 checkClan($get()['group']['invites']===0,'cancelación de invitaciones');
 $p=['op'=>['type'=>'edit','name'=>'Otro nombre']+$profile,'reason'=>'Cambios concurrentes'];
 $ticket=cc_process($conn,$gid,$actor,['action'=>'preview']+$p);
 pc_write($conn,$b['id'],'points',10);
 denyClan(fn()=>cc_process($conn,$gid,$actor,['action'=>'apply','ticket'=>$ticket['token']]+$p),'previsualización obsoleta');
 $do(['type'=>'pause']);checkClan(!$get()['group']['is_active']&&$get()['group']['size']===3,'pausa con lista conservada');
 $do(['type'=>'restore']);
 checkClan($get()['group']['is_active']===1&&cc_directory($conn,['q'=>$b['player_id']])['n']===1,'reactivación y búsqueda');
 $do(['type'=>'dissolve']);
 checkClan(!$get()['group']['size']&&pc_user($conn,$a['id'])['xp']===220,'disolución conserva progreso');
 $do(['type'=>'restore','player'=>$a['player_id']]);
 $do(['type'=>'add','player'=>$b['player_id']]);
 $do(['type'=>'add','player'=>$c['player_id']]);
 $ask();
 checkClan($get()['group']['size']===3&&count($get()['history'])>15,'historial y recuperación con líder');
}finally{
 $conn->select_db($source);
 if(preg_match('/^car_cc_[a-f0-9]{12}$/D',$test))$conn->query("DROP DATABASE `$test`");
}

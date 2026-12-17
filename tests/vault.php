<?php
declare(strict_types=1);
// CLI integration test creates an isolated schema, copying catalogs only.
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/discipline_admin.php';
require_once __DIR__.'/../php/includes/vault_admin.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
function pc_expect($ok,$message){if(!$ok)throw new RuntimeException($message);echo "OK $message\n";}
$source=$conn->query('SELECT DATABASE()')->fetch_row()[0];
$test='car_ev_'.bin2hex(random_bytes(6));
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
 ach_q($conn,'UPDATE users SET is_test=1 WHERE id=?',[$id]);
 $uid=$id;$pid=$player['player_id'];
 ach_q($conn,"UPDATE users SET sabiduria=30000 WHERE id=?",[$uid]);
 $cfg=wt_rules($conn);$rev=$cfg['revision'];
 wt_validate($cfg,$cfg);
 $view=fn()=>wt_action($conn,$uid,[]);
 $act=fn($action,$code,$extra=[])=>['action'=>$action,'code'=>$code,'op'=>bin2hex(random_bytes(16)),'revision'=>$rev]+$extra;
 $call=fn($in)=>wt_action($conn,$uid,$in);
 $deny=function($callback,$name){try{$callback();}catch(DomainException $e){pc_expect(true,$name);return;}throw new RuntimeException($name);};
 $v=$view();
 pc_expect(count($v['editions'])===5&&count(wt_cast())===30,'Solo ediciones publicadas');
 $deny(fn()=>wt_admin($conn,$uid,[]),'Permisos administrativos');
 foreach($v['editions'] as $id=>$e){
  $odds=$e['odds'];$freq=[];
  for($roll=1;$roll<=10000;$roll++){
   $key=wt_pick($odds,$roll);$freq[$key]=1+($freq[$key]??0);
  }
  foreach($odds as $key=>$row)if($freq[$key]!==$row['bp'])throw new Exception('Peso incorrecto');
  $owned=array_filter($odds,fn($r)=>$r['rare']);
  $new=wt_odds($e,$owned);
  pc_expect(array_sum(array_column($new,'bp'))===10000&&!array_sum(array_column(array_intersect_key($new,$owned),'bp')),"$id · sorteo completo y agotamiento de únicos");
 }
 $deny(fn()=>$call($act('open','jewel0',['signature'=>$v['editions']['jewel0']['signature']])),'Sin llave');
 $deny(fn()=>$call($act('forge','key0',['cost'=>0])),'Precio adulterado');
 foreach($cfg['families'] as $i=>$fam){
  $key="key$i";$id="jewel$i";
  $before=$view();$input=$act('forge',$key,['cost'=>$fam['price']]);
  $call($input);$v=$call($input);
  pc_expect($v['bag'][$key]===1&&$before['wallet']['sabiduria']-$v['wallet']['sabiduria']===$fam['price']&&$v['pending']['op']===$input['op'],'Forja idempotente');
  $call(['action'=>'seen','op'=>$input['op']]);
  $deny(fn()=>$call($act('open',$id,['signature'=>'bad'])),'Firma obsoleta');
  pc_expect($view()['bag'][$key]===1,'Rechazo conserva la llave');
  $input=$act('open',$id,['signature'=>$v['editions'][$id]['signature']]);
  $v=$call($input);$again=$call($input);
  pc_expect($again['bag']===$v['bag']&&$view()['pending']['op']===$input['op']&&$again['editions'][$id]['count']===1,'Apertura y recuperación sin duplicar');
  foreach($v['editions'][$id]['rewards'] as $k=>$qty)if($again['pending']['rewards'][$k]<$qty)throw new Exception('Lote incompleto');
  $call(['action'=>'seen','op'=>$input['op']]);
 }
 $v=$call($act('activate','elixir3'));
 pc_expect(wt_campaign($conn,$uid,45)===135,'Multiplicador activo');
 $deny(fn()=>$call($act('activate','elixir0')),'Evita desperdiciar potenciadores');
 $admin=fn($action,$extra)=>wt_admin($conn,$actor,['action'=>$action,'player'=>$pid,'reason'=>'Ensayo','confirm'=>'APLICAR','op'=>bin2hex(random_bytes(16)),'revision'=>$rev]+$extra);
 $admin('trial',[]);
 $id='jewel3';
 $order=$act('open',$id,['amount'=>3,'signature'=>$view()['editions'][$id]['signature']]);
 $deny(fn()=>$call($order),'Tres con dos llaves');
 $admin('adjust',['key'=>'key3','qty'=>3]);
 $deny(fn()=>$call(['amount'=>4]+$order),'Máximo tres');
 $before=$view();$v=$call($order);$again=$call($order);
 $r=$v['pending'];$items=[];
 foreach($before['editions'][$id]['rewards'] as $k=>$qty)$items[$k]=$qty*3;
 foreach($r['draws'] as $pick){$k=$pick['id'];$items[$k]=($items[$k]??0)+$pick['qty'];}
 pc_expect($r['amount']===3&&count($r['draws'])===3&&$r['rewards']==$items&&$again['bag']['key3']===2&&$again['editions'][$id]['count']===$before['editions'][$id]['count']+3,'Lote con 5 llaves, suma y reintento');
 $call(['action'=>'seen','op'=>$order['op']]);
 $v=$call($act('open',$id,['amount'=>2,'signature'=>$again['editions'][$id]['signature']]));
 pc_expect(($v['bag']['key3']??0)===0&&count($v['pending']['draws'])===2,'Abrir dos restantes');
 $call(['action'=>'seen','op'=>$v['pending']['op']]);
 $admin('stop',['key'=>'elixir3']);
 if(!isset($view()['owned']['frame0']))$admin('adjust',['key'=>'frame0','qty'=>1]);
 $v=$call($act('equip','frame0'));
 pc_expect($v['equipment']['frame']==='frame0'&&$v['editions']['jewel0']['odds']['frame0']['bp']===0,'Equipar y excluir piezas obtenidas en otras ediciones');
 $call($act('equip','reset'));
 pc_expect(isset($view()['owned']['frame0']),'Conserva propiedad');
 $admin('publish',['cfg'=>$cfg]);
 pc_expect(wt_rules($conn)['revision']===$rev+1,'Publicación auditada');
}finally{$conn->select_db($source);$conn->query("DROP DATABASE `$test`");}

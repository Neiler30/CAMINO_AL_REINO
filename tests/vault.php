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
 $admin('adjust',['key'=>'frame19','qty'=>1]);
 $gifts=wt_looks($conn,[$uid],true)[$pid]['grants'];
 pc_expect(in_array('frame19',array_column($gifts,'code'))&&!isset(wt_looks($conn,[$pid])[$pid]['grants']),'Entrega especial privada');
 $admin('adjust',['key'=>'frame19','qty'=>-1]);
 pc_expect(!in_array('frame19',array_column(wt_looks($conn,[$uid],true)[$pid]['grants']??[],'code')),'Retirar antes de ver cancela la presentación');
 $catalog=look_report($conn)['items'];
 $conditions=look_conditions($conn,$uid,$cfg,$view()['owned']);
 pc_expect(count($catalog)>=98&&count(array_unique(array_column($catalog,'asset')))===count($catalog),'Arte individual para toda la colección');
 $printed=array_filter($catalog,fn($p)=>$p['kind']==='title'&&!empty($p['lettered'])&&str_contains($p['asset'],'/titles/named/'));
 pc_expect(count($printed)===40&&!empty(look_title($catalog,look_key('title20',$catalog['title20']))['lettered']),'40 títulos oficiales con el nombre en el PNG y rotulación única en el HUD');
 $previous=$cfg;unset($previous['items']['bloom']);
 $previous['items']['stars1']['goal']='pass';$previous['items']['stars1']['target']=4;
 $kept=look_catalog($previous);
 pc_expect(look_pass_slots($kept)[3]==='stars1'&&$kept['items']['bloom']['goal']==='perfect','Conserva posiciones del Pase ya guardadas por el administrador');
 $counts=[];$targets=[];
 foreach($catalog as $key=>$piece){
  if(!in_array($piece['goal'],['legacy','gratitude','vault'],true)){
   $slot=$piece['goal'].'-'.$piece['target'];
   if(isset($targets[$slot]))throw new Exception('Dos piezas en la misma meta · '.$slot);
   $targets[$slot]=$key;
  }
  $goal=$piece['goal'];$counts[$goal]=1+($counts[$goal]??0);
  if($goal==='vault'){
   $e=$cfg['editions']['jewel'.$piece['family']];
   if(!($e['pool'][$key]['rare']??false)||wt_odds($e,[])[$key]['bp']<=0||wt_odds($e,[$key=>true])[$key]['bp']!==0)throw new Exception('Sorteo inválido · '.$key);
  }elseif($goal==='legacy'&&!str_starts_with($conditions[$key]['hint'],'Logro · '))throw new Exception('Logro sin título · '.$key);
 }
 pc_expect($counts['vault']===19&&$counts['pass']===16&&$counts['legacy']===9,'Distribución de piezas y exclusión de únicos');
 $deny(fn()=>$call($act('collect','title2')),'No se obtiene un título del Pase sin reclamar su meta');
 gp_mark($conn,$uid,'pass-1','Pase del Reino · 250 XP',250,['hint'=>1],'pass');
 ach_q($conn,"UPDATE growth_marks SET claimed=NOW() WHERE user_id=? AND code='pass-1'",[$uid]);
 $oldBag=st_bag($conn,$uid);
 $retro=$call($act('collect','title2'));
 pc_expect(isset($retro['owned']['title2'])&&st_bag($conn,$uid)===$oldBag,'Meta anterior permite recuperar solo la pieza');
 $deny(fn()=>$call($act('collect','title2')),'Pieza retroactiva entregada una sola vez');
 $deny(fn()=>$call($act('collect','frame19')),'Meta aún bloqueada');
 $deny(fn()=>$call($act('equip','frame19')),'No equipa sin propiedad');
 $deny(fn()=>$call($act('collect','frame1')),'Sin bienvenida automática');
 $deny(fn()=>$call($act('collect','title1')),'El título exclusivo no es reclamable en la colección');
 $deny(fn()=>$admin('grant',['key'=>'title1','amount'=>1]),'El título exclusivo no se entrega manualmente');
 foreach(range(1,7) as $level){
  ach_q($conn,"INSERT INTO user_level_progress(user_id,level_id,stars) VALUES(?,?,1) ON DUPLICATE KEY UPDATE stars=1",[$uid,$level]);
  $conditions=look_conditions($conn,$uid,$cfg,$view()['owned']);
  pc_expect($conditions[['frame1','glow','stars0','frame2','backdrop0','olive','title20'][$level-1]]['canClaim'],'Nivel distinto '.$level);
 }
 foreach(['frame1','title20','backdrop0','stars0','glow'] as $key){
  pc_expect($conditions[$key]['canClaim'],'Inicio de campaña · '.$key);
  $order=$act('collect',$key,['wear'=>true]);$call($order);$first=$call($order);
  pc_expect($first['equipment'][$catalog[$key]['kind']]===$key,'Reclamar y equipar en la misma operación · '.$key);
  $deny(fn()=>$call($act('collect',$key)),'Sin entregas duplicadas · '.$key);
  $v=$call($act('equip',$key));
  pc_expect($v['equipment'][$catalog[$key]['kind']]===$key,'Equipado · '.$key);
 }
 $look=wt_looks($conn,[$pid])[$pid];
 pc_expect($look['effect']==='glow'&&$look['effectArt']===['motion'=>'glint','asset'=>$catalog['glow']['asset']],'El perfil incluye el movimiento y el motivo equipado');
 $report=look_report($conn);
 pc_expect($report['items']['glow']['equipped']>=1&&$report['items']['glow']['owned']>=1,'Efectos en el estudio');
 $deny(fn()=>$call($act('collect','amethyst')),'No se reclama el efecto de cofre desde el perfil');
 pc_expect($look['banner']['id']==='title20'&&$look['stars']===$catalog['stars0']['asset']&&$look['backdrop']&&$look['frame'],'Perfil y HUD reflejan el equipo');
 $v=$call($act('equip','stars0',['off'=>true]));
 pc_expect(!isset($v['equipment']['stars'])&&isset($v['owned']['stars0']),'Desequipar mantiene la propiedad');
 $tamper=$cfg;$tamper['items']['frame1']['name']='Alteración';
 $deny(fn()=>$admin('publish',['cfg'=>$tamper]),'No se edita por el formulario antiguo');
 $admin('publish',['cfg'=>$cfg]);
 pc_expect(wt_rules($conn)['revision']===$rev+1,'Publicación auditada');
 $edit=['code'=>'title20','revision'=>$rev+1,'active'=>false,'reason'=>'Prueba de edición','name'=>'Testigo del amanecer']+$catalog['title20'];
 $deny(fn()=>look_publish($conn,$uid,$edit,null),'Edición restringida a administradores');
 $deny(fn()=>look_publish($conn,$actor,$edit,'no es una imagen'),'Archivo inválido rechazado');
 $deny(fn()=>look_publish($conn,$actor,['goal'=>'pass','target'=>1,'active'=>true]+$edit,null),'El taller impide solapar dos piezas en la misma meta');
 $report=look_publish($conn,$actor,$edit,null);
 $deny(fn()=>look_publish($conn,$actor,$edit,null),'Rechaza revisiones antiguas');
 $t=$report['items']['title20'];
 pc_expect(!$t['lettered']&&$t['asset']==='imgs/mobile/appearance/titles/title20.png','Al renombrar se usa la base sin la inscripción anterior');
 pc_expect($t['equipped']===1&&$t['owned']===1&&count($report['history'])>0&&$t['state']==='disabled','Informe, baja y auditoría');
 pc_expect(wt_looks($conn,[$pid])[$pid]['banner']['name']===$edit['name']&&isset($view()['owned']['title20']),'Renombrar y retirar conserva el título equipado');
 $effect=['code'=>'glow','revision'=>$report['revision'],'active'=>true,'reason'=>'Prueba de movimiento']+$catalog['glow'];
 $deny(fn()=>look_publish($conn,$actor,['motion'=>'fuera']+$effect,null),'Solo movimientos disponibles en el taller');
 $report=look_publish($conn,$actor,['motion'=>'bloom']+$effect,null);
 pc_expect(wt_looks($conn,[$pid])[$pid]['effectArt']['motion']==='bloom','Cambiar movimiento conserva el efecto equipado');
 $v=$call(['revision'=>$report['revision']]+$act('equip','reset'));
 pc_expect(!$v['equipment']&&!$v['wallet']['title']&&isset($v['owned']['title20'],$v['owned']['glow']),'Restaurar no borra inventario');
}finally{$conn->select_db($source);$conn->query("DROP DATABASE `$test`");}

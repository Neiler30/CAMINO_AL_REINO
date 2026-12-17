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
$test='car_gp_'.bin2hex(random_bytes(6));
$conn->query("CREATE DATABASE `$test` CHARACTER SET utf8mb4");
try{
 $conn->select_db($test);
 foreach($conn->query("SHOW TABLES FROM `$source`")->fetch_all() as [$name]){
  $conn->query("CREATE TABLE `$name` LIKE `$source`.`$name`");
  if(in_array($name,['growth_rules','discipline_rules','books','questions','reward_definitions','achievement_categories','achievement_meta','story_settings','story_editions','campaign_cinematics','config_economia'],true)){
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

 require_once __DIR__.'/../php/includes/treasures.php';
 require_once __DIR__.'/../php/includes/progression_admin.php';
 require_once __DIR__.'/../php/includes/progression_campaign.php';
 $reject=function($fn,$msg){try{$fn();}catch(DomainException $e){pc_expect(true,$msg);return;}throw new Exception($msg);};
 $change=fn($k,$n)=>st_tx($conn,$uid,fn()=>gp_change($conn,$uid,$k,$n,'campaign','test'));
 $action=fn($name,$values=[])=>gp_action($conn,$uid,['action'=>$name]+$values);
 $read=fn()=>$action('view');
 $rank=fn()=>realm_rank((int)$read()['wallet']['points'])['name'];
 $cfg=gp_config($conn);
 pc_expect($rank()==='Bronce'&&$read()['pass']['next']===100,'estado nuevo');
 $change('points',2500);
 pc_expect($rank()==='Oro'&&$read()['summary']['best']==='Oro','ascenso múltiple');
 $action('claim',['code'=>'rank-silver']);
 $change('points',-1500);
 pc_expect($rank()==='Plata'&&$read()['summary']['best']==='Oro','descenso con máximo persistente');
 $change('xp',100);
 pc_expect($read()['pass']['last']===100&&$read()['pass']['next']===250,'pase por XP acumulada');
 $change('points',-1001);
 pc_expect($rank()==='Deudor'&&$read()['wallet']['xp']===100,'deudor sin pérdida de XP');
 $change('points',1);pc_expect($rank()==='Bronce','recuperación a cero');
 $change('points',1000);
 $reject(fn()=>$action('claim',['code'=>'rank-silver']),'premio de rango único');
 $change('xp',1000);
 pc_expect($read()['pass']['last']===1000&&$read()['pass']['next']===2000,'varias metas de XP');
 gp_mark($conn,$uid,'xp-2','Legado',100,['points'=>100],'legacy');
 $reject(fn()=>$action('claim',['code'=>'xp-2']),'premio de XP anterior bloqueado en servidor');
 $events=$action('notices')['events'];
 pc_expect(count($events)===5&&!in_array('xp',array_column($events,'kind'))&&!$action('notices')['events'],'cola sin repeticiones');
 $buy=['request'=>bin2hex(random_bytes(16)),'qty'=>2,'cost'=>80,'code'=>'half','revision'=>$cfg['revision']];
 $reject(fn()=>$action('exchange',$buy),'saldo insuficiente');
 $change('sabiduria',200);
 $reject(fn()=>$action('exchange',['cost'=>1]+$buy),'precio alterado');
 $a=$read();$b=$action('exchange',$buy);$c=$action('exchange',$buy);
 pc_expect($b['wallet']['sabiduria']===$a['wallet']['sabiduria']-80&&$b['summary']['spent']===80&&$c['already']&&$b['bag']['half']===2&&$b['bag']===$c['bag'],'doble clic, cargo único y bolsa');
 pc_expect($c['summary']['knowledge']===$a['summary']['knowledge']&&$c['wallet']['points']===$a['wallet']['points']&&$c['wallet']['xp']===$a['wallet']['xp'],'conserva históricos y competición');
 $data=ach_snapshot($conn,$uid);
 pc_expect($data['trades']===1&&$data['rank_gold']===1&&$data['wisdom_earned']===205,'logros conservados');
 $rules=economy_read($conn);
 $check=economy_payout($rules,3,3,true);
 pc_expect(!array_sum($check)&&economy_payout($rules,3,0)['points']===100,'sin granja y primera victoria tras derrota');
 $special=['parts'=>[['correct'=>1,'id'=>'a'],['correct'=>1,'id'=>'b']]];
 $campaign=fn()=>st_tx($conn,$uid,fn()=>gp_campaign($conn,$uid,20,3,0,$rules,['wisdom_result'=>$special],'winner'));
 pc_expect($campaign()['challenge']===10&&$campaign()===[],'varios desafíos y marcas irrepetibles');
 $deny=fn()=>gp_admin($conn,$uid,['action'=>'gp-report']);
 $reject($deny,'administración restringida');
 $passClaim=['slot'=>0,'revision'=>$cfg['revision']];
 $reject(fn()=>$action('claim-pass',['slot'=>5]+$passClaim),'meta de XP bloqueada');
 $reject(fn()=>$action('claim-pass',['revision'=>0]+$passClaim),'pase obsoleto');
 $reject(fn()=>$action('claim-pass',['slot'=>-1]+$passClaim),'meta inválida');
 $initial=$read();
 $delivered=$action('claim-pass',$passClaim+['qty'=>99,'item'=>'shield']);
 $reject(fn()=>$action('claim-pass',$passClaim),'pase sin doble entrega');
 $after=$read();
 pc_expect($after['pass']['rewards'][0]['claimed']&&$after['bag']['half']===$initial['bag']['half']+1&&$after['wallet']===$initial['wallet']&&$after['bag']===$delivered['bag'],'ficha persistente y cantidad del servidor');
 $wisdom=$action('claim-pass',['slot'=>2]+$passClaim);
 pc_expect($wisdom['wallet']['xp']===$initial['wallet']['xp']&&$wisdom['wallet']['sabiduria']===$initial['wallet']['sabiduria']+20,'premio de Sabiduría sin gastar XP');
 $cfg['passGifts'][0]=['item'=>'shield','qty'=>2];
 $model=gp_simulate($cfg,$rules,1980,'perfect',0,ds_defaults());
 pc_expect($model['special']===1239&&$model['points']===198000&&$model['xp']===89100&&$model['target']===75000,'escala de toda la campaña');
 $cfg['ranks'][1]['min']=2500;
 $reject(fn()=>gp_validate($cfg),'umbrales duplicados');
 $cfg['ranks'][1]['min']=1800;
 $body=['cfg'=>$cfg,'policy'=>'silent','reason'=>'Ensayo de publicación'];
 $view=gp_admin($conn,$actor,['action'=>'gp-preview']+$body);
 pc_expect(gp_config($conn)['ranks'][1]['min']===1000,'borrador aislado');
 $publish=['action'=>'gp-apply','confirm'=>'APLICAR','ticket'=>$view['ticket']]+$body;
 gp_admin($conn,$actor,$publish);
 pc_expect($rank()==='Bronce'&&$read()['summary']['best']==='Oro','publicación sin borrar marcas');
 pc_expect($read()['pass']['rewards'][0]['item']==='half','se conserva el recibo del premio original');
 $reject(fn()=>$action('claim-pass',['revision'=>$cfg['revision']+1]+$passClaim),'editar el pase no repite un premio');
 $reject(fn()=>gp_admin($conn,$actor,$publish),'publicación obsoleta');
 $reject(fn()=>$action('exchange',$buy),'precio versionado');
 $reject(fn()=>pc_apply($conn,$actor,$actor,['type'=>'growth','mode'=>'gpBest'],[],'QA'),'laboratorio aislado');
 foreach(['gpSilver','gpGold','gpDebt','gpNext','gpBag','gpPoor','gpRich','gpDown','gpRewards','gpBest']as$mode)st_tx($conn,$uid,fn()=>pc_apply($conn,$uid,$actor,['type'=>'growth','mode'=>$mode],[],'QA'));
 pc_expect($read()['summary']['best']==='Legendario','escenarios del laboratorio');
}finally{
 $conn->select_db($source);
 if(preg_match('/^car_gp_[a-f0-9]{12}$/D',$test))$conn->query("DROP DATABASE `$test`");
}

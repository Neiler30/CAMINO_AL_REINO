<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/economy_center.php';
require_once __DIR__.'/../php/includes/daily_rewards.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
function ec_assert($ok,string $label):void{if(!$ok)throw new Exception($label);echo "OK $label\n";}
function ec_deny(callable $f,string $label):void{try{$f();}catch(DomainException $e){ec_assert(true,$label);return;}throw new Exception($label);}
$original=$conn->query('SELECT DATABASE()')->fetch_row()[0];$tmp='car_ec_'.bin2hex(random_bytes(6));
$conn->query("CREATE DATABASE `$tmp` CHARACTER SET utf8mb4");
try{
 $conn->select_db($tmp);
 foreach(['growth_rules','growth_marks','growth_log','notifications','achievement_state','player_id_registry','users','daily_rewards','config_economia','economy_admin_log','recompensas_log','abandonment_history'] as $table)
  $conn->query("CREATE TABLE `$table` LIKE `$original`.`$table`");
 $actor=identity_create_user($conn,'Admin QA','admin@example.com',password_hash(bin2hex(random_bytes(16)),PASSWORD_DEFAULT))['id'];
 $uid=identity_create_user($conn,'Cuenta QA','qa@example.com',password_hash(bin2hex(random_bytes(16)),PASSWORD_DEFAULT))['id'];
 ach_q($conn,'UPDATE users SET is_admin=1 WHERE id=?',[$actor]);
 $base=ec_report($conn);
 $cfg=$base['values'];
 ec_assert(economy_payout($cfg,3,null)===['points'=>100,'xp'=>45,'sabiduria'=>12,'bonus'=>0],'victoria original');
 ec_assert(economy_payout($cfg,.5,null)['xp']===7&&economy_payout($cfg,2,3)['xp']===0,'decimales y marca inferior');
 ec_assert(economy_payout($cfg,3,3,true)===['points'=>0,'xp'=>0,'sabiduria'=>0,'bonus'=>0],'repetición y racha');
 $stages=ds_defaults()['stages'];ec_assert(array_column($stages,'cost')===[25,50,75]&&!isset($cfg['abandono_1']),'penalizaciones centralizadas en disciplina');
 $cfg['xp_por_nivel_base']=17;$cfg['puntos_6']=125;$cfg['dia_1_points']=50;$cfg['semana_sabiduria']=9;
 $req=['action'=>'preview','revision'=>$base['revision'],'reason'=>'Ensayo de reglas','values'=>$cfg];
 ec_deny(fn()=>ec_change($conn,$uid,$req),'jugador sin acceso');
 ec_deny(fn()=>ec_change($conn,$actor,['values'=>['puntos_1'=>-1]+$cfg]+$req),'rechaza valores negativos');
 $preview=ec_change($conn,$actor,$req);
 ec_assert(economy_read($conn)===$base['values']&&count($preview['changes'])===4,'previsualización sin mutaciones');
 $apply=['action'=>'apply','token'=>$preview['token'],'confirm'=>'APLICAR']+$req;
 ec_change($conn,$actor,$apply);
 ec_deny(fn()=>ec_change($conn,$actor,$apply),'rechaza duplicado');
 ec_deny(fn()=>ec_change($conn,$actor,$req),'rechaza borrador obsoleto');
 $new=ec_report($conn);$p=economy_payout($new['values'],3,null);
 ec_assert($p['points']===125&&$p['xp']===51&&count($new['history'])===1,'aplicación y auditoría');
 $monday=new DateTimeImmutable('2026-12-14 12:00',new DateTimeZone('America/Bogota'));
 $claim=daily_reward_claim($conn,$uid,$monday);
 ec_assert($claim['points_earned']===50&&daily_reward_claim($conn,$uid,$monday)['already_claimed'],'regalo configurable sin doble cobro');
 for($i=1;$i<7;$i++)$claim=daily_reward_claim($conn,$uid,$monday->modify("+$i days"));
 ec_assert($claim['bonus_claimed']&&$claim['sabiduria_earned']===9&&$claim['points_earned']===350,'bonus semanal independiente');
 ec_assert(count(ec_movements($conn,['filter'=>'points','days'=>0])['rows'])===7,'registro de movimientos');
 ach_q($conn,'UPDATE users SET is_test=1 WHERE id=?',[$uid]);
 ec_assert(!ec_movements($conn,['days'=>0])['rows'],'exclusión de pruebas');
}finally{
 $conn->select_db($original);
 if(preg_match('/^car_ec_[a-f0-9]{12}$/D',$tmp))$conn->query("DROP DATABASE `$tmp`");
}

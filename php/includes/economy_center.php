<?php
declare(strict_types=1);
require_once __DIR__.'/stories.php';

function ec_validate($cfg):array{
 $base=economy_defaults();
 st_check(is_array($cfg)&&!array_diff_key($cfg,$base)&&!array_diff_key($base,$cfg),'La lista de reglas ha cambiado. Recarga Economía.');
 foreach($cfg as $key=>$value){
  $min=$key==='xp_por_nivel_base'?1:0;
  $max=$key==='bonus_racha_activo'?1:1000000;
  st_check(is_int($value)&&$value>=$min&&$value<=$max,economy_fields()[$key][1]." admite enteros entre $min y $max.");
 }
 return array_replace($base,$cfg);
}
function ec_change(mysqli $db,int $actor,array $input):array{
 $action=$input['action']??null;
 st_check(in_array($action,['preview','apply','simulate'],true));
 $cfg=ec_validate($input['values']??null);
 $apply=$action==='apply';$db->begin_transaction();
 try{
  $admin=st_one($db,'SELECT is_admin,is_test,suspended FROM users WHERE id=? FOR UPDATE',[$actor]);
  st_check($admin&&!$admin['is_test']&&$admin['is_admin']&&!$admin['suspended'],'Acceso denegado.');
  if($action==='simulate'){
   $stars=$input['half']??null;$old=$input['previous']??null;
   st_check(is_int($stars)&&$stars>=0&&$stars<=6&&is_int($old)&&$old>=-1&&$old<=6);
   $result=economy_payout($cfg,$stars/2,$old<0?null:$old/2,!empty($input['streak']));
   $week=economy_calendar($cfg);$bonus=economy_week($cfg);
   foreach(['points','xp'] as $k)$bonus[$k]+=array_sum(array_column($week,$k));
   $db->rollback();return ['result'=>$result,'week'=>$bonus];
  }
  $old=economy_read($db,true);
  st_check(hash_equals(hash('sha256',st_json($old)),(string)($input['revision']??'')),'Las reglas se han actualizado desde que abriste el panel. Recarga antes de continuar.');
  $changes=[];
  foreach($cfg as $key=>$val)if($old[$key]!==$val)$changes[$key]=[$old[$key],$val];
  st_check($changes,'El borrador coincide con las reglas publicadas.');
  $reason=$input['reason']??null;
  st_check(is_string($reason)&&trim($reason)!==''&&mb_strlen($reason)<=180,'Indica el motivo del cambio.');
  $version=hash('sha256',st_json([$actor,$old,$cfg,$reason]));
  if(!$apply){
   $db->rollback();$token=bin2hex(random_bytes(16));
   $_SESSION['ec_ticket']=compact('token','version')+['until'=>time()+300];
   return compact('changes','token');
  }
  $ticket=$_SESSION['ec_ticket']??[];unset($_SESSION['ec_ticket']);
  st_check(($ticket['until']??0)>=time()&&hash_equals($ticket['version']??'',$version)&&hash_equals($ticket['token']??'',(string)($input['token']??'')),'La configuración cambió o la vista previa caducó. Recarga Economía.');
  st_check(($input['confirm']??'')==='APLICAR','Escribe APLICAR para confirmar.');
  foreach($cfg as $key=>$v)ach_q($db,'INSERT INTO config_economia(clave,valor) VALUES(?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)',[$key,$v]);
  ach_q($db,'INSERT INTO economy_admin_log(operation_id,actor_id,reason,changes) VALUES(?,?,?,?)',[$ticket['token'],$actor,trim($reason),st_json($changes)]);
  $db->commit();return ['saved'=>true];
 }catch(Throwable $e){$db->rollback();throw $e;}
}
function ec_report(mysqli $db):array{
 $accounts=st_one($db,'SELECT COUNT(*) players,SUM(points) points,SUM(xp) xp,SUM(sabiduria) sabiduria,SUM(points<0) debt FROM users WHERE is_test=0');
 $history=st_rows($db,'SELECT h.operation_id,h.reason,h.created_at,h.changes,u.username FROM economy_admin_log h LEFT JOIN users u ON u.id=h.actor_id ORDER BY h.id DESC LIMIT 100');
 foreach($history as &$h)$h['changes']=json_decode($h['changes'],true);
 $values=economy_read($db);$revision=hash('sha256',st_json($values));
 return compact('accounts','history','values','revision')+['fields'=>economy_fields(),'defaults'=>economy_defaults()];
}
function ec_movements(mysqli $db,array $p):array{
 $filters=['all'=>'1','points'=>"kind IN ('puntos_nivel','evento_puntos','admin_points','abandono')",'xp'=>"kind IN ('xp','admin_xp')",'sabiduria'=>"kind IN ('sabiduria','admin_sabiduria')",'debit'=>'amount<0','admin'=>"kind IN ('admin_xp','admin_points','admin_sabiduria')",'exit'=>"kind='abandono'"];
 $where=$filters[$p['filter']??'']??'1';
 $term=mb_substr(trim((string)($p['q']??'')),0,100);
 $days=(int)($p['days']??30);$period=in_array($days,[1,7,30,90],true)?' AND stamp>=DATE_SUB(NOW(),INTERVAL '.$days.' DAY)':'';
 $page=max(1,min(100000,(int)($p['page']??1)));
 $sql="SELECT u.username,u.player_id,x.* FROM (
  SELECT id,user_id,CONVERT(tipo USING utf8mb4) COLLATE utf8mb4_general_ci kind,valor amount,
         CONVERT(detalle USING utf8mb4) COLLATE utf8mb4_general_ci detail,fecha stamp FROM recompensas_log
  UNION ALL SELECT id,user_id,'abandono',-penalty_points,CONCAT('Abandono · Nivel ',level_id),abandoned_at FROM abandonment_history
 ) x JOIN users u ON u.id=x.user_id WHERE u.is_test=0 AND ($where) $period
 AND (?='' OR LOCATE(?,u.username) OR u.player_id=? OR LOCATE(?,detail)) ORDER BY stamp DESC,x.id DESC,kind LIMIT 26 OFFSET ".(($page-1)*25);
 $rows=st_rows($db,$sql,[$term,$term,$term,$term]);
 return ['rows'=>array_slice($rows,0,25),'more'=>count($rows)>25,'page'=>$page];
}

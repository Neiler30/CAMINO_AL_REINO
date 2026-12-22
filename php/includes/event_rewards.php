<?php
declare(strict_types=1);
require_once __DIR__.'/stories.php';
require_once __DIR__.'/evento_helpers.php';

const EV_GOALS=[
 'info'=>'Solo anuncio', 'gift'=>'Regalo al entrar', 'levels'=>'Niveles distintos superados',
 'answers'=>'Respuestas correctas', 'days'=>'Días consecutivos con victoria',
 'clan'=>'Puntos de campaña del clan'
];
const EV_TARGETS=['camino.php'=>'Ir al Camino','rewards.php'=>'Ver mis premios','clanes.php'=>'Ir a mi clan','profile.php'=>'Ver mi perfil','social.php'=>'Ver comunidad','ranking.php'=>'Ver clasificación'];
const EV_WALLET=['puntos'=>['Puntos','imgs/puntos-ui.webp'],'xp'=>['Experiencia','imgs/xp-ui.webp'],'premio'=>['Sabiduría','imgs/sabiduria-ui.webp']];
const EV_FIELDS='id,nombre,tipo,activo,fecha_inicio,fecha_fin,personaje,fondo,configuracion';
const EV_ORDER="COALESCE(CAST(JSON_VALUE(configuracion,'$.priority') AS SIGNED),0) DESC,fecha_inicio ASC,id DESC";

function ev_version(array $row):string{
 return hash('sha256',st_json(array_map(fn($k)=>(string)($row[$k]??''),explode(',',EV_FIELDS))));
}
function ev_characters():array{
 static $items;
 if(!isset($items)){
  $items=[];
  foreach(character_catalog() as $c)if($c['published']&&character_ready($c))
   $items[$c['id']]=['name'=>$c['name'],'initial'=>$c['initial'],'still'=>$c['assets']['still'],'portrait'=>$c['assets']['portrait']];
 }
 return $items;
}
function ev_bundle(array $cfg):array{
 // All chests open together. A character is a unique unlock, never multiplied.
 $count=max(1,(int)($cfg['cofres']??0));$out=[];
 foreach(array_merge(array_keys(EV_WALLET),ST_ITEMS) as $k){
  $n=(int)($cfg[$k]??0);
  if($k==='xp')$n=(int)round($n*max(1,(float)($cfg['bonus_xp']??1)));
  if($n>0)$out[$k]=$n*$count;
 }
 if(!empty($cfg['companion']))$out['companion']=$cfg['companion'];
 return $out;
}
function ev_task(array $cfg):string{
 $mode=$cfg['delivery']??'info';
 if($mode==='info')return 'Anuncio informativo. Los premios indicados no se pueden reclamar.';
 if($mode==='gift')return 'Regalo disponible una sola vez durante el evento.';
 $range=!empty($cfg['from_level'])?' · Niveles '.$cfg['from_level'].'–'.$cfg['to_level']:'';
 return EV_GOALS[$mode].' · Meta de '.$cfg['goal'].$range.'. '.($mode==='clan'?'Cuenta lo conseguido por los miembros actuales desde su ingreso durante el evento.':'Cuentan las partidas finalizadas durante el evento.');
}
function ev_progress(mysqli $db,int $uid,array $row,array $cfg):array{
 $mode=$cfg['delivery']??'info';
 $receipt=st_one($db,'SELECT created_at,receipt FROM event_claims WHERE event_id=? AND user_id=?',[$row['id'],$uid]);
 if($receipt)return ['claimed'=>$receipt['created_at'],'summary'=>json_decode($receipt['receipt'],true)['summary'],'ready'=>false];
 if($mode==='info'||$mode==='gift')return ['ready'=>$mode==='gift'];
 $params=[$uid,$row['fecha_inicio'],$row['fecha_fin']];
 $sql="SELECT r.level_id,DATE(r.created_at) day_key,r.payload FROM level_result_receipts r ";
 if($mode==='clan'){
  $sql.="JOIN group_members m ON m.user_id=r.user_id AND r.created_at>=m.joined_at
   JOIN groups g ON g.id=m.group_id AND g.is_active=1 JOIN users u ON u.id=m.user_id AND u.is_test=0
   JOIN group_members me ON me.group_id=m.group_id WHERE me.user_id=? ";
 }else $sql.="WHERE r.user_id=? ";
 $sql.="AND r.created_at>=? AND r.created_at<? AND r.created_at<=NOW()";
 if(!empty($cfg['from_level'])){
  $sql.=" AND r.level_id BETWEEN ? AND ?";$params[]=$cfg['from_level'];$params[]=$cfg['to_level'];
 }
 $unique=[];$value=0;$goal=(int)$cfg['goal'];
 foreach(ach_q($db,$sql.' ORDER BY r.created_at',$params)->get_result() as $r){
  $p=json_decode($r['payload'],true);
  if(empty($p['success']))continue;
  if($mode==='answers')$value+=max(0,(int)$p['correct_answers']);
  if(empty($p['passed']))continue;
  if($mode==='clan')$value+=max(0,(int)$p['points_earned']);
  if($mode==='levels')$unique[$r['level_id']]=1;
  if($mode==='days')$unique[$r['day_key']]=1;
 }
 if($mode==='levels')$value=count($unique);
 if($mode==='days'){
  $next=null;$run=0;
  foreach(array_keys($unique) as $day){
   $run=$next===$day?$run+1:1;$value=max($value,$run);
   $next=(new DateTimeImmutable($day))->modify('+1 day')->format('Y-m-d');
  }
 }
 return ['ready'=>$value>=$goal,'value'=>$value,'goal'=>$goal];
}
function ev_summary(array $bundle,array $items):string{
 $parts=[];
 foreach($bundle as $key=>$v){
  if($key==='companion')$parts[]=ev_characters()[$v]['name']??$v;
  else $parts[]=$v.' '.(EV_WALLET[$key][0]??$items[$key]['name']);
 }
 return implode(' · ',$parts);
}
function ev_claim(mysqli $db,int $uid,int $id,string $version):array{
 $db->begin_transaction();
 try{
  st_check(st_one($db,'SELECT id FROM users WHERE id=? AND suspended=0 FOR UPDATE',[$uid]),'Vuelve a iniciar sesión.');
  $row=st_one($db,'SELECT '.EV_FIELDS.' FROM eventos WHERE id=? LOCK IN SHARE MODE',[$id]);
  st_check($row&&$row['activo']&&hash_equals(ev_version($row),$version),'El evento cambió. Actualiza la página.');
  $cfg=evento_decode_config($row['configuracion']);
  $p=ev_progress($db,$uid,$row,$cfg);
  if(isset($p['claimed'])){$db->commit();return ['summary'=>$p['summary'],'already'=>true];}
  st_check(st_one($db,'SELECT 1 WHERE NOW()>=? AND NOW()<?',[$row['fecha_inicio'],$row['fecha_fin']]),'Fuera del horario del evento.');
  $bundle=ev_bundle($cfg);
  st_check($p['ready']&&$bundle,'Aún no puedes reclamar este premio.');
  $items=st_settings($db)['items'];$tag="Evento #$id";
  $bag=st_bag($db,$uid);$existing=false;
  foreach($bundle as $key=>$v){
   if(isset(EV_WALLET[$key])){
    $column=['puntos'=>'points','xp'=>'xp','premio'=>'sabiduria'][$key];
    st_check($v>0&&$v<=1000000);
    gp_change($db,$uid,$column,$v,'event',$tag,null,"event-$id");
    economia_log($db,$uid,$key==='puntos'?'evento_puntos':$column,$v,$tag);
   }elseif($key==='companion'){
    $c=ev_characters()[$v]??null;
    st_check($c&&!$c['initial'],'El compañero está en revisión. Vuelve más tarde.');
    $existing=!empty(array_column(character_collection($db,$uid,false),null,'id')[$v]['owned']);
    if(!$existing)ach_q($db,"INSERT INTO user_characters(user_id,character_id,source) VALUES(?,?,'event')",[$uid,$v]);
   }else{
    st_check(!empty($items[$key]['enabled'])&&$bag[$key]+$v<=10000,'Revisa el espacio y la disponibilidad de tus ayudas.');
    st_check(st_move($db,$uid,$key,$v,'event',(string)$id,"event-$id-$key"));
   }
  }
  $summary=ev_summary($bundle,$items).($existing?' (ya en tu colección)':'');
  $receipt=compact('summary','bundle','existing','version')+['name'=>$row['nombre'],'progress'=>$p];
  ach_q($db,'INSERT INTO event_claims(event_id,user_id,receipt) VALUES (?,?,?)',[$id,$uid,st_json($receipt)]);
  $db->commit();return ['summary'=>$summary,'already'=>false,'character'=>$existing?null:($bundle['companion']??null),'wallet_changed'=>(bool)array_intersect_key($bundle,EV_WALLET)];
 }catch(Throwable $e){$db->rollback();throw $e;}
}

<?php
declare(strict_types=1);
require_once __DIR__.'/evento_player.php';

const EV_ACTIONS=['save'=>'Guardar cambios','create'=>'Crear evento','pause'=>'Pausar','publish'=>'Publicar','end'=>'Finalizar ahora','archive'=>'Archivar','restore'=>'Recuperar en pausa','delete'=>'Eliminar'];
function ev_catalog(mysqli $db):array{
 $art=[''=>'Según la categoría','imgs/mobile/events/genesis-garden-v1.webp'=>'Jardín del Edén','imgs/mobile/kingdom-scene-v2.webp'=>'Reino','imgs/mobile/clans/camp-v1.webp'=>'Campamento','imgs/mobile/characters/garden-v1.webp'=>'Jardín de compañeros'];
 foreach(['ark'=>'Arca','city'=>'Ciudad','desert'=>'Desierto','egypt'=>'Egipto','garden'=>'Creación','lake'=>'Lago','sea'=>'Mar','sinai'=>'Sinaí','temple'=>'Templo','village'=>'Aldea'] as $id=>$name)
  $art["imgs/mobile/world/$id-v2.webp"]=$name;
 foreach(evento_get_background_catalog() as $a)$art[$a['filename']]=$a['label'];
 $figures=[''=>'Sin figura'];$cast=ev_characters();
 foreach(evento_get_supported_types() as $type){
  foreach(evento_list_asset_urls($type) as $url){
   $file=basename($url);
   $figures['art:'.$type.'/'.$file]=ucfirst(str_replace(['-cartoon-v1','-'],' ',pathinfo($file,PATHINFO_FILENAME))).' · '.evento_get_type_definition($type)['label'];
  }
 }
 foreach($cast as $id=>$c)$figures['cast:'.$id]=$c['name'].' · Compañero';
 return ['types'=>evento_get_type_definitions(),'art'=>$art,'figures'=>$figures,'cast'=>$cast,'items'=>st_settings($db)['items'],'goals'=>EV_GOALS,'targets'=>EV_TARGETS,'actions'=>EV_ACTIONS];
}
function ev_now(mysqli $db):string{return $db->query('SELECT NOW()')->fetch_row()[0];}
function ev_state(array $r,string $now):string{
 if(!$r['activo'])return !empty(evento_decode_config($r['configuracion'])['archived'])?'archived':'paused';
 return $r['fecha_fin']<=$now?'ended':($r['fecha_inicio']>$now?'future':'live');
}
function ev_record(array $r,string $now,array $items):array{
 $view=event_player_view($r,'../',strtotime($now),$items);
 $r['state']=ev_state($r,$now);
 $r['version']=ev_version($r);
 $r['config']=evento_resolve_config($r['tipo'],evento_decode_config($r['configuracion']));
 unset($r['configuracion']);
 return $r+array_intersect_key($view,array_flip(['art','character','rewards','task','icon','delivery']));
}
function ev_directory(mysqli $db,int $id=0):array{
 $now=ev_now($db);$cat=ev_catalog($db);
 $rows=st_rows($db,'SELECT '.EV_FIELDS.',(SELECT COUNT(*) FROM event_claims c WHERE c.event_id=eventos.id) claims,
 (SELECT COUNT(*) FROM modales_globales m WHERE m.evento_id=eventos.id) notices FROM eventos '.($id?'WHERE id=? ':'').'ORDER BY '.EV_ORDER,$id?[$id]:[]);
 st_check(!$id||$rows,'No se encontró el evento.');
 $events=array_map(fn($r)=>ev_record($r,$now,$cat['items']),$rows);
 $log=st_rows($db,'SELECT l.event_id,l.action,l.reason,l.created_at,l.changes,u.username FROM event_admin_log l LEFT JOIN users u ON u.id=l.actor '.($id?'WHERE l.event_id=? ':'').'ORDER BY l.id DESC LIMIT 60',$id?[$id]:[]);
 foreach($log as &$entry)$entry['changes']=json_decode($entry['changes'],true);
 $links=$id?st_rows($db,'SELECT id,titulo,activo FROM modales_globales WHERE evento_id=?',[$id]):[];
 return compact('events','now','log','links','cat');
}
function ev_receipts(mysqli $db,int $id,int $page,string $search):array{
 $args=[$id,$search,$search];$offset=25*max(0,min(1000000,$page));
 $rows=st_rows($db,"SELECT u.username,u.player_id,u.is_test,c.created_at,JSON_VALUE(c.receipt,'$.summary') summary
 FROM event_claims c JOIN users u ON u.id=c.user_id WHERE c.event_id=? AND (LOCATE(?,u.username)>0 OR LOCATE(?,u.player_id)>0)
 ORDER BY c.created_at DESC,c.user_id DESC LIMIT 26 OFFSET $offset",$args);
 return ['rows'=>array_slice($rows,0,25),'more'=>count($rows)>25];
}
function ev_number($value,int $low=0,int $high=100000):int{
 $i=filter_var($value,FILTER_VALIDATE_INT);
 st_check($i!==false&&$i>=$low&&$i<=$high,"Usa un número entero entre $low y $high.");
 return $i;
}
function ev_text($value,int $max):string{
 st_check(is_string($value)&&mb_strlen($value)<=$max,"El texto debe tener hasta $max caracteres.");
 return trim($value);
}
function ev_date($str):string{
 $str=str_replace('T',' ',(string)$str);
 if(strlen($str)===16)$str.=':00';
 $d=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$str,new DateTimeZone('America/Bogota'));
 st_check($d&&$d->format('Y-m-d H:i:s')===$str&&$str>='2000'&&$str<'2100','Revisa las fechas del evento.');
 return $str;
}
function ev_edit(array $in,array $old,array $cat,bool $preview=false):array{
 $tipo=$in['tipo'];$def=$cat['types'][$tipo]??null;
 st_check($def,'Categoría no válida.');
 $nombre=ev_text($in['nombre'],100);st_check($nombre!==''||$preview,'Escribe un nombre.');
 $fecha_inicio=ev_date($in['fecha_inicio']);$fecha_fin=ev_date($in['fecha_fin']);
 st_check($fecha_fin>$fecha_inicio,'El cierre debe ser posterior al inicio.');
 $activo=ev_number($in['activo'],0,1);
 $fondo=$in['fondo']??'';$personaje=$in['personaje']??'';
 st_check(isset($cat['art'][$fondo])||$fondo===($old['fondo']??null),'Selecciona un paisaje del catálogo.');
 st_check(isset($cat['figures'][$personaje])||$personaje===($old['personaje']??null),'Selecciona una figura del catálogo.');
 $cfg=evento_decode_config($old['configuracion']??null);
 $mode=$in['delivery']??'info';
 st_check(isset(EV_GOALS[$mode]),'Elige una modalidad de entrega.');
 foreach(['tiempo','preguntas','dias','misiones','meta','goal','from_level','to_level','archived','companion','target','description','eyebrow','cta','rareza'] as $key)unset($cfg[$key]);
 $cfg['delivery']=$mode;
 foreach(['description'=>350,'eyebrow'=>55,'cta'=>40,'rareza'=>22] as $key=>$limit){
  $s=ev_text($in[$key]??'',$limit);if($s!=='')$cfg[$key]=$s;
 }
 if(!empty($in['target'])){
  st_check(isset(EV_TARGETS[$in['target']]));$cfg['target']=$in['target'];
 }
 $cfg['priority']=ev_number($in['priority']??0,0,999);
 $cfg['position']=ev_number($in['position']??50,15,85);
 $cfg['focus']=ev_number($in['focus']??48,0,100);
 $cfg['size']=ev_number($in['size']??100,40,120);
 foreach(['puntos','premio','xp','cofres',...ST_ITEMS] as $key){
  $limit=$key==='cofres'?20:(in_array($key,ST_ITEMS,true)?100:1000000);
  $cfg[$key]=ev_number(($in[$key]??'')===''?0:$in[$key],0,$limit);
 }
 $bonus=$in['bonus_xp']??0;
 st_check(is_numeric($bonus)&&$bonus>=0&&$bonus<=100&&round((float)$bonus,2)==(float)$bonus,'El factor admite hasta dos decimales y un máximo de 100.');
 $cfg['bonus_xp']=(float)$bonus;
 if($mode==='info'){
  foreach($def['fields'] as $f)if(!in_array($f['key'],['cofres','rareza'],true))
    $cfg[$f['key']]=ev_number($in['fact']??$f['default'],(int)$f['min'],1000000);
  foreach(['xp',...ST_ITEMS] as $key)$cfg[$key]=0;
 }else{
  if($mode!=='gift'){
   $cfg['goal']=ev_number($in['goal']??1,1,1000000);
   if(!empty($in['from_level'])||!empty($in['to_level'])){
    $cfg['from_level']=ev_number($in['from_level'],1,1980);
    $cfg['to_level']=ev_number($in['to_level'],$cfg['from_level'],1980);
   }
   if($mode==='levels')st_check($cfg['goal']<=($cfg['to_level']??1980)-($cfg['from_level']??1)+1,'La meta supera los niveles del intervalo.');
   if($mode==='days')st_check($cfg['goal']<=(int)(new DateTimeImmutable(substr($fecha_inicio,0,10)))->diff(new DateTimeImmutable(substr($fecha_fin,0,10)))->days+(substr($fecha_fin,11)==='00:00:00'?0:1),'El evento no dura suficientes días.');
  }
  if(!empty($in['companion'])){
   $c=$cat['cast'][$in['companion']]??null;st_check($c&&!$c['initial'],'Elige un compañero publicado.');
   $cfg['companion']=$in['companion'];
  }
  $bundle=ev_bundle($cfg);
  st_check($preview||$bundle,'Añade al menos un premio para habilitar la entrega.');
  foreach($bundle as $k=>$v){
   if($k==='companion')continue;
   if(isset(EV_WALLET[$k]))st_check($v<=1000000,'Máximo de un millón por recurso en total.');
   else st_check($v<=100&&!empty($cat['items'][$k]['enabled']),'Usa ayudas activas, máximo 100 por tipo en total.');
  }
 }
 $id=(int)($old['id']??0);
 return compact('id','nombre','tipo','activo','fecha_inicio','fecha_fin','personaje','fondo')+['configuracion'=>evento_encode_config($cfg)];
}

function ev_changes(array $old,array $new):array{
 $flat=function($r){
  $c=evento_decode_config($r['configuracion']??null);unset($r['configuracion']);
  return $r+$c;
 };
 $a=$flat($old);$b=$flat($new);$changes=[];
 foreach(array_unique(array_merge(array_keys($a),array_keys($b))) as $k){
  $x=(string)($a[$k]??'');$y=(string)($b[$k]??'');
  if($x!==$y&&$k!=='id')$changes[]=[$k,$x,$y];
 }
 return $changes;
}
function ev_current(mysqli $db,int $id,string $version,bool $lock=false):array{
 if(!$id)return [];
 $r=st_one($db,'SELECT '.EV_FIELDS.' FROM eventos WHERE id=?'.($lock?' FOR UPDATE':''),[$id]);
 st_check($r&&hash_equals(ev_version($r),$version),'El evento cambió. Recarga la ficha antes de continuar.');
 return $r;
}
function ev_plan(mysqli $db,int $actor,array $in,bool $preview):array{
 $id=ev_number($in['id']??0,0,2147483647);$version=$in['version']??'';
 $old=ev_current($db,$id,$version);
 $cat=ev_catalog($db);$now=ev_now($db);$action=$in['operation']??'save';
 st_check(isset(EV_ACTIONS[$action])&&($id?($action!=='create'):$action==='create'));
 $new=$old;
 if($action==='save'||$action==='create'){
  st_check(!$old||ev_state($old,$now)!=='archived','Recupera el evento para editarlo.');
  $new=ev_edit($in,$old,$cat,$preview);
  if(!$preview&&$new['activo']&&$new['fecha_fin']<=$now&&(!$old||!$old['activo']))throw new DomainException('Actualiza el cierre para publicar.');
 }elseif($action==='delete'){
  $new=[];
 }elseif($action==='end'){
  st_check(ev_state($old,$now)==='live'&&$old['fecha_inicio']<$now);$new['fecha_fin']=$now;
 }else{
  if($action==='publish')st_check($old['fecha_fin']>$now,'Actualiza el cierre para publicar.');
  $new['activo']=(int)($action==='publish');
  $cfg=evento_decode_config($old['configuracion']);
  if($action==='archive')$cfg['archived']=1;else unset($cfg['archived']);
  $new['configuracion']=evento_encode_config($cfg);
 }
 $claims=$id?(int)st_one($db,'SELECT COUNT(*) n FROM event_claims WHERE event_id=?',[$id])['n']:0;
 $links=$id?(int)st_one($db,'SELECT COUNT(*) n FROM modales_globales WHERE evento_id=?',[$id])['n']:0;
 if(!$new)st_check(!$claims&&!$links,'Este evento tiene entregas o avisos vinculados. Puedes archivarlo.');
 $view=event_player_view($new?:$old,'../',strtotime($now),$cat['items']);
 $summary=implode(' · ',array_map(fn($r)=>$r['value'].' '.$r['label'],$view['rewards']));
 if($preview){
  ob_start();event_player_card($view,false,true);$html=ob_get_clean();
  return compact('html','summary')+['cta'=>$view['cta'],'task'=>$view['task']];
 }
 $changes=ev_changes($old,$new);st_check($changes,'No hay cambios para guardar.');
 $ticket=bin2hex(random_bytes(20));
 foreach($_SESSION['event_plans']??[] as $key=>$plan)if($plan['until']<time())unset($_SESSION['event_plans'][$key]);
 $_SESSION['event_plans'][$ticket]=compact('actor','action','id','version','new','changes')+['until'=>time()+600];
 $_SESSION['event_plans']=array_slice($_SESSION['event_plans'],-8,null,true);
 return compact('ticket','changes','claims','links','summary')+['name'=>$view['name'],'task'=>$view['task'],'state'=>$new?ev_state($new,$now):'deleted'];
}
function ev_commit(mysqli $db,int $actor,array $in):array{
 $ticket=$in['ticket']??'';$plan=$_SESSION['event_plans'][$ticket]??null;
 st_check($plan&&$plan['actor']===$actor&&$plan['until']>=time(),'Revisa de nuevo los cambios.');
 $id=$plan['id'];$action=$plan['action'];$new=$plan['new'];
 $reason=ev_text($in['reason']??'',220);
 st_check(mb_strlen($reason)>=3,'Indica el motivo del cambio.');
 if(!$new)st_check(($in['confirm']??'')===(string)$id,'Escribe el número del evento para eliminarlo.');
 unset($_SESSION['event_plans'][$ticket]);
 $db->begin_transaction();
 try{
  st_check(st_one($db,'SELECT id FROM users WHERE id=? AND is_admin=1 AND is_test=0 AND suspended=0 FOR UPDATE',[$actor]));
  ev_current($db,$id,$plan['version'],true);
  if(!$new){
   st_check(!st_one($db,'SELECT id FROM modales_globales WHERE evento_id=? FOR UPDATE',[$id])&&!st_one($db,'SELECT user_id FROM event_claims WHERE event_id=? LIMIT 1',[$id]),'Hay entregas o avisos. Archiva el evento.');
   ach_q($db,'DELETE FROM eventos WHERE id=?',[$id]);
  }else{
   $cols=array_slice(explode(',',EV_FIELDS),1);
   $values=array_map(fn($key)=>$new[$key],$cols);
   if($id)ach_q($db,'UPDATE eventos SET '.implode('=?,',$cols).'=? WHERE id=?',[...$values,$id]);
   else $id=(int)ach_q($db,'INSERT INTO eventos ('.implode(',',$cols).') VALUES (?,?,?,?,?,?,?,?)',$values)->insert_id;
  }
  ach_q($db,'INSERT INTO event_admin_log(event_id,actor,action,reason,changes) VALUES (?,?,?,?,?)',[$id,$actor,$action,$reason,st_json($plan['changes'])]);
  $db->commit();return ['id'=>$new?$id:0];
 }catch(Throwable $e){$db->rollback();throw $e;}
}

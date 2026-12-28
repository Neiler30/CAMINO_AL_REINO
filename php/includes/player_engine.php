<?php
declare(strict_types=1);
require_once __DIR__.'/player_actions.php';

function pc_diff(array $before,array $after):array{
 $changes=[];
 foreach($before['user'] as $field=>$v)if($after['user'][$field]!==$v)$changes[]=[$field,$v,$after['user'][$field]];
 foreach(PC_TABLES as $table=>$label){
  $a=$before[$table];$b=$after[$table];if($a===$b)continue;
  $key=match($table){
   'user_level_progress','achievement_first_levels'=>'level_id','story_bag'=>'item','user_characters'=>'character_id',
   'growth_marks'=>'code','user_reward_progress','achievement_deliveries'=>'reward_id','story_readings'=>'story_id','campaign_onboarding'=>'cue',
   'achievement_inventory'=>'item_key','player_admin_flags'=>'item','campaign_guide_preferences'=>'guide',default=>null
  };
  if(in_array($table,['discipline_cycles','discipline_bans'],true)){
   $show=fn($rows)=>implode(', ',array_map(fn($r)=>isset($r['status'])?$r['status'].' · '.$r['reason']:$r['strikes'].' avisos',$rows));
   $changes[]=[$label,$show($a),$show($b)];continue;
  }
  if(!$key){
   if($table==='achievement_showcase'){
    foreach(['trophies'=>'Trofeos','title'=>'Título','frame'=>'Marco'] as $field=>$item){
     $old=$a[0][$field]??null;$new=$b[0][$field]??null;
     if($old!==$new)$changes[]=[$label.' · '.$item,$old,$new];
    }
   }elseif($table==='achievement_state'){
    $old=json_decode($a[0]['stats']??'{}',true);$new=json_decode($b[0]['stats']??'{}',true);
    foreach(array_unique([...array_keys($old),...array_keys($new)]) as $k){
     if($k==='_books'||str_contains($k,'.')||($old[$k]??null)===($new[$k]??null))continue;
     $changes[]=[$label.' · '.$k,is_array($old[$k]??null)?count($old[$k]):($old[$k]??null),is_array($new[$k]??null)?count($new[$k]):($new[$k]??null)];
    }
   }else $changes[]=[$label,count($a),count($b)];
   continue;
  }
  $index=function($rows)use($key,$table){
   $out=[];foreach($rows as $r){
    $k=isset($r['kind'])?$r['kind'].' · '.$r[$key]:$r[$key];
    $out[$k]=match($table){
     'user_level_progress'=>$r['stars'].' ★','achievement_first_levels'=>$r['half_stars']/2 .' ★',
     'growth_marks'=>$r['label'].' · '.($r['claimed']?'Recibido':'Por reclamar').' · '.$r['gift'],
     'user_reward_progress'=>$r['status'].' · '.$r['current_progress'],
     'story_readings'=>$r['outcome'].' · '.($r['prize']?:'sin premio'),
     'campaign_onboarding'=>$r['status'].' #'.$r['generation'],
     default=>$r['qty']??$r['source']??$r['value']??'Sí'
    };
   }return $out;
  };
  $a=$index($a);$b=$index($b);
  foreach(array_unique([...array_keys($a),...array_keys($b)]) as $k){
   $v=$a[$k]??null;$w=$b[$k]??null;
   if($v===$w||($v===null&&$w==='blocked · 0'))continue;
   $changes[]=[$label.' · '.$k,$v,$w];
  }
 }
 return $changes;
}
function pc_log(mysqli $db,int $uid,int $actor,string $op,string $type,string $reason,array $changes,string $result='aplicado'):void{
 ach_q($db,'INSERT INTO player_admin_log(operation_id,user_id,actor_id,action,reason,outcome,changes) VALUES(?,?,?,?,?,?,?)',
 [$op,$uid,$actor,mb_substr($type,0,64),$reason,$result,st_json($changes)]);
}
function pc_process(mysqli $db,int $id,int $actor,array $d,array $catalog):array{
 $action=$d['action']??'';$token=bin2hex(random_bytes(16));$reason='';$title='';
 $db->begin_transaction();
 try{
  $admin=pc_user($db,$actor,true);st_check($admin['is_admin']&&!$admin['suspended']&&!$admin['is_test'],'Acceso denegado.');
  $u=pc_user($db,$id,true);
  if($action==='history'){
   $entry=st_one($db,'SELECT changes FROM player_admin_log WHERE user_id=? AND operation_id=?',[$id,$d['id']]);
   st_check($entry,'Operación desconocida.');$db->rollback();return ['changes'=>json_decode($entry['changes'],true)];
  }
  if($action==='preset'){
   $preset=st_one($db,"SELECT payload FROM player_admin_saves WHERE id=? AND actor_id=? AND kind='preset'",[$d['id'],$actor]);
   st_check($preset);$db->rollback();return ['preset'=>json_decode($preset['payload'],true)];
  }
  st_check(!$u['is_admin']||$id===$actor,'La ficha de otro administrador es de solo lectura.');
  $ops=$d['ops']??[];$policy=$d['policy']??'only';
  st_check(in_array($action,['preview','apply','save'],true)&&in_array($policy,['only','metrics','evaluate','collect'],true));
  st_check(is_array($ops)&&array_is_list($ops)&&count($ops)<=40,'Máximo 40 operaciones por lote.');
  $types=array_column($ops,'type');st_check(count($ops)===count($types));
  $lab=($d['lab']??false)===true;
  if($lab||$action==='save'||count($ops)>1)st_check($u['is_test'],'Este escenario requiere una cuenta de prueba.');
  $safe=['growth','discipline','campaign','bag','wallet','reward','character','story','cue','stats','practice','reset','guide','evaluate'];
  foreach($ops as $op){
   st_check(is_array($op)&&is_string($op['type'])&&in_array($op['type'],[...$safe,'grant_daily','reopen_rewards','restore','profile','security','undo'],true));
   if($lab||$action==='save'||count($ops)>1)st_check(in_array($op['type'],$safe,true),'No se puede combinar con un escenario.');
   if(isset($op['mode']))st_check(is_string($op['mode']),'Modalidad no válida.');
   if(in_array($op['type'],['bag','wallet'],true))st_check(!empty($op['values'])&&in_array($op['mode']??'set',['set','delta'],true),'Revisa las cantidades.');
   if(in_array($op['type'],['reward','character','story'],true))st_check(isset($op['mode'])&&($op['mode']==='initial'||!empty($op['ids'])),'Selecciona elementos.');
   if($op['type']==='reset')st_check(!empty($op['keys']),'Selecciona qué restablecer.');
   foreach(['values','ids','keys','levels'] as $f)if(isset($op[$f]))st_check(is_array($op[$f]));
  }
  if($action==='save'){
   $kind=$d['kind'];$name=pc_text($d['name'],80);
   st_check(in_array($kind,['snapshot','preset'],true));
   if($kind==='preset'){
    st_check(count($ops)>0&&!preg_match('/password|secret|token|correo|email/i',st_json($ops)));
    $payload=['ops'=>$ops,'policy'=>$policy];
   }else {
    $payload=pc_state($db,$id,true);$payload['_captured']=time();
    // Keep the history while stripping identifiers of playable attempts.
    foreach($payload['achievement_events'] as &$entry){
     if(preg_match('/[a-f0-9]{64}/',$entry['event_key']))$entry['event_key']='saved-'.substr(hash('sha256',$entry['event_key']),0,48);
    }unset($entry);
    foreach($payload['story_ledger'] as &$entry)if($entry['source']==='campaign'){
      $entry['origin']='snapshot';$entry['op']='saved-'.substr(hash('sha256',$entry['op']),0,48);
    }unset($entry);
   }
   ach_q($db,'INSERT INTO player_admin_saves(user_id,actor_id,kind,name,payload) VALUES(?,?,?,?,?)',[$id,$actor,$kind,$name,st_json($payload)]);
   pc_log($db,$id,$actor,$token,$kind,$name,[['Copia privada',null,$name]]);
   $db->commit();return ['ok'=>true];
  }
  st_check(count($ops)>0,'Añade al menos un cambio.');
  $reason=pc_text($d['reason']??null,180);
  $title=$types===['reopen_rewards']?'Quitar todos los premios':($lab?'Laboratorio · ':'').implode(', ',$types);
  if($types===['grant_daily']){
   st_check($policy==='only','Entrega el premio por separado.');
   $title='Premio diario · '.(($ops[0]['day']??null)==='bonus'?'Bono semanal':'Día '.pc_int($ops[0]['day']??null,1,7));
  }
  $sensitive=(bool)array_intersect(['profile','security'],$types);
  if($sensitive||in_array('reopen_rewards',$types,true)||in_array('restore',$types,true)||in_array('undo',$types,true))st_check($policy==='only','No se admite reevaluación para esta operación.');
  $critical=$sensitive||in_array('reopen_rewards',$types,true)||in_array('restore',$types,true)||in_array('reset',$types,true)||$u['is_admin'];
  if($sensitive)st_check(!$u['is_admin'],'Modifica los datos de administrador desde su perfil.');
  $before=pc_state($db,$id,true);
  $before['user']+=array_intersect_key($u,array_flip(['username','email','sexo','suspended','is_test','session_epoch']));
  $before['user']['attempts']=(int)st_one($db,"SELECT COUNT(*) n FROM story_runs WHERE user_id=? AND status='active' FOR UPDATE",[$id])['n'];
  $reportCampaign=(bool)array_intersect(['campaign','reset','restore','story','practice'],$types);
  if($reportCampaign){
   foreach(['story_runs'=>'saved_runs','level_result_receipts'=>'results'] as $table=>$name)
    $before['user'][$name]=(int)st_one($db,"SELECT COUNT(*) n FROM $table WHERE user_id=? FOR UPDATE",[$id])['n'];
  }
  // Campaign changes affect cumulative stars and medallions.
  if($reportCampaign){$priorMap=[];ach_campaign_metrics($db,$id,$priorMap);}
  if(in_array('reopen_rewards',$types,true))st_check(!$before['user']['attempts'],'Espera a que el jugador termine su partida de campaña.');
  $rules=in_array('reopen_rewards',$types,true)?gp_config($db)['revision']:null;
  $version=hash('sha256',st_json([$actor,$id,$before,$catalog,$ops,$policy,$reason,$lab,$rules]));
  if($action==='apply'){
   $ticket=$_SESSION['pc_ticket']??[];unset($_SESSION['pc_ticket']);
   st_check(($ticket['until']??0)>=time()&&hash_equals($ticket['token']??'',(string)($d['ticket']??''))&&hash_equals($ticket['version']??'',$version),'La cuenta cambió o la vista previa caducó. Revisa de nuevo.');
   $token=$ticket['token'];
   if($critical)st_check(($d['confirm']??'')===$u['player_id'],'Confirma el ID público.');
   if($sensitive)st_check(password_verify((string)($d['auth']??''),st_one($db,'SELECT password FROM users WHERE id=?',[$actor])['password']),'Confirma tu contraseña de administrador.');
  }
  foreach($ops as $op)pc_apply($db,$id,$actor,$op,$catalog,$reason);
  if(!$sensitive){
   ach_q($db,'UPDATE achievement_state SET last_evaluated=NULL,catalog_version=0 WHERE user_id=?',[$id]);
   if($policy==='metrics')ach_snapshot($db,$id);
   if(in_array($policy,['evaluate','collect'],true)){
    $earned=ach_evaluate($db,$id,true);
    if($policy==='collect'){
     $defs=pc_defs($db);foreach($earned as $item)if(!ach_pending_rewards($defs[$item['id']]['rewards']))ach_claim_locked($db,$id,$item['id'],false);
    }
   }
  }
  $after=pc_state($db,$id,true);$after['user']+=array_intersect_key(pc_user($db,$id),$before['user']);
  $after['user']['attempts']=(int)st_one($db,"SELECT COUNT(*) n FROM story_runs WHERE user_id=? AND status='active'",[$id])['n'];
  if($reportCampaign){
   foreach(['story_runs'=>'saved_runs','level_result_receipts'=>'results'] as $table=>$name)
    $after['user'][$name]=(int)st_one($db,"SELECT COUNT(*) n FROM $table WHERE user_id=?",[$id])['n'];
  }
  $changes=pc_diff($before,$after);
  if($types===['grant_daily']){
   $changes=array_values(array_filter($changes,fn($c)=>$c[0]!==PC_TABLES['daily_rewards']));
   array_unshift($changes,[$title.' · Semana del '.$ops[0]['week'],'Pendiente','Entregado']);
  }
  if($reportCampaign){
   $nextMap=[];ach_campaign_metrics($db,$id,$nextMap);
   foreach(['stars'=>'Estrellas','levels'=>'Niveles superados','books_completed'=>'Libros completos'] as $k=>$label)
    if($nextMap[$k]!==$priorMap[$k])array_unshift($changes,[$label,$priorMap[$k],$nextMap[$k]]);
   $tiers=['locked'=>'Sin obtener','bronze'=>'Bronce','silver'=>'Plata','gold'=>'Oro'];
   foreach($nextMap['_books'] as $i=>$book){
    $previous=$priorMap['_books'][$i]['state'];
    if($previous!==$book['state'])array_unshift($changes,['Medallón · '.$book['name'],$tiers[$previous],$tiers[$book['state']]]);
   }
  }
  if($sensitive)$changes[]=['Seguridad',null,$ops[0]['mode']??'Datos de perfil'];
  $signature=hash('sha256',st_json($changes));
  if($action==='preview'){
   $db->rollback();
   $_SESSION['pc_ticket']=compact('token','version','signature')+['until'=>time()+300];
   return compact('changes','critical','sensitive')+['ticket'=>$token];
  }
  st_check(hash_equals($ticket['signature'],$signature),'Hubo cambios en las reglas o los resultados. Previsualiza otra vez.');
  pc_log($db,$id,$actor,$token,$title,$reason,$changes);
  if($title==='wallet'&&$policy==='only')ach_q($db,'UPDATE player_admin_log SET state_hash=? WHERE operation_id=?',[hash('sha256',st_json(pc_state($db,$id,true))),$token]);
  $db->commit();return ['ok'=>true,'operation'=>$token];
 }catch(Throwable $e){
  $db->rollback();
  if($action==='apply'&&$reason!==''&&isset($admin,$u)&&$admin['is_admin']){
   pc_log($db,$id,$actor,bin2hex(random_bytes(16)),$title,$reason,[],'rechazado');
  }
  throw $e;
 }
}

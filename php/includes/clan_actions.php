<?php
declare(strict_types=1);
require_once __DIR__.'/clan_center.php';

function cc_operation(array $o):array{
 // Build a fresh allowlisted operation. A clan can never change credentials, campaign or roles in users.
 $type=$o['type']??'';$mode=$o['mode']??'';$item=$o['item']??null;
 if(in_array($type,['wallet','bag'],true)){
  st_check(in_array($mode,['add','take','set'],true)&&is_array($o['values']??null)&&$o['values'],'Indica las cantidades.');
  $values=[];
  foreach($o['values'] as $k=>$v){
   $n=pc_int($v,$mode==='set'&&$k==='points'?-300:($mode==='set'?0:1),$type==='bag'?10000:2147483647);
   $values[$k]=$mode==='take'?-$n:$n;
  }
  return ['type'=>$type,'values'=>$values,'mode'=>$mode==='set'?'set':'delta'];
 }
 if($type==='character'){
  st_check(in_array($mode,['give','take'],true)&&is_string($item));
  return ['type'=>$type,'mode'=>$mode,'ids'=>[$item]];
 }
 st_check($type==='reward'&&in_array($mode,['claim','pending','revoke','trophy','hide','grant','remove'],true),'Recurso no permitido.');
 return ['type'=>$type,'mode'=>$mode,'ids'=>[pc_int($item,1,PHP_INT_MAX)],'index'=>$o['index']??null];
}
function cc_member_changes(mysqli $db,int $uid,int $actor,array $op,string $reason):array{
 $before=pc_state($db,$uid,true);
 pc_apply($db,$uid,$actor,$op,[],$reason);
 $diff=pc_diff($before,pc_state($db,$uid,true));
 if($diff)ach_q($db,'UPDATE achievement_state SET last_evaluated=NULL,catalog_version=0 WHERE user_id=?',[$uid]);
 return $diff;
}
function cc_process(mysqli $db,int $gid,int $actor,array $d):array{
 $action=$d['action']??'';$apply=$action==='apply';$op=$d['op']??null;
 st_check(in_array($action,['preview','apply'],true)&&is_array($op));
 $type=$op['type']??'';st_check(is_string($type)&&isset(CC_ACTIONS[$type])&&($gid===0)===($type==='create'),'Acción desconocida.');
 $reason=pc_text($d['reason']??null,160);
 $token=bin2hex(random_bytes(16));$changes=[];$logs=[];$orig=$gid;
 $db->begin_transaction();
 try{
  $admin=pc_user($db,$actor,true);st_check($admin['is_admin']&&!$admin['suspended']&&!$admin['is_test'],'Acceso denegado.');
  $g=$gid?st_one($db,'SELECT * FROM groups WHERE id=? FOR UPDATE',[$gid]):null;
  st_check(!$gid||$g,'Clan no encontrado.');
  $members=$gid?st_rows($db,'SELECT m.user_id,m.role,m.joined_at,u.username,u.player_id,u.points,u.is_test,u.suspended,u.is_admin FROM group_members m JOIN users u ON u.id=m.user_id WHERE m.group_id=? ORDER BY m.user_id FOR UPDATE',[$gid]):[];
  $map=array_column($members,null,'player_id');
  $pending=$gid?st_rows($db,"SELECT id,user_id FROM group_join_requests WHERE group_id=? AND status='pending' ORDER BY id FOR UPDATE",[$gid]):[];
  $invites=$gid?st_rows($db,"SELECT id,invited_user_id,expires_at FROM group_invitations WHERE group_id=? AND status='pendiente' ORDER BY id FOR UPDATE",[$gid]):[];
  $version=hash('sha256',st_json([$gid,$actor,$op,$reason,$g,$members,$pending,$invites]));
  $critical=in_array($type,['transfer','remove','pause','restore','dissolve','resources','message'],true);
  if($apply){
   $t=$_SESSION['cc_ticket']??[];unset($_SESSION['cc_ticket']);
   st_check(($t['until']??0)>=time()&&hash_equals($t['token']??'',(string)($d['ticket']??''))&&hash_equals($t['version']??'',$version),'La vista previa caducó o cambió el clan. Vuelve a revisar.');
   if($critical)st_check(($d['confirm']??null)===(string)$gid,'Confirma el número del clan.');
   $token=$t['token'];
  }
  $add=function($key,$old,$new)use(&$changes){if($old!==$new)$changes[]=[$key,$old,$new];};
  $label=fn($u)=>$u['username'].' · '.$u['player_id'];
  $active=!empty($g['is_active']);
  st_check($active||in_array($type,['create','edit','restore','remove','dissolve','reject','cancel'],true),'Reactiva el clan antes de continuar.');
  $name=cc_text($g['name']??null);
  $oldPoints=array_sum(array_map(fn($m)=>$m['is_test']?0:$m['points'],$members));
  $invalidate=[];
  switch($type){
   case 'create':case 'edit':
    [$newName,$desc,$shield]=cc_identity($db,$gid,$op);
    $add('Nombre',$g?$name:null,$newName);$add('Descripción',cc_text($g['description']??null),$desc);
    $add('Estandarte',$g?(int)$g['shield_id']:null,$shield);
    if($g){
     ach_q($db,'UPDATE groups SET name=?,description=?,shield_id=? WHERE id=?',[$newName,$desc,$shield,$gid]);
    }else{
     $u=cc_user($db,$op['player']??null);cc_free($db,$u);
     $add('Líder',null,$label($u));
     $gid=(int)ach_q($db,'INSERT INTO groups(name,description,shield_id,leader_id) VALUES(?,?,?,?)',[$newName,$desc,$shield,$u['id']])->insert_id;
     ach_q($db,"INSERT INTO group_members(group_id,user_id,role) VALUES(?,?,'líder')",[$gid,$u['id']]);
     $invalidate[]=$u['id'];
    }
    break;
   case 'transfer':
    $m=$map[$op['player']??'']??null;
    st_check($m&&!$m['suspended']&&$m['user_id']!==$g['leader_id'],'Selecciona otro compañero activo.');
    $add('Líder',identity_public_id($db,$g['leader_id']),$label($m));
    ach_q($db,"UPDATE group_members SET role=IF(user_id=?,'líder','miembro') WHERE group_id=?",[$m['user_id'],$gid]);
    ach_q($db,'UPDATE groups SET leader_id=? WHERE id=?',[$m['user_id'],$gid]);
    foreach($pending as $p)ach_q($db,"UPDATE notifications SET user_id=? WHERE type='join_request' AND related_id=? AND is_read=0",[$m['user_id'],$p['id']]);
    break;
   case 'cancel':
    $inv=array_column($invites,null,'id')[$op['id']??0]??null;st_check($inv,'La invitación ya no está pendiente.');
    $add('Invitación #'.$inv['id'].' · '.identity_public_id($db,$inv['invited_user_id']),'Pendiente','Cancelada');
    ach_q($db,"UPDATE group_invitations SET status='rechazada' WHERE id=?",[$inv['id']]);break;
   case 'approve':case 'reject':case 'invite':case 'add':
    if($type==='approve'||$type==='reject'){
     $req=array_column($pending,null,'id')[$op['id']??0]??null;st_check($req,'La solicitud ya fue resuelta.');
     $pid=identity_public_id($db,$req['user_id']);
     $add('Solicitud #'.$req['id'].' · '.$pid,'Pendiente',$type==='approve'?'Aceptada':'Rechazada');
     if($type==='reject'){ach_q($db,"UPDATE group_join_requests SET status='rejected' WHERE id=?",[$req['id']]);break;}
    }else $pid=$op['player']??'';
    $u=cc_user($db,$pid);cc_free($db,$u);
    st_check(count($members)<CC_LIMIT,'El clan está completo.');
    if($type==='invite'){
     st_check(!st_one($db,"SELECT id FROM group_invitations WHERE group_id=? AND invited_user_id=? AND status='pendiente' AND (expires_at IS NULL OR expires_at>NOW())",[$gid,$u['id']]),'Ya tiene una invitación vigente.');
     ach_q($db,"UPDATE group_invitations SET status='expirada' WHERE group_id=? AND invited_user_id=? AND status='pendiente'",[$gid,$u['id']]);
     $iid=ach_q($db,'INSERT INTO group_invitations(group_id,inviter_id,invited_user_id,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL 24 HOUR))',[$gid,$actor,$u['id']])->insert_id;
     cc_notify($db,$u['id'],'group_invite','Invitación a '.$name,$iid);
     $add($label($u),null,'Invitación por 24 h');break;
    }
    ach_q($db,"INSERT INTO group_members(group_id,user_id,role) VALUES(?,?,'miembro')",[$gid,$u['id']]);
    $add($label($u),'Sin clan','Miembro');$invalidate[]=$u['id'];
    $n=ach_q($db,"UPDATE group_join_requests SET status='accepted' WHERE group_id=? AND user_id=? AND status='pending'",[$gid,$u['id']])->affected_rows;
    if($n&&$type==='add')$add('Solicitudes pendientes',$n,0);
    $n=ach_q($db,"UPDATE group_invitations SET status='rechazada' WHERE group_id=? AND invited_user_id=? AND status='pendiente'",[$gid,$u['id']])->affected_rows;
    if($n)$add('Invitaciones cerradas',0,$n);
    cc_notify($db,$u['id'],'join_accept','Ya formas parte de '.$name.'.',$gid);
    break;
   case 'pause':case 'dissolve':
    st_check($active||$members,'Este clan ya está disuelto.');
    $add('Estado',$active?'Activo':'Inactivo',$type==='pause'?'Inactivo':'Disuelto');
    $add('Solicitudes pendientes',count($pending),0);$add('Invitaciones pendientes',count($invites),0);
    ach_q($db,'UPDATE groups SET is_active=0 WHERE id=?',[$gid]);
    ach_q($db,"UPDATE group_join_requests SET status='rejected' WHERE group_id=? AND status='pending'",[$gid]);
    ach_q($db,"UPDATE group_invitations SET status='rechazada' WHERE group_id=? AND status='pendiente'",[$gid]);
    $invalidate=array_column($members,'user_id');
    if($type==='dissolve'){
     foreach($members as $m)$add($label($m),$m['role'],'Fuera del clan');
     ach_q($db,'DELETE FROM group_members WHERE group_id=?',[$gid]);
    }
    break;
   case 'restore':
    st_check(!$active&&count($members)<=CC_LIMIT,'El clan ya está activo o supera el cupo.');
    $leader=$op['player']??identity_public_id($db,$g['leader_id']);
    $u=cc_user($db,$leader);cc_free($db,$u);
    foreach($members as $m){
     st_check(!st_one($db,'SELECT 1 FROM group_members m JOIN groups g ON g.id=m.group_id WHERE g.is_active=1 AND m.user_id=? FOR UPDATE',[$m['user_id']]),'Retira antes a '.$m['username'].' de esta lista. Ya se unió a otro clan.');
     $add($label($m),'Inactivo',$m['player_id']===$leader?'Líder':'Miembro');
    }
    if(!isset($map[$leader])){
     st_check(count($members)<CC_LIMIT,'No queda espacio para añadir otro líder.');
     ach_q($db,"INSERT INTO group_members(group_id,user_id,role) VALUES(?,?,'líder')",[$gid,$u['id']]);
     $add($label($u),'Sin clan','Líder');
    }
    ach_q($db,"UPDATE group_members SET role=IF(user_id=?,'líder','miembro') WHERE group_id=?",[$u['id'],$gid]);
    ach_q($db,'UPDATE groups SET is_active=1,leader_id=? WHERE id=?',[$u['id'],$gid]);
    $invalidate=[...array_column($members,'user_id'),$u['id']];$add('Estado','Inactivo','Activo');break;
   case 'remove':case 'message':case 'resources':
    $ids=$op['players']??[];st_check(is_array($ids)&&array_is_list($ids)&&count($ids)>0&&count($ids)<=CC_LIMIT&&count(array_unique($ids))===count($ids),'Revisa la selección de miembros.');
    if($type==='resources'){
     $resource=cc_operation($op['resource']??[]);
     if($resource['type']==='reward'){
      $goal=pc_defs($db)[$resource['ids'][0]]??null;st_check($goal,'Elige un logro del catálogo.');
      $add('Logro relacionado',null,$goal['name']);
     }
    }
    if($type==='message'){
     $msg=pc_text($op['message']??null,500);st_check(!preg_match('/[<>]/u',$msg),'Escribe el aviso sin etiquetas.');
     $add('Aviso interno',null,$msg);
    }
    foreach($ids as $pid){
     st_check(is_string($pid)&&isset($map[$pid]),'La selección incluye un jugador ajeno al clan.');
     $m=$map[$pid];$uid=$m['user_id'];$who=$label($m);
     if($type==='message'){
      cc_notify($db,$uid,'admin_alert',$name.' · '.$msg,$gid);$add($who,null,'Recibe aviso');continue;
     }
     if($type==='remove'){
      st_check(!$active||$uid!==$g['leader_id'],'Transfiere primero el liderazgo.');
      ach_q($db,'DELETE FROM group_members WHERE group_id=? AND user_id=?',[$gid,$uid]);
      $add($who,$m['role'],'Fuera del clan');$invalidate[]=$uid;continue;
     }
     st_check(!$m['is_admin']||$uid===$actor,'La cuenta de otro administrador está protegida.');
     try{$diff=cc_member_changes($db,$uid,$actor,$resource,'Clan #'.$gid.' - '.$reason);}
     catch(DomainException $e){throw new DomainException($m['username'].' · '.$e->getMessage());}
     if(!$diff){$changes[]=[$who,'Sin cambios','Sin cambios'];continue;}
     foreach($diff as [$k,$a,$b])$add($who.' · '.$k,$a,$b);
     $logs[$uid]=$diff;
    }
    if($type==='resources')st_check($logs,'Todos los seleccionados ya están en ese estado.');
    break;
  }
  foreach(array_unique($invalidate) as $uid)ach_q($db,'UPDATE achievement_state SET last_evaluated=NULL,catalog_version=0 WHERE user_id=?',[$uid]);
  $after=cc_summary(st_one($db,CC_GROUP.' WHERE g.id=?',[$gid]));
  $add('Integrantes',count($members),$after['size']);
  $add('Puntos en clasificación',$active?$oldPoints:0,$after['is_active']?$after['points']:0);
  $add('Rango',$active?realm_clan_rank($oldPoints)['name']:null,$after['is_active']?$after['rank']['name']:null);
  st_check($changes,'No hay cambios que guardar.');
  $signature=hash('sha256',st_json($changes));
  if(!$apply){
   $db->rollback();
   $_SESSION['cc_ticket']=compact('version','signature','token')+['until'=>time()+300];
   return compact('changes','critical','token');
  }
  st_check(hash_equals($t['signature'],$signature),'Los resultados cambiaron. Revisa los nuevos valores.');
  foreach($logs as $uid=>$diff)pc_log($db,$uid,$actor,bin2hex(random_bytes(16)),'Clan #'.$gid.' · '.$token,$reason,$diff);
  cc_log($db,$gid,$actor,$token,$type,$reason,$changes);
  $db->commit();return ['id'=>$gid,'operation'=>$token];
 }catch(Throwable $e){
  $db->rollback();
  if($apply&&$orig&&isset($g)&&!empty($admin['is_admin']))cc_log($db,$orig,$actor,bin2hex(random_bytes(16)),$type,$reason,[],'rechazado');
  throw $e;
 }
}

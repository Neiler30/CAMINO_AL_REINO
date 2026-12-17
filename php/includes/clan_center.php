<?php
declare(strict_types=1);
require_once __DIR__.'/player_engine.php';

require_once __DIR__.'/clan_membership.php';
const CC_ACTIONS=[
 'create'=>'Fundar clan','edit'=>'Editar identidad','add'=>'Incorporar','invite'=>'Invitar','cancel'=>'Cancelar invitación',
 'approve'=>'Aceptar solicitud','reject'=>'Rechazar solicitud','transfer'=>'Cambiar líder','remove'=>'Retirar miembros',
 'resources'=>'Ajustar recursos','message'=>'Enviar aviso','pause'=>'Desactivar','restore'=>'Reactivar','dissolve'=>'Disolver'
];
function cc_shields():array{
 $art=[];
 for($i=1;$i<=6;$i++){
  $file="imgs/mobile/clans/shield-$i-v1.webp";
  if(is_file(__DIR__.'/../../'.$file))$art[$i]=$file;
 }
 return $art;
}
function cc_text(?string $value):string{
 return htmlspecialchars_decode($value??'',ENT_QUOTES);
}
function cc_summary(array $g):array{
 foreach(['id','is_active','shield_id','points','size','requests','invites'] as $key)$g[$key]=(int)$g[$key];
 $g['name']=cc_text($g['name']);$g['description']=cc_text($g['description']);
 $g['rank']=realm_clan_rank($g['points']);
 return $g;
}
const CC_GROUP="SELECT g.id,g.name,g.description,g.is_active,g.shield_id,g.created_at,g.updated_at,
 u.player_id leader,u.username leader_name,
 (SELECT COUNT(*) FROM group_members WHERE group_id=g.id) size,
 (SELECT COALESCE(SUM(p.points),0) FROM group_members m JOIN users p ON p.id=m.user_id AND p.is_test=0 WHERE m.group_id=g.id) points,
 (SELECT COUNT(*) FROM group_join_requests WHERE group_id=g.id AND status='pending') requests,
 (SELECT COUNT(*) FROM group_invitations WHERE group_id=g.id AND status='pendiente' AND (expires_at IS NULL OR expires_at>NOW())) invites
 FROM groups g JOIN users u ON u.id=g.leader_id";
function cc_directory(mysqli $db,array $params):array{
 $sort=['score'=>'is_active DESC,points DESC,id','new'=>'id DESC','old'=>'id','size'=>'size DESC,id','name'=>'name,id','pending'=>'requests DESC,id'];
 $filter=['all'=>'1','active'=>'is_active=1','paused'=>'is_active=0','open'=>'is_active=1 AND size<'.CC_LIMIT,'pending'=>'requests>0','invites'=>'invites>0'];
 $order=$sort[$params['sort']??'']??$sort['score'];$where=$filter[$params['filter']??'']??'1';
 $q=mb_substr(trim((string)($params['q']??'')),0,100);
 $term='%'.addcslashes($q,'_%\\').'%';
 $args=[$term,$term,$q,$q,$term,$q];
 $from=" FROM (".CC_GROUP.") c WHERE ($where) AND (name LIKE ? OR leader_name LIKE ? OR leader=? OR id=?
  OR EXISTS(SELECT 1 FROM group_members gm JOIN users p ON p.id=gm.user_id WHERE gm.group_id=c.id AND (p.username LIKE ? OR p.player_id=?)))";
 $n=(int)st_one($db,'SELECT COUNT(*) n'.$from,$args)['n'];
 $pages=max(1,(int)ceil($n/15));$page=min($pages,max(1,(int)($params['page']??1)));
 $rows=array_map('cc_summary',st_rows($db,'SELECT *'.$from." ORDER BY $order LIMIT 15 OFFSET ".(($page-1)*15),$args));
 $counts=st_one($db,"SELECT COUNT(*) total,SUM(is_active) active,SUM(is_active=0) paused,SUM(IF(is_active,size,0)) members,SUM(requests) requests,SUM(invites) invites FROM (".CC_GROUP.") c");
 return compact('rows','counts','page','pages','n');
}
function cc_people(mysqli $db,string $q):array{
 $q=trim(mb_substr($q,0,80));$name='%'.addcslashes($q,'_%\\').'%';
 return st_rows($db,"SELECT u.player_id,u.username,u.avatar,u.is_test,u.level FROM users u WHERE u.suspended=0
 AND NOT EXISTS(SELECT 1 FROM group_members m JOIN groups g ON g.id=m.group_id AND g.is_active=1 WHERE m.user_id=u.id)
 AND (u.username LIKE ? OR u.player_id=?) ORDER BY u.username,u.id LIMIT 24",[$name,$q]);
}
function cc_info(mysqli $db,int $id,int $actor):array{
 $group=st_one($db,CC_GROUP.' WHERE g.id=?',[$id]);st_check($group,'Clan no encontrado.');
 $group=cc_summary($group);
 $group['position']=null;
 if($group['is_active']){
  $pos=st_one($db,"SELECT pos FROM (
   SELECT g.id,ROW_NUMBER() OVER (ORDER BY SUM(u.points) DESC,g.id) pos
   FROM groups g JOIN group_members gm ON gm.group_id=g.id JOIN users u ON u.id=gm.user_id AND u.is_test=0
   WHERE g.is_active=1 GROUP BY g.id
  ) ranked WHERE id=?",[$id]);
  $group['position']=$pos['pos']??null;
 }
 $members=st_rows($db,"SELECT u.username,u.player_id,u.avatar,u.points,u.xp,u.sabiduria,u.level,u.last_active,u.suspended,u.is_test,
 (u.is_admin=1 AND u.id<>?) protected,m.role,m.joined_at,
 EXISTS(SELECT 1 FROM group_members x JOIN groups g ON g.id=x.group_id WHERE x.user_id=u.id AND x.group_id<>m.group_id AND g.is_active=1) elsewhere
 FROM group_members m JOIN users u ON u.id=m.user_id WHERE m.group_id=? ORDER BY m.role='líder' DESC,m.joined_at,u.id",[$actor,$id]);
 $requests=st_rows($db,"SELECT r.id,r.status,r.created_at,u.username,u.player_id,u.avatar FROM group_join_requests r
 LEFT JOIN users u ON u.id=r.user_id WHERE r.group_id=? ORDER BY r.status='pending' DESC,r.id DESC",[$id]);
 $invites=st_rows($db,"SELECT i.id,IF(i.status='pendiente' AND i.expires_at<=NOW(),'expirada',i.status) status,i.created_at,i.expires_at,
 u.username,u.player_id,u.avatar,a.username inviter FROM group_invitations i LEFT JOIN users u ON u.id=i.invited_user_id
 LEFT JOIN users a ON a.id=i.inviter_id WHERE i.group_id=? ORDER BY status='pendiente' DESC,i.id DESC",[$id]);
 $history=st_rows($db,"SELECT l.operation_id,l.action,l.reason,l.outcome,l.created_at,u.username FROM clan_admin_log l LEFT JOIN users u ON u.id=l.actor_id WHERE l.group_id=? ORDER BY l.id DESC LIMIT 100",[$id]);
 return compact('group','members','requests','invites','history')+['ranks'=>realm_clan_ranks()];
}
function cc_catalog(mysqli $db):array{
 $defs=[];$pieces=[];
 foreach(pc_defs($db) as $d){
  $id=(int)$d['id'];
  $defs[]=['id'=>$id,'name'=>$d['name'],'ready'=>$d['active']&&!ach_pending_rewards($d['rewards']),'active'=>(bool)$d['active'],'art'=>reward_display_art($d,$d['rewards'])];
  foreach($d['rewards'] as $i=>$r)if(in_array($r['type'],['title','badge','collectible'],true)&&!ach_pending_rewards([$r])){
   $pieces[]=['id'=>$id,'index'=>$i,'kind'=>$r['type'],'name'=>$r['value'],'goal'=>$d['name'],'art'=>reward_display_art($d,[$r])];
  }
 }
 $cast=[];
 foreach(character_catalog() as $c)if(!$c['initial']&&$c['published']&&character_ready($c))$cast[]=['id'=>$c['id'],'name'=>$c['name'],'art'=>$c['assets']['portrait']];
 return compact('defs','pieces','cast')+['bag'=>st_settings($db)['items']];
}
function cc_user(mysqli $db,$pid):array{
 st_check(is_string($pid)&&identity_valid_id($pid),'Revisa el ID público.');
 $row=st_one($db,'SELECT id,player_id,username,is_admin,is_test,suspended,points,xp,sabiduria FROM users WHERE player_id=? FOR UPDATE',[$pid]);
 st_check($row,'Jugador no encontrado.');return $row;
}
function cc_free(mysqli $db,array $u,int $ignore=0):void{
 st_check(!$u['suspended'],'La cuenta está suspendida.');
 st_check(!st_one($db,'SELECT m.id FROM group_members m JOIN groups g ON g.id=m.group_id WHERE m.user_id=? AND g.is_active=1 AND g.id<>? LIMIT 1 FOR UPDATE',[$u['id'],$ignore]),$u['username'].' ya pertenece a un clan activo.');
}
function cc_identity(mysqli $db,int $gid,array $op):array{
 $name=pc_text($op['name']??null,100);$desc=$op['description']??'';
 st_check(mb_strlen($name)>=3&&is_string($desc)&&mb_strlen($desc)<=1000&&!preg_match('/[<>\x00-\x1F]/u',$name)&&!preg_match('/[<>\x00]/u',$desc),'Nombre de 3 a 100 caracteres y descripción de hasta 1000, sin etiquetas.');
 $shield=$op['shield']??0;st_check(is_int($shield)&&isset(cc_shields()[$shield]),'Elige un estandarte disponible.');
 st_check(!st_one($db,'SELECT id FROM groups WHERE (name=? OR name=?) AND id<>? FOR UPDATE',[$name,htmlspecialchars($name,ENT_QUOTES),$gid]),'Ya hay un clan con ese nombre.');
 return [$name,trim($desc),$shield];
}
function cc_notify(mysqli $db,int $uid,string $type,string $message,int $related):void{
 ach_q($db,'INSERT INTO notifications(user_id,type,message,related_id) VALUES(?,?,?,?)',[$uid,$type,$message,$related]);
}
function cc_log(mysqli $db,int $gid,int $actor,string $token,string $type,string $reason,array $changes,string $outcome='aplicado'):void{
 ach_q($db,'INSERT INTO clan_admin_log(operation_id,group_id,actor_id,action,reason,changes,outcome) VALUES(?,?,?,?,?,?,?)',
 [$token,$gid,$actor,$type,$reason,st_json($changes),$outcome]);
}

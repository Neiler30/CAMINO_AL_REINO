<?php
declare(strict_types=1);
const CC_LIMIT=30;

// Both the leader's approval and the invited player's response lock the clan first.
function clan_respond(mysqli $db,int $actor,int $id,bool $invitation,bool $accept):array{
 $table=$invitation?'group_invitations':'group_join_requests';
 $q=function(string $sql,array $values=[])use($db){
  $stmt=$db->prepare($sql);$stmt->execute($values);return $stmt;
 };
 $gid=(int)($q("SELECT group_id FROM $table WHERE id=?",[$id])->get_result()->fetch_row()[0]??0);
 if(!$gid)throw new DomainException('Esta solicitud ya no está disponible.');
 $db->begin_transaction();
 try{
  $group=$q('SELECT name,leader_id,is_active FROM groups WHERE id=? FOR UPDATE',[$gid])->get_result()->fetch_assoc();
  $row=$q("SELECT * FROM $table WHERE id=? AND group_id=? FOR UPDATE",[$id,$gid])->get_result()->fetch_assoc();
  if(!$group||!$group['is_active']||!$row||$row['status']!==($invitation?'pendiente':'pending'))throw new DomainException('Esta solicitud ya no está disponible.');
  if($actor!==(int)($invitation?$row['invited_user_id']:$group['leader_id']))throw new DomainException('No puedes gestionar esta solicitud.');
  if($invitation&&$row['expires_at']&&$q('SELECT ? <= NOW()',[$row['expires_at']])->get_result()->fetch_row()[0]){
   $q("UPDATE group_invitations SET status='expirada' WHERE id=?",[$id]);
   $db->commit();return [false,'La invitación ha expirado.',[]];
  }
  $uid=(int)($invitation?$actor:$row['user_id']);
  if($accept){
   $u=$q('SELECT username,suspended FROM users WHERE id=? FOR UPDATE',[$uid])->get_result()->fetch_assoc();
   if(!$u||$u['suspended'])throw new DomainException('Jugador no disponible.');
   if($q('SELECT m.id FROM group_members m JOIN groups g ON g.id=m.group_id WHERE m.user_id=? AND g.is_active=1 FOR UPDATE',[$uid])->get_result()->num_rows)throw new DomainException('El jugador ya pertenece a un clan.');
   if($q('SELECT id FROM group_members WHERE group_id=? FOR UPDATE',[$gid])->get_result()->num_rows>=CC_LIMIT)throw new DomainException('El clan está completo.');
   $q("INSERT INTO group_members(group_id,user_id,role) VALUES(?,?,'miembro')",[$gid,$uid]);
   $q('UPDATE achievement_state SET last_evaluated=NULL,catalog_version=0 WHERE user_id=?',[$uid]);
   if($invitation){
    $q("INSERT INTO notifications(user_id,type,message,related_id) VALUES(?,'group_accept',?,?)",[$row['inviter_id'],$u['username'].' aceptó tu invitación a '.$group['name'].'.',$gid]);
    $q("UPDATE group_join_requests SET status='accepted' WHERE group_id=? AND user_id=? AND status='pending'",[$gid,$uid]);
   }else{
    $q("INSERT INTO notifications(user_id,type,message,related_id) VALUES(?,'join_accept',?,?)",[$uid,'Ya formas parte de '.$group['name'].'.',$gid]);
    $q("UPDATE group_invitations SET status='rechazada' WHERE group_id=? AND invited_user_id=? AND status='pendiente'",[$gid,$uid]);
   }
  }
  $status=$invitation?($accept?'aceptada':'rechazada'):($accept?'accepted':'rejected');
  $q("UPDATE $table SET status=? WHERE id=?",[$status,$id]);
  $db->commit();
  return [true,($invitation?'Invitación ':'Solicitud ').($accept?'aceptada.':'rechazada.'),$invitation?['invitation_id'=>$id,'status'=>$status,'group_id'=>$gid]:[]];
 }catch(Throwable $e){$db->rollback();throw $e;}
}

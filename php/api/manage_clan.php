<?php
// Leader operations are atomic: no partially transferred or dissolved community.
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/social_helpers.php';
$userId=(int)get_authenticated_user();
if(!$userId){http_response_code(401);send_json_response(false,'Vuelve a iniciar sesión.');}
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');send_json_response(false,'Usa POST para esta acción.');}
$data=json_decode(file_get_contents('php://input'),true) ?: [];
$action=$data['action'] ?? '';
if(!in_array($action,['transfer','delete'],true)){http_response_code(400);send_json_response(false,'Acción no válida.');}
$groupId=(int)get_user_group($conn,$userId);
try {
    $conn->begin_transaction();
    $stmt=$conn->prepare('SELECT leader_id FROM groups WHERE id=? AND is_active=1 FOR UPDATE');$stmt->bind_param('i',$groupId);$stmt->execute();$group=$stmt->get_result()->fetch_assoc();$stmt->close();
    if(!$group || (int)$group['leader_id']!==$userId || !is_group_leader($conn,$userId,$groupId)){
        $conn->rollback();http_response_code(403);send_json_response(false,'Solo el líder puede realizar esta acción.');
    }
    if($action==='transfer'){
        $targetId=identity_target_id($conn,$data);
        $stmt=$conn->prepare('SELECT user_id FROM group_members WHERE group_id=? AND user_id=? FOR UPDATE');$stmt->bind_param('ii',$groupId,$targetId);$stmt->execute();$target=$stmt->get_result()->fetch_assoc();$stmt->close();
        if(!$target || $targetId===$userId){$conn->rollback();http_response_code(400);send_json_response(false,'Elige a otro miembro de tu clan.');}
        $stmt=$conn->prepare("UPDATE group_members SET role=CASE WHEN user_id=? THEN 'líder' ELSE 'miembro' END WHERE group_id=? AND (user_id=? OR user_id=?)");$stmt->bind_param('iiii',$targetId,$groupId,$userId,$targetId);$stmt->execute();$stmt->close();
        $stmt=$conn->prepare('UPDATE groups SET leader_id=? WHERE id=?');$stmt->bind_param('ii',$targetId,$groupId);$stmt->execute();$stmt->close();
    } else {
        // Retain the group's historical record while closing pending entry points.
        foreach(["UPDATE groups SET is_active=0 WHERE id=?","DELETE FROM group_members WHERE group_id=?","UPDATE group_join_requests SET status='rejected' WHERE group_id=? AND status='pending'","UPDATE group_invitations SET status='rechazada' WHERE group_id=? AND status='pendiente'"] as $sql){
            $stmt=$conn->prepare($sql);$stmt->bind_param('i',$groupId);$stmt->execute();$stmt->close();
        }
    }
    $conn->commit();send_json_response(true,$action==='transfer'?'Liderazgo transferido.':'Clan disuelto.');
}catch(Throwable $e){$conn->rollback();error_log('Clan management: '.$e->getMessage());http_response_code(503);send_json_response(false,'No se guardó el cambio. Inténtalo de nuevo.');}

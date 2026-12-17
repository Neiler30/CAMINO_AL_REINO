<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/social_helpers.php';
$userId = (int)get_authenticated_user();
if (!$userId) { http_response_code(401); send_json_response(false, 'Vuelve a iniciar sesión.'); }
$groupId = (int)($_GET['group_id'] ?? 0);
if (!validate_group_exists($conn, $groupId) || !is_group_leader($conn, $userId, $groupId)) {
    http_response_code(403); send_json_response(false, 'Solo el líder puede buscar compañeros para invitar.');
}
$query = trim((string)($_GET['q'] ?? ''));
if (!identity_search_allowed($conn,$userId)) { http_response_code(429);header('Retry-After: 60');send_json_response(false,'Espera un minuto antes de volver a buscar.'); }
if (mb_strlen($query)<3 || mb_strlen($query)>40) { http_response_code(400); send_json_response(false, 'Escribe entre 3 y 40 caracteres.'); }
try {
    $like = '%'.strtr($query, ['='=>'==','%'=>'=%','_'=>'=_']).'%';
    $stmt = $conn->prepare("SELECT u.player_id,u.username,u.level,u.avatar,u.is_admin,
        EXISTS(SELECT 1 FROM group_members gm JOIN groups g ON g.id=gm.group_id WHERE gm.user_id=u.id AND g.is_active=1) as in_group,
        EXISTS(SELECT 1 FROM group_invitations gi WHERE gi.invited_user_id=u.id AND gi.group_id=? AND gi.status='pendiente' AND (gi.expires_at IS NULL OR gi.expires_at>NOW())) as invitation_pending
        FROM users u WHERE u.id<>? AND (u.username LIKE ? ESCAPE '=' OR u.player_id=?) ORDER BY u.username,u.player_id LIMIT 30");
    $exactId=identity_valid_id($query)?$query:'';
    $stmt->bind_param('iiss',$groupId,$userId,$like,$exactId);$stmt->execute();
    $users=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach($users as &$user){foreach(['is_admin','in_group','invitation_pending'] as $field)$user[$field]=(bool)$user[$field];}
    unset($user);$stmt->close();send_json_response(true,'Compañeros encontrados',['users'=>$users]);
} catch(Throwable $e) { error_log('Clan search: '.$e->getMessage());http_response_code(503);send_json_response(false,'No pudimos buscar compañeros. Inténtalo de nuevo.'); }

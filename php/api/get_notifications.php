<?php
if (!session_id()) {
    session_start();
}
header('Content-Type: application/json');

date_default_timezone_set('America/Bogota');

// La sincronización completa mantiene la presencia. Las consultas intermedias solo leen.
if (!empty($_GET['watch'])) define('CAR_NOTICE_POLL', true);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/social_helpers.php';

$user_id = get_authenticated_user();
if (!$user_id) {
    send_json_response(false, 'Usuario no autenticado');
}

header('Cache-Control: private, no-store');
// El HUD consulta una huella por cuenta. Las solicitudes se pueden crear antes de su aviso.
if (isset($_GET['watch'])) {
    $stamp = social_notice_stamp($conn, $user_id);
    header('X-Notice-Stamp: '.$stamp);
    if ($_GET['watch'] === $stamp) {
        http_response_code(204);
        exit;
    }
}

require_once __DIR__.'/../includes/discipline.php';
ds_sync($conn,(int)$user_id);
require_once __DIR__.'/../includes/release_notifications.php';
release_sync($conn);
// 1) Sincronizar notificaciones de solicitudes de amistad pendientes.
$sql_sync_friends = "
    INSERT INTO notifications (user_id, type, message, related_id, created_at)
    SELECT f.receiver_id, 'friend_request', CONCAT('Solicitud de amistad de ', u.username), f.id, NOW()
    FROM friends f
    JOIN users u ON f.requester_id = u.id
    WHERE f.receiver_id = ? AND f.status = 'pendiente'
      AND NOT EXISTS (
        SELECT 1
        FROM notifications n
        WHERE n.type = 'friend_request'
          AND n.related_id = f.id
          AND n.user_id = f.receiver_id
      )
";
$stmt = $conn->prepare($sql_sync_friends);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
}

// 2) Sincronizar notificaciones de invitaciones de clan pendientes.
$sql_sync_groups = "
    INSERT INTO notifications (user_id, type, message, related_id, created_at)
    SELECT gi.invited_user_id, 'group_invite', CONCAT('Invitacion al clan ', g.name), gi.id, NOW()
    FROM group_invitations gi
    JOIN groups g ON gi.group_id = g.id
    WHERE gi.invited_user_id = ? AND gi.status = 'pendiente'
      AND NOT EXISTS (
        SELECT 1
        FROM notifications n
        WHERE n.type = 'group_invite'
          AND n.related_id = gi.id
          AND n.user_id = gi.invited_user_id
      )
";
$stmt = $conn->prepare($sql_sync_groups);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
}

$all_notifications = get_user_notifications($conn, $user_id, 50);

// FILTRO DE PROGRAMACIÓN: Solo devolver notificaciones que no tienen fecha programada 
// o cuya fecha ya pasó (es decir, ya es hora de mostrarlas).
$notifications = array_filter($all_notifications, function($n) {
    if (empty($n['scheduled_at'])) return true;
    return strtotime($n['scheduled_at']) <= time();
});
$notifications = array_values($notifications); // Reindexar el array

foreach ($notifications as &$notif) {
    $notif['extra'] = [];
    $type = $notif['type'] ?? '';
    $relatedId = (int)($notif['related_id'] ?? 0);

    if ($type === 'game_release') {
        $notif['extra']['image'] = 'imgs/mobile/icons/bible-v1.webp';
        $notif['extra']['guide'] = (car_releases()[$relatedId]['destination'] ?? '') === 'guide';
    } elseif(str_starts_with($type,'discipline_')){
        $image=substr($type,11);
        if(in_array($image,['warning','last','stop','clock','return'],true))$notif['extra']['image']='imgs/mobile/discipline/'.($image==='clock'?'stop':$image).'-v2.webp';
    } elseif ($type === 'friend_request') {
        $stmt = $conn->prepare("
            SELECT f.status, u.avatar, u.username, u.player_id
            FROM friends f
            JOIN users u ON f.requester_id = u.id
            WHERE f.id = ?
        ");
        if ($stmt) {
            $stmt->bind_param("i", $relatedId);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                $notif['message']='Solicitud de amistad de '.$row['username'].' · ID '.$row['player_id'];
                $notif['extra']['player_id']=$row['player_id'];
                $notif['extra']['status'] = $row['status'];
                $notif['extra']['image'] = 'imgs/mobile/characters/' . ($row['avatar'] ?: 'peregrino') . '-portrait-v1.webp';
                $notif['extra']['image_type'] = 'avatar';
            } else {
                $notif['extra']['status'] = 'expirada';
            }
            $stmt->close();
        }
    } elseif ($type === 'group_invite') {
        $stmt = $conn->prepare("
            SELECT gi.status, g.shield_id, u.player_id, u.username, g.name AS group_name
            FROM group_invitations gi
            JOIN groups g ON gi.group_id = g.id
            LEFT JOIN users u ON gi.inviter_id = u.id
            WHERE gi.id = ?
        ");
        if ($stmt) {
            $stmt->bind_param("i", $relatedId);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                $notif['extra']['status'] = $row['status'];
                if(!empty($row['player_id'])){$notif['message']=$row['username'].' · ID '.$row['player_id'].' te invita al clan '.$row['group_name'];$notif['extra']['player_id']=$row['player_id'];}
                $notif['extra']['image'] = 'imgs/clanes/' . ($row['shield_id'] ?: 1) . '.png';
                $notif['extra']['image_type'] = 'shield';
            } else {
                $notif['extra']['status'] = 'expirada';
            }
            $stmt->close();
        }
    } elseif ($type === 'join_request') {
        $stmt = $conn->prepare("
            SELECT r.status, u.avatar, u.username, u.player_id
            FROM group_join_requests r
            JOIN users u ON r.user_id = u.id
            WHERE r.id = ?
        ");
        if ($stmt) {
            $stmt->bind_param("i", $relatedId);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                $notif['message']=$row['username'].' · ID '.$row['player_id'].' quiere unirse a tu clan.';
                $notif['extra']['player_id']=$row['player_id'];
                $notif['extra']['status'] = $row['status']; // pending, accepted, rejected
                $notif['extra']['image'] = 'imgs/mobile/characters/' . ($row['avatar'] ?: 'peregrino') . '-portrait-v1.webp';
                $notif['extra']['image_type'] = 'avatar';
            } else {
                $notif['extra']['status'] = 'expirada';
            }
            $stmt->close();
        }
    } elseif ($type === 'room_invite') {
        // related_id = game_sessions.id
        $stmt = $conn->prepare("
            SELECT gs.room_code, gs.status AS room_status, u.avatar AS host_avatar, u.player_id, u.username
            FROM game_sessions gs
            LEFT JOIN users u ON gs.host_id = u.id
            WHERE gs.id = ?
            LIMIT 1
        ");
        if ($stmt) {
            $stmt->bind_param("i", $relatedId);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                $notif['extra']['room_code'] = $row['room_code'];
                if(!empty($row['player_id'])){$notif['message']=$row['username'].' · ID '.$row['player_id'].' te invita a una sala.';$notif['extra']['player_id']=$row['player_id'];}
                $notif['extra']['room_status'] = $row['room_status'];
                $notif['extra']['status'] = ($row['room_status'] === 'waiting') ? 'pendiente' : 'expirada';
                $notif['extra']['image'] = 'imgs/mobile/characters/' . ($row['host_avatar'] ?: 'peregrino') . '-portrait-v1.webp';
                $notif['extra']['image_type'] = 'avatar';
            } else {
                $notif['extra']['status'] = 'expirada';
            }
            $stmt->close();
        }
    } elseif ($type === 'friend_accept') {
        $row=null;
        $stmt = $conn->prepare("SELECT avatar,username,player_id FROM users WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $relatedId);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                $notif['extra']['image'] = 'imgs/mobile/characters/' . ($row['avatar'] ?: 'peregrino') . '-portrait-v1.webp';
                $notif['extra']['image_type'] = 'avatar';
            }
            $stmt->close();
        }
        if(!empty($row['player_id'])){$notif['message']=$row['username'].' · ID '.$row['player_id'].' aceptó tu solicitud de amistad.';$notif['extra']['player_id']=$row['player_id'];}
        $notif['related_id']=null;
    } elseif ($type === 'group_accept' || $type === 'join_accept') {
        $stmt = $conn->prepare("SELECT shield_id FROM groups WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $relatedId);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                $notif['extra']['image'] = 'imgs/clanes/' . ($row['shield_id'] ?: 1) . '.png';
                $notif['extra']['image_type'] = 'shield';
            }
            $stmt->close();
        }
    }
}
unset($notif);

send_json_response(true, 'Notificaciones obtenidas', $notifications);

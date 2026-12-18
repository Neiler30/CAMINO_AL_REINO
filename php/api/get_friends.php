<?php
if (!session_id()) session_start();
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');
require_once __DIR__.'/../includes/characters.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/user_badge.php';

auth_ensure_user_admin_column($conn);

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

$user_id = $_SESSION['user_id'];
$type = $_GET['type'] ?? 'aceptada';

$friends = [];

if ($type === 'aceptada') {
    // Obtener amigos y su estado de conexión
    // Se considera online si last_active es de hace menos de 5 minutos (300 segundos)
    $sql = "
        SELECT u.player_id, u.username, u.level, u.points, u.avatar, u.last_active, u.is_admin, f.id as request_id,
               CASE WHEN TIMESTAMPDIFF(SECOND, u.last_active, NOW()) < 300 THEN 1 ELSE 0 END as is_online_sql,
               g.name as clan_name
        FROM users u
        JOIN friends f ON (u.id = f.requester_id OR u.id = f.receiver_id)
        LEFT JOIN group_members gm ON u.id = gm.user_id AND EXISTS(SELECT 1 FROM groups active_group WHERE active_group.id=gm.group_id AND active_group.is_active=1)
        LEFT JOIN groups g ON gm.group_id = g.id AND g.is_active = 1
        WHERE (f.requester_id = ? OR f.receiver_id = ?)
        AND u.id != ?
        AND f.status = 'aceptada'
    ";
    
    if (($_GET['solo_clan'] ?? '') === '1') {
        $sql .= " AND EXISTS (SELECT 1 FROM group_members own_member WHERE own_member.group_id = g.id AND own_member.user_id = ?)";
    }
    $stmt = $conn->prepare($sql);
    if ($stmt->param_count === 4) {
        $stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
    } else {
        $stmt->bind_param("iii", $user_id, $user_id, $user_id);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $is_online = (bool)$row['is_online_sql'];
        
        $badgeData = user_badge_build_payload((string)$row['username'], !empty($row['is_admin']), ['compact' => true]);

        $friends[] = [
            'player_id' => $row['player_id'],
            'username' => $row['username'],
            'level' => $row['level'],
            'avatar' => $row['avatar'],
            'request_id' => $row['request_id'],
            'is_online' => $is_online,
            'points' => $row['points'] ?? 0,
            'clan_name' => $row['clan_name'] ?? 'Sin Clan',
            'is_admin' => $badgeData['is_admin'],
            'username_html' => $badgeData['username_html'],
        ];
    }
} elseif ($type === 'pendientes') {
    // Solicitudes recibidas
    $sql = "
        SELECT u.player_id, u.username, u.level, u.avatar, u.is_admin, f.id as request_id
        FROM users u
        JOIN friends f ON u.id = f.requester_id
        WHERE f.receiver_id = ?
        AND f.status = 'pendiente'
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $badgeData = user_badge_build_payload((string)$row['username'], !empty($row['is_admin']), ['compact' => true]);
        $row['is_admin'] = $badgeData['is_admin'];
        $row['username_html'] = $badgeData['username_html'];
        $friends[] = $row;
    }
} elseif ($type === 'enviadas') {
    // Solicitudes enviadas
    $sql = "
        SELECT u.player_id, u.username, u.level, u.avatar, u.is_admin, f.id as request_id
        FROM users u
        JOIN friends f ON u.id = f.receiver_id
        WHERE f.requester_id = ?
        AND f.status = 'pendiente'
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $badgeData = user_badge_build_payload((string)$row['username'], !empty($row['is_admin']), ['compact' => true]);
        $row['is_admin'] = $badgeData['is_admin'];
        $row['username_html'] = $badgeData['username_html'];
        $friends[] = $row;
    }
}

foreach($friends as &$friend)$friend['portrait']=character_asset($friend['avatar']??'peregrino','portrait');unset($friend);
echo json_encode(['success' => true, 'data' => ['friends' => $friends]]);
?>

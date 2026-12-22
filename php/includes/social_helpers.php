<?php
require_once __DIR__.'/player_identity.php';
if ($_SERVER['REQUEST_METHOD']==='POST' && !identity_same_origin()) { http_response_code(403);header('Content-Type: application/json');echo json_encode(['success'=>false,'message'=>'Solicitud no permitida.']);exit; }
/**
 * social_helpers.php
 * Funciones de validación y utilidades para el sistema social
 */

/**
 * Valida que el usuario esté autenticado
 * @return int|false ID del usuario o false
 */
function get_authenticated_user() {
    if (!isset($_SESSION['user_id']) || !$_SESSION['user_logged_in']) {
        return false;
    }
    return (int)$_SESSION['user_id'];
}

/**
 * Valida que usuario no sea el mismo
 * @param int $user_id
 * @param int $target_id
 * @return bool
 */
function validate_different_users($user_id, $target_id) {
    return (int)$user_id !== (int)$target_id;
}

/**
 * Obtiene información básica de usuario
 * @param mysqli $conn
 * @param int $user_id
 * @return array|null
 */
function get_user_info($conn, $user_id) {
    $stmt = $conn->prepare("
        SELECT u.player_id, u.username, u.level, u.avatar,
               g.id as group_id, g.name as group_name, g.shield_id
        FROM users u
        LEFT JOIN group_members gm ON u.id = gm.user_id AND EXISTS(SELECT 1 FROM groups active_group WHERE active_group.id=gm.group_id AND active_group.is_active=1)
        LEFT JOIN groups g ON gm.group_id = g.id AND g.is_active = 1
        WHERE u.id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->num_rows > 0 ? $result->fetch_assoc() : null;
    $stmt->close();
    return $user;
}

/**
 * Obtiene ID de grupo del usuario
 * @param mysqli $conn
 * @param int $user_id
 * @return int|null
 */
function get_user_group($conn, $user_id) {
    $stmt = $conn->prepare("SELECT group_id FROM group_members WHERE user_id = ? AND group_id IN (SELECT id FROM groups WHERE is_active = 1)");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $group_id = $result->num_rows > 0 ? $result->fetch_assoc()['group_id'] : null;
    $stmt->close();
    return $group_id;
}

/**
 * Verifica si usuario es líder de un grupo
 * @param mysqli $conn
 * @param int $user_id
 * @param int $group_id
 * @return bool
 */
function is_group_leader($conn, $user_id, $group_id) {
    $stmt = $conn->prepare("SELECT id FROM group_members WHERE group_id = ? AND user_id = ? AND role = 'líder'");
    $stmt->bind_param("ii", $group_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $is_leader = $result->num_rows > 0;
    $stmt->close();
    return $is_leader;
}

/**
 * Verifica si usuario es miembro de un grupo
 * @param mysqli $conn
 * @param int $user_id
 * @param int $group_id
 * @return bool
 */
function is_group_member($conn, $user_id, $group_id) {
    $stmt = $conn->prepare("SELECT id FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $group_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $is_member = $result->num_rows > 0;
    $stmt->close();
    return $is_member;
}

/**
 * Sanitiza entrada de texto
 * @param string $input
 * @return string
 */
function sanitize_input($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Respuesta JSON estándar
 * @param bool $success
 * @param string $message
 * @param array $data
 * @return void
 */
function send_json_response($success, $message = '', $data = []) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

/**
 * Valida que el grupo exista y esté activo
 * @param mysqli $conn
 * @param int $group_id
 * @return bool
 */
function validate_group_exists($conn, $group_id) {
    $stmt = $conn->prepare("SELECT id FROM groups WHERE id = ? AND is_active = 1");
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;
    $stmt->close();
    return $exists;
}

/**
 * Obtiene detalles de un grupo
 * @param mysqli $conn
 * @param int $group_id
 * @return array|null
 */
function get_group_info($conn, $group_id) {
    $stmt = $conn->prepare("SELECT g.id, g.name, g.description, u.player_id as leader_player_id, g.created_at, g.is_active, u.username as leader_name FROM groups g LEFT JOIN users u ON g.leader_id = u.id WHERE g.id = ?");
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $group = $result->num_rows > 0 ? $result->fetch_assoc() : null;
    $stmt->close();
    return $group;
}

/**
 * Obtiene número de miembros de un grupo
 * @param mysqli $conn
 * @param int $group_id
 * @return int
 */
function get_group_member_count($conn, $group_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM group_members WHERE group_id = ?");
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    return (int)$count;
}

/**
 * Crea una notificación para un usuario
 */
function create_notification($conn, $user_id, $type, $message, $related_id = null) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, message, related_id) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("issi", $user_id, $type, $message, $related_id);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Obtiene conteo de notificaciones no leídas
 */
function get_unread_notifications_count($conn, $user_id) {
    // Verificar si existe la tabla primero para evitar errores durante instalación
    $check = $conn->query("SHOW TABLES LIKE 'notifications'");
    if ($check->num_rows == 0) return 0;

    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    return (int)$count;
}

/**
 * Obtiene las notificaciones de un usuario
 * @param mysqli $conn
 * @param int $user_id
 * @param int $limit
 * @return array
 */
function get_user_notifications($conn, $user_id, $limit = 50) {
    // Verificar si existe la tabla
    $check = $conn->query("SHOW TABLES LIKE 'notifications'");
    if ($check->num_rows == 0) return [];

    $stmt = $conn->prepare("SELECT id, type, message, related_id, is_read, scheduled_at, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ?");
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    $stmt->close();
    return $notifications;
}

/** Detecta cambios del buzón sin cargar retratos ni sincronizar envíos en cada consulta. */
function social_notice_stamp(mysqli $conn, int $user_id): string {
    $watch = $conn->prepare("SELECT n.id,n.is_read,n.scheduled_at,gs.status AS room_state,
        (SELECT MAX(id) FROM friends WHERE receiver_id=? AND status='pendiente') AS friend_id,
        (SELECT MAX(id) FROM group_invitations WHERE invited_user_id=? AND status='pendiente') AS invitation_id
        FROM (SELECT 1 AS seed) seed
        LEFT JOIN (SELECT id,is_read,scheduled_at,type,related_id FROM notifications
                   WHERE user_id=? ORDER BY created_at DESC,id DESC LIMIT 50) n ON 1=1
        LEFT JOIN game_sessions gs ON n.type='room_invite' AND gs.id=n.related_id ORDER BY n.id");
    $watch->bind_param('iii', $user_id, $user_id, $user_id);
    $watch->execute();
    $rows = $watch->get_result()->fetch_all(MYSQLI_ASSOC);
    $watch->close();
    $now = time();
    foreach ($rows as $i => $row) {
        $rows[$i]['scheduled_at'] = empty($row['scheduled_at']) || strtotime($row['scheduled_at']) <= $now;
    }
    return hash('sha256', json_encode([$user_id,$rows]));
}

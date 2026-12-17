<?php
/**
 * get_groups.php
 * Obtiene lista de grupos
 */

ini_set('display_errors', 0);
error_reporting(E_ALL);
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error: ' . $errstr . ' en ' . $errfile . ':' . $errline]);
    exit;
});

if (!session_id()) session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/social_helpers.php';
require_once __DIR__ . '/../includes/user_badge.php';

auth_ensure_user_admin_column($conn);

// Validar autenticación
$user_id = get_authenticated_user();
if (!$user_id) {
    send_json_response(false, 'Usuario no autenticado');
}
$user_id = (int)$user_id;
header('Cache-Control: no-store');

// Parámetro: obtener 'mis' grupos o 'todos'
$filter = isset($_GET['filter']) ? sanitize_input($_GET['filter']) : 'todos';

if ($filter === 'mis') {
    // Grupos del usuario actual
    $query = "
        SELECT g.id, g.name, g.description, u.player_id as leader_player_id, g.created_at, g.shield_id,
               EXISTS(SELECT 1 FROM group_join_requests r WHERE r.group_id=g.id AND r.user_id=$user_id AND r.status='pending') as request_pending,
               u.username as leader_name, u.is_admin as leader_is_admin, gm.role,
               (SELECT COUNT(*) FROM group_members WHERE group_id = g.id) as member_count
        FROM groups g
        INNER JOIN group_members gm ON g.id = gm.group_id
        LEFT JOIN users u ON g.leader_id = u.id
        WHERE gm.user_id = ? AND g.is_active = 1
        ORDER BY g.created_at DESC
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    
} else {
    // Todos los grupos activos
    $query = "
        SELECT g.id, g.name, g.description, u.player_id as leader_player_id, g.created_at, g.shield_id,
               EXISTS(SELECT 1 FROM group_join_requests r WHERE r.group_id=g.id AND r.user_id=$user_id AND r.status='pending') as request_pending,
               u.username as leader_name, u.is_admin as leader_is_admin,
               (SELECT COUNT(*) FROM group_members WHERE group_id = g.id) as member_count
        FROM groups g
        LEFT JOIN users u ON g.leader_id = u.id
        WHERE g.is_active = 1
        ORDER BY g.created_at DESC
    ";
    $stmt = $conn->prepare($query);
}

$stmt->execute();
$result = $stmt->get_result();
$groups = [];

while ($row = $result->fetch_assoc()) {
    $row['request_pending'] = (bool)$row['request_pending'];
    $row['leader_is_admin'] = !empty($row['leader_is_admin']);
    $row['leader_name_html'] = user_badge_render_name((string)($row['leader_name'] ?? ''), $row['leader_is_admin'], ['compact' => true]);
    $groups[] = $row;
}

$stmt->close();

send_json_response(true, 'Grupos obtenidos', [
    'filter' => $filter,
    'count' => count($groups),
    'groups' => $groups
]);
?>

<?php
/**
 * get_group_invitations.php
 * Obtiene invitaciones de grupo para el usuario actual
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

// Parámetro: filtrar por estado
$status = isset($_GET['status']) ? sanitize_input($_GET['status']) : 'pendiente';
// Opciones: 'pendiente', 'aceptada', 'rechazada', 'expirada', 'todas'

// Construir query
if ($status === 'todas') {
    $query = "
        SELECT gi.id, gi.group_id, g.name as group_name, u.player_id as inviter_player_id, u.username as inviter_name, u.is_admin as inviter_is_admin,
               gi.status, gi.created_at, gi.expires_at,
               CASE WHEN gi.expires_at IS NOT NULL AND gi.expires_at < NOW() THEN 1 ELSE 0 END as is_expired
        FROM group_invitations gi
        INNER JOIN groups g ON gi.group_id = g.id
        LEFT JOIN users u ON gi.inviter_id = u.id
        WHERE gi.invited_user_id = ?
        ORDER BY gi.created_at DESC
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
} else {
    $query = "
        SELECT gi.id, gi.group_id, g.name as group_name, u.player_id as inviter_player_id, u.username as inviter_name, u.is_admin as inviter_is_admin,
               gi.status, gi.created_at, gi.expires_at,
               CASE WHEN gi.expires_at IS NOT NULL AND gi.expires_at < NOW() THEN 1 ELSE 0 END as is_expired
        FROM group_invitations gi
        INNER JOIN groups g ON gi.group_id = g.id
        LEFT JOIN users u ON gi.inviter_id = u.id
        WHERE gi.invited_user_id = ? AND gi.status = ?
        ORDER BY gi.created_at DESC
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $user_id, $status);
}

$stmt->execute();
$result = $stmt->get_result();

$invitations = [];
while ($row = $result->fetch_assoc()) {
    $row['inviter_is_admin'] = !empty($row['inviter_is_admin']);
    $row['inviter_name_html'] = user_badge_render_name((string)($row['inviter_name'] ?? ''), $row['inviter_is_admin'], ['compact' => true]);
    $invitations[] = $row;
}

$stmt->close();

send_json_response(true, 'Invitaciones obtenidas', [
    'status' => $status,
    'count' => count($invitations),
    'invitations' => $invitations
]);
?>

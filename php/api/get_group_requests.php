<?php
if (!session_id()) session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/social_helpers.php';

$user_id = get_authenticated_user();
if (!$user_id) send_json_response(false, 'No autenticado');

$group_id = isset($_GET['group_id']) ? (int)$_GET['group_id'] : 0;

if (!is_group_leader($conn, $user_id, $group_id)) {
    send_json_response(false, 'No autorizado');
}

$stmt = $conn->prepare("
    SELECT r.id, r.user_id, r.created_at, u.username, u.level, u.avatar 
    FROM group_join_requests r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.group_id = ? AND r.status = 'pending'
    ORDER BY r.created_at ASC
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$result = $stmt->get_result();
$requests = $result->fetch_all(MYSQLI_ASSOC);

send_json_response(true, 'Solicitudes obtenidas', ['requests' => $requests]);
?>
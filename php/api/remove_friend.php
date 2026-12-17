<?php
/**
 * remove_friend.php
 * Elimina a un amigo (en cualquier estado)
 */

if (!session_id()) session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/social_helpers.php';

// Validar autenticación
$user_id = get_authenticated_user();
if (!$user_id) {
    send_json_response(false, 'Usuario no autenticado');
}

// Obtener datos
$data = json_decode(file_get_contents('php://input'), true);
$target_user_id = identity_target_id($conn, is_array($data) ? $data : []);

// Validaciones
if ($target_user_id <= 0) {
    send_json_response(false, 'ID de usuario inválido');
}

// Obtener relación de amistad
$stmt = $conn->prepare("SELECT id, requester_id, receiver_id FROM friends WHERE (requester_id = ? AND receiver_id = ?) OR (requester_id = ? AND receiver_id = ?)");
$stmt->bind_param("iiii", $user_id, $target_user_id, $target_user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    send_json_response(false, 'No hay relación de amistad con este usuario');
}

$friendship = $result->fetch_assoc();
$stmt->close();

// Verificar que el usuario actual tenga derecho a eliminar (es requester o receiver)
if ($friendship['requester_id'] != $user_id && $friendship['receiver_id'] != $user_id) {
    send_json_response(false, 'No tienes permiso para eliminar esta relación');
}

// Eliminar
$stmt = $conn->prepare("DELETE FROM friends WHERE id = ?");
$stmt->bind_param("i", $friendship['id']);

if ($stmt->execute()) {
    send_json_response(true, 'Amigo eliminado', [
        'target_player_id' => identity_public_id($conn, $target_user_id)
    ]);
} else {
    send_json_response(false, 'Error al eliminar: ' . $conn->error);
}

$stmt->close();
?>

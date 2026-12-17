<?php
/**
 * kick_member.php
 * Expulsa a un miembro del grupo (solo líder)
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

// Obtener grupo del usuario actual
$group_id = get_user_group($conn, $user_id);
if (!$group_id) {
    send_json_response(false, 'No perteneces a ningún grupo');
}

// Verificar que sea líder
if (!is_group_leader($conn, $user_id, $group_id)) {
    send_json_response(false, 'Solo el líder puede expulsar miembros');
}

// No puede expulsarse a sí mismo
if ($user_id === $target_user_id) {
    send_json_response(false, 'No puedes expulsarte a ti mismo. Usa salir del grupo');
}

// Verificar que el usuario a expulsar sea miembro del mismo grupo
if (!is_group_member($conn, $target_user_id, $group_id)) {
    send_json_response(false, 'Este usuario no pertenece a tu grupo');
}

// Expulsar
$stmt = $conn->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
$stmt->bind_param("ii", $group_id, $target_user_id);

if ($stmt->execute()) {
    $target_user = get_user_info($conn, $target_user_id);
    
    // Notificar al usuario expulsado
    $group = get_group_info($conn, $group_id);
    if ($group) {
        create_notification($conn, $target_user_id, 'system', "Has sido expulsado del clan '{$group['name']}'", $group_id);
    }

    send_json_response(true, 'Miembro expulsado', [
        'target_player_id' => identity_public_id($conn, $target_user_id),
        'target_user' => $target_user
    ]);
} else {
    send_json_response(false, 'Error al expulsar: ' . $conn->error);
}

$stmt->close();
?>

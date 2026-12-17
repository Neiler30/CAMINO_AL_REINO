<?php
/**
 * invite_to_group.php
 * Invita a un usuario a unirse al grupo (solo líder)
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

// Validar autenticación
$user_id = get_authenticated_user();
if (!$user_id) {
    send_json_response(false, 'Usuario no autenticado');
}

// Obtener datos
$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    send_json_response(false, 'Datos JSON inválidos');
}

$target_user_id = identity_target_id($conn, is_array($data) ? $data : []);
$group_id = isset($data['group_id']) ? (int)$data['group_id'] : 0;

// Si no se especifica grupo, usar el del usuario actual
if ($group_id <= 0) {
    $group_id = get_user_group($conn, $user_id);
    if (!$group_id) {
        send_json_response(false, 'Debes especificar un grupo o pertenecer a uno');
    }
}

// Validaciones
if ($target_user_id <= 0) {
    send_json_response(false, 'ID de usuario inválido');
}

// Validar que el grupo existe
if (!validate_group_exists($conn, $group_id)) {
    send_json_response(false, 'Grupo no encontrado');
}

// Verificar permisos (debe ser líder del grupo)
if (!is_group_leader($conn, $user_id, $group_id)) {
    send_json_response(false, 'Solo el líder del grupo puede invitar');
}

// No puede invitarse a sí mismo
if ($user_id === $target_user_id) {
    send_json_response(false, 'No puedes invitarte a ti mismo');
}

// Verificar que el usuario destino existe
$target_user = get_user_info($conn, $target_user_id);
if (!$target_user) {
    send_json_response(false, 'Usuario no encontrado');
}

// No puede invitar si ya es miembro
if (is_group_member($conn, $target_user_id, $group_id)) {
    send_json_response(false, 'Este usuario ya es miembro del grupo');
}

// No puede invitar si ya está en otro grupo
$target_group = get_user_group($conn, $target_user_id);
if ($target_group) {
    send_json_response(false, 'Este usuario ya pertenece a otro grupo');
}

// Verificar si hay invitación pendiente (proteger con try/catch para evitar fatal)
try {
    $stmt = $conn->prepare("SELECT id FROM group_invitations WHERE group_id = ? AND invited_user_id = ? AND status = 'pendiente'");
    $stmt->bind_param("ii", $group_id, $target_user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $stmt->close();
        send_json_response(false, 'Ya existe una invitación pendiente para este usuario');
    }
    $stmt->close();
} catch (Exception $e) {
    // Registrar y devolver JSON en caso de error de base de datos
    error_log('invite_to_group DB error: ' . $e->getMessage());
    send_json_response(false, 'Error de base de datos: ' . $e->getMessage());
}

// Calcular fecha de expiración (24 horas)
$expires_at = date('Y-m-d H:i:s', time() + (24 * 60 * 60));

// Crear invitación (proteger con try/catch)
try {
    $stmt = $conn->prepare("INSERT INTO group_invitations (group_id, inviter_id, invited_user_id, status, expires_at) VALUES (?, ?, ?, 'pendiente', ?)");
    $stmt->bind_param("iiis", $group_id, $user_id, $target_user_id, $expires_at);

    if ($stmt->execute()) {
        $invitation_id = $stmt->insert_id;
        $group = get_group_info($conn, $group_id);
        
        // Enviar notificación al usuario invitado
        $inviter = get_user_info($conn, $user_id);
        $msg = "{$inviter['username']} te ha invitado a unirte al clan '{$group['name']}'";
        create_notification($conn, $target_user_id, 'group_invite', $msg, $invitation_id);

        $stmt->close();

        send_json_response(true, 'Invitación enviada', [
            'invitation_id' => $invitation_id,
            'target_user' => $target_user,
            'group' => $group,
            'expires_at' => $expires_at
        ]);
    } else {
        $stmt->close();
        send_json_response(false, 'Error al crear invitación: ' . $conn->error);
    }
} catch (Exception $e) {
    error_log('invite_to_group DB error (insert): ' . $e->getMessage());
    send_json_response(false, 'Error de base de datos al crear invitación: ' . $e->getMessage());
}
?>

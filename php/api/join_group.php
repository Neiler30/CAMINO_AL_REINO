<?php
/**
 * join_group.php
 * Permite que un usuario se una a un grupo
 */

ini_set('display_errors', 0);
error_reporting(E_ALL);

// Manejador de errores fatales para evitar respuestas vacías
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && ($error['type'] === E_ERROR || $error['type'] === E_PARSE || $error['type'] === E_CORE_ERROR)) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error Fatal del Servidor: ' . $error['message']]);
    }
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
$group_id = isset($data['group_id']) ? (int)$data['group_id'] : 0;

// Validaciones
if ($group_id <= 0) {
    send_json_response(false, 'ID de grupo inválido');
}

// Verificar que el grupo existe
if (!validate_group_exists($conn, $group_id)) {
    send_json_response(false, 'Grupo no encontrado');
}

// Verificar que el usuario no esté ya en el grupo
if (is_group_member($conn, $user_id, $group_id)) {
    send_json_response(false, 'Ya eres miembro de este grupo');
}

// Verificar si ya hay una solicitud pendiente
try {
    $stmt = $conn->prepare("SELECT id FROM group_join_requests WHERE group_id = ? AND user_id = ? AND status = 'pending'");
} catch (Exception $e) {
    // Captura el error si la tabla no existe
    send_json_response(false, 'Error crítico: Falta la tabla de solicitudes. Por favor ejecuta install_join_requests.php');
}
$stmt->bind_param("ii", $group_id, $user_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    send_json_response(false, 'Ya has enviado una solicitud a este grupo. Espera la respuesta del líder.');
}
$stmt->close();

// Crear solicitud de ingreso
try {
    $stmt = $conn->prepare("INSERT INTO group_join_requests (group_id, user_id, status) VALUES (?, ?, 'pending')");
} catch (Exception $e) {
    send_json_response(false, 'Error al crear solicitud: ' . $e->getMessage());
}
$stmt->bind_param("ii", $group_id, $user_id);

if (!$stmt->execute()) {
    send_json_response(false, 'Error al enviar solicitud: ' . $stmt->error);
}
$request_id = $stmt->insert_id;
$stmt->close();

// Notificar al líder del grupo
$group_info = get_group_info($conn, $group_id);
$user_info = get_user_info($conn, $user_id);

if ($group_info && $user_info) {
    $msg = "{$user_info['username']} ha solicitado unirse a tu clan '{$group_info['name']}'";
    create_notification($conn, identity_internal_id($conn,$group_info['leader_player_id']), 'join_request', $msg, $request_id);
}

send_json_response(true, 'Solicitud enviada. Espera a que el líder te acepte.');
?>

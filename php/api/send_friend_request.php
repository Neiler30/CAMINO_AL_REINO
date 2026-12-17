<?php
/**
 * send_friend_request.php
 * Envía solicitud de amistad a otro usuario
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
if(!identity_rate_allowed($conn,'friend-request',(string)$user_id,20,3600)){http_response_code(429);send_json_response(false,'Has enviado muchas solicitudes. Inténtalo más tarde.');}

// Validaciones
if ($target_user_id <= 0) {
    send_json_response(false, 'ID de usuario inválido');
}

// No puede auto-solicitarse
if (!validate_different_users($user_id, $target_user_id)) {
    send_json_response(false, 'No puedes enviarte una solicitud a ti mismo');
}

// Verificar que el usuario destino existe
if (!get_user_info($conn, $target_user_id)) {
    send_json_response(false, 'Usuario no encontrado');
}

// Verificar que no exista solicitud activa (en ninguna dirección)
$stmt = $conn->prepare("SELECT id, status FROM friends WHERE (requester_id = ? AND receiver_id = ?) OR (requester_id = ? AND receiver_id = ?) ORDER BY created_at DESC LIMIT 1");
$stmt->bind_param("iiii", $user_id, $target_user_id, $target_user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $existing = $result->fetch_assoc();
    if ($existing['status'] === 'pendiente') {
        send_json_response(false, 'Ya existe una solicitud de amistad pendiente');
    } elseif ($existing['status'] === 'aceptada') {
        send_json_response(false, 'Ya sois amigos');
    }
}
$stmt->close();

// Crear solicitud de amistad
$stmt = $conn->prepare("INSERT INTO friends (requester_id, receiver_id, status) VALUES (?, ?, 'pendiente')");
$stmt->bind_param("ii", $user_id, $target_user_id);

if ($stmt->execute()) {
    $request_id = $stmt->insert_id;
    $target_user = get_user_info($conn, $target_user_id);
    
    send_json_response(true, 'Solicitud de amistad enviada', [
        'request_id' => $request_id,
        'target_user' => $target_user
    ]);
} else {
    send_json_response(false, 'Error al crear solicitud: ' . $conn->error);
}

$stmt->close();
?>

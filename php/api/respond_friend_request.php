<?php
/**
 * respond_friend_request.php
 * Acepta o rechaza una solicitud de amistad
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
$request_id = isset($data['request_id']) ? (int)$data['request_id'] : 0;
$action = isset($data['action']) ? sanitize_input($data['action']) : '';

// Validaciones
if ($request_id <= 0) {
    send_json_response(false, 'ID de solicitud inválido');
}

if ($action !== 'aceptar' && $action !== 'rechazar') {
    send_json_response(false, 'Acción inválida. Usa: aceptar o rechazar');
}

// Obtener solicitud
$stmt = $conn->prepare("SELECT id, requester_id, receiver_id, status FROM friends WHERE id = ?");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    send_json_response(false, 'Solicitud no encontrada');
}

$request = $result->fetch_assoc();
$stmt->close();

// Validar que el usuario actual sea el receptor
if ((int)$request['receiver_id'] !== $user_id) {
    send_json_response(false, 'No tienes permiso para responder esta solicitud');
}

// Validar que esté pendiente
if ($request['status'] !== 'pendiente') {
    send_json_response(false, 'Esta solicitud ya fue respondida');
}

// Procesar respuesta
$new_status = ($action === 'aceptar') ? 'aceptada' : 'rechazada';

$stmt = $conn->prepare("UPDATE friends SET status = ? WHERE id = ?");
$stmt->bind_param("si", $new_status, $request_id);

if ($stmt->execute()) {
    $requester = get_user_info($conn, $request['requester_id']);
    
    // Notificar al remitente si la solicitud fue aceptada
    if ($new_status === 'aceptada') {
        $accepter = get_user_info($conn, $user_id);
        $msg = "{$accepter['username']} aceptó tu solicitud de amistad";
        create_notification($conn, $request['requester_id'], 'friend_accept', $msg, $user_id);
    }

    send_json_response(true, "Solicitud $new_status", [
        'request_id' => $request_id,
        'status' => $new_status,
        'requester' => $requester
    ]);
} else {
    send_json_response(false, 'Error al actualizar solicitud: ' . $conn->error);
}

$stmt->close();
?>

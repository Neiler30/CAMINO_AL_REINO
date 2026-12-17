<?php
/**
 * update_group_shield.php
 * Actualiza el escudo del clan (solo para el líder)
 */

ini_set('display_errors', 0);
error_reporting(E_ALL);
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error del servidor']);
    exit;
});

if (!session_id()) session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/social_helpers.php';

// Validar autenticación
$user_id = get_authenticated_user();
if (!$user_id) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

// Obtener datos
$data = json_decode(file_get_contents('php://input'), true);
$group_id = isset($data['group_id']) ? intval($data['group_id']) : 0;
$shield_id = isset($data['shield_id']) ? intval($data['shield_id']) : 1;

// Validar shield_id
if ($shield_id < 1 || $shield_id > 6) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de escudo inválido']);
    exit;
}

// Validar que el grupo existe
if (!validate_group_exists($conn, $group_id)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Grupo no encontrado']);
    exit;
}

// Verificar que el usuario es el líder del clan
$stmt = $conn->prepare("SELECT role FROM group_members WHERE group_id = ? AND user_id = ?");
$stmt->bind_param("ii", $group_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$member = $result->fetch_assoc();
$stmt->close();

if (!$member || $member['role'] !== 'líder') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Solo el líder puede cambiar el escudo']);
    exit;
}

// Actualizar escudo
$stmt = $conn->prepare("UPDATE groups SET shield_id = ? WHERE id = ?");
$stmt->bind_param("ii", $shield_id, $group_id);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al actualizar escudo']);
    exit;
}

$stmt->close();

http_response_code(200);
echo json_encode(['success' => true, 'message' => 'Escudo actualizado']);
?>

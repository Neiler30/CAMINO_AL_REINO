<?php
/**
 * create_group.php
 * Crea un nuevo grupo/clan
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

// Validar que el usuario no esté en otro grupo
$current_group = get_user_group($conn, $user_id);
if ($current_group) {
    send_json_response(false, 'Ya perteneces a un grupo. Debes salir primero');
}

// Obtener datos
$data = json_decode(file_get_contents('php://input'), true);
$name = isset($data['name']) ? sanitize_input($data['name']) : '';
$description = isset($data['description']) ? sanitize_input($data['description']) : '';
$shield_id = isset($data['shield_id']) ? (int)$data['shield_id'] : 1;

// Validaciones
if (empty($name) || strlen($name) < 3 || strlen($name) > 100) {
    send_json_response(false, 'El nombre debe tener entre 3 y 100 caracteres');
}

// Validar shield_id
if ($shield_id < 1 || $shield_id > 6) {
    $shield_id = 1;
}

// Verificar que el nombre no exista
$stmt = $conn->prepare("SELECT id FROM groups WHERE name = ?");
$stmt->bind_param("s", $name);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    send_json_response(false, 'Este nombre de grupo ya está en uso');
}
$stmt->close();

// Crear grupo
$stmt = $conn->prepare("INSERT INTO groups (name, description, leader_id, shield_id, is_active) VALUES (?, ?, ?, ?, 1)");
$stmt->bind_param("ssii", $name, $description, $user_id, $shield_id);

if (!$stmt->execute()) {
    send_json_response(false, 'Error al crear grupo: ' . $conn->error);
}

$group_id = $stmt->insert_id;
$stmt->close();

// Agregar al creador como líder
$stmt = $conn->prepare("INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, 'líder')");
$stmt->bind_param("ii", $group_id, $user_id);

if (!$stmt->execute()) {
    send_json_response(false, 'Error al agregar líder: ' . $conn->error);
}

$stmt->close();

// Obtener información del grupo creado
$group = get_group_info($conn, $group_id);

send_json_response(true, 'Grupo creado exitosamente', [
    'group_id' => $group_id,
    'group' => $group
]);
?>

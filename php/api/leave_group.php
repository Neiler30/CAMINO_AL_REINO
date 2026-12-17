<?php
/**
 * leave_group.php
 * Permite que un usuario salga de su grupo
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

// Obtener grupo del usuario
$group_id = get_user_group($conn, $user_id);
if (!$group_id) {
    send_json_response(false, 'No perteneces a ningún grupo');
}

// Obtener información de membresía
$stmt = $conn->prepare("SELECT id, role FROM group_members WHERE group_id = ? AND user_id = ?");
$stmt->bind_param("ii", $group_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$membership = $result->fetch_assoc();
$stmt->close();

$is_leader = $membership['role'] === 'líder';

// Si es líder, debe transferir o disolver grupo
if ($is_leader) {
    // Contar otros miembros
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM group_members WHERE group_id = ? AND user_id != ?");
    $stmt->bind_param("ii", $group_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $other_members = $result->fetch_assoc()['count'];
    $stmt->close();
    
    if ($other_members > 0) {
        // Hay otros miembros: transferir liderazgo al más antiguo
        $stmt = $conn->prepare("SELECT user_id FROM group_members WHERE group_id = ? AND user_id != ? ORDER BY joined_at ASC LIMIT 1");
        $stmt->bind_param("ii", $group_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $new_leader_id = $result->fetch_assoc()['user_id'];
        $stmt->close();
        
        // Actualizar líder
        $stmt = $conn->prepare("UPDATE groups SET leader_id = ? WHERE id = ?");
        $stmt->bind_param("ii", $new_leader_id, $group_id);
        if (!$stmt->execute()) {
            send_json_response(false, 'Error al transferir liderazgo: ' . $conn->error);
        }
        $stmt->close();
        
        // Actualizar rol del nuevo líder
        $stmt = $conn->prepare("UPDATE group_members SET role = 'líder' WHERE group_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $group_id, $new_leader_id);
        $stmt->execute();
        $stmt->close();
    } else {
        // Sin otros miembros: disolver grupo
        $stmt = $conn->prepare("UPDATE groups SET is_active = 0 WHERE id = ?");
        $stmt->bind_param("i", $group_id);
        $stmt->execute();
        $stmt->close();
    }
}

// Eliminar membresía
$stmt = $conn->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
$stmt->bind_param("ii", $group_id, $user_id);

if ($stmt->execute()) {
    send_json_response(true, 'Has salido del grupo', [
        'group_id' => $group_id,
        'was_leader' => $is_leader
    ]);
} else {
    send_json_response(false, 'Error al salir: ' . $conn->error);
}

$stmt->close();
?>

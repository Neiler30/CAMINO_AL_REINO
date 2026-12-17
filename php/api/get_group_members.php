<?php
/**
 * get_group_members.php
 * Obtiene miembros de un grupo
 */

if (!session_id()) session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/social_helpers.php';
require_once __DIR__ . '/../includes/user_badge.php';

auth_ensure_user_admin_column($conn);

// Validar autenticación
$user_id = get_authenticated_user();
if (!$user_id) {
    send_json_response(false, 'Usuario no autenticado');
}

// Obtener datos
$group_id = isset($_GET['group_id']) ? (int)$_GET['group_id'] : 0;

// Validaciones
if ($group_id <= 0) {
    send_json_response(false, 'ID de grupo inválido');
}

// Verificar que el grupo existe
if (!validate_group_exists($conn, $group_id)) {
    send_json_response(false, 'Grupo no encontrado');
}

// Obtener miembros
$stmt = $conn->prepare("
    SELECT u.player_id, u.username, u.level, u.points, u.is_test, u.avatar, u.is_admin, gm.role, gm.joined_at
    FROM group_members gm
    INNER JOIN users u ON gm.user_id = u.id
    WHERE gm.group_id = ?
    ORDER BY CASE WHEN gm.role = 'líder' THEN 0 ELSE 1 END, u.username ASC
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$result = $stmt->get_result();

$members = [];
$clanPoints = 0;
while ($row = $result->fetch_assoc()) {
    $badgeData = user_badge_build_payload((string)$row['username'], !empty($row['is_admin']), ['compact' => true]);
    $row['is_admin'] = $badgeData['is_admin'];
    $row['username_html'] = $badgeData['username_html'];
    if (!$row['is_test']) $clanPoints += (int)$row['points'];
    unset($row['is_test']);
    $members[] = $row;
}

$stmt->close();

// Obtener info del grupo
$group = get_group_info($conn, $group_id);
require_once __DIR__.'/../includes/ranks.php';
$group['ranking_points'] = $clanPoints;
$group['rank_steps'] = array_map(fn($r)=>[$r['name'],$r['min'],$r['asset']],realm_clan_ranks());

// Asegurar que shield_id esté presente (parche por si get_group_info no lo trae)
if (!isset($group['shield_id'])) {
    $stmt_s = $conn->prepare("SELECT shield_id FROM groups WHERE id = ?");
    $stmt_s->bind_param("i", $group_id);
    $stmt_s->execute();
    $res_s = $stmt_s->get_result();
    if ($row_s = $res_s->fetch_assoc()) {
        $group['shield_id'] = $row_s['shield_id'];
    }
    $stmt_s->close();
}

$requests = [];
if (is_group_leader($conn, $user_id, $group_id)) {
    $pending = $conn->prepare("SELECT r.id, u.player_id, u.username, u.level, u.avatar, u.is_admin FROM group_join_requests r JOIN users u ON u.id=r.user_id WHERE r.group_id=? AND r.status='pending' ORDER BY r.id ASC");
    $pending->bind_param('i', $group_id);
    $pending->execute();
    $requests = $pending->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($requests as &$request) $request['is_admin'] = (bool)$request['is_admin'];
    unset($request);
    $pending->close();
}
send_json_response(true, 'Miembros obtenidos', [
    'group_id' => $group_id,
    'group' => $group,
    'members' => $members,
    'member_count' => count($members),
    'requests' => $requests
]);
?>

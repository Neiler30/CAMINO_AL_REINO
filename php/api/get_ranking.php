<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/user_badge.php';

require_once __DIR__.'/../includes/ranks.php';
auth_ensure_user_admin_column($conn);

$hasSabiduriaCol = false;
$sabColCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'sabiduria'");
if ($sabColCheck && $sabColCheck->num_rows > 0) {
    $hasSabiduriaCol = true;
}
$sabSelect = $hasSabiduriaCol ? "sabiduria" : "0 AS sabiduria";

// Top 10 jugadores por puntos (ranking global)
$stmtPlayers = $conn->prepare(
    "SELECT player_id, username, level, points, xp, $sabSelect, avatar, is_admin
     FROM users WHERE is_test=0 
     ORDER BY points DESC, id ASC 
     LIMIT 10"
);
$stmtPlayers->execute();
$resultPlayers = $stmtPlayers->get_result();
$players = [];
while ($row = $resultPlayers->fetch_assoc()) {
    $badgeData = user_badge_build_payload((string)$row['username'], !empty($row['is_admin']), ['compact' => true]);
    $players[] = [
        'player_id'=> $row['player_id'],
        'username' => $row['username'],
        'username_html' => $badgeData['username_html'],
        'is_admin' => $badgeData['is_admin'],
        'level'    => (int)($row['level'] ?? 1),
        'points'   => (int)($row['points'] ?? 0),
        'rank'=>realm_rank((int)$row['points'])['name'],
        'xp'       => (int)($row['xp'] ?? 0),
        'sabiduria'=> (int)($row['sabiduria'] ?? 0),
        'avatar'   => $row['avatar'] ?? 'peregrino',
    ];
}
$stmtPlayers->close();

// Top 10 clanes por suma de puntos de sus miembros
$stmtClans = $conn->prepare(
    "SELECT g.id, g.name, g.shield_id, 
            SUM(u.points) as total_points, 
            COUNT(gm.user_id) as member_count 
     FROM groups g 
     JOIN group_members gm ON g.id = gm.group_id 
     JOIN users u ON gm.user_id = u.id AND u.is_test=0 
     WHERE g.is_active = 1 
     GROUP BY g.id 
     ORDER BY total_points DESC, g.id ASC 
     LIMIT 10"
);
$stmtClans->execute();
$resultClans = $stmtClans->get_result();
$clans = [];
while ($row = $resultClans->fetch_assoc()) {
    $clans[] = [
        'id'           => (int)$row['id'],
        'name'         => $row['name'],
        'shield_id'    => (int)($row['shield_id'] ?? 1),
        'total_points' => (int)($row['total_points'] ?? 0),
        'member_count' => (int)($row['member_count'] ?? 0),
    ];
}
$stmtClans->close();

echo json_encode([
    'success' => true,
    'players' => $players,
    'clans'   => $clans,
]);

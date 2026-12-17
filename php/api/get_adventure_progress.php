<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

session_start();
require_once __DIR__.'/../includes/db.php';

$user_id = (int)($_SESSION['user_id'] ?? 0);

if ($user_id === 0) {
    http_response_code(401);echo json_encode(['error' => 'Inicia sesión para consultar tu progreso.']);
    exit;
}

// Obtener progreso del usuario
$stmt = $conn->prepare("
    SELECT level_id, stars, score, completed_at 
    FROM user_level_progress 
    WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$progress = [];
while ($row = $result->fetch_assoc()) {
    $progress[$row['level_id']] = [
        'stars' => (int)$row['stars'],
        'score' => (int)$row['score'],
        'completed' => true,
    ];
}

// Obtener nivel máximo desbloqueado
$stmt2 = $conn->prepare("SELECT level FROM users WHERE id = ?");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$result2 = $stmt2->get_result();
$user = $result2->fetch_assoc();
$max_level = $user['level'] ?? 1;

echo json_encode([
    'progress' => $progress,
    'max_level' => $max_level,
]);

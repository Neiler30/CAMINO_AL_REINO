<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/journey.php';
try {
    $userId = !empty($_SESSION['user_logged_in']) && isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    echo json_encode(journey_progress($conn, $userId), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['error'=>'No se pudo actualizar el progreso.']);
}

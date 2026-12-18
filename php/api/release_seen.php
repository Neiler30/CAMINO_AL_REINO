<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/social_helpers.php';
require_once __DIR__.'/../includes/release_notifications.php';

$player = get_authenticated_user();
if (!$player || !hash_equals(identity_csrf(), $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    http_response_code(403);
    exit('{"success":false}');
}
$id = (int)($_POST['id'] ?? 0);
if (($_POST['kind'] ?? '') === 'manual' && $id > 0) {
    require_once __DIR__.'/../../includes/modales.php';
    echo json_encode(['success'=>modal_acknowledge($conn, $player, $id)]);
    exit;
}
if ($id < 1 || !isset(car_releases()[$id]) || !release_delivery_enabled()) {
    http_response_code(404);
    exit('{"success":false}');
}
try {
    $ok = release_acknowledge($conn, $player, $id);
    if (!$ok) http_response_code(404);
    echo json_encode(['success'=>$ok]);
} catch (Throwable $e) {
    http_response_code(503);
    echo '{"success":false}';
}

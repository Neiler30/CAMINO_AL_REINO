<?php
declare(strict_types=1);
require __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/campaign.php';
header_remove('Access-Control-Allow-Origin');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
$uid=(int)($_SESSION['user_id']??0);
if ($_SERVER['REQUEST_METHOD']!=='POST' || !$uid || !campaign_csrf_ok() || ($_SESSION['campaign_test_user']??0)===$uid) {
    http_response_code(403);
    echo '{"error":"Acceso denegado"}';
    exit;
}
try {
    $input=json_decode(file_get_contents('php://input'),true);
    echo json_encode(['state'=>campaign_record($conn,$uid,is_array($input)?$input:[])]);
} catch(InvalidArgumentException $e){
    http_response_code(422);
    echo json_encode(['error'=>$e->getMessage()]);
} catch(Throwable $e){
    error_log('Campaign state: '.$e->getMessage());
    http_response_code(503);
    echo '{"error":"No se pudo guardar el avance de la introducción."}';
}

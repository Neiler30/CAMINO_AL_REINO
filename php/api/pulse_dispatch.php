<?php
declare(strict_types=1);
define('CAR_NOTICE_POLL',true);
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/player_identity.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: no-store, private');
header('Content-Type: application/json');
if($_SERVER['REQUEST_METHOD']!=='POST'||!identity_same_origin()||!isset($_SESSION['user_id'])||!auth_is_admin($conn)||
    !hash_equals(identity_csrf(),$_SERVER['HTTP_X_PULSE']??'')){http_response_code(403);exit;}
session_write_close();
require_once __DIR__.'/../includes/pulse_notices.php';
try{
    echo json_encode(['more'=>kp_drain_notices($conn)]);
}catch(Throwable $e){
    error_log('Pulse · procesamiento '.$e->getCode().' '.basename($e->getFile()).' '.$e->getLine());
    http_response_code(503); echo '{}';
}

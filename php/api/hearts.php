<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/stories.php';
header_remove('Access-Control-Allow-Origin');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
$uid=(int)($_SESSION['user_id']??0);
if(!$uid||$_SERVER['REQUEST_METHOD']!=='POST'||!campaign_csrf_ok()){http_response_code(403);exit;}
try {
    $data=json_decode(file_get_contents('php://input'),true,8,JSON_THROW_ON_ERROR);
    echo st_json(st_tx($conn,$uid,fn()=>($data['action']??'')==='buy'
        ? bal_buy($conn,$uid,$data) : bal_hearts($conn,$uid)));
}catch(Throwable $e){
    http_response_code(409);
    echo st_json(['error'=>'No se pudieron sincronizar tus corazones. Vuelve a intentarlo.']);
}

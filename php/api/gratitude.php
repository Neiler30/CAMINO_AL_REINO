<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/gratitude.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private,no-store');
header('Content-Type: application/json; charset=UTF-8');
$uid=(int)($_SESSION['user_id']??0);
if(!$uid||!empty($_SESSION['campaign_test_user'])||$_SERVER['REQUEST_METHOD']!=='POST'||!identity_same_origin()||!campaign_csrf_ok()){
 http_response_code(403);exit('{"error":"Sesión no válida."}');
}
session_write_close();
try{
 $op=$_POST['op']??'';
 st_check(in_array($op,['view','claim'],true));
 echo st_json($op==='claim'?thanks_claim($conn,$uid):thanks_payload($conn,$uid));
}catch(Throwable $e){
 if(!($e instanceof DomainException))error_log('Evento 2026 '.$e->getCode());
 if(($op??'')==='claim')try{thanks_log($conn,$uid,'error',['code'=>$e->getCode()]);}catch(Throwable){}
 http_response_code(409);echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'No se pudo confirmar. Vuelve a intentarlo.']);
}

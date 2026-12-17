<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/treasures.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private, no-store');
header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
if(empty($_SESSION['user_id'])||$_SERVER['REQUEST_METHOD']!=='POST'||!campaign_csrf_ok()){
 http_response_code(403);exit('{"error":"Sesión no válida."}');
}
try{
 st_check((int)($_SERVER['CONTENT_LENGTH']??0)<3000);
 $in=json_decode(file_get_contents('php://input'),true,5);
 st_check(is_array($in));
 echo st_json(gp_action($conn,(int)$_SESSION['user_id'],$in));
}catch(Throwable $e){
 if(!($e instanceof DomainException))error_log('Economía V2 '.$e->getMessage());
 http_response_code(409);echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'No se pudo guardar. Actualiza el salón.']);
}

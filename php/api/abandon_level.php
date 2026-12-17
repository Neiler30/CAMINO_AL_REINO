<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/stories.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private, no-store');
if($_SERVER['REQUEST_METHOD']!=='POST'||!campaign_csrf_ok()){http_response_code(403);exit;}

mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$uid=(int)($_SESSION['user_id']??0);
if(!$uid){http_response_code(401);exit;}
try{echo st_json(ds_exit($conn,$uid,$_POST));}
catch(Throwable $e){
 http_response_code(409);
 if(!$e instanceof DomainException)error_log('Disciplina '.get_class($e).' '.$e->getFile().':'.$e->getLine());
 echo st_json(['success'=>false,'message'=>$e instanceof DomainException?$e->getMessage():'No pudimos confirmar la salida. Revisa tu conexión.']);
}

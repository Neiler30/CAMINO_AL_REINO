<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/event_rewards.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private,no-store');
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'||empty($_SESSION['user_id'])||!campaign_csrf_ok()){
 http_response_code(403);echo '{"error":"Recarga el evento para continuar."}';exit;
}
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
try{
 echo st_json(ev_claim($conn,(int)$_SESSION['user_id'],(int)($_POST['id']??0),(string)($_POST['version']??'')));
}catch(Throwable $e){
 http_response_code(422);
 if(!$e instanceof DomainException)error_log('Evento '.get_class($e).' '.$e->getFile().':'.$e->getLine());
 echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'No se pudo reclamar el premio. Vuelve a intentarlo.']);
}

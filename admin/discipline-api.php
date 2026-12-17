<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/discipline_admin.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private,no-store');
header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$method=$_SERVER['REQUEST_METHOD'];
if(!auth_is_admin($conn)||!identity_same_origin()||!in_array($method,['GET','POST'],true)||($method==='POST'&&!campaign_csrf_ok())){
 http_response_code(403);echo '{"error":"Acceso denegado. Recarga el panel."}';exit;
}
try{
 $actor=(int)$_SESSION['user_id'];
 st_check(st_one($conn,'SELECT id FROM users WHERE id=? AND is_test=0 AND suspended=0',[$actor]));
 if($method==='POST'){
  st_check((int)($_SERVER['CONTENT_LENGTH']??0)<60000);
  $out=ds_admin($conn,$actor,json_decode(file_get_contents('php://input'),true,10,JSON_THROW_ON_ERROR));
 }elseif(isset($_GET['player'])){
  $uid=identity_internal_id($conn,(string)$_GET['player']);st_check($uid);
  $out=ds_detail($conn,$uid,pc_int((int)($_GET['page']??0),0,1000000));
 }else $out=ds_report($conn,$_GET);
 echo st_json($out);
}catch(Throwable $e){
 http_response_code(422);
 if(!$e instanceof DomainException)error_log('Disciplina '.get_class($e).' '.$e->getFile().':'.$e->getLine());
 echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'No se pudo completar la operación. Revisa los datos.']);
}

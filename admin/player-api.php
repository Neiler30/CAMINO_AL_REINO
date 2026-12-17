<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/player_engine.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private,no-store');
header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
if(!auth_is_admin($conn)||!identity_same_origin()||($_SERVER['REQUEST_METHOD']==='POST'&&!campaign_csrf_ok())){
 http_response_code(403);echo '{"error":"Acceso denegado. Recarga el panel."}';exit;
}
try{
 $actor=(int)$_SESSION['user_id'];$id=(int)identity_internal_id($conn,$_GET['player']??'');st_check($id>0,'Jugador desconocido.');
 $catalog=pc_catalog($conn);
 if($_SERVER['REQUEST_METHOD']==='GET')$out=pc_read($conn,$id,$actor,$catalog);
 else{
  st_check($_SERVER['REQUEST_METHOD']==='POST'&&(int)($_SERVER['CONTENT_LENGTH']??0)<250000);
  $d=json_decode(file_get_contents('php://input'),true,64,JSON_THROW_ON_ERROR);
  $out=pc_process($conn,$id,$actor,$d,$catalog);
 }
 echo st_json($out);
}catch(Throwable $e){
 http_response_code(422);
 if(!$e instanceof DomainException)error_log('Player center '.get_class($e).' '.$e->getFile().':'.$e->getLine());
 echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'No se pudo completar la operación. Revisa los campos y el estado de la cuenta.']);
}

<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/story_studio.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: no-store, private');
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'||!auth_is_admin($conn)||!campaign_csrf_ok()){
 http_response_code(403);echo st_json(['error'=>'Acceso administrativo requerido.']);exit;
}
try{
 $raw=file_get_contents('php://input');st_check(strlen($raw)<160000,'Demasiado contenido.');
 $d=json_decode($raw,true,24,JSON_THROW_ON_ERROR);
 echo st_json(st_studio($conn,(int)$_SESSION['user_id'],$d));
}catch(Throwable $e){
 if(!($e instanceof DomainException))error_log('Story studio: '.$e->getMessage());
 http_response_code(422);echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'Revisa los datos del estudio.']);
}

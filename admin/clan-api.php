<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/clan_actions.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private,no-store');
header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$method=$_SERVER['REQUEST_METHOD'];
if(!auth_is_admin($conn)||!identity_same_origin()||!in_array($method,['GET','POST'],true)||($method==='POST'&&!campaign_csrf_ok())){
 http_response_code(403);echo '{"error":"Acceso denegado. Recarga el panel."}';exit;
}
try{
 $actor=(int)$_SESSION['user_id'];$gid=(int)($_GET['clan']??0);
 $admin=pc_user($conn,$actor);st_check(!$admin['is_test']&&!$admin['suspended']);
 if($method==='POST'){
  st_check((int)($_SERVER['CONTENT_LENGTH']??0)<20000);
  $out=cc_process($conn,$gid,$actor,json_decode(file_get_contents('php://input'),true,12,JSON_THROW_ON_ERROR));
 }else{
  $view=$_GET['view']??'';
  if($view==='people')$out=cc_people($conn,$_GET['q']??'');
  elseif($view==='catalog')$out=cc_catalog($conn);
  elseif($view==='log'){
   $row=st_one($conn,'SELECT changes FROM clan_admin_log WHERE group_id=? AND operation_id=?',[$gid,$_GET['key']??'']);
   st_check($row,'Operación desconocida.');$out=json_decode($row['changes'],true);
  }else{
   $out=$gid?cc_info($conn,$gid,$actor):cc_directory($conn,$_GET);
   $out+=['shields'=>cc_shields(),'actions'=>CC_ACTIONS,'limit'=>CC_LIMIT];
   $out['portraits']=array_map(fn($a)=>$a['portrait']??null,array_column(character_catalog(),'assets','id'));
  }
 }
 echo st_json($out);
}catch(Throwable $e){
 http_response_code(422);
 if(!$e instanceof DomainException)error_log('Clanes · '.get_class($e).' '.$e->getFile().':'.$e->getLine());
 echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'No se pudo completar la operación. Recarga la ficha y revisa los datos.']);
}

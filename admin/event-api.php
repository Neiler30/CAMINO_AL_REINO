<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/event_center.php';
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
 if($method==='GET'){
  $id=max(0,(int)($_GET['id']??0));
  $out=isset($_GET['receipts'])?ev_receipts($conn,$id,(int)($_GET['page']??0),trim($_GET['q']??'')):ev_directory($conn,$id);
 }elseif(isset($_FILES['image'])){
  $file=$_FILES['image'];
  st_check(!$file['error']&&$file['size']<=4194304,'Selecciona una imagen de hasta 4 MB, dentro del límite del servidor.');
  $info=@getimagesize($file['tmp_name']);
  $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
  st_check($info&&$info[0]*$info[1]<=16000000&&($info['mime']??'')===('image/'.($ext==='jpg'?'jpeg':$ext)),'Revisa el formato y el tamaño de la imagen.');
  $out=['file'=>evento_store_uploaded_background($file)];
 }else{
  st_check((int)($_SERVER['CONTENT_LENGTH']??0)<20000);
  $in=json_decode(file_get_contents('php://input'),true,8,JSON_THROW_ON_ERROR);
  $out=match($in['action']??''){
   'preview','review'=>ev_plan($conn,$actor,$in,$in['action']==='preview'),
   'apply'=>ev_commit($conn,$actor,$in),
   default=>throw new DomainException('Operación desconocida.')
  };
 }
 echo st_json($out);
}catch(Throwable $e){
 http_response_code(422);
 if(!$e instanceof DomainException)error_log('Eventos '.get_class($e).' '.$e->getFile().':'.$e->getLine());
 echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'No se pudo completar la operación. Revisa los datos y vuelve a intentarlo.']);
}

<?php
session_start();header('Content-Type: application/json; charset=utf-8');require __DIR__.'/../includes/db.php';require __DIR__.'/../includes/characters.php';
if(empty($_SESSION['user_id'])){http_response_code(401);echo json_encode(['success'=>false,'message'=>'Inicia sesión.']);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'||!identity_same_origin()||!hash_equals(identity_csrf(),$_SERVER['HTTP_X_CSRF_TOKEN']??'')){http_response_code(403);echo json_encode(['success'=>false,'message'=>'Recarga tu sesión.']);exit;}
$data=json_decode(file_get_contents('php://input'),true);try{
 $mode=$data['action']??'legacy';
 if(!in_array($mode,['legacy','claim','equip-owned'],true))throw new DomainException('Acción desconocida.');
 $claimed=character_equip($conn,(int)$_SESSION['user_id'],(string)($data['avatar']??''),$mode==='claim',$mode==='equip-owned');
 echo json_encode(['success'=>true,'claimed'=>$claimed]);
}catch(DomainException $e){
 http_response_code(403);echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}catch(Throwable $e){
 http_response_code(500);echo json_encode(['success'=>false,'message'=>'No se pudo guardar.']);
}

<?php
session_start();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');
require __DIR__.'/../includes/db.php';require_once __DIR__.'/../includes/achievements.php';
$id=(int)($_SESSION['user_id']??0);if(!$id){http_response_code(401);echo json_encode(['error'=>'Inicia sesión para abrir tus logros.']);exit;}
try{
 if($_SERVER['REQUEST_METHOD']==='GET'){$conn->begin_transaction();ach_q($conn,'SELECT id FROM users WHERE id=? FOR UPDATE',[$id]);$out=ach_public($conn,$id);$conn->commit();}
 elseif($_SERVER['REQUEST_METHOD']==='POST'){
  if(!identity_same_origin()||!hash_equals(identity_csrf(),$_SERVER['HTTP_X_CSRF_TOKEN']??'')){http_response_code(403);throw new RuntimeException('Recarga la página para renovar tu sesión.');}
  $d=json_decode(file_get_contents('php://input'),true,32,JSON_THROW_ON_ERROR);$action=$d['action']??'';
  if($action==='claim')$out=ach_claim($conn,$id,(int)($d['id']??0),true);
  elseif($action==='equip-title')$out=ach_save_showcase($conn,$id,$d,true);
  elseif($action==='showcase'){
   $out=ach_save_showcase($conn,$id,$d);
  }elseif($action==='track'){
   $conn->begin_transaction();ach_q($conn,'SELECT id FROM users WHERE id=? FOR UPDATE',[$id]);$r=(int)($d['id']??0);$public=ach_public($conn,$id);if(!in_array($r,array_column($public['items'],'id'),true))throw new RuntimeException('Logro no disponible.');
   ach_q($conn,'UPDATE user_reward_progress SET tracked=0 WHERE user_id=?',[$id]);ach_q($conn,'UPDATE user_reward_progress SET tracked=? WHERE user_id=? AND reward_id=?',[(int)!empty($d['track']),$id,$r]);$conn->commit();$out=['success'=>true];
  }else throw new RuntimeException('Acción no válida.');
 }else{http_response_code(405);throw new RuntimeException('Método no permitido.');}
 echo json_encode($out,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(Throwable $e){$conn->rollback();if(http_response_code()<400)http_response_code($e instanceof RuntimeException?422:500);error_log('Achievements: '.$e->getMessage());echo json_encode(['error'=>$e instanceof RuntimeException?$e->getMessage():'No pudimos cargar los logros. Inténtalo de nuevo.']);}

<?php
session_start();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');require __DIR__.'/../includes/db.php';require __DIR__.'/../includes/auth.php';require __DIR__.'/../includes/progress_reset.php';
if(!auth_is_admin($conn)){http_response_code(403);echo json_encode(['error'=>'Acceso exclusivo de administrador.']);exit;}
try{if($_SERVER['REQUEST_METHOD']==='GET'){if(!empty($_SESSION['reset_ticket'])&&ach_q($conn,'SELECT 1 FROM admin_progress_resets WHERE request_id=?',[$_SESSION['reset_ticket']])->get_result()->num_rows)unset($_SESSION['reset_ticket']);$_SESSION['reset_ticket']??=bin2hex(random_bytes(32));$out=reset_progress_summary($conn)+['csrf'=>identity_csrf(),'ticket'=>$_SESSION['reset_ticket']];}
elseif($_SERVER['REQUEST_METHOD']==='POST'){
 if(!identity_same_origin()||!hash_equals(identity_csrf(),$_SERVER['HTTP_X_CSRF_TOKEN']??'')){http_response_code(403);throw new RuntimeException('Recarga el panel para renovar la sesión.');}
 $d=json_decode(file_get_contents('php://input'),true,16,JSON_THROW_ON_ERROR);if(($d['confirmation']??'')!=='REINICIAR TODAS LAS CUENTAS'||empty($_SESSION['reset_ticket'])||!hash_equals($_SESSION['reset_ticket'],(string)($d['ticket']??'')))throw new RuntimeException('Escribe la frase completa para confirmar el reinicio.');
 $out=reset_all_progress($conn,(int)$_SESSION['user_id'],$d['ticket'],(int)($d['accounts']??-1));unset($_SESSION['level_attempts']);$_SESSION['game_reset_generation']=$out['generation'];
}else{http_response_code(405);throw new RuntimeException('Método no permitido.');}echo json_encode($out,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(Throwable $e){if(http_response_code()<400)http_response_code(422);error_log('Progress reset: '.$e->getMessage());echo json_encode(['error'=>$e instanceof RuntimeException?$e->getMessage():'No se pudo completar el reinicio. El progreso no se ha borrado.']);}

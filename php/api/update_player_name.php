<?php
session_start();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');
require_once __DIR__.'/../includes/db.php';require_once __DIR__.'/../includes/social_helpers.php';
$userId=(int)get_authenticated_user();if(!$userId){http_response_code(401);send_json_response(false,'Vuelve a iniciar sesión.');}
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');send_json_response(false,'Usa POST para guardar tu nombre.');}
$data=json_decode(file_get_contents('php://input'),true)?:[];
if(!identity_same_origin()||!hash_equals(identity_csrf(),(string)($_SERVER['HTTP_X_CSRF_TOKEN']??''))){http_response_code(403);send_json_response(false,'Tu sesión expiró. Recarga tu perfil.');}
$name=identity_name(is_string($data['name']??null)?$data['name']:'');
if($error=identity_name_error($name)){http_response_code(400);send_json_response(false,$error);}
if(!identity_rate_allowed($conn,'rename',(string)$userId,10,3600)){http_response_code(429);send_json_response(false,'Has cambiado de nombre muchas veces. Inténtalo más tarde.');}
$q=$conn->prepare('UPDATE users SET username=? WHERE id=?');$q->bind_param('si',$name,$userId);$q->execute();$q->close();$_SESSION['username']=$name;
send_json_response(true,'Tu nombre se ha actualizado.',['username'=>$name,'player_id'=>identity_public_id($conn,$userId)]);

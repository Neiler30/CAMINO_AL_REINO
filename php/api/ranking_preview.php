<?php
session_start();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');
require __DIR__.'/../includes/db.php';require __DIR__.'/../includes/auth.php';
if(!auth_is_admin($conn)){http_response_code(403);echo json_encode(['error'=>'Solo administradores']);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');echo json_encode(['error'=>'Método no permitido']);exit;}
$input=json_decode(file_get_contents('php://input'),true);
if(!is_array($input)||!is_string($input['csrf']??null)||empty($_SESSION['auth_csrf'])||!hash_equals($_SESSION['auth_csrf'],$input['csrf'])){http_response_code(403);echo json_encode(['error'=>'Recarga la página e inténtalo de nuevo']);exit;}
if(!is_bool($input['enabled']??null)){http_response_code(422);echo json_encode(['error'=>'Estado inválido']);exit;}
$_SESSION['ranking_preview']=$input['enabled'];
echo json_encode(['enabled'=>$_SESSION['ranking_preview']]);

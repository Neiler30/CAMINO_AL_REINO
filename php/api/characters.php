<?php
session_start();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');require __DIR__.'/../includes/db.php';require __DIR__.'/../includes/characters.php';
if(empty($_SESSION['user_id'])){http_response_code(401);echo json_encode(['error'=>'Inicia sesión']);exit;}
echo json_encode(['characters'=>character_collection($conn,(int)$_SESSION['user_id']),'csrf'=>identity_csrf()],JSON_UNESCAPED_UNICODE);

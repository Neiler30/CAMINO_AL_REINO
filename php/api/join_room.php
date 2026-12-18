<?php
if(!session_id()) session_start();
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/room_join.php';
header('Content-Type: application/json; charset=utf-8');
$json=json_decode(file_get_contents('php://input'),true);
$code=strtoupper(trim((string)($_POST['room_code']??$json['room_code']??'')));
echo json_encode(isset($_SESSION['user_id']) ? room_join($conn,(int)$_SESSION['user_id'],$code)
    : ['success'=>false,'message'=>'Usuario no autenticado']);

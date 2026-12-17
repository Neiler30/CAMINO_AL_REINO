<?php
if (!session_id()) session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/daily_rewards.php';
if(!isset($_SESSION['user_id'])){http_response_code(401);echo json_encode(['success'=>false,'message'=>'Inicia sesión para ver tus regalos.']);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');echo json_encode(['success'=>false,'message'=>'Usa el botón de recoger.']);exit;}
try{
    economia_bootstrap($conn);
    echo json_encode(daily_reward_claim($conn,(int)$_SESSION['user_id']),JSON_UNESCAPED_UNICODE);
}catch(Throwable $e){error_log('Daily rewards claim: '.$e->getMessage());http_response_code(503);echo json_encode(['success'=>false,'message'=>'No se pudo completar la entrega. Puedes intentarlo de nuevo.']);}

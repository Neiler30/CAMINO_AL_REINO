<?php
if (!session_id()) session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/daily_rewards.php';
if(!isset($_SESSION['user_id'])){http_response_code(401);echo json_encode(['success'=>false,'message'=>'Inicia sesión para ver tus regalos.']);exit;}
try {
    economia_bootstrap($conn);
    $conn->begin_transaction();
    $state=daily_reward_snapshot($conn,(int)$_SESSION['user_id']);
    $conn->commit();
    echo json_encode($state,JSON_UNESCAPED_UNICODE);
} catch(Throwable $e){$conn->rollback();error_log('Daily rewards status: '.$e->getMessage());http_response_code(503);echo json_encode(['success'=>false,'message'=>'No pudimos cargar tus regalos. Inténtalo de nuevo.']);}

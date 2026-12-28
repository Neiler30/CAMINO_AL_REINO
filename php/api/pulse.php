<?php
declare(strict_types=1);
define('CAR_NOTICE_POLL',true);
ini_set('display_errors','0');
require_once __DIR__.'/../includes/db.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: no-store, private');
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__.'/../includes/pulse_engine.php';
require_once __DIR__.'/../includes/pulse_device.php';
require_once __DIR__.'/../includes/pulse_pilot.php';
function kp_reply(array $data,int $status=200):never{
    http_response_code($status);echo json_encode($data,JSON_INVALID_UTF8_SUBSTITUTE);exit;
}
try{
    if(!identity_same_origin()||($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')!=='same-origin')kp_reply([],403);
    $post=$_SERVER['REQUEST_METHOD']==='POST';
    $in=$post?json_decode(file_get_contents('php://input',false,null,0,32000),true):[];
    if(!is_array($in))kp_reply([],400);
    $op=$in['op']??'status';
    if($post&&in_array($op,['receive','displayed','opened'],true)){
        if($op!=='opened')session_write_close();
        kp_reply(kp_receipt($conn,$op,$in['ticket']??'',$in['action']??''));
    }
    $uid=(int)($_SESSION['user_id']??0);
    if(!$uid)kp_reply(['error'=>'Entra al juego para configurar los avisos.'],401);
    // db.php already verified the account, suspension and session epoch.
    if(!empty($_SESSION['campaign_test_user']))kp_reply(['error'=>'Vuelve a tu cuenta para configurar las notificaciones.'],403);
    $csrf=identity_csrf();
    if($post&&!hash_equals($csrf,$_SERVER['HTTP_X_PULSE']??''))kp_reply(['error'=>'Vuelve a abrir los ajustes.'],403);
    if(in_array($op,['dashboard','configure','invalidate','remove','test'],true)){
        if(!auth_is_admin($conn)||!kp_permitted($conn,$uid))kp_reply([],403);
        session_write_close();
        require_once __DIR__.'/../includes/pulse_admin.php';
        kp_reply(kp_admin($conn,$uid,$op,$in));
    }
    $compact=($_SERVER['HTTP_X_PULSE_VIEW']??'')==='device';
    if($op==='visited'){
        $row=gp_rows($conn,"SELECT j.destination,v.chosen FROM pulse_visual v JOIN pulse_deliveries a ON a.id=v.delivery_id JOIN pulse_devices d ON d.id=a.device_id JOIN pulse_jobs j ON j.id=a.job_id WHERE a.id=? AND a.opened IS NOT NULL AND d.installation=? AND j.user_id=? AND d.user_id=j.user_id AND a.token_hash=d.token_hash",[(int)$in['id'],kp_installation(),$uid])[0]??null;
        kp_check($row&&($in['path']??'')===($row['chosen']==='home'?'inicio':$row['destination']));
        ach_q($conn,'UPDATE pulse_visual SET visited=COALESCE(visited,UNIX_TIMESTAMP()) WHERE delivery_id=?',[(int)$in['id']]);
        kp_reply(['ok'=>true]);
    }
    if($op==='prepare'){
        setcookie('car_pulse',kp_installation()?$_COOKIE['car_pulse']:bin2hex(random_bytes(32)),['path'=>'/','expires'=>time()+31536000,'samesite'=>'Lax','httponly'=>true,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
        if($compact)kp_reply(['ok'=>true,'csrf'=>$csrf,'prepared'=>true]+kp_status($conn,$uid,true));
        kp_reply(['ok'=>true]);
    }
    if($op==='register'){
        kp_check(kp_installation()!==null,'Activa las cookies del juego para vincular este dispositivo.');
        if(!identity_rate_allowed($conn,'kp-register',(string)$uid,12,3600))kp_reply(['error'=>'Demasiados registros. Inténtalo más tarde.'],429);
        kp_register($conn,$uid,$in['token'],$in['platform'],$in['browser'],($in['renew']??false)===true);
    }elseif($op==='unlink')kp_disable_device($conn,$uid);
    elseif($op==='preferences'){
        $prefs=kp_hours($in);
        kp_check(is_array($in['enabled'])&&count($in['enabled'])<=count(KP_CATEGORIES)&&!array_diff($in['enabled'],array_keys(KP_CATEGORIES)));
        $prefs['enabled']=array_values(array_unique($in['enabled']));
        ach_q($conn,'INSERT INTO pulse_preferences(user_id,settings,first_seen) VALUES(?,?,UNIX_TIMESTAMP()) ON DUPLICATE KEY UPDATE settings=VALUES(settings)',[$uid,json_encode($prefs)]);
        foreach(array_diff(array_keys(KP_CATEGORIES),$prefs['enabled']) as $cat)ach_q($conn,"UPDATE pulse_jobs SET status='cancelled' WHERE user_id=? AND category=? AND status='pending'",[$uid,$cat]);
    }elseif($op!=='status')kp_reply([],400);
    kp_reply(['csrf'=>$csrf]+kp_status($conn,$uid,$compact));
}catch(DomainException $e){kp_reply(['error'=>$e->getMessage()],422);}
catch(Throwable $e){error_log('Pulse · '.get_class($e).' '.basename($e->getFile()).' '.$e->getLine());kp_reply(['error'=>'El servicio de avisos no está disponible. Inténtalo más tarde.'],503);}

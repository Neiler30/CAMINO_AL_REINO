<?php
declare(strict_types=1);
function kp_installation():?string {
    $cookie=$_COOKIE['car_pulse']??'';
    return is_string($cookie)&&preg_match('/^[a-f0-9]{64}$/D',$cookie)?hash('sha256',$cookie):null;
}
function kp_forget(mysqli $db,int $except=0):void {
    $install=kp_installation();
    if(!$install)return;
    try{
        $q=$db->prepare("UPDATE pulse_devices SET state='removed',challenge=NULL,token=NULL,token_hash=NULL WHERE installation=? AND user_id<>?");
        $q->execute([$install,$except]);
    }catch(Throwable $e){error_log('Pulse · desvinculación no disponible');$except=0;}
    if(!$except){
        setcookie('car_pulse','',['path'=>'/','expires'=>1,'httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
        unset($_COOKIE['car_pulse']);
    }
}
// Opt out only on this installation. Retain its opaque cookie for reactivation.
function kp_disable_device(mysqli $db,int $uid):void {
    $install=kp_installation();
    kp_check($install!==null,'No se identificó este dispositivo.');
    // Do not swallow database errors here. The switch must reflect a confirmed write.
    ach_q($db,"UPDATE pulse_devices SET state='removed',token=NULL,token_hash=NULL,challenge=NULL,error=NULL WHERE user_id=? AND installation=?",[$uid,$install]);
}
function kp_status(mysqli $db,int $uid,bool $compact=false):array {
    $install=kp_installation();
    $d=$install?gp_rows($db,'SELECT d.id,d.state,d.token_at,UNIX_TIMESTAMP()-d.token_at token_age,d.platform,d.browser,d.error FROM pulse_devices d JOIN users u ON d.user_id=u.id AND d.epoch=u.session_epoch AND u.suspended=0 WHERE d.user_id=? AND d.installation=?',[$uid,$install])[0]??null:null;
    if($d&&$d['state']==='active')ach_q($db,'UPDATE pulse_devices SET last_active=UNIX_TIMESTAMP() WHERE id=? AND last_active<UNIX_TIMESTAMP()-3600',[$d['id']]);
    if($compact)return ['device'=>$d,'prepared'=>$install!==null];
    $u=kp_user($db,$uid);$guide=kp_guide($db,$uid,$u['sexo']);
    $cfg=kp_config($db);
    return ['device'=>$d,'guide'=>$guide['assets']['portrait'],'name'=>$guide['name'],'labels'=>KP_CATEGORIES,
        'prefs'=>kp_prefs($db,$uid)['categories']+kp_hours($cfg),'rest'=>kp_hours($cfg)];
}
function kp_register(mysqli $db,int $uid,string $token,string $platform,string $browser,bool $renew=false):void {
    kp_check(preg_match('/^[a-zA-Z0-9_:.-]{40,4096}$/D',$token)===1);
    kp_check(in_array($platform,['Android','iOS','Escritorio'],true)&&in_array($browser,['Brave','Chrome','Firefox','Safari','Edge','Otro'],true));
    $u=kp_user($db,$uid);
    $install=kp_installation();
    kp_check($install!==null);
    $ticket=bin2hex(random_bytes(32));$hash=hash('sha256',$token);
    $db->begin_transaction();
    try{
        ach_q($db,'SELECT id FROM users WHERE id=? FOR UPDATE',[$uid]);
        $d=gp_rows($db,'SELECT * FROM pulse_devices WHERE installation=? FOR UPDATE',[$install])[0]??null;
        // A refresh started in another tab before opt-out cannot restore the subscription.
        if($renew&&(!$d||$d['user_id']!=$uid||$d['epoch']!=$u['session_epoch']||$d['state']!=='active')){
            $db->rollback();return;
        }
        $conflict=gp_rows($db,'SELECT id FROM pulse_devices WHERE token_hash=? AND installation<>?',[$hash,$install]);
        kp_check(!$conflict,'Renueva el registro de este navegador e inténtalo de nuevo.');
        if($d&&$d['user_id']==$uid&&$d['epoch']==$u['session_epoch']&&$d['token_hash']===$hash&&$d['state']==='active'){
            ach_q($db,'UPDATE pulse_devices SET token_at=UNIX_TIMESTAMP(),last_active=UNIX_TIMESTAMP() WHERE id=?',[$d['id']]);$db->commit();return;
        }
        kp_check(count(gp_rows($db,"SELECT id FROM pulse_devices WHERE user_id=? AND installation<>? AND state IN ('pending','active')",[$uid,$install]))<10,'Ya hay diez dispositivos vinculados.');
        ach_q($db,"INSERT IGNORE INTO pulse_preferences(user_id,first_seen,settings) VALUES(?,UNIX_TIMESTAMP(),'{}')",[$uid]);
        $args=[$uid,$u['session_epoch'],$token,$hash,$platform,$browser,hash('sha256',$ticket),$install];
        $set="user_id=?,epoch=?,token=?,token_hash=?,platform=?,browser=?,challenge=?,state='pending',last_active=UNIX_TIMESTAMP(),token_at=UNIX_TIMESTAMP(),error=NULL";
        if($d)ach_q($db,"UPDATE pulse_devices SET $set WHERE installation=?",$args);
        else ach_q($db,"INSERT INTO pulse_devices SET $set,installation=?,registered=UNIX_TIMESTAMP()",$args);
        $db->commit();
    }catch(Throwable $e){$db->rollback();throw $e;}
    // Do not block the worker's receipt (same PHP session) during the outbound FCM request.
    if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
    // The client can request a fresh subscription if the provider rejects this one.
    $result=pulse_fcm($token,$ticket,'high');

    if($result!=='accepted')ach_q($db,"UPDATE pulse_devices SET state='invalid',token=NULL,token_hash=NULL,challenge=NULL,error=? WHERE challenge=?",[$result,hash('sha256',$ticket)]);
}
function kp_receipt(mysqli $db,string $op,string $ticket,string $action=''):array {
    $hash=hash('sha256',$ticket);$install=kp_installation();
    kp_check($install!==null && strlen($ticket)===64);
    if($op==='receive'){
        $q=ach_q($db,"UPDATE pulse_devices d JOIN users u ON u.id=d.user_id AND u.session_epoch=d.epoch AND u.suspended=0 SET d.challenge=NULL,d.state='active' WHERE d.installation=? AND d.challenge=? AND d.state='pending' AND d.token_at>=UNIX_TIMESTAMP()-300",[$install,$hash]);
        if($q->affected_rows)return ['title'=>'Camino al Reino','message'=>'¡Todo listo! Este dispositivo ya puede recibir tus avisos.','destination'=>'ajustes','tag'=>'linked'];
    }
    $r=gp_rows($db,"SELECT a.id,a.created,UNIX_TIMESTAMP() server_now,a.displayed,j.category,j.user_id,j.title,j.message,j.destination,j.id job_id FROM pulse_deliveries a JOIN pulse_devices d ON a.device_id=d.id AND d.token_hash=a.token_hash JOIN pulse_jobs j ON j.id=a.job_id AND d.user_id=j.user_id JOIN users u ON d.user_id=u.id AND d.epoch=u.session_epoch AND u.suspended=0 WHERE d.installation=? AND d.state='active' AND a.ticket=?",[$install,$hash])[0]??null;
    kp_check($r!==null);
    $visual=[];
    try{
        $meta=gp_rows($db,'SELECT payload FROM pulse_visual WHERE delivery_id=?',[$r['id']])[0]??null;
        if($meta)$visual=json_decode($meta['payload'],true);
    }catch(mysqli_sql_exception $e){if($e->getCode()!==1146)throw $e;}
    if($op==='receive'){
        kp_check(!$r['displayed']&&$r['created']>=$r['server_now']-330);
        if($r['category']!=='test')kp_check(in_array($r['category'],kp_prefs($db,$r['user_id'])['categories']['enabled'],true));
        $u=kp_user($db,$r['user_id']);
        if($visual)ach_q($db,'UPDATE pulse_visual SET received=COALESCE(received,UNIX_TIMESTAMP()) WHERE delivery_id=?',[$r['id']]);
        // Fetch once through the authenticated receipt. Android's image loader may omit site cookies.
        if(!empty($visual['image'])&&preg_match('~^imgs/mobile/pulse/[a-z]+-peregrin[ao]\.webp$~D',$visual['image'])){
            $file=dirname(__DIR__,2).'/'.$visual['image'];
            if(is_file($file)&&filesize($file)<100000)$visual['illustration']='data:image/webp;base64,'.base64_encode(file_get_contents($file));
        }
        return $visual+['title'=>$r['title'],'message'=>$r['message'],'destination'=>$r['destination'],'tag'=>'kp-'.$r['job_id'],'icon'=>kp_guide($db,$u['id'],$u['sexo'])['assets']['portrait']];
    }
    if($op==='displayed'&&$visual&&in_array($action,['inline','url','text','fallback','unsupported'],true)){
        $visual['media']=$action;
        ach_q($db,'UPDATE pulse_visual SET payload=? WHERE delivery_id=?',[json_encode($visual),$r['id']]);
    }
    $col=$op==='opened'?'opened':'displayed';
    ach_q($db,"UPDATE pulse_deliveries SET $col=COALESCE($col,UNIX_TIMESTAMP()) WHERE id=?",[$r['id']]);
    $path=kp_path($r['destination']);
    if($op==='opened'){
        if(!in_array($action,array_column($visual['actions']??[],'action'),true))$action='body';
        if($visual)ach_q($db,'UPDATE pulse_visual SET chosen=? WHERE delivery_id=?',[$action,$r['id']]);
        if($action==='home')$path='inicio';
        $path=kp_visit_path($path,(int)$r['id']);
        if((int)($_SESSION['user_id']??0)!==(int)$r['user_id']){
            if(empty($_SESSION['user_id']))$_SESSION['pulse_return']=['uid'=>(int)$r['user_id'],'path'=>$path,'until'=>time()+900,'installation'=>$install];
            $path=empty($_SESSION['user_id'])?'entrar':'inicio';
        }
    }
    return ['destination'=>$path];
}

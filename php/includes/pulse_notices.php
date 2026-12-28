<?php
declare(strict_types=1);
// Queue only explicit publications. Never backfill old notices when installing Pulse.
function kp_publish_notice(mysqli $db,string $kind,int $source,string $title,string $body,string $path='inicio',?string $start=null,?int $recipient=null):int {
    if($source<1||!in_array($kind,['release','modal','direct'],true))throw new InvalidArgumentException('Aviso desconocido.');
    $reason='notice-'.$kind.'-'.$source;
    $key=hash('sha256',($kind==='release'?'news':$kind).'|'.$source);
    $due=$start?(new DateTimeImmutable($start,new DateTimeZone('America/Bogota')))->getTimestamp():0;
    $q=$db->prepare("INSERT INTO pulse_jobs(user_id,dedupe,category,reason,title,message,destination,due,priority,promo,status,modified)
        SELECT u.id,?,'news',?,?,?,?,IF(?=0,UNIX_TIMESTAMP(),?),'normal',0,'pending',UNIX_TIMESTAMP()
        FROM users u WHERE u.suspended=0 AND (? IS NULL OR u.id=?) AND EXISTS
        (SELECT 1 FROM pulse_devices d WHERE d.user_id=u.id AND d.epoch=u.session_epoch AND d.state='active')
        ON DUPLICATE KEY UPDATE title=IF(status IN ('pending','cancelled'),VALUES(title),pulse_jobs.title),
        message=IF(status IN ('pending','cancelled'),VALUES(message),message),
        destination=IF(status IN ('pending','cancelled'),VALUES(destination),destination),
        due=IF(status IN ('pending','cancelled'),VALUES(due),due),
        status=IF(status='cancelled' AND sent IS NULL,'pending',status)");
    $q->execute([$key,$reason,mb_substr($title,0,150),mb_substr($body,0,450),$path?:'inicio',$due,$due,$recipient,$recipient]);
    return $q->affected_rows;
}
function kp_modal_notice(mysqli $db,int $id):void {
    $q=$db->prepare('SELECT * FROM modales_globales WHERE id=? AND activo=1');
    $q->execute([$id]);
    $m=$q->get_result()->fetch_assoc();
    if(!$m){
        $db->prepare("UPDATE pulse_jobs SET status='cancelled' WHERE reason=? AND status='pending'")->execute(['notice-modal-'.$id]);
        return;
    }
    kp_publish_notice($db,'modal',$id,$m['titulo'],$m['mensaje'],modal_link($m),$m['scheduled_at']);
}
function kp_direct_notice(mysqli $db,int $id,string $message,?string $start,?int $uid):void {
    $item=json_decode($message,true);
    $event=(int)($item['evento_id']??0);
    $title=trim((string)($item['title']??''))?:'Mensaje del Reino';
    $body=($item['mode']??'')==='image'?'Tienes una imagen nueva. Abre el juego para verla.':($item['body']??(is_array($item)?'Tienes un nuevo comunicado.':$message));
    kp_publish_notice($db,'direct',$id,$title,$body,$event>0?'eventos/detalle?id='.$event:'inicio',$start,$uid);
}
// No client controls the audience, text, delivery ID or time. Process small batches on shared hosting.
function kp_drain_notices(mysqli $db,?Closure $transport=null):bool {
    $where="status='pending' AND reason LIKE 'notice-%' AND due<=UNIX_TIMESTAMP()";
    if(!$db->query("SELECT 1 FROM pulse_jobs WHERE $where LIMIT 1")->fetch_row())return false;
    if(!$db->query("SELECT GET_LOCK(CONCAT(DATABASE(),'.kp_news'),0)")->fetch_row()[0])return true;
    try{
        require_once __DIR__.'/pulse_engine.php';
        $cfg=kp_config($db);$t=$cfg['templates']['news'];
        $now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetch_row()[0];
        $clock=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('America/Bogota'));
        foreach(gp_rows($db,"SELECT * FROM pulse_jobs WHERE $where ORDER BY due,id LIMIT 2") as $job){
            $uid=(int)$job['user_id'];$prefs=kp_prefs($db,$uid)['categories'];
            $valid=$cfg['rules']['news']['enabled']&&$t['enabled']&&in_array('news',$prefs['enabled'],true);
            if(str_starts_with($job['reason'],'notice-modal-')){
                $modal=(int)substr($job['reason'],13);
                $at=$clock->format('Y-m-d H:i:s');
                $valid=$valid&&gp_rows($db,'SELECT 1 FROM modales_globales WHERE id=? AND activo=1 AND (expires_at IS NULL OR expires_at>?) AND (scheduled_at IS NULL OR scheduled_at<=?)',[$modal,$at,$at]);
            }
            $u=kp_user($db,$uid);
            if(!$valid||!$u||$now-$job['due']>86400){
                ach_q($db,"UPDATE pulse_jobs SET status='cancelled',modified=? WHERE id=? AND status='pending'",[$now,$job['id']]);continue;
            }
            $next=$clock;
            foreach([$cfg,$prefs+$cfg] as $rest){
                if(!kp_rest($rest,$next->format('H:i')))continue;
                $end=$next->setTime(...array_map('intval',explode(':',$rest['end'])));
                $next=$end<=$next?$end->modify('+1 day'):$end;
            }
            if($next>$clock){
                ach_q($db,'UPDATE pulse_jobs SET due=? WHERE id=? AND due=?',[$next->getTimestamp(),$job['id'],$job['due']]);continue;
            }
            $guide=kp_guide($db,$uid,$u['sexo'])['name'];
            $visual=kp_visual($t,$guide,$job['destination']);
            kp_send($db,$uid,(int)$job['id'],null,$visual,$transport);
        }
        return (bool)$db->query("SELECT 1 FROM pulse_jobs WHERE $where LIMIT 1")->fetch_row();
    }finally{$db->query("SELECT RELEASE_LOCK(CONCAT(DATABASE(),'.kp_news'))");}
}

// Process the first batch even when the admin closes the tab after submitting.
function kp_after_publication(mysqli $db):void {
    if(PHP_SAPI==='cli')return;
    register_shutdown_function(static function()use($db){
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();
        try{kp_drain_notices($db);}
        catch(Throwable $e){error_log('Pulse · publicación pendiente '.$e->getCode());}
    });
}

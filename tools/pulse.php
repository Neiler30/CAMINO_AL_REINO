<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$local=($argv[1]??'')==='--local';
if($local){
    // A workstation task must never follow a deployment database configuration.
    if(PHP_OS_FAMILY!=='Windows'||is_file(__DIR__.'/../php/includes/db.local.php'))exit(2);
    foreach(['HOST','NAME','PORT','USER','PASSWORD'] as $k)if(getenv('CAR_DB_'.$k)!==false)exit(2);
}
require_once __DIR__.'/../php/includes/db.php';
if($local&&(!str_contains($conn->host_info,'localhost')||$conn->query('SELECT DATABASE()')->fetch_row()[0]!=='camino_al_reino'))exit(2);
require_once __DIR__.'/../php/includes/pulse_engine.php';
$mode=$local?'--run':($argv[1]??'');
if($mode==='--validate'){
    $code=pulse_fcm(null,bin2hex(random_bytes(32)));
    echo "FCM validate_only · $code\n";exit($code==='accepted'?0:1);
}
if(!in_array($mode,['--run','--plan'],true))exit("Uso · --validate | --plan | --run\n");
if(!$conn->query("SELECT GET_LOCK(CONCAT(DATABASE(),'.kp'),0)")->fetch_row()[0])exit;
$conn->query("UPDATE pulse_devices d LEFT JOIN users u ON d.user_id=u.id SET d.token=NULL,d.token_hash=NULL,d.challenge=NULL,d.state='expired'
 WHERE d.state IN ('pending','active') AND (u.id IS NULL OR u.suspended=1 OR u.session_epoch<>d.epoch OR d.last_active<UNIX_TIMESTAMP()-7776000 OR (d.state='pending' AND d.token_at<UNIX_TIMESTAMP()-300))");
$conn->query("UPDATE pulse_jobs SET status='unknown',error='interrupted' WHERE status='sending' AND modified<UNIX_TIMESTAMP()-1800");
$conn->query("UPDATE pulse_jobs j SET j.status='cancelled' WHERE j.status='pending' AND NOT EXISTS (SELECT 1 FROM pulse_devices d WHERE d.user_id=j.user_id AND d.state='active')");
if($mode==='--run'){
    require_once __DIR__.'/../php/includes/pulse_notices.php';
    kp_drain_notices($conn);
}
$errors=0;$count=0;
foreach(gp_rows($conn,"SELECT DISTINCT user_id FROM pulse_devices WHERE state='active'") as $r){
    try {kp_scan($conn,(int)$r['user_id'],$mode==='--run');$count++;}
    catch(Throwable $e){$errors++;fwrite(STDERR,'Pulse · '.get_class($e).' '.basename($e->getFile()).' '.$e->getLine()."\n");}
}
echo "Cuentas procesadas $count · errores $errors\n";exit($errors?1:0);

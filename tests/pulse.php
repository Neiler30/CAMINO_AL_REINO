<?php
declare(strict_types=1);
// CLI integration test creates an isolated schema, copying catalogs only.
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/pulse_engine.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
function pc_expect($ok,$message){if(!$ok)throw new RuntimeException($message);echo "OK $message\n";}
$source=$conn->query('SELECT DATABASE()')->fetch_row()[0];
if($source!=="camino_al_reino" || !str_contains($conn->host_info,"localhost") && !str_contains($conn->host_info,"127.0.0.1"))exit(2);
$test='car_qa_'.bin2hex(random_bytes(6));
$conn->query("CREATE DATABASE `$test` CHARACTER SET utf8mb4");
try{
 $conn->select_db($test);
 foreach($conn->query("SHOW TABLES FROM `$source`")->fetch_all() as [$name]){
  $conn->query("CREATE TABLE `$name` LIKE `$source`.`$name`");
  if(in_array($name,['vault_versions','balance_settings','discipline_rules','books','questions','reward_definitions','achievement_categories','achievement_meta','story_settings','story_editions','campaign_cinematics','config_economia'],true)){
   $conn->query("INSERT INTO `$name` SELECT * FROM `$source`.`$name`");
  }
 }
 require_once __DIR__.'/../php/includes/pulse_device.php';
 $uid=identity_create_user($conn,'Pulse QA','pulse@example.com','!','femenino','peregrina')['id'];
 $other=identity_create_user($conn,'Segundo QA','second@example.com','!')['id'];
 $cfg=kp_defaults();$t=time();
 pc_expect(kp_validate($cfg)==$cfg,'Configuración válida');
 $bad=$cfg;$bad['templates']['daily']['title']='{rank_position}';
 try{kp_validate($bad);throw new Exception('Variable no permitida');}catch(DomainException $e){pc_expect(true,'Variables por tipo');}
 pc_expect(kp_rest($cfg,'21:00')&&kp_rest($cfg,'07:59')&&!kp_rest($cfg,'08:00'),'Descanso de Bogotá');
 ach_q($conn,"INSERT INTO pulse_preferences(user_id,settings,first_seen,last_rank,last_points) VALUES(?,'{}',?,1,0)",[$uid,$t-86400]);
 ach_q($conn,"UPDATE users SET last_active=NOW()-INTERVAL 4 DAY WHERE id=?",[$uid]);
 ach_q($conn,"UPDATE users SET points=10 WHERE id=?",[$other]);
 ach_q($conn,"INSERT INTO campaign_hearts(user_id,hearts,capacity,next_at) VALUES(?,0,3,?) ON DUPLICATE KEY UPDATE hearts=0,next_at=VALUES(next_at)",[$uid,$t-1800]);
 ach_q($conn,"INSERT INTO eventos(nombre,tipo,activo,fecha_inicio,fecha_fin,configuracion) VALUES('Prueba','info',1,NOW()+INTERVAL 1 HOUR,NOW()+INTERVAL 1 DAY,'{}')");
 ach_q($conn,"INSERT INTO notifications(user_id,type,message,related_id) VALUES(?,'game_release','Prueba',12)",[$uid]);
 $run=function()use($conn,$uid){kp_scan($conn,$uid,false);return array_column(gp_rows($conn,"SELECT * FROM pulse_jobs WHERE status='pending'"),null,'reason');};
 $jobs=$run();
 foreach(['daily','passed','campaign','hearts','upcoming','news'] as $type)pc_expect(isset($jobs[$type]),$type);
 pc_expect(str_contains($jobs['passed']['message'],'#2')&&str_contains($jobs['campaign']['message'],'Génesis'),'Datos reales del jugador');
 pc_expect(kp_guide($conn,$uid,'femenino')['name']==='Peregrina','Guía de cuenta');
 pc_expect(count($run())===count($jobs)&&count(gp_rows($conn,'SELECT id FROM pulse_jobs'))===count($jobs),'Planificar dos veces conserva una sola tarea');
 ach_q($conn,"UPDATE pulse_jobs SET status='sent',sent=? WHERE reason='daily'",[$t-10]);
 $jobs=$run();
 pc_expect($jobs['daily_again']['due']==$t-10+10800,'Recordatorio a tres horas del primer envío');
 daily_reward_claim($conn,$uid);
 pc_expect(!isset($run()['daily_again']),'Cancelar tras el cobro');
 $noon=(new DateTimeImmutable('today 12:00',new DateTimeZone('America/Bogota')))->getTimestamp();
 $prefs=kp_prefs($conn,$uid);
 $conn->query("UPDATE pulse_jobs SET sent=NULL WHERE reason='daily'");
 $conn->query("UPDATE pulse_jobs SET status='sent',sent=".($noon-7200)." WHERE reason IN ('passed','campaign','upcoming')");
 $job=['category'=>'news','promo'=>1];
 pc_expect(!kp_allowed($conn,$uid,$job,$cfg,$prefs,$noon),'Límite de tres promociones');
 $cfg['limits']['promo']=4;
 pc_expect(kp_allowed($conn,$uid,$job,$cfg,$prefs,$noon),'Límite configurable');
 $prefs['categories']['enabled']=[];
 pc_expect(!kp_allowed($conn,$uid,$job,$cfg,$prefs,$noon),'Desactivar categorías');
 $conn->query("UPDATE eventos SET fecha_inicio=NOW()-INTERVAL 1 HOUR,fecha_fin=NOW()+INTERVAL 1 HOUR");
 pc_expect(isset($run()['closing']),'Evento por finalizar');
 $_COOKIE['car_pulse']=bin2hex(random_bytes(32));
 ach_q($conn,"INSERT INTO pulse_devices(user_id,epoch,installation,token,state) VALUES(?,0,?,'test','active')",[$uid,kp_installation()]);
 require_once __DIR__.'/../php/includes/pulse_pilot.php';
 require_once __DIR__.'/../php/includes/pulse_admin.php';
 $dashboard=kp_admin($conn,$uid,'dashboard',[]);
 $samples=$dashboard['samples'];
 pc_expect(count($samples)===count(KP_MESSAGES)&&!array_diff(array_keys(KP_CATEGORIES),array_column($samples,'category')),'Vista previa de todas las categorías');
 $routes=require __DIR__.'/../app/routes.php';
 foreach($samples as $key=>$sample){
    $chosen=kp_test_choice($samples,['variant'=>$key,'revision'=>$sample['revision'],'destination'=>'https://invalid.example']);
    if($chosen['destination']!==KP_MESSAGES[$key][1]||!isset($routes[explode('#',$chosen['destination'])[0]])||
        !str_starts_with($chosen['title'],'[Prueba] ')||str_contains($chosen['title'].$chosen['message'],'{'))throw new Exception($key);
 }
 pc_expect(true,'Rutas permitidas, variables resueltas y etiqueta de prueba');
 foreach([['variant'=>'fake'],['variant'=>'started','revision'=>'old']] as $invalid){
    try{kp_test_choice($samples,$invalid);throw new Exception('Se aceptó una prueba inválida');}catch(DomainException $e){pc_expect(true,'Rechazo de variante desconocida o desactualizada');}
 }
 pc_expect(!gp_rows($conn,"SELECT id FROM pulse_jobs WHERE category='test'"),'La vista previa no envía mensajes');
 pc_expect(kp_status($conn,$uid,true)['device']['state']==='active'&&kp_status($conn,$uid,true)['prepared'],'Estado compacto de instalación');
 $first=kp_installation();
 $second=hash('sha256',random_bytes(32));
 ach_q($conn,"INSERT INTO pulse_devices(user_id,epoch,installation,token,state) VALUES(?,0,?,'other-device','active')",[$uid,$second]);
 kp_disable_device($conn,$other);
 pc_expect(gp_rows($conn,"SELECT token FROM pulse_devices WHERE installation=?",[$first])[0]['token']==='test','No modifica otra cuenta');
 kp_disable_device($conn,$uid);
 kp_disable_device($conn,$uid);
 pc_expect(gp_rows($conn,"SELECT state,token FROM pulse_devices WHERE installation=?",[$first])[0]===['state'=>'removed','token'=>null],'Desactivar dos veces es seguro');
 pc_expect(gp_rows($conn,"SELECT token FROM pulse_devices WHERE installation=?",[$second])[0]['token']==='other-device','Se conserva el segundo dispositivo');
 require_once __DIR__.'/../php/includes/pulse_notices.php';
 require_once __DIR__.'/../includes/modales.php';
 modales_ensure_schema($conn);
 kp_direct_notice($conn,41,'{"title":"Hola","body":"Mira este evento","evento_id":8}',null,$other);
 pc_expect(!$conn->query("SELECT id FROM pulse_jobs WHERE reason='notice-direct-41'")->num_rows,'No filtra avisos específicos a otra cuenta');
 kp_direct_notice($conn,42,'{"title":"Hola","body":"Mira este evento","evento_id":8}',null,$uid);
 kp_direct_notice($conn,42,'{"title":"Hola","body":"Mira este evento","evento_id":8}',null,$uid);
 $direct=gp_rows($conn,"SELECT * FROM pulse_jobs WHERE reason='notice-direct-42'");
 pc_expect(count($direct)===1&&$direct[0]['destination']==='eventos/detalle?id=8','Un trabajo por cuenta y comunicado con destino real');
 ach_q($conn,"INSERT INTO modales_globales(titulo,mensaje,imagen,activo,destination,scheduled_at) VALUES('Mi modal','Aviso','x.webp',1,'ranking','2090-02-10 10:00:00')");
 $modal=(int)$conn->insert_id;
 kp_modal_notice($conn,$modal);
 $row=gp_rows($conn,"SELECT * FROM pulse_jobs WHERE reason='notice-modal-$modal'")[0];
 pc_expect($row['due']>time()&&$row['destination']==='ranking','Modal programado');
 $conn->query("UPDATE modales_globales SET activo=0 WHERE id=$modal");
 kp_modal_notice($conn,$modal);
 pc_expect(gp_rows($conn,"SELECT status FROM pulse_jobs WHERE reason='notice-modal-$modal'")[0]['status']==='cancelled','Pausar cancela pendientes');
 foreach($samples as $s)foreach(['icon','image','badge'] as $field)pc_expect(is_file(__DIR__.'/../'.$s['visual'][$field]),$s['category'].' · '.$field);
 // Delivery, deduplication, receipt and login with an isolated transport.
 $conn->query("UPDATE pulse_devices SET state='active',token_hash=SHA2(installation,256),token=installation");
 $conn->query("INSERT INTO pulse_config(id,settings) VALUES(1,'{\"start\":\"00:00\",\"end\":\"00:00\"}')");
 $tickets=[];
 $mock=function($token,$ticket)use(&$tickets){$tickets[$token]=$ticket;return 'accepted';};
 kp_drain_notices($conn,$mock);
 pc_expect(count($tickets)===2,'Un aviso para dos dispositivos vinculados de la misma cuenta');
 kp_drain_notices($conn,$mock);
 pc_expect($conn->query("SELECT COUNT(*) FROM pulse_deliveries")->fetch_row()[0]==2,'Sin duplicados al procesar la cola dos veces');
 $ticket=$tickets[$first];
 $received=kp_receipt($conn,'receive',$ticket);
 pc_expect(strlen($received['illustration'])>10000,'Ilustración WebP incrustada en la respuesta al teléfono');
 pc_expect(str_ends_with($received['image'],'-peregrina.webp')&&count($received['actions'])===2,'Imagen del guía y botones');
 kp_receipt($conn,'displayed',$ticket,'inline');
 unset($_SESSION['user_id']);
 $click=kp_receipt($conn,'opened',$ticket,'target');
 pc_expect($click['destination']==='entrar'&&str_starts_with($_SESSION['pulse_return']['path'],'eventos/detalle?id=8&kp_visit='),'Destino protegido conservado hasta iniciar sesión');
 $_SESSION['user_id']=$uid;
 pc_expect(str_starts_with(kp_receipt($conn,'opened',$ticket,'home')['destination'],'inicio?kp_visit='),'Acción de inicio');
 kp_disable_device($conn,$uid);
 // Simulate a renewal already in flight when the switch is turned off.
 kp_register($conn,$uid,str_repeat('q',60),'Android','Chrome',true);
 pc_expect(gp_rows($conn,"SELECT state FROM pulse_devices WHERE installation=?",[$first])[0]['state']==='removed','Una renovación tardía no reactiva notificaciones');
 ach_q($conn,"UPDATE pulse_devices SET state='active',token='test' WHERE installation=?",[$first]);
 kp_forget($conn,$other);
 pc_expect(gp_rows($conn,'SELECT state,token FROM pulse_devices WHERE installation=?',[$first])[0]===['state'=>'removed','token'=>null],'Cambio de cuenta protege el dispositivo');
}finally{
 $conn->select_db($source);
 $conn->query("DROP DATABASE `$test`");
}

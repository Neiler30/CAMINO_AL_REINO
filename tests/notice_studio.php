<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require_once __DIR__.'/../includes/modales.php';
require_once __DIR__.'/../admin/includes/notice_studio.php';
function check_notice(bool $ok, string $case): void {
    if (!$ok) throw new RuntimeException($case);
}
function reject_notice(callable $run): void {
    try { $run(); } catch (InvalidArgumentException $e) { return; }
    throw new RuntimeException('Operación inválida aceptada');
}
foreach (studio_templates() as [$label,$image,$destination]) {
    check_notice(is_file(__DIR__.'/../imgs/mobile/'.$image.'.webp') && isset(modal_destinations()[$destination]),$label);
}
check_notice(modal_image('javascript:alert(1)')===modal_image(''),'URL rechazada');
check_notice(modal_link(['evento_id'=>18])==='eventos/detalle?id=18','Evento heredado');
reject_notice(fn()=>studio_date('2026-02-30T12:30'));
if (!in_array('--database',$argv,true)) exit("OK · Plantillas y formatos.\n");
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$db=new mysqli('127.0.0.1',getenv('CAR_TEST_USER')?:'root',getenv('CAR_TEST_PASSWORD')?:'');
$db->set_charset('utf8mb4');
$schema='car_modal_test_'.bin2hex(random_bytes(6));
$db->query("CREATE DATABASE `$schema` CHARACTER SET utf8mb4");
try {
    $db->select_db($schema);
    $db->query('CREATE TABLE eventos (id INT PRIMARY KEY)');
    $db->query('INSERT INTO eventos VALUES (8)');
    $db->query('CREATE TABLE modales_globales (id INT PRIMARY KEY AUTO_INCREMENT,titulo VARCHAR(160),mensaje TEXT,imagen VARCHAR(255),evento_id INT,activo TINYINT)');
    $db->query("INSERT INTO modales_globales(titulo,mensaje,activo) VALUES('Anterior','Texto',1)");
    modales_ensure_schema($db);
    modales_ensure_schema($db);
    $base=['titulo'=>'Texto de prueba','mensaje'=>'¡Una historia!','activo'=>'1'];
    studio_save($db,$base+['modo_envio'=>'once','destination'=>'evento','evento_id'=>8],null);
    studio_save($db,$base+['scheduled_at'=>'2090-12-12T12:00'],null);
    $db->query("INSERT INTO modales_globales(titulo,mensaje,activo,expires_at) VALUES('Vencido','Texto',1,'2020-01-01 00:00:00')");
    reject_notice(fn()=>studio_save($db,$base+['destination'=>'evento','evento_id'=>80],null));
    reject_notice(fn()=>studio_save($db,$base+['destination'=>'https://example.org'],null));
    reject_notice(fn()=>studio_save($db,$base+['scheduled_at'=>'2090-12-12T12:00','expires_at'=>'2090-12-12T11:00'],null));
    $ids=static fn(int $user)=>array_map('intval',array_column(modales_pending($db,$user),'id'));
    check_notice($ids(1)===[2,1] && $ids(1)===[2,1],'No consumir al consultar');
    check_notice(!modal_acknowledge($db,1,3) && !modal_acknowledge($db,1,4),'Fuera de vigencia');
    foreach ([2,2,1] as $id) check_notice(modal_acknowledge($db,1,$id),'Cierre idempotente');
    check_notice(!$ids(1) && $ids(2)===[2,1],'Aislamiento de jugadores');
    $_SESSION=[];
    check_notice($ids(1)===[1],'La siguiente entrada respeta la frecuencia');
    $edit=['id'=>1,'revision'=>1];
    studio_action($db,$edit+['action'=>'pause']);
    reject_notice(fn()=>studio_save($db,$base+$edit,null));
    check_notice(!$ids(1),'Pausa y edición obsoleta');
    studio_save($db,$base+['id'=>1,'revision'=>2,'destination'=>'guide'],null);
    check_notice(modal_link(modales_pending($db,1)[0])==='documentacion?desde=juego#guia','Edición y enlace');
    studio_action($db,['id'=>2,'revision'=>1,'action'=>'delete']);
    check_notice($ids(2)===[1] && (int)$db->query('SELECT COUNT(*) FROM global_modal_seen')->fetch_row()[0]===1,'Eliminar solo el elegido');
    echo "OK · Migración, permisos de destino, alcance, vigencia, frecuencia, edición y cierres.\n";
} finally {
    $db->query("DROP DATABASE `$schema`");
}

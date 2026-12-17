<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/social_helpers.php';
require_once __DIR__.'/../includes/clan_membership.php';
require_once __DIR__.'/../includes/player_identity.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$actor=(int)get_authenticated_user();
if(!$actor||$_SERVER['REQUEST_METHOD']!=='POST'||!identity_same_origin())send_json_response(false,'Acceso denegado.');
$d=json_decode(file_get_contents('php://input'),true);
$id=(int)($d['request_id']??0);
$action=$d['action']??'';
if(!$id||!in_array($action,['accept','reject'],true))send_json_response(false,'Solicitud no válida.');
try{
 [$ok,$msg,$response]=clan_respond($conn,$actor,$id,false,$action==='accept');
 send_json_response($ok,$msg,$response);
}catch(Throwable $e){
 send_json_response(false,$e instanceof DomainException?$e->getMessage():'No se pudo guardar. Vuelve a intentarlo.');
}

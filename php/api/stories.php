<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/stories.php';
require_once __DIR__.'/../includes/story_map.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: no-store, private');
header('Content-Type: application/json; charset=utf-8');
$uid=(int)($_SESSION['user_id']??0);
if(!$uid||$_SERVER['REQUEST_METHOD']!=='POST'||!campaign_csrf_ok()){http_response_code(403);echo st_json(['error'=>'Vuelve a iniciar sesión.']);exit;}
try{
 $d=json_decode(file_get_contents('php://input'),true,32,JSON_THROW_ON_ERROR);
 st_check(($d['mode']??'aventura')==='aventura','Solo para campaña.');
 $action=$d['action']??'';
 $result=match($action){
  'map','mapMode','mapPreview'=>st_map_request($conn,$uid,$d),
  'use','answer'=>st_play($conn,$uid,$d),
  'journal'=>st_journal($conn,$uid),
  'open','advance'=>st_visit($conn,$uid,$d),
  'narrator'=>st_choose($conn,$uid,$d['guide']??''),
  'guide'=>st_dismiss($conn,$uid,$d),
  default=>throw new DomainException('Operación no disponible.')
 };
 echo st_json($result);
}catch(Throwable $e){
 if(!($e instanceof DomainException))error_log('Stories: '.$e->getMessage());
 http_response_code($e instanceof DomainException?($e->getCode()===403?403:409):500);
 echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'No se confirmó la operación. Vuelve a intentarlo.']);
}

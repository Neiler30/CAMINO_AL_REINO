<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/vault.php';
header_remove('Access-Control-Allow-Origin');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private,no-store');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
if(empty($_SESSION['user_id'])||$_SERVER['REQUEST_METHOD']!=='POST'||!identity_same_origin()||!campaign_csrf_ok()){
 http_response_code(403);exit('{"error":"Sesión no válida."}');
}
try{
 st_check((int)($_SERVER['CONTENT_LENGTH']??0)<5000);
 $in=json_decode(file_get_contents('php://input'),true,8);st_check(is_array($in));
 $uid=(int)$_SESSION['user_id'];session_write_close();
 if(($in['action']??'')==='looks'){
  require_once __DIR__.'/../includes/vault_look.php';
  st_check(is_array($in['ids'])&&count($in['ids'])<=60);
  exit(st_json(wt_looks($conn,array_values(array_filter($in['ids'],'identity_valid_id')))));
 }
 $view=wt_action($conn,$uid,$in);
 if(!empty($in['wardrobe'])){
  $view['conditions']=look_conditions($conn,$uid,wt_rules($conn),$view['owned']);
  $view['hero']=character_asset($view['wallet']['avatar']);
  $view['today']=date('Y-m-d H:i:s');
 }
 echo st_json($view);
}catch(Throwable $e){
 if(!($e instanceof DomainException))error_log('Tesoros '.$e->getMessage());
 http_response_code(409);echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'No se pudo guardar el cambio.']);
}

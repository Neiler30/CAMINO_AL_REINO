<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/vault_admin.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private,no-store');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
if($_SERVER['REQUEST_METHOD']!=='GET'){
 header('Content-Type: application/json; charset=utf-8');
 if($_SERVER['REQUEST_METHOD']!=='POST'||!auth_is_admin($conn)||!identity_same_origin()||!campaign_csrf_ok()){http_response_code(403);exit('{"error":"Acceso denegado."}');}
 try{
  st_check((int)($_SERVER['CONTENT_LENGTH']??0)<600000);
  echo st_json(wt_admin($conn,(int)$_SESSION['user_id'],json_decode(file_get_contents('php://input'),true,20,JSON_THROW_ON_ERROR)));
 }catch(Throwable $e){
  if(!($e instanceof DomainException))error_log('Estudio de Tesoros '.$e->getMessage());
  http_response_code(409);echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'Revisa los cambios y recarga el estudio.']);
 }
 exit;
}
auth_require_admin($conn,'../index.php');
?>
<!doctype html><html lang="es"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1"><title>Estudio de Tesoros · Camino al Reino</title>
<link rel="stylesheet" href="css/admin-shell.css?v=2"><link rel="stylesheet" href="css/player-center.css?v=1">
<link rel="stylesheet" href="../css/vault.css?v=4"><link rel="stylesheet" href="css/vault.css?v=4">
<script defer src="js/admin-shell.js?v=2"></script><script src="../js/audio.js?v=17" data-effects-only></script>
<script defer src="../js/vault-scene.js?v=6" data-base="../"></script>
<script defer src="js/vault.js?v=10"></script></head>
<body class="admin-app" data-admin-page="tesoros"><div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
<nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false">☰</button><h1 class="page-title">Estudio de Tesoros</h1><?php include_once __DIR__.'/includes/vibeswitch-widget.php';?></nav>
<main id="admin-workspace" class="pc vt" data-csrf="<?=identity_csrf()?>">
<header class="pc-banner"><img src="../imgs/mobile/vault/icon4.webp" alt=""><div><small>CÁMARA DE SABIDURÍA</small><h2>Estudio de Tesoros</h2><p id="revision"></p></div><button id="publish" class="pc-btn">Publicar cambios</button></header>
<div class="pc-split"><nav id="pc-nav"></nav><section id="pc-content">Abriendo estudio…</section></div>
<dialog id="approval"><form><h2 id="approval-title"></h2><label>Motivo<input id="why" required maxlength="180"></label><label>Escribe APLICAR para confirmar<input id="confirm" required pattern="APLICAR"></label><button type="button" id="cancel">Cancelar</button> <button>Confirmar</button></form></dialog>
<div role="status" id="pc-toast" hidden></div></main></div></div></body></html>

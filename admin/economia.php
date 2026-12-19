<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/progression_admin.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private,no-store');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
if(isset($_GET['api'])||$_SERVER['REQUEST_METHOD']!=='GET'){
 header('Content-Type: application/json; charset=utf-8');
 $post=$_SERVER['REQUEST_METHOD']==='POST';
 if(!auth_is_admin($conn)||!identity_same_origin()||!in_array($_SERVER['REQUEST_METHOD'],['GET','POST'],true)||($post&&!campaign_csrf_ok())){
  http_response_code(403);echo '{"error":"Acceso denegado."}';exit;
 }
 try{
  st_check((int)($_SERVER['CONTENT_LENGTH']??0)<180000);
  $d=$post?json_decode(file_get_contents('php://input'),true,12,JSON_THROW_ON_ERROR):[];
  $out=$post?(str_starts_with($d['action']??'','gp-')?gp_admin($conn,(int)$_SESSION['user_id'],$d):ec_change($conn,(int)$_SESSION['user_id'],$d)):
    (($_GET['api']??'')==='ledger'?ec_movements($conn,$_GET):ec_report($conn));
  echo st_json($out);
 }catch(Throwable $e){
  http_response_code(422);echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'No se pudo completar la operación. Recarga Economía.']);
 }
 exit;
}
auth_require_admin($conn,'../index.php');
?>
<!doctype html><html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Economía · Administración de Camino al Reino</title>
<link rel="stylesheet" href="css/admin-shell.css?v=2">
<link rel="stylesheet" href="css/player-center.css?v=1">
<link rel="stylesheet" href="css/economy-center.css?v=2">
<script src="js/admin-shell.js?v=2" defer></script>
<script src="js/economy-center.js?v=5" defer></script>
<link rel="stylesheet" href="css/balance.css?v=1"><script defer src="js/balance.js?v=1"></script>
</head><body class="admin-app" data-admin-page="economia">
<div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
<nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false">☰</button><h1 class="page-title">Economía</h1><?php include_once __DIR__.'/includes/vibeswitch-widget.php';?></nav>
<main id="admin-workspace" class="pc ec" data-csrf="<?=identity_csrf()?>">
<header class="pc-banner"><img src="../imgs/mobile/icons/crown-v1.webp" alt=""><div><small>PROGRESIÓN · CAMINO AL REINO</small><h2>Economía y progresión</h2><p id="ec-count">Consultando saldos…</p></div><a class="pc-btn" href="usuarios">Gestionar jugadores</a></header>
<details id="bal-panel"><summary><img alt="" src="../imgs/mobile/icons/heart-v1.webp">Balance · Ranking de Sala y corazones</summary>
<button type="button">Actualizar</button><output role="status"></output><div></div></details>
<section class="pc-grid metrics" id="ec-totals" aria-label="Saldos globales"></section>
<div class="pc-split">
<nav id="pc-nav" aria-label="Secciones de economía"></nav>
<section id="pc-content">
<div id="ec-page"></div>
<div id="ec-draft" hidden><strong id="ec-status"></strong><button data-action="discard" class="pale">Descartar</button><button data-action="review" class="gold">Revisar cambios</button></div>
</section></div>
<dialog id="ec-dialog" aria-labelledby="ec-title"></dialog><div id="pc-toast" role="status" hidden></div>
</main></div></div></body></html>

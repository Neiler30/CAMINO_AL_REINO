<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/appearance_admin.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private,no-store');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
if($_SERVER['REQUEST_METHOD']!=='GET'){
 header('Content-Type: application/json; charset=utf-8');
 if($_SERVER['REQUEST_METHOD']!=='POST'||!auth_is_admin($conn)||!identity_same_origin()||!campaign_csrf_ok()){
  http_response_code(403);exit('{"error":"Acceso denegado."}');
 }
 try{
  st_check((int)($_SERVER['CONTENT_LENGTH']??0)<2200000);
  $input=json_decode($_POST['meta']??'',true,8,JSON_THROW_ON_ERROR);
  $file=$_FILES['image']??null;
  if($file)st_check($file['error']===UPLOAD_ERR_OK&&is_uploaded_file($file['tmp_name']),'No se pudo leer la imagen.');
  echo st_json(look_publish($conn,(int)$_SESSION['user_id'],$input,$file?file_get_contents($file['tmp_name']):null));
 }catch(Throwable $e){
  if(!($e instanceof DomainException))error_log('Apariencia '.$e->getMessage());
  http_response_code(409);echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'Revisa los datos y recarga el taller.']);
 }
 exit;
}
auth_require_admin($conn,'../index.php');
?>
<!doctype html><html lang="es"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1"><title>Taller de apariencia · Camino al Reino</title>
<link rel="stylesheet" href="css/admin-shell.css?v=2"><link rel="stylesheet" href="css/player-center.css?v=1">
<link rel="stylesheet" href="../css/vault-look.css?v=8"><link rel="stylesheet" href="css/appearance.css?v=3">
<script defer src="js/admin-shell.js?v=2"></script><script defer src="../js/vault-look.js?v=7" data-base="../"></script><script defer src="js/appearance.js?v=4"></script></head>
<body class="admin-app" data-admin-page="apariencia"><div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
<nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false">☰</button><h1 class="page-title">Taller de apariencia</h1><?php include_once __DIR__.'/includes/vibeswitch-widget.php';?></nav>
<main id="admin-workspace" class="pc atelier" data-csrf="<?=identity_csrf()?>">
<script id="catalog" type="application/json"><?=json_encode(look_report($conn),JSON_HEX_TAG|JSON_THROW_ON_ERROR)?></script>
<header class="pc-banner"><img src="../imgs/mobile/appearance/frames/frame19.png" alt=""><div><small>ARTE DEL REINO</small><h2>Colección de perfil</h2><p id="revision"></p></div><button id="create" class="pc-btn">＋ Nueva pieza</button></header>
<div class="la-layout"><section><input id="find" type="search" placeholder="Buscar por nombre o clave" aria-label="Buscar piezas"><select id="group" aria-label="Categoría"></select><div id="pieces"></div></section>
<form id="editor">
<div class="la-preview"><div id="visual"></div><b id="stats"></b> <button type="button" class="pc-btn" id="download-title" hidden>Descargar con nombre</button></div>
<label>Identificador permanente<input name="code" required maxlength="31" pattern="[a-z][a-z0-9_]{1,30}"></label>
<label>Categoría<select name="kind"></select></label>
<label>Nombre<input name="name" maxlength="42" required></label>
<label>Rareza<select name="family"></select></label>
<label class="row">Descripción<textarea name="desc" required maxlength="260"></textarea></label>
<label>Origen<select name="goal"></select></label><label>Meta (en el Pase, posición desde 1)<input name="target" type="number" min="1" max="10000" required></label>
<label class="row">Cómo conseguirlo<input name="source" maxlength="100"></label>
<label class="row" id="title-mode"><span><input type="checkbox" name="lettered"> La ilustración ya incluye el nombre</span></label>
<label hidden id="effect-mode">Movimiento<select name="motion"></select></label>
<label data-title>Tipografía<select name="font"></select></label><label data-title>Texto<input name="ink" type="color"></label>
<label class="row">Reemplazar ilustración<input type="file" id="art" accept="image/png,image/webp,image/jpeg"><small id="spec"></small></label>
<label class="row">Motivo del cambio<input name="reason" maxlength="180" required></label>
<label><span><input type="checkbox" name="active"> Disponible</span></label>
<button class="pc-btn" id="save">Guardar en el catálogo</button>
<output class="row" role="status"></output>
<small class="row">Las piezas retiradas siguen en los inventarios. Gestiona las entregas especiales y el contenido de los cofres en el <a href="tesoros">Estudio de Tesoros</a>.</small>
</form></div><details><summary>Cambios recientes</summary><div id="history"></div></details>
</main></div></div></body></html>

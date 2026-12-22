<?php
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/player_identity.php';
auth_require_admin($conn,'../index.php');
$pid=$_GET['player']??'';
if(!identity_valid_id($pid)){header('Location: usuarios');exit;}
?>
<!doctype html><html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Detalles del jugador · Camino al Reino</title>
<link rel="stylesheet" href="css/admin-shell.css?v=2">
<link rel="stylesheet" href="css/player-center.css?v=1">
<script defer src="js/admin-shell.js?v=2"></script>
<link rel="stylesheet" href="css/discipline.css?v=1"><script defer src="js/discipline.js?v=2"></script>
<script defer src="js/player-center.js?v=7"></script>
<link rel="stylesheet" href="css/balance.css?v=1"><script defer src="js/balance.js?v=1"></script>
</head><body class="admin-app" data-admin-page="jugador">
<div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
<nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false">☰</button><a class="page-title" href="usuarios">‹ Jugadores</a><?php include_once __DIR__.'/includes/vibeswitch-widget.php';?></nav>
<main id="admin-workspace" class="pc" data-player="<?=$pid?>" data-csrf="<?=identity_csrf()?>">
<header id="pc-player" class="pc-banner">Cargando ficha…</header>
<details id="bal-panel"><summary><img alt="" src="../imgs/mobile/icons/heart-v1.webp">Corazones de campaña</summary>
<button type="button">Actualizar</button><output role="status"></output><div></div></details>
<a class="pc-btn" href="tesoros?player=<?=htmlspecialchars($pid)?>#player">Gestionar tesoros y apariencia ›</a>
<div class="pc-split"><nav id="pc-nav" aria-label="Secciones del jugador"></nav><section id="pc-content"></section></div>
<dialog id="pc-dialog" aria-labelledby="pc-title"></dialog>
<div role="status" id="pc-toast" hidden></div></main></div></div>
</body></html>

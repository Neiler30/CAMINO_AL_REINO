<?php
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/player_identity.php';
auth_require_admin($conn,'../index.php');
header('Cache-Control: private,no-store');

?>
<!doctype html><html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Disciplina y sanciones · Administración de Camino al Reino</title>
<link rel="stylesheet" href="css/admin-shell.css?v=2">
<link rel="stylesheet" href="css/player-center.css?v=1">
<link rel="stylesheet" href="css/discipline.css?v=1">
<script defer src="js/admin-shell.js?v=2"></script>
<script defer src="js/discipline.js?v=2"></script>
</head><body class="admin-app" data-admin-page="discipline">
<div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
<nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false">☰</button><a class="page-title" href="discipline">Disciplina y sanciones</a><?php include_once __DIR__.'/includes/vibeswitch-widget.php';?></nav>
<main id="admin-workspace" class="pc ds" data-csrf="<?=identity_csrf()?>">
<div id="ds-view" aria-live="polite">Preparando el informe…</div>
<dialog id="ds-dialog" aria-labelledby="ds-title"></dialog>
<div role="status" id="pc-toast" hidden></div>
</main></div></div></body></html>

<?php
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/campaign.php';
auth_require_admin($conn,'../index.php');$activePage='stories';
?>
<!doctype html>
<html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="story-token" content="<?= identity_csrf() ?>">
<title>Estudio Narrativo · Camino al Reino</title>
<link rel="stylesheet" href="css/admin-shell.css?v=2">
<link rel="stylesheet" href="css/admin-workspace.css?v=2">
<link rel="stylesheet" href="../css/stories.css?v=4">
<link rel="stylesheet" href="css/stories.css?v=4">
<link rel="stylesheet" href="../css/saga-landmarks.css?v=1">
<script src="../js/saga/view.js?v=8" defer></script>
<script src="../js/saga/model-v3.js?v=2" defer></script>
<script src="../js/stories.js?v=5" defer></script>
<script src="js/stories.js?v=5" defer></script>
</head>
<body class="admin-app">
<div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
<nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-controls="sidebar" aria-expanded="false" aria-label="Abrir menú">☰</button><h1 class="page-title">Estudio Narrativo</h1></nav>
<?php include __DIR__.'/includes/toolbar.php';?>
<main id="admin-workspace" class="ns">
<header><img src="../imgs/mobile/stories/studio-v1.webp" width="78" height="78" alt=""><div><small>HISTORIAS VIVIENTES</small><h2>Encuentros del Camino</h2></div></header>
<nav id="ns-nav"></nav><div id="ns-status" role="status"></div><section id="ns-content"></section>
</main></div></div><script src="js/admin-shell.js?v=2" defer></script></body></html>

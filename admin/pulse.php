<?php
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/player_identity.php';
auth_require_admin($conn,'../index.php');
require_once __DIR__.'/../php/includes/pulse_pilot.php';
if(!kp_permitted($conn,(int)$_SESSION['user_id'])){http_response_code(403);exit('Prueba privada de administración.');}
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: no-store, private');
?>
<!doctype html><html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kingdom Pulse · Camino al Reino</title>
<?php require __DIR__.'/includes/theme.php'; ?>
<link rel="stylesheet" href="css/pulse.css?v=3">
<script defer src="js/admin-shell.js?v=2"></script>
<script defer src="js/pulse.js?v=5"></script>
</head><body class="admin-app" data-admin-page="pulse">
<div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
<nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false">☰</button><h1>Kingdom Pulse</h1><?php include_once __DIR__.'/includes/vibeswitch-widget.php';?></nav>
<main id="admin-workspace" class="pulse" data-key="<?=identity_csrf()?>">
<header><svg viewBox="0 0 64 64" width="60" fill="none" stroke="currentColor" stroke-width="4" stroke-linejoin="round" aria-hidden="true"><circle cx="32" cy="32" r="29" opacity=".3"/><path d="M0 34H18L26 14L37 50L44 26L49 34H64"/></svg>
<div><small>SMART NOTIFICATION SYSTEM</small><h2>KINGDOM PULSE 2.0</h2><span>Powered by DEKLAN STUDIO</span></div>
<button data-act="refresh">Actualizar</button></header>
<nav aria-label="Herramientas de avisos"><button data-tab="overview">Resumen</button><button data-tab="rules">Automatizaciones</button><button data-tab="editor">Diseñador de notificaciones</button><button data-tab="devices">Dispositivos y pruebas</button><button data-tab="history">Historial</button></nav>
<p role="status" id="kp-result">Consultando el servicio…</p>
<div id="kp-panel"></div>
</main></div></div></body></html>

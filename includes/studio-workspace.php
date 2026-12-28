<?php
declare(strict_types=1);
require_once __DIR__.'/../app/studio.php';
require_once __DIR__.'/../app/release.php';
$root=$internal?'../':'./';
$title=$command?'MCP COMMAND CENTER':'CAMINO AL REINO API';
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; connect-src 'self'; object-src 'none'; frame-ancestors 'self'; base-uri 'none'");
header('Cache-Control: no-store');
if (!$command && ($_GET['format']??'')==='json') {
    require __DIR__.'/../app/api-contract.php';
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(studio_contract($internal),JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $title ?> · <?= CAR_STUDIO ?></title>
<link rel="stylesheet" href="<?= $root ?>css/platform.css?v=4">
<?php if($command): ?>
<script defer src="js/editorial-flow.js?v=1"></script>
<script defer src="js/editorial.js?v=4"></script>
<?php endif; ?>
<script defer src="<?= $command?'js/command-center.js':$root.'js/api-portal.js' ?>?v=3"></script>
</head>
<body class="<?= $command?'ops':'portal' ?>">
<header class="mast"><div class="wrap">
<a href="<?= $internal?'dashboard':'info' ?>" aria-label="<?= $internal?'Administración':'Información del juego' ?>"><img width="119" height="39" src="<?= $root.CAR_STUDIO_LOGO ?>#inverse" alt="<?= CAR_STUDIO ?>"></a>
<nav><?php if ($internal): ?>
<a href="dashboard">← Panel</a><a href="command-center" <?= $command?'aria-current="page"':'' ?>>MCP</a><a href="api-platform" <?= !$command?'aria-current="page"':'' ?>>API</a><a href="../api">Portal público ↗</a>
<?php else: ?><a href="info">Información</a><a href="documentacion">Guía</a><a href="?format=json">OpenAPI ↗</a><?php endif; ?></nav>
<span class="env"><?= $internal?'Acceso administrativo':'Acceso público' ?></span>
</div></header>
<main class="wrap">
<?php if ($internal): ?><input id="request-proof" type="hidden" value="<?= htmlspecialchars($studioCsrf,ENT_QUOTES) ?>"><?php endif; ?>
<div class="intro"><div><small><?= $command?'AI AGENTS &amp; KNOWLEDGE OPERATIONS':'Powered by '.CAR_STUDIO ?></small>
<h1><?= $title ?></h1></div>
<?php if ($command): ?>
<div class="seg" id="mode"><button data-demo="1">Producción bíblica</button><button data-demo="0">Operaciones reales</button></div>
<?php else: ?>
<div class="seg" id="mode"><button data-mode="docs" aria-pressed="true">Documentación</button><button data-mode="json" aria-pressed="false">JSON</button></div>
<?php endif; ?></div>
<p id="feedback" role="status" hidden></p>
<?php if ($command): ?>
<div id="demo-note" hidden>Simulación editorial · Las dos fuentes y los análisis siguen guiones de estudio. El contexto y los controles del banco son reales.</div>
<section hidden id="editorial"></section>
<nav class="tabs" id="tabs"><button data-tab="map">Vista general</button><button data-tab="agents">Agentes y recursos</button><button data-tab="log">Historial</button></nav>
<section id="map">
<button class="shortcut" data-demo="1">Ver investigación con Indubiblia y e‑Sword · Simulación editorial →</button>
<div id="metrics" class="panel metrics"></div>
<div class="bar controls" id="launch"></div>
<div class="split">
<article class="panel"><div class="bar"><h2>Mapa de operaciones</h2><select id="focus" aria-label="Filtrar por nodo"></select></div>
<div id="canvas" tabindex="0" aria-label="Mapa. Arrastra o usa las flechas para desplazarte.">
<svg id="net" viewBox="0 0 840 400" role="group" aria-label="Agentes y conexiones"></svg>
<div class="zoom"><button data-zoom="out" aria-label="Alejar">−</button><button data-zoom="fit">Ajustar</button><button data-zoom="in" aria-label="Acercar">+</button></div></div>
<div id="detail"></div></article>
<article id="workflow" class="panel"></article>
</div><div class="split bottom"><article class="panel" id="recent"></article><article class="panel" id="chart"></article></div>
</section>
<section hidden id="agents"></section>
<section hidden id="log"><div class="panel"><div id="filters" class="bar"></div><div id="history"></div><div class="bar" id="pager"></div></div></section>
<?php else: ?>
<section class="api-summary panel" id="summary"></section>
<section class="api-grid" id="docs"><aside class="panel" id="endpoints"></aside><div id="operation"></div><aside id="explorer"></aside></section>
<section class="panel" id="json" hidden></section>
<section id="reference" class="panel"></section>
<?php endif; ?>
<noscript>Activa JavaScript para utilizar las herramientas interactivas.</noscript>
</main>
<footer class="wrap">CAMINO AL REINO · <?= CAR_VERSION ?> <span><?= CAR_STUDIO ?></span></footer>
</body></html>

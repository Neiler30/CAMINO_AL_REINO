<?php
header('Cache-Control: private, no-store');
header('Vary: Sec-Fetch-Dest, X-Camino-Dest');
$prefix = $route === 'eventos/detalle' ? '../' : './';
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Camino al Reino</title>
<base href="<?= $prefix ?>">
<?php include __DIR__.'/../includes/pwa-head.php'; ?>
<style>
html,body,iframe{margin:0;border:0;width:100%;height:100%;display:block}
body{overflow:hidden;background:#164c72;box-sizing:border-box;position:fixed;inset:0;height:auto;
    max-height:var(--player-visible-height,100%);
    padding:env(safe-area-inset-top) env(safe-area-inset-right) env(safe-area-inset-bottom) env(safe-area-inset-left)}
</style>
<script>document.querySelector('base').href=document.baseURI;</script>
<script src="js/audio.js?v=17" data-shell></script>
</head>
<body>
<iframe id="player" title="Camino al Reino" allow="autoplay; fullscreen; clipboard-write; web-share"></iframe>
<script src="js/player-shell.js?v=2" data-routes="<?= htmlspecialchars(json_encode(array_values($routes)), ENT_QUOTES) ?>"></script>
</body>
</html>

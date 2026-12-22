<?php
session_start();require_once dirname(__DIR__, 2).'/php/includes/player_identity.php';if(empty($_SESSION['user_id'])){header('Location: ./');exit;}header('Cache-Control: no-store, private');require dirname(__DIR__, 2).'/php/includes/db.php';
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#164967"><title>Salón de Logros · Camino al Reino</title><link rel="icon" href="imgs/icono.jpg"><link rel="stylesheet" href="css/game-ui.css"><link rel="stylesheet" href="css/kingdom-mobile.css?v=9"><link rel="stylesheet" href="css/realm-cartoon.css?v=14"><link rel="stylesheet" href="css/rewards-v3.css?v=1"><script src="js/audio.js?v=17" data-effects-only></script>
<script src="js/characters/reveal.js?v=4" defer></script><link rel="stylesheet" href="css/companions.css?v=2"><meta name="story-token" content="<?= identity_csrf() ?>"><link rel="stylesheet" href="css/stories.css?v=5"><script defer src="js/stories.js?v=13"></script><link rel="stylesheet" href="css/vault.css?v=4"><script src="js/vault-scene.js?v=6" defer></script><script src="js/vault.js?v=10" defer></script><script src="js/achievements.js?v=23" defer></script></head>
<body class="kingdom-page game-shared-page achievement-page"><?php $gameHudActive='rewards';include dirname(__DIR__, 2).'/includes/game_hud.php';?>

<?php $titleArt=[];foreach(wt_rules($conn)['items'] as $key=>$item)if($item['kind']==='title'&&isset($item['lookVersion']))$titleArt[look_key($key,$item)]=array_intersect_key($item,array_flip(['name','font','asset','ink','family','lettered'])); ?>
<script id="title-art" type="application/json"><?=json_encode($titleArt,JSON_HEX_TAG|JSON_THROW_ON_ERROR)?></script>
<main class="rv achievement-world" aria-label="Salón de logros">
  <nav id="ach-nav" aria-label="Salón de tesoros"></nav>
  <section id="ach-panel" tabindex="-1" aria-busy="true">Abriendo el salón…</section>
</main>
<dialog id="ach-detail" class="rv" aria-labelledby="ach-detail-title">
  <button type="button" class="rv-close" aria-label="Cerrar ficha" autofocus>×</button>
  <div id="ach-detail-content"></div>
  <div class="rv-message" role="status"></div>
</dialog>
<div id="ach-status" role="status"></div>
</body></html>

<?php
session_start();require __DIR__.'/../php/includes/db.php';require __DIR__.'/../php/includes/auth.php';auth_require_admin($conn,'../index.php');
$stage=isset($_GET['stage']);
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Laboratorio de victoria · Camino al Reino</title>
    <?php if($stage): ?>
    <link rel="stylesheet" href="../css/game-ui.css?v=13">
    <link rel="stylesheet" href="../css/kingdom-mobile.css?v=9">
    <link rel="stylesheet" href="../css/realm-cartoon.css?v=14">
    <link rel="stylesheet" href="../css/character-select.css?v=4">
    <link rel="stylesheet" href="../css/victory-results.css?v=5">
    <style>
    *,
    *::before,
    *::after {
        box-sizing: border-box
    }

    html,
    body {
        margin: 0;
        min-height: 100%;
        overflow: hidden
    }

    #preview-feedback {
        position: fixed;
        z-index: 99999;
        bottom: 85px;
        left: 5%;
        width: 90%;
        padding: 12px;
        background: #143e55;
        color: white;
        border-radius: 14px;
        font: 13px 'Trebuchet MS';
        box-sizing: border-box;
        text-align: center;
        pointer-events: none
    }

    #preview-feedback:empty {
        display: none
    }
    </style>
</head>

<body class="kingdom-page kingdom-play game-shared-page">
    <?php $gameHudBasePath='../';$gameHudActive='camino';include __DIR__.'/../includes/game_hud.php'; ?>
    <output id="preview-feedback" role="status"></output>
    <script src="../js/audio.js?v=17" data-effects-only></script>
<script type="module" src="js/victory-stage.js?v=4"></script>
</body>

</html>
<?php exit;endif; ?>
<link rel="stylesheet" href="css/admin-shell.css?v=2">
<link rel="stylesheet" href="css/admin-workspace.css?v=2">
<link rel="stylesheet" href="css/design-studio.css?v=1">
<link rel="stylesheet" href="css/victory-preview.css?v=1">
</head>

<body class="admin-app">
    <div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
            <nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-controls="sidebar"
                    aria-expanded="false" aria-label="Abrir menú">☰</button>
                <h1 class="page-title">Laboratorio de victoria</h1>
            </nav><?php include __DIR__.'/includes/toolbar.php'; ?>
            <main id="admin-workspace" class="studio victory-lab">
                <header class="studio-intro"><img src="../imgs/mobile/victory/star-v1.webp" width="100" height="100"
                        alt="">
                    <div><small>ESTUDIO DEL REINO · INTERACTIVO</small>
                        <h1>Cada paso merece celebrarse</h1>
                        <p>Prueba las reacciones, el diálogo y las recompensas con la pantalla real del juego.</p><a
                            href="design-studio">← Volver al Game UI Kit</a>
                    </div>
                </header>
                <div class="victory-lab-grid">
                    <section class="victory-lab-controls" aria-label="Controles de la demostración">
                        <h2>Prepara tu resultado</h2>
                        <p class="lab-note">Solo demostración. No se guarda progreso ni se entregan premios.</p>
                        <fieldset>
                            <legend>Puntuación</legend>
                            <div class="score-options"><?php for($i=0;$i<=6;$i++): ?><button type="button"
                                    data-score="<?= $i/2 ?>" aria-pressed="<?= $i===6?'true':'false' ?>"><img
                                        src="../imgs/mobile/victory/star-v1.webp"
                                        alt=""><?= str_replace('.',',',(string)($i/2)) ?></button><?php endfor; ?></div>
                        </fieldset>
                        <label>Compañero<select id="preview-character">
                                <option value="peregrino">Peregrino</option>
                            </select></label>
                        <p class="lab-note">Peregrino tiene siete reacciones según las estrellas. Los demás conservan su
                            animación propia.</p>
                        <label>Situación<select id="preview-scenario">
                                <option value="first">Primera victoria</option>
                                <option value="achievements">Victoria con varios logros</option>
                                <option value="repeat">Repetir sin mejorar la marca</option>
                                <option value="record">Nuevo récord personal</option>
                                <option value="book">Final del libro</option>
                                <option value="pending">Guardando progreso</option>
                                <option value="error">Error de conexión</option>
                                <option value="lives">Sin vidas</option>
                            </select></label>
                        <label>Pantalla<select id="preview-width">
                                <option value="auto">Adaptar al espacio</option>
                                <option value="320">Móvil · 320 px</option>
                                <option value="390" selected>Móvil · 390 px</option>
                                <option value="430">Móvil · 430 px</option>
                                <option value="480">Formato amplio · 480 px</option>
                            </select></label>
                        <label class="lab-check"><input type="checkbox" id="preview-reduced"> Movimiento
                            reducido</label><button type="button" id="preview-play" class="lab-play">Reproducir
                            celebración</button>
                        <p id="lab-status" role="status" class="lab-note">Preparando la vista previa…</p><a
                            href="victory-preview?stage=1" target="_blank" rel="noopener">Abrir demostración a
                            pantalla completa ↗</a>
                    </section>
                    <section class="victory-lab-screen" aria-label="Vista previa del juego">
                        <div class="preview-caption"><strong id="preview-caption">3 estrellas ·
                                Peregrino</strong><span>HUD y resultado reales</span></div>
                        <div class="preview-scroll"><iframe id="victory-frame"
                                title="Vista previa interactiva de victoria" src="victory-preview.php?stage=1"
                                width="390" height="780"></iframe></div>
                        <p class="lab-note">Desplázate dentro del juego para revisar los botones y el repaso. Los
                            enlaces muestran su destino sin abandonar la prueba.</p>
                    </section>
                </div>
            </main>
        </div>
    </div>
    <script src="js/admin-shell.js?v=2" defer></script>
    <script type="module" src="js/victory-preview.js?v=1"></script>
</body>

</html>
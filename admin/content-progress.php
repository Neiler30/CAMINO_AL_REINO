<?php
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
header_remove('Access-Control-Allow-Origin');
auth_require_admin($conn,'../index.php');
require_once __DIR__.'/includes/sections.php';
require_once __DIR__.'/../php/includes/player_identity.php';
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="theme-color" content="#103c60">
    <title>Contenido · Administración de Camino al Reino</title>
    <link rel="icon" href="../imgs/icon-192.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/admin-shell.css?v=2">
    <link rel="stylesheet" href="css/content-progress.css?v=2">
</head>

<body class="admin-app" data-admin-page="content-progress">
    <div class="wrapper">
        <?php include __DIR__.'/includes/navigation.php'; ?>
        <div id="content">
            <nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-controls="sidebar"
                    aria-expanded="false" aria-label="Abrir menú"><span aria-hidden="true">☰</span></button>
                <h1 class="page-title">Contenido bíblico</h1><span class="admin-session-label">ADMINISTRACIÓN</span>
            </nav>
            <?php include __DIR__.'/includes/toolbar.php'; ?>
            <main class="main-container" id="admin-workspace" tabindex="-1">
                <?php include __DIR__.'/includes/content-card.php'; ?>
                <div class="cp cp-work" id="production" data-token="<?= admin_escape(identity_csrf()) ?>">
                    <div class="cp-tools"><button data-run="refresh">Actualizar estadísticas</button><button
                            data-run="rescan">Reescanear</button><button data-tab="audit">Validar
                            contenido</button><button data-export="csv">Exportar CSV</button><button
                            data-export="json">Informe JSON</button></div>
                    <div role="status" id="cp-message">Cargando el informe…</div>
                    <nav id="cp-tabs" aria-label="Producción"></nav>
                    <div id="cp-view"></div>
                    <dialog id="cp-modal" aria-labelledby="cp-title">
                        <header>
                            <h2 id="cp-title"></h2><button data-close aria-label="Cerrar">×</button>
                        </header>
                        <section></section>
                    </dialog>
                </div>
                <script src="js/content-progress.js?v=1" defer></script>
            </main>
        </div>
    </div>
    <script src="js/admin-shell.js?v=2" defer></script>
    <script src="js/admin-phone-preview.js?v=2" defer></script>
</body>

</html>
<?php
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
header_remove('Access-Control-Allow-Origin');
auth_require_admin($conn,'../index.php');
require_once __DIR__.'/includes/sections.php';
$totals=$conn->query("SELECT COUNT(*) AS players, COALESCE(SUM(xp),0) AS xp, COALESCE(SUM(sabiduria),0) AS wisdom FROM users WHERE is_test=0")->fetch_assoc();
$clans=(int)$conn->query('SELECT COUNT(*) FROM groups WHERE is_active=1')->fetch_row()[0];
$events=(int)$conn->query('SELECT COUNT(*) FROM eventos WHERE activo=1 AND fecha_inicio<=NOW() AND fecha_fin>=NOW()')->fetch_row()[0];
$questions=(int)$conn->query('SELECT COUNT(*) FROM questions')->fetch_row()[0];
$newPlayers=$conn->query('SELECT username,avatar,level,id FROM users WHERE is_test=0 ORDER BY id DESC LIMIT 5')->fetch_all(MYSQLI_ASSOC);
$metrics=[['Jugadores',$totals['players'],'profile','usuarios.php'],['Clanes activos',$clans,'clan','clanes.php'],['Eventos activos',$events,'events','eventos.php'],['Preguntas en BD',$questions,'bible','preguntas.php#admin-question-list']];
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="theme-color" content="#103c60">
    <title>Resumen · Administración de Camino al Reino</title>
    <link rel="icon" href="../imgs/icon-192.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/admin-shell.css?v=2">
    <link rel="stylesheet" href="css/content-progress.css?v=1">
</head>

<body class="admin-app" data-admin-page="dashboard">
    <div class="wrapper">
        <?php include __DIR__.'/includes/navigation.php'; ?>
        <div id="content">
            <nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-controls="sidebar"
                    aria-expanded="false" aria-label="Abrir menú"><span aria-hidden="true">☰</span></button>
                <h1 class="page-title">Resumen del reino</h1><span class="admin-session-label">ADMINISTRACIÓN</span>
            </nav>
            <?php include __DIR__.'/includes/toolbar.php'; ?>
            <main class="main-container" id="admin-workspace" tabindex="-1">
                <section class="admin-welcome">
                    <div><span>CAMINO AL REINO</span>
                        <h2>Todo listo para<br>la próxima aventura.</h2>
                        <p>Hola, <?= admin_escape($_SESSION['username']??'administrador') ?>. Este es el pulso de tu
                            comunidad.</p><a class="admin-primary-link" href="crear_evento">Crear un evento <span
                                aria-hidden="true">＋</span></a>
                    </div><img src="../imgs/mobile/icons/home-logo-v1.webp" alt="" width="185" height="160">
                </section>
                <?php include __DIR__.'/includes/content-card.php'; ?>
                <section class="admin-metrics" aria-label="Estado del juego">
                    <?php foreach($metrics as [$label,$value,$icon,$href]): ?><a href="<?= $href ?>"><img
                            src="../imgs/mobile/icons/<?= $icon ?>-v1.webp" alt="">
                        <div><strong><?= number_format((int)$value,0,',','.') ?></strong><span><?= $label ?></span>
                        </div><span aria-hidden="true">↗</span>
                    </a><?php endforeach; ?></section>
                <div class="admin-dashboard-grid">
                    <section class="admin-modules">
                        <div class="admin-block-heading">
                            <div><span>HERRAMIENTAS</span>
                                <h2>¿Por dónde empezamos?</h2>
                            </div><button type="button" data-admin-search class="admin-text-button">Buscar sección
                                ↗</button>
                        </div>
                        <div class="admin-module-grid">
                            <?php foreach($adminSections as $key=>$section):if($key==='dashboard')continue; ?><a
                                href="<?= $key ?>"><img
                                    src="../imgs/mobile/icons/<?= $section[2] ?>-v1.<?= $key==='vibeswitch'?'svg':'webp' ?>"
                                    alt="">
                                <div>
                                    <h3><?= admin_escape($section[0]) ?></h3>
                                    <p><?= admin_escape($section[1]) ?></p>
                                </div><span aria-hidden="true">›</span>
                            </a><?php endforeach; ?></div>
                    </section>
                    <aside class="admin-side-cards">
                        <section class="admin-surface">
                            <div class="admin-block-heading">
                                <h2>Tareas frecuentes</h2>
                            </div><a class="admin-task" href="usuarios?new=1"><img
                                    src="../imgs/mobile/clans/invite-v1.webp" alt=""><span>Crear jugador<small>Una nueva
                                        cuenta para el camino</small></span><b aria-hidden="true">＋</b></a><a
                                class="admin-task" href="preguntas#admin-import"><img
                                    src="../imgs/mobile/icons/bible-v1.webp" alt=""><span>Importar
                                    preguntas<small>Cargar contenido desde JSON</small></span><b
                                    aria-hidden="true">↗</b></a><a class="admin-task" href="modales"><img
                                    src="../imgs/mobile/icons/events-v1.webp" alt=""><span>Gestionar
                                    avisos<small>Mensajes y programación</small></span><b aria-hidden="true">↗</b></a>
                        </section>
                        <section class="admin-surface">
                            <div class="admin-block-heading">
                                <h2>Últimos jugadores</h2><a href="usuarios">Ver todos</a>
                            </div>
                            <?php foreach($newPlayers as $p):$avatar=in_array($p['avatar'],['peregrino','peregrina','moises','abraham','noe','sara'],true)?$p['avatar']:'peregrino'; ?><a
                                class="admin-recent-player"
                                href="usuarios?q=<?= rawurlencode($p['username']) ?>"><img
                                    src="../imgs/mobile/characters/<?= $avatar ?>-portrait-v1.webp"
                                    alt=""><span><?= admin_escape($p['username']) ?><small>Nivel <?= (int)$p['level'] ?>
                                        · #<?= (int)$p['id'] ?></small></span><span
                                    aria-hidden="true">›</span></a><?php endforeach; ?>
                        </section>
                        <section class="admin-economy-note"><img src="../imgs/sabiduria-ui.webp" alt="">
                            <div>
                                <h2>Progreso de la comunidad</h2>
                                <p><strong><?= number_format((int)$totals['xp'],0,',','.') ?></strong> XP
                                    acumulada<br><strong><?= number_format((int)$totals['wisdom'],0,',','.') ?></strong>
                                    de sabiduría</p><a href="economia">Revisar reglas de economía ↗</a>
                            </div>
                        </section>
                    </aside>
                </div>
            </main>
        </div>
    </div>
    <script src="js/admin-shell.js?v=2" defer></script>
    <script src="js/admin-phone-preview.js?v=2" defer></script>
</body>

</html>
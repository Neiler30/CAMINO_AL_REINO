<?php session_start();require __DIR__.'/../php/includes/db.php';require __DIR__.'/../php/includes/auth.php';auth_require_admin($conn,'../index.php');$activePage='reset-progress';?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Reiniciar pruebas · Administración</title>
    <link rel="stylesheet" href="css/admin-shell.css?v=2">
    <link rel="stylesheet" href="css/admin-workspace.css?v=2">
    <link rel="stylesheet" href="css/achievements.css?v=1">
    <style>
    .reset-panel {
        max-width: 780px;
        background: #fff9e9;
        color: #284f61;
        border-radius: 22px;
        padding: 24px;
        border: 2px solid #e0c69b;
        margin-top: 22px
    }

    .reset-panel h2 {
        font-size: 25px
    }

    .reset-panel li {
        margin: 10px 0;
        line-height: 1.6
    }

    .reset-count {
        font-size: 42px;
        display: block;
        color: #b87336
    }

    .reset-panel button {
        width: 100%;
        background: #a9473e;
        margin-top: 15px
    }

    .reset-panel label {
        display: grid;
        gap: 10px;
        margin: 22px 0;
        font-size: 13px;
        font-weight: bold
    }

    .reset-panel input {
        width: 100%
    }

    .reset-panel code {
        overflow-wrap: anywhere
    }

    .reset-panel button:disabled {
        opacity: .5;
        cursor: not-allowed
    }

    .reset-result {
        background: #e0eed6;
        padding: 20px;
        border-radius: 15px;
        margin-top: 20px;
        overflow-wrap: anywhere
    }
    </style>
    <script src="js/reset-progress.js?v=1" defer></script>
</head>

<body class="admin-app">
    <div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
            <nav class="top-navbar"><button class="admin-menu-toggle" aria-controls="sidebar" aria-expanded="false"
                    aria-label="Abrir menú">☰</button>
                <h1 class="page-title">Reiniciar pruebas</h1>
            </nav><?php include __DIR__.'/includes/toolbar.php';?><main id="admin-workspace" class="aa-workspace">
                <header class="aa-intro"><img src="../imgs/mobile/icons/path-v1.webp" width="80" height="80" alt="">
                    <div><small>HERRAMIENTA DE ADMINISTRADOR</small>
                        <h2>Volver al primer paso</h2>
                        <p>Deja las cuentas listas para una nueva ronda de pruebas.</p><a href="premios">Volver a
                            logros y premios</a>
                    </div>
                </header>
                <section class="reset-panel"><strong class="reset-count" id="reset-count">—</strong>
                    <h2>Cuentas que comenzarán de nuevo</h2>
                    <ul>
                        <li>Nivel 1, sin estrellas, puntos, XP ni sabiduría.</li>
                        <li>Sin logros, trofeos, títulos, vitrina ni personajes adquiridos. Solo los compañeros
                            iniciales.</li>
                        <li>Premios diarios disponibles de nuevo, rachas y estadísticas de partidas en cero.</li>
                        <li>Se vacían las salas y partidas de prueba; los intentos anteriores dejan de ser válidos.</li>
                    </ul>
                    <p><strong>Se conservan:</strong> cuentas, nombres, correos, contraseñas, ID de jugador, permisos de
                        administrador, amistades y clanes. También se conserva el catálogo de logros, personajes,
                        preguntas y eventos.</p>
                    <p>El administrador seguirá viendo todos los personajes para pruebas por su permiso, aunque las
                        adquisiciones se reinicien.</p>
                    <p>Antes de borrar se crea un respaldo del progreso fuera de la carpeta pública del juego. Si el
                        respaldo falla, el reinicio se cancela.</p>
                    <p id="reset-summary" role="status">Consultando el estado actual…</p>
                    <form id="reset-form"><label>Para confirmar, escribe <code>REINICIAR TODAS LAS CUENTAS</code><input
                                id="reset-confirmation" autocomplete="off" spellcheck="false" required
                                placeholder="Escribe la frase completa"></label><button type="submit" id="reset-submit"
                            disabled>Reiniciar todas las cuentas</button></form>
                    <div id="reset-result" hidden role="status" class="reset-result"></div>
                </section>
            </main>
        </div>
    </div>
    <script src="js/admin-shell.js?v=2" defer></script>
</body>

</html>
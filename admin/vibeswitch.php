<?php session_start();require __DIR__.'/../php/includes/db.php';require __DIR__.'/../php/includes/auth.php';auth_require_admin($conn,'../index.php');$activePage='vibeswitch';?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>VibeSwitch · Gestor IA</title>
    <link rel="stylesheet" href="css/admin-shell.css?v=2">
    <link rel="stylesheet" href="css/admin-workspace.css?v=2">
    <link rel="stylesheet" href="css/vibeswitch.css?v=3">
    <link rel="stylesheet" href="css/vibeswitch-workbench.css?v=2">
</head>

<body class="admin-app">
    <div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
            <nav class="top-navbar"><button class="admin-menu-toggle" aria-controls="sidebar" aria-expanded="false"
                    aria-label="Abrir menú">☰</button>
                <h1 class="page-title">Gestor IA</h1>
            </nav><?php include __DIR__.'/includes/toolbar.php';?><main id="admin-workspace" class="vibe-dashboard">
                <header class="vibe-intro">
                    <div><span class="vibe-eyebrow">TU MESA DE DESARROLLO</span>
                        <h2>VibeSwitch</h2>
                        <p>Elige una cuenta y continúa tu sesión.</p>
                    </div><span class="vibe-manual">Gestión manual · ChatGPT Plus</span>
                </header>
                <section class="vibe-summary" aria-label="Resumen de cuentas">
                    <article><span>Cuentas</span><strong id="vibe-total">4</strong></article>
                    <article><span>Disponibles</span><strong id="vibe-available">—</strong></article>
                    <article><span>En espera</span><strong id="vibe-waiting">—</strong></article>
                    <article class="vibe-summary-current"><span>Ahora en uso</span><strong
                            id="vibe-current">Ninguna</strong></article>
                    <article><span>Próxima disponible</span><strong id="vibe-next" class="vibe-mono">—</strong>
                    </article>
                </section>
                <div class="vibe-section-title vibe-account-heading">
                    <div>
                        <h3>Tus cuentas, en orden</h3>
                        <p>En uso primero, después disponibles y por último en espera.</p>
                    </div><button type="button" id="vibe-refresh" class="vibe-button"
                        title="Sincronizar con los datos guardados">Actualizar</button>
                </div>
                <p id="vibe-status" role="status"></p>
                <div class="vibe-workbench">
                    <section class="vibe-account-list-panel" aria-label="Seleccionar cuenta">
                        <div class="vibe-list-heading"><strong>Cuentas</strong><span>Selecciona para gestionar</span>
                        </div>
                        <div id="vibe-accounts" class="vibe-account-list" aria-busy="true"></div>
                    </section>
                    <section id="vibe-account-detail" class="vibe-account-detail"
                        aria-label="Detalles de la cuenta seleccionada"></section>
                </div>
                <details class="vibe-preferences">
                    <summary>Preferencias y avisos <span>Duración · notificaciones · sonido</span></summary>
                    <form id="vibe-settings">
                        <div class="vibe-duration"><label>Espera predeterminada <span><input type="number"
                                        id="vibe-default-hours" min="0" max="168" value="5" required
                                        aria-label="Horas predeterminadas"> h <input type="number"
                                        id="vibe-default-minutes" min="0" max="59" value="0" required
                                        aria-label="Minutos predeterminados"> min</span></label>
                            <p>Se aplica al próximo «Límite agotado». No cambia temporizadores que ya están corriendo.
                            </p>
                        </div><label class="vibe-check"><input type="checkbox" id="vibe-notify" checked> Avisos dentro
                            del panel</label><label class="vibe-check"><input type="checkbox" id="vibe-sound"> Sonido al
                            quedar disponible</label><label class="vibe-check"><input type="checkbox" id="vibe-browser">
                            Notificaciones del navegador</label>
                        <div class="vibe-settings-actions"><button type="button" id="vibe-permission"
                                class="vibe-button">Autorizar notificaciones del navegador</button><button type="submit"
                                class="vibe-button primary">Guardar preferencias</button></div>
                        <p id="vibe-permission-status"></p><small>Los avisos funcionan mientras haya una pestaña del
                            admin abierta y activa. No se envían con el navegador cerrado. Al volver, los contadores se
                            sincronizan.</small>
                    </form>
                </details>
                <details class="vibe-history-section vibe-preferences">
                    <summary>Actividad y estadísticas <span>Agotamientos e historial</span></summary>
                    <div class="vibe-section-title">
                        <div>
                            <h3>Ritmo de trabajo</h3>
                            <p>Agotamientos que has registrado manualmente, en tu hora local.</p>
                        </div><button type="button" id="vibe-clear-history" class="vibe-button">Limpiar
                            historial</button>
                    </div>
                    <div id="vibe-statistics" class="vibe-statistics"></div>
                    <div class="vibe-section-title">
                        <h3>Últimos movimientos</h3><select id="vibe-history-filter"
                            aria-label="Filtrar historial por cuenta">
                            <option value="">Todas las cuentas</option>
                        </select>
                    </div>
                    <ol id="vibe-history" class="vibe-history"></ol><button type="button" id="vibe-more-history"
                        class="vibe-button" hidden>Cargar más actividad</button>
                </details>
                <footer class="vibe-footer">Tus datos están vinculados a tu administrador. VibeSwitch no accede a
                    ChatGPT, no cambia sesiones y no almacena contraseñas ni tokens de esas cuentas.</footer>
            </main>
        </div>
    </div>
    <script src="js/admin-shell.js?v=2" defer></script>
</body>

</html>
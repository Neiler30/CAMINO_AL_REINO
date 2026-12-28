<?php require_once __DIR__ . '/sections.php'; ?>
<a class="admin-skip" href="#admin-workspace">Ir al contenido</a>
<button type="button" class="admin-nav-backdrop" aria-label="Cerrar menú" hidden></button>
<nav id="sidebar" class="admin-sidebar" aria-label="Administración del juego">
    <div class="admin-brand"><a href="dashboard"><img src="../imgs/mobile/icons/home-logo-v1.webp" width="75"
                height="65" alt="Camino al Reino"><span>Administración<small>Tu reino, en
                    orden</small></span></a><button type="button" class="admin-nav-close"
            aria-label="Cerrar menú">×</button></div>
    <button type="button" class="admin-search-open" data-admin-search><span aria-hidden="true">⌕</span> Ir a una sección
        <kbd>Ctrl K</kbd></button>
    <button type="button" id="admin-dark-mode" role="switch" aria-checked="false" hidden>
        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
            <path d="M20.7 14.5A9 9 0 0 1 9.5 3.3a9 9 0 1 0 11.2 11.2Z"/>
            <path d="M17 2v7m-3.5-3.5h7" stroke-linecap="round"/>
        </svg>
        Modo oscuro
        <span aria-hidden="true"></span>
    </button>
    <div class="admin-navigation">
        <?php $adminGroup = '';
    foreach ($adminSections as $key => $section): ?>
        <?php if ($adminGroup !== $section[3]):
        $adminGroup = $section[3]; ?>
        <p class="admin-nav-group"><?= admin_escape($adminGroup) ?></p><?php endif; ?>
        <a class="admin-nav-link<?= $adminPageKey === $key ? ' is-active' : '' ?>" href="<?= $key ?>"
            <?= $adminPageKey === $key ? 'aria-current="page"' : '' ?>><img
                src="../imgs/mobile/icons/<?= $section[2] ?>-v1.<?= in_array($key,['vibeswitch','discipline','sala','command-center'],true) ? 'svg' : 'webp' ?>"
                width="34" height="34" alt=""><span><?= admin_escape($section[0]) ?></span><span
                class="admin-nav-chevron" aria-hidden="true">›</span></a>
        <?php endforeach; ?>
    </div>
    <div class="admin-nav-footer"><a href="../inicio"><img src="../imgs/mobile/icons/path-v1.webp" width="30"
                height="30" alt="">Volver al juego <span aria-hidden="true">↗</span></a>
        <p>Conectado como <strong><?= admin_escape($_SESSION['username'] ?? 'Administrador') ?></strong></p>
        <?php require_once __DIR__.'/../../app/studio.php'; studio_credit('admin', '../'); ?>
    </div>
</nav>
<dialog id="admin-search-dialog" class="admin-command" aria-labelledby="admin-search-title">
    <header>
        <div><small>ACCESOS DEL REINO</small>
            <h2 id="admin-search-title">¿Qué quieres gestionar?</h2>
        </div><button type="button" data-close-search aria-label="Cerrar búsqueda">×</button>
    </header><label for="admin-command-input">Buscar sección o tarea</label><input type="search"
        id="admin-command-input" placeholder="Jugadores, crear evento, preguntas…" autocomplete="off">
    <div id="admin-command-results">
        <?php foreach ($adminSections as $key => $section): ?><a href="<?= $key ?>.php" data-command><img
                src="../imgs/mobile/icons/<?= $section[2] ?>-v1.<?= in_array($key,['vibeswitch','discipline','sala','command-center'],true) ? 'svg' : 'webp' ?>"
                alt=""><span><strong><?= admin_escape($section[0]) ?></strong><small><?= admin_escape($section[1]) ?></small></span><span
                aria-hidden="true">↗</span></a><?php endforeach; ?>
        <a href="usuarios?new=1" data-command><img src="../imgs/mobile/clans/invite-v1.webp"
                alt=""><span><strong>Crear
                    un jugador</strong><small>Registrar una nueva cuenta</small></span></a>
        <a href="crear_evento" data-command><img src="../imgs/mobile/icons/events-v1.webp"
                alt=""><span><strong>Crear un
                    evento</strong><small>Preparar una nueva actividad</small></span></a>
        <a href="preguntas#admin-import" data-command><img src="../imgs/mobile/icons/bible-v1.webp"
                alt=""><span><strong>Importar preguntas</strong><small>Cargar un archivo JSON por libro o
                    nivel</small></span></a>
    </div>
    <p id="admin-command-empty" hidden>No encontramos esa sección. Prueba con otro nombre.</p>
</dialog>

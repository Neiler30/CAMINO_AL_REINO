<?php require_once __DIR__ . '/sections.php'; ?>
<div class="admin-context-bar">
    <p><?= admin_escape($adminPageMeta[1]) ?></p>
    <div><button type="button" class="admin-context-search" data-admin-search>
        Buscar sección 
        <spanaria-hidden="true">⌕</span></button>
            <a class="admin-game-link" href="../inicio">
                Abrir juego 
            </a>
        <span aria-hidden="true">↗</span></a>
    </div>
</div>

<?php include_once __DIR__ . '/vibeswitch-widget.php'; ?>
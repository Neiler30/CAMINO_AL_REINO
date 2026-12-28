<div class="game-hud-overlay" id="gameHudSettings" aria-hidden="true" onclick="if(event.target===this) closeGameHudPanel('gameHudSettings')">
    <section class="game-hud-panel" role="dialog" aria-modal="true" aria-labelledby="gameHudSettingsTitle">
        <button class="game-hud-close" type="button" aria-label="Cerrar" onclick="closeGameHudPanel('gameHudSettings')">×</button>
        <div class="game-hud-kicker">TU EXPERIENCIA</div><h2 id="gameHudSettingsTitle">Ajustes del juego</h2>
        <div class="game-hud-setting"><span class="game-hud-setting-art"><svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M9 5v11a3.5 3.5 0 1 0 2 3V9l8-2v7a3.5 3.5 0 1 0 2 3V2z"/></svg></span><span><strong>Música</strong><small id="gameHudMusicStatus">Activada</small></span><button type="button" class="game-hud-toggle" id="gameHudMusicToggle" onclick="toggleGameHudSetting('music')" aria-label="Activar o desactivar música"><i></i></button><div class="realm-mix-row"><input type="range" min="0" max="100" data-mix="music" aria-label="Volumen de música"><output aria-hidden="true"></output></div></div>
        <div class="game-hud-setting"><span class="game-hud-setting-art"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 9h4l5-4v14l-5-4H3z" fill="currentColor"/><path d="M16 8q4 4 0 8m3-11q7 7 0 14"/></svg></span><span><strong>Efectos de sonido</strong><small id="gameHudSoundStatus">Activados</small></span><button type="button" class="game-hud-toggle" id="gameHudSoundToggle" onclick="toggleGameHudSetting('sound')" aria-label="Activar o desactivar sonidos"><i></i></button><div class="realm-mix-row"><input type="range" min="0" max="100" data-mix="sound" aria-label="Volumen de efectos"><output aria-hidden="true"></output></div></div>
        <?php include __DIR__.'/audio-mixer.php';
        if(empty($authSettingsOnly))include __DIR__.'/pulse.php'; ?>
        <?php if (empty($authSettingsOnly)): ?>
        <p class="game-hud-save-note"><i class="fas fa-cloud"></i> Tu avance se guarda automáticamente.</p>
        <?php endif ?>
        <?php include __DIR__.'/developer-credit.php'; ?>
        <a class="game-release-link" href="<?= htmlspecialchars($gameHudPrefix ?? '', ENT_QUOTES, 'UTF-8') ?>documentacion<?= empty($authSettingsOnly) ? '?desde=juego' : '' ?>#versiones">Guía y novedades del Reino <span aria-hidden="true">›</span></a>
        <?php if (empty($authSettingsOnly)): ?>
        <?php if (!empty($showInstallLink)): ?>
        <a class="game-install-link" href="descarga">Instalar Camino al Reino <span aria-hidden="true">›</span></a>
        <?php endif ?>
        <?php if ($gameHudIsAdmin): ?>
        <a class="game-admin-entry" href="<?= htmlspecialchars($gameHudPrefix, ENT_QUOTES, 'UTF-8') ?>admin/">
            <img src="<?= htmlspecialchars($gameHudPrefix, ENT_QUOTES, 'UTF-8') ?>imgs/mobile/icons/ranking-v1.webp" alt="" width="40" height="40">
            <span><strong>Panel de administración</strong><small>Gestionar el juego</small></span><span aria-hidden="true">›</span>
        </a>
        <button type="button" class="game-admin-entry" id="ranking-preview-toggle" aria-pressed="<?= !empty($_SESSION['ranking_preview'])?'true':'false' ?>" data-csrf="<?= htmlspecialchars(identity_csrf(),ENT_QUOTES,'UTF-8') ?>">
            <img src="<?= $gameHudPrefix ?>imgs/mobile/icons/ranking-v1.webp" alt="" width="40" height="40"><span><strong>Ranking de prueba</strong><small><?= !empty($_SESSION['ranking_preview'])?'Desactivar los 15 jugadores ficticios':'Activar 15 jugadores ficticios' ?></small></span><span aria-hidden="true"><?= !empty($_SESSION['ranking_preview'])?'●':'○' ?></span>
        </button>
        <p id="ranking-preview-status" role="status" hidden></p>
        <?php $storyMode=$_SESSION['story_map'][(int)$_SESSION['user_id']]??'normal'; ?>
        <section class="hud-encounters" id="hud-encounters" aria-labelledby="hud-encounters-title" data-csrf="<?= htmlspecialchars(identity_csrf(),ENT_QUOTES,'UTF-8') ?>">
            <img src="<?= $gameHudPrefix ?>imgs/mobile/stories/story-v1.webp" alt="" width="44" height="44">
            <div><strong id="hud-encounters-title">Encuentros del Camino</strong><small>Solo en tu mapa de administrador</small></div>
            <div class="hud-views" role="group" aria-label="Mostrar encuentros">
                <?php foreach(['normal'=>'Normal','all'=>'Todos','none'=>'Ninguno'] as $key=>$label): ?>
                <button type="button" data-view="<?= $key ?>" aria-pressed="<?= $storyMode===$key?'true':'false' ?>"><?= $label ?></button>
                <?php endforeach ?>
            </div>
            <small role="status"><?= ['normal'=>'Según tu progreso','all'=>'Prueba sin premios ni progreso','none'=>'Encuentros ocultos'][$storyMode] ?></small>
        </section>
        <?php endif; ?>
        <button class="game-hud-logout" type="button" onclick="gameHudLogout()"><img src="<?= $gameHudPrefix ?>imgs/hud_salir-ui.webp" alt=""> Cerrar sesión</button>
        <?php endif ?>
    </section>
</div>


<?php
$mixPrefix = htmlspecialchars($gameHudPrefix ?? '', ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="<?= $mixPrefix ?>css/audio-mixer.css?v=1">
<section class="realm-mixer" aria-label="Volumen del juego">
    <details><summary>Mezcla avanzada</summary>
    <?php foreach (['master'=>'General','ui'=>'Botones','rewards'=>'Premios','voice'=>'Voces'] as $channel=>$label): ?>
        <div class="realm-mix-row">
            <label><?= $label ?><input type="range" min="0" max="100" step="1" data-mix="<?= $channel ?>" aria-label="Volumen de <?= strtolower($label) ?>"></label>
            <output aria-hidden="true"></output>
            <button type="button" data-mix-toggle="<?= $channel ?>" aria-label="<?= $label ?> con sonido" aria-pressed="true">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 4 5 9H2v6h3l6 5z" fill="currentColor"/>
                    <path class="mix-waves" d="M15 8q4 4 0 8m3-11q7 7 0 14"/>
                    <path class="mix-off" d="m15 9 6 6m0-6-6 6"/></svg>
            </button>
        </div>
    <?php endforeach ?>
    </details>
</section>

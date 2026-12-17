<?php
// The caller has already checked the admin role. This choice only affects previews.
if (!defined('CAMPAIGN_ADMIN_PREVIEW'))
    exit;
$actors = array_column(character_catalog(), null, 'id');
$narrator = ($_GET['narrator'] ?? '') === 'peregrina' ? 'peregrina' : 'peregrino';
$previewField = '<input type="hidden" name="narrator" value="' . $narrator . '">';
?>
<nav class="cinema-narrators" aria-label="Narración de prueba">
    <?php foreach (['peregrino', 'peregrina'] as $voiceId): ?>
        <a href="?narrator=<?= $voiceId ?>" <?= $voiceId === $narrator ? 'aria-current="true"' : '' ?>><img alt="" width="34"
                height="34"
                src="../<?= admin_escape($actors[$voiceId]['assets']['portrait']) ?>"><?= admin_escape($actors[$voiceId]['name']) ?></a>
    <?php endforeach; ?>
</nav>
<p>Elige la voz para las muestras. Tu perfil y la partida se mantienen intactos.</p>
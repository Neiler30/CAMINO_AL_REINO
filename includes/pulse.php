<?php
if(!empty($_SESSION['user_id']) && isset($conn) && empty($isDemoMode) && empty($campaignPreview) && empty($_SESSION['campaign_test_user'])):
$kpBase=htmlspecialchars($gameHudPrefix??'',ENT_QUOTES,'UTF-8'); ?>
<link rel="stylesheet" href="<?= $kpBase ?>css/pulse.css?v=3">
<button type="button" class="kp-launch" data-pulse-open role="switch" aria-label="Notificaciones en este dispositivo" aria-checked="false" hidden>
<svg width="28" height="28" viewBox="0 0 32 32" aria-hidden="true"><path fill="#ffce55" stroke="#794018" stroke-width="1.4" d="M13 6a3 3 0 1 1 6 0q7 2 7 12l3 6H3l3-6Q6 8 13 6M12 26a4 4 0 0 0 8 0Z"/><path d="M10 15q0-4 4-6" fill="none" stroke="white" stroke-width="2" stroke-linecap="round"/></svg>
<span>Notificaciones<small aria-live="polite">Desactivadas</small></span><i aria-hidden="true"></i></button>
<script defer src="<?= $kpBase ?>js/pulse.js?v=5" data-csrf="<?= htmlspecialchars($_SESSION['auth_csrf']??'',ENT_QUOTES,'UTF-8') ?>"></script>
<?php endif ?>

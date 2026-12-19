<?php
// $dispatches is keyed by publication. Public previews never receive a session token.
$preview = empty($dispatchCsrf);
$dispatchEscape = static fn(string $value) => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<?php if (!$preview && !empty($manualNotices)):
    require_once __DIR__.'/modal-card.php';
    foreach ($manualNotices as $notice): ?>
<dialog class="dispatch manual-notice" data-kind="manual" data-pending="<?= (int)$notice['id'] ?>"
    data-token="<?= $dispatchEscape($dispatchCsrf) ?>" aria-label="<?= $dispatchEscape($notice['titulo']) ?>">
    <?php modal_card($notice); ?>
</dialog>
<?php endforeach; endif ?>
<?php foreach ($dispatches as $id => $news):
    $openGuide = ($news['destination'] ?? '') === 'guide';
    $fragment = $openGuide ? '#guia' : '#publicacion-'.(int)$news['id'];
    $detail = $preview ? (isset($dispatchBase) ? $dispatchBase.'documentacion' : '') : 'documentacion?desde=juego'; ?>
<dialog class="dispatch" id="aviso-<?= $id ?>" aria-labelledby="aviso-titulo-<?= $id ?>"
    <?= $preview ? '' : 'data-pending="'.$id.'" data-token="'.$dispatchEscape($dispatchCsrf).'"' ?>>
    <div class="dispatch-cover">
        <img loading="lazy" src="<?= $dispatchEscape($news['image']) ?>" alt="">
        <button class="dispatch-x" type="button" aria-label="Cerrar novedades" data-close>×</button>
        <span><?= $dispatchEscape(CAR_RELEASE_TYPES[$news['type']]) ?></span>
    </div>
    <div class="dispatch-body">
        <h2 id="aviso-titulo-<?= $id ?>"><?= $dispatchEscape($news['title']) ?></h2>
        <p><?= $dispatchEscape($news['summary']) ?></p>
        <?php if ($news['changes']): ?>
        <ul><?php foreach ($news['changes'] as $change): ?><li><?= $dispatchEscape($change) ?></li><?php endforeach ?></ul>
        <?php endif ?>
        <small>Camino al Reino · v<?= $news['version'] ?> · <?= car_revision($news['revision']) ?></small>
        <a class="dispatch-accept<?= $openGuide ? ' dispatch-guide' : '' ?>"
           href="<?= $dispatchEscape($detail.$fragment) ?>">Ver detalle</a>
    </div>
</dialog>
<?php endforeach ?>
<script src="<?= $dispatchEscape($dispatchBase ?? '') ?>js/release-dialog.js?v=3" defer></script>

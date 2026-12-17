<?php
$windows=notice_rows($conn,$releases);
$now=time();
$totalLive=count(array_filter($windows,static fn($w)=>$w['enabled'] && $w['ends_at']>$now));
$flash=$_SESSION['notice_flash']??null;
unset($_SESSION['notice_flash']);
$esc=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
?>
<section class="news-board" id="publicaciones" aria-label="Avisos de versiones">
<?php if($flash): ?><div class="news-flash" role="status"><?= $esc($flash) ?></div><?php endif ?>
<header class="news-hero">
    <div><small>INICIO DEL JUEGO · <?= $totalLive ?> DE <?= count($releases) ?> ACTIVOS</small>
    <h2>Avisos de versiones</h2>
    <p>Los avisos activos aparecen en cada entrada al juego. Al cerrarlos se ocultan durante esa visita.</p></div>
    <details><summary>Gestionar todos</summary>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="release_window">
            <?php foreach ($windows as $n=>$w): ?><input type="hidden" name="versions[<?= $n ?>]" value="<?= (int)$w['revision'] ?>"><?php endforeach ?>
            <p>Activa también los pausados y vencidos. Mantiene los plazos más largos.</p>
            <button name="operation" value="all">Activar todos por 4 días</button>
        </form>
    </details>
</header>
<div class="news-tools"><span>Hora de Colombia · UTC−5</span><a href="#manuales">Avisos manuales ↓</a></div>
<div class="news-grid">
<?php foreach(array_reverse($releases,true) as $n=>$entry):
    $w=$windows[$n]; $end=(int)$w['ends_at'];
    $live=$w['enabled'] && $end>$now;
    $status=$live?'Activo':(!$end?'Histórico':($end<=$now?'Vencido':'Pausado'));
    $until=notice_time($end);
?>
<article id="version-<?= $n ?>" class="news-card">
    <div class="news-image"><img src="../<?= $esc($entry['image']) ?>" alt="" loading="lazy">
        <span class="<?= $live?'live':'' ?>"><?= $status ?></span>
    </div>
    <div class="news-copy">
        <small>#<?= $n ?> · VERSIÓN <?= $esc($entry['version']) ?></small>
        <h3><?= $esc($entry['title']) ?></h3>
        <p><?= $esc($entry['summary']) ?></p>
        <div class="news-facts">
            <strong><?= $end?'Hasta el '.$until->format('d/m/Y · H:i'):'Sin fecha de cierre' ?></strong>
            <span><?= (int)$w['closed'] ?> <?= $w['closed']==1?'cuenta que lo cerró':'cuentas que lo cerraron' ?> · <?= (int)$w['recipients'] ?> envíos a la campana</span>
        </div>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="release_window">
            <input type="hidden" name="release_id" value="<?= $n ?>">
            <input type="hidden" name="revision" value="<?= (int)$w['revision'] ?>">
            <div class="news-actions">
                <button type="button" data-preview-release="<?= $n ?>">Vista previa</button>
                <button name="operation" value="<?= $live?'pause':'resume' ?>"><?= $live?'Pausar':($end>$now?'Reactivar':'Activar 4 días') ?></button>
            </div>
            <details><summary>Cambiar vigencia</summary>
                <label>Activo hasta
                    <input type="datetime-local" name="until" value="<?= notice_time($end>$now?$end:$now+RELEASE_WINDOW_SECONDS)->format('Y-m-d\TH:i') ?>">
                </label>
                <div class="news-actions">
                    <button name="operation" value="extend" formnovalidate>+4 días</button>
                    <button name="operation" value="schedule">Guardar y activar</button>
                </div>
            </details>
        </form>
    </div>
</article>
<?php endforeach ?>
</div>
</section>
<?php
$dispatches=$releases;
foreach ($dispatches as &$item) $item['image']='../'.$item['image'];
unset($item);
$dispatchBase='../';
require __DIR__.'/../../includes/release-dialog.php';
?>


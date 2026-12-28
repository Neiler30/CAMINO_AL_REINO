<?php
declare(strict_types=1);

const CAR_STUDIO = 'DEKLAN STUDIO';
const CAR_STUDIO_LOGO = 'imgs/mobile/studio/deklan-studio.svg';
const CAR_STUDIO_TAGLINE = 'Software Development · Technology · Digital Experiences';

function studio_credit(string $surface, string $prefix = ''): void
{
    static $styled = false;
    $prefix = htmlspecialchars($prefix, ENT_QUOTES, 'UTF-8');
    $full = in_array($surface, ['settings', 'public'], true);
    if ($full) require_once __DIR__.'/release.php';
    if (!$styled) {
        $styled = true;
        echo '<link rel="stylesheet" href="'.$prefix.'css/studio.css">';
    }
    ?>
    <div class="studio-credit studio-<?= htmlspecialchars($surface, ENT_QUOTES, 'UTF-8') ?>">
        <span class="studio-label">Desarrollado por</span>
        <img width="132" height="42" src="<?= $prefix.CAR_STUDIO_LOGO.($surface === 'settings' ? '' : '#inverse') ?>" alt="<?= CAR_STUDIO ?>">
        <?php if ($surface === 'public'): ?>
            <span class="studio-tagline" lang="en"><?= CAR_STUDIO_TAGLINE ?></span>
        <?php endif ?>
        <?php if ($full): ?>
            <span>Neyller Castro · 2026</span>
            <span>Versión <?= CAR_VERSION ?> · <?= CAR_RELEASE_LABEL ?></span>
        <?php endif ?>
    </div>
    <?php
}

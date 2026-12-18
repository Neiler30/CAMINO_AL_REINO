<?php
require_once __DIR__ . '/../../php/includes/content_progress.php';
$cp = $cardReport ?? content_report($conn);
$fmt = fn($v) => number_format($v, 0, ',', '.');
?>
<section class="cp cp-hero" aria-label="Progreso de contenido bíblico">
  <?php if (isset($cp['stale'])): ?>
    <p class="cp-caution" role="alert"><?= admin_escape($cp['stale']) ?></p><?php endif; ?>
  <div class="cp-campaign-overview">
    <img src="../imgs/mobile/icons/bible-v1.webp" width="76" height="80" alt="">
    <div><small>CAMPAÑA PRINCIPAL</small>
      <h2>Progreso de contenido bíblico</h2>
      <?php if (isset($cp['totals'])):
        $t = $cp['totals']; ?>
        <span><?= $t['next'] ? admin_escape($t['stage'] ?? 'Próximo libro') . ' · ' . admin_escape($t['next']) : 'Producción cubierta' ?></span>
      </div>
      <strong><?= number_format($t['percent'], 2, ',', '.') ?> %</strong>
      <progress aria-label="Preguntas válidas" max="<?= $t['capacity'] ?>" value="<?= $t['valid'] ?>"></progress>
    </div>
    <div class="cp-figures">
      <?php foreach ([['Libros', $t['done'], $t['bookCount'], 'bible-v1.webp'], ['Niveles', $t['complete'], $t['levelCount'], 'path-v1.webp'], ['Preguntas válidas', $t['valid'], $t['capacity'], 'ranking-v1.webp'], ['Desafíos de Sabiduría', $t['special'], $t['planned'], 'wisdom-bolt-v1.svg']] as [$label, $n, $max, $icon]): ?>
        <div><img src="../imgs/mobile/icons/<?= $icon ?>" width="34" height="36"
            alt=""><span><?= $label ?></span><strong><?= $fmt($n) ?> <small>/
              <?= $fmt($max) ?></small></strong><small><?= $fmt($icon === 'wisdom-bolt-v1.svg' ? $t['missing'] : $max - $n) ?>
            pendientes</small></div>
      <?php endforeach; ?>
    </div>
    <footer><span>Último cambio observado · <?= gmdate('d/m/Y H:i', $t['updated'] - 5 * 3600) ?> Bogotá</span>
    <?php else: ?></div>
      </div>
      <footer><?php endif; ?>
      <?php if ($adminPageKey === 'dashboard'): ?><a href="content-progress">Explorar el contenido →</a>
      <?php else: ?><a href="preguntas#admin-import">Importar preguntas ↗</a><?php endif; ?>
    </footer>
</section>
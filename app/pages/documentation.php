<?php
declare(strict_types=1);
require_once __DIR__.'/../release.php';
require_once dirname(__DIR__, 2).'/php/includes/characters.php';
$page = 'documentation';
$guide = require __DIR__.'/../guide.php';
$campaign = json_decode(file_get_contents(dirname(__DIR__,2).'/data/public-campaign.json'),true,512,JSON_THROW_ON_ERROR);
$characters = count(array_filter(character_catalog(), static fn($c) => !empty($c['published']) && character_ready($c)));
$escape = static fn(string $s) => htmlspecialchars($s, ENT_QUOTES,'UTF-8');
$fmt = static fn(int $n) => number_format($n,0,',','.');
$current = car_current_release();
$history = car_releases();
$byArea = [];
foreach ($history as $entry) {
    foreach ($entry['components'] as $area) $byArea[$area] = $entry;
}
require dirname(__DIR__, 2).'/includes/public-page.php';
?>
<main class="manual">
  <div class="manual-banner">
    <div class="manual-heading">
      <span>Camino al Reino · v<?= CAR_VERSION ?></span>
      <h1>Guía del Reino</h1>
      <p>Cómo jugar, hasta dónde llega la aventura y qué hay de nuevo.</p>
    </div>
  </div>
  <nav class="manual-tabs" aria-label="Secciones de la guía">
    <a href="#guia" aria-current="location">Cómo jugar</a>
    <a href="#campana">Campaña</a>
    <a href="#versiones">Versiones</a>
  </nav>
  <section id="guia" class="manual-section">
    <h2>Manual del jugador</h2>
    <label class="manual-search" hidden>
      <img src="imgs/mobile/icons/bible-v1.webp" width="37" height="37" alt="">
      <input type="search" aria-label="Buscar en la guía" placeholder="Busca un tema, como llaves o XP">
    </label>
    <p id="manual-results" role="status"></p>
    <div class="manual-groups">
      <?php foreach ($guide as [$group,$icon,$topics]): ?>
        <article>
          <h3><img src="imgs/mobile/<?= $icon ?>.webp" alt=""><?= $escape($group) ?></h3>
          <?php foreach ($topics as $question => $answer): ?>
            <details><summary><?= $escape($question) ?></summary><p><?= $escape($answer) ?></p></details>
          <?php endforeach ?>
        </article>
      <?php endforeach ?>
    </div>
    <?php if (($_GET['desde'] ?? '') !== 'juego'): ?>
      <a class="guide-link" href="descarga">Ver instrucciones de instalación ›</a>
    <?php endif ?>
  </section>
  <section id="campana" class="manual-section">
    <span class="manual-kicker">Contenido · <?= car_revision($current['revision']) ?></span>
    <h2>Hasta dónde llega el Camino</h2>
    <p>La campaña sigue en desarrollo. Cada libro tendrá <?= $campaign['perBook'] ?> niveles de <?= $campaign['slots'] ?> preguntas. Estos son los tramos que ya puedes jugar en orden.</p>
    <div class="manual-counts">
      <?php foreach (['Preguntas'=>$campaign['questions'],'Niveles'=>$campaign['levels'],'Desafíos'=>$campaign['challenges'],'Personajes'=>$characters] as $label=>$value): ?>
      <div><strong><?= $fmt($value) ?></strong><?= $label ?></div>
      <?php endforeach ?>
    </div>
    <div class="manual-books">
      <?php foreach ($campaign['books'] as $index=>$book):
          $start = $index * $campaign['perBook'] + 1;
          $count = (int)$book['levels']; ?>
      <article>
        <img loading="lazy" src="imgs/mobile/icons/bible-v1.webp" alt="">
        <div><h3><?= $escape($book['name']) ?></h3>
          <span>Niveles <?= $start ?>–<?= $start+$count-1 ?> · <?= $count*$campaign['slots'] ?> preguntas</span>
        </div>
        <b><?= $count === $campaign['perBook'] ? 'Completo' : $count.' de '.$campaign['perBook'] ?></b>
      </article>
      <?php endforeach ?>
    </div>
    <p>La meta es cubrir los <?= $campaign['bookCount'] ?> libros de la Biblia con <?= $fmt($campaign['capacity']) ?> preguntas. Las cifras corresponden a contenido disponible para jugar. Tu avance personal puede ser distinto.</p>
  </section>
  <section id="versiones" class="manual-section">
    <span class="manual-kicker">Historial de publicaciones</span>
    <h2>Versiones y novedades</h2>
    <p>Juego <strong>v<?= CAR_VERSION ?></strong> · Contenido bíblico <strong><?= car_revision($current['revision']) ?></strong></p>
    <details class="manual-fold">
      <summary>¿Cómo se numeran los cambios?</summary>
      <p>El último número de la versión cambia con una corrección. El del medio cambia al añadir funciones y el primero al iniciar una nueva etapa del juego. Las preguntas de Sala y de la campaña comparten una revisión editorial. En «Última versión por sección» puedes ver cuál cambió. Por ejemplo, una tanda de preguntas puede pasar de R001 a R002 y mantener la misma versión del juego.</p>
      <p>Cada publicación tiene un número de aviso propio. Una sola actualización puede reunir mejoras del juego y preguntas nuevas.</p>
    </details>
    <details class="manual-fold" id="componentes">
      <summary>Última versión por sección</summary>
      <p>Estas son las últimas publicaciones que modificaron cada sección. La revisión R identifica el contenido bíblico.</p>
      <dl>
        <?php foreach (CAR_COMPONENTS as $key=>$name): $updated = $byArea[$key] ?? null; ?>
        <div><dt><?= $escape($name) ?></dt><dd><?php if ($updated): ?>
          <a href="#publicacion-<?= $updated['id'] ?>"><?= $key==='campaign' ? car_revision($updated['revision']) : 'v'.$updated['version'] ?> · #<?= $updated['id'] ?></a>
          <?php else: ?>En preparación<?php endif ?></dd></div>
        <?php endforeach ?>
      </dl>
    </details>
    <?php $dispatches = array_reverse($history, true); foreach ($dispatches as $id=>$news): ?>
      <article class="manual-news" id="publicacion-<?= $id ?>">
        <img src="<?= $escape($news['image']) ?>" loading="lazy" alt="">
        <div>
          <span class="manual-kicker">#<?= $id ?> · v<?= $news['version'] ?> · <?= car_revision($news['revision']) ?><?= !empty($news['date']) ? ' · '.$escape(date('d/m/Y',strtotime($news['date']))) : '' ?></span>
          <h3><?= $escape($news['title']) ?></h3>
          <strong><?= $escape(CAR_RELEASE_TYPES[$news['type']]) ?></strong>
          <p><?= $escape($news['summary']) ?></p>
          <ul><?php foreach ($news['changes'] as $point): ?><li><?= $escape($point) ?></li><?php endforeach ?></ul>
          <?php if ($id === 1): ?>
            <details>
              <summary>Desarrollo de la versión 1.0.0</summary>
              <p>El trabajo anterior al lanzamiento se reúne en esta primera versión jugable. Incluye la preparación y los ajustes iniciales de la aplicación instalada.</p>
              <ul>
                <li>Diseño para móviles, registro, sesión guardada y perfil con el personaje equipado.</li>
                <li>Mapa de los dos testamentos, ruta dorada, libros numerados, transiciones y tutorial con las voces de Peregrino y Peregrina.</li>
                <li>Preguntas del Pentateuco y primera mitad de Josué, justificaciones, encuentros, ayudas y resultados con estrellas.</li>
                <li>Partidas en sala, solicitudes de amistad, clanes, eventos, avisos y clasificaciones por puntos.</li>
                <li>Pase del Reino, recompensas diarias, logros, vitrina, tesoros, llaves y forja.</li>
                <li>Administración del juego, seguimiento de la campaña y biblioteca de arte y sonido.</li>
                <li>Instalación como aplicación, enlaces simplificados y ajustes de espacio para los botones de Inicio y el código de Sala.</li>
              </ul>
            </details>
          <?php endif ?>
          <button type="button" class="btn gold" data-preview-release="<?= $id ?>">Ver aviso del Reino</button>
        </div>
      </article>
    <?php endforeach ?>
    <a class="guide-link" href="#guia">↑ Volver a la guía</a>
  </section>
</main>
<?php
require dirname(__DIR__, 2).'/includes/release-dialog.php';
require dirname(__DIR__, 2).'/includes/public-footer.php';
?>

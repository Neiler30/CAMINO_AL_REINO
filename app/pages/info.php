<?php
require_once __DIR__.'/../release.php';
require_once dirname(__DIR__, 2).'/php/includes/characters.php';
$page = 'info';
$campaign = json_decode(file_get_contents(dirname(__DIR__, 2).'/data/public-campaign.json'), true, 512, JSON_THROW_ON_ERROR);
$genesis = json_decode(file_get_contents(dirname(__DIR__, 2).'/php/api/questions/antiguo/genesis.json'), true);
$demo = $genesis['levels'][1]['questions'][4] ?? null;
$published = array_filter(character_catalog(), static fn($c) => !empty($c['published']) && character_ready($c));
$guides = array_filter($published, static fn($c) => !empty($c['initial']));
$challenge = null;
foreach ($genesis['levels'][10]['questions'] ?? [] as $item) {
    if (!empty($item['is_wisdom_challenge'])) { $challenge = $item; break; }
}
$fmt = static fn(int $n) => number_format($n, 0, ',', '.');
$escape = static fn(string $s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
$books = $campaign['books'];
$last = $books ? $books[array_key_last($books)] : null;
$percent = 100 * $campaign['questions'] / $campaign['capacity'];
require dirname(__DIR__, 2).'/includes/public-page.php';
?>
<main id="propuesta">
  <section class="hero">
    <div class="wrap">
      <div class="pitch">
        <div class="stars" aria-hidden="true"><?php for ($i=0; $i<3; $i++): ?><img src="imgs/mobile/victory/star-v1.webp" alt=""><?php endfor ?></div>
        <h1>Explora la Biblia<br><em>jugando</em></h1>
        <p>Camino al Reino es una aventura de preguntas bíblicas. Recorre el mapa desde Génesis, conoce a sus protagonistas y descubre por qué importa cada detalle del relato.</p>
        <div class="actions">
          <a class="btn gold install-link" href="descarga"><svg aria-hidden="true"><use href="#download"/></svg>Instalar el juego</a>
          <?php if ($demo): ?><a class="btn blue" href="#prueba">Probar una pregunta</a><?php endif ?>
        </div>
      </div>
    </div>
  </section>
  <section class="release wrap" aria-labelledby="release-title">
    <div class="release-label">
      <h2 id="release-title">Versión <?= CAR_VERSION ?></h2>
      <strong><?= CAR_RELEASE_LABEL ?></strong>
    </div>
    <nav class="figures" aria-label="Contenido disponible en la versión actual">
      <?php foreach ([
        ['prueba', 'bible', $campaign['questions'], 'Preguntas'],
        ['avance', 'path', $campaign['levels'], 'Niveles jugables'],
        ['personajes', 'profile', count($published), 'Personajes'],
      ] as [$target, $icon, $value, $label]): ?>
      <a href="#<?= $target ?>" aria-label="<?= $fmt($value).' '.$label ?>">
        <img src="imgs/mobile/icons/<?= $icon ?>-v1.webp" alt="">
        <span><b data-count="<?= $value ?>"><?= $fmt($value) ?></b><?= $label ?></span>
      </a>
      <?php endforeach ?>
    </nav>
    <p>La versión 1.0.0 marcó el primer lanzamiento jugable. El juego sigue en desarrollo y la campaña crecerá hasta cubrir los <?= $campaign['bookCount'] ?> libros de la Biblia.</p>
    <a class="guide-link" href="documentacion">Guía del juego e historial de versiones ›</a>
  </section>
  <section class="how wrap" id="recorrido">
    <h2>Cómo se juega</h2>
    <p class="intro">Si estás empezando a leer la Biblia, el mapa te ayuda a seguir la historia en orden. Si ya la estudias, las preguntas te invitan a comparar pasajes y defender tu respuesta con pistas del texto.</p>
    <p class="intro">Puedes jugar por tu cuenta, repasar en familia o llevar un reto a tu grupo de jóvenes. Elige una forma de empezar y descubre qué hacer con lo que ganas.</p>
    <div class="modes">
      <article>
        <div class="mode-art"><img src="imgs/mobile/adventure-v2.webp" alt=""></div>
        <h3>Aventura</h3>
        <p>Responde <?= $campaign['slots'] ?> preguntas por nivel y consigue hasta tres estrellas. A medida que avanzas, el sendero se vuelve dorado. Puedes repetir cada nivel para mejorar.</p>
      </article>
      <article>
        <div class="mode-art"><img src="imgs/mobile/room-v2.webp" alt=""></div>
        <h3>Sala</h3>
        <p>Crea una sala y comparte el código con tu grupo. Al terminar la partida, vuelvan al texto juntos. ¿Qué pista les ayudó a elegir la respuesta?</p>
      </article>
      <article>
        <div class="mode-art"><img src="imgs/mobile/vault/chest4.webp" alt=""></div>
        <h3>Tesoros</h3>
        <p>Usa la sabiduría que ganas al jugar para forjar llaves. Abre cofres y consigue ayudas para tus próximos desafíos.</p>
      </article>
    </div>
  </section>
  <section class="demo" id="prueba">
    <div class="wrap">
      <div class="guide">
        <img src="imgs/mobile/victory/peregrino-3-still-v1.webp" loading="lazy" alt="">
        <h2>¿Qué te van a preguntar?</h2>
        <p>Hay preguntas sobre el orden de los acontecimientos, las costumbres de la época y la intención de los autores. A veces, la clave es una frase que se repite varias veces.</p>
        <p><b>Cada respuesta tiene una justificación.</b> Tanto si aciertas como si fallas, verás cuál era la opción correcta y qué parte del relato explica por qué.</p>
      </div>
      <?php if ($demo): ?>
      <div class="paper quiz">
        <p class="practice-note">Prueba una pregunta del nivel 1</p>
        <strong class="topic">Génesis · <?= $escape($genesis['levels'][1]['topic']) ?></strong>
        <h3><?= $escape($demo['pregunta']) ?></h3>
        <?php foreach ($demo['opciones'] as $n => $option): ?>
        <button type="button" data-answer="<?= $option === $demo['respuesta_correcta'] ? 'yes' : 'no' ?>"><b><?= chr(65+$n) ?></b><?= $escape($option) ?></button>
        <?php endforeach ?>
        <div id="result" role="status" hidden><strong></strong><h4>¿Por qué?</h4><p><?= $escape($demo['justificacion']) ?></p></div>
      </div>
      <?php endif ?>
    </div>
  </section>
  <section class="wisdom wrap" aria-labelledby="wisdom-title">
    <div class="wisdom-intro">
      <img loading="lazy" src="imgs/mobile/icons/wisdom-bolt-v1.svg" alt="">
      <h2 id="wisdom-title">Desafíos de Sabiduría</h2>
      <p>Cuando veas un rayo en el mapa, ese nivel incluye una pregunta de análisis. Forma parte de las <?= $campaign['slots'] ?> preguntas habituales. El reto está en conectar pistas que pueden aparecer en capítulos o incluso en libros distintos.</p>
      <p>En Génesis los encontrarás en los niveles 10, 20 y 30. Cada acierto en un desafío cuenta para tu racha de sabiduría.</p>
    </div>
    <?php if ($challenge): ?>
    <article class="paper example">
      <span class="topic">Génesis · Nivel 10</span>
      <h3><?= $escape($challenge['pregunta']) ?></h3>
      <p>Antes de descubrir la respuesta, piensa en quién reunió a la familia y quién hizo el llamado.</p>
      <details>
        <summary>Ver la respuesta y su justificación</summary>
        <strong><?= $escape($challenge['respuesta_correcta']) ?></strong>
        <p><?= $escape($challenge['justificacion']) ?></p>
      </details>
    </article>
    <?php endif ?>
  </section>
  <section class="companions" id="personajes">
    <div class="wrap">
      <div class="duo">
        <?php foreach ($guides as $guide): ?>
        <figure>
          <img src="<?= $escape($guide['assets']['still']) ?>" width="320" height="440" loading="lazy" alt="">
          <figcaption><?= $escape($guide['name']) ?></figcaption>
        </figure>
        <?php endforeach ?>
      </div>
      <div>
        <h2>Tus primeros compañeros</h2>
        <p>Al comenzar tu aventura, <b>Peregrino o Peregrina</b> te da la bienvenida y te enseña a recorrer el mapa. Tu guía también te ayuda a descubrir encuentros con personajes de la historia bíblica.</p>
        <p>La colección actual reúne <b><?= count($published) ?> personajes</b>. Puedes conocer sus historias y consultar en el perfil qué necesitas para conseguir cada uno. Algunos dependen de libros que todavía estamos preparando.</p>
      </div>
    </div>
  </section>
  <section class="growth wrap" aria-labelledby="growth-title">
    <h2 id="growth-title">Lo que ganas al avanzar</h2>
    <p class="intro">Las estrellas muestran cómo te fue en cada nivel. Además, tu partida aporta tres recursos que cumplen funciones distintas.</p>
    <div>
      <article><img loading="lazy" src="imgs/mobile/icons/ranking-v1.webp" alt=""><h3>Puntos</h3><p>Determinan tu rango y tu posición en el Salón de la Fama. Puedes seguir tu progreso y compararlo con el de otros jugadores.</p></article>
      <article><img loading="lazy" src="imgs/mobile/victory/star-v1.webp" alt=""><h3>Experiencia</h3><p>La XP se acumula en el pase. Al alcanzar cada meta puedes consultar el premio, ver para qué sirve y reclamarlo.</p></article>
      <article><img loading="lazy" src="imgs/mobile/achievements/wisdom-v1.webp" alt=""><h3>Sabiduría</h3><p>En la forja puedes convertirla en llaves. Cada tipo de cofre muestra los premios posibles y la probabilidad de conseguirlos.</p></article>
    </div>
  </section>
  <section class="campaign" id="avance">
    <div class="wrap">
      <div class="progress-copy">
        <img src="imgs/mobile/icons/path-v1.webp" alt="" loading="lazy">
        <h2>¿Hasta dónde llega el Camino?</h2>
        <?php if ($last): ?>
        <p>Ya puedes jugar <b><?= $fmt($campaign['levels']) ?> niveles con <?= $fmt($campaign['questions']) ?> preguntas</b>, desde Génesis hasta el nivel <?= $last['levels'] ?> de <?= $escape($last['name']) ?>.</p>
        <?php if ($campaign['levels'] >= 5 * $campaign['perBook']): ?>
        <p>El Pentateuco está completo. Sigue la historia desde la creación y la salida de Egipto hasta los últimos discursos de Moisés.</p>
        <?php endif ?>
        <?php endif ?>
        <div class="challenge"><img loading="lazy" src="imgs/mobile/icons/wisdom-bolt-v1.svg" alt=""><p><b><?= $campaign['challenges'] ?> desafíos de sabiduría activos</b>Están incluidos en las <?= $fmt($campaign['questions']) ?> preguntas publicadas.</p></div>
      </div>
      <div class="paper books">
        <h3>Libros disponibles</h3>
        <ul>
          <?php foreach ($books as $book): ?>
          <li>
            <img src="imgs/mobile/world/level-book-v1.svg" alt="" loading="lazy">
            <span><?= $escape($book['name']) ?></span>
            <progress value="<?= $book['levels'] ?>" max="<?= $campaign['perBook'] ?>" aria-label="Niveles de <?= $escape($book['name']) ?>"></progress>
            <b><?= $book['levels'] ?> / <?= $campaign['perBook'] ?></b>
          </li>
          <?php endforeach ?>
        </ul>
        <div class="total">
          <strong>Desarrollo de la campaña</strong><b><?= number_format($percent, 2, ',', '.') ?> %</b>
          <progress value="<?= $campaign['questions'] ?>" max="<?= $campaign['capacity'] ?>" aria-label="Preguntas publicadas"></progress>
          <p>Ya publicamos <?= $fmt($campaign['questions']) ?> de las <?= $fmt($campaign['capacity']) ?> preguntas previstas. La meta es completar <?= $campaign['perBook'] ?> niveles por libro, desde Génesis hasta Apocalipsis.</p>
        </div>
      </div>
    </div>
    <a class="btn gold install-link" href="descarga"><svg aria-hidden="true"><use href="#download"/></svg>Instalar Camino al Reino</a>
  </section>
</main>
<?php include dirname(__DIR__, 2).'/includes/public-footer.php'; ?>

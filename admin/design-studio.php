<?php
session_start();require __DIR__.'/../php/includes/db.php';require __DIR__.'/../php/includes/auth.php';auth_require_admin($conn,'../index.php');
require_once __DIR__.'/../php/includes/characters.php';
require_once __DIR__.'/../php/includes/ranks.php';
require_once __DIR__.'/../php/includes/achievements.php';
require_once __DIR__.'/../php/includes/discipline.php';
require_once __DIR__.'/../php/includes/release_notifications.php';
$cast=character_catalog();
$assets=[];$root=realpath(__DIR__.'/../imgs/mobile');foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS)) as $file){if(!in_array(strtolower($file->getExtension()),['webp','png','jpg','svg']))continue;$path='imgs/mobile/'.str_replace('\\','/',substr($file->getPathname(),strlen($root)+1));$size=@getimagesize($file->getPathname());$assets[]=['path'=>$path,'name'=>$file->getBasename(),'category'=>explode('/',substr($path,12))[0],'format'=>$file->getExtension(),'width'=>$size[0]??0,'height'=>$size[1]??0,'bytes'=>$file->getSize()];}
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="../css/reward-show.css?v=9">
    <title>Estudio de diseño · Camino al Reino</title>
    <?php require __DIR__.'/includes/theme.php'; ?>
    <link rel="stylesheet" href="../css/game-dialog.css?v=1">
    <link rel="stylesheet" href="../css/discipline.css?v=2">
    <link rel="stylesheet" href="../css/character-select.css?v=6"><link rel="stylesheet" href="../css/companions.css?v=2">
    <link rel="stylesheet" href="css/design-studio.css?v=1">
    <link rel="stylesheet" href="css/player-center.css?v=1">
    <link rel="stylesheet" href="css/clan-center.css?v=1"><link rel="stylesheet" href="css/event-center.css?v=1">
    <link rel="stylesheet" href="../css/rewards-v3.css?v=1">
    <link rel="stylesheet" href="../css/daily-word.css?v=1">
    <script src="../js/daily-word.js?v=1" defer></script>
</head>

<body class="admin-app">
    <div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
            <nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-controls="sidebar"
                    aria-expanded="false" aria-label="Abrir menú">☰</button>
                <h1 class="page-title">Estudio del Reino</h1>
            </nav><?php include __DIR__.'/includes/toolbar.php';?><main id="admin-workspace" class="studio">
                <header class="studio-intro"><img src="../imgs/mobile/icons/home-logo-v1.webp" width="120"
                        alt="Camino al Reino">
                    <div><small>BIBLIOTECA OFICIAL · V1</small>
                        <h1>Game UI Kit</h1>
                        <p>Una aventura bíblica. Un mismo lenguaje visual.</p><a href="characters">Gestionar la
                            colección →</a>
                        <a href="#publicaciones">Novedades y estado de envío →</a>
                        <a href="command-center#produccion">DEKLAN STUDIO · Investigación bíblica simulada →</a>
                        <a href="api-platform">DEKLAN STUDIO · Explorador OpenAPI →</a>
                    </div>
                </header>
                <nav class="studio-tabs"><a href="#principles">Dirección artística</a><a
                        href="#players">Jugadores</a><a href="#clans">Clanes</a><a href="#events">Eventos</a><a href="#economy">Economía</a><a href="#components">Componentes</a><a href="apariencia">Taller de apariencia</a><a href="#reward-studio">Premios en vivo</a><a href="#animation">Personajes en vivo</a><a
                        href="#cinema">Voces y cinemáticas</a><a href="#studio-stories">Encuentros V2</a><a href="#wisdom">Sabiduría</a><a
                        href="#production">Contenido bíblico</a><a href="#assets">Assets</a><a
                        href="#patterns">Pantallas</a></nav>
                <section id="publicaciones" class="pc">
                    <?php
                    $publication = car_current_release();
                    $delivery = release_delivery_enabled();
                    $status = $delivery ? 'Pendiente de la primera visita al juego.' : 'Envíos desactivados en este entorno.';
                    if (!$publication['id']) $status = 'Revisa el archivo de versiones.';
                    elseif ($publication['id'] === 1) $status = 'Historial del lanzamiento. Sin envíos retroactivos.';
                    elseif ($delivery) {
                        try {
                            $receipt = $conn->prepare('SELECT recipients, (SELECT COUNT(*) FROM game_release_seen WHERE release_id=?) AS seen FROM game_release_log WHERE release_id=?');
                            $receipt->execute([$publication['modal_id'] ?? $publication['id'], $publication['id']]);
                            if ($row = $receipt->get_result()->fetch_assoc()) {
                                $status = (int)$row['recipients'].' notificaciones enviadas · '.(int)$row['seen'].' avisos cerrados.';
                            }
                        } catch (mysqli_sql_exception $e) {
                            if ($e->getCode() !== 1146) $status = 'No se pudo consultar la entrega.';
                        }
                    }
                    ?>
                    <div class="pc-banner">
                        <img src="../imgs/mobile/icons/bible-v1.webp" alt="">
                        <div><small>PUBLICACIÓN #<?= $publication['id'] ?> · v<?= CAR_VERSION ?> · <?= car_revision($publication['revision']) ?></small>
                            <h2>Avisos del Reino</h2>
                            <p><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></p></div>
                        <a class="pc-btn gold" href="../documentacion#publicacion-<?= $publication['id'] ?>">Vista previa</a>
                        <a class="pc-btn" href="modales">Plantillas de avisos</a>
                    </div>
                </section>
                <section id="principles">
                    <h2>El lenguaje del Reino</h2>
                    <p>En el menú lateral, prueba <strong>Modo oscuro</strong> debajo del buscador.
                        Cambia el tema del panel y vuelve a abrir esta página para comprobar la preferencia.
                        Las muestras de color y las vistas del juego conservan su paleta.</p>
                    <p>Cartoon animado, juvenil y familiar. Cabezas expresivas, siluetas claras y volúmenes redondeados.
                        Luz cálida desde arriba a la izquierda, contornos marrones y sombras cortas. El personaje y la
                        aventura mandan; sin realismo, destellos excesivos ni decoración que compita con la acción.</p>
                    <div class="studio-palette">
                        <?php foreach(['Océano'=>'#145c96','Cielo'=>'#5ba4e5','Oro'=>'#ffc34e','Pergamino'=>'#fff3d4','Jardín'=>'#3b9876','Tinta'=>'#184e64','Tierra'=>'#795434','Alerta'=>'#bd4b40'] as $name=>$color):?><button
                            type="button" data-copy="<?= $color ?>"
                            style="--swatch:<?= $color ?>"><i></i><b><?= $name ?></b><code><?= $color ?></code></button><?php endforeach;?>
                    </div>
                    <div class="studio-specs">
                        <article>
                            <h3>Tipografía</h3><strong style="font:900 28px 'Trebuchet MS'">Tu aventura empieza
                                aquí</strong>
                            <p>Trebuchet MS · títulos 24–32 px / 900. Interfaz 12–16 px, texto secundario 10–12 px.
                                Nombres largos se ajustan sin ocultar la identidad.</p>
                        </article>
                        <article>
                            <h3>Kingdom Pulse 2.0</h3>
                            <p>En Inicio, la paloma y la campana dorada anuncian los avisos del Reino. Solo «Activar notificaciones» solicita el permiso del dispositivo. El interruptor de Ajustes activa o desactiva los avisos solo en el dispositivo actual.</p>
                            <p>El diseñador combina nueve categorías, dos guías e ilustraciones para el formato expandido. Comprueba el texto compacto y las acciones antes de probar el envío en tu Android. Avisos y mensajes distribuye las publicaciones a los dispositivos vinculados de su audiencia.</p>
                            <a class="studio-link" href="pulse">Ver avisos y dispositivos</a>
                        </article>
                        <article>
                            <h3>Ritmo y proporciones</h3>
                            <p>Base 4 px · espacios 8 / 12 / 16 / 24. Botones táctiles de 44 px o más. Área central
                                móvil hasta 480 px. Safe areas y HUD siempre considerados.</p>
                        </article>
                    </div>
                </section>
                <section id="players" class="pc">
                    <div class="pc-banner">
                        <img src="../imgs/mobile/icons/profile-v1.webp" alt="">
                        <div><small>ADMINISTRACIÓN · COMUNIDAD</small><h2>Centro de jugadores</h2>
                        <p>Ficha individual, explorador de campaña y laboratorio de pruebas. En Recompensas, las siete casillas semanales separan días recibidos, pendientes y futuros. El cofre muestra el bono y su historial.</p></div>
                        <a class="pc-btn gold" href="usuarios">Gestionar jugadores</a>
                    </div>
                    <div class="pc-box">
                        <h3>Estados de campaña</h3>
                        <p>Muestra de niveles con medias estrellas, destino actual y contenido en preparación.</p>
                        <div class="pc-levels" inert>
                            <button type="button" class="good">1<small>3 ★</small></button>
                            <button type="button" class="good">2<small>2,5 ★</small></button>
                            <button type="button" class="open">3<small>Abierto</small></button>
                            <button type="button" class="current">4<small>Disponible</small></button>
                            <button type="button">5<small>Bloqueado</small></button>
                            <button type="button" disabled>6<small>Pendiente</small></button>
                        </div>
                        <div class="pc-row"><div><b>Revisión de saldos</b><p>Experiencia · 100 XP → 150 XP</p></div><span class="pc-tag">Vista previa</span></div>
                    </div>
                </section>
                <section id="clans" class="pc cc">
                    <header class="pc-banner cc-camp">
                        <img src="../imgs/mobile/icons/clan-v1.webp" alt="">
                        <div><small>ADMINISTRACIÓN · COMUNIDAD</small><h2>Centro de clanes</h2><p>Identidad, liderazgo y premios por integrante.</p></div>
                        <a class="pc-btn" href="clanes">Gestionar clanes</a>
                    </header>
                    <div class="pc-box">
                        <h3>Estandartes del campamento</h3>
                        <div class="cc-emblems" inert>
                        <?php for($i=1;$i<=6;$i++): ?>
                          <button type="button" class="pale" aria-pressed="<?= $i===1?'true':'false' ?>"><img loading="lazy" class="cc-shield" src="../imgs/mobile/clans/shield-<?= $i ?>-v1.webp" alt="Estandarte <?= $i ?>"></button>
                        <?php endfor; ?>
                        </div>
                        <p>El borde dorado marca la selección. El resumen de cada operación muestra el efecto individual y el cambio en la clasificación del clan.</p>
                    </div>
                </section>
                <section id="economy" class="pc">
                    <div class="pc-banner">
                        <img src="../imgs/mobile/icons/crown-v1.webp" alt="">
                        <div><small>ADMINISTRACIÓN · PROGRESIÓN</small><h2>Economía del Reino</h2><p>Reglas, simulaciones y movimientos.</p></div>
                        <a class="pc-btn" href="economia">Abrir Economía</a>
                    </div>
                    <div class="pc-box">
                        <h3>Efectos de perfil y victoria</h3>
                        <p>Usa un solo motivo animado detrás del personaje. El Taller permite probar el movimiento y editar su origen.</p>
                        <div class="pc-flex"><?php foreach (json_decode(file_get_contents(__DIR__.'/../data/appearance.json'),true) as $id=>$piece): if($piece['kind']!=='effect')continue; ?>
                            <a href="apariencia#<?=htmlspecialchars($id)?>"><img loading="lazy" width="44" height="44" src="../imgs/mobile/appearance/effects/<?=htmlspecialchars($id)?>.png" alt="<?=htmlspecialchars($piece['name'])?>"></a>
                        <?php endforeach; ?></div>
                    </div>
                    <div class="pc-box">
                        <h3>Recursos de una victoria</h3>
                        <div class="pc-flex"><?php foreach(['puntos'=>'Puntos','xp'=>'Experiencia','sabiduria'=>'Sabiduría'] as $key=>$name): ?>
                          <img src="../imgs/<?= $key ?>-ui.webp" alt=""><strong><?= $name ?></strong>
                        <?php endforeach; ?></div>
                        <p>Se distingue el valor vigente del borrador. El simulador usa la misma fórmula que la partida.</p>
                    </div>
                </section>
                <section id="events" class="pc ev">
                    <header class="pc-banner ev-hero"><img src="../imgs/mobile/icons/events-v1.webp" alt=""><div><small>CONTENIDO · CALENDARIO</small><h2>Eventos del Reino</h2><p>Portada, condiciones y premios de la tarjeta del jugador.</p></div><a class="pc-btn gold" href="eventos">Abrir Eventos</a></header>
                </section>
                <section id="components">
                    <h2>Componentes y estados</h2>
                    <p>Prueba los botones y paneles. Los diálogos usan el componente real del juego.</p>
                    <div class="studio-states">
                        <?php foreach(['normal'=>'Normal','pressed'=>'Presionado','selected'=>'Seleccionado','locked'=>'Bloqueado','completed'=>'Completado','disabled'=>'Deshabilitado'] as $state=>$label):?><button
                            class="character-equip studio-state <?= $state ?>" <?= $state==='disabled'?'disabled':'' ?>
                            data-demo="<?= $label ?>"><?= $label ?></button><?php endforeach;?></div>
                    <div class="studio-specs">
                        <article>
                            <h3>Corazones y Puntos de Sala</h3>
                            <img src="../imgs/mobile/icons/heart-v1.webp" width="50" alt="Vida de campaña">
                            <img src="../imgs/mobile/sala/points-v1.svg" width="50" alt="Puntos de Sala">
                            <p>Recarga secuencial con Sabiduría y premio por victoria independiente del ranking.</p>
                            <a href="economia">Abrir Balance</a>
                        </article>
                        <article>
                            <h3>Progreso del Camino</h3><label>Vista previa <input id="progress-input" type="range"
                                    min="0" max="100" value="60"></label><progress id="progress-preview" max="100"
                                value="60"></progress><output id="progress-value">60%</output>
                        </article>
                        <article>
                            <h3>Paneles desde abajo</h3><button class="character-equip" id="confirm-demo">Probar
                                confirmación</button><button class="studio-link" id="toast-demo">Mostrar recompensa
                                obtenida</button>
                        </article>
                    </div><span class="game-shared-top" data-base-path="../" hidden></span>
                </section>
                <section>
                    <h2>Entrada al Reino</h2>
                    <p>Bienvenida con el personaje equipado y su nivel, ajustes del HUD y presentación pública con guías iniciales, contadores de contenido, práctica de Génesis y desafío de Sabiduría. Info y la firma de Ajustes comparten el número de versión y la etiqueta de lanzamiento. La descarga empieza por Android.</p>
                    <a href="../">Ver el acceso</a> · <a href="../info">Presentación y práctica</a> · <a href="../descarga">Instalar la PWA</a>
                </section>
                <section id="saga-continuity">
                    <h2>Camino · paisaje continuo</h2><img loading="lazy" src="../imgs/mobile/world/level-book-v1.svg"
                        width="65" height="65" alt="Libro numerado del Camino">
                    <p>Una portada sobre cada piedra muestra el nivel. El nivel actual se distingue por el halo dorado
                        de la portada. Los libros superados muestran sus estrellas y el sendero recorrido se cubre de
                        oro. En Génesis, el tramo de entrada ya es dorado y un reflejo recorre la curva desde las nubes
                        hasta la primera piedra. El sendero emerge entre nubes animadas al inicio de cada libro. Al
                        viajar, las nubes cubren el mapa y se abren sobre el nuevo paisaje.</p>
                    <p>Cinco panoramas cartoon sin caminos pintados. Franjas contiguas con carga progresiva, niveles
                        conectados en serpiente y dos nubes laterales por unión. El centro permanece despejado. Flechas,
                        atlas y gesto permiten visitar los 66 libros sin completar el anterior; jugar conserva sus
                        requisitos.</p>
                    <div class="studio-patterns"><img loading="lazy" src="../imgs/mobile/world/v3/genesis-07.webp"
                            width="110" height="110" alt="Jardín del comienzo"><img loading="lazy"
                            src="../imgs/mobile/world/v3/genesis-04.webp" width="110" height="110"
                            alt="Tierras de los patriarcas"><img loading="lazy"
                            src="../imgs/mobile/world/v3/exodus-02.webp" width="110" height="110"
                            alt="Campamento del desierto"></div>
                    <p>Los demás libros reutilizan los biomas disponibles hasta generar arte propio. Prompts y fuentes:
                        <code>output/mobile/saga/continuity/</code>.</p><a href="../camino">Explorar el Camino y sus
                        libros →</a>
                </section>
                <section>
                    <h2>Victoria y resultados</h2>
                    <p>Estrellas completas, medias y vacías; títulos curvos sobre la cinta; siete reacciones del
                        Peregrino y diálogo lateral. Las conquistas se deslizan en una fila entre los premios y el
                        repaso. Volver al Camino y Seguir mantienen el mismo tamaño entre los dos HUD. Prueba «Victoria
                        con varios logros» en el laboratorio.</p><img src="../imgs/mobile/victory/star-v1.webp"
                        width="72" height="72" alt="Estrella del Reino"><a href="victory-preview">Probar las siete
                        puntuaciones y estados →</a>
                </section>
                <section>
                    <h2>La Palabra · lectura diaria</h2>
                    <p>Panel inferior ilustrado, texto accesible, referencia bíblica y copia del versículo. Usa la
                        lectura real del día; si falla la conexión, identifica la lectura alternativa.</p><button
                        type="button" class="character-equip" onclick="showVerse()">Abrir La Palabra</button>
                </section>
                <section>
                    <h2>Salón de la Fama</h2>
                    <p>El podio muestra nombre, posición, puntos y emblema. El estandarte identifica el rango del clan y el escudo identifica al clan.</p>
                    <?php foreach (['Jugadores'=>array_merge([realm_rank(-1)],realm_ranks()),'Clanes'=>realm_clan_ranks()] as $group=>$ranks): ?>
                    <h3><?= $group ?></h3>
                    <div class="studio-patterns">
                        <?php foreach ($ranks as $r): ?>
                        <a href="../ranking"><img loading="lazy" src="../<?= htmlspecialchars($r['asset']) ?>" width="70" height="70" alt="">
                        <?= htmlspecialchars($r['name']) ?><small><?= ($r['key']??'')==='debt'?'Menos de 0':number_format($r['min'],0,',','.').'+' ?> pts</small></a>
                        <?php endforeach ?>
                    </div>
                    <?php endforeach ?>
                </section>
                <section>
                    <h2>Pase del Reino y Tesoros</h2>
                    <div class="studio-patterns"><?php foreach(['Caminante','Explorador','Sabio','Escribas','Reino'] as $i=>$n): ?><a href="tesoros#lab"><img loading="lazy" src="../imgs/mobile/vault/icon<?=$i?>.webp" alt=""><img loading="lazy" src="../imgs/mobile/vault/small<?=$i?>.webp" alt=""><?=$n?></a><?php endforeach; ?></div>
                    <div class="studio-patterns"><a href="tesoros#lab"><img loading="lazy" src="../imgs/mobile/vault/hall2.webp" alt="">Cámara · apertura y premios</a><a href="tesoros#lab"><img loading="lazy" src="../imgs/mobile/vault/smith2.webp" alt="">Forja · materialización</a><a href="tesoros#sounds">Audio de tesoros</a></div>
                    <p>Ensaya las cinco familias y ajusta los anclajes de llave, cerradura y tapa. Las pruebas del laboratorio no consumen llaves ni Sabiduría.</p>
                    <p>El punto rojo indica un premio listo. La barra se mantiene completa hasta cobrar la primera meta pendiente. La estrella señala la XP acumulada. Cada meta abre una ficha de premio con su uso, cantidad y lectura. Reclamar conserva la XP. El pergamino abre la bolsa de ayudas de campaña.</p>
                    <div class="studio-patterns">
                        <a href="../premios#experience"><img src="../imgs/xp-ui.webp" alt="">Pase del Reino</a>
                        <a href="../premios#treasures"><img src="../imgs/sabiduria-ui.webp" alt="">Tesoros de Sabiduría</a>
                    </div>
                    <h3 id="avisos-salida">Avisos de abandono y regreso</h3>
                    <p>Prueba los avisos con datos de ejemplo. Estos botones no descuentan puntos ni interrumpen una partida.</p>
                    <div class="studio-patterns ds-demos">
                    <?php
                      $examples=ds_defaults();
                      foreach(['warning'=>'Primer aviso','last'=>'Último aviso','stop'=>'Descanso','return'=>'Regreso'] as $kind=>$label):
                        $sample=$kind==='return'?null:ds_warning($examples,array_search($kind,array_column($examples['stages'],'type'),true));
                    ?>
                      <button type="button" data-ds-sample="<?=htmlspecialchars(json_encode($sample),ENT_QUOTES,'UTF-8')?>"><img loading="lazy" src="../imgs/mobile/discipline/<?= $kind ?>-v2.webp" alt=""><?= $label ?></button>
                    <?php endforeach ?>
                    </div>
                    <a href="discipline">Configurar las reglas de abandono →</a>
                </section>
                <section>
                    <h2>Comunidad</h2>
                    <p>Amigos con presencia, solicitudes recibidas y enviadas, búsqueda por nombre o ID. Acciones
                        confirmadas en panel inferior y estados vacíos o de conexión fallida.</p><a
                        href="../comunidad"><img src="../imgs/mobile/clans/invite-v1.webp" width="60" height="60"
                            alt="">Abrir Comunidad →</a>
                </section>
                <section id="studio-stories">
                    <h2>Encuentros del Camino · V2</h2>
                    <p>Una luz destaca al personaje. Al tocarlo, el guía pronuncia el saludo sobre el mapa. La ventana se enfoca al comenzar el segundo fragmento y la narración avanza sola hasta la pregunta. Para ensayar desde el mapa, entra en <a href="../camino">Camino</a> y elige Ajustes → Encuentros del Camino → Todos. Normal recupera tu progreso y Ninguno oculta los encuentros de tu mapa.</p>
                    <p>El diálogo flotante mantiene el mapa visible y atenuado. El encabezado contiene el progreso y el control de voz. La placa del protagonista aparece al resolver el misterio. El retrato identifica a quien narra.</p>
                    <div class="studio-patterns">
                    <?php foreach(['ark'=>'Arca','canaan'=>'Canaán','egypt'=>'Egipto','bush'=>'Zarza','sinai'=>'Sinaí','tent'=>'Tabernáculo'] as $key=>$label): ?>
                        <a href="stories"><img loading="lazy" src="../imgs/mobile/stories/<?= $key ?>-v2.webp" width="142" height="116" alt=""> <?= $label ?></a>
                    <?php endforeach; ?>
                    </div>
                    <h3>Éxodo · Elementos del mapa</h3>
                    <div class="studio-patterns">
                        <a href="stories"><img src="../imgs/mobile/world/burning-bush-v1.webp" width="90" height="90" loading="lazy" alt=""> Nivel 39 · Zarza ardiendo</a>
                        <a href="stories"><img src="../imgs/mobile/world/golden-calf-v1.webp" width="90" height="90" loading="lazy" alt=""> Nivel 53 · Becerro de oro</a>
                    </div>
                    <h3>Voice Kit · Narradores de campaña</h3>
                    <div class="studio-patterns">
                    <?php foreach(['peregrino','peregrina'] as $guideId): ?>
                        <a href="stories#voces"><img loading="lazy" width="52" height="52" alt="" src="../<?= htmlspecialchars(character_asset($guideId,'portrait')) ?>"> <?= ucfirst($guideId) ?></a>
                    <?php endforeach; ?>
                    <a href="../docs/VOICE_KIT.md">Producción con ElevenLabs</a>
                    <a href="../docs/GAME_UI_KIT.md">Ventana y estados</a>
                    </div>
                    <p>Hasta 474 × 550 px y 92 % del ancho en móvil. Las respuestas, la enseñanza y el premio tienen su propio espacio de lectura. Un solo sprite activo por escena. Sin voz disponible se conserva el texto.</p>
                    <p>La burbuja invita a hablar. Al terminar aparece el sello verde. Cada historia usa el personaje oficial y una sola animación visible. El diario conserva la primera resolución.</p>
                    <div class="studio-patterns">
                    <?php foreach(['half'=>'50/50','hint'=>'Pergamino','heart'=>'Segunda oportunidad','shield'=>'Escudo','bag'=>'Inventario','journal'=>'Diario','talk'=>'Conversación','done'=>'Completado','story'=>'Historia','secret'=>'Por descubrir','bell'=>'Aviso','studio'=>'Estudio'] as $key=>$label): ?>
                        <a href="stories"><img loading="lazy" src="../imgs/mobile/stories/<?= $key ?>-v1.webp" width="60" height="60" alt=""> <?= $label ?></a>
                    <?php endforeach; ?>
                    </div>
                    <p>Se conservan la terraza, el salón y la biblioteca para futuras escenas. En el estudio puedes probar el mapa, las respuestas, el audio y el premio sin afectar tu partida.</p>
                    <div class="studio-patterns"><a href="stories">Ensayar encuentro</a><a href="../premios#album">Diario y bolsa</a><a href="../docs/HISTORIAS_VIVIENTES.md">Guía de producción</a></div>
                </section>
                <section id="studio-rewards">
                    <h2>Salón de tesoros · V3</h2>
                    <p>La cabecera, las fichas y los pedestales comparten el arte de la colección. Cada enlace abre la vista del jugador y respeta sus permisos.</p>
                    <div class="studio-patterns">
                    <?php foreach(['hall'=>'Resumen','terrace'=>'Colección','shelf'=>'Vitrina'] as $key=>$label): ?>
                        <a href="../premios#<?= ['hall'=>'summary','terrace'=>'album','shelf'=>'showcase'][$key] ?>">
                         <img loading="lazy" src="../imgs/mobile/achievements/<?= $key ?>-v1.webp" alt="" width="200" height="65"> <?= $label ?></a>
                    <?php endforeach; ?>
                    </div>
                    <h3>Categorías activas</h3>
                    <div class="studio-patterns">
                    <?php foreach($conn->query("SELECT id,name,asset FROM achievement_categories WHERE active=1 ORDER BY sort_order") as $cat):
                        $art=reward_display_art(['category_id'=>$cat['id'],'asset_path'=>$cat['asset']],[]); ?>
                        <a href="../premios?category=<?= rawurlencode($cat['id']) ?>"><img loading="lazy" width="42" height="42" alt="" src="../<?= htmlspecialchars($art) ?>"> <?= htmlspecialchars($cat['name']) ?></a>
                    <?php endforeach; ?>
                    </div>
                    <h3>Medallones · evolución de la misma pieza</h3>
                    <div class="rv"><div class="evolve">
                    <?php foreach(['locked'=>'Pendiente','bronze'=>'Libro completo','silver'=>'75 estrellas','gold'=>'90 estrellas'] as $state=>$label): ?>
                        <div><div class="medal <?= $state ?>"><img loading="lazy" src="../<?= htmlspecialchars(ach_seed()['books'][0]['art']['center']) ?>" alt=""></div><small><?= $label ?></small></div>
                    <?php endforeach; ?>
                    </div></div>
                    <p>La colección usa retratos oficiales, emblemas de rareza y una sola animación por ficha. El progreso, las entregas y los títulos se validan en el servidor. Consulta <code>docs/REWARDS_V3.md</code> y <code>data/achievement-assets.json</code>.</p>
                    <div class="studio-patterns"><a href="../premios#books">Álbum bíblico</a><a href="../premios#rewards">Premios</a><a href="achievement-report.php">Auditoría individual</a><a href="premios">Editor de premios</a></div>
                </section>
                <section>
                    <h2>VibeSwitch · Gestor IA</h2>
                    <p>Herramienta administrativa: cuatro temporizadores independientes, estados con texto, widget
                        compartido y avisos sin duplicados. Lista compacta por estado (en uso, disponibles, en espera) y
                        panel de detalles. En móvil, selección y regreso a la lista; el widget comparte el mismo orden.
                    </p><a href="vibeswitch"><img src="../imgs/mobile/icons/vibeswitch-v1.svg" width="50"
                            height="50" alt="">Probar dashboard y gestor rápido →</a>
                </section>
                <section id="reward-studio">
                    <h2>Estudio de Presentación de Recompensas</h2>
                    <p>Simulación local con el catálogo oficial. Ningún ensayo modifica el inventario ni el jugador.</p>
                    <form id="rs-lab">
                        <img src="../imgs/mobile/reveal/back-v1.webp" alt="Reverso de Camino al Reino" width="112" height="168" loading="lazy">
                        <label>Premio<select name="kind"></select></label>
                        <label>Personaje<select name="cast"></select></label>
                        <label>Rareza<select name="rarity"><option value="">Original</option></select></label>
                        <label>Presentación<select name="level"><option value="">Automática</option><option value="1">Cinemática</option><option value="2">Especial</option><option value="3">Compacta</option><option value="4">Contextual</option></select></label>
                        <label>Iluminación<select name="visual"><option value="">Según rareza</option></select></label>
                        <label>Sonido<select name="sound"><option value="">Según rareza</option><option value="off">Silencio</option></select></label>
                        <label>Movimiento<select name="motion"><option value="right">Giro a la derecha</option><option value="left">Giro a la izquierda</option><option value="none">Reducido</option></select></label>
                        <label>Giro en segundos<input name="duration" type="number" step=".1" min=".9" max="8" placeholder="Según rareza"></label>
                        <label>Partículas<input name="particles" type="number" min="0" max="32" placeholder="Según rareza"></label>
                        <label>Volumen<input type="range" name="volume" min="0" max="100" value="68"></label>
                        <button type="submit">Reproducir muestra</button>
                        <output aria-live="polite"></output>
                    </form>
                    <script type="application/json" id="rs-examples"><?=json_encode(['tiers'=>character_rarities(),'ranks'=>array_values(realm_ranks(gp_config($conn)))],JSON_HEX_TAG|JSON_UNESCAPED_UNICODE)?></script>
                </section>
                <section id="animation">
                    <h2>Compañeros con vida</h2>
                    <p>La rareza refleja el esfuerzo de adquisición. Todas las figuras juegan en igualdad de condiciones.</p>
                    <div class="studio-emblems">
                        <?php foreach(character_rarities() as $key=>$tier): ?>
                        <a href="characters?rarity=<?= $key ?>" style="--edge:<?= $tier['color'] ?>;--ink:<?= $tier['ink'] ?>">
                            <img width="72" height="72" src="../<?= admin_escape($tier['icon']) ?>" alt="">
                            <b><?= $tier['name'].' · '.count(array_filter($cast,fn($ch)=>$ch['rarity']===$key)) ?></b>
                            <small><?= admin_escape($tier['motif']) ?></small>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <p>Los emblemas comparten la estrella del Camino. Usa el original transparente con la etiqueta de rareza. El pergamino abre la historia de cada compañero.</p>
                    <a href="../perfil?character=esdras" class="studio-story-link"><img src="../imgs/mobile/characters/kit/story-v1.webp" width="38" height="38" alt="">Ver la ficha de Esdras en el selector</a>
                    <p>Retrato de 128 × 128, figura de 320 × 440 y atlas de 4 × 2 poses. En el selector, la insignia identifica el marco y el halo. Al reclamar, los destellos acompañan a épicos y legendarios.</p>
                    <a href="characters">Validar recursos y editar fichas</a> · <a href="../docs/CHARACTER_COLLECTION_V2.md">Guía de producción y metas</a>
                    <p>Se reproduce una sola animación a la vez. Pausa automática fuera de pantalla y con movimiento
                        reducido.</p>
                    <div class="studio-animation">
                        <div class="character-stage">
                            <div class="idle-character" id="studio-character"><img width="320" height="440"
                                    alt="Personaje"><canvas width="320" height="440" hidden></canvas></div>
                        </div>
                        <div><label>Personaje <select id="studio-character-select"></select></label>
                            <span id="studio-tier" class="companion-tier"></span><h3 id="studio-character-name"></h3>
                            <p id="studio-character-bio"></p><button id="studio-play">Pausar</button>
                            <button type="button" id="studio-reveal">Probar desbloqueo</button><p id="studio-goal"></p><p>8 celdas · 320 × 440 por celda · atlas 1280 × 880 · WebP con transparencia.</p><a
                                href="../perfil">Abrir selector del juego →</a>
                        </div>
                    </div>
                </section>
                <section id="cinema">
                    <h2>Introducciones, voces y primeras pistas</h2>
                    <p>El saludo inicial se adapta al perfil. Cuando Peregrino menciona el Antiguo Testamento, el título
                        sustituye al saludo. El subtítulo aparece al nombrar Génesis. En modo lectura, ambos acompañan
                        al segundo diálogo.</p>
                    <div class="studio-patterns">
                        <article>
                            <h3>Campaign Cinematic System</h3><img loading="lazy" width="104" height="185"
                                src="../imgs/mobile/world/v4/genesis-dawn-v1.webp" alt="Amanecer en el Edén">
                            <p>Composición vertical de Génesis y Belén. Título de dos líneas en Trebuchet MS gruesa, oro
                                #FFCF39 y marfil sobre azul. Las nubes unen cada escena con el mapa. El movimiento
                                reducido conserva el arte estático.</p>
                        </article>
                        <article>
                            <h3>Adventure Onboarding System</h3>
                            <p>Al entrar por primera vez en Camino o Aventura, la cuenta guarda el diálogo en curso y si
                                terminó u omitió la introducción. Quien ya avanzó conserva su recorrido. Las muestras
                                abiertas desde Ajustes vuelven al panel. Las pruebas dentro del juego permanecen en el
                                Camino.</p>
                        </article>
                        <article>
                            <h3>Narrative Dialogue System</h3>
                            <p>Peregrino a la izquierda, globo de pergamino #FFF2D6 ajustado al texto, nombre en azul y
                                puntos de progreso. El primer toque completa el texto, el segundo adelanta. Al acabar
                                las cinco voces, las nubes revelan Génesis automáticamente.</p>
                        </article>
                        <article>
                            <h3>Character Voice &amp; Dialogue System</h3>
                            <p>Las marcas de frase y la amplitud cada 40 ms guían texto, gestos y boca sobre los ocho
                                fotogramas del personaje. Durante la voz la música baja al 20 % de su mezcla. Se puede
                                escuchar, pausar, repetir, silenciar u omitir. Si falla el audio queda tiempo para leer.
                            </p>
                        </article>
                        <article>
                            <h3>Peregrino Guide System</h3><img loading="lazy" width="92"
                                src="../imgs/mobile/characters/peregrino-still-v1.webp" alt="Peregrino con su cayado">
                            <p>El primer paso y el primer Desafío de Sabiduría se explican sobre el mapa real. El foco
                                sigue la portada o el rayo al girar o desplazar la pantalla. Los gestos de saludo,
                                mirada, reflexión y alegría reutilizan el atlas de Peregrino. El cayado articulado
                                apunta al ritmo de la voz. El halo y las partículas doradas destacan el objetivo sobre
                                el mapa oscurecido.</p>
                            <p>El pergamino muestra frases cortas. Sin audio, la lectura avanza sola o al tocar el
                                texto. El jugador puede omitir la guía o abrir la ficha del nivel iluminado. Cada cuenta
                                guarda ambas decisiones por separado. Las muestras del panel vuelven a Administración.
                            </p>
                            <a href="guides">Ensayar las guías y ajustar su voz →</a>
                        </article>
                        <article>
                            <h3>Tutorial Spotlight · Guías V2</h3>
                            <img loading="lazy" src="media/guide-lab/320-home-1.jpg" alt="Inicio de ensayo" width="104">
                            <p>El registro de objetivos enlaza cada guion con un control real. El foco dorado acompaña al diálogo, al guía animado y al indicador de progreso. Continuar, omitir y repetir voz respetan el movimiento reducido.</p>
                            <a href="guides">Alcance para todos los jugadores, editor, carga MP3 y laboratorio</a>
                            <p>Las voces se guardan por fragmento y narrador. Las ediciones publicadas conservan la anterior. Cada jugador guarda el último paso de su recorrido.</p>
                            <a href="stories#voces">Encuentros y reacciones en el Estudio Narrativo</a>
                        </article>
                        <article>
                            <h3>Entrada al nivel</h3><img loading="lazy" width="84"
                                src="../imgs/mobile/icons/bible-v1.webp" alt="Biblia azul con cruz de oro">
                            <p>Al tocar el libro se abre su ficha. Al confirmar, las nubes se acercan y la Biblia
                                aparece sobre el amanecer del Edén. La imagen se desvanece al recibir las preguntas.
                                Continuar y repetir comparten la transición. Con movimiento reducido se entra
                                directamente.</p>
                            <a href="../camino">Visitar el Camino →</a>
                        </article>
                    </div>
                    <h3>Biblioteca de voces · Peregrino y Peregrina</h3>
                    <ol><?php foreach(json_decode(file_get_contents(__DIR__.'/../data/character-voices.json'),true)['tracks'] as $track):?>
                        <li><?= admin_escape(basename($track['src'])) ?> ·
                            <?= number_format($track['duration'],2,',','') ?> s</li>
                        <?php endforeach;?>
                    </ol>
                    <p>Para el perfil femenino, la introducción y los dos tutoriales usan el atlas de Peregrina, los
                        gestos propios de cada grabación y el punto de agarre de su cayado. La voz del panel de pruebas
                        se puede cambiar sin editar la cuenta.</p>
                    <ol><?php foreach(json_decode(file_get_contents(__DIR__.'/../data/character-voices.json'),true)['variants']['peregrina'] as $id=>$clip):?>
                        <li>Peregrina · <?= admin_escape(basename($clip['src'])) ?> ·
                            <?= !is_readable(__DIR__.'/../'.$clip['src'])?'Solo lectura':(isset($clip['duration'])?number_format($clip['duration'],2,',','').' s':'Duración al reproducir') ?>
                        </li>
                        <?php endforeach;?>
                    </ol>
                    <a href="cinematics?narrator=peregrina#voces">Probar la voz de Peregrina →</a>
                    <p>Los archivos de <code>sonidos/dialogos</code> se asocian mediante
                        <code>data/character-voices.json</code>. Consulta el guion, la mezcla y las pruebas individuales
                        en Ajustes.</p>
                    <a href="cinematics#voces">Probar voces y animaciones →</a>
                </section>
                <section id="testamentos">
                    <h2>El Camino · De Malaquías a Mateo</h2>
                    <p>El Antiguo Testamento recorre 39 paisajes propios. Los tramos de terreno compartido enlazan sus
                        salidas y entradas. Mateo abre la siguiente etapa. El camino dorado y los niveles se dibujan por
                        separado.</p>
                    <p>En la última estación de Malaquías, Peregrino o Peregrina aparece de medio cuerpo bajo la
                        estrella de Belén. Al explorar, el guía invita a conocer Mateo. Al completar los 39 libros,
                        felicita al jugador. Las nubes acompañan el regreso a Malaquías. Se respetan los ajustes de
                        sonido y movimiento reducido.</p>
                    <a href="../camino#malaquias">Ir a la última estación de Malaquías →</a>
                </section>
                <section id="production">
                    <h2><img src="../imgs/mobile/icons/bible-v1.webp" width="44" height="48" alt=""> Progreso de
                        contenido bíblico</h2>
                    <div class="studio-patterns">
                        <article>
                            <h3>Resumen y colecciones</h3>
                            <p>La Biblia azul identifica el inventario. El amanecer de Génesis y la estrella de Belén
                                distinguen los Testamentos. La barra dorada mide preguntas válidas sobre los espacios de
                                campaña.</p>
                        </article>
                        <article>
                            <h3>Libros y niveles</h3>
                            <p>Verde para completado, azul para producción, gris para vacío, ámbar para revisar y rojo
                                para errores. Cada estado tiene texto. El rayo muestra desafíos válidos sobre previstos
                                y la ficha indica los activos.</p>
                        </article>
                        <article>
                            <h3>Revisión editorial</h3>
                            <p>La validación técnica compara JSON y MySQL. El historial parte de la primera medición. El
                                informe y la consulta de preguntas requieren permisos de administración.</p>
                        </article>
                    </div>
                    <a href="content-progress">Abrir el centro de producción →</a>
                </section>
                <section id="wisdom">
                    <h2><img src="../imgs/mobile/icons/wisdom-bolt-v1.svg" alt="" width="48" height="56"> Desafíos de
                        Sabiduría</h2>
                    <p>En Aventura, el rayo señala una pregunta de análisis. En Génesis aparece en tres de los treinta
                        niveles. Cada nivel especial conserva nueve preguntas regulares y un desafío.</p>
                    <div class="studio-patterns">
                        <article>
                            <h3>Camino y atlas</h3>
                            <p>El rayo de 29 × 34 px va a la izquierda de la portada, separado de la corona, el candado
                                y las estrellas. El atlas cuenta los desafíos publicados. La ficha indica uno de diez
                                sin revelar el enunciado.</p>
                        </article>
                        <article>
                            <h3>Entrada y respuesta</h3>
                            <p>Usa el emblema SVG con oro #FFDA6A, ámbar #FFB631 y naranja #D56312. En 1,25 s el rayo se
                                reduce hasta la tarjeta. Con movimiento reducido aparece directamente. El sonido es
                                opcional. El verde confirma el acierto y el rojo marca el error.</p>
                        </article>
                        <article>
                            <h3>Publicación</h3>
                            <p>En el JSON, <code>difficulty</code> define el grado de estudio y
                                <code>is_wisdom_challenge</code> activa la presentación. La referencia identifica cada
                                pregunta. El editor indica la frecuencia sugerida de cada libro y comprueba el catálogo
                                antes de publicar.</p>
                        </article>
                        <article>
                            <h3>Resultado</h3>
                            <p>La partida distingue acierto, fallo y pregunta sin responder. Una vida por error, sin
                                multiplicadores. Los logros conservan intentos, aciertos únicos por libro, niveles y
                                rachas. Reutiliza <code>WisdomChallenge.mount</code> y <code>css/wisdom.css</code>.</p>
                        </article>
                    </div>
                    <a href="preguntas#wisdom-editor">Probar la animación con una pregunta del catálogo →</a>
                </section>
                <section id="assets">
                    <h2>Biblioteca de recursos <small id="asset-count"></small></h2>
                    <div class="studio-filters"><input type="search" id="asset-search" aria-label="Buscar recursos"
                            placeholder="Nombre, ruta o categoría…"><select id="asset-category" aria-label="Categoría">
                            <option value="">Todas las categorías</option>
                        </select></div>
                    <div id="asset-grid" class="studio-assets"></div><button id="asset-more">Cargar más
                        recursos</button>
                </section>
                <section id="patterns">
                    <h2>Patrones en contexto</h2>
                    <div class="studio-patterns">
                        <a href="sala"><img src="../imgs/mobile/icons/duel-v1.svg" width="74" height="74" alt="">Centro de Sala · Probar</a>
                        <a href="../jugar?modo=sala"><img src="../imgs/mobile/icons/duel-v1.svg" width="74" height="74" alt="">Sala · Duelo</a>
                        <article>
                            <h3>Patio de Sala</h3>
                            <?php foreach (['plinth'=>'Pedestal','copy'=>'Copiar código','adjust'=>'Ajustar','clock'=>'Reloj','laurel'=>'Laureles'] as $symbol=>$label): ?>
                                <img src="../imgs/mobile/sala/<?= $symbol ?>-v1.svg" width="44" height="44" alt="<?= $label ?>" title="<?= $label ?>" loading="lazy">
                            <?php endforeach; ?>
                            <p>La corona distingue al anfitrión. La placa dorada identifica a quien juega. En cooperativo, el escudo y el nombre del clan acompañan al grupo.</p>
                        </article>
                        <article><h3>Banco de Sala</h3><p>Progreso editorial, matriz por dificultad, cobertura por libro y revisión por tandas.</p><a href="sala#banco">Ver el banco</a></article>
                        <article><h3>Marcador de Sala</h3><p>Cuenta atrás de cinco segundos, categoría, dificultad y reloj compartido. Tras cada ronda se muestra la explicación bíblica y los puntos vuelan al marcador. La cinta y la corona destacan al ganador sobre la clasificación.</p></article>
                    </div>
                    <div class="studio-patterns">
                        <?php foreach(['home'=>'Inicio y HUD','profile'=>'Perfil y selección','camino'=>'Mundo ilustrado','eventos'=>'Eventos','clanes'=>'Campamento de clanes','rewards'=>'Premios'] as $page=>$name):?><a
                            href="../<?= $page ?>.php"><img
                                src="../imgs/mobile/icons/<?= ['home'=>'home-logo','profile'=>'profile','camino'=>'path','eventos'=>'events','clanes'=>'clan','rewards'=>'gift'][$page] ?>-v1.webp"
                                alt=""><?= $name ?> ↗</a><?php endforeach;?></div>
                    <p>En el campamento, los accesos azul y dorado unen el paisaje y el pergamino. El líder también
                        tiene un acceso verde para gestionar el clan.</p>
                    <p>Referencia técnica: <code>docs/GAME_UI_KIT.md</code>. El catálogo consulta los archivos reales:
                        no genera copias.</p>
                </section>
            </main>
        </div>
    </div>
    <script id="studio-assets" type="application/json">
    <?= json_encode($assets,JSON_HEX_TAG|JSON_HEX_AMP) ?>
    </script>
    <script src="js/admin-shell.js?v=2" defer></script>
    <script src="../js/discipline.js?v=2" data-base="../"></script>
    <script src="../js/game-dialog.js?v=4"></script>
    <script src="../js/audio.js?v=17" data-effects-only></script>
<script src="../js/reward-show.js?v=9"></script>
    <script src="../js/characters/reveal.js?v=4"></script>
    <script type="module" src="js/design-studio.js?v=6"></script>
</body>

</html>

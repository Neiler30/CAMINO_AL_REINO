<?php
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/player_identity.php';
require_once __DIR__.'/../php/includes/room_studio.php';
auth_require_admin($conn,'../index.php');
header_remove('Access-Control-Allow-Origin');
rs_install($conn);
$doc=rs_read($conn);
$banks=rs_banks($doc);
$counts=rs_count($banks);
$types=['mixto'=>'Mixto']+ROOM_CATEGORIES;
$books=['completa'=>'Toda la Biblia']+ROOM_BOOKS;
$modes=array_map(fn($m)=>$m[0],ROOM_MODES);
function rs_options($choices,$chosen=''){
    foreach($choices as $id=>$name)echo '<option value="'.$id.'"'.($chosen===$id?' selected':'').'>'.$name.'</option>';
}
?>
<!doctype html><html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Centro de Sala · Camino al Reino</title>
<link rel="stylesheet" href="css/admin-shell.css?v=2">
<link rel="stylesheet" href="css/sala.css?v=2">
<script defer src="js/admin-shell.js?v=2"></script>
<script defer src="js/sala.js?v=4"></script>
</head><body class="admin-app" data-admin-page="sala">
<div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
<nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false">☰</button><h1>Centro de Sala</h1><?php include_once __DIR__.'/includes/vibeswitch-widget.php';?></nav>
<main id="admin-workspace" class="rs">
<script type="application/json" id="rs-data"><?=json_encode(['revision'=>$doc['revision'],'rules'=>$doc['rules'],'counts'=>$counts,'capacity'=>rs_capacity($banks),'modes'=>ROOM_MODES,'types'=>ROOM_CATEGORIES,'books'=>ROOM_BOOKS,'grades'=>ROOM_GRADES,'csrf'=>identity_csrf()],JSON_HEX_TAG)?></script>
<header class="rs-banner"><img src="../imgs/mobile/icons/duel-v1.svg" alt=""><div><small>MULTIJUGADOR</small><h2>Salas y desafíos</h2><span id="rs-summary"></span></div></header>
<nav class="rs-tabs" aria-label="Gestión de Sala">
<button data-tab="prueba">Probar sala</button><button data-tab="banco">Preguntas</button><button data-tab="reglas">Modalidades</button><button data-tab="salas">En vivo</button>
</nav>
<section id="prueba" class="rs-lab" hidden>
<div class="rs-panel">
<div class="rs-line"><h2>Sala de prueba</h2><span class="rs-tag">Simulación privada</span></div>
<p>Juega contra rivales simulados con las preguntas del banco. Invitar añade un rival simulado. Los resultados se quedan aquí.</p>
<form id="rs-test" target="rs-frame" action="sala-preview" method="post">
<input type="hidden" name="csrf" value="<?=identity_csrf()?>">
<label>Modo de juego<select name="mode"><?php rs_options($modes);?></select></label>
<div id="rs-description"></div>
<input type="hidden" name="question_id">
<div id="rs-selected" hidden><p></p><button type="button" id="rs-random">Volver al sorteo</button></div>
<div class="rs-fields">
<label>Jugadores, incluido tú<input name="players" type="number" value="4" min="2" max="10" required></label>
<label>Cupo máximo<input name="max_jugadores" type="number" min="2" max="10" value="6" required></label>
<label>Temática<select name="tematica"><?php rs_options($books);?></select></label>
<label>Tipo de pregunta<select name="tipo_preguntas"><?php rs_options($types);?></select></label>
<label>Dificultad<select name="dificultad"><?php rs_options(ROOM_GRADES,'media');?></select></label>
<label>Rondas<input name="num_preguntas" type="number" min="1" max="100" required></label>
<label>Segundos por ronda<input name="tiempo_por_pregunta" type="number" min="5" max="100" required></label>
<label>Rivales<select name="bots"><option value="auto">Automáticos</option><option value="wait">Esperan mi respuesta</option></select></label>
<label hidden>Meta compartida<input name="objetivo_aciertos" type="number" min="1" max="100" value="5"></label>
<label hidden>Vidas por jugador<input name="num_vidas" type="number" min="1" max="100" value="3"></label>
</div>
<div class="rs-checks"><label><input name="activar_poderes" type="checkbox" checked> Ayudas</label><label><input name="bonus_velocidad" type="checkbox"> Velocidad +5</label><label><input name="sistema_vidas" type="checkbox"> Vidas</label></div>
<p id="rs-availability"></p>
<div class="rs-buttons"><button name="stage" value="lobby">Crear sala de prueba</button><button name="stage" value="play" class="rs-primary">Iniciar partida</button></div>
</form>
</div>
<div class="rs-demo"><div class="rs-line"><b>Vista previa</b><select id="rs-width" aria-label="Ancho del móvil"><option>320</option><option selected>390</option><option>430</option></select><button id="rs-full">Ampliar</button></div>
<iframe name="rs-frame" title="Vista interactiva de Sala" id="rs-frame"></iframe></div>
</section>
<section id="banco" hidden>
<div class="rs-panel rs-production">
<div class="rs-line"><h2>Producción de Sala</h2><button id="rs-validate">Validar banco</button></div>
<div id="rs-progress" aria-live="polite">Contando preguntas…</div>
<div id="rs-batches"></div>
<details><summary>Matriz de producción · 24 combinaciones</summary>
<p>Preguntas válidas por categoría y testamento. Toca una dificultad para filtrar el banco.</p><div id="rs-matrix"></div></details>
<details><summary>Cobertura por libro y dificultad</summary><div id="rs-distribution"></div></details>
</div>
<h3>Preguntas publicadas</h3>
<div id="rs-stats" class="rs-stats"></div>
<div class="rs-panel">
<div class="rs-line"><h2>Banco de Sala</h2><button class="rs-primary" id="rs-add">+ Nueva pregunta</button></div>
<form id="rs-filters" class="rs-fields">
<label>Buscar<input name="q" type="search" placeholder="Texto, ID, etiqueta, respuesta o cita"></label>
<label>Temática<select name="testamento"><option value="">Toda la Biblia</option><?php rs_options(ROOM_BOOKS);?></select></label>
<label>Categoría<select name="tipo"><option value="">Todas</option><?php rs_options(ROOM_CATEGORIES);?></select></label>
<label>Dificultad<select name="dificultad"><option value="">Todas</option><?php rs_options(ROOM_GRADES);?></select></label>
<label>Libro<select name="libro"><option value="">Todos</option><?php rs_options(array_combine(array_keys(rs_verses()),array_keys(rs_verses())));?></select></label>
<label>Tanda<select name="tanda"><option value="">Todas</option></select></label>
<label>Estado<select name="status"><option value="">Todos</option><option value="valid">Válidas</option><option value="active">Publicadas</option><option value="paused">Sin publicar</option><option value="pending">Por revisar</option><option value="reviewed">Revisadas</option><option value="errors">Con errores</option><option value="duplicates">Duplicadas</option><option value="warnings">Revisar criterio</option><option value="edited">Personalizadas</option></select></label>
</form>
<div class="rs-line"><span id="rs-results" role="status"></span><button id="rs-reset">Limpiar filtros</button></div>
<p>Abre una pregunta para editarla o pulsa Probar para jugarla en una sola ronda.</p><div id="rs-list"></div>
<div class="rs-line"><button id="rs-prev">‹ Anterior</button><span id="rs-page"></span><button id="rs-next">Siguiente ›</button></div>
</div></section>
<section id="reglas" hidden><form id="rs-rules" class="rs-panel">
<h2>Reglas de Sala</h2><p>Define los cupos máximos y los valores iniciales. El anfitrión elige las rondas y el tiempo. Los cambios se aplican al crear, ajustar o iniciar una sala. Las partidas en curso conservan sus reglas.</p>
<div id="rs-modes"></div>
<h3>Temáticas y categorías disponibles</h3><p>Las selecciones mixtas solo incluyen el contenido habilitado. Puedes seguir ensayando todo en la sala de prueba.</p>
<div class="rs-checks" id="rs-switches"></div>
<div class="rs-buttons"><button type="reset">Descartar</button><button class="rs-primary">Guardar reglas</button></div>
</form></section>
<section id="salas" class="rs-panel" hidden><div class="rs-line"><h2>Últimas 100 salas</h2><button id="rs-refresh">Actualizar</button></div><p>Pulsa una sala para probar sus reglas con rivales simulados. Las cuentas de los jugadores quedan fuera de la prueba.</p><div id="rs-live"></div></section>
<dialog id="rs-editor" aria-labelledby="rs-title"><form id="rs-question">
<div class="rs-line"><h2 id="rs-title">Editar pregunta</h2><button type="button" id="rs-close" aria-label="Cerrar">×</button></div>
<p id="rs-record"></p><div class="rs-fields">
<label>Temática<select name="testamento"><?php rs_options(ROOM_BOOKS);?></select></label>
<label>Categoría<select name="tipo"><?php rs_options(ROOM_CATEGORIES);?></select></label>
<label>Dificultad<select name="dificultad"><?php rs_options(ROOM_GRADES,'media');?></select></label>
<label>Referencia bíblica<input name="referencia" placeholder="Mateo 5:1-12" maxlength="45" required></label>
</div>
<label>Pregunta<textarea name="pregunta" rows="2" minlength="6" maxlength="145" required></textarea></label>
<p>Marca la respuesta correcta. Las opciones se mezclan al jugar.</p>
<?php foreach(range(0,3) as $i): ?><div class="rs-answer"><input type="radio" name="correct" aria-label="Correcta <?=1+$i?>" value="<?=$i?>" <?=$i===0?'checked':''?>><input name="option" aria-label="Opción <?=1+$i?>" required maxlength="70"></div><?php endforeach;?>
<label>Justificación · 30 a 130 caracteres<textarea name="justificacion" rows="3" minlength="30" maxlength="130" required></textarea></label>
<div class="rs-fields">
<label>Disciplina<input name="disciplina" maxlength="65" required></label>
<label>Etiquetas · separadas por coma<input name="etiquetas" required></label>
</div>
<label>Referencias adicionales · separadas por coma<input name="complementarias" placeholder="Génesis 12:1-3, Hebreos 11:8"></label>
<p>Comprueba el contexto bíblico, la claridad de las opciones, la explicación y la dificultad antes de aprobar.</p>
<label class="rs-inline"><input type="checkbox" name="reviewed"> He realizado la revisión bíblica y académica</label>
<label class="rs-inline"><input type="checkbox" name="active"> Disponible para jugar</label>
<p id="rs-policy"></p>
<p id="rs-error" role="alert"></p>
<div class="rs-buttons"><button type="button" id="rs-restore">Restaurar original</button><button class="rs-primary">Guardar pregunta</button></div>
</form></dialog>
<div role="status" id="rs-toast" hidden></div>
</main></div></div></body></html>

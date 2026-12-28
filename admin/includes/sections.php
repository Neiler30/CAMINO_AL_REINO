<?php
$adminSections = [
    'pulse' => ['Kingdom Pulse', 'Avisos push, automatizaciones y dispositivos.', 'events', 'DEKLAN STUDIO'],
    'command-center' => ['MCP Command Center', 'Agentes, conexiones y trazas de campaña.', 'vibeswitch', 'DEKLAN STUDIO'],
    'api-platform' => ['Camino al Reino API', 'Contrato OpenAPI y explorador interno.', 'bible', 'DEKLAN STUDIO'],
    'cinematics' => ['Introducciones y cinemáticas', 'Configura la llegada a Génesis y el paso a Mateo.', 'path', 'AJUSTES'],
    'stories' => ['Estudio Narrativo', 'Edita las historias, voces y ayudas del Camino.', '../stories/studio', 'AJUSTES'],
    'guides' => ['Estudio de tutoriales', 'Edita los guiones, prepara las voces y ensaya las guías.', 'bible', 'AJUSTES'],
    'apariencia' => ['Taller de apariencia', 'Arte, colección, procedencia y equipamiento.', 'ranking', 'ESTUDIO'],
    'tesoros' => ['Estudio de Tesoros', 'Llaves, premios, probabilidades y laboratorio.', 'ranking', 'ESTUDIO'],
    'design-studio' => ['Estudio de diseño', 'Game UI Kit, recursos y animaciones reales del reino.', 'home-logo', 'ESTUDIO'],
    'victory-preview' => ['Laboratorio de victoria', 'Reacciones, estrellas, diálogos y estados del resultado.', 'ranking', 'ESTUDIO'],
    'characters' => ['Personajes', 'Colección, publicación y requisitos de desbloqueo.', 'profile', 'ESTUDIO'],
    'dashboard' => ['Resumen', 'Tu centro de gestión. Toda la aventura, en un solo lugar.', 'ranking', 'GENERAL'],
    'usuarios' => ['Jugadores', 'Busca jugadores y gestiona sus perfiles, progreso y personajes.', 'profile', 'COMUNIDAD'],
    'discipline' => ['Disciplina y sanciones', 'Descansos temporales, advertencias y recuperación.', '../discipline/lock', 'COMUNIDAD'],
    'sala' => ['Centro de Sala', 'Preguntas, modalidades, cupos y partidas de prueba.', 'duel', 'COMUNIDAD'],
    'clanes' => ['Clanes', 'Gestiona clanes, líderes, recursos, solicitudes e invitaciones.', 'clan', 'COMUNIDAD'],
    'content-progress' => ['Progreso de contenido bíblico', 'gestion de  la producción de preguntas y la publicación de la campaña.', 'path', 'CONTENIDO'],
    'preguntas' => ['Preguntas', 'Crea niveles, importa preguntas y revisa el contenido de cada libro.', 'bible', 'CONTENIDO'],
    'agradecimiento' => ['Regalo del creador', 'Edición limitada, voces de ambos guías y premios pendientes.', 'events', 'CONTENIDO'],
    'eventos' => ['Eventos', 'Organiza actividades y revisa cómo las verán tus jugadores.', 'events', 'CONTENIDO'],
    'modales' => ['Avisos y mensajes', 'Crea modales para Inicio, gestiona versiones o envía un comunicado.', 'events', 'CONTENIDO'],
    'vibeswitch' => ['Gestor IA', 'VibeSwitch: cuatro cuentas y disponibilidad estimada para tus sesiones de desarrollo.', 'vibeswitch', 'HERRAMIENTAS'],
    'reset-progress' => ['Reiniciar pruebas', 'Restablece el progreso de todas las cuentas con respaldo previo.', 'path', 'HERRAMIENTAS'],
    'premios' => ['Logros y premios', 'Configura metas, categorías y recompensas; revisa entregas y progreso.', 'gift', 'PROGRESIÓN'],
    'recompensas' => ['Regalos diarios', 'Revisa el calendario de regalos y el bonus semanal.', 'gift', 'PROGRESIÓN'],
    'economia' => ['Economía y progresión', 'Simula y publica premios, bonificaciones y penalizaciones. Consulta movimientos.', 'ranking', 'PROGRESIÓN']
];
$adminPageKey = pathinfo($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php', PATHINFO_FILENAME);
if ($adminPageKey==='jugador') $adminPageKey='usuarios';
if (in_array($adminPageKey, ['crear_evento', 'editar_evento'], true))
    $adminPageKey = 'eventos';
$adminPageMeta = $adminSections[$adminPageKey] ?? $adminSections['dashboard'];
function admin_escape($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

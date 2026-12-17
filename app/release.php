<?php
declare(strict_types=1);

// Development before the first public build is one historical entry.
const CAR_RELEASE_TYPES = [
    'launch'=>'Primer lanzamiento jugable', 'content'=>'Contenido bíblico',
    'patch'=>'Corrección', 'minor'=>'Nuevas funciones', 'major'=>'Nueva etapa',
];
const CAR_COMPONENTS = [
    'campaign'=>'Libros, preguntas y desafíos de sabiduría',
    'journey'=>'Camino, mapas y transición entre testamentos',
    'play'=>'Partidas, estrellas y resultados',
    'stories'=>'Tutoriales, encuentros y ayudas',
    'characters'=>'Personajes, rarezas y apariencia',
    'rooms'=>'Salas y duelos',
    'social'=>'Amigos, invitaciones y clanes',
    'events'=>'Eventos y sus recompensas',
    'economy'=>'Puntos, experiencia y Pase del Reino',
    'treasures'=>'Tesoros, llaves y forja',
    'achievements'=>'Logros, colección y vitrina',
    'rank'=>'Clasificaciones y rangos',
    'account'=>'Cuenta, perfil y sesión guardada',
    'notifications'=>'Avisos y notificaciones',
    'design'=>'Arte, animación e interfaz',
    'audio'=>'Música, efectos y voces',
    'pwa'=>'Instalación, caché y soporte móvil',
    'admin'=>'Administración y gestión de contenido',
    'docs'=>'Guía, versiones y novedades',
];

function car_releases(): array {
    static $entries;
    if (isset($entries)) return $entries;
    $entries = [];
    try {
        $file = __DIR__.'/../data/releases.json';
        if (!is_file($file)) throw new RuntimeException('Falta el historial');
        $rows = json_decode(file_get_contents($file), true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($rows) || !$rows) throw new RuntimeException('Historial vacío');
        foreach ($rows as $row) {
            if (!is_array($row) || ($row['id'] ?? null) !== count($entries)+1
                || !preg_match('/^\d+\.\d+\.\d+$/D', $row['version'] ?? '')
                || !isset(CAR_RELEASE_TYPES[$row['type'] ?? ''])
                || !is_int($row['revision'] ?? null) || !is_string($row['title'] ?? null) || !is_string($row['summary'] ?? null)
                || !is_array($row['changes'] ?? null) || !is_array($row['components'] ?? null) || !is_array($row['books'] ?? null)
                || !preg_match('~^imgs/(?:[a-zA-Z0-9_-]+/)+[a-zA-Z0-9_-]+\.webp$~D', $row['image'])) {
                throw new RuntimeException('Entrada inválida');
            }
            $entries[$row['id']] = $row;
        }
    } catch (Throwable $e) {
        $entries = [];
        error_log('Historial del Reino no disponible. Revisa data/releases.json.');
    }
    return $entries;
}

function car_current_release(): array {
    $history = car_releases();
    return $history[array_key_last($history)] ?? ['id'=>0, 'version'=>'1.0.0', 'revision'=>1, 'type'=>'launch'];
}

function car_revision(int $revision): string {
    return sprintf('R%03d', $revision);
}

define('CAR_VERSION', car_current_release()['version']);
define('CAR_RELEASE_LABEL', CAR_VERSION === '1.0.0' ? CAR_RELEASE_TYPES['launch'] : 'Versión jugable');

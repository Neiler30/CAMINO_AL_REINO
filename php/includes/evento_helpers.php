<?php

function evento_ensure_schema(mysqli $conn): void
{
    static $checked = false;

    if ($checked) {
        return;
    }

    $checked = true;
    
    // Asegurar columna personaje
    $result = $conn->query("SHOW COLUMNS FROM eventos LIKE 'personaje'");
    if (!($result instanceof mysqli_result && $result->num_rows > 0)) {
        @$conn->query("ALTER TABLE eventos ADD COLUMN personaje VARCHAR(100) NULL AFTER configuracion");
    }

    // Asegurar columna fondo
    $resultFondo = $conn->query("SHOW COLUMNS FROM eventos LIKE 'fondo'");
    if (!($resultFondo instanceof mysqli_result && $resultFondo->num_rows > 0)) {
        @$conn->query("ALTER TABLE eventos ADD COLUMN fondo VARCHAR(100) NULL AFTER personaje");
    }
}

function evento_get_type_definitions(): array
{
    static $definitions;

    if ($definitions !== null) {
        return $definitions;
    }

    $definitions = [
        'libro' => [
            'label' => 'Libro',
            'eyebrow' => 'Lectura guiada',
            'button' => 'LEER AHORA',
            'gradient' => ['#5b21b6', '#8b5cf6'],
            'accent' => '#f3e8ff',
            'default_config' => ['bonus_xp' => 2, 'puntos' => 120, 'tiempo' => 30],
            'fields' => [
                ['key' => 'tiempo', 'label' => 'Tiempo Lectura', 'type' => 'number', 'step' => '1', 'min' => '1', 'default' => 30, 'suffix' => 'min'],
            ],
        ],
        'racha' => [
            'label' => 'Racha',
            'eyebrow' => 'Impulso diario',
            'button' => 'MANTENER RACHA',
            'gradient' => ['#b45309', '#f59e0b'],
            'accent' => '#fff0c2',
            'default_config' => ['bonus_xp' => 1.5, 'puntos' => 90, 'dias' => 7],
            'fields' => [
                ['key' => 'dias', 'label' => 'Días Meta', 'type' => 'number', 'step' => '1', 'min' => '1', 'default' => 7, 'suffix' => 'dias'],
            ],
        ],
        'recompensas' => [
            'label' => 'Recompensas',
            'eyebrow' => 'Botin del reino',
            'button' => 'RECLAMAR',
            'gradient' => ['#92400e', '#f59e0b'],
            'accent' => '#fff2bf',
            'default_config' => ['puntos' => 250, 'cofres' => 3, 'rareza' => 'epica'],
            'fields' => [
                ['key' => 'cofres', 'label' => 'Cofres', 'type' => 'number', 'step' => '1', 'min' => '0', 'default' => 3, 'suffix' => 'uds'],
                ['key' => 'rareza', 'label' => 'Rareza', 'type' => 'text', 'default' => 'epica', 'placeholder' => 'epica'],
            ],
        ],
        'conocimiento' => [
            'label' => 'Conocimiento',
            'eyebrow' => 'Desafio de sabiduria',
            'button' => 'VER MAS',
            'gradient' => ['#1d4ed8', '#38bdf8'],
            'accent' => '#dbeafe',
            'default_config' => ['bonus_xp' => 1.8, 'puntos' => 150, 'preguntas' => 10],
            'fields' => [
                ['key' => 'preguntas', 'label' => 'Preguntas', 'type' => 'number', 'step' => '1', 'min' => '1', 'default' => 10, 'suffix' => 'qs'],
            ],
        ],
        'diarios' => [
            'label' => 'Diarios',
            'eyebrow' => 'Mision recurrente',
            'button' => 'JUGAR',
            'gradient' => ['#15803d', '#84cc16'],
            'accent' => '#ecfccb',
            'default_config' => ['bonus_xp' => 1.2, 'puntos' => 60, 'misiones' => 5],
            'fields' => [
                ['key' => 'misiones', 'label' => 'Misiones', 'type' => 'number', 'step' => '1', 'min' => '1', 'default' => 5, 'suffix' => 'misiones'],
            ],
        ],
        'clanes' => [
            'label' => 'Clanes',
            'eyebrow' => 'Cooperacion activa',
            'button' => 'UNIRSE',
            'gradient' => ['#7f1d1d', '#dc2626'],
            'accent' => '#fee2e2',
            'default_config' => ['bonus_xp' => 1.5, 'puntos' => 300, 'meta' => 1500],
            'fields' => [
                ['key' => 'meta', 'label' => 'Meta Clan', 'type' => 'number', 'step' => '1', 'min' => '0', 'default' => 1500, 'suffix' => 'pts'],
            ],
        ],
    ];

    return $definitions;
}

function evento_get_supported_types(): array
{
    return array_keys(evento_get_type_definitions());
}

function evento_get_personaje_suggestions(): array
{
    require_once __DIR__.'/characters.php';
    return character_ids();
}

function evento_get_type_definition(string $tipo): array
{
    $definitions = evento_get_type_definitions();
    return $definitions[$tipo] ?? $definitions['libro'];
}

function evento_labelize_key(string $key): string
{
    $label = str_replace('_', ' ', trim($key));
    return ucfirst($label);
}

function evento_to_scalar($value)
{
    if (is_bool($value) || is_int($value) || is_float($value)) {
        return $value;
    }

    $value = is_string($value) ? trim($value) : '';

    if ($value === '') {
        return '';
    }

    if (is_numeric($value)) {
        return strpos((string) $value, '.') !== false ? (float) $value : (int) $value;
    }

    return $value;
}

function evento_sanitize_config(array $config): array
{
    $sanitized = [];

    foreach ($config as $key => $value) {
        $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $key);

        if ($cleanKey === '') {
            continue;
        }

        $scalar = evento_to_scalar($value);

        if ($scalar === '') {
            continue;
        }

        $sanitized[$cleanKey] = $scalar;
    }

    return $sanitized;
}

function evento_extract_config_from_request(array $request): array
{
    $config = [];

    if (isset($request['config']) && is_array($request['config'])) {
        $config = array_merge($config, $request['config']);
    }

    $rawJson = trim((string) ($request['configuracion'] ?? ''));
    if ($rawJson !== '') {
        $decoded = json_decode($rawJson, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $config = array_merge($config, $decoded);
        }
    }

    return evento_sanitize_config($config);
}

function evento_encode_config(array $config): string
{
    return json_encode(evento_sanitize_config($config), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function evento_decode_config(?string $rawConfig): array
{
    if (!$rawConfig) {
        return [];
    }

    $decoded = json_decode($rawConfig, true);
    return is_array($decoded) ? evento_sanitize_config($decoded) : [];
}

function evento_resolve_config(string $tipo, array $config = []): array
{
    $definition = evento_get_type_definition($tipo);
    return array_merge($definition['default_config'], evento_sanitize_config($config));
}

function evento_assets_disk_root(): string
{
    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'imgs' . DIRECTORY_SEPARATOR . 'assets_events';
}

function evento_list_asset_urls(string $folder, string $assetPrefix = '../imgs/assets_events'): array
{
    static $cache = [];
    $cacheKey = $folder . '|' . $assetPrefix;

    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    $pattern = evento_assets_disk_root() . DIRECTORY_SEPARATOR . $folder . DIRECTORY_SEPARATOR . '*.{png,jpg,jpeg,webp,gif,avif}';
    $files = glob($pattern, GLOB_BRACE) ?: [];
    natcasesort($files);

    $urls = [];
    foreach ($files as $file) {
        $urls[] = rtrim($assetPrefix, '/') . '/' . $folder . '/' . rawurlencode(basename($file));
    }

    $cache[$cacheKey] = array_values($urls);
    return $cache[$cacheKey];
}

function evento_get_background_catalog(string $assetPrefix = '../imgs/assets_events'): array
{
    $items = [];

    foreach (evento_list_asset_urls('fondos', $assetPrefix) as $assetUrl) {
        $filename = rawurldecode(basename($assetUrl));
        $basename = pathinfo($filename, PATHINFO_FILENAME);
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $items[] = [
            'value' => $extension === 'png' ? $basename : $filename,
            'filename' => $filename,
            'basename' => $basename,
            'label' => ucwords(str_replace(['-', '_'], ' ', $basename)),
            'url' => $assetUrl,
        ];
    }

    return $items;
}

function evento_normalize_background_value(?string $fondo): string
{
    $value = trim((string) $fondo);
    if ($value === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $value) || str_starts_with($value, 'data:')) {
        return $value;
    }

    $value = str_replace('\\', '/', $value);

    if (strpos($value, '/') !== false) {
        return preg_replace('#[^a-zA-Z0-9/_\.\-]#', '', $value);
    }

    return preg_replace('/[^a-zA-Z0-9._-]/', '', basename($value));
}

function evento_resolve_background_url(?string $fondo, string $tipo, string $assetPrefix = '../imgs/assets_events'): string
{
    $value = evento_normalize_background_value($fondo);
    if ($value === '') {
        return evento_get_background_url($tipo, $assetPrefix);
    }

    if (preg_match('#^https?://#i', $value) || str_starts_with($value, 'data:')) {
        return $value;
    }

    if (preg_match('#^(?:\.\./|/|imgs/)#', $value)) {
        return $value;
    }

    if (preg_match('/\.(png|jpe?g|webp|gif|avif)$/i', $value)) {
        return rtrim($assetPrefix, '/') . '/fondos/' . rawurlencode($value);
    }

    return rtrim($assetPrefix, '/') . '/fondos/' . rawurlencode($value) . '.png';
}

function evento_store_uploaded_background(?array $file): string
{
    if (!$file || !isset($file['error'])) {
        return '';
    }

    if ((int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }

    if ((int) $file['error'] !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
        throw new RuntimeException('No se pudo subir la imagen de fondo.');
    }

    if (@getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('El archivo de fondo debe ser una imagen valida.');
    }

    $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedExtensions = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'avif'];
    if (!in_array($extension, $allowedExtensions, true)) {
        throw new RuntimeException('Formato de imagen no permitido. Usa PNG, JPG, WEBP, GIF o AVIF.');
    }

    $targetDirectory = evento_assets_disk_root() . DIRECTORY_SEPARATOR . 'fondos';
    if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0777, true) && !is_dir($targetDirectory)) {
        throw new RuntimeException('No se pudo preparar la carpeta de fondos.');
    }

    try {
        $random = bin2hex(random_bytes(4));
    } catch (Exception $exception) {
        $random = substr(md5(uniqid('evento-bg', true)), 0, 8);
    }

    $targetName = 'evento-bg-' . date('Ymd-His') . '-' . $random . '.' . $extension;
    $targetPath = $targetDirectory . DIRECTORY_SEPARATOR . $targetName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new RuntimeException('No se pudo guardar la imagen de fondo.');
    }

    return $targetName;
}

function evento_get_asset_preferences(): array
{
    static $preferences;

    if ($preferences !== null) {
        return $preferences;
    }

    $preferences = [
        'backgrounds' => [
            'libro' => ['violeta', 'azul'],
            'racha' => ['azul', 'violeta'],
            'recompensas' => ['violeta', 'azul'],
            'conocimiento' => ['azul', 'verde'],
            'diarios' => ['verde', 'azul'],
            'clanes' => ['violeta', 'verde'],
        ],
        'rewards' => [
            'libro' => ['luz', 'estrella'],
            'racha' => ['cerebro', 'llama', 'estrella'],
            'recompensas' => ['cofre', 'regalo', 'estrella'],
            'conocimiento' => ['libro', 'luz', 'estrella'],
            'diarios' => ['calendario', 'reloj', 'regalo'],
            'clanes' => ['corona', 'clan', 'estrella'],
        ],
        'defaults' => [
            'libro' => ['moises', 'abraham', 'noe', 'sara'],
            'racha' => ['cerebro', 'veloz'],
            'recompensas' => ['regalo', 'cofre', 'estrella'],
            'conocimiento' => ['libro', 'luz'],
            'diarios' => ['calendario', 'reloj'],
            'clanes' => ['clan', 'corona'],
        ],
        'aliases' => [
            'moises' => ['moisés'],
            'abraham' => ['abraham'],
            'noe' => ['noé'],
            'sara' => ['sarah'],
            'calendario' => ['diario', 'diarios'],
            'reloj' => ['tiempo'],
            'cerebro' => ['sabiduria', 'sabiduría'],
            'veloz' => ['racha'],
            'cofre' => ['recompensa', 'premio'],
            'regalo' => ['gift'],
            'clan' => ['clanes'],
            'corona' => ['lider', 'líder'],
            'libro' => ['conocimiento'],
            'luz' => ['xp', 'x2'],
        ],
    ];

    return $preferences;
}

function evento_normalize_asset_key(string $value): string
{
    $value = trim(mb_strtolower($value, 'UTF-8'));
    $replacements = [
        'á' => 'a',
        'é' => 'e',
        'í' => 'i',
        'ó' => 'o',
        'ú' => 'u',
        'ñ' => 'n',
    ];

    return strtr($value, $replacements);
}

function evento_get_font_options(): array
{
    return [
        'default' => ['label' => 'Predeterminada', 'css' => 'Segoe UI, Arial, sans-serif'],
        'serif' => ['label' => 'Serif', 'css' => 'Georgia, serif'],
        'clean' => ['label' => 'Limpia', 'css' => 'Verdana, Geneva, sans-serif'],
        'compact' => ['label' => 'Compacta', 'css' => 'Tahoma, Arial, sans-serif'],
        'mono' => ['label' => 'Monoespaciada', 'css' => 'Consolas, Monaco, monospace'],
        'impact' => ['label' => 'Impact', 'css' => 'Impact, Haettenschweiler, Arial Narrow Bold, sans-serif'],
    ];
}

function evento_sanitize_hex_color($value, string $fallback): string
{
    $color = trim((string) $value);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? strtolower($color) : $fallback;
}

function evento_sanitize_blur($value, float $fallback = 2.0): float
{
    if (!is_numeric($value)) {
        return $fallback;
    }

    $number = (float) $value;
    if ($number < 0) {
        return 0.0;
    }

    if ($number > 12) {
        return 12.0;
    }

    return round($number, 1);
}

function evento_sanitize_text_scale($value, float $fallback = 1.0): float
{
    if (!is_numeric($value)) {
        return $fallback;
    }

    $number = (float) $value;
    if ($number < 0.7) {
        return 0.7;
    }

    if ($number > 1.6) {
        return 1.6;
    }

    return round($number, 2);
}

function evento_sanitize_element_scale($value, float $fallback = 1.0): float
{
    if (!is_numeric($value)) {
        return $fallback;
    }
    $number = (float) $value;
    if ($number < 0.7) {
        return 0.7;
    }
    if ($number > 2.2) {
        return 2.2;
    }
    return round($number, 2);
}

function evento_sanitize_stroke_width($value, float $fallback = 0.0): float
{
    if (!is_numeric($value)) {
        return $fallback;
    }
    $number = (float) $value;
    if ($number < 0) {
        return 0.0;
    }
    if ($number > 4) {
        return 4.0;
    }
    return round($number, 1);
}

function evento_resolve_font_key($value): string
{
    $key = trim(mb_strtolower((string) $value, 'UTF-8'));
    $options = evento_get_font_options();
    return array_key_exists($key, $options) ? $key : 'default';
}

function evento_find_asset_url(string $folder, $preferredBasename = null, string $assetPrefix = '../imgs/assets_events'): string
{
    $assets = evento_list_asset_urls($folder, $assetPrefix);
    $preferences = [];

    if (is_array($preferredBasename)) {
        $preferences = $preferredBasename;
    } elseif ($preferredBasename !== null && $preferredBasename !== '') {
        $preferences = [$preferredBasename];
    }

    $aliasMap = evento_get_asset_preferences()['aliases'];
    $expanded = [];
    foreach ($preferences as $preference) {
        $normalized = evento_normalize_asset_key((string) $preference);
        if ($normalized === '') {
            continue;
        }
        $expanded[] = $normalized;
        foreach ($aliasMap[$normalized] ?? [] as $alias) {
            $expanded[] = evento_normalize_asset_key($alias);
        }
    }

    foreach (array_values(array_unique($expanded)) as $needle) {
        foreach ($assets as $url) {
            $basename = evento_normalize_asset_key(pathinfo(rawurldecode($url), PATHINFO_FILENAME));
            if ($basename === $needle) {
                return $url;
            }
        }
    }

    return $assets[0] ?? '';
}

function evento_get_background_url(string $tipo, string $assetPrefix = '../imgs/assets_events'): string
{
    $preferences = evento_get_asset_preferences();
    return evento_find_asset_url('fondos', $preferences['backgrounds'][$tipo] ?? null, $assetPrefix);
}

function evento_get_reward_asset_url(string $tipo, string $assetPrefix = '../imgs/assets_events'): string
{
    $preferences = evento_get_asset_preferences();
    $rewardPreferences = $preferences['rewards'][$tipo] ?? [];

    $typeAsset = evento_find_asset_url($tipo, $rewardPreferences, $assetPrefix);
    if ($typeAsset !== '') {
        return $typeAsset;
    }

    $effectAsset = evento_find_asset_url('efectos', $rewardPreferences, $assetPrefix);
    if ($effectAsset !== '') {
        return $effectAsset;
    }

    return evento_find_asset_url('recompensas', $rewardPreferences, $assetPrefix);
}

function evento_get_character_asset_url(string $tipo, ?string $personaje = null, string $assetPrefix = '../imgs/assets_events'): string
{
    $preferences = evento_get_asset_preferences();
    $candidates = [];

    if ($personaje !== null && trim($personaje) !== '') {
        $candidates[] = $personaje;
    }

    foreach ($preferences['defaults'][$tipo] ?? [] as $defaultAsset) {
        $candidates[] = $defaultAsset;
    }

    return evento_find_asset_url($tipo, $candidates, $assetPrefix);
}

function evento_build_asset_manifest(string $assetPrefix = '../imgs/assets_events'): array
{
    $manifest = [
        'fondos' => evento_list_asset_urls('fondos', $assetPrefix),
        'efectos' => evento_list_asset_urls('efectos', $assetPrefix),
        'recompensas' => evento_list_asset_urls('recompensas', $assetPrefix),
        'tipos' => [],
    ];

    foreach (evento_get_supported_types() as $tipo) {
        $assets = evento_list_asset_urls($tipo, $assetPrefix);
        $characters = [];

        foreach ($assets as $assetUrl) {
            $characters[strtolower(pathinfo(rawurldecode($assetUrl), PATHINFO_FILENAME))] = $assetUrl;
        }

        $manifest['tipos'][$tipo] = [
            'assets' => $assets,
            'default_character' => evento_get_character_asset_url($tipo, null, $assetPrefix),
            'characters' => $characters,
            'background' => evento_get_background_url($tipo, $assetPrefix),
            'reward_asset' => evento_get_reward_asset_url($tipo, $assetPrefix),
        ];
    }

    return $manifest;
}

function evento_format_value($value, string $suffix = ''): string
{
    if (is_float($value)) {
        $formatted = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    } else {
        $formatted = (string) $value;
    }

    return trim($formatted . ' ' . $suffix);
}

function evento_humanize_remaining_time(?string $fechaInicio, ?string $fechaFin, bool $preview = false): string
{
    if ($preview || !$fechaFin) {
        return '2 dias restantes';
    }

    $now = time();
    $start = $fechaInicio ? strtotime($fechaInicio) : null;
    $end = strtotime($fechaFin);

    if ($start && $start > $now) {
        $days = (int) ceil(($start - $now) / 86400);
        return 'Empieza en ' . max(1, $days) . ' dia' . ($days === 1 ? '' : 's');
    }

    if ($end < $now) {
        return 'Evento finalizado';
    }

    $remaining = $end - $now;
    $days = (int) floor($remaining / 86400);
    if ($days >= 1) {
        return $days . ' dia' . ($days === 1 ? '' : 's') . ' restantes';
    }

    $hours = (int) ceil($remaining / 3600);
    return max(1, $hours) . ' hora' . ($hours === 1 ? '' : 's') . ' restantes';
}

function evento_get_timeline_section(array $evento): string
{
    $now = time();
    $start = !empty($evento['fecha_inicio']) ? strtotime($evento['fecha_inicio']) : null;
    $end = !empty($evento['fecha_fin']) ? strtotime($evento['fecha_fin']) : null;

    if ($start && $end && $start <= $now && $end >= $now) {
        return 'activos';
    }

    if ($start && $start > $now) {
        return 'futuros';
    }

    return 'pasados';
}

function evento_get_status_label(array $evento): string
{
    $section = evento_get_timeline_section($evento);
    $activo = !empty($evento['activo']);

    if ($section === 'activos') {
        return $activo ? 'Activo' : 'Pausado';
    }

    if ($section === 'futuros') {
        return $activo ? 'Programado' : 'Borrador';
    }

    return 'Finalizado';
}

function evento_compare_for_admin(array $left, array $right): int
{
    $rankMap = ['activos' => 0, 'futuros' => 1, 'pasados' => 2];
    $leftSection = evento_get_timeline_section($left);
    $rightSection = evento_get_timeline_section($right);

    $sectionCompare = ($rankMap[$leftSection] ?? 9) <=> ($rankMap[$rightSection] ?? 9);
    if ($sectionCompare !== 0) {
        return $sectionCompare;
    }

    $leftStart = strtotime($left['fecha_inicio'] ?? '') ?: 0;
    $rightStart = strtotime($right['fecha_inicio'] ?? '') ?: 0;
    $leftEnd = strtotime($left['fecha_fin'] ?? '') ?: 0;
    $rightEnd = strtotime($right['fecha_fin'] ?? '') ?: 0;

    if ($leftSection === 'activos') {
        return $leftEnd <=> $rightEnd;
    }

    if ($leftSection === 'futuros') {
        return $leftStart <=> $rightStart;
    }

    return $rightEnd <=> $leftEnd;
}

function evento_build_description(string $tipo, string $nombre, array $config): string
{
    return match ($tipo) {
        'libro' => 'Gana XP respondiendo preguntas',
        'racha' => 'Responde seguidas sin fallar',
        'recompensas' => 'Abre cofres y reclama bonus',
        'conocimiento' => 'Pon a prueba tu sabiduria',
        'diarios' => 'Completa el desafio diario',
        'clanes' => 'Juega con tu clan y suma puntos',
        default => 'Participa y gana recompensas',
    };
}

function evento_build_reward_text(string $tipo, array $config): string
{
    switch ($tipo) {
        case 'libro':
            return 'XP x' . evento_format_value($config['bonus_xp'] ?? 2);
        case 'racha':
            return 'XP x' . evento_format_value($config['bonus_xp'] ?? 1.5);
        case 'recompensas':
            return evento_format_value($config['cofres'] ?? 3, 'cofres');
        case 'conocimiento':
            return evento_format_value($config['premio'] ?? 150, 'pts');
        case 'diarios':
            return evento_format_value($config['xp_diaria'] ?? 60, 'XP');
        case 'clanes':
            return evento_format_value($config['puntos'] ?? 300, 'pts');
        default:
            return 'Recompensas especiales';
    }
}

function evento_build_chip_rows(array $config): array
{
    $rows = [];

    foreach ($config as $key => $value) {
        $rows[] = [
            'label' => evento_labelize_key((string) $key),
            'value' => is_numeric($value) ? (string) $value : (string) $value,
        ];
    }

    return array_slice($rows, 0, 3);
}

function evento_build_banner_payload(array $evento, array $options = []): array
{
    $tipo = $evento['tipo'] ?? 'libro';
    $definition = evento_get_type_definition($tipo);
    $assetPrefix = $options['asset_prefix'] ?? '../imgs/assets_events';
    $preview = !empty($options['preview']);
    $resolvedConfig = evento_resolve_config($tipo, evento_decode_config($evento['configuracion'] ?? null));
    $personaje = trim((string) ($evento['personaje'] ?? ''));
    $fondo = trim((string) ($evento['fondo'] ?? ''));
    $section = evento_get_timeline_section($evento);
    $statusLabel = $preview ? 'Preview' : evento_get_status_label($evento);
    $isLive = $section === 'activos' && !empty($evento['activo']);
    $fontKey = evento_resolve_font_key($resolvedConfig['font_family'] ?? 'default');
    $fontOptions = evento_get_font_options();

    return [
        'type' => $tipo,
        'label' => $definition['label'],
        'eyebrow' => $definition['eyebrow'],
        'name' => trim((string) ($evento['nombre'] ?? 'Evento especial')) ?: 'Evento especial',
        'description' => evento_build_description($tipo, (string) ($evento['nombre'] ?? ''), $resolvedConfig),
        'reward' => evento_build_reward_text($tipo, $resolvedConfig),
        'button' => $definition['button'],
        'gradient_start' => $resolvedConfig['gradient_start'] ?? $definition['gradient'][0],
        'gradient_end' => $resolvedConfig['gradient_end'] ?? $definition['gradient'][1],
        'accent' => $definition['accent'],
        'font_family_key' => $fontKey,
        'font_family_css' => $fontOptions[$fontKey]['css'] ?? $fontOptions['default']['css'],
        'text_color' => evento_sanitize_hex_color($resolvedConfig['text_color'] ?? '#ffffff', '#ffffff'),
        'text_muted_color' => evento_sanitize_hex_color($resolvedConfig['text_muted_color'] ?? '#e2e8f0', '#e2e8f0'),
        'background_blur' => evento_sanitize_blur($resolvedConfig['background_blur'] ?? 2, 2.0),
        'text_scale' => evento_sanitize_text_scale($resolvedConfig['text_scale'] ?? 1, 1.0),
        'title_scale' => evento_sanitize_element_scale($resolvedConfig['title_scale'] ?? 1, 1.0),
        'description_scale' => evento_sanitize_element_scale($resolvedConfig['description_scale'] ?? 1, 1.0),
        'meta_scale' => evento_sanitize_element_scale($resolvedConfig['meta_scale'] ?? 1, 1.0),
        'reward_scale' => evento_sanitize_element_scale($resolvedConfig['reward_scale'] ?? 1, 1.0),
        'title_stroke_width' => evento_sanitize_stroke_width($resolvedConfig['title_stroke_width'] ?? 0, 0.0),
        'title_stroke_color' => evento_sanitize_hex_color($resolvedConfig['title_stroke_color'] ?? '#000000', '#000000'),
        'background_url' => evento_resolve_background_url($fondo, $tipo, $assetPrefix),
        'character_url' => evento_get_character_asset_url($tipo, $personaje, $assetPrefix),
        'reward_asset_url' => evento_get_reward_asset_url($tipo, $assetPrefix),
        'time_text' => evento_humanize_remaining_time($evento['fecha_inicio'] ?? null, $evento['fecha_fin'] ?? null, $preview),
        'status_text' => $statusLabel,
        'button_default' => $isLive ? 'JUGAR' : 'VER MAS',
        'is_live' => $isLive,
        'section' => $section,
        'dates' => [
            'start' => !empty($evento['fecha_inicio']) ? date('d/m/Y H:i', strtotime($evento['fecha_inicio'])) : '--',
            'end' => !empty($evento['fecha_fin']) ? date('d/m/Y H:i', strtotime($evento['fecha_fin'])) : '--',
        ],
        'config_rows' => evento_build_chip_rows($resolvedConfig),
        'personaje' => $personaje,
        'fondo' => $fondo,
    ];
}

function renderEventoBanner(array $evento, array $options = []): string
{
    $payload = evento_build_banner_payload($evento, $options);
    $actionsHtml = $options['actions_html'] ?? '';
    $extraClass = trim((string) ($options['class'] ?? ''));
    $buttonText = trim((string) ($options['button_text'] ?? $payload['button_default']));
    $mode = $options['mode'] ?? 'list';
    $detailUrl = trim((string)($options['detail_url'] ?? ''));
    $hasBackgroundImage = $payload['background_url'] !== '';
    $bgImageCss = $hasBackgroundImage
        ? "url('" . str_replace("'", "\\'", $payload['background_url']) . "')"
        : 'none';
    $gradientCss = $hasBackgroundImage
        ? 'none'
        : 'linear-gradient(135deg, var(--event-start), var(--event-end))';
    $articleClass = trim('event-banner event-banner--' . $payload['type'] . ' event-banner--' . $payload['section'] . ($hasBackgroundImage ? ' event-banner--with-image' : '') . ' ' . $extraClass);
    $bgBlurCss = number_format((float) ($payload['background_blur'] ?? 2.0), 1, '.', '') . 'px';
    $textScaleCss = number_format((float) ($payload['text_scale'] ?? 1.0), 2, '.', '');

    ob_start();
    ?>
    <article class="<?= htmlspecialchars($articleClass) ?>" style="--event-start: <?= htmlspecialchars($payload['gradient_start']) ?>; --event-end: <?= htmlspecialchars($payload['gradient_end']) ?>; --event-accent: <?= htmlspecialchars($payload['accent']) ?>; --event-bg-image: <?= htmlspecialchars($bgImageCss) ?>; --event-gradient-image: <?= htmlspecialchars($gradientCss) ?>; --event-bg-blur: <?= htmlspecialchars($bgBlurCss) ?>; --event-font-family: <?= htmlspecialchars($payload['font_family_css']) ?>; --event-text-color: <?= htmlspecialchars($payload['text_color']) ?>; --event-muted-color: <?= htmlspecialchars($payload['text_muted_color']) ?>; --event-text-scale: <?= htmlspecialchars($textScaleCss) ?>; --event-title-scale: <?= htmlspecialchars(number_format((float)$payload['title_scale'], 2, '.', '')) ?>; --event-description-scale: <?= htmlspecialchars(number_format((float)$payload['description_scale'], 2, '.', '')) ?>; --event-meta-scale: <?= htmlspecialchars(number_format((float)$payload['meta_scale'], 2, '.', '')) ?>; --event-reward-scale: <?= htmlspecialchars(number_format((float)$payload['reward_scale'], 2, '.', '')) ?>; --event-title-stroke: <?= htmlspecialchars(number_format((float)$payload['title_stroke_width'], 1, '.', '')) ?>px; --event-title-stroke-color: <?= htmlspecialchars($payload['title_stroke_color']) ?>;">
        <div class="event-banner__overlay"></div>

        <div class="event-banner__character">
            <?php if ($payload['character_url']): ?>
                <img src="<?= htmlspecialchars($payload['character_url']) ?>" alt="<?= htmlspecialchars($payload['name']) ?>">
            <?php else: ?>
                <div class="event-banner__character-fallback"><?= htmlspecialchars(substr($payload['label'], 0, 1)) ?></div>
            <?php endif; ?>
        </div>

        <div class="event-banner__content">
            <h3 class="event-banner__title"><?= htmlspecialchars($payload['name']) ?></h3>
            <p class="event-banner__description"><?= htmlspecialchars($payload['description']) ?></p>
        </div>

        <div class="event-banner__reward">
            <span class="event-banner__reward-label">Recompensa</span>
            <div class="event-banner__reward-icons">
                <?php
                $imgBase = dirname($options['asset_prefix'] ?? '../imgs/assets_events') . '/';
                $config = evento_decode_config($evento['configuracion'] ?? null);
                
                $xpVal = (float)($config['bonus_xp'] ?? 0);
                if ($xpVal <= 0 && $payload['type'] === 'libro') $xpVal = 2; // Default
                $puntosVal = (int)($config['puntos'] ?? 0);
                
                if ($xpVal > 0 && $puntosVal > 0) {
                    // Nueva imagen combinada
                    echo '<img src="'.$imgBase.'puntXP.png" alt="Puntos y XP">';
                } elseif ($xpVal > 0) {
                    // Solo XP: Renderizar iconos según multiplicador (máx 3)
                    $xpCount = min(3, (int)round($xpVal));
                    for($i=0; $i<$xpCount; $i++) {
                        echo '<img src="'.$imgBase.'xp.png" alt="XP">';
                    }
                } elseif ($puntosVal > 0) {
                    // Solo Puntos
                    echo '<img src="'.$imgBase.'puntos.png" alt="Pts">';
                }
                ?>
            </div>
            <strong class="event-banner__reward-value"><?= htmlspecialchars($payload['reward']) ?></strong>
        </div>

        <div class="event-banner__time">
            <i class="fas fa-hourglass-half"></i> <?= htmlspecialchars($payload['time_text']) ?>
        </div>

        <?php if ($detailUrl !== ''): ?>
            <a href="<?= htmlspecialchars($detailUrl) ?>" class="event-banner__button event-banner__button--<?= htmlspecialchars($mode) ?> <?= $payload['is_live'] ? 'event-banner__button--live' : 'event-banner__button--more' ?>"><?= htmlspecialchars($buttonText) ?></a>
        <?php else: ?>
            <button type="button" class="event-banner__button event-banner__button--<?= htmlspecialchars($mode) ?> <?= $payload['is_live'] ? 'event-banner__button--live' : 'event-banner__button--more' ?>"><?= htmlspecialchars($buttonText) ?></button>
        <?php endif; ?>
        <?= $actionsHtml ?>
    </article>
    <?php

    return trim(ob_get_clean());
}

function renderEventoLibro(array $evento, array $options = []): string
{
    $evento['tipo'] = 'libro';
    return renderEventoBanner($evento, $options);
}

function renderEventoRacha(array $evento, array $options = []): string
{
    $evento['tipo'] = 'racha';
    return renderEventoBanner($evento, $options);
}

function renderEventoRecompensas(array $evento, array $options = []): string
{
    $evento['tipo'] = 'recompensas';
    return renderEventoBanner($evento, $options);
}

function renderEventoConocimiento(array $evento, array $options = []): string
{
    $evento['tipo'] = 'conocimiento';
    return renderEventoBanner($evento, $options);
}

function renderEventoDiarios(array $evento, array $options = []): string
{
    $evento['tipo'] = 'diarios';
    return renderEventoBanner($evento, $options);
}

function renderEventoClanes(array $evento, array $options = []): string
{
    $evento['tipo'] = 'clanes';
    return renderEventoBanner($evento, $options);
}

function render_evento_por_tipo(array $evento, array $options = []): string
{
    return match ($evento['tipo'] ?? '') {
        'libro' => renderEventoLibro($evento, $options),
        'racha' => renderEventoRacha($evento, $options),
        'recompensas' => renderEventoRecompensas($evento, $options),
        'conocimiento' => renderEventoConocimiento($evento, $options),
        'diarios', 'diario' => renderEventoDiarios($evento, $options),
        'clanes' => renderEventoClanes($evento, $options),
        default => renderEventoBanner($evento, $options),
    };
}

function evento_render_shared_styles(): string
{
    return <<<'CSS'
/* CONTENEDOR PRINCIPAL DEL BANNER */
.event-banner {
    position: relative;
    display: grid;
    grid-template-columns: 165px minmax(0, 1fr) 145px; /* ESTO AJUSTA EL ANCHO DE LAS COLUMNAS (Personaje | Contenido | Recompensa) */
    grid-template-rows: 1fr auto;
    grid-template-areas:
        "character content reward"
        "character time action";
    align-items: stretch;
    gap: 10px;
    padding: 12px;
    min-height: 210px; /* ESTO AJUSTA EL ALTO MÍNIMO DEL BANNER */
    max-height: 250px; /* ESTO AJUSTA EL ALTO MÁXIMO DEL BANNER */
    border-radius: 22px;
    overflow: hidden;
    isolation: isolate;
    background-color: #0f172a;
    background-image: var(--event-bg-image, none), var(--event-gradient-image, linear-gradient(135deg, var(--event-start), var(--event-end)));
    background-size: cover, cover;
    background-position: center, center;
    background-repeat: no-repeat, no-repeat;
    color: var(--event-text-color, #fff);
    font-family: var(--event-font-family, "Segoe UI", Arial, sans-serif);
    box-shadow: 0 14px 28px rgba(15, 23, 42, 0.18);
    border: 1px solid rgba(255, 255, 255, 0.16);
    transition: transform 0.22s ease, box-shadow 0.22s ease;
}
.event-banner:hover {
    transform: scale(1.01);
    box-shadow: 0 18px 34px rgba(15, 23, 42, 0.24);
}

/* IMAGEN DE FONDO Y CAPA DE COLOR */
.event-banner__bg,
.event-banner__overlay {
    position: absolute;
    inset: 0;
}
.event-banner__bg {
    background-size: cover;
    background-position: center;
    opacity: var(--event-bg-opacity, 0.78);
}
.event-banner__overlay {
    background:
        radial-gradient(circle at top left, rgba(255,255,255,0.12), transparent 34%),
        linear-gradient(135deg, rgba(0,0,0,0.03), rgba(0,0,0,0.16));
}
.event-banner--with-image .event-banner__overlay {
    background: rgba(0, 0, 0, 0.12);
    -webkit-backdrop-filter: blur(var(--event-bg-blur, 2px));
    backdrop-filter: blur(var(--event-bg-blur, 2px));
}
.event-banner > * {
    position: relative;
    z-index: 1;
}

/* CONTENEDOR DEL PERSONAJE (Izquierda) */
.event-banner__character {
    grid-area: character;
    display: grid;
    align-items: center;
    justify-items: center;
    
}

/* AQUÍ SE AJUSTA EL TAMAÑO DE LA IMAGEN DEL PERSONAJE */
.event-banner__character img {
    width: auto;
    max-width: 155px;  /* <--- ESTA LÍNEA AJUSTA EL ANCHO DEL PERSONAJE EN EL BANNER */
    max-height: 200px; /* <--- ESTA LÍNEA AJUSTA EL ALTO DEL PERSONAJE EN EL BANNER */
    object-fit: contain;
    filter: drop-shadow(0 10px 18px rgba(0,0,0,0.28));
}

/* TAMAÑO DE LOS ICONOS DE RECOMPENSA (XP, Puntos, puntXP) */
.event-banner__reward-icons img {
    width: auto;
    height: 50px; /* <--- ESTA LÍNEA AJUSTA EL TAMAÑO DE LA RECOMPENSA DENTRO DEL BANNER */
    object-fit: contain;
}

/* CIRCULO CON LETRA SI NO HAY IMAGEN */
.event-banner__character-fallback {
    width: 72px;
    height: 72px;
    border-radius: 20px;
    display: grid;
    place-items: center;
    font-size: 1.8rem;
    font-weight: 800;
    background: rgba(255,255,255,0.18);
    border: 1px solid rgba(255,255,255,0.28);
}

/* BLOQUE CENTRAL: TÍTULO Y DESCRIPCIÓN */
.event-banner__content {
    grid-area: content;
    display: grid;
    align-content: center;
    gap: 4px;
    min-width: 0;
}
.event-banner__topline,
.event-banner__meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

/* PEQUEÑAS ETIQUETAS (CHIPS) */
.event-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 8px;
    border-radius: 999px;
    background: rgba(255,255,255,0.12);
    border: 1px solid rgba(255,255,255,0.18);
    font-size: calc(0.62rem * var(--event-text-scale, 1));
    font-weight: 700;
}
.event-chip--status {
    background: rgba(255,255,255,0.22);
    color: #fff7d1;
}
.event-chip--time {
    background: rgba(15, 23, 42, 0.16);
}

/* TÍTULO DEL EVENTO */
.event-banner__title {
    margin: 0 0 6px;
    font-size: calc(1.2rem * var(--event-text-scale, 1) * var(--event-title-scale, 1));
    line-height: 1.15;
    font-weight: 800;
    color: var(--event-text-color, #fff);
    -webkit-text-stroke: var(--event-title-stroke, 0px) var(--event-title-stroke-color, #000000);
}

/* TEXTO DE DESCRIPCIÓN */
.event-banner__description {
    margin: 0;
    color: var(--event-muted-color, rgba(255,255,255,0.92));
    font-size: calc(0.75rem * var(--event-text-scale, 1) * var(--event-description-scale, 1));
    white-space: nowrap;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* METADATOS (TIEMPO RESTANTE, PERSONAJE, ETC) */
.event-banner__meta span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--event-muted-color, rgba(255,255,255,0.92));
    font-size: calc(0.7rem * var(--event-text-scale, 1) * var(--event-meta-scale, 1));
    font-weight: 700;
    padding: 0;
    border-radius: 999px;
    background: transparent;
    border: 0;
}

/* TEXTO DEL RELOJ (Debajo del personaje) */
.event-banner__time {
    grid-area: time;
    display: flex;
    align-items: flex-end;
    gap: 6px;
    font-size: calc(0.72rem * var(--event-text-scale, 1) * var(--event-meta-scale, 1));
    font-weight: 800;
    color: var(--event-muted-color, rgba(255,255,255,0.9));
    padding-bottom: 5px;
}

/* CAJA DE RECOMPENSA (Derecha) */
.event-banner__reward {
    grid-area: reward;
    display: grid;
    align-content: center;
    justify-items: center;
    gap: 4px;
    padding: 6px;
    min-width: 0;
    min-height: 100%;
    border-radius: 16px;
    background: rgba(255,255,255,0.16);
    border: 1px solid rgba(255,255,255,0.18);
    backdrop-filter: blur(10px);
}

/* CONTENEDOR DE ICONOS DENTRO DE LA RECOMPENSA */
.event-banner__reward-icons {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 3px;
    margin-bottom: 2px;
}

/* ETIQUETAS DE LA RECOMPENSA */
.event-banner__reward-label {
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-size: calc(0.54rem * var(--event-text-scale, 1) * var(--event-reward-scale, 1));
    color: var(--event-muted-color, rgba(255,255,255,0.82));
    text-align: center;
}
.event-banner__reward-value {
    font-size: calc(0.76rem * var(--event-text-scale, 1) * var(--event-reward-scale, 1));
    line-height: 1.1;
    font-weight: 800;
    text-align: center;
    color: var(--event-text-color, #fff);
}

/* BOTÓN DE ACCIÓN (Jugar / Ver más) */
.event-banner__button {
    grid-area: action;
    align-self: center;
    border: 0;
    width: 100%;
    border-radius: 999px;
    padding: 8px;
    font-weight: 800;
    font-size: calc(0.75rem * var(--event-text-scale, 1));
    background: linear-gradient(135deg, #fff4d3, #ffd166);
    color: #402300;
    box-shadow: 0 6px 14px rgba(0,0,0,0.16);
    text-decoration: none;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    cursor: pointer;
}
.event-banner__button--list {
    pointer-events: none;
}
.event-banner__button--live {
    background: linear-gradient(135deg, #ffe07a, #ffb703);
    color: #513000;
}
.event-banner__button--more {
    background: linear-gradient(135deg, #c8f169, #67c23a);
    color: #163400;
}

/* BOTONES DE ADMINISTRADOR DENTRO DEL JUEGO */
.event-admin-actions {
    grid-column: 2 / 4;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 4px;
    justify-content: flex-start;
}
.event-admin-actions .btn {
    border-radius: 999px;
    font-weight: 700;
    font-size: calc(0.68rem * var(--event-text-scale, 1));
    padding: 6px 10px;
}
/* RESPONSIVO PARA PANTALLAS MEDIANAS */
@media (max-width: 1100px) {
    .event-banner {
        grid-template-columns: 74px 1fr 96px;
        grid-template-areas:
            "character content reward"
            "character action action";
        min-height: 118px;
        max-height: 134px;
    }
}
/* RESPONSIVO PARA MÓVILES */
@media (max-width: 767px) {
    .event-banner {
        grid-template-columns: 130px 1fr 130px; /* Ajuste de columnas en móvil */
        grid-template-areas:
            "character content reward"
            "character time action";
        gap: 8px;
        padding: 10px;
        min-height: 190px; /* Altura en móvil */
    }
    .event-banner__character {
        min-height: 0;
    }
    .event-banner__character img {
        max-width: 120px;
        max-height: 180px;
    }
    .event-banner__reward {
        padding: 7px 6px;
    }
    .event-banner__title {
        font-size: calc(0.88rem * var(--event-text-scale, 1));
    }
    .event-banner__description {
        font-size: calc(0.68rem * var(--event-text-scale, 1));
    }
    .event-banner__meta span {
        font-size: calc(0.66rem * var(--event-text-scale, 1));
    }
}
CSS;
}

function evento_get_frontend_catalog(string $assetPrefix = '../imgs/assets_events'): array
{
    $catalog = [];
    $definitions = evento_get_type_definitions();
    $assets = evento_build_asset_manifest($assetPrefix);

    foreach ($definitions as $tipo => $definition) {
        $catalog[$tipo] = [
            'label' => $definition['label'],
            'eyebrow' => $definition['eyebrow'],
            'button' => $definition['button'],
            'gradient' => $definition['gradient'],
            'accent' => $definition['accent'],
            'default_config' => $definition['default_config'],
            'fields' => $definition['fields'],
            'background' => $assets['tipos'][$tipo]['background'] ?? '',
            'reward_asset' => $assets['tipos'][$tipo]['reward_asset'] ?? '',
            'default_character' => $assets['tipos'][$tipo]['default_character'] ?? '',
            'characters' => $assets['tipos'][$tipo]['characters'] ?? [],
        ];
    }

    return $catalog;
}

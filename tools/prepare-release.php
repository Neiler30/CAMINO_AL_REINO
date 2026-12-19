<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../app/release.php';

function prepare_publication(array $previous, array $campaign, array $args): array {
    $type = $args['type'] ?? '';
    if (!in_array($type, ['content','patch','minor','major'], true)) {
        throw new InvalidArgumentException('Elige --type=content, patch, minor o major.');
    }
    $books = array_column($campaign['books'], 'levels', 'name');
    $gained = $campaign['questions'] - $previous['questions'];
    $complete = $changed = $details = [];
    foreach ($previous['books'] as $name=>$count) {
        if (($books[$name] ?? 0) < $count) throw new RuntimeException("Revisa la reducción de niveles en $name.");
    }
    foreach ($books as $name=>$count) {
        $new = $count - ($previous['books'][$name] ?? 0);
        if (!$new) continue;
        $changed[] = $name;
        if ($count === $campaign['perBook']) $complete[] = $name;
        $details[] = "$name · +$new ".($new === 1 ? 'nivel' : 'niveles')." ($count de ".$campaign['perBook'].')';
    }
    if ($gained > 0) $details[] = number_format($gained,0,',','.').' preguntas nuevas con su explicación.';
    $challenges = $campaign['challenges'];
    $questions = $campaign['questions'];
    $campaignChanged = $changed || $gained !== 0 || $challenges !== $previous['challenges'];
    $editorial = $type === 'content' || $campaignChanged || isset($args['editorial']);
    [$major,$minor,$patch] = array_map('intval', explode('.', $previous['version']));
    $version = match ($type) {
        'major' => ($major + 1).'.0.0',
        'minor' => $major.'.'.($minor + 1).'.0',
        'patch' => "$major.$minor.".($patch + 1),
        'content' => $previous['version'],
    };
    $id = $previous['id'] + 1;
    $revision = $previous['revision'] + (int)$editorial;
    $date = (new DateTimeImmutable('now',new DateTimeZone('America/Bogota')))->format('Y-m-d');
    $components = array_filter(explode(',', $args['areas'] ?? ''));
    // Una tanda exclusiva de Sala conserva la última revisión de los libros.
    if ($campaignChanged || ($editorial && !in_array('rooms', $components, true))) $components[] = 'campaign';
    $components = array_values(array_unique($components));
    if (!$components || array_diff($components,array_keys(CAR_COMPONENTS))) {
        throw new InvalidArgumentException('Indica --areas con las secciones modificadas, separadas por comas.');
    }
    $title = trim($args['title'] ?? '');
    $summary = trim($args['summary'] ?? '');
    if ($complete) {
        $list = implode(', ', $complete);
        $title = $title ?: (count($complete) === 1 ? "¡$list ya está completo!" : '¡Más libros completos en el Camino!');
        $summary = $summary ?: "Ya puedes recorrer todos los niveles de $list. Vuelve al mapa y continúa la historia desde donde la dejaste.";
    } elseif ($changed) {
        $title = $title ?: 'Nuevos niveles en '.implode(', ', $changed);
        $summary = $summary ?: 'La historia continúa. Abre el Camino y descubre las preguntas que hemos añadido a tu aventura.';
    }
    $changes = array_merge($details, array_filter(array_map('trim', (array)($args['change'] ?? []))));
    if (!$title || !$summary || !$changes) throw new InvalidArgumentException('Faltan --title, --summary o --change.');
    $image = $args['image'] ?? 'imgs/mobile/dispatch-v1.webp';
    if (!preg_match('~^imgs/(?:[a-zA-Z0-9_-]+/)+[a-zA-Z0-9_-]+\.webp$~D',$image) || !is_file(__DIR__.'/../'.$image)) {
        throw new InvalidArgumentException('Se necesita un WebP local en imgs/.');
    }
    $entry = compact('id','version','revision','type','date','title','summary','image','changes','components','books','questions','challenges');
    if (isset($args['guide'])) $entry['destination'] = 'guide';
    return $entry;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) return;
$args = getopt('', ['type:', 'title:', 'summary:', 'change:', 'image:', 'areas:', 'save', 'editorial', 'guide']);
if (!$args) {
    echo "php tools/prepare-release.php --type=content [--save]\n",
         "Opciones y publicación segura en docs/RELEASES.md\n";
    exit;
}
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/content_progress.php';
$report = content_scan($conn);
$campaign = content_public_campaign($report);
$history = car_releases();
if (!$history) throw new RuntimeException('Revisa el historial antes de continuar.');
$entry = prepare_publication(car_current_release(), $campaign, $args);
$flags = JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR;
echo json_encode($entry,$flags)."\n";
if (!isset($args['save'])) exit("Vista previa. No se modificaron archivos ni se enviaron avisos.\n");
$history[] = $entry;
$path = __DIR__.'/../data/releases.json';
$json = json_encode(array_values($history),$flags)."\n";
content_publish_campaign($report);
if (json_decode(file_get_contents(__DIR__.'/../data/public-campaign.json'),true) !== $campaign) {
    throw new RuntimeException('No se actualizó la ficha de campaña.');
}
if (file_put_contents($path.'.tmp',$json,LOCK_EX) !== strlen($json) || !rename($path.'.tmp',$path)) {
    throw new RuntimeException('No se pudo guardar la publicación.');
}
echo "Preparada en local. Activa data/releases.json al final del despliegue autorizado.\n";

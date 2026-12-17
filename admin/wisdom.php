<?php
declare(strict_types=1);
require_once __DIR__ . '/../php/includes/db.php';
require_once __DIR__ . '/../php/includes/auth.php';
require_once __DIR__ . '/../php/includes/player_identity.php';
require_once __DIR__ . '/../php/includes/wisdom.php';
header_remove('Access-Control-Allow-Origin');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');

function wisdom_reply(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!auth_is_admin($conn) || !identity_same_origin()) wisdom_reply(['error'=>'Acceso denegado.'], 403);
$write = $_SERVER['REQUEST_METHOD'] === 'POST';
if (!$write && $_SERVER['REQUEST_METHOD'] !== 'GET') wisdom_reply(['error'=>'Método inválido.'], 405);
$slug = $_GET['book'] ?? '';
$book = is_string($slug) ? (array_column(questions_book_catalog(), null, 'slug')[$slug] ?? null) : null;
if (!$book) wisdom_reply(['error'=>'Libro desconocido.'], 400);
$info = ['goal'=>wisdom_goal($book['order']), 'planned'=>array_sum(content_plan($book['order'])), 'book'=>$slug];
$path = wisdom_path($book);
if (!$path) wisdom_reply($info + ['errors'=>['Todavía no hay un archivo de preguntas para este libro.']], $write ? 422 : 200);

if ($write) {
    if (!hash_equals(identity_csrf(), $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) wisdom_reply(['error'=>'Actualiza la página para continuar.'], 403);
    $draft = json_decode(file_get_contents('php://input'), true);
    if (!is_array($draft['changes'] ?? null) || !$draft['changes']) wisdom_reply(['error'=>'Faltan los cambios.'], 400);
    // Keep this handle until request shutdown, even across replacement of the JSON.
    $lock = @fopen(sys_get_temp_dir() . '/camino-wisdom-' . hash('sha256', $path) . '.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) wisdom_reply(['error'=>'El archivo está ocupado.'], 503);
}
$raw = @file_get_contents($path);
$data = json_decode((string)$raw, true);
if (!is_array($data)) wisdom_reply($info + ['errors'=>['No se puede leer el JSON. ' . json_last_error_msg()]], $write ? 422 : 200);
if ($write) {
    if (($draft['revision'] ?? '') !== hash('sha256', $raw)) wisdom_reply(['error'=>'El libro ha cambiado. Recarga los datos antes de publicar.'], 409);
    $pending = $draft['changes'];
    for ($n=1; $n<=30; $n++) {
        if (!is_array($data['levels'][$n]['questions'] ?? null)) continue;
        foreach ($data['levels'][$n]['questions'] as &$q) {
            $id = $q['referencia'] ?? null;
            if (!is_string($id) || !isset($pending[$id])) continue;
            $fields = $pending[$id];
            if (!is_bool($fields['is_wisdom_challenge'] ?? null) ||
                !in_array($fields['difficulty'] ?? null, WISDOM_DIFFICULTIES, true)) {
                wisdom_reply(['error'=>'Marca o dificultad inválida.'], 422);
            }
            foreach (['difficulty'=>'standard','is_wisdom_challenge'=>false] as $key=>$default) {
                if ($fields[$key] === $default) unset($q[$key]);
                else $q[$key] = $fields[$key];
            }
            unset($pending[$id]);
        }
        unset($q);
    }
    if ($pending) wisdom_reply(['error'=>'Hay referencias sin identificar.'], 422);
}
$audit = wisdom_audit($book, $data);
$errors = $audit['errors'];
if (!$errors) {
    $info['validatedLevels'] = count(array_filter($data['levels'], static fn($section) => !empty($section['questions'])));
}
if (!$errors) $errors = array_values(wisdom_alignment($conn, $slug, $data, range(1, 30)));
if ($write) {
    if ($errors) wisdom_reply(['error'=>$errors[0], 'errors'=>$errors], 422);
    $raw = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    $tmp = @tempnam(dirname($path), 'wc-');
    if (!$tmp || realpath(dirname($tmp)) !== realpath(dirname($path)) ||
        @file_put_contents($tmp, $raw) !== strlen($raw) || !@rename($tmp, $path)) {
        if ($tmp) @unlink($tmp);
        wisdom_reply(['error'=>'No se pudo escribir el libro. Revisa los permisos de la carpeta de preguntas.'], 500);
    }
    require_once __DIR__.'/../php/includes/content_progress.php';
    content_changed($conn);
}
wisdom_reply($info + ['revision'=>hash('sha256', $raw), 'levels'=>$data['levels'] ?? [], 'errors'=>$errors]);
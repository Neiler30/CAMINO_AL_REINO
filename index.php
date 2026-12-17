<?php
declare(strict_types=1);

$routes = require __DIR__.'/app/routes.php';
$path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
if (str_ends_with($path, '/eventos/detalle') || str_ends_with($path, '/eventos/evento_detalle.php')) {
    if (str_ends_with($path, '.php') && in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
        $query = $_SERVER['QUERY_STRING'] ?? '';
        header('Location: ./detalle'.($query === '' ? '' : '?'.$query), true, 302);
        exit;
    }
    require __DIR__.'/app/eventos/evento_detalle.php';
    exit;
}
$slug = basename($path);
$legacy = str_ends_with($slug, '.php');
if ($legacy) {
    $slug = substr($slug, 0, -4);
    if (in_array($slug, ['admin', 'reset_rewards', 'reset_all_progress'], true)) {
        header('Location: '.($slug === 'admin' ? 'admin/' : 'admin/reset-progress'), true, 303);
        exit;
    }
    $slug = $slug === 'index' ? '' : array_search($slug, $routes, true);
} elseif (str_ends_with($path, '/')) {
    $slug = '';
}
if ($slug === false || ($slug !== '' && !isset($routes[$slug]))) {
    http_response_code(404);
    exit('Página no encontrada');
}
// Preserve old bookmarks, query strings and the method/body of existing forms.
if ($legacy && in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: ./'.$slug.($query === '' ? '' : '?'.$query), true, 302);
    exit;
}
$pageFile = $routes[$slug ?: 'entrar'];
require __DIR__.'/app/pages/'.$pageFile.'.php';

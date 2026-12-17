<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
$base = rtrim($argv[1] ?? 'http://localhost/juego','/').'/';
$routes = require __DIR__.'/../app/routes.php';
function verify_route(string $url,int $expected,string $suffix=''): void {
    global $base;
    $context = stream_context_create(['http'=>['follow_location'=>0, 'ignore_errors'=>true,'timeout'=>5]]);
    $response = file_get_contents($base.$url,false,$context);
    $headers = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : $http_response_header;
    $code = (int)explode(' ', $headers[0] ?? 'error 0')[1];
    $location = '';
    foreach ($headers as $line) if (stripos($line,'Location:')===0) $location=trim(substr($line,9));
    if ($code!==$expected || !str_ends_with($location,$suffix) || preg_match('/Fatal error|Warning:|Parse error/i',(string)$response))
        throw new RuntimeException("Ruta $url · HTTP $code · $location");
}
foreach ($routes as $slug=>$file) {
    if (!is_file(__DIR__.'/../app/pages/'.$file.'.php')) throw new RuntimeException($file);
    verify_route($file.'.php?x=1',302,$slug.'?x=1');
}
foreach (['','entrar','registro','info','descarga','documentacion'] as $route) verify_route($route,200);
foreach (['admin/','admin/usuarios','admin/dashboard'] as $route) verify_route($route,302,'entrar?next=admin');
verify_route('admin/usuarios.php?x=1',302,'admin/usuarios?x=1');
verify_route('eventos/evento_detalle.php?id=1',302,'detalle?id=1');
verify_route('ruta-inexistente',404);
foreach (['app/pages/login.php','php/includes/db.php','tests/routes.php','data/characters.json','data/releases.json'] as $route) verify_route($route,403);
echo "OK · Rutas públicas, compatibilidad, permisos y archivos internos.\n";

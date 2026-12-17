<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/evento_helpers.php';

evento_ensure_schema($conn);

$stmt = $conn->prepare("
    SELECT id, nombre, tipo, configuracion, fecha_inicio, fecha_fin, personaje, fondo, activo
    FROM eventos
    WHERE activo = 1
      AND fecha_inicio <= NOW()
      AND fecha_fin >= NOW()
    ORDER BY fecha_inicio DESC
    LIMIT 1
");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['activo' => false]);
    exit;
}

$evento = $result->fetch_assoc();
$config = evento_decode_config($evento['configuracion'] ?? '{}');
$banner = evento_build_banner_payload($evento, ['asset_prefix' => '../imgs/assets_events']);

echo json_encode([
    'activo' => true,
    'id' => (int) $evento['id'],
    'nombre' => $evento['nombre'],
    'tipo' => $evento['tipo'],
    'fecha_inicio' => $evento['fecha_inicio'],
    'fecha_fin' => $evento['fecha_fin'],
    'configuracion' => $config,
    'personaje' => $evento['personaje'] ?? null,
    'fondo' => $evento['fondo'] ?? null,
    'descripcion' => $banner['description'],
    'recompensa' => $banner['reward'],
    'estado' => $banner['status_text'],
    'asset_personaje' => $banner['character_url'],
    'asset_fondo' => $banner['background_url'],
    'asset_recompensa' => $banner['reward_asset_url'],
]);

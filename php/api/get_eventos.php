<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/evento_helpers.php';

evento_ensure_schema($conn);

$stmt = $conn->prepare("
    SELECT id, nombre, tipo, activo, fecha_inicio, fecha_fin, configuracion, personaje, fondo
    FROM eventos WHERE activo=1 AND fecha_fin>NOW()
");
$stmt->execute();
$result = $stmt->get_result();
$eventos = [];

while ($row = $result->fetch_assoc()) {
    $config = evento_decode_config($row['configuracion'] ?? '{}');
    $banner = evento_build_banner_payload($row, ['asset_prefix' => '../imgs/assets_events']);

    $eventos[] = [
        'id' => (int) $row['id'],
        'nombre' => $row['nombre'],
        'tipo' => $row['tipo'],
        'activo' => (bool) $row['activo'],
        'fecha_inicio' => $row['fecha_inicio'],
        'fecha_fin' => $row['fecha_fin'],
        'configuracion' => $config,
        'personaje' => $row['personaje'] ?? null,
        'fondo' => $row['fondo'] ?? null,
        'estado' => $banner['status_text'],
        'seccion' => $banner['section'],
        'descripcion' => $banner['description'],
        'recompensa' => $banner['reward'],
        'asset_personaje' => $banner['character_url'],
        'asset_fondo' => $banner['background_url'],
        'asset_recompensa' => $banner['reward_asset_url'],
    ];
}

usort($eventos, function (array $left, array $right): int {
    return evento_compare_for_admin($left, $right);
});

echo json_encode(['success' => true, 'eventos' => $eventos]);

<?php
/**
 * SCRIPT DE VERIFICACIÓN DE INTEGRACIÓN - SISTEMA SOCIAL
 * Verifica que todos los componentes estén correctamente instalados
 */

session_start();
require_once 'php/includes/db.php';

// Recolectar resultados de validación
$checks = array();

// 1. Verificar archivos necesarios
$files_to_check = array(
    'js/social.js' => 'JavaScript Client',
    'css/social.css' => 'CSS Styles',
    'app/pages/social.php' => 'Social Page',
    'includes/social_components.php' => 'Social Components',
    'php/includes/social_helpers.php' => 'Social Helpers',
    'SOCIAL_SYSTEM_INTEGRATION_COMPLETE.md' => 'Documentation'
);

foreach ($files_to_check as $file => $name) {
    $checks[$name] = array(
        'status' => file_exists($file) ? 'success' : 'error',
        'message' => file_exists($file) ? "✅ Archivo existe: $file" : "❌ Archivo NO ENCONTRADO: $file"
    );
}

// 2. Verificar API endpoints
$api_endpoints = array(
    'php/api/send_friend_request.php',
    'php/api/respond_friend_request.php',
    'php/api/get_friends.php',
    'php/api/remove_friend.php',
    'php/api/create_group.php',
    'php/api/get_groups.php',
    'php/api/get_group_members.php',
    'php/api/leave_group.php',
    'php/api/kick_member.php',
    'php/api/invite_to_group.php',
    'php/api/respond_group_invitation.php',
    'php/api/get_group_invitations.php'
);

$api_available = 0;
foreach ($api_endpoints as $endpoint) {
    if (file_exists($endpoint)) {
        $api_available++;
    }
}

$checks['API Endpoints'] = array(
    'status' => ($api_available === count($api_endpoints)) ? 'success' : 'warning',
    'message' => "✅ $api_available/" . count($api_endpoints) . " endpoints disponibles"
);

// 3. Verificar tablas en BD
$tables_to_check = array('friends', 'groups', 'group_members', 'group_invitations');
$tables_exists = array();

foreach ($tables_to_check as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    $tables_exists[$table] = $result && $result->num_rows > 0;
}

$tables_found = count(array_filter($tables_exists));
$checks['Database Tables'] = array(
    'status' => ($tables_found === count($tables_to_check)) ? 'success' : 'warning',
    'message' => "✅ $tables_found/" . count($tables_to_check) . " tablas encontradas"
);

// 4. Verificar estructura de tablas
if ($tables_exists['friends']) {
    $result = $conn->query("DESCRIBE friends");
    $columns = array();
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    $expected = array('id', 'requester_id', 'receiver_id', 'status', 'created_at');
    $missing = array_diff($expected, $columns);
    $checks['Friends Table Structure'] = array(
        'status' => empty($missing) ? 'success' : 'error',
        'message' => empty($missing) ? '✅ Estructura correcta' : '❌ Columnas faltantes: ' . implode(', ', $missing)
    );
}

if ($tables_exists['groups']) {
    $result = $conn->query("DESCRIBE groups");
    $columns = array();
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    $expected = array('id', 'name', 'description', 'leader_id', 'is_active', 'created_at');
    $missing = array_diff($expected, $columns);
    $checks['Groups Table Structure'] = array(
        'status' => empty($missing) ? 'success' : 'error',
        'message' => empty($missing) ? '✅ Estructura correcta' : '❌ Columnas faltantes: ' . implode(', ', $missing)
    );
}

// 5. Verificar integración en profile.php
$profile_content = file_get_contents('app/pages/profile.php');
$profile_checks = array(
    'profile.css' => strpos($profile_content, 'css/social.css') !== false,
    'profile.js' => strpos($profile_content, 'js/social.js') !== false,
    'profile.button' => strpos($profile_content, 'Mi Red Social') !== false
);

$profile_ok = count(array_filter($profile_checks));
$checks['Profile.php Integration'] = array(
    'status' => $profile_ok === 3 ? 'success' : 'warning',
    'message' => "✅ $profile_ok/3 cambios implementados"
);

// 6. Verificar integración en home.php
$home_content = file_get_contents('app/pages/home.php');
$home_checks = array(
    'home.css' => strpos($home_content, 'css/social.css') !== false,
    'home.js' => strpos($home_content, 'js/social.js') !== false,
    'home.button' => strpos($home_content, 'fas fa-users') !== false
);

$home_ok = count(array_filter($home_checks));
$checks['Home.php Integration'] = array(
    'status' => $home_ok === 3 ? 'success' : 'warning',
    'message' => "✅ $home_ok/3 cambios implementados"
);

// Calcular estado general
$success_count = 0;
$error_count = 0;
$warning_count = 0;

foreach ($checks as $check) {
    if ($check['status'] === 'success') $success_count++;
    elseif ($check['status'] === 'error') $error_count++;
    else $warning_count++;
}

$overall_status = $error_count > 0 ? 'error' : ($warning_count > 0 ? 'warning' : 'success');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación Sistema Social</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            color: white;
            font-family: 'Arial', sans-serif;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #667eea;
            font-size: 2em;
            margin-bottom: 10px;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid #667eea;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
        }

        .summary-card .number {
            font-size: 2em;
            font-weight: bold;
            color: #667eea;
        }

        .summary-card .label {
            font-size: 0.9em;
            color: #ccc;
            margin-top: 5px;
        }

        .check-item {
            background: rgba(255, 255, 255, 0.05);
            border-left: 4px solid #667eea;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .check-item.success {
            border-left-color: #4ade80;
            background: rgba(74, 222, 128, 0.05);
        }

        .check-item.error {
            border-left-color: #f87171;
            background: rgba(248, 113, 113, 0.05);
        }

        .check-item.warning {
            border-left-color: #fbbf24;
            background: rgba(251, 191, 36, 0.05);
        }

        .check-item .name {
            font-weight: bold;
            flex: 1;
        }

        .check-item .message {
            font-size: 0.9em;
            color: #aaa;
            text-align: right;
        }

        .icon {
            font-size: 1.5em;
            margin-right: 10px;
        }

        .success .icon { color: #4ade80; }
        .error .icon { color: #f87171; }
        .warning .icon { color: #fbbf24; }

        .actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: rgba(102, 126, 234, 0.2);
            color: #667eea;
            border: 1px solid #667eea;
        }

        .btn-secondary:hover {
            background: rgba(102, 126, 234, 0.3);
        }

        .section {
            margin-bottom: 30px;
        }

        .section-title {
            color: #667eea;
            font-size: 1.3em;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: bold;
        }

        .status-badge.success {
            background: #4ade80;
            color: #000;
        }

        .status-badge.error {
            background: #f87171;
            color: #fff;
        }

        .status-badge.warning {
            background: #fbbf24;
            color: #000;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎮 Verificación Sistema Social</h1>
            <p>Estado de integración y componentes</p>
        </div>

        <!-- Resumen -->
        <div class="summary">
            <div class="summary-card">
                <div class="number"><?php echo $success_count; ?></div>
                <div class="label">✅ Exitosos</div>
            </div>
            <div class="summary-card">
                <div class="number"><?php echo $warning_count; ?></div>
                <div class="label">⚠️ Advertencias</div>
            </div>
            <div class="summary-card">
                <div class="number"><?php echo $error_count; ?></div>
                <div class="label">❌ Errores</div>
            </div>
            <div class="summary-card">
                <div class="number"><?php echo count($checks); ?></div>
                <div class="label">📋 Total Verificaciones</div>
            </div>
        </div>

        <!-- Estado General -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-clipboard-check"></i>
                Estado General
                <span class="status-badge <?php echo $overall_status; ?>">
                    <?php echo strtoupper($overall_status); ?>
                </span>
            </div>
            <?php if ($overall_status === 'success'): ?>
                <p style="color: #4ade80; font-size: 1.1em;">
                    <i class="fas fa-check-circle"></i> 
                    ¡Sistema completamente integrado y listo para usar!
                </p>
            <?php elseif ($overall_status === 'warning'): ?>
                <p style="color: #fbbf24; font-size: 1.1em;">
                    <i class="fas fa-exclamation-triangle"></i>
                    Sistema funcionando pero con algunas advertencias.
                </p>
            <?php else: ?>
                <p style="color: #f87171; font-size: 1.1em;">
                    <i class="fas fa-times-circle"></i>
                    Hay errores que necesitan ser corregidos.
                </p>
            <?php endif; ?>
        </div>

        <!-- Detalles de Verificación -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-list-check"></i> Detalles
            </div>
            <?php foreach ($checks as $name => $check): ?>
                <div class="check-item <?php echo $check['status']; ?>">
                    <div>
                        <span class="icon">
                            <?php if ($check['status'] === 'success'): ?>
                                <i class="fas fa-check-circle"></i>
                            <?php elseif ($check['status'] === 'error'): ?>
                                <i class="fas fa-times-circle"></i>
                            <?php else: ?>
                                <i class="fas fa-exclamation-circle"></i>
                            <?php endif; ?>
                        </span>
                        <span class="name"><?php echo htmlspecialchars($name); ?></span>
                    </div>
                    <div class="message"><?php echo htmlspecialchars($check['message']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Acciones -->
        <div class="actions">
            <button class="btn btn-primary" onclick="location.href='app/pages/social.php'">
                <i class="fas fa-globe"></i> Ir a Red Social
            </button>
            <button class="btn btn-secondary" onclick="location.href='test_social_integration.html'">
                <i class="fas fa-flask"></i> Test Detallado
            </button>
            <button class="btn btn-secondary" onclick="location.href='home.php'">
                <i class="fas fa-home"></i> Ir a Home
            </button>
        </div>
    </div>
</body>
</html>

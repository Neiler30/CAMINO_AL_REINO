<?php
/**
 * admin_send_notification.php
 * Permite al administrador enviar un mensaje directo a un usuario.
 */

// Aumentar memoria para procesar imágenes en Base64
ini_set('memory_limit', '256M');
error_reporting(E_ALL);

if (!session_id()) session_start();
header('Content-Type: application/json');

date_default_timezone_set('America/Bogota');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_once __DIR__.'/../includes/player_identity.php';
if (!identity_same_origin()||!hash_equals(identity_csrf(),(string)($_SERVER['HTTP_X_CSRF_TOKEN']??''))) {
    http_response_code(403);echo json_encode(['success'=>false,'message'=>'Recarga el panel.']);exit;
}
// 1. Validar sesión y rol admin
if (!isset($_SESSION['user_id']) || !auth_is_admin($conn)) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// 2. Obtener datos
$raw_input = file_get_contents('php://input');
if (!$raw_input) {
    echo json_encode(['success' => false, 'message' => 'No se recibieron datos']);
    exit;
}

$data = json_decode($raw_input, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'Error JSON: ' . json_last_error_msg()]);
    exit;
}

$target_id_raw = $data['user_id'] ?? 0;
$message = isset($data['message']) ? trim($data['message']) : '';
$type = $data['type'] ?? 'admin_alert';
$scheduled_at = !empty($data['scheduled_at']) ? $data['scheduled_at'] : null;

if ($scheduled_at !== null) {
    $scheduled_at = trim((string)$scheduled_at);
    if ($scheduled_at === '') {
        $scheduled_at = null;
    } else {
        // Acepta formatos de datetime-local y los convierte a DATETIME SQL.
        $scheduled_at = str_replace('T', ' ', $scheduled_at);
        if (preg_match('/^\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}$/', $scheduled_at)) {
            $scheduled_at .= ':00';
        }
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $scheduled_at);
        if (!$dt || $dt->format('Y-m-d H:i:s') !== $scheduled_at) {
            echo json_encode(['success' => false, 'message' => 'Fecha de programación inválida']);
            exit;
        }
    }
}

if (!$target_id_raw || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

try {
    require_once __DIR__.'/../includes/pulse_notices.php';
    $conn->begin_transaction();
    // 3. Insertar la notificación
    if ($target_id_raw === 'all') {
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, message, related_id, scheduled_at) 
                                SELECT id, ?, ?, 0, NULLIF(?, '') FROM users");
        if (!$stmt) throw new Exception($conn->error);
        $scheduled_at_param = $scheduled_at ?? '';
        $stmt->bind_param("sss", $type, $message, $scheduled_at_param);
    } else {
        $target_id = (int)$target_id_raw;
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, message, related_id, scheduled_at) VALUES (?, ?, ?, 0, NULLIF(?, ''))");
        if (!$stmt) throw new Exception($conn->error);
        $scheduled_at_param = $scheduled_at ?? '';
        $stmt->bind_param("isss", $target_id, $type, $message, $scheduled_at_param);
    }

    if ($stmt->execute()) {
        if($stmt->affected_rows>0)kp_direct_notice($conn,(int)$stmt->insert_id,$message,$scheduled_at,$target_id_raw==='all'?null:$target_id);
        $conn->commit();
        kp_after_publication($conn);
        echo json_encode(['success' => true, 'message' => "Comunicado enviado correctamente"]);
    } else {
        throw new Exception($stmt->error);
    }
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Aviso de administración · '.$e->getCode());
    echo json_encode(['success' => false, 'message' => 'No se pudo guardar el comunicado.']);
}

if(isset($stmt)&&$stmt instanceof mysqli_stmt)$stmt->close();
?>
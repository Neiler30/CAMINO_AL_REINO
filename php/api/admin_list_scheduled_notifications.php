<?php
if (!session_id()) session_start();
header('Content-Type: application/json');
date_default_timezone_set('America/Bogota');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isset($_SESSION['user_id']) || !auth_is_admin($conn)) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$sql = "
    SELECT
        MIN(n.id) AS id,
        n.type,
        n.message,
        n.scheduled_at,
        COUNT(*) AS recipients_count
    FROM notifications n
    WHERE n.scheduled_at IS NOT NULL
      AND n.scheduled_at > ?
      AND n.is_read = 0
      AND n.type IN ('admin_alert', 'info')
    GROUP BY n.type, n.message, n.scheduled_at
    ORDER BY n.scheduled_at ASC
    LIMIT 200
";

$stmt = $conn->prepare($sql);
$stmt->execute([date('Y-m-d H:i:s')]);
$result = $stmt->get_result();
if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Error de Base de Datos: ' . $conn->error]);
    exit;
}

$rows = [];
while ($row = $result->fetch_assoc()) {
    $preview = '';
    $previewImage = '';
    $previewMode = 'text';
    $decoded = json_decode((string)$row['message'], true);

    if (is_array($decoded)) {
        if (($decoded['mode'] ?? '') === 'text') {
            $preview = trim((string)($decoded['title'] ?? ''));
            if ($preview === '') {
                $preview = trim((string)($decoded['body'] ?? ''));
            }
        } elseif (($decoded['mode'] ?? '') === 'image') {
            $preview = 'Comunicado con imagen';
            $previewMode = 'image';
            $previewImage = (string)($decoded['url'] ?? '');
        }
    }

    if ($preview === '') {
        $preview = mb_substr((string)$row['message'], 0, 120);
    }

    $rows[] = [
        'id' => (int)$row['id'],
        'target' => 'TODOS',
        'type' => $row['type'] === 'admin_alert' ? 'Modal/Banner' : 'Notificación',
        'scheduled_at' => $row['scheduled_at'],
        'preview' => htmlspecialchars($preview, ENT_QUOTES, 'UTF-8'),
        'preview_mode' => $previewMode,
        'preview_image' => htmlspecialchars($previewImage, ENT_QUOTES, 'UTF-8'),
        'recipients_count' => (int)$row['recipients_count']
    ];
}

echo json_encode(['success' => true, 'data' => $rows]);
?> 

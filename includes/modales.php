<?php

function modales_ensure_schema(mysqli $conn): void
{
    static $checked = false;
    if ($checked) return;
    $checked = true;

    @$conn->query("
        CREATE TABLE IF NOT EXISTS modales_globales (
            id INT AUTO_INCREMENT PRIMARY KEY,
            titulo VARCHAR(160) NOT NULL,
            mensaje TEXT NOT NULL,
            imagen VARCHAR(255) NULL,
            evento_id INT NULL,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            modo_envio VARCHAR(30) NOT NULL DEFAULT 'login',
            scheduled_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_modales_activo (activo),
            INDEX idx_modales_evento (evento_id),
            INDEX idx_modales_programado (scheduled_at)
        )
    ");

    // Compatibilidad con instalaciones anteriores (sin reintentar columnas existentes).
    $hasModoEnvio = false;
    $hasScheduledAt = false;
    $resCols = $conn->query("SHOW COLUMNS FROM modales_globales");
    if ($resCols) {
        while ($col = $resCols->fetch_assoc()) {
            $field = (string)($col['Field'] ?? '');
            if ($field === 'modo_envio') {
                $hasModoEnvio = true;
            } elseif ($field === 'scheduled_at') {
                $hasScheduledAt = true;
            }
        }
        $resCols->close();
    }

    if (!$hasModoEnvio) {
        $conn->query("ALTER TABLE modales_globales ADD COLUMN modo_envio VARCHAR(30) NOT NULL DEFAULT 'login'");
    }
    if (!$hasScheduledAt) {
        $conn->query("ALTER TABLE modales_globales ADD COLUMN scheduled_at DATETIME NULL");
    }
}

function modales_get_activo(mysqli $conn): ?array
{
    modales_ensure_schema($conn);
    $stmt = $conn->prepare("
        SELECT m.id, m.titulo, m.mensaje, m.imagen, m.evento_id, m.modo_envio, m.scheduled_at, e.nombre AS evento_nombre
        FROM modales_globales m
        LEFT JOIN eventos e ON m.evento_id = e.id
        WHERE m.activo = 1
          AND (m.scheduled_at IS NULL OR m.scheduled_at <= NOW())
        ORDER BY m.id DESC
        LIMIT 1
    ");
    if (!$stmt) return null;
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function modales_get_activo_para_sesion(mysqli $conn, int $userId): ?array
{
    if (!isset($_SESSION)) {
        session_start();
    }

    modales_ensure_schema($conn);
    $shownKey = 'shown_global_modals_user_' . $userId;
    if (!isset($_SESSION[$shownKey]) || !is_array($_SESSION[$shownKey])) {
        $_SESSION[$shownKey] = [];
    }

    $stmt = $conn->prepare("
        SELECT m.id, m.titulo, m.mensaje, m.imagen, m.evento_id, m.modo_envio, m.scheduled_at, e.nombre AS evento_nombre
        FROM modales_globales m
        LEFT JOIN eventos e ON m.evento_id = e.id
        WHERE m.activo = 1
          AND (m.scheduled_at IS NULL OR m.scheduled_at <= NOW())
        ORDER BY m.id DESC
    ");
    if (!$stmt) return null;

    $stmt->execute();
    $res = $stmt->get_result();
    $shownIds = array_map('intval', $_SESSION[$shownKey]);
    while ($row = $res->fetch_assoc()) {
        $modalId = (int)($row['id'] ?? 0);
        if ($modalId <= 0) {
            continue;
        }
        if (in_array($modalId, $shownIds, true)) {
            continue;
        }
        $_SESSION[$shownKey][] = $modalId;
        $stmt->close();
        return $row;
    }

    $stmt->close();
    return null;
}

?>

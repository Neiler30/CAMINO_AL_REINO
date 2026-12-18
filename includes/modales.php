<?php

function modales_ensure_schema(mysqli $conn): void
{
    static $checked = false;
    if ($checked) return;
    $conn->query("
        CREATE TABLE IF NOT EXISTS modales_globales (
            id INT AUTO_INCREMENT PRIMARY KEY,
            titulo VARCHAR(160) NOT NULL,
            mensaje TEXT NOT NULL,
            imagen VARCHAR(255) NULL,
            evento_id INT NULL,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            modo_envio VARCHAR(30) NOT NULL DEFAULT 'login',
            scheduled_at DATETIME NULL,
            expires_at DATETIME NULL,
            destination VARCHAR(32) NOT NULL DEFAULT 'close',
            category VARCHAR(40) NOT NULL DEFAULT 'Aviso del Reino',
            revision INT NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_modales_activo (activo),
            INDEX idx_modales_evento (evento_id),
            INDEX idx_modales_programado (scheduled_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $columns = array_column($conn->query('SHOW COLUMNS FROM modales_globales')->fetch_all(MYSQLI_ASSOC), 'Field');
    $add = [];
    foreach ([
        'modo_envio' => "VARCHAR(30) NOT NULL DEFAULT 'login'",
        'scheduled_at' => 'DATETIME NULL',
        'expires_at' => 'DATETIME NULL',
        'destination' => "VARCHAR(32) NOT NULL DEFAULT 'close'",
        'category' => "VARCHAR(40) NOT NULL DEFAULT 'Aviso del Reino'",
        'revision' => 'INT NOT NULL DEFAULT 1'
    ] as $column => $type) {
        if (!in_array($column, $columns, true)) $add[] = "ADD COLUMN $column $type";
    }
    if ($add) $conn->query('ALTER TABLE modales_globales '.implode(', ', $add));
    $conn->query('CREATE TABLE IF NOT EXISTS global_modal_seen (
        modal_id INT NOT NULL, user_id INT NOT NULL, seen_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (modal_id,user_id)
    ) ENGINE=InnoDB');
    $checked = true;
}

function modal_now(): string {
    return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');
}

function modal_destinations(): array {
    return [
        'close'=>'Solo cerrar', 'camino'=>'Camino', 'eventos'=>'Eventos', 'evento'=>'Un evento concreto',
        'premios'=>'Premios', 'ranking'=>'Ranking', 'clanes'=>'Clanes', 'comunidad'=>'Comunidad',
        'perfil'=>'Perfil', 'guide'=>'Guía del Reino', 'news'=>'Novedades'
    ];
}

function modal_link(array $row): string {
    if ((int)($row['evento_id'] ?? 0)>0) return 'eventos/detalle?id='.(int)$row['evento_id'];
    $key=$row['destination'] ?? 'close';
    return match ($key) {
        'guide'=>'documentacion?desde=juego#guia',
        'news'=>'documentacion?desde=juego#versiones',
        'close','evento'=>'',
        default=>isset(modal_destinations()[$key]) ? $key : ''
    };
}

function modal_image(string $path, string $base=''): string {
    if (filter_var($path,FILTER_VALIDATE_URL) && preg_match('~^https?://~i',$path)) return $path;
    if (preg_match('~^imgs/(?:[a-z0-9_-]+/)*[a-z0-9_.-]+\.(?:webp|png|jpe?g|gif)$~iD',$path)) return $base.$path;
    return $base.'imgs/mobile/dispatch-dove-v1.webp';
}

// Los horarios escritos en el panel son de Colombia también en hosting con otro huso.
function modales_pending(mysqli $db, int $player): array {
    modales_ensure_schema($db);
    $now=modal_now();
    $stmt=$db->prepare("SELECT m.* FROM modales_globales m
        LEFT JOIN global_modal_seen s ON m.id=s.modal_id AND s.user_id=?
        WHERE m.activo=1 AND (m.scheduled_at IS NULL OR m.scheduled_at<=?)
        AND (m.expires_at IS NULL OR m.expires_at>?)
        AND (m.modo_envio='login' OR s.user_id IS NULL) ORDER BY m.id DESC");
    $stmt->execute([$player,$now,$now]);
    $closed=$_SESSION['shown_global_modals_user_'.$player] ?? [];
    $rows=[];
    foreach ($stmt->get_result() as $r) {
        if ($r['modo_envio']==='login' && in_array((int)$r['id'],$closed,true)) continue;
        $rows[]=$r;
    }
    return $rows;
}

function modal_acknowledge(mysqli $db, int $player, int $id): bool {
    $now=modal_now();
    $stmt=$db->prepare("INSERT INTO global_modal_seen (modal_id,user_id)
        SELECT id,? FROM modales_globales WHERE id=? AND activo=1
        AND (scheduled_at IS NULL OR scheduled_at<=?) AND (expires_at IS NULL OR expires_at>?)
        ON DUPLICATE KEY UPDATE modal_id=VALUES(modal_id)");
    $stmt->execute([$player,$id,$now,$now]);
    if (!$stmt->affected_rows) {
        $seen=$db->prepare('SELECT 1 FROM global_modal_seen WHERE modal_id=? AND user_id=?');
        $seen->execute([$id,$player]);
        if (!$seen->get_result()->num_rows) return false;
    }
    $key='shown_global_modals_user_'.$player;
    if (!in_array($id,$_SESSION[$key]??[],true)) $_SESSION[$key][]=$id;
    return true;
}

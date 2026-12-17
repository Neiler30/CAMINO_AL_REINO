<?php
require_once __DIR__.'/economy_rules.php';
require_once __DIR__.'/progression.php';

if (!function_exists('economia_table_has_column')) {
    function economia_table_has_column(mysqli $conn, string $table, string $column): bool
    {
        $table = $conn->real_escape_string($table);
        $column = $conn->real_escape_string($column);
        $res = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        return $res && $res->num_rows > 0;
    }
}

if (!function_exists('economia_bootstrap')) {
    function economia_bootstrap(mysqli $conn): void
    {
        if (!economia_table_has_column($conn, 'users', 'sabiduria')) {
            @$conn->query("ALTER TABLE users ADD COLUMN sabiduria INT NOT NULL DEFAULT 0 AFTER xp");
        }

        @$conn->query("CREATE TABLE IF NOT EXISTS recompensas_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            tipo VARCHAR(60) NOT NULL,
            valor INT NOT NULL DEFAULT 0,
            detalle VARCHAR(255) DEFAULT '',
            fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_recompensas_log_user (user_id),
            INDEX idx_recompensas_log_tipo (tipo)
        )");

        @$conn->query("CREATE TABLE IF NOT EXISTS config_economia (
            clave VARCHAR(80) PRIMARY KEY,
            valor INT NOT NULL DEFAULT 0
        )");
    }
}

if (!function_exists('economia_get_config')) {
    function economia_get_config(mysqli $conn, string $key, int $default = 0): int
    {
        $stmt = $conn->prepare("SELECT valor FROM config_economia WHERE clave = ? LIMIT 1");
        if (!$stmt) {
            return $default;
        }
        $stmt->bind_param("s", $key);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return isset($row['valor']) ? (int)$row['valor'] : $default;
    }
}

if (!function_exists('economia_log')) {
    function economia_log(mysqli $conn, int $userId, string $tipo, int $valor, string $detalle = ''): void
    {
        $stmt = $conn->prepare("INSERT INTO recompensas_log (user_id, tipo, valor, detalle, fecha) VALUES (?, ?, ?, ?, NOW())");
        if (!$stmt) {
            return;
        }
        $stmt->bind_param("isis", $userId, $tipo, $valor, $detalle);
        $stmt->execute();
        $stmt->close();
    }
}

if (!function_exists('ganarXP')) {
    function ganarXP(mysqli $conn, int $userId, int $cantidad, string $detalle = ''): bool
    {
        if ($cantidad <= 0) return false;
        gp_change($conn,$userId,'xp',$cantidad,match(true){str_starts_with($detalle,'Encuentro')=>'encounter',str_contains($detalle,'sala')=>'room',str_contains($detalle,'diaria'),str_contains($detalle,'semanal')=>'daily',str_contains($detalle,'racha')=>'streak',default=>'campaign'},$detalle,null,$GLOBALS['gp_operation']??null);
        $ok=true;
        if ($ok) economia_log($conn, $userId, 'xp', $cantidad, $detalle);
        return $ok;
    }
}

if (!function_exists('ganarSabiduria')) {
    function ganarSabiduria(mysqli $conn, int $userId, int $cantidad, string $detalle = ''): bool
    {
        if ($cantidad <= 0) return false;
        if (!economia_table_has_column($conn, 'users', 'sabiduria')) return false;
        gp_change($conn,$userId,'sabiduria',$cantidad,match(true){str_starts_with($detalle,'Encuentro')=>'encounter',str_contains($detalle,'sala')=>'room',str_contains($detalle,'diaria'),str_contains($detalle,'semanal')=>'daily',str_contains($detalle,'racha')=>'streak',default=>'campaign'},$detalle,null,$GLOBALS['gp_operation']??null);
        $ok=true;
        if ($ok) economia_log($conn, $userId, 'sabiduria', $cantidad, $detalle);
        return $ok;
    }
}

if (!function_exists('registrarPuntosNivel')) {
    function registrarPuntosNivel(mysqli $conn, int $userId, int $nivelId, int $puntos): bool
    {
        if ($puntos <= 0) return false;
        gp_change($conn,$userId,'points',$puntos,$nivelId?'campaign':'daily',$nivelId?(string)$nivelId:ach_day(),null,$GLOBALS['gp_operation']??null);
        $ok=true;
        if ($ok) economia_log($conn, $userId, 'puntos_nivel', $puntos, 'Nivel ' . $nivelId);
        return $ok;
    }
}

if (!function_exists('economia_bonus_activo')) {
    function economia_bonus_activo(mysqli $conn, string $clave): bool
    {
        return economia_get_config($conn, $clave, 1) === 1;
    }
}

?>

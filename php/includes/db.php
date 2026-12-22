<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { exit(0); }
// Each installation supplies its own private configuration. Never select a
// database from request headers or make a second connection on failure.
try {
    $conn = (static function (): mysqli {
        $file = __DIR__.'/db.local.php';
        $config = is_file($file) ? require $file : [];
        $dev = PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server'
            || in_array($_SERVER['SERVER_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
            || (PHP_OS_FAMILY === 'Windows' && is_dir(dirname(__DIR__, 2).'/.git'));
        if ($dev && !$config && getenv('CAR_DB_HOST') === false) {
            $config = ['host'=>'localhost', 'database'=>'camino_al_reino', 'user'=>'root', 'password'=>''];
        }
        foreach (['host'=>'HOST', 'database'=>'NAME', 'user'=>'USER', 'password'=>'PASSWORD', 'port'=>'PORT'] as $key=>$suffix) {
            $value = getenv('CAR_DB_'.$suffix);
            if ($value !== false) $config[$key] = $value;
        }
        if (empty($config['host']) || empty($config['database']) || empty($config['user'])
            || !isset($config['password']) || (!$dev && $config['password']==='')) {
            throw new RuntimeException('Configuración incompleta');
        }
        $port = filter_var($config['port'] ?? 3306, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>65535]]);
        if (!$port) throw new RuntimeException('Puerto inválido');
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli($config['host'], $config['user'], $config['password'], $config['database'], $port);
        $db->set_charset('utf8mb4');
        return $db;
    })();
} catch (Throwable $error) {
    http_response_code(503);
    exit('La base de datos no está disponible. Inténtalo de nuevo en un momento.');
}

// --- TRACKING DE ACTIVIDAD ---
// Iniciar sesión si no está iniciada para acceder a $_SESSION
if (session_status() === PHP_SESSION_NONE) {
    if (!headers_sent()) {
        session_start();
    }
}

// A revoked or suspended session cannot keep using already open tabs.
if (!empty($_SESSION['user_id'])) {
    $guard=$conn->prepare('SELECT suspended,session_epoch FROM users WHERE id=?');
    $guard->execute([(int)$_SESSION['user_id']]);
    $guardRow=$guard->get_result()->fetch_assoc();
    if (!$guardRow || $guardRow['suspended'] || (int)$guardRow['session_epoch'] !== (int)($_SESSION['player_epoch']??0)) {
        $_SESSION=[];
        session_regenerate_id(true);
    }
}
// A completed administrative test reset invalidates old in-memory level attempts.
if(!empty($_SESSION['user_id'])){
    $resetRow=$conn->query('SELECT reset_generation FROM achievement_meta WHERE id=1')->fetch_assoc();
    $generation=(int)($resetRow['reset_generation']??0);
    if((int)($_SESSION['game_reset_generation']??0)!==$generation){unset($_SESSION['level_attempts']);$_SESSION['game_reset_generation']=$generation;}
}

// Si hay un usuario logueado, actualizar su última actividad
if (isset($_SESSION['user_id']) && !defined('CAR_NOTICE_POLL')) {
    $current_user_id_db = (int)$_SESSION['user_id'];
    try {
        $conn->query("UPDATE users SET last_active = NOW() WHERE id = $current_user_id_db");
    } catch (Exception $e) {
        // Ignorar error si la columna no existe aún (durante migración)
    }
}
?>

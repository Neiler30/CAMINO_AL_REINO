<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }
// Keep the existing XAMPP defaults. The hosting configuration stays out of Git.
$localFile = __DIR__.'/db.local.php';
$localDb = is_file($localFile) ? require $localFile : [];
$servername = getenv('CAR_DB_HOST') ?: ($localDb['host'] ?? 'localhost');
$username = getenv('CAR_DB_USER') ?: ($localDb['user'] ?? 'root');
$password = getenv('CAR_DB_PASSWORD') !== false ? getenv('CAR_DB_PASSWORD') : ($localDb['password'] ?? '');
$dbname = getenv('CAR_DB_NAME') ?: ($localDb['database'] ?? 'camino_al_reino');
unset($localDb);
try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_errno || !$conn->set_charset('utf8mb4')) throw new RuntimeException();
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
if (isset($_SESSION['user_id'])) {
    $current_user_id_db = (int)$_SESSION['user_id'];
    try {
        $conn->query("UPDATE users SET last_active = NOW() WHERE id = $current_user_id_db");
    } catch (Exception $e) {
        // Ignorar error si la columna no existe aún (durante migración)
    }
}
?>

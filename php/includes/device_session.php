<?php
const DEVICE_COOKIE = 'camino_device';
const DEVICE_LIFETIME = 30 * 86400;

function device_cookie(string $token, int $expires): void {
    $directory = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    setcookie(DEVICE_COOKIE, $token, [
        'expires'=>$expires, 'path'=>$directory.'/', 'httponly'=>true, 'samesite'=>'Lax',
        'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
    ]);
}

function device_hash(): ?string {
    $cookie = $_COOKIE[DEVICE_COOKIE] ?? null;
    return is_string($cookie) && preg_match('/^[a-f0-9]{64}$/D', $cookie) ? hash('sha256', $cookie) : null;
}

function device_forget(mysqli $conn): void {
    if (!isset($_COOKIE[DEVICE_COOKIE])) return;
    $hash = device_hash();
    if ($hash !== null) {
        $stmt = $conn->prepare('DELETE FROM device_sessions WHERE token_hash=?');
        $stmt->bind_param('s', $hash);
        $stmt->execute();
    }
    device_cookie('', time()-3600);
    unset($_COOKIE[DEVICE_COOKIE]);
}

function device_save(mysqli $conn, array $user): void {
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $stamp = hash('sha256', $user['password']);
    $conn->query('DELETE FROM device_sessions WHERE expires_at<=UTC_TIMESTAMP() LIMIT 100');
    $stmt = $conn->prepare('INSERT INTO device_sessions(token_hash,user_id,password_stamp,expires_at) VALUES(?,?,?,UTC_TIMESTAMP()+INTERVAL 30 DAY)');
    $stmt->bind_param('sis', $hash, $user['id'], $stamp);
    $stmt->execute();
    device_cookie($token, time()+DEVICE_LIFETIME);
}

function device_user(mysqli $conn): ?array {
    $hash = device_hash();
    if ($hash === null) return null;
    $stmt = $conn->prepare('SELECT u.id,u.player_id,u.username,u.email,u.is_admin,u.session_epoch,u.avatar,u.level
        FROM device_sessions d JOIN users u ON u.id=d.user_id
        WHERE u.suspended=0 AND d.token_hash=? AND d.expires_at>UTC_TIMESTAMP() AND BINARY d.password_stamp=BINARY SHA2(u.password,256)');
    $stmt->bind_param('s', $hash);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Rotate on explicit entry, keeping the original expiration and one device record.
function device_resume(mysqli $conn): ?array {
    $user = device_user($conn);
    if (!$user) return null;
    $old = device_hash();
    $token = bin2hex(random_bytes(32));
    $new = hash('sha256', $token);
    $stmt = $conn->prepare('UPDATE device_sessions SET token_hash=? WHERE token_hash=? AND expires_at>UTC_TIMESTAMP()');
    $stmt->bind_param('ss', $new, $old);
    $stmt->execute();
    if ($stmt->affected_rows !== 1) return null;
    device_cookie($token, time()+DEVICE_LIFETIME);
    return $user;
}

<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$_SERVER['REQUEST_METHOD'] = 'GET';
require __DIR__.'/../includes/db.php';
$conn->query("CREATE TABLE IF NOT EXISTS device_sessions (
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    user_id INT NOT NULL,
    password_stamp CHAR(64) CHARACTER SET ascii NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX(expires_at),
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB");
echo "Sesiones de dispositivo listas.\n";

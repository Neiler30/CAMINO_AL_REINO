<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
$_SERVER['REQUEST_METHOD']='GET';
require_once __DIR__.'/../includes/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->query("ALTER TABLE users
 ADD COLUMN IF NOT EXISTS is_test TINYINT(1) NOT NULL DEFAULT 0,
 ADD COLUMN IF NOT EXISTS suspended TINYINT(1) NOT NULL DEFAULT 0,
 ADD COLUMN IF NOT EXISTS session_epoch INT UNSIGNED NOT NULL DEFAULT 0");
$conn->query("CREATE TABLE IF NOT EXISTS player_admin_log(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, operation_id CHAR(32) NOT NULL UNIQUE,
 user_id INT NOT NULL, actor_id INT NOT NULL, action VARCHAR(64) NOT NULL,
 reason VARCHAR(255) NOT NULL, outcome VARCHAR(20) NOT NULL, changes LONGTEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX history(user_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->query("CREATE TABLE IF NOT EXISTS player_admin_saves(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, actor_id INT NOT NULL,
 kind VARCHAR(16) NOT NULL, name VARCHAR(80) NOT NULL, payload LONGTEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX saves(actor_id,kind,user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->query("CREATE TABLE IF NOT EXISTS player_admin_flags(
 user_id INT NOT NULL, kind VARCHAR(20) NOT NULL, item VARCHAR(100) NOT NULL,
 value VARCHAR(40) NOT NULL, PRIMARY KEY(user_id,kind,item),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->query("ALTER TABLE player_admin_log ADD COLUMN IF NOT EXISTS state_hash CHAR(64) NULL");
echo "Centro de jugadores listo.\n";

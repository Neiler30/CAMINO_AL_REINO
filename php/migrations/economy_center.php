<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/economia.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
economia_bootstrap($conn);
$conn->query("CREATE TABLE IF NOT EXISTS economy_admin_log(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, operation_id CHAR(32) NOT NULL UNIQUE,
 actor_id INT NOT NULL, reason VARCHAR(180) NOT NULL, changes LONGTEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "Historial de economía disponible.\n";

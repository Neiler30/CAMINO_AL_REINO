<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require_once __DIR__.'/../includes/db.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$conn->query("CREATE TABLE IF NOT EXISTS clan_admin_log (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 operation_id CHAR(32) NOT NULL UNIQUE, group_id INT NOT NULL, actor_id INT NOT NULL,
 action VARCHAR(40) NOT NULL, reason VARCHAR(180) NOT NULL, outcome VARCHAR(16) NOT NULL,
 changes LONGTEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX clan_history(group_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "Centro de clanes listo.\n";

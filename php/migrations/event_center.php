<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/evento_helpers.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
evento_ensure_schema($conn);
$col=$conn->query("SHOW FULL COLUMNS FROM eventos LIKE 'nombre'")->fetch_assoc();
if(!str_starts_with($col['Collation'],'utf8mb4_'))
    $conn->query('ALTER TABLE eventos MODIFY nombre VARCHAR(100) CHARACTER SET utf8mb4 NOT NULL');
$conn->query("CREATE TABLE IF NOT EXISTS event_admin_log (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, event_id INT NOT NULL, actor INT NOT NULL,
 action VARCHAR(25) NOT NULL, reason VARCHAR(220) NOT NULL, changes JSON NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(event_id,id)
) ENGINE=InnoDB CHARSET=utf8mb4");
$conn->query("CREATE TABLE IF NOT EXISTS event_claims (
 event_id INT NOT NULL, user_id INT NOT NULL, receipt JSON NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(event_id,user_id),
 INDEX(event_id,created_at), INDEX(user_id),
 FOREIGN KEY(event_id) REFERENCES eventos(id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB CHARSET=utf8mb4");
echo "Centro de eventos listo.\n";

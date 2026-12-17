<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/discipline.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$conn->query("CREATE TABLE IF NOT EXISTS discipline_rules(
 revision INT AUTO_INCREMENT PRIMARY KEY,config JSON NOT NULL,actor INT,reason VARCHAR(220) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB CHARSET=utf8mb4");
ach_q($conn,"INSERT IGNORE INTO discipline_rules(revision,config,reason) VALUES (1,?,'Reglas iniciales')",[st_json(ds_defaults())]);
$conn->query("CREATE TABLE IF NOT EXISTS discipline_cycles(
 user_id INT PRIMARY KEY,strikes INT NOT NULL,opened BIGINT NOT NULL,expires BIGINT NOT NULL,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB CHARSET=utf8mb4");
$conn->query("CREATE TABLE IF NOT EXISTS discipline_bans(
 id BIGINT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,origin VARCHAR(16) NOT NULL,reason VARCHAR(220) NOT NULL,
 started BIGINT NOT NULL,ends BIGINT NOT NULL,status VARCHAR(12) NOT NULL DEFAULT 'active',
 settings JSON NOT NULL, strikes INT NOT NULL,penalty INT NOT NULL,actor INT,
 INDEX(user_id,status,ends),INDEX(status,ends),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB CHARSET=utf8mb4");
$conn->query("CREATE TABLE IF NOT EXISTS discipline_log(
 id BIGINT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,actor INT,attempt CHAR(64),kind VARCHAR(24) NOT NULL,
 reason VARCHAR(220) NOT NULL,balance_before INT NOT NULL,balance_after INT NOT NULL,
 snapshot JSON NOT NULL,test_account TINYINT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY(attempt),INDEX(user_id,id),INDEX(kind,created_at)
) ENGINE=InnoDB CHARSET=utf8mb4");
$conn->query("ALTER TABLE story_runs ADD COLUMN IF NOT EXISTS touched_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP");
echo "Disciplina instalada.\n";

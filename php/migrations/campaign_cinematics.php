<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
$_SERVER['REQUEST_METHOD']='CLI';
require __DIR__.'/../includes/db.php';
$conn->query("CREATE TABLE IF NOT EXISTS campaign_cinematics (
 id TINYINT UNSIGNED PRIMARY KEY, revision INT UNSIGNED NOT NULL DEFAULT 1,
 settings LONGTEXT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->query("INSERT IGNORE INTO campaign_cinematics(id) VALUES (1)");
$conn->query("CREATE TABLE IF NOT EXISTS campaign_onboarding (
 user_id INT NOT NULL, cue VARCHAR(48) NOT NULL,
 status ENUM('not_started','in_progress','completed','skipped') NOT NULL DEFAULT 'not_started',
 step SMALLINT UNSIGNED NOT NULL DEFAULT 0, generation INT UNSIGNED NOT NULL DEFAULT 0,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(user_id,cue),
 CONSTRAINT fk_campaign_player FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "Tablas de cinemáticas listas.\n";

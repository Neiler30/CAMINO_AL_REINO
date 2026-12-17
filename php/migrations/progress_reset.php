<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}$_SERVER['REQUEST_METHOD']='GET';require __DIR__.'/../includes/db.php';
if(!$conn->query("SHOW COLUMNS FROM achievement_meta LIKE 'reset_generation'")->num_rows)$conn->query('ALTER TABLE achievement_meta ADD reset_generation INT NOT NULL DEFAULT 0');
$conn->query('CREATE TABLE IF NOT EXISTS admin_progress_resets(request_id CHAR(64) PRIMARY KEY,actor_id INT NOT NULL,generation INT NOT NULL,affected_users INT NOT NULL,backup_path VARCHAR(500) NOT NULL,backup_sha256 CHAR(64) NOT NULL,summary LONGTEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');echo "Global reset controls installed. No player progress has been changed.\n";

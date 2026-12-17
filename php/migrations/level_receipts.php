<?php
if(PHP_SAPI!=='cli')exit;$_SERVER['REQUEST_METHOD']='GET';require __DIR__.'/../includes/db.php';
$conn->query('CREATE TABLE IF NOT EXISTS level_result_receipts(user_id INT NOT NULL,attempt_id CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,level_id INT NOT NULL,payload LONGTEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(user_id,attempt_id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB');echo 'Level receipts ready.';

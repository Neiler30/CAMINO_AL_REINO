<?php
declare(strict_types=1);
function kp_install_schema(mysqli $conn):void {
foreach ([
'sender'=>"id INT PRIMARY KEY, sealed TEXT NOT NULL, modified BIGINT NOT NULL",
'devices'=>"id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,epoch INT NOT NULL,
 installation CHAR(64) UNIQUE NOT NULL,token_hash CHAR(64) UNIQUE,token TEXT,platform VARCHAR(24),browser VARCHAR(24),
 registered BIGINT,last_active BIGINT,token_at BIGINT,state VARCHAR(20),challenge CHAR(64) UNIQUE,error VARCHAR(40), INDEX(user_id,state)",
'preferences'=>"user_id INT PRIMARY KEY,settings TEXT,last_rank INT,last_points INT,last_heart BIGINT,first_seen BIGINT",
'config'=>"id INT PRIMARY KEY,settings MEDIUMTEXT,actor INT,updated BIGINT",
'jobs'=>"id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,dedupe CHAR(64) NOT NULL,
 category VARCHAR(24),reason VARCHAR(32),title VARCHAR(160),message VARCHAR(500),destination VARCHAR(160),
 due BIGINT,sent BIGINT,status VARCHAR(20),priority VARCHAR(12),promo TINYINT,modified BIGINT,error VARCHAR(40),
 UNIQUE(user_id,dedupe),INDEX(user_id,status,sent),INDEX(status,due)",
'deliveries'=>"id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,job_id BIGINT UNSIGNED,device_id BIGINT UNSIGNED,
 token_hash CHAR(64),ticket CHAR(64) UNIQUE,created BIGINT,accepted BIGINT,displayed BIGINT,opened BIGINT,error VARCHAR(40),
 UNIQUE(job_id,device_id),INDEX(device_id)"
] as $table=>$columns) $conn->query("CREATE TABLE IF NOT EXISTS pulse_$table ($columns) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

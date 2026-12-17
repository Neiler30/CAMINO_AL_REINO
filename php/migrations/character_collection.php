<?php
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';require __DIR__.'/../includes/db.php';
$conn->query('CREATE TABLE IF NOT EXISTS user_characters(user_id INT NOT NULL,character_id VARCHAR(40) NOT NULL,source VARCHAR(30) NOT NULL,acquired_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(user_id,character_id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB');
$conn->query('CREATE TABLE IF NOT EXISTS character_migrations(name VARCHAR(60) PRIMARY KEY,applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
$conn->begin_transaction();try{
 $done=$conn->query("SELECT name FROM character_migrations WHERE name='legacy-six-v1'")->num_rows;
 if(!$done){foreach(['peregrino','peregrina','noe','abraham','sara','moises'] as $id)$conn->query("INSERT IGNORE INTO user_characters(user_id,character_id,source) SELECT id,'$id','legacy' FROM users");$conn->query("INSERT IGNORE INTO user_characters(user_id,character_id,source) SELECT id,avatar,'equipped' FROM users WHERE avatar IS NOT NULL");$conn->query("INSERT INTO character_migrations(name) VALUES('legacy-six-v1')");}
 $conn->commit();echo 'Collection ready; existing characters preserved.'.PHP_EOL;
}catch(Throwable $e){$conn->rollback();throw $e;}

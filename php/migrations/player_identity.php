<?php
/** Run only from CLI. No request-time DDL. IDs and their reservation history never roll back. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../includes/db.php';require __DIR__.'/../includes/player_identity.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$conn->set_charset('utf8mb4');
$mode=$argv[1]??'--check';
$backup=$argv[2]??'';
function identity_migration_column(mysqli $conn,string $column): bool { $q=$conn->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=\'users\' AND COLUMN_NAME=?');$q->bind_param('s',$column);$q->execute();return $q->get_result()->num_rows>0; }
if($mode==='--check'){
 echo json_encode(['player_id_column'=>identity_migration_column($conn,'player_id'),'email_login_column'=>identity_migration_column($conn,'email_login')]).PHP_EOL;exit;
}
if(!in_array($mode,['--up','--rollback-name-constraint'],true))throw new RuntimeException('Use --check, --up BACKUP.sql or --rollback-name-constraint.');
if($mode==='--up'&&(!is_file($backup)||filesize($backup)<100))throw new RuntimeException('A verified pre-migration SQL backup is required.');
$lock=$conn->query("SELECT GET_LOCK('camino_player_identity_migration',30) AS acquired")->fetch_assoc();
if((int)$lock['acquired']!==1)throw new RuntimeException('Another identity migration is running.');
try {
 if($mode==='--rollback-name-constraint'){
  $duplicates=(int)$conn->query('SELECT COUNT(*) n FROM (SELECT username FROM users GROUP BY username HAVING COUNT(*)>1) x')->fetch_assoc()['n'];
  if($duplicates)throw new RuntimeException('Rollback refused: repeated names exist. No accounts will be deleted or renamed. Restore the compatible application version instead.');
  $unique=false;foreach($conn->query('SHOW INDEX FROM users')->fetch_all(MYSQLI_ASSOC) as $index)if($index['Column_name']==='username'&&(int)$index['Non_unique']===0)$unique=true;
  if(!$unique)$conn->query('ALTER TABLE users ADD UNIQUE KEY username_legacy_unique(username)');
  echo "Legacy name uniqueness restored. Public IDs, reservation ledger and all account data preserved.\n";exit;
 }
 $duplicateEmails=(int)$conn->query('SELECT COUNT(*) n FROM (SELECT LOWER(TRIM(email)) e FROM users GROUP BY e HAVING COUNT(*)>1) x')->fetch_assoc()['n'];
 if($duplicateEmails)throw new RuntimeException('Existing normalized email duplicates require review. No accounts changed.');
 $conn->query("CREATE TABLE IF NOT EXISTS player_id_registry(player_id CHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY, internal_user_id INT NOT NULL UNIQUE, assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, CONSTRAINT registry_id_format CHECK(player_id REGEXP '^[0-9]{8}$')) ENGINE=InnoDB");
 $conn->query('CREATE TABLE IF NOT EXISTS identity_rate_limits(bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,hits INT UNSIGNED NOT NULL,expires_at BIGINT UNSIGNED NOT NULL,KEY expiry(expires_at)) ENGINE=InnoDB');
 if(!identity_migration_column($conn,'player_id'))$conn->query("ALTER TABLE users ADD COLUMN player_id CHAR(8) CHARACTER SET ascii COLLATE ascii_bin NULL, ADD UNIQUE KEY users_player_id_unique(player_id), ADD CONSTRAINT users_player_id_format CHECK(player_id REGEXP '^[0-9]{8}$')");
 if(!identity_migration_column($conn,'email_login'))$conn->query('ALTER TABLE users ADD COLUMN email_login VARCHAR(100) GENERATED ALWAYS AS (LOWER(TRIM(email))) STORED, ADD UNIQUE KEY users_email_login_unique(email_login)');
 // Triggers preserve reservations even if a user is deleted by the admin or SQL.
 $triggers=[
  'users_identity_insert_validate'=>"BEFORE INSERT ON users FOR EACH ROW BEGIN IF NEW.player_id IS NULL OR NEW.player_id NOT REGEXP '^[0-9]{8}$' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='A valid 8-digit player ID is required'; END IF; END",
  'users_identity_reserve'=>"AFTER INSERT ON users FOR EACH ROW INSERT INTO player_id_registry(player_id,internal_user_id) VALUES(NEW.player_id,NEW.id)",
  'users_identity_immutable'=>"BEFORE UPDATE ON users FOR EACH ROW BEGIN IF OLD.player_id IS NOT NULL AND NOT(NEW.player_id <=> OLD.player_id) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Player ID is permanent'; END IF; IF OLD.player_id IS NULL AND NEW.player_id IS NOT NULL THEN INSERT INTO player_id_registry(player_id,internal_user_id) VALUES(NEW.player_id,NEW.id); END IF; END",
  'registry_identity_no_delete'=>"BEFORE DELETE ON player_id_registry FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Player IDs cannot be reused'",
  'registry_identity_no_update'=>"BEFORE UPDATE ON player_id_registry FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Player ID reservations are permanent'",
 ];
 foreach($triggers as $name=>$sql){$exists=$conn->query("SELECT 1 FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME='$name'")->num_rows;if(!$exists)$conn->query("CREATE TRIGGER `$name` $sql");}
 $assigned=0;
 foreach($conn->query('SELECT id FROM users WHERE player_id IS NULL ORDER BY id')->fetch_all(MYSQLI_ASSOC) as $user){
  $id=(int)$user['id'];$complete=false;
  for($attempt=0;$attempt<64;$attempt++){
   $publicId=identity_new_id();$q=$conn->prepare('UPDATE users SET player_id=? WHERE id=? AND player_id IS NULL');
   try{$q->bind_param('si',$publicId,$id);$q->execute();$assigned+=$q->affected_rows;$complete=true;break;}catch(mysqli_sql_exception $e){if($e->getCode()!==1062)throw $e;}finally{$q->close();}
  }
  if(!$complete)throw new RuntimeException('ID allocation retry limit reached; safe to rerun.');
 }
 $conn->query('ALTER TABLE users MODIFY player_id CHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL');
 $indexes=[];foreach($conn->query('SHOW INDEX FROM users')->fetch_all(MYSQLI_ASSOC) as $index)$indexes[$index['Key_name']][]=$index;
 foreach($indexes as $name=>$columns)if(count($columns)===1&&$columns[0]['Column_name']==='username'&&(int)$columns[0]['Non_unique']===0)$conn->query('ALTER TABLE users DROP INDEX `'.str_replace('`','``',$name).'`');
 if(!isset($indexes['users_name_search']))$conn->query('ALTER TABLE users ADD KEY users_name_search(username)');
 $count=$conn->query('SELECT COUNT(*) total,COUNT(DISTINCT player_id) unique_ids,SUM(player_id IS NULL OR player_id NOT REGEXP \'^[0-9]{8}$\') invalid FROM users')->fetch_assoc();
 echo json_encode(['assigned'=>$assigned,'validation'=>$count]).PHP_EOL;
} finally {$conn->query("SELECT RELEASE_LOCK('camino_player_identity_migration')");}

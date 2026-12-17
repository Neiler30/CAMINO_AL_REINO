<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/vault_catalog.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$c=wt_series(wt_defaults());
foreach($c['editions'] as $id=>$e)if($e['state']==='published'&&$errors=wt_reasons($c,$id,$e,wt_cast()))throw new RuntimeException(implode(', ',$errors));
echo count($c['editions'])." ediciones · ".count(wt_cast())." personajes reservados\n";
if(!in_array('--apply',$argv,true))exit;
foreach([
 'vault_versions'=>'revision INT AUTO_INCREMENT PRIMARY KEY,config LONGTEXT NOT NULL,actor INT,reason VARCHAR(200),created DATETIME DEFAULT CURRENT_TIMESTAMP',
 'vault_users'=>'user_id INT PRIMARY KEY, equipment TEXT NOT NULL, boosts TEXT NOT NULL, announcements INT NOT NULL DEFAULT 1',
 'vault_receipts'=>'user_id INT, op VARCHAR(40), action VARCHAR(18), code VARCHAR(48), family INT, version INT, amount INT, cost INT, receipt TEXT, created INT, seen TINYINT DEFAULT 0, PRIMARY KEY(user_id,op), INDEX(user_id,action,code,created)',
 'vault_audit'=>'id BIGINT AUTO_INCREMENT PRIMARY KEY,actor INT,user_id INT,op VARCHAR(40),reason VARCHAR(200),changes LONGTEXT,created DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE(actor,op)'
] as $table=>$cols)$conn->query("CREATE TABLE IF NOT EXISTS $table ($cols) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
ach_q($conn,"INSERT IGNORE INTO vault_versions(revision,config,reason) VALUES(1,?,'Cámara inicial')",[st_json($c)]);
echo "Instalada\n";

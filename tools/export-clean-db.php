<?php
declare(strict_types=1);
// Initial installation only. Supply the new administrator password on stdin.
// Never publish the resulting SQL file or deploy it under the document root.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/player_identity.php';

$target = $argv[1] ?? '';
$email = identity_email($argv[2] ?? '');
$dir = realpath(dirname($target));
$root = realpath(__DIR__.'/..');
if (!$dir || str_starts_with(strtolower($dir.DIRECTORY_SEPARATOR), strtolower($root.DIRECTORY_SEPARATOR))
    || !str_ends_with($target,'.sql') || file_exists($target) || !identity_email_valid($email)) {
    throw new InvalidArgumentException('Indica un archivo .sql nuevo fuera del proyecto y el correo del administrador.');
}
$password = rtrim((string)fgets(STDIN), "\r\n");
if (strlen($password)<12 || strlen($password)>72) throw new InvalidArgumentException('Usa entre 12 y 72 bytes.');
$hash = password_hash($password, PASSWORD_DEFAULT);
unset($password);

// Keep the schema, including foreign keys. Create parent tables first, without
// exporting source counters, accounts, routines, SQL privileges or triggers.
$tables = [];
foreach ($conn->query("SHOW FULL TABLES WHERE Table_type='BASE TABLE'") as $row) {
    $table = current($row);
    if (!preg_match('/^[a-z0-9_]+$/iD', $table)) throw new RuntimeException('Nombre de tabla inesperado.');
    $ddl = $conn->query("SHOW CREATE TABLE `$table`")->fetch_row()[1];
    $ddl = preg_replace('/ AUTO_INCREMENT=\d+/', '', $ddl);
    $ddl = str_replace('DEFAULT CHARSET=latin2 COLLATE=latin2_bin','DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin',$ddl);
    $tables[$table] = preg_replace('/^CREATE TABLE /','CREATE TABLE IF NOT EXISTS ', $ddl);
}
$sql = "SET NAMES utf8mb4;\n";
$created = [];
while ($tables) {
    $pending = count($tables);
    foreach ($tables as $name=>$ddl) {
        preg_match_all('/REFERENCES `([^\x60]+)`/i', $ddl, $refs);
        if (array_diff($refs[1], $created, [$name])) continue;
        $sql .= $ddl.";\n";
        $created[] = $name;
        unset($tables[$name]);
    }
    if (count($tables)===$pending) throw new RuntimeException('Dependencias circulares o incompletas.');
}

// Only these shared, non-player tables may contribute data. Discard actor IDs,
// old migration reports, account statistics, caches and reset history.
$catalog = [
    'books'=>'*', 'questions'=>'*', 'achievement_categories'=>'*', 'reward_definitions'=>'*',
    'achievement_meta'=>'id,version,0 AS reset_generation',
    'achievement_catalog_migrations'=>"version,'{}' AS report",
    'character_migrations'=>'name', 'campaign_cinematics'=>'id,revision,settings',
    'balance_settings'=>'*','config_economia'=>'*', 'growth_rules'=>'*', 'growth_versions'=>'id,policy,config',
    'discipline_rules'=>"revision,config,'Configuración inicial' AS reason",
    'vault_versions'=>'revision,config', 'story_settings'=>'*', 'story_editions'=>'*',
    'eventos'=>'*'
];
$quote = static fn($v) => $v === null ? 'NULL' : "'".$conn->real_escape_string((string)$v)."'";
$sql .= "START TRANSACTION;\n";
foreach ($catalog as $table=>$columns) {
    $rows = $conn->query("SELECT $columns FROM `$table`")->fetch_all(MYSQLI_ASSOC);
    foreach (array_chunk($rows, 40) as $chunk) {
        $fields = array_keys($chunk[0]);
        $names = '`'.implode('`,`', $fields).'`';
        $values = [];
        foreach ($chunk as $row) $values[] = '('.implode(',', array_map($quote, $row)).')';
        $sql .= "INSERT INTO `$table` ($names) VALUES\n".implode(",\n", $values)
            ."\nON DUPLICATE KEY UPDATE `$fields[0]`=`$fields[0]`;\n";
    }
}
// Bootstrap only an empty installation. A retry cannot change a password or
// promote an existing player, even if the requested email is already in use.
$publicId = identity_new_id();
$sql .= "INSERT INTO users (player_id,username,email,password,is_admin)
    SELECT '$publicId','ADMIN',".$quote($email).",".$quote($hash).",1 FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM users) AND NOT EXISTS (SELECT 1 FROM player_id_registry);\n";
$sql .= "INSERT INTO player_id_registry (player_id,internal_user_id)
    SELECT player_id,id FROM users WHERE player_id='$publicId' AND is_admin=1
    AND NOT EXISTS (SELECT 1 FROM player_id_registry);\nCOMMIT;\n";
$file = fopen($target, 'xb');
if (!$file || fwrite($file, $sql)!==strlen($sql)) throw new RuntimeException('No se pudo completar la exportación.');
fclose($file);
echo count($created)." tablas. Datos compartidos y un administrador inicial.\n";

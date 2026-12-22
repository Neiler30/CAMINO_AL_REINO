<?php
// Read real definitions, shadow all mutable player tables on this CLI connection.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$_SERVER['REQUEST_METHOD']='GET';
chdir(dirname(__DIR__));
require 'php/includes/db.php';
require_once 'php/includes/achievements.php';
function check_cast(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
$catalog=character_catalog();$ids=character_ids();
check_cast(count($ids)===count(array_unique($ids)),'IDs repetidos');
check_cast(!array_diff(ach_seed()['policy']['collection_characters'],$ids),'Falta un personaje original');
$badges=character_rarities();
check_cast(count(array_unique(array_column($badges,'icon')))===count($badges),'Sellos repetidos');
foreach($badges as $badge){
 $size=getimagesize($badge['icon']);
 check_cast($size&&$size[0]===144&&$size[1]===144&&$size[2]===IMAGETYPE_WEBP&&!empty($badge['motif']),'Emblema inválido');
}
foreach(['antiguo','nuevo','guia','story'] as $art){
 check_cast((bool)getimagesize('imgs/mobile/characters/kit/'.$art.'-v1.webp'),'Falta ilustración de historia');
}
$conditions=[];
foreach($catalog as $c){
 check_cast(isset(character_rarities()[$c['rarity']]),$c['id'].' sin rareza');
 if(!$c['published'])continue;
 check_cast(character_ready($c)&&count($c['times'])===8&&min($c['times'])>0,$c['id'].' sin recursos válidos');
 if($c['requirement']['type']!=='milestone')continue;
 $condition=$c['requirement']['condition'];
 check_cast(ach_supported($condition)&&!in_array($condition,$conditions,true),'Meta inválida o duplicada de '.$c['id']);
 $conditions[]=$condition;
}
mysqli_report(MYSQLI_REPORT_STRICT|MYSQLI_REPORT_ERROR);
$conn->query("CREATE TEMPORARY TABLE users(id INT PRIMARY KEY,level INT,sabiduria INT,avatar VARCHAR(50),is_admin INT,xp INT,points INT,title VARCHAR(255),is_test TINYINT DEFAULT 0)");
$conn->query("CREATE TEMPORARY TABLE user_characters(user_id INT,character_id VARCHAR(40),source VARCHAR(30),acquired_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(user_id,character_id))");
$conn->query("CREATE TEMPORARY TABLE user_level_progress(user_id INT,level_id INT,stars DECIMAL(3,1),score INT,completed_at DATETIME)");
foreach(['user_reward_progress','achievement_days','achievement_state','achievement_inventory','achievement_deliveries','recompensas_log','achievement_answers','achievement_showcase'] as $table){
 $conn->query("CREATE TEMPORARY TABLE test_$table LIKE $table");
 $conn->query("CREATE TEMPORARY TABLE $table LIKE test_$table");
}
$conn->query("INSERT INTO users VALUES (1,1,0,'peregrino',0,0,0,'',0)");
function cast_fixture(mysqli $db):array{return array_column(character_collection($db,1),null,'id');}
$a=cast_fixture($conn);
check_cast($a['abel']['state']==='locked'&&$a['noe']['requirement']['type']==='achievement','Bloqueo inicial');
try{character_equip($conn,1,'abel');throw new RuntimeException('Eludió el bloqueo');}catch(DomainException $expected){}
$conn->query("INSERT INTO user_characters(user_id,character_id,source) VALUES (1,'sara','admin-event')");
for($n=1;$n<=30;$n++)ach_q($conn,'INSERT INTO user_level_progress(user_id,level_id,stars,score) VALUES(1,?,?,0)',[$n,$n<=4?2.5:0]);
$a=cast_fixture($conn);
check_cast($a['sara']['owned']&&$a['abel']['state']==='claimable'&&!$a['abel']['owned']&&$a['eva']['progress']==10,'Progreso real');
check_cast(character_equip($conn,1,'abel',true)&&cast_fixture($conn)['peregrino']['state']==='equipped','Reclamar a Abel conserva el avatar');
try{character_equip($conn,1,'abel',true);throw new RuntimeException('Reclamación duplicada');}catch(DomainException $expected){}
check_cast(!character_equip($conn,1,'abel',false,true)&&cast_fixture($conn)['abel']['state']==='equipped','Equipar después de reclamar');
check_cast(cast_fixture($conn)['abel']['owned'],'No persistió');
$conn->query("UPDATE user_level_progress SET stars=3");
$a=cast_fixture($conn);
check_cast($a['jacob']['state']==='claimable'&&$a['jose']['state']==='locked','Umbral de Génesis o bypass V2');
$hall=ach_public($conn,1);
check_cast(count($hall['characters'])===count($a),'Galería de logros');
$a=cast_fixture($conn);
check_cast($a['jose']['achievement_ready']&&!$a['jose']['owned'],'Falta reclamación V2');
ach_claim($conn,1,$a['jose']['achievement_id']);
check_cast(cast_fixture($conn)['jose']['owned'],'Recompensa V2');
$conn->query("UPDATE users SET is_admin=1");
character_equip($conn,1,'lidia');
check_cast(!cast_fixture($conn)['lidia']['owned'],'La prueba se convirtió en adquisición');
check_cast((int)$conn->query('SELECT COUNT(*) FROM user_characters')->fetch_row()[0]===3,'Propiedad alterada');
$conn->query("UPDATE users SET is_admin=0");
check_cast(cast_fixture($conn)['lidia']['state']==='locked','Prueba sin permiso');
check_cast(count(array_filter($a,fn($c)=>$c['owned']))===4,'Propiedad confundida con desbloqueo');
$conn->query("UPDATE users SET avatar='peregrino'");
$add=$conn->prepare('INSERT INTO user_level_progress(user_id,level_id,stars,score) VALUES(1,?,3,0)');
for($n=31;$n<=1980;$n++)$add->execute([$n]);
$completed=cast_fixture($conn);
foreach($completed as $item){
 if($item['requirement']['type']==='milestone'&&!$item['owned'])
  check_cast($item['state']==='claimable','No se puede reclamar '.$item['id']);
}
check_cast(!$completed['juan_apostol']['owned'],'La excelencia no debe conceder automáticamente');
echo count($ids).' fichas, '.count($conditions).' metas únicas. OK'.PHP_EOL;

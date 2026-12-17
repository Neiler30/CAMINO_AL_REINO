<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/stories.php';
require_once __DIR__.'/../includes/progression.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$cfg=gp_defaults();
foreach($conn->query('SELECT id,points,xp FROM users') as $r){
 $r=array_map('intval',$r);echo "#{$r['id']} · legado XP ".realm_rank(min(10000,$r['xp']),$cfg)['name']." · puntos ".realm_rank($r['points'],$cfg)['name']." · {$r['xp']} XP\n";
}
if(!in_array('--apply',$argv,true))exit("Vista previa. Usa --apply después del respaldo.\n");
foreach([
 'growth_rules'=>'id INT PRIMARY KEY,revision INT NOT NULL,config LONGTEXT NOT NULL',
 'growth_versions'=>'id INT AUTO_INCREMENT PRIMARY KEY,actor INT,reason VARCHAR(180),policy VARCHAR(32),config LONGTEXT,created_at DATETIME DEFAULT CURRENT_TIMESTAMP',
 'growth_base'=>'user_id INT PRIMARY KEY,points INT,xp INT,wisdom INT,earned BIGINT,knowledge BIGINT,legacy_rank VARCHAR(60),created_at DATETIME DEFAULT CURRENT_TIMESTAMP',
 'growth_marks'=>'user_id INT,code VARCHAR(96),label VARCHAR(100),threshold_value INT,gift TEXT,origin VARCHAR(24),created_at DATETIME DEFAULT CURRENT_TIMESTAMP,claimed DATETIME NULL,PRIMARY KEY(user_id,code)',
 'growth_log'=>'id BIGINT AUTO_INCREMENT PRIMARY KEY,user_id INT,resource VARCHAR(24),delta INT,before_value INT,after_value INT,source VARCHAR(32),reference_id VARCHAR(128),actor INT,operation VARCHAR(140),revision INT,rules_hash VARCHAR(64),notice TEXT,seen TINYINT DEFAULT 0,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,INDEX(user_id,resource,id),INDEX(user_id,seen),INDEX(created_at,source)',
 'growth_orders'=>'user_id INT,request_id VARCHAR(64),product VARCHAR(40),units INT,cost INT,bundle TEXT,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(user_id,request_id),INDEX(user_id,product)'
] as $name=>$cols)$conn->query("CREATE TABLE IF NOT EXISTS $name ($cols) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->begin_transaction();
ach_q($conn,'INSERT IGNORE INTO growth_rules VALUES(1,1,?)',[st_json($cfg)]);
ach_q($conn,"INSERT IGNORE INTO growth_versions(id,reason,policy,config) VALUES(1,'Economía V2','inicio',?)",[st_json($cfg)]);
if($conn->query('SELECT revision FROM growth_rules WHERE id=1')->fetch_row()[0]==1){
 foreach($conn->query('SELECT id,points,xp,sabiduria FROM users WHERE id NOT IN(SELECT user_id FROM growth_base) FOR UPDATE') as $u){
  $u=array_map('intval',$u);$id=$u['id'];$old=st_one($conn,'SELECT stats FROM achievement_state WHERE user_id=?',[$id]);$s=json_decode($old['stats']??'{}',true);
  $a=st_one($conn,"SELECT SUM(IF(tipo IN ('puntos_nivel','evento_puntos'),GREATEST(0,valor),0)) p,SUM(IF(tipo='sabiduria',GREATEST(0,valor),0)) w FROM recompensas_log WHERE user_id=?",[$id]);
  ach_q($conn,'INSERT INTO growth_base(user_id,points,xp,wisdom,earned,knowledge,legacy_rank) VALUES(?,?,?,?,?,?,?)',[$id,$u['points'],$u['xp'],$u['sabiduria'],max(0,$u['points'],$a['p'],$s['points_earned']??0),max($u['sabiduria'],$a['w'],$s['wisdom_earned']??0),realm_rank(min(10000,$u['xp']),$cfg)['name']]);
  gp_unlock($conn,$id,$cfg,(int)$u['points'],'inicio');
 }
}
$count=0;
$install=function($metric,$n,$name,$cat,$asset)use($conn,&$count){
 $key="gp-$metric-$n";
 $count+=ach_q($conn,"INSERT IGNORE INTO reward_definitions(name,description,type,definition_key,category_id,family,conditions_json,rewards_json,asset_path,active,catalog,sort_order) VALUES(?,?,'special',? ,?,'Progresión',?,?,?,1,'official-v2',900)",[$name,$name,$key,$cat,st_json(['metric'=>$metric,'op'=>'>=','value'=>$n]),st_json([['type'=>'trophy','value'=>$key]]),$asset])->affected_rows;
};
foreach(array_slice($cfg['ranks'],1) as $r)$install('rank_'.$r['key'],1,'Alcanza '.$r['name'],'points',$r['asset']);

foreach([50,250] as $n)$install('wisdom_earned',$n,"Reúne $n de Sabiduría",'wisdom','imgs/sabiduria-ui.webp');
$install('trades',1,'Tu primer intercambio','wisdom','imgs/mobile/stories/hint-v1.webp');
$install('aid_types',4,'Descubre las cuatro Ayudas del Camino','wisdom','imgs/mobile/stories/shield-v1.webp');
if($count)$conn->query('UPDATE achievement_meta SET version=version+1 WHERE id=1');
$conn->commit();
echo "$count logros añadidos.\n";

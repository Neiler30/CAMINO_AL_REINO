<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}$_SERVER['REQUEST_METHOD']='GET';require __DIR__.'/../includes/db.php';
function ach_column($conn,$table,$name,$type){if(!$conn->query("SHOW COLUMNS FROM `$table` LIKE '$name'")->num_rows)$conn->query("ALTER TABLE `$table` ADD `$name` $type");}
foreach(['definition_key'=>'VARCHAR(100) NULL UNIQUE','category_id'=>"VARCHAR(40) NOT NULL DEFAULT 'legacy'",'family'=>"VARCHAR(100) NOT NULL DEFAULT 'legacy'",'rarity'=>"VARCHAR(20) NOT NULL DEFAULT 'common'",'conditions_json'=>'LONGTEXT NULL','rewards_json'=>'LONGTEXT NULL','asset_path'=>"VARCHAR(255) NOT NULL DEFAULT 'imgs/mobile/icons/ranking-v1.webp'",'active'=>'TINYINT NOT NULL DEFAULT 0','visibility'=>"VARCHAR(20) NOT NULL DEFAULT 'visible'",'hint'=>'VARCHAR(255) NULL','dependencies'=>'TEXT NULL','version'=>'INT NOT NULL DEFAULT 1','available_at'=>'DATETIME NULL','expires_at'=>'DATETIME NULL'] as $n=>$t)ach_column($conn,'reward_definitions',$n,$t);
foreach(['unlocked_at'=>'DATETIME NULL','definition_snapshot'=>'LONGTEXT NULL','tracked'=>'TINYINT NOT NULL DEFAULT 0'] as $n=>$t)ach_column($conn,'user_reward_progress',$n,$t);
$tables=[
'achievement_categories'=>"id VARCHAR(40) PRIMARY KEY,name VARCHAR(100),description TEXT,asset VARCHAR(255),active TINYINT DEFAULT 1,sort_order INT DEFAULT 0",
'achievement_state'=>"user_id INT PRIMARY KEY,stats LONGTEXT NOT NULL,last_evaluated DATETIME NULL,catalog_version INT DEFAULT 0,backfilled TINYINT DEFAULT 0,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE",
'achievement_days'=>"user_id INT NOT NULL,kind VARCHAR(12) NOT NULL,day DATE NOT NULL,PRIMARY KEY(user_id,kind,day),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE",
'achievement_events'=>"user_id INT NOT NULL,event_key VARCHAR(100) NOT NULL,kind VARCHAR(30),payload LONGTEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(user_id,event_key),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE",
'achievement_answers'=>"user_id INT NOT NULL,question_key CHAR(64) NOT NULL,correct TINYINT NOT NULL,discipline VARCHAR(40) NULL,PRIMARY KEY(user_id,question_key),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE",
'achievement_first_levels'=>"user_id INT NOT NULL,level_id INT NOT NULL,half_stars INT NOT NULL,attempts INT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(user_id,level_id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE",
'achievement_deliveries'=>"user_id INT NOT NULL,reward_id INT NOT NULL,payload LONGTEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(user_id,reward_id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE",
'achievement_inventory'=>"user_id INT NOT NULL,kind VARCHAR(20) NOT NULL,item_key VARCHAR(100) NOT NULL,reward_id INT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(user_id,kind,item_key),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE",
'achievement_showcase'=>"user_id INT PRIMARY KEY,trophies TEXT NOT NULL,title VARCHAR(100) NULL,frame VARCHAR(100) NULL,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE",
'achievement_audit'=>"id BIGINT AUTO_INCREMENT PRIMARY KEY,actor_id INT NULL,action VARCHAR(60),target VARCHAR(100),before_json LONGTEXT,after_json LONGTEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
'achievement_meta'=>"id INT PRIMARY KEY,version INT NOT NULL"
];foreach($tables as $t=>$fields)$conn->query("CREATE TABLE IF NOT EXISTS `$t` ($fields) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
ach_column($conn,'questions','academic_discipline','VARCHAR(40) NULL');
ach_column($conn,'achievement_state','evaluated_stats','LONGTEXT NULL');
$conn->query('INSERT IGNORE INTO achievement_meta(id,version) VALUES(1,1)');
if($conn->query("SHOW TABLES LIKE 'achievement_catalog_migrations'")->num_rows && $conn->query('SELECT 1 FROM achievement_catalog_migrations WHERE version=2')->num_rows){echo "V2 is installed. V1 seeder skipped.\n";exit;}
$seed=json_decode(file_get_contents(__DIR__.'/../../data/achievements.seed.json'),true);
$q=$conn->prepare('INSERT IGNORE INTO achievement_categories(id,name,description,asset,active,sort_order) VALUES(?,?,?,?,?,?)');foreach($seed['categories'] as $c){$active=(int)$c['active'];$q->bind_param('ssssii',$c['id'],$c['name'],$c['description'],$c['asset'],$active,$c['sort']);$q->execute();}
$conn->query("INSERT IGNORE INTO achievement_categories VALUES('legacy','Legado','Premios conservados de tu aventura anterior.','imgs/mobile/icons/gift-v1.webp',1,99)");
$fields=['definition_key','name','description','type','condition_type','condition_value','reward_type','reward_value','sort_order','category_id','family','rarity','conditions_json','rewards_json','asset_path','active','visibility','hint','dependencies','version'];
$q=$conn->prepare('INSERT IGNORE INTO reward_definitions('.implode(',',$fields).') VALUES('.implode(',',array_fill(0,count($fields),'?')).')');
foreach($seed['definitions'] as $r)$q->execute([$r['key'],$r['name'],$r['description'],'special','engine','1','special','',$r['sort'],$r['category'],$r['family'],$r['rarity'],json_encode($r['conditions']),json_encode($r['rewards']),$r['asset'],(int)$r['active'],$r['visibility'],$r['hint'],json_encode($r['dependencies']),1]);
// Upgrade only untouched draft descriptions; subsequent admin versions are authoritative.
foreach($seed['definitions'] as $r){$q=$conn->prepare("UPDATE reward_definitions SET description=?,hint=?,rewards_json=? WHERE definition_key=? AND version=1 AND description LIKE '%en este objetivo.'");$q->execute([$r['description'],$r['hint'],json_encode($r['rewards']),$r['key']]);}
// Preserve every legacy definition and ownership record; legacy claims remain readable.
$conn->query("UPDATE reward_definitions SET definition_key=CONCAT('legacy-',id) WHERE definition_key IS NULL");
foreach($conn->query("SELECT * FROM reward_definitions WHERE conditions_json IS NULL")->fetch_all(MYSQLI_ASSOC) as $r){
 $metric=match($r['type']){'book_completion'=>'books_completed','ranking'=>'points_balance','level'=>'campaign_level','streak'=>$r['condition_type']==='consecutive_days'?'login_best':'legacy_perfect_best',default=>'unsupported'};
 $kind=match($r['reward_type']){'avatar'=>'character','xp_bonus'=>'xp',default=>$r['reward_type']};$value=$r['reward_value'];if($kind==='character'){foreach(json_decode(file_get_contents(__DIR__.'/../../data/characters.json'),true) as $ch)if(mb_strtolower($ch['name'])===mb_strtolower($value))$value=$ch['id'];}
 $rq=[['type'=>$kind,'value'=>$value]];$cond=['metric'=>$metric,'op'=>'>=','value'=>max(1,(int)$r['condition_value'])];$up=$conn->prepare('UPDATE reward_definitions SET conditions_json=?,rewards_json=?,dependencies=? WHERE id=?');$up->execute([json_encode($cond),json_encode($rq),'[]',$r['id']]);
}
$conn->query("INSERT IGNORE INTO user_reward_progress(user_id,reward_id,current_progress,required_progress,status,claimed_at) SELECT user_id,reward_id,1,1,'claimed',unlocked_at FROM user_rewards");
$conn->query("UPDATE user_reward_progress SET unlocked_at=COALESCE(claimed_at,updated_at) WHERE status IN ('unlocked','claimed') AND unlocked_at IS NULL");
$conn->query("UPDATE user_reward_progress p JOIN reward_definitions d ON d.id=p.reward_id SET p.definition_snapshot=d.rewards_json WHERE p.status IN ('unlocked','claimed') AND p.definition_snapshot IS NULL");
// Only dates explicitly stored by the old game are recoverable. Do not infer streaks.
$conn->query("INSERT IGNORE INTO achievement_days(user_id,kind,day) SELECT user_id,'login',login_date FROM daily_logins");
$conn->query("INSERT IGNORE INTO achievement_days(user_id,kind,day) SELECT user_id,'activity',DATE(completed_at) FROM user_level_progress WHERE stars>0 AND completed_at IS NOT NULL");
$conn->query("INSERT IGNORE INTO achievement_inventory(user_id,kind,item_key,reward_id) SELECT user_id,'trophy',CONCAT('reward-',reward_id),reward_id FROM user_reward_progress WHERE status='claimed'");
$conn->query("INSERT IGNORE INTO achievement_inventory(user_id,kind,item_key) SELECT id,'title',title FROM users WHERE title IS NOT NULL AND title<>''");
require_once __DIR__.'/../includes/characters.php';
foreach($conn->query("SELECT p.user_id,p.reward_id,p.definition_snapshot FROM user_reward_progress p WHERE p.status='claimed'")->fetch_all(MYSQLI_ASSOC) as $p){foreach(json_decode($p['definition_snapshot']??'[]',true) as $r){
 if($r['type']==='character'&&in_array($r['value'],character_ids(),true)){$q=$conn->prepare("INSERT IGNORE INTO user_characters(user_id,character_id,source) VALUES(?,?,'legacy-reward')");$q->execute([$p['user_id'],$r['value']]);}
 elseif(in_array($r['type'],['title','badge','medallion','collectible'])){$q=$conn->prepare('INSERT IGNORE INTO achievement_inventory(user_id,kind,item_key,reward_id) VALUES(?,?,?,?)');$q->execute([$p['user_id'],$r['type'],(string)$r['value'],$p['reward_id']]);}
}}
echo "Achievement schema and catalog installed without replacing existing definitions or ownership.\n";

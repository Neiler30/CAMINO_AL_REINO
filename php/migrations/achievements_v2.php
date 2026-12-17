<?php
// Explicit CLI migration, never run from a player request. Existing IDs and ledgers survive.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$_SERVER['REQUEST_METHOD']='GET';require __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/achievements.php';
foreach(['catalog'=>"VARCHAR(30) NOT NULL DEFAULT 'archived-v1'",'pending_reason'=>'VARCHAR(255) NULL'] as $name=>$type){
 if(!$conn->query("SHOW COLUMNS FROM reward_definitions LIKE '$name'")->num_rows)$conn->query("ALTER TABLE reward_definitions ADD `$name` $type");
}
$conn->query("CREATE TABLE IF NOT EXISTS achievement_catalog_migrations(version INT PRIMARY KEY,applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,report LONGTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->begin_transaction();
try{
 // The same lock order as claims and reset. Migration is safe against concurrent gameplay.
 $users=$conn->query('SELECT id FROM users ORDER BY id FOR UPDATE')->fetch_all(MYSQLI_ASSOC);
 $conn->query('SELECT id FROM achievement_meta WHERE id=1 FOR UPDATE');
 if($conn->query('SELECT 1 FROM achievement_catalog_migrations WHERE version=2')->num_rows){$conn->commit();echo "V2 already installed; edits and player state preserved.\n";exit;}
 $old=$conn->query('SELECT * FROM reward_definitions ORDER BY id')->fetch_all(MYSQLI_ASSOC);
 $oldByKey=array_column($old,null,'definition_key');
 $conn->query("UPDATE reward_definitions SET active=0,catalog='archived-v1',definition_key=CONCAT('archived-v1-',id)");
 $conn->query('UPDATE achievement_categories SET active=0');
 foreach(ach_seed()['categories'] as $cat)ach_q($conn,'INSERT INTO achievement_categories(id,name,description,asset,active,sort_order) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),asset=VALUES(asset),active=VALUES(active),sort_order=VALUES(sort_order)',[$cat['id'],$cat['name'],$cat['description'],$cat['asset'],(int)$cat['active'],$cat['sort']]);
 $map=[];$carried=0;
 foreach(ach_seed()['definitions'] as $d){
  ach_q($conn,"INSERT INTO reward_definitions(definition_key,name,description,type,condition_type,condition_value,reward_type,reward_value,sort_order,category_id,family,rarity,conditions_json,rewards_json,asset_path,active,visibility,hint,dependencies,version,catalog,pending_reason) VALUES(?,?,?,'special','engine',1,'special','',?,?,?,?,?,?,?,?,?,?,?,2,'official-v2',?)",[$d['key'],$d['name'],$d['description'],$d['sort'],$d['category'],$d['family'],$d['rarity'],json_encode($d['conditions']),json_encode($d['rewards']),$d['asset'],(int)$d['active'],$d['visibility'],$d['hint'],json_encode($d['dependencies']),$d['pending_reason']]);
  $newId=$conn->insert_id;$prior=$oldByKey[$d['key']]??null;
  // Carry only a genuinely equivalent, already claimed official precursor. Never grant money again.
  if($prior&&json_decode($prior['conditions_json'],true)==$d['conditions']){
   $map[(int)$prior['id']]=$newId;
   foreach(ach_q($conn,"SELECT * FROM user_reward_progress WHERE reward_id=? AND status='claimed'",[$prior['id']])->get_result() as $p){
    ach_q($conn,"INSERT INTO user_reward_progress(user_id,reward_id,current_progress,required_progress,status,claimed_at,unlocked_at,definition_snapshot) VALUES(?,?,10000,10000,'claimed',?,?,?)",[$p['user_id'],$newId,$p['claimed_at'],$p['unlocked_at'],$p['definition_snapshot']]);
    ach_q($conn,'INSERT INTO achievement_deliveries(user_id,reward_id,payload) VALUES(?,?,?)',[$p['user_id'],$newId,json_encode(['name'=>$d['name'],'rewards'=>[],'already'=>true,'migrated_from'=>(int)$prior['id']])]);
    ach_q($conn,"INSERT IGNORE INTO achievement_inventory(user_id,kind,item_key,reward_id) VALUES(?,'trophy',?,?)",[$p['user_id'],'reward-'.$newId,$newId]);$carried++;
   }
  }
 }
 // Old showcase IDs stay in the audit; only equivalent new distinctions are publicly displayed.
 foreach($conn->query('SELECT * FROM achievement_showcase')->fetch_all(MYSQLI_ASSOC) as $show){$next=[];foreach(json_decode($show['trophies'],true) as $id)if(isset($map[$id]))$next[]=$map[$id];ach_q($conn,'UPDATE achievement_showcase SET trophies=? WHERE user_id=?',[json_encode(array_values(array_unique($next))),$show['user_id']]);}
 ach_q($conn,"INSERT INTO achievement_audit(action,target,before_json,after_json) VALUES('catalog-archive','v1',?,?)",[json_encode($old),json_encode(['canonical_map'=>$map,'aliases'=>ach_seed()['aliases']])]);
 $conn->query('UPDATE achievement_meta SET version=version+1 WHERE id=1');
 $recognized=0;foreach($users as $u)$recognized+=count(ach_evaluate($conn,(int)$u['id'],true));
 $report=['official'=>count(ach_seed()['definitions']),'active'=>count(array_filter(ach_seed()['definitions'],fn($d)=>$d['active'])),'archived'=>count($old),'carried_claims'=>$carried,'users_reevaluated'=>count($users),'recognized'=>$recognized];
 ach_q($conn,'INSERT INTO achievement_catalog_migrations(version,report) VALUES(2,?)',[json_encode($report)]);
 $conn->commit();echo json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n";
}catch(Throwable $e){$conn->rollback();throw $e;}

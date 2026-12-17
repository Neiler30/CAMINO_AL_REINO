<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$_SERVER['REQUEST_METHOD']='GET';require __DIR__.'/../includes/db.php';require __DIR__.'/../includes/achievements.php';
$conn->begin_transaction();try{
 $conn->query('SELECT id FROM users ORDER BY id FOR UPDATE');$conn->query('SELECT id FROM achievement_meta WHERE id=1 FOR UPDATE');
 if($conn->query('SELECT 1 FROM achievement_catalog_migrations WHERE version=202')->num_rows){$conn->commit();echo "Organization already installed.\n";exit;}
 foreach(ach_seed()['categories'] as $c)ach_q($conn,'INSERT INTO achievement_categories(id,name,description,asset,active,sort_order) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),asset=VALUES(asset),active=VALUES(active),sort_order=VALUES(sort_order)',[$c['id'],$c['name'],$c['description'],$c['asset'],(int)$c['active'],$c['sort']]);
 $added=0;
 foreach(ach_seed()['definitions'] as $d){
  if($d['category']==='activity'){$q=ach_q($conn,"INSERT IGNORE INTO reward_definitions(definition_key,name,description,type,condition_type,condition_value,reward_type,reward_value,sort_order,category_id,family,rarity,conditions_json,rewards_json,asset_path,active,visibility,hint,dependencies,version,catalog) VALUES(?,?,?,'special','engine',1,'special','',?,?,?,?,?,?,?,1,'visible','','[]',3,'official-v2')",[$d['key'],$d['name'],$d['description'],$d['sort'],$d['category'],$d['family'],$d['rarity'],json_encode($d['conditions']),json_encode($d['rewards']),$d['asset']]);$added+=$q->affected_rows;}
  elseif(in_array($d['category'],['mastery','personalization']))ach_q($conn,"UPDATE reward_definitions SET category_id=? WHERE definition_key=? AND catalog='official-v2'",[$d['category'],$d['key']]);
 }
 $conn->query('UPDATE achievement_meta SET version=version+1 WHERE id=1');$recognized=0;foreach($conn->query('SELECT id FROM users')->fetch_all(MYSQLI_ASSOC) as $u)$recognized+=count(ach_evaluate($conn,(int)$u['id'],true));
 $report=['added'=>$added,'activity_total'=>8,'activity_streak'=>8,'recognized'=>$recognized];ach_q($conn,'INSERT INTO achievement_catalog_migrations(version,report) VALUES(202,?)',[json_encode($report)]);ach_q($conn,"INSERT INTO achievement_audit(action,target,after_json) VALUES('organization','202',?)",[json_encode($report)]);$conn->commit();echo json_encode($report)."\n";
}catch(Throwable $e){$conn->rollback();throw $e;}

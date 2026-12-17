<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$_SERVER['REQUEST_METHOD']='GET';require __DIR__.'/../includes/db.php';require __DIR__.'/../includes/achievements.php';
$conn->begin_transaction();try{
 $conn->query('SELECT id FROM users ORDER BY id FOR UPDATE');$conn->query('SELECT id FROM achievement_meta WHERE id=1 FOR UPDATE');
 if($conn->query('SELECT 1 FROM achievement_catalog_migrations WHERE version=201')->num_rows){$conn->commit();echo "V2 book links already installed.\n";exit;}
 $changes=[];
 foreach(ach_seed()['definitions'] as $seed){$d=ach_q($conn,"SELECT * FROM reward_definitions WHERE definition_key=? AND catalog='official-v2'",[$seed['key']])->get_result()->fetch_assoc();if(!$d||(int)$d['version']!==2)continue;
  if($d['description']===$seed['description']&&$d['rarity']===$seed['rarity']&&json_decode($d['rewards_json'],true)==$seed['rewards'])continue;
  ach_q($conn,'UPDATE reward_definitions SET description=?,rarity=?,rewards_json=?,version=3 WHERE id=?',[$seed['description'],$seed['rarity'],json_encode($seed['rewards']),$d['id']]);$changes[]=$d['definition_key'];
  // Previously unlocked medallions receive the correct character without a second economic prize.
  foreach(ach_q($conn,"SELECT * FROM user_reward_progress WHERE reward_id=? AND status IN ('unlocked','claimed')",[$d['id']])->get_result() as $p){
   $frozen=json_decode($p['definition_snapshot']??$d['rewards_json'],true);$existing=array_column(array_filter($frozen,fn($r)=>$r['type']==='character'),'value');
   foreach($seed['rewards'] as $r)if($r['type']==='character'&&!in_array($r['value'],$existing,true)){
    $frozen[]=$r;
    if($p['status']==='claimed'&&ach_condition($seed['conditions'],ach_snapshot($conn,(int)$p['user_id']))['met']){
     ach_q($conn,"INSERT IGNORE INTO user_characters(user_id,character_id,source) VALUES(?,?,'achievement-v2')",[$p['user_id'],$r['value']]);
     $receipt=ach_q($conn,'SELECT payload FROM achievement_deliveries WHERE user_id=? AND reward_id=?',[$p['user_id'],$d['id']])->get_result()->fetch_assoc();if($receipt){$payload=json_decode($receipt['payload'],true);$payload['rewards'][]=$r;$payload['v2_book_link']=true;ach_q($conn,'UPDATE achievement_deliveries SET payload=? WHERE user_id=? AND reward_id=?',[json_encode($payload),$p['user_id'],$d['id']]);}
    }
   }ach_q($conn,'UPDATE user_reward_progress SET definition_snapshot=? WHERE user_id=? AND reward_id=?',[json_encode($frozen),$p['user_id'],$d['id']]);
  }
 }
 $conn->query('UPDATE achievement_meta SET version=version+1 WHERE id=1');ach_q($conn,"INSERT INTO achievement_audit(action,target,after_json) VALUES('v2-book-links','201',?)",[json_encode($changes)]);ach_q($conn,'INSERT INTO achievement_catalog_migrations(version,report) VALUES(201,?)',[json_encode(['updated'=>$changes])]);$conn->commit();echo count($changes)." official links / descriptions polished.\n";
}catch(Throwable $e){$conn->rollback();throw $e;}

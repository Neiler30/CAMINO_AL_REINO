<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$_SERVER['REQUEST_METHOD']='GET';require __DIR__.'/../includes/db.php';require __DIR__.'/../includes/achievements.php';
$conn->begin_transaction();try{
 $conn->query('SELECT id FROM achievement_meta WHERE id=1 FOR UPDATE');if($conn->query('SELECT 1 FROM achievement_catalog_migrations WHERE version=203')->num_rows){$conn->commit();echo "Editorial revision already installed.\n";exit;}
 $changed=[];foreach(ach_seed()['definitions'] as $s){$d=ach_q($conn,"SELECT * FROM reward_definitions WHERE catalog='official-v2' AND definition_key=?",[$s['key']])->get_result()->fetch_assoc();if(!$d||$d['version']>3)continue;if($d['rarity']===$s['rarity']&&$d['pending_reason']===$s['pending_reason'])continue;ach_q($conn,'UPDATE reward_definitions SET rarity=?,pending_reason=?,version=version+1 WHERE id=?',[$s['rarity'],$s['pending_reason'],$d['id']]);$changed[]=$s['key'];}
 $conn->query('UPDATE achievement_meta SET version=version+1 WHERE id=1');ach_q($conn,'INSERT INTO achievement_catalog_migrations(version,report) VALUES(203,?)',[json_encode($changed)]);ach_q($conn,"INSERT INTO achievement_audit(action,target,after_json) VALUES('editorial','203',?)",[json_encode($changed)]);$conn->commit();echo count($changed)." editorial updates; no progression changes.\n";
}catch(Throwable $e){$conn->rollback();throw $e;}

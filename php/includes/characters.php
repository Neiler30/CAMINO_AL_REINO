<?php
require_once __DIR__.'/player_identity.php';
function character_catalog(bool $planned=false):array {$file=fopen(__DIR__.'/../../data/characters.json','r');flock($file,LOCK_SH);try{$list=json_decode(stream_get_contents($file),true,512,JSON_THROW_ON_ERROR);return $planned?$list:array_values(array_filter($list,fn($c)=>$c['requirement']['type']!=='treasure'||$c['published']));}finally{flock($file,LOCK_UN);fclose($file);}}
function character_asset(string $id,string $type='still'):string {foreach(character_catalog() as $c)if($c['id']===$id)return $c['assets'][$type]??$c['assets']['still'];return 'imgs/mobile/characters/peregrino-'.$type.'-v1.webp';}
function character_ids():array {return array_column(character_catalog(),'id');}
function character_rarities():array {
 static $tiers;
 return $tiers??=json_decode(file_get_contents(__DIR__.'/../../data/character-rarities.json'),true,512,JSON_THROW_ON_ERROR);
}
function character_resources(array $c):array {
 $issues=[];
 foreach(['still'=>[320,440],'portrait'=>[128,128],'idle'=>[1280,880]] as $key=>$expected){
  $path=$c['assets'][$key]??'';
  $file=__DIR__.'/../../'.$path;
  if(!preg_match('~^imgs/mobile/[a-zA-Z0-9_/-]+\.(webp|png)$~D',$path)||!is_file($file)){
   $issues[$key]='Falta '.$key;continue;
  }
  $dim=@getimagesize($file);
  if(!$dim||!in_array($dim[2],[IMAGETYPE_WEBP,IMAGETYPE_PNG],true)||[$dim[0],$dim[1]]!==$expected)
   $issues[$key]=$key.' debe medir '.implode(' × ',$expected);
 }
 return $issues;
}
function character_ready(array $c):bool {
 return in_array('playable',$c['roles']??['playable'],true)&&!character_resources($c);
}
function character_goals(mysqli $conn,int $uid):array {
 $goals=[];
 $stmt=$conn->prepare("SELECT d.id,d.name,d.description,d.active,d.pending_reason,d.rewards_json,p.status,p.current_progress
 FROM reward_definitions d LEFT JOIN user_reward_progress p ON p.reward_id=d.id AND p.user_id=?
 WHERE d.catalog='official-v2' AND d.rewards_json IS NOT NULL ORDER BY d.sort_order");
 $stmt->execute([$uid]);
 foreach($stmt->get_result() as $a)foreach(json_decode($a['rewards_json'],true) as $reward){
  if($reward['type']==='character'&&empty($reward['pending']))$goals[$reward['value']]=$a;
 }
 return $goals;
}
// The same JSON fallback as campaign play. A missing future chapter is informational,
// never a reason to revoke previously earned progress.
function character_future_goals(mysqli $conn,array $catalog):array {
 require_once __DIR__.'/questions_repository.php';
 $available=[];$missing=[];
 foreach($conn->query('SELECT b.slug, q.level FROM questions q JOIN books b ON b.id=q.book_id GROUP BY b.slug,q.level HAVING COUNT(*)>=10') as $row)
  $available[$row['slug']][(int)$row['level']]=true;
 foreach($catalog as $c){
  $condition=$c['requirement']['condition']??null;
  if(!$condition)continue;
  foreach($condition['all']??[$condition] as $part){
   [$type,$key,$unit]=explode('.',$part['metric']);
   $level=$unit==='levels'?$part['value']:(int)ceil($part['value']/3);
   $targets=[$key];
   if($type==='group'){
    $targets=array_column(array_filter(ach_seed()['books'],fn($book)=>$book['group']===$key),'key');$level=30;
   }
   foreach($targets as $slug){
    $available[$slug][$level]??=count(questions_load_from_json($slug,$level))>=10;
    if(!$available[$slug][$level])$missing[$c['id']]=true;
   }
  }
 }
 return $missing;
}
function character_collection(mysqli $conn,int $userId,bool $presentation=true):array {
 require_once __DIR__.'/achievements.php';
 $u=ach_q($conn,'SELECT avatar,level,sabiduria,is_admin FROM users WHERE id=?',[$userId])->get_result()->fetch_assoc();
 if(!$u)return [];
 $owned=[];
 foreach(ach_q($conn,'SELECT character_id,acquired_at FROM user_characters WHERE user_id=?',[$userId])->get_result() as $row)
  $owned[$row['character_id']]=$row['acquired_at']??'';
 $rewards=[];
 foreach(ach_q($conn,"SELECT p.reward_id,d.reward_type,d.reward_value FROM user_reward_progress p LEFT JOIN reward_definitions d ON d.id=p.reward_id WHERE p.user_id=? AND p.status='claimed'",[$userId])->get_result() as $row){
  $rewards[]=(int)$row['reward_id'];
  if($row['reward_type']==='avatar')$owned[$row['reward_value']]??='';
 }
 $goals=character_goals($conn,$userId);
 $reopen=array_column(ach_q($conn,"SELECT item FROM player_admin_flags WHERE user_id=? AND kind='reopen' AND item LIKE 'cast-%'",[$userId])->get_result()->fetch_all(MYSQLI_ASSOC),'item');
 $stats=['wisdom_earned'=>gp_summary($conn,$userId)['knowledge']];ach_campaign_metrics($conn,$userId,$stats);
 $result=[];$catalog=character_catalog();$future=$presentation?character_future_goals($conn,$catalog):[];
 foreach($catalog as $c){
  $id=$c['id'];$equipped=$u['avatar']===$id;
  $has=$c['initial']||isset($owned[$id])||($equipped&&!$u['is_admin']&&$c['requirement']['type']!=='milestone');
  $equipped=$equipped&&($has||$u['is_admin']);
  $preview=(bool)$u['is_admin']&&!$has;
  if((!$c['published']&&!$has&&!$equipped)||!character_ready($c))continue;
  $c['owned']=$has;$c['acquiredAt']=$owned[$id]??null;
  $c['adminPreview']=$preview;$c['tier']=character_rarities()[$c['rarity']??'common'];
  $r=$c['requirement'];$ready=false;
  if(isset($goals[$id])){
   // Existing V2 rewards must go through ach_claim, including any attached trophies.
   $goal=$goals[$id];$c['achievement_id']=(int)$goal['id'];
   $c['achievement_ready']=$goal['active']&&$goal['status']==='unlocked';
   $c['requirement']=['type'=>'achievement','value'=>100,'label'=>($goal['active']?'':'Próximamente · ').$goal['name'],'detail'=>$goal['description']];
   $c['progress']=round((int)$goal['current_progress']/100,1);
  }elseif($r['type']==='milestone'){
   $p=ach_condition($r['condition'],$stats);
   $ready=$p['met'];$c['future']=!$ready&&isset($future[$id]);$c['progress']=min($p['current'],$p['target']);
   $c['steps']=array_map(fn($node)=>ach_condition($node,$stats),$r['condition']['all']??[$r['condition']]);
  }else{
   $value=match($r['type']){
    'level'=>(int)$u['level'],'stars'=>$stats['stars'],'wisdom'=>max((int)$u['sabiduria'],$stats['wisdom_earned']??0),
    'reward'=>in_array((int)$r['value'],$rewards,true)?(int)$r['value']:0,default=>0
   };
   $ready=!in_array($r['type'],['event','treasure'],true)&&$value>=(int)$r['value'];
   $c['progress']=min($value,(int)$r['value']);
  }
  if(in_array('cast-'.$id,$reopen,true))$ready=true;
  $c['state']=$equipped?'equipped':(($has||$preview)?'unlocked':(($ready&&$c['published'])?'claimable':'locked'));
  $result[]=$c;
 }
 return $result;
}

function character_equip(mysqli $conn,int $uid,string $id,bool $claimOnly=false,bool $ownedOnly=false):bool {
 $found=null;
 $conn->begin_transaction();try{
  $q=$conn->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');$q->execute([$uid]);$q->get_result()->fetch_assoc();$q->close();
  foreach(character_collection($conn,$uid,false) as $c)if($c['id']===$id)$found=$c;
  if(!$found||!in_array($found['state'],['unlocked','equipped','claimable'],true)){throw new DomainException('Todavía no has desbloqueado este personaje.');}
  if($claimOnly&&$found['state']!=='claimable')throw new DomainException('El personaje ya se obtuvo o no se puede reclamar.');
  if($ownedOnly&&!$found['owned'])throw new DomainException('Este personaje aún no está en tu colección.');
  if(!$found['adminPreview']){
   if($found['state']==='claimable')gp_consume_reopen($conn,$uid,'cast-'.$id);
   $source=$found['requirement']['type']==='milestone'?'achievement':'progress';
   $q=$conn->prepare("INSERT IGNORE INTO user_characters(user_id,character_id,source) VALUES(?,?,?)");
   $q->execute([$uid,$id,$source]);
  }
  if(!$claimOnly){
   $q=$conn->prepare('UPDATE users SET avatar=? WHERE id=?');$q->bind_param('si',$id,$uid);$q->execute();
  }
  $conn->commit();
  return $found['state']==='claimable';
 }catch(Throwable $e){
  $conn->rollback();throw $e;
 }
}

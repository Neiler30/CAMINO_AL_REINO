<?php
declare(strict_types=1);

// Only the active, individually claimable rewards in the player's hall.
// pc_process owns the transaction and locks the account and its inventories.
function pc_reopen_rewards(mysqli $db,int $id,int $actor,string $reason):void{
 $u=pc_user($db,$id,true);
 $cfg=gp_config($db);
 $assets=array_column(character_catalog(),null,'id');
 $amounts=[];$goals=[];$marks=[];$characters=[];$direct=[];$objects=[];
 $add=function(string $key,$qty)use(&$amounts){
  st_check(in_array($key,['xp','points','sabiduria',...GP_ITEMS],true)&&is_int($qty)&&$qty>0,'Importe no reconocido. Revisa el recibo.');
  $amounts[$key]=($amounts[$key]??0)+$qty;
 };
 $rows=st_rows($db,"SELECT p.reward_id,d.name,d.definition_key,a.payload
  FROM user_reward_progress p JOIN reward_definitions d ON d.id=p.reward_id
  JOIN achievement_categories c ON c.id=d.category_id AND c.active=1
  LEFT JOIN achievement_deliveries a ON a.user_id=p.user_id AND a.reward_id=p.reward_id
  WHERE p.user_id=? AND p.status='claimed' AND d.active=1 AND d.catalog='official-v2'
  ORDER BY p.reward_id FOR UPDATE",[$id]);
 foreach($rows as $row){
  if(str_starts_with($row['definition_key'],'gp-experience_level-'))continue;
  $rid=(int)$row['reward_id'];
  $receipt=json_decode($row['payload']??'null',true);
  $items=$receipt['rewards']??null;
  st_check(is_array($items)&&empty($receipt['already'])&&empty($receipt['pending'])&&!ach_pending_rewards($items),
    'Falta un recibo verificable o hay contenido pendiente en '.$row['name'].'. No se retiró nada.');
  $goals[$rid]=$items;
  $objects[]=['trophy','reward-'.$rid,$rid];
  foreach($items as $item){
   $type=$item['type'];$key=$item['value'];
   if(in_array($type,['points','xp','wisdom'],true))$add($type==='wisdom'?'sabiduria':$type,(int)$key);
   elseif($type==='character')$characters[$key]=true;
   else $objects[]=[$type,(string)$key,$rid];
  }
 }
 foreach(st_rows($db,"SELECT code,gift FROM growth_marks WHERE user_id=? AND claimed IS NOT NULL
  AND (code LIKE 'rank-%' OR code LIKE 'pass-%') ORDER BY code FOR UPDATE",[$id]) as $row){
  $code=$row['code'];$gift=json_decode($row['gift'],true,512,JSON_THROW_ON_ERROR);
  if(!$gift)continue;
  if(str_starts_with($code,'pass-')){
   $slot=substr($code,5);
   if(isset($gift['look'])){
    require_once __DIR__.'/vault.php';
    $vault??=wt_rules($db);
    $look=$gift['look'];unset($gift['look']);
    $piece=$vault['items'][$look]??null;
    st_check(isset($piece['lookVersion']),'Falta la pieza del recibo del Pase.');
    if($look!==THANKS_KEY){
     $objects[]=[$piece['kind'],look_key($look,$piece),null];
     $equipment??=wt_state($db,$id);
     if(($equipment['equipment'][$piece['kind']]??null)===$look){
      unset($equipment['equipment'][$piece['kind']]);
      wt_save($db,$id,$equipment);
     }
    }
   }
   st_check(isset($cfg['pass'][$slot])&&count($gift)===1&&in_array(array_key_first($gift),[...GP_ITEMS,'sabiduria'],true),
     'El pase contiene un premio fuera del catálogo actual. No se retiró nada.');
  }
  foreach($gift as $key=>$value){
   if(in_array($key,['badge','title','trophy'],true))$objects[]=[$key,$value,null];
   else $add($key,$value);
  }
  $marks[]=$code;
 }
 $linked=character_goals($db,$id);
 foreach(st_rows($db,"SELECT character_id,source FROM user_characters WHERE user_id=? AND source IN ('progress','achievement') FOR UPDATE",[$id]) as $r){
  $key=$r['character_id'];$c=$assets[$key]??null;
  if(!$c||$c['initial']||!$c['published']||!character_ready($c))continue;
  if(!isset($characters[$key])){
   if(isset($linked[$key])||in_array($c['requirement']['type'],['event','treasure'],true))continue;
   $direct[]=$key;
  }
  if($u['avatar']===$key)pc_write($db,$id,'avatar',campaign_sex_guide($u['sexo'])??'peregrino');
  ach_q($db,'DELETE FROM user_characters WHERE user_id=? AND character_id=?',[$id,$key]);
 }
 st_check($goals||$marks||$direct,'No hay premios reclamados para retirar.');
 $bag=st_bag($db,$id,true);
 $names=['points'=>'puntos','xp'=>'XP','sabiduria'=>'Sabiduría','half'=>'50/50','hint'=>'Pista','heart'=>'Vida','shield'=>'Escudo'];
 $missing=[];
 foreach($amounts as $key=>$qty){
  $has=(int)($u[$key]??$bag[$key]??0);
  if($has<$qty)$missing[]=$names[$key].' (disponible '.$has.', se requieren '.$qty.')';
 }
 st_check(!$missing,'No se retiró nada. Saldo insuficiente de '.implode(', ',$missing).'.');
 $op=bin2hex(random_bytes(16));
 foreach($amounts as $key=>$qty){
  if(in_array($key,GP_ITEMS,true)){
   while($qty>0){
    $chunk=min(100,$qty);
    st_check(st_move($db,$id,$key,-$chunk,'revoke_claim','premios',"$op-$key-$qty",$actor,$reason));
    $qty-=$chunk;
   }
  }else gp_change($db,$id,$key,-$qty,'revoke_claim','premios',$actor,$op);
 }
 foreach($objects as [$kind,$key,$rid]){
  if($kind==='title'&&thanks_reserved($key))continue;
  // Respect an item owned through a different award.
  $deleted=ach_q($db,'DELETE FROM achievement_inventory WHERE user_id=? AND kind=? AND item_key=? AND reward_id <=> ?',[$id,$kind,$key,$rid]);
  if($deleted->affected_rows&&$kind==='title'){
   ach_q($db,'UPDATE users SET title=NULL WHERE id=? AND title=?',[$id,$key]);
   ach_q($db,'UPDATE achievement_showcase SET title=NULL WHERE user_id=? AND title=?',[$id,$key]);
  }
 }
 foreach($goals as $rid=>$items){
  ach_q($db,"UPDATE user_reward_progress SET status='unlocked',claimed_at=NULL,definition_snapshot=? WHERE user_id=? AND reward_id=?",[st_json($items),$id,$rid]);
  pc_flag($db,$id,'reopen','goal-'.$rid,'yes');
 }
 if($goals&&($show=st_one($db,'SELECT trophies FROM achievement_showcase WHERE user_id=?',[$id]))){
  $keep=array_values(array_diff(json_decode($show['trophies'],true),array_keys($goals)));
  ach_q($db,'UPDATE achievement_showcase SET trophies=? WHERE user_id=?',[st_json($keep),$id]);
 }
 foreach($marks as $code){
  ach_q($db,'UPDATE growth_marks SET claimed=NULL WHERE user_id=? AND code=?',[$id,$code]);
  pc_flag($db,$id,'reopen',$code,'yes');
 }
 foreach($direct as $key)pc_flag($db,$id,'reopen','cast-'.$key,'yes');
}

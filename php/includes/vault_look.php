<?php
require_once __DIR__.'/vault_catalog.php';
function wt_looks(mysqli $db,array $ids,bool $internal=false):array{
 if(!$ids)return [];
 $where=$internal?'u.id':'u.player_id';
 $rows=st_rows($db,"SELECT u.player_id,u.title,u.avatar,v.equipment FROM users u LEFT JOIN vault_users v ON v.user_id=u.id WHERE $where IN (".implode(',',array_fill(0,count($ids),'?')).")",$ids);
 $out=[];$cfg=wt_rules($db);$items=$cfg['items'];
 foreach($rows as $u){
  $e=json_decode($u['equipment']??'{}',true);
  $out[$u['player_id']]=['frame'=>$items[$e['frame']??'']['asset']??'','backdrop'=>$items[$e['backdrop']??'']['asset']??'','effect'=>$e['effect']??'','effectArt'=>array_intersect_key($items[$e['effect']??'']??[],['motion'=>1,'asset'=>1]),'stars'=>$items[$e['stars']??'']['asset']??'','banner'=>look_title($items,$u['title']),'title'=>$u['title']??'','portrait'=>character_asset($u['avatar'],'portrait')];
 }
 // Las entregas de administración solo se envían al HUD del titular.
 if($internal&&count($rows)===1&&count($ids)===1){
  $player=$rows[0]['player_id'];
  $pending=st_rows($db,"SELECT op,code FROM vault_receipts WHERE user_id=? AND action='grant' AND seen=0 ORDER BY created LIMIT 5",[$ids[0]]);
  foreach($pending as $grant){
   $p=$items[$grant['code']]??null;
   if($p)$out[$player]['grants'][]=$grant+['appearance'=>$p,'revision'=>$cfg['revision']];
  }
 }
 return $out;
}

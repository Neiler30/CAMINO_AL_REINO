<?php
require_once __DIR__.'/vault_catalog.php';
function wt_looks(mysqli $db,array $ids,bool $internal=false):array{
 if(!$ids)return [];
 $where=$internal?'u.id':'u.player_id';
 $rows=st_rows($db,"SELECT u.player_id,u.title,u.avatar,v.equipment FROM users u LEFT JOIN vault_users v ON v.user_id=u.id WHERE $where IN (".implode(',',array_fill(0,count($ids),'?')).")",$ids);
 $out=[];$items=wt_rules($db)['items'];
 foreach($rows as $u){
  $e=json_decode($u['equipment']??'{}',true);
  $out[$u['player_id']]=['frame'=>$items[$e['frame']??'']['asset']??'','backdrop'=>$items[$e['backdrop']??'']['asset']??'','effect'=>$e['effect']??'','title'=>$u['title']??'','portrait'=>character_asset($u['avatar'],'portrait')];
 }
 return $out;
}

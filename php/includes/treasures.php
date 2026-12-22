<?php
declare(strict_types=1);
require_once __DIR__.'/vault.php';
require_once __DIR__.'/daily_rewards.php';
require_once __DIR__.'/event_rewards.php';

// Solo el resumen de la cuenta autenticada. Consultarlo no marca avisos como vistos.
function gp_pending(mysqli $db,int $uid,array $cfg):array{
 ach_evaluate($db,$uid);
 $daily=daily_reward_snapshot($db,$uid);
 $paid=[];$reopened=[];$ranks=0;$gifts=0;
 foreach(st_rows($db,"SELECT code,claimed,gift FROM growth_marks WHERE user_id=? AND
    (code LIKE 'pass-%' OR (code LIKE 'rank-%' AND claimed IS NULL))",[$uid]) as $mark){
  if($mark['claimed']!==null)$paid[]=$mark['code'];
  elseif(str_starts_with($mark['code'],'pass-'))$reopened[]=$mark['code'];
  elseif(json_decode($mark['gift'],true))$ranks++;
 }
 $pass=gp_pass_focus(gp_pass((int)$daily['wallet']['xp'],$cfg),$paid,$reopened);
 foreach(st_rows($db,"SELECT d.definition_key,COALESCE(p.definition_snapshot,d.rewards_json) AS prizes
    FROM user_reward_progress p JOIN reward_definitions d ON d.id=p.reward_id
    JOIN achievement_categories c ON c.id=d.category_id AND c.active=1
    WHERE p.user_id=? AND p.status='unlocked' AND d.active=1 AND d.catalog='official-v2'",[$uid]) as $row){
  if(!str_starts_with($row['definition_key'],'gp-experience_level-')&&!ach_pending_rewards(json_decode($row['prizes'],true)))$gifts++;
 }
 foreach(character_collection($db,$uid,false) as $character){
  if($character['state']==='claimable'&&empty($character['achievement_id']))$gifts++;
 }
 $events=[];
 foreach(st_rows($db,"SELECT e.id,e.fecha_inicio,e.fecha_fin,e.configuracion FROM eventos e
    WHERE e.activo=1 AND e.fecha_inicio<=NOW() AND e.fecha_fin>NOW()
    AND NOT EXISTS (SELECT 1 FROM event_claims r WHERE r.user_id=? AND r.event_id=e.id)",[$uid]) as $row){
  $rules=evento_decode_config($row['configuracion']);
  if(($rules['delivery']??'info')!=='info'&&ev_bundle($rules)&&ev_progress($db,$uid,$row,$rules)['ready']){
   $events[]=(int)$row['id'];
  }
 }
 $looks=look_pending($db,$uid);
 return ['appearance'=>$looks,'pass'=>$pass,'gifts'=>$gifts+$ranks,'events'=>$events,'daily'=>$daily['can_claim_today']||$daily['can_claim_bonus']];
}


function gp_shop(mysqli $db,int $uid,array $cfg,array $settings):array{
 $wallet=st_one($db,'SELECT points,xp,sabiduria FROM users WHERE id=?',[$uid]);
 $pass=gp_pass($wallet['xp'],$cfg);$bag=st_bag($db,$uid);
 $vault=wt_rules($db);$slots=look_pass_slots($vault);$owned=wt_owned($db,$uid,$vault);
 $pass['lookRevision']=$vault['revision'];
 // The stable slot survives price edits. A receipt always shows the gift actually delivered.
 $receipts=[];
 foreach(st_rows($db,"SELECT code,claimed,gift,threshold_value FROM growth_marks WHERE user_id=? AND code LIKE 'pass-%'",[$uid]) as $r){
  $gift=json_decode($r['gift'],true,512,JSON_THROW_ON_ERROR);
  $look=$gift['look']??null;unset($gift['look']);
  $receipts[$r['code']]=['look'=>$look,'item'=>array_key_first($gift),'qty'=>reset($gift),'claimed'=>$r['claimed'],'reopened'=>$r['claimed']===null,'at'=>(int)$r['threshold_value']];
 }
 $open=array_keys(array_filter($receipts,fn($r)=>$r['reopened']));
 $pass['focus']=gp_pass_focus($pass,array_diff(array_keys($receipts),$open),$open);
 foreach($cfg['passGifts'] as $i=>$g){
  $row=$receipts['pass-'.$i]??($g+['claimed'=>null]);
  $key=$row['look']??$slots[$i]??null;unset($row['look']);
  if($key&&isset($vault['items'][$key])){
   $piece=$vault['items'][$key];
   $row['pendingLook']=!empty($row['claimed'])&&!isset($owned[$key])&&($slots[$i]??null)===$key;
   $row['cosmetic']=['id'=>$key,'owned'=>isset($owned[$key]),'rarity'=>WT_TIERS[$piece['family']]]+
    array_intersect_key($piece,array_flip(['kind','name','desc','asset','family','font','ink','lettered','motion']));
  }
  $pass['rewards'][]=$row;
 }
 $owned=array_column(st_rows($db,'SELECT product,SUM(units) n FROM growth_orders WHERE user_id=? GROUP BY product',[$uid]),'n','product');
 $items=$settings['items'];$products=[];$today=ach_day();
 foreach($cfg['products'] as $p){
  if(!$p['enabled'])continue;
  $key=$p['key'];$icon=$items[$p['icon']];
  $stock=100;
  foreach($p['items'] as $k=>$q){
   $stock=min($stock,intdiv(100,$q));
   if(!$items[$k]['enabled'])$stock=0;
   if($cfg['storage'])$stock=min($stock,intdiv(max(0,$cfg['storage']-$bag[$k]),$q));
  }
  $left=$p['limit']?max(0,$p['limit']-($owned[$key]??0)):100;
  $reason=match(true){
   !$settings['aids']=>'Ayudas inactivas',
   $p['start']&&$today<$p['start']=>'Desde '.$p['start'],
   $p['end']&&$today>$p['end']=>'Finalizado',
   $wallet['xp']<$p['minXp']=>'Requiere '.$p['minXp'].' XP',
   !$left=>'Límite alcanzado',!$stock=>'Sin espacio o ayuda inactiva',
   $wallet['sabiduria']<$p['price']=>'Faltan '.($p['price']-$wallet['sabiduria']).' de Sabiduría',default=>''};
  $p['name']=$p['name']?:$icon['name'];$p['description']=$p['description']?:$icon['description'];
  $products[$key]=$p+['reason'=>$reason,'max'=>$reason?0:min($left,$stock,intdiv($wallet['sabiduria'],$p['price']))];
 }
 return compact('wallet','pass','bag','items','products')+['revision'=>$cfg['revision'],'summary'=>gp_summary($db,$uid),'ranks'=>realm_ranks($cfg)];
}
function gp_deliver(mysqli $db,int $uid,array $gift,string $code,string $op,string $source):void{
 foreach($gift as $key=>$value){
  thanks_guard($key,$value);
  if(in_array($key,GP_ITEMS,true))st_check(st_move($db,$uid,$key,$value,$source,$code,"$op-$key"));
  elseif(in_array($key,['trophy','title','badge'],true))ach_q($db,'INSERT IGNORE INTO achievement_inventory(user_id,kind,item_key) VALUES(?,?,?)',[$uid,$key,$value]);
  else{
   gp_change($db,$uid,$key,$value,$source,$code,null,$op);
   if($source!=='reclaim')economia_log($db,$uid,$key==='points'?'puntos_nivel':$key,$value,$code);
  }
 }
}
function gp_action(mysqli $db,int $uid,array $in):array{
 return st_tx($db,$uid,function($u,$settings)use($db,$uid,$in){
  $action=$in['action']??'';
  if($action==='notices'){
   $op=$in['operation']??'';
   st_check(is_string($op)&&strlen($op)<=128);
   $list=st_rows($db,"SELECT id,notice FROM growth_log WHERE user_id=? AND seen=0 AND notice IS NOT NULL AND (?='' OR operation=?) ORDER BY id LIMIT 30 FOR UPDATE",[$uid,$op,$op]);
   $events=[];$unclaimed=null;
   foreach($list as $r){
    ach_q($db,'UPDATE growth_log SET seen=1 WHERE id=?',[$r['id']]);
    $event=json_decode($r['notice'],true);
    $event['prizes']=[];$event['rankPrizes']=[];
    if(!empty($event['new'])){
     // Keep the old list for installed clients. Read the gift frozen at unlock, not today's rules.
     $unclaimed??=st_rows($db,"SELECT label,gift FROM growth_marks WHERE user_id=? AND code LIKE 'rank-%' AND claimed IS NULL ORDER BY threshold_value",[$uid]);
     foreach($unclaimed as $mark){
      if(!in_array($mark['label'],$event['new'],true)||!($gift=json_decode($mark['gift'],true)))continue;
      $event['prizes'][]=$mark['label'];
      $event['rankPrizes'][]=['label'=>$mark['label'],'gift'=>$gift];
     }
    }
    if(in_array($event['kind']??'', ['up','down','return','debt'], true)&&($event['animate']||$event['notify']))$events[]=$event;
   }
   return compact('events');
  }
  $cfg=gp_config($db);
  if($action==='pending')return gp_pending($db,$uid,$cfg);
  $unlocked=null;
  if($action==='view')return gp_shop($db,$uid,$cfg,$settings);
  $code=$in['code']??'';
  st_check(is_string($code)&&strlen($code)<=96);
  if($action==='claim-pass'){
   $i=$in['slot']??null;
   st_check(is_int($i)&&$i>=0&&isset($cfg['pass'][$i])&&$cfg['revision']===($in['revision']??null),'El pase cambió. Revisa la meta de nuevo.');
   $need=$cfg['pass'][$i];
   $xp=(int)st_one($db,'SELECT xp FROM users WHERE id=? FOR UPDATE',[$uid])['xp'];
   $code='pass-'.$i;
   $vault=wt_rules($db);
   st_check(($in['lookRevision']??$vault['revision'])===$vault['revision'],'Cambió la colección. Revisa la meta de nuevo.');
   $restore=gp_consume_reopen($db,$uid,$code);
   if($restore){
    $mark=st_one($db,'SELECT gift FROM growth_marks WHERE user_id=? AND code=? AND claimed IS NULL FOR UPDATE',[$uid,$code]);
    st_check($mark,'Premio no disponible.');
    $gift=json_decode($mark['gift'],true,512,JSON_THROW_ON_ERROR);
   }else{
    st_check($xp>=$need,'Aún te falta XP para esta meta.');
    $g=$cfg['passGifts'][$i];$gift=[$g['item']=>$g['qty']];
   }
   // Solo se vincula al recibo una pieza realmente nueva. Una propiedad previa se conserva al reabrir.
   $look=$restore?($gift['look']??null):(look_pass_slots($vault)[$i]??null);
   if($look){
    $piece=$vault['items'][$look]??null;
    st_check(isset($piece['lookVersion']),'Pieza del Pase no disponible.');
    if(look_grant($db,$uid,$look,$piece)){
     $gift['look']=$look;
     $player=wt_wallet($db,$uid);
     $unlocked=['id'=>$look,'player'=>$player['username'],'avatar'=>character_asset($player['avatar'],'portrait')];
    }
   }
   if(!$restore){
    st_check(gp_mark($db,$uid,$code,"Pase del Reino · $need XP",$need,$gift,'pass'),'Ya recibiste este premio.');
   }
   ach_q($db,'UPDATE growth_marks SET claimed=NOW() WHERE user_id=? AND code=?',[$uid,$code]);
   unset($gift['look']);
   gp_deliver($db,$uid,$gift,$code,$restore?bin2hex(random_bytes(16)):$code,$restore?'reclaim':'pass');
  }elseif($action==='claim'){
   st_check(str_starts_with($code,'rank-'),'Premio de rango no disponible.');
   $m=st_one($db,'SELECT gift,claimed FROM growth_marks WHERE user_id=? AND code=? FOR UPDATE',[$uid,$code]);
   st_check($m&&!$m['claimed']&&($gift=json_decode($m['gift'],true)),'Premio ya recibido o pendiente de desbloquear.');
   ach_q($db,'UPDATE growth_marks SET claimed=NOW() WHERE user_id=? AND code=?',[$uid,$code]);
   $restore=gp_consume_reopen($db,$uid,$code);
   gp_deliver($db,$uid,$gift,$code,$restore?bin2hex(random_bytes(16)):$code,$restore?'reclaim':'rank');
  }else{
   st_check($action==='exchange'&&$cfg['revision']===($in['revision']??0),'El catálogo cambió. Actualiza el salón.');
   $key=$in['request']??'';$qty=$in['qty']??null;
   st_check(is_int($qty)&&$qty>0&&is_string($key)&&preg_match('/^[a-f0-9]{32}$/D',$key));
   $prior=st_one($db,'SELECT * FROM growth_orders WHERE user_id=? AND request_id=?',[$uid,$key]);
   if($prior){
    st_check($prior['product']===$code&&$prior['units']===$qty);
    return ['already'=>true]+gp_shop($db,$uid,$cfg,$settings);
   }
   $shop=gp_shop($db,$uid,$cfg,$settings);
   $p=$shop['products'][$code]??null;
   st_check($p&&$p['max']>=$qty,'Revisa tu saldo, los requisitos y el espacio disponible.');
   $cost=$qty*$p['price'];$bundle=array_map(fn($n)=>$qty*$n,$p['items']);
   st_check($cost===($in['cost']??null),'El precio cambió.');
   ach_q($db,'INSERT INTO growth_orders(user_id,request_id,product,units,cost,bundle) VALUES(?,?,?,?,?,?)',[$uid,$key,$code,$qty,$cost,st_json($bundle)]);
   gp_change($db,$uid,'sabiduria',-$cost,'trade',$code,null,$key);
   economia_log($db,$uid,'sabiduria',-$cost,'Tesoro '.$code);
   gp_deliver($db,$uid,$bundle,$code,$key,'trade');
  }
  $new=ach_evaluate($db,$uid,true);
  return ['achievements'=>$new,'unlockedLook'=>$unlocked]+gp_shop($db,$uid,$cfg,$settings);
 });
}

<?php
declare(strict_types=1);
require_once __DIR__.'/vault_catalog.php';
function wt_notify(mysqli $db,int $uid,string $text):void{
 ach_q($db,"INSERT INTO notifications(user_id,type,message) VALUES(?,'treasure',?)",[$uid,$text]);
}
function wt_state(mysqli $db,int $uid):array{
 $r=st_one($db,"SELECT * FROM vault_users WHERE user_id=?",[$uid]);
 return ['equipment'=>json_decode($r['equipment']??'[]',true),'boosts'=>json_decode($r['boosts']??'[]',true),'announcements'=>(int)($r['announcements']??1)];
}
function wt_save(mysqli $db,int $uid,array $s):void{
 ach_q($db,"INSERT INTO vault_users(user_id,equipment,boosts,announcements) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE equipment=VALUES(equipment),boosts=VALUES(boosts),announcements=VALUES(announcements)",[$uid,st_json($s['equipment']),st_json($s['boosts']),$s['announcements']]);
}
function wt_expire(mysqli $db,int $uid,array &$s):void{
 $ended=[];
 foreach($s['boosts'] as $id=>$b)if($b['end']<=time()){$ended[]=$b['name'];unset($s['boosts'][$id]);}
 if($ended){wt_save($db,$uid,$s);wt_notify($db,$uid,'Potenciador finalizado · '.implode(', ',$ended));}
}
function wt_owned(mysqli $db,int $uid,array $cfg):array{
 $out=[];$titles=[];
 foreach($cfg['items'] as $k=>$p)if($p['kind']==='title')$titles[look_key($k,$p)]=$k;
 foreach(st_rows($db,"SELECT kind,item_key,created_at FROM achievement_inventory WHERE user_id=?",[$uid]) as $r){
  $key=$r['item_key'];$id=$r['kind']==='title'?($titles[$key]??null):$key;
  if(isset($cfg['items'][$id])&&$cfg['items'][$id]['kind']===$r['kind'])$out[$id]=$r['created_at'];
 }
 return $out;
}
function wt_factor(array $cfg,array $s,array $owned):float{
 if(!$cfg['campaign'])return 1;
 $max=1;
 foreach($owned as $id=>$_)if($cfg['items'][$id]['kind']==='benefit')$max=max($max,$cfg['items'][$id]['factor']);
 foreach($s['boosts'] as $b)if($b['end']>time())$max=max($max,$b['factor']);
 return min($max,$cfg['cap']);
}
function wt_campaign(mysqli $db,int $uid,int $xp):int{
 if(!$xp)return 0;
 $s=wt_state($db,$uid);wt_expire($db,$uid,$s);$cfg=wt_rules($db);
 return (int)floor($xp*wt_factor($cfg,$s,wt_owned($db,$uid,$cfg))+0.000001);
}
function wt_title(mysqli $db,int $uid,string $name):void{
 ach_q($db,'UPDATE users SET title=? WHERE id=?',[$name?:null,$uid]);
 ach_q($db,"INSERT INTO achievement_showcase(user_id,trophies,title) VALUES(?,'[]',?) ON DUPLICATE KEY UPDATE title=VALUES(title)",[$uid,$name]);
}
function wt_wallet(mysqli $db,int $uid):array{
 return st_one($db,'SELECT username,player_id,avatar,level,xp,points,sabiduria,title FROM users WHERE id=?',[$uid]);
}
function wt_eligibility(array $e,array $w,int $count,int $last):string{
 return match(true){
  ($e['unique']&&$count>0)=>'Abierto',
  ($e['limit']&&$count>=$e['limit'])=>'Límite alcanzado',
  ($e['start']&&ach_day()<$e['start'])=>'Desde '.$e['start'],
  ($e['end']&&ach_day()>$e['end'])=>'Finalizado',
  ($e['minLevel']>$w['level'])=>'Requiere nivel '.$e['minLevel'],
  ($e['minXp']>$w['xp'])=>'Requiere '.$e['minXp'].' XP',
  ($last+$e['wait']*60>time())=>'Espera '.ceil(($last+$e['wait']*60-time())/60).' min',
  default=>''
 };
}
function wt_products(mysqli $db,int $uid,array $cfg,array $w):array{
 $hist=array_column(st_rows($db,"SELECT code,SUM(amount) n,MAX(created) last_at FROM vault_receipts WHERE user_id=? AND action='open' GROUP BY code",[$uid]),null,'code');
 $cast=wt_cast();$out=[];$owned=wt_owned($db,$uid,$cfg);
 foreach(st_rows($db,"SELECT character_id FROM user_characters WHERE user_id=?",[$uid]) as $r)$owned['cast_'.$r['character_id']]=true;
 foreach(st_rows($db,"SELECT code FROM growth_marks WHERE user_id=? AND code LIKE 'vault-%'",[$uid]) as $r)$owned[substr($r['code'],6)]=true;
 foreach($cfg['editions'] as $id=>$e){
  if($e['state']!=='published'||wt_reasons($cfg,$id,$e,$cast))continue;
  $count=(int)($hist[$id]['n']??0);$last=(int)($hist[$id]['last_at']??0);
  if($id==='jewel'.$e['family']&&!isset($cfg['editions']['supply'.$e['family']])){
   $legacy=$hist['supply'.$e['family']]??[];
   $count+=(int)($legacy['n']??0);$last=max($last,(int)($legacy['last_at']??0));
  }
  $e['odds']=wt_odds($e,$owned);$e['signature']=wt_signature($e);
  $out[$id]=$e+['count'=>$count,'last'=>$last,'reason'=>wt_eligibility($e,$w,$count,$last)];
 }
 return $out;
}
function wt_view(mysqli $db,int $uid,array $cfg,array $s):array{
 $wallet=wt_wallet($db,$uid);$owned=wt_owned($db,$uid,$cfg);$items=[];
 foreach($cfg['items'] as $k=>$p)if($p['state']==='published'||isset($owned[$k])){
  $items[$k]=$p;
  if($p['kind']==='title'&&look_key($k,$p)===$wallet['title'])$s['equipment']['title']=$k;
 }
 foreach(wt_cast() as $id=>$p)if($p['published']&&character_ready($p))$items["cast_$id"]=['kind'=>'character','name'=>$p['name'],'desc'=>$p['bio'],'asset'=>$p['assets']['portrait'],'family'=>array_search($p['rarity'],WT_TIERS)];
 $history=st_rows($db,'SELECT op,code,action,created,amount,cost,receipt,version FROM vault_receipts WHERE user_id=? ORDER BY created DESC LIMIT 100',[$uid]);
 foreach($history as &$row)$row['receipt']=json_decode($row['receipt'],true);unset($row);
 $pending=st_one($db,"SELECT op,receipt FROM vault_receipts WHERE user_id=? AND seen=0 AND action IN ('open','forge') ORDER BY created LIMIT 1",[$uid]);
 if($pending)$pending=json_decode($pending['receipt'],true)+['op'=>$pending['op']];
 return compact('wallet','owned','items','history','pending')+$s+['bag'=>st_bag($db,$uid,true),'factor'=>wt_factor($cfg,$s,$owned),'families'=>$cfg['families'],'editions'=>wt_products($db,$uid,$cfg,$wallet),'revision'=>$cfg['revision'],'sounds'=>$cfg['sounds'],'time'=>time(),'cap'=>$cfg['cap'],'campaign'=>$cfg['campaign'],'portrait'=>character_asset($wallet['avatar'],'portrait'),'aids'=>st_settings($db)['items']];
}
function wt_give(mysqli $db,int $uid,array $cfg,string $key,int $n,string $op,?int $actor=null,string $reason=''):bool{
 $source=$actor?'admin':'vault';
 if(preg_match('/^(key[0-4]|elixir[0-3])$/D',$key)||in_array($key,GP_ITEMS,true)){
  st_check(st_move($db,$uid,$key,$n,$source,'treasure',$op.'-'.$key,$actor,$reason));return true;
 }
 if(in_array($key,['points','sabiduria','xp'],true)){
  gp_change($db,$uid,$key,$n,$source,'treasure',$actor,$op);
  economia_log($db,$uid,$key==='points'?'puntos_nivel':$key,$n,'Tesoro');return true;
 }
 if(str_starts_with($key,'cast_')){
  $id=substr($key,5);$c=wt_cast()[$id]??null;st_check($c&&$c['published']&&character_ready($c)&&$n===1);
  return ach_q($db,"INSERT IGNORE INTO user_characters(user_id,character_id,source) VALUES(?,?,'treasure')",[$uid,$id])->affected_rows===1;
 }
 st_check($key!==THANKS_KEY,'Título reservado al evento del creador.');
 $p=$cfg['items'][$key]??null;
 st_check($p&&$p['state']==='published'&&abs($n)===1);
 if($n>0)return look_grant($db,$uid,$key,$p);
 return ach_q($db,'DELETE FROM achievement_inventory WHERE user_id=? AND kind=? AND item_key=?',[$uid,$p['kind'],look_key($key,$p)])->affected_rows===1;
}
function wt_action(mysqli $db,int $uid,array $in):array{
 return st_tx($db,$uid,function()use($db,$uid,$in){
  $cfg=wt_rules($db);$s=wt_state($db,$uid);$action=$in['action']??'view';
  $w=wt_wallet($db,$uid);wt_expire($db,$uid,$s);
  if($s['announcements']<$cfg['revision']){
   $old=st_one($db,'SELECT config FROM vault_versions WHERE revision=?',[$s['announcements']]);
   $before=json_decode($old['config']??'{}',true);$added=[];
   foreach($cfg['editions'] as $k=>$e)if($e['state']==='published'&&($before['editions'][$k]['state']??'')!=='published')$added[]=$e['name'];
   if($added)wt_notify($db,$uid,'Nuevos tesoros · '.implode(', ',$added));
   $s['announcements']=$cfg['revision'];wt_save($db,$uid,$s);
  }
  $op=$in['op']??'';
  if($action==='seen')ach_q($db,'UPDATE vault_receipts SET seen=1 WHERE user_id=? AND op=?',[$uid,$op]);
  if(in_array($action,['view','seen'],true))return wt_view($db,$uid,$cfg,$s);
  $code=$in['code']??'';$amount=$in['amount']??1;
  st_check(is_string($code)&&preg_match('/^[a-z0-9_-]{1,48}$/D',$code)&&is_string($op)&&preg_match('/^[a-f0-9]{32}$/D',$op)&&is_int($amount)&&$amount>0&&$amount<=100);
  $prior=st_one($db,'SELECT * FROM vault_receipts WHERE user_id=? AND op=?',[$uid,$op]);
  if($prior){
   st_check($prior['action']===$action&&$prior['code']===$code&&$prior['amount']===$amount);
   return wt_view($db,$uid,$cfg,$s);
  }
  st_check($cfg['revision']===($in['revision']??null),'La cámara cambió. Revisa la ficha de nuevo.');
  $bag=st_bag($db,$uid,true);$owned=wt_owned($db,$uid,$cfg);
  $rewards=[];$already=[];$odds=[];$bonus=null;$draws=[];$family=null;$cost=0;$name=$code;$art=$motion=0;$notice='';$sound='';
  if($action==='collect'){
   $p=$cfg['items'][$code]??[];
   st_check($amount===1&&!isset($owned[$code])&&look_unlockable($p,look_progress($db,$uid)),'Esta pieza aún no está disponible o ya es tuya.');
   st_check(wt_give($db,$uid,$cfg,$code,1,$op),'Ya tienes la pieza.');
   // Entrega y puesta en uso comparten bloqueo, recibo y transacción.
   if(($in['wear']??false)===true){
    st_check(in_array($p['kind'],LOOK_KINDS,true));
    if($p['kind']==='title')wt_title($db,$uid,look_key($code,$p));
    else $s['equipment'][$p['kind']]=$code;
   }
   $name=$p['name'];$family=$p['family'];$rewards=[$code=>1];
  }elseif($action==='forge'){
   st_check(preg_match('/^key[0-4]$/D',$code)===1);
   $family=(int)substr($code,-1);$f=$cfg['families'][$family];$cost=$f['price']*$amount;
   st_check($f['enabled']&&$w['level']>=$f['minLevel']&&$cost===($in['cost']??null)&&$w['sabiduria']>=$cost,'Revisa el precio, el nivel y tu Sabiduría.');
   st_check(array_filter(wt_products($db,$uid,$cfg,$w),fn($e)=>$e['family']===$family&&!in_array($e['reason'],['Abierto','Finalizado','Límite alcanzado'],true))!==[],'No hay ediciones compatibles.');
   gp_change($db,$uid,'sabiduria',-$cost,'forge',$code,null,$op);economia_log($db,$uid,'sabiduria',-$cost,'Forja');
   wt_give($db,$uid,$cfg,$code,$amount,$op);$rewards[$code]=$amount;
   $name='Llave · '.$f['key'];$art=$f['art'];$motion=$f['motion'];$sound=$f['sound'];
   if($family>=3)$notice="$name ×$amount";
  }elseif($action==='open'){
   $e=wt_products($db,$uid,$cfg,$w)[$code]??null;
   st_check($e&&$amount<=3,'Puedes abrir hasta tres cofres a la vez.');st_check(!$e['reason'],$e['reason']);
   $family=$e['family'];$name=$e['name'];$art=$e['art'];$motion=$e['motion'];$sound=$e['sound'];
   $key='key'.$family;
   st_check(($bag[$key]??0)>=$amount,'No tienes suficientes llaves de esta familia.');
   st_check($amount===1||(!$e['unique']&&!$e['wait']&&(!$e['limit']||$e['count']+$amount<=$e['limit'])),'El cofre tiene un límite de apertura.');
   st_check(hash_equals($e['signature'],(string)($in['signature']??'')),'Cambiaron las probabilidades. Vuelve a consultar el cofre.');
   wt_give($db,$uid,$cfg,$key,-$amount,$op);
   $odds=$e['odds'];$excluded=array_filter($odds,fn($row)=>$row['owned']);$special=false;
   for($i=0;$i<$amount;$i++){
    $lot=$e['rewards'];
    if($odds){
     $available=$i===0?$odds:wt_odds($e,$excluded);
     $pick=wt_pick($available,random_int(1,10000));
     $extra=$available[$pick];
     $draws[]=['id'=>$pick,'qty'=>$extra['qty'],'bp'=>$extra['bp'],'rare'=>$extra['rare']];
     $special=$special||$extra['rare'];
     if(wt_unique($pick))$excluded[$pick]=true;
     if($amount===1)$bonus=$pick;
     $lot[$pick]=($lot[$pick]??0)+$extra['qty'];
    }
    // Separate ledger operation per chest, one atomic receipt for the entire batch.
    $sub=$i===0?$op:$op.'-'.$i;
    foreach($lot as $k=>$n){
     if(wt_unique($k)&&!gp_mark($db,$uid,'vault-'.$k,$name,0,[],'vault')){$already[]=$k;continue;}
     if(wt_give($db,$uid,$cfg,$k,$n,$sub))$rewards[$k]=($rewards[$k]??0)+$n;else $already[]=$k;
    }
   }
   st_check((bool)$rewards,'Ya tienes todas las piezas de este cofre.');
   if($e['unique']||$family>=3||$special)$notice='Tesoro abierto · '.$name.' · '.implode(', ',array_map(fn($k)=>$cfg['items'][$k]['name']??(str_starts_with($k,'cast_')?wt_cast()[substr($k,5)]['name']:'Provisiones'),array_keys($rewards)));
  }elseif($action==='activate'){
   $p=$cfg['items'][$code]??null;
   st_check($cfg['campaign']&&$p&&$p['kind']==='boost'&&$p['state']==='published'&&$amount===1);
   st_check(min($cfg['cap'],$p['factor'])>wt_factor($cfg,$s,$owned),'Ya hay un beneficio igual o mayor.');
   wt_give($db,$uid,$cfg,$code,-1,$op);$name=$p['name'];$notice='Activado · '.$name;
   $s['boosts'][$code]=['factor'=>$p['factor'],'name'=>$name,'end'=>time()+60*$p['minutes']];
  }elseif($action==='equip'){
   if($code==='reset'){$s['equipment']=[];wt_title($db,$uid,'');}
   else{
    $p=$cfg['items'][$code]??null;
    st_check($p&&isset($owned[$code])&&in_array($p['kind'],['frame','effect','title','backdrop','stars'],true),'No posees esta pieza.');
    $name=$p['name'];$off=($in['off']??false)===true;
    if($p['kind']==='title')wt_title($db,$uid,$off?'':look_key($code,$p));
    elseif($off)unset($s['equipment'][$p['kind']]);else $s['equipment'][$p['kind']]=$code;
   }
  }else throw new DomainException('Acción no permitida.');
  wt_save($db,$uid,$s);if($notice)wt_notify($db,$uid,$notice);
  $receipt=compact('action','code','family','art','motion','sound','name','amount','cost','rewards','already','bonus','odds','draws');
  $receipt['keyArt']=$cfg['families'][$family]['art']??0;
  ach_q($db,'INSERT INTO vault_receipts(user_id,op,action,code,family,version,amount,cost,receipt,created,seen) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$uid,$op,$action,$code,$family,$cfg['revision'],$amount,$cost,st_json($receipt),time(),(int)!in_array($action,['forge','open'])]);
  ach_evaluate($db,$uid,true);
  return wt_view($db,$uid,$cfg,$s);
 });
}

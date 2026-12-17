<?php
declare(strict_types=1);
require_once __DIR__.'/stories.php';

function gp_shop(mysqli $db,int $uid,array $cfg,array $settings):array{
 $wallet=st_one($db,'SELECT points,xp,sabiduria FROM users WHERE id=?',[$uid]);
 $pass=gp_pass($wallet['xp'],$cfg);$bag=st_bag($db,$uid);
 // The stable slot survives price edits. A receipt always shows the gift actually delivered.
 $receipts=[];
 foreach(st_rows($db,"SELECT code,claimed,gift,threshold_value FROM growth_marks WHERE user_id=? AND code LIKE 'pass-%' AND claimed IS NOT NULL",[$uid]) as $r){
  $gift=json_decode($r['gift'],true,512,JSON_THROW_ON_ERROR);
  $receipts[$r['code']]=['item'=>array_key_first($gift),'qty'=>reset($gift),'claimed'=>$r['claimed'],'at'=>(int)$r['threshold_value']];
 }
 foreach($cfg['passGifts'] as $i=>$g){
  $pass['rewards'][]=$receipts['pass-'.$i]??($g+['claimed'=>null]);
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
  if(in_array($key,GP_ITEMS,true))st_check(st_move($db,$uid,$key,$value,$source,$code,"$op-$key"));
  elseif(in_array($key,['trophy','title','badge'],true))ach_q($db,'INSERT IGNORE INTO achievement_inventory(user_id,kind,item_key) VALUES(?,?,?)',[$uid,$key,$value]);
  else{
   gp_change($db,$uid,$key,$value,$source,$code,null,$op);
   economia_log($db,$uid,$key==='points'?'puntos_nivel':$key,$value,$code);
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
   $events=[];
   foreach($list as $r){
    ach_q($db,'UPDATE growth_log SET seen=1 WHERE id=?',[$r['id']]);
    $event=json_decode($r['notice'],true);
    if(in_array($event['kind']??'', ['up','down','return','debt'], true)&&($event['animate']||$event['notify']))$events[]=$event;
   }
   return compact('events');
  }
  $cfg=gp_config($db);
  if($action==='view')return gp_shop($db,$uid,$cfg,$settings);
  $code=$in['code']??'';
  st_check(is_string($code)&&strlen($code)<=96);
  if($action==='claim-pass'){
   $i=$in['slot']??null;
   st_check(is_int($i)&&$i>=0&&isset($cfg['pass'][$i])&&$cfg['revision']===($in['revision']??null),'El pase cambió. Revisa la meta de nuevo.');
   $need=$cfg['pass'][$i];
   $xp=(int)st_one($db,'SELECT xp FROM users WHERE id=? FOR UPDATE',[$uid])['xp'];
   st_check($xp>=$need,'Aún te falta XP para esta meta.');
   $g=$cfg['passGifts'][$i];$gift=[$g['item']=>$g['qty']];$code='pass-'.$i;
   st_check(gp_mark($db,$uid,$code,"Pase del Reino · $need XP",$need,$gift,'pass'),'Ya recibiste este premio.');
   ach_q($db,'UPDATE growth_marks SET claimed=NOW() WHERE user_id=? AND code=?',[$uid,$code]);
   gp_deliver($db,$uid,$gift,$code,$code,'pass');
  }elseif($action==='claim'){
   st_check(str_starts_with($code,'rank-'),'Premio de rango no disponible.');
   $m=st_one($db,'SELECT gift,claimed FROM growth_marks WHERE user_id=? AND code=? FOR UPDATE',[$uid,$code]);
   st_check($m&&!$m['claimed']&&($gift=json_decode($m['gift'],true)),'Premio ya recibido o pendiente de desbloquear.');
   ach_q($db,'UPDATE growth_marks SET claimed=NOW() WHERE user_id=? AND code=?',[$uid,$code]);
   gp_deliver($db,$uid,$gift,$code,$code,'rank');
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
  return ['achievements'=>$new]+gp_shop($db,$uid,$cfg,$settings);
 });
}

<?php
declare(strict_types=1);
require_once __DIR__.'/vault.php';
require_once __DIR__.'/progression_admin.php';

function wt_validate(array $cfg,array $old):array{
 $seed=wt_defaults();unset($cfg['revision']);
 st_check(in_array($cfg['cap'],[1,1.5,2,2.5,3],true)&&is_bool($cfg['campaign']));
 st_check(array_is_list($cfg['families'])&&count($cfg['families'])===5);
 foreach($cfg['families'] as $i=>$f){
  gp_text($f['name'],40);gp_text($f['key'],40);gp_int($f['price'],1,99999);gp_int($f['minLevel'],1,1980);
  st_check($f['tier']===WT_TIERS[$i]&&is_bool($f['enabled']));
  gp_int($f['art'],0,4);gp_int($f['motion'],0,4);
  st_check(in_array($f['sound'],WT_SOUNDS,true)&&wt_asset(WT_ART.'key'.$f['art'].'.webp'));
 }
 foreach(WT_SOUNDS as $s){
  $path=$cfg['sounds'][$s];
  st_check($path===''||(preg_match('~^sonidos/[a-zA-Z0-9_ /-]+\.(?:mp3|ogg|wav)$~D',$path)&&is_file(__DIR__.'/../../'.$path)),'Falta el sonido de '.$s);
 }
 st_check(!array_diff_key($old['items'],$cfg['items'])&&!array_diff_key($old['editions'],$cfg['editions']),'Archiva las piezas y ediciones para conservar sus recibos.');
 $names=[];$titles=[];
 foreach($cfg['items'] as $id=>$p){
  st_check(preg_match('/^[a-z][a-z0-9_]{1,30}$/D',$id)&&in_array($p['kind'],WT_KINDS,true)&&!in_array($id,[...GP_ITEMS,'points','xp','sabiduria'])&&!preg_match('/^(cast_|key)/',$id));
  $k=$p['kind'];$prior=$old['items'][$id]??null;
  st_check(!$prior||($prior['kind']===$k&&($k!=='title'||look_key($id,$prior)===look_key($id,$p))),'El identificador y el nombre de un título son permanentes.');
  if($k==='title'){
   $storage=mb_strtolower(look_key($id,$p));
   st_check(!isset($titles[$storage]),'Esa clave de título ya pertenece a otra pieza.');$titles[$storage]=1;
  }
  $n=$k.'-'.mb_strtolower(gp_text($p['name'],75));
  st_check(!isset($names[$n]),'Nombre repetido.');$names[$n]=1;
  gp_int($p['family'],0,4);gp_text($p['desc'],260);
  st_check(in_array($p['state'],['published','planned','production','pending','review','disabled'],true));
  if($k==='boost')st_check(isset($seed['items'][$id]),'Usa uno de los cuatro espacios de potenciador.');
  if($k==='boost'||$k==='benefit'&&$p['state']==='published'){
   st_check((is_int($p['factor'])||is_float($p['factor']))&&$p['factor']>1&&$p['factor']<=3,'Multiplicador fuera del intervalo.');
   if($k==='boost')gp_int($p['minutes'],1,1440);
  }
  if($p['state']==='published'||$p['asset']!==''&&$p['state']==='disabled'){
   st_check(in_array($k,WT_LIVE,true)&&$p['scope']==='personal'&&wt_asset($p['asset']),'Pieza sin arte o función disponible · '.$p['name']);
   if($k==='effect')st_check(is_string($p['motion']??null)&&isset(LOOK_MOTIONS[$p['motion']]),'El efecto necesita un movimiento válido.');
   if($k==='benefit')st_check(in_array($id,['perk0','perk1','perk2','perk3']));
  }
  if($prior&&$prior['state']==='published')st_check(wt_asset($p['asset']),'Conserva el arte de las piezas adquiridas.');
 }
 $cast=wt_cast();$live=[];
 foreach($cfg['editions'] as $e)st_check(!isset($e['pool'][THANKS_KEY])&&!isset($e['rewards'][THANKS_KEY]),'Título reservado al evento del creador.');
 foreach($cfg['editions'] as $id=>$e){
  st_check(preg_match('/^[a-z][a-z0-9_]{1,47}$/D',$id)&&is_bool($e['unique']));
  if(isset($old['editions'][$id])&&$old['editions'][$id]['unique'])st_check($e['unique'],'Una edición única conserva su límite.');
  gp_text($e['name'],80);gp_text($e['desc'],280);
  foreach(['art','family','motion'] as $k)gp_int($e[$k],0,4);
  gp_int($e['minLevel'],1,1980);gp_int($e['minXp'],0,1000000);gp_int($e['wait'],0,525600);gp_int($e['limit'],0,10000);
  st_check(in_array($e['sound'],WT_SOUNDS,true)&&in_array($e['state'],['published','planned','disabled','archived'],true));
  foreach(['start','end'] as $k)st_check($e[$k]===''||date('Y-m-d',strtotime($e[$k])?:0)===$e[$k],'Fecha inválida.');
  st_check(!$e['start']||!$e['end']||$e['end']>=$e['start'],'Fechas invertidas.');
  st_check(count($e['rewards'])>=1&&count($e['rewards'])<=15,'Define entre 1 y 15 recompensas.');
  foreach($e['rewards'] as $k=>$n){
   gp_int($n,1,100);
   if(in_array($k,GP_ITEMS,true)||$k==='xp')continue;
   if($k==='points'||$k==='sabiduria'){
    st_check($e['unique']&&($k!=='sabiduria'||$n<$cfg['families'][$e['family']]['price']),'Evita ciclos de Sabiduría y puntos repetibles.');continue;
   }
   st_check(isset($cfg['items'][$k])||str_starts_with($k,'cast_')&&isset($cast[substr($k,5)]),'Referencia desconocida · '.$k);
   if(($cfg['items'][$k]['kind']??'')!=='boost')st_check($e['unique']&&$n===1,'Reserva las piezas permanentes para ediciones únicas.');
  }
  gp_int($e['chance'],0,9800);
  st_check(is_array($e['pool'])&&count($e['pool'])<=32);
  if($e['pool']){
   $common=$rare=0;
   foreach($e['pool'] as $key=>$entry){
    st_check(is_bool($entry['rare'])&&!in_array($key,['points','sabiduria'])&&($key==='xp'||in_array($key,GP_ITEMS,true)||isset($cfg['items'][$key])||str_starts_with($key,'cast_')&&isset($cast[substr($key,5)])),'Premio extra no válido.');
    gp_int($entry['weight'],1,100);gp_int($entry['qty'],1,100-($e['rewards'][$key]??0));
    if(wt_unique($key))st_check($entry['rare']&&$entry['qty']===1&&!isset($e['rewards'][$key]),'El premio único debe ser especial y no repetirse en el lote.');
    if($entry['rare'])$rare++;else $common++;
   }
   st_check($common&&($rare?$e['chance']>0:$e['chance']===0),'Define premios comunes y revisa el porcentaje especial.');
   $odds=wt_odds($e,[]);
   st_check(min(array_column($odds,'bp'))>0&&array_sum(array_column($odds,'bp'))===10000,'Hay probabilidades demasiado pequeñas. Ajusta los pesos.');
  }
  if($e['state']==='published'){
   st_check(!isset($live[$e['family']]),'Solo puede haber un cofre publicado por familia.');$live[$e['family']]=true;
   $problems=wt_reasons($cfg,$id,$e,$cast);
   st_check(!$problems,$e['name'].' · '.implode(', ',$problems));
  }
 }
 return $cfg;
}
function wt_report(mysqli $db):array{
 $cfg=wt_rules($db);$cast=[];$issues=[];$fullCast=wt_cast();
 foreach(wt_cast() as $id=>$c)$cast[$id]=array_intersect_key($c,array_flip(['name','bio','rarity','published','production','references','requirement','assets']));
 foreach($cfg['editions'] as $id=>$e)$issues[$id]=wt_reasons($cfg,$id,$e,$fullCast);
 $totals=['spent'=>0,'forged'=>0,'opened'=>0,'rewards'=>0,'active'=>0,'permanent'=>0];$counts=array_fill(0,5,0);
 foreach($db->query("SELECT r.* FROM vault_receipts r JOIN users u ON u.id=r.user_id WHERE !u.is_test AND action IN ('forge','open')") as $r){
  $totals['spent']+=$r['cost'];
  if($r['action']==='forge')$totals['forged']+=$r['amount'];
  else{$totals['opened']+=$r['amount'];$counts[$r['family']]+=$r['amount'];$totals['rewards']+=array_sum(json_decode($r['receipt'],true)['rewards']);}
 }
 foreach($db->query("SELECT v.boosts FROM vault_users v JOIN users u ON u.id=v.user_id WHERE !u.is_test") as $r)foreach(json_decode($r['boosts'],true) as $b)if($b['end']>time())$totals['active']++;
 $totals['permanent']=(int)$db->query("SELECT COUNT(*) FROM achievement_inventory i JOIN users u ON u.id=i.user_id WHERE i.kind='benefit' AND !u.is_test")->fetch_row()[0];
 $audit=st_rows($db,'SELECT actor,user_id,reason,created FROM vault_audit ORDER BY id DESC LIMIT 30');
 return compact('cfg','cast','issues','counts','totals','audit')+['items'=>st_settings($db)['items'],'kinds'=>WT_KINDS];
}
function wt_admin(mysqli $db,int $actor,array $in,?array $appearance=null):array{
 $action=$in['action']??'report';
 st_check(st_one($db,'SELECT id FROM users WHERE id=? AND is_admin=1 AND suspended=0 AND is_test=0',[$actor]),'Solo administradores.');
 if($action==='report')return wt_report($db);
 $id=($action==='publish')?$actor:identity_internal_id($db,$in['player']??'');st_check((bool)$id,'Jugador desconocido.');
 return st_tx($db,$id,function()use($db,$actor,$id,$in,$action,$appearance){
  $cfg=wt_rules($db);$s=wt_state($db,$id);
  if($action==='player')return wt_view($db,$id,$cfg,$s);
  $reason=gp_text($in['reason']??'',180);$op=$in['op']??'';
  st_check(($in['confirm']??'')==='APLICAR'&&preg_match('/^[a-f0-9]{32}$/D',$op),'Confirma con APLICAR.');
  st_check(!st_one($db,'SELECT id FROM vault_audit WHERE actor=? AND op=?',[$actor,$op]),'Operación ya realizada.');
  st_check($cfg['revision']===$in['revision'],'Recarga el estudio antes de aplicar.');
  if($action==='publish'){
   if(!$appearance)foreach($in['cfg']['items'] as $key=>$item){
    $old=$cfg['items'][$key]??null;
    if(isset($old['lookVersion'])||isset($item['lookVersion'])||(!$old&&in_array($item['kind'],LOOK_KINDS,true)))
     st_check($item===$old,'Edita las piezas de colección en el Taller de apariencia.');
   }
   $next=wt_validate($in['cfg'],$cfg);
   ach_q($db,'INSERT INTO vault_versions(revision,actor,reason,config) VALUES(?,?,?,?)',[$cfg['revision']+1,$actor,$reason,st_json($next)]);
   $before=$cfg['revision'];$after=$before+1;
  }else{
   $u=st_one($db,'SELECT is_test,is_admin FROM users WHERE id=?',[$id]);
   st_check(!$u['is_admin']||$actor===$id,'Cuenta administrativa protegida.');
   $snapshot=fn()=>[st_bag($db,$id,true),wt_owned($db,$id,$cfg),wt_state($db,$id),wt_wallet($db,$id)['title'],array_column(st_rows($db,"SELECT character_id FROM user_characters WHERE user_id=?",[$id]),'character_id')];
   $before=$snapshot();$key=$in['key']??'';
   if($action==='adjust'){
    $n=gp_int($in['qty']??0,-100,100);
    st_check($n!==0&&is_string($key)&&!in_array($key,['points','xp','sabiduria'],true));
    if($n<0){
     st_check(!in_array($key,$s['equipment'],true)&&!isset($s['boosts'][$key]),'Desequipa o desactiva la pieza antes de retirarla.');
     if(($cfg['items'][$key]['kind']??'')==='title')st_check($before[3]!==look_key($key,$cfg['items'][$key]),'Título equipado.');
    }
    st_check(wt_give($db,$id,$cfg,$key,$n,$op,$actor,$reason),'Sin cambios. Comprueba la propiedad.');
    if(isset($cfg['items'][$key]['lookVersion'])){
     if($n<0)ach_q($db,"UPDATE vault_receipts SET seen=1 WHERE action='grant' AND user_id=? AND code=?",[$id,$key]);
     else{
      $gift=$cfg['items'][$key];
      $receipt=['name'=>$gift['name'],'rewards'=>[$key=>1]];
      ach_q($db,"INSERT INTO vault_receipts(user_id,op,action,code,family,version,amount,cost,receipt,created,seen) VALUES(?,?,'grant',?,?,?,1,0,?,?,0)",[$id,$op,$key,$gift['family'],$cfg['revision'],st_json($receipt),time()]);
     }
    }
   }elseif($action==='stop'){
    st_check(isset($s['boosts'][$key]));unset($s['boosts'][$key]);wt_save($db,$id,$s);
   }elseif($action==='trial'){
    st_check((bool)$u['is_test'],'Solo cuentas de prueba.');
    foreach(range(0,4) as $i)wt_give($db,$id,$cfg,'key'.$i,2,$op,$actor,$reason);
   }elseif($action==='replay'){
    $r=st_one($db,"SELECT seen,receipt FROM vault_receipts WHERE user_id=? AND op=? AND action='open' FOR UPDATE",[$id,$key]);
    st_check($r&&$r['seen'],'Apertura no disponible o ya pendiente.');
    ach_q($db,'UPDATE vault_receipts SET seen=0 WHERE user_id=? AND op=?',[$id,$key]);
    $before=['opening'=>$key,'seen'=>1];
   }else throw new DomainException('Acción inválida.');
   $after=$action==='replay'?['opening'=>$key,'seen'=>0]:$snapshot();
   ach_evaluate($db,$id,true);
  }
  ach_q($db,'INSERT INTO vault_audit(actor,user_id,op,reason,changes) VALUES(?,?,?,?,?)',[$actor,$id,$op,$reason,st_json(compact('action','before','after')+($appearance?['appearance'=>$appearance]:[]))]);
  return $action==='publish'?['ok'=>true]:wt_view($db,$id,$cfg,$s);
 });
}

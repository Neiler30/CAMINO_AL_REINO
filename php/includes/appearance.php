<?php
declare(strict_types=1);

// Las claves históricas no se traducen ni se renombran. El texto visible sí.
const LOOK_KINDS=['frame','title','backdrop','stars','effect'];
const LOOK_MOTIONS=['glint'=>'Destellos','drift'=>'Hojas al viento','bloom'=>'Flores en espiral','flutter'=>'Vuelo','meteor'=>'Estrellas fugaces','ember'=>'Llamas','float'=>'Plumas','burst'=>'Explosión de gemas'];
const LOOK_DIR=['frame'=>'frames','title'=>'titles','backdrop'=>'backgrounds','stars'=>'victory-stars','effect'=>'effects'];
const LOOK_GOALS=[
 'pass'=>'Pase del Reino','gratitude'=>'Regalo del creador','levels'=>'Niveles completados','perfect'=>'Niveles con tres estrellas',
 'wisdom'=>'Desafíos de Sabiduría distintos','trophy'=>'Trofeos en la colección','achievement'=>'Logros reclamados',
 'rank'=>'Ascensos conseguidos','event'=>'Premios de evento recibidos','clan'=>'Miembros en tu clan',
 'chest'=>'Cofres abiertos','manual'=>'Entrega especial','vault'=>'Tesoros de Sabiduría','legacy'=>'Logro del Reino'
];
function look_key(string $id,array $p):string{
 return $p['kind']==='title'?($p['inventory']??$p['name']):$id;
}
function look_grant(mysqli $db,int $uid,string $id,array $p):bool{
 thanks_guard($p['kind'],look_key($id,$p));
 return ach_q($db,'INSERT IGNORE INTO achievement_inventory(user_id,kind,item_key) VALUES(?,?,?)',
  [$uid,$p['kind'],look_key($id,$p)])->affected_rows===1;
}
function look_title(array $items,?string $name):?array{
 if(!$name)return null;
 foreach($items as $id=>$p)if($p['kind']==='title'&&look_key($id,$p)===$name)
  return ['id'=>$id,'name'=>$p['name'],'asset'=>$p['asset'],'lettered'=>!empty($p['lettered']),'font'=>$p['font']??'round','ink'=>$p['ink']??'#fff8d2'];
 return null;
}
function look_catalog(array $cfg):array{
 static $art;
 $art??=json_decode(file_get_contents(__DIR__.'/../../data/appearance.json'),true,12,JSON_THROW_ON_ERROR);
 $reserved=look_pass_slots($cfg);
 foreach($art as $id=>$spec){
  $prior=$cfg['items'][$id]??[];
  if($id===THANKS_KEY){
   $prior=[];
  }elseif(($prior['goal']??'')==='welcome'&&isset($prior['lookVersion'])){
   $prior['goal']=$spec['goal'];$prior['target']=$spec['target'];$prior['source']=LOOK_GOALS[$spec['goal']];
   $cfg['items'][$id]=$prior;
  }
  if(isset($prior['lookVersion'])){
   if($spec['kind']==='title'&&$prior['name']===$spec['name']&&$prior['asset']==="imgs/mobile/appearance/titles/$id.png"){
    $cfg['items'][$id]['asset']="imgs/mobile/appearance/titles/named/$id.png";
    $cfg['items'][$id]['lettered']=true;
   }
   continue;
  }
  // Una pieza creada por un administrador conserva su espacio y su propiedad.
  if($prior&&($prior['kind']!==$spec['kind']||($prior['asset']!==''&&!str_starts_with($prior['asset'],WT_ART)&&$prior['asset']!=='imgs/mobile/world/v4/genesis-dawn-v1.webp')))continue;
  // Una edición guardada del Pase tiene prioridad. La pieza nueva puede
  // tomar la meta de la estrella que sigue en ese espacio de la edición anterior.
  if($spec['goal']==='pass'&&isset($reserved[$spec['target']-1])){
   $other=$art[$reserved[$spec['target']-1]]??null;
   $previous=$other&&$other['goal']==='perfect';
   $spec['goal']=$previous?'perfect':'manual';
   $spec['target']=$previous?$other['target']:1;
  }
  $kind=$spec['kind'];
  if($kind==='title')$spec['inventory']=$prior['name']??$spec['name'];
  $printed=$kind==='title'&&($prior['name']??$spec['name'])===$spec['name'];
  $spec['name']=$prior['name']??$spec['name'];
  $spec['asset']='imgs/mobile/appearance/'.LOOK_DIR[$kind].'/'.$id.($kind==='backdrop'?'.webp':'.png');
  if($printed){
   $spec['asset']="imgs/mobile/appearance/titles/named/$id.png";
   $spec['lettered']=true;
  }
  $spec['state']=($prior['state']??'')==='disabled'?'disabled':'published';
  $cfg['items'][$id]=$spec+['lookVersion'=>1,'source'=>LOOK_GOALS[$spec['goal']],'scope'=>'personal','minutes'=>0,'factor'=>1]+$prior;
  // Solo al incorporar el catálogo. Una edición posterior del estudio manda.
  if($spec['goal']==='vault'&&$spec['state']==='published'){
   foreach($cfg['editions'] as &$e){
    if($e['state']!=='published'||$e['family']!==$spec['family']||empty($e['chance'])||empty($e['pool']))continue;
    if(!isset($e['rewards'][$id])&&count($e['pool'])<32)$e['pool'][$id]??=['qty'=>1,'weight'=>2,'rare'=>true];
   }
   unset($e);
  }
 }
 // La edición limitada nunca forma parte de lotes ni sorteos.
 foreach($cfg['editions'] as &$edition)unset($edition['pool'][THANKS_KEY],$edition['rewards'][THANKS_KEY]);
 unset($edition);
 return $cfg;
}
// La posición de la meta permanece estable aunque el administrador cambie la XP.
function look_pass_slots(array $cfg):array{
 $slots=[];
 foreach($cfg['items'] as $id=>$p){
  if(($p['goal']??'')==='pass'&&$p['state']==='published')$slots[$p['target']-1]=$id;
 }
 return $slots;
}
function look_progress(mysqli $db,int $uid):array{
 $sql="SELECT
   (SELECT COUNT(DISTINCT level_id) FROM user_level_progress WHERE user_id=? AND stars>0) levels,
   (SELECT COUNT(DISTINCT level_id) FROM user_level_progress WHERE user_id=? AND stars>=3) perfect,
   (SELECT COUNT(DISTINCT COALESCE(CAST(reward_id AS CHAR),item_key)) FROM achievement_inventory WHERE user_id=? AND kind='trophy') trophy,
   (SELECT COUNT(*) FROM user_reward_progress WHERE user_id=? AND claimed_at IS NOT NULL AND status='claimed') achievement,
   (SELECT COUNT(*) FROM growth_marks WHERE user_id=? AND code LIKE 'rank-%' AND threshold_value>0) rank_count,
   (SELECT COUNT(*) FROM event_claims WHERE user_id=?) events,
   (SELECT COUNT(*) FROM group_members m JOIN group_members me ON me.group_id=m.group_id JOIN `groups` g ON g.id=m.group_id AND g.is_active=1 WHERE me.user_id=?) clan,
   (SELECT COALESCE(SUM(amount),0) FROM vault_receipts WHERE user_id=? AND action='open') chest";
 $p=array_map('intval',st_one($db,$sql,array_fill(0,8,$uid)));
 $stats=json_decode(st_one($db,'SELECT stats FROM achievement_state WHERE user_id=?',[$uid])['stats']??'{}',true);
 $p['pass']=[];
 foreach(st_rows($db,"SELECT code FROM growth_marks WHERE user_id=? AND code LIKE 'pass-%' AND claimed IS NOT NULL",[$uid]) as $m){
  $p['pass'][$m['code']]=true;
 }
 return ['wisdom'=>(int)($stats['wisdom_distinct']??0),'rank'=>$p['rank_count'],'event'=>$p['events']]+$p;
}
function look_unlockable(array $p,array $metrics):bool{
 if(($p['goal']??'')==='gratitude'||!isset($p['lookVersion'])||$p['state']!=='published')return false;
 if($p['goal']==='pass')return isset($metrics['pass']['pass-'.($p['target']-1)]);
 return isset($metrics[$p['goal']])&&$metrics[$p['goal']]>=$p['target'];
}
function look_conditions(mysqli $db,int $uid,array $cfg,array $owned):array{
 $metrics=look_progress($db,$uid);$out=[];$steps=gp_config($db)['pass'];
 $goals=[];
 foreach(st_rows($db,"SELECT name,rewards_json FROM reward_definitions WHERE active=1 AND rewards_json LIKE '%title%'") as $row)
  foreach(json_decode($row['rewards_json'],true)?:[] as $r)if(($r['type']??'')==='title')$goals[$r['value']]=$row['name'];
 foreach($cfg['items'] as $key=>$p){
  if(!isset($p['lookVersion'])||($p['state']!=='published'&&!isset($owned[$key])))continue;
  $goal=$p['goal'];$text=$p['source']?:LOOK_GOALS[$goal];
  if($goal==='gratitude'){
   $start=thanks_start($db);$status=thanks_status($start,time());
   $out[$key]=['hint'=>'Edición limitada — '.match($status){'closed'=>'Evento finalizado.','active'=>'Hasta el 25 de diciembre de 2026','scheduled'=>'Próximamente'},'canClaim'=>false,'status'=>$status,'started'=>$start,'ends'=>thanks_end()];continue;
  }
  if($goal==='legacy'&&isset($goals[look_key($key,$p)]))$text='Logro · '.$goals[look_key($key,$p)];
  if($goal==='vault')foreach($cfg['editions'] as $e)if($e['state']==='published'&&(isset($e['pool'][$key])||isset($e['rewards'][$key])))$text='Cofre · '.$e['name'];
  if($goal==='pass'){
   $xp=$steps[$p['target']-1]??null;
   $text='Pase del Reino · '.($xp?number_format($xp,0,',','.').' XP':'Meta inactiva');
  }elseif(isset($metrics[$goal]))$text.=' · '.min($metrics[$goal],$p['target']).' / '.$p['target'];
  $out[$key]=['hint'=>$text,'canClaim'=>!isset($owned[$key])&&look_unlockable($p,$metrics)];
 }
 return $out;
}
// La lista es una proyección del progreso y de la propiedad, no del saldo económico.
function look_pending(mysqli $db,int $uid):array{
 $cfg=wt_rules($db);$owned=wt_owned($db,$uid,$cfg);$m=look_progress($db,$uid);
 $items=[];$pass=0;
 foreach($cfg['items'] as $key=>$p)if(!isset($owned[$key])&&look_unlockable($p,$m)){
  $items[$key]=$p['goal'].'-'.$p['target'];if($p['goal']==='pass')$pass++;
 }
 return ['total'=>count($items),'pass'=>$pass,'items'=>$items];
}

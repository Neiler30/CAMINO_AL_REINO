<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/studio.php';
require_once __DIR__.'/vault.php';
require_once __DIR__.'/vault_look.php';
require_once __DIR__.'/guide_audio.php';

function thanks_script():array{
 return json_decode(file_get_contents(__DIR__.'/../../data/agradecimiento.json'),true,16,JSON_THROW_ON_ERROR);
}
function thanks_event(mysqli $db,bool $lock=false):array{
 $row=st_one($db,'SELECT * FROM gratitude_event WHERE id=1'.($lock?' FOR UPDATE':''));
 st_check($row,'Evento sin instalar.');
 $row['voices']=json_decode($row['voices'],true,12,JSON_THROW_ON_ERROR);
 $row['started']=isset($row['started'])?(int)$row['started']:null;
 $row['now']=time();$row['ends']=thanks_end();$row['status']=thanks_status($row['started'],$row['now']);
 return $row;
}
function thanks_log(mysqli $db,int $uid,string $action,array $detail=[]):void{
 ach_q($db,'INSERT INTO gratitude_log(actor,action,stamp,detail) VALUES(?,?,?,?)',[$uid,$action,time(),st_json($detail)]);
}
function thanks_voice(array $event,string $actor):array{
 if(isset($event['voices'][$actor]['live']))return $event['voices'][$actor]['live'];
 $script=thanks_script();$edition=$script['editions'][$actor]??'';
 $dir=preg_match('/^[a-f0-9]{64}$/D',$edition)?"ediciones/$edition/":'';
 $src="sonidos/dialogos/$actor/{$dir}{$actor}_agradecimiento_deklan_dev.mp3";
 $path=__DIR__.'/../../'.$src;$seconds=is_file($path)?tour_duration($path):0;
 return ['src'=>$seconds?$src:null,'marks'=>$script['marksByActor'][$actor]??$script['marks'],'seconds'=>$seconds?:69.8];
}
function thanks_payload(mysqli $db,int $uid,?string $preview=null):array{
 $ev=thanks_event($db);
 $player=st_one($db,'SELECT sexo,username,avatar,is_test,is_admin,suspended FROM users WHERE id=?',[$uid]);
 st_check($player&&!$player['suspended']&&!$player['is_test']);
 if($preview!==null)st_check($player['is_admin']&&in_array($preview,TOUR_ACTORS,true));
 elseif($ev['status']!=='active'||st_one($db,'SELECT 1 FROM gratitude_claims WHERE user_id=?',[$uid]))return ['offer'=>false];
 $actor=$preview??campaign_guide_id($db,$uid,$player['sexo'],campaign_settings($db)['opening']['guide']);
 $look=array_values(wt_looks($db,[$uid],true))[0];$catalog=wt_rules($db);
 return ['offer'=>true,'actor'=>$actor,'cast'=>tour_cast()[$actor],'lines'=>thanks_script()['lines'],
  'voice'=>thanks_voice($ev,$actor),'banner'=>$catalog['items'][THANKS_KEY]['asset'],'ends'=>$ev['ends'],'now'=>$ev['now'],
  'name'=>$player['username'],'hero'=>character_asset($player['avatar']),'portrait'=>$look['portrait'],
  'frame'=>$look['frame'],'backdrop'=>$look['backdrop']];
}
function thanks_claim(mysqli $db,int $uid):array{
 return st_tx($db,$uid,function()use($db,$uid){
  $user=st_one($db,'SELECT is_test,suspended FROM users WHERE id=?',[$uid]);
  st_check($user&&!$user['is_test']&&!$user['suspended'],'Cuenta no disponible.');
  if(st_one($db,'SELECT 1 FROM gratitude_claims WHERE user_id=? FOR UPDATE',[$uid]))return ['confirmed'=>true,'repeat'=>true];
  $cfg=wt_rules($db);
  $piece=$cfg['items'][THANKS_KEY];
  st_check($piece['goal']==='gratitude'&&look_key(THANKS_KEY,$piece)===THANKS_TITLE&&wt_asset($piece['asset']));
  $event=thanks_event($db);
  st_check($event['status']==='active','Este regalo ya no está disponible.');
  $prior=!!st_one($db,"SELECT 1 FROM achievement_inventory WHERE user_id=? AND kind='title' AND item_key=? FOR UPDATE",[$uid,THANKS_TITLE]);
  if(!$prior)ach_q($db,"INSERT INTO achievement_inventory(user_id,kind,item_key) VALUES(?,'title',?)",[$uid,THANKS_TITLE]);
  // La vitrina y users.title son la fuente del título, igual que en Mi apariencia.
  wt_title($db,$uid,THANKS_TITLE);
  $now=time();st_check(thanks_status($event['started'],$now)==='active','El evento ha finalizado.');
  ach_q($db,'INSERT INTO gratitude_claims(user_id,confirmed,prior_owner) VALUES(?,?,?)',[$uid,$now,(int)$prior]);
  thanks_log($db,$uid,'confirmed',['prior'=>$prior]);
  return ['confirmed'=>true,'repeat'=>false,'banner'=>look_title($cfg['items'],THANKS_TITLE)];
 });
}
// Foto auditable de derechos. Para reclamar siempre se recalculan propiedad y meta.
function thanks_review(mysqli $db,bool $write=false):array{
 $cfg=wt_rules($db);$summary=['players'=>0,'affected'=>0,'pass'=>0,'campaign'=>0,'other'=>0,'prior'=>0,'recorded'=>0,'existing'=>0];
 foreach(st_rows($db,'SELECT id FROM users WHERE is_test=0 AND suspended=0') as $user){
  $uid=(int)$user['id'];$summary['players']++;
  $owned=wt_owned($db,$uid,$cfg);$metrics=look_progress($db,$uid);$affected=false;
  foreach($cfg['items'] as $key=>$p){
   if(!look_unlockable($p,$metrics))continue;
   if(isset($owned[$key])){$summary['prior']++;continue;}
   $affected=true;$goal=$p['goal'];$summary[match($goal){'pass'=>'pass','levels','perfect','wisdom'=>'campaign',default=>'other'}]++;
   if($write){
    $added=ach_q($db,'INSERT INTO appearance_review(user_id,item,origin,created) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE item=VALUES(item)',[$uid,$key,$goal.'-'.$p['target'],time()])->affected_rows;
    $summary[$added?'recorded':'existing']++;
   }
  }
  if($affected)$summary['affected']++;
 }
 return $summary;
}
function thanks_marks(string $input,float $duration):array{
 $values=preg_split('/[\s,;]+/',trim($input));$marks=[];
 st_check(count($values)===count(thanks_script()['lines']),'Indica una marca en segundos por párrafo.');
 foreach($values as $v){
  st_check(is_numeric($v)&&is_finite((float)$v)&&($marks?(float)$v>end($marks):(float)$v===0.0)&&(float)$v<$duration,'Las marcas deben comenzar en 0, aumentar y quedar dentro de la pista.');
  $marks[]=(float)$v;
 }
 return $marks;
}
function thanks_admin(mysqli $db,int $uid,array $in,array $file=[]):array{
 return st_tx($db,$uid,function()use($db,$uid,$in,$file){
  st_check(st_one($db,'SELECT 1 FROM users WHERE id=? AND is_admin=1 AND suspended=0 AND is_test=0',[$uid]));
  $ev=thanks_event($db,true);$voices=$ev['voices'];$op=$in['op']??'';
  st_check((int)$ev['revision']===(int)($in['revision']??-1),'La edición cambió. Recarga antes de continuar.');
  $detail=[];
  if($op==='review'||$op==='simulate')$detail=thanks_review($db,$op==='review');
  elseif($op==='activate'){
   st_check(!$ev['started']&&$ev['status']==='scheduled'&&($in['confirm']??'')===CAR_STUDIO,'Activación no permitida.');
   st_check(st_one($db,"SELECT id FROM gratitude_log WHERE action='review' LIMIT 1"),'Registra primero los pendientes.');
   st_check(wt_asset(wt_rules($db)['items'][THANKS_KEY]['asset']));
   ach_q($db,'UPDATE gratitude_event SET started=?,editor=? WHERE id=1 AND started IS NULL',[time(),$uid]);
   $detail=['ends'=>thanks_end()];
  }else{
   $actor=$in['actor']??'';st_check(in_array($actor,TOUR_ACTORS,true)&&in_array($op,['draft','publish'],true));
   $clip=$voices[$actor]['draft']??thanks_voice($ev,$actor);
   if($op==='draft'&&($file['error']??4)!==UPLOAD_ERR_NO_FILE){
    $clip['src']=tour_store($file,$actor,'agradecimiento_deklan_dev');
   }
   st_check(!empty($clip['src'])&&is_file(__DIR__.'/../../'.$clip['src']),'Selecciona primero un MP3.');
   $clip['seconds']=tour_duration(__DIR__.'/../../'.$clip['src']);
   $clip['marks']=thanks_marks($in['marks']??'',$clip['seconds']);
   if($op==='publish'){
    st_check(isset($voices[$actor]['draft'])&&$clip['marks']==$voices[$actor]['draft']['marks'],'Guarda el borrador antes de publicarlo.');
    $voices[$actor]['live']=$clip;unset($voices[$actor]['draft']);
   }else $voices[$actor]['draft']=$clip;
   $detail=['actor'=>$actor,'clip'=>$clip];
  }
  if($op!=='simulate'){
   ach_q($db,'UPDATE gratitude_event SET voices=?,revision=revision+1 WHERE id=1',[st_json($voices)]);
   thanks_log($db,$uid,$op,$detail);
  }
  return $detail;
 });
}

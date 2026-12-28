<?php
declare(strict_types=1);
require_once __DIR__.'/player_center.php';
require_once __DIR__.'/player_reopen.php';

function pc_campaign(mysqli $db,int $id,array $op,array $catalog):void{
 $live=array_flip($catalog['live']);$mode=$op['mode']??'set';
 $target=$op['target']??null;
 $levels=$op['levels']??[];
 st_check(is_array($levels)&&count($levels)<=1980&&in_array($mode,['set','reset','vary','move'],true));
 if($target!==null){
  pc_int($target,1,1980);
  st_check(isset($live[$target]),'El destino aún no tiene preguntas publicadas.');
  pc_write($db,$id,'level',$target);
  if(($op['clearTarget']??false)===true){
   foreach(['user_level_progress','achievement_first_levels'] as $t)ach_q($db,"DELETE FROM $t WHERE user_id=? AND level_id=?",[$id,$target]);
  }
  if(($op['clearLater']??false)===true){
   ach_q($db,'DELETE FROM user_level_progress WHERE user_id=? AND level_id>=?',[$id,$target]);
   ach_q($db,'DELETE FROM achievement_first_levels WHERE user_id=? AND level_id>=?',[$id,$target]);
  }
 }
 st_check($levels||$target!==null,'Selecciona niveles publicados.');
 $overrides=$op['custom']??[];st_check(is_array($overrides)&&!array_diff(array_keys($overrides),$levels),'Las excepciones deben pertenecer a la selección.');
 foreach(array_unique($levels) as $n){
  pc_int($n,1,1980);st_check(isset($live[$n]),"El nivel $n está pendiente de producción.");
  if($mode==='reset'){
   foreach(['user_level_progress','achievement_first_levels'] as $t)ach_q($db,"DELETE FROM $t WHERE user_id=? AND level_id=?",[$id,$n]);
   continue;
  }
  $stars=$overrides[$n]??($mode==='vary'?((($n*17+intdiv($n,7))%6)+1)/2:($op['stars']??null));
  st_check((is_int($stars)||is_float($stars))&&$stars>=0&&$stars<=3&&round(2*$stars)==2*$stars,'Estrellas de 0 a 3 en pasos de 0,5.');
  ach_q($db,'INSERT INTO user_level_progress(user_id,level_id,stars,score,completed_at) VALUES(?,?,?,0,NOW()) ON DUPLICATE KEY UPDATE stars=VALUES(stars)',[$id,$n,$stars]);
 }
 if($target===null&&$mode!=='reset'){
  $at=pc_user($db,$id)['level'];$start=$at;
  $done=array_column(st_rows($db,'SELECT level_id FROM user_level_progress WHERE user_id=? AND stars>0',[$id]),'level_id');
  while(isset($live[$at+1])&&in_array($at,$levels,true)&&in_array($at,$done))$at++;
  if($at!==$start)pc_write($db,$id,'level',$at);
 }
 // An in-flight attempt must never re-apply an old result after a campaign edit.
 ach_q($db,'DELETE FROM story_runs WHERE user_id=? AND status=?',[$id,'active']);
}
function pc_bag(mysqli $db,int $id,int $actor,array $op,string $reason):void{
 $bag=st_bag($db,$id);$items=st_settings($db)['items'];
 foreach($op['values'] as $key=>$v){
  st_check(isset($items[$key],$bag[$key]),'Ayuda desconocida.');
  $delta=pc_int($v,-10000,10000);
  if(($op['mode']??'set')==='set')$delta-=$bag[$key];
  st_check($bag[$key]+$delta>=0&&$bag[$key]+$delta<=10000,'Cantidad de ayudas fuera de rango.');
  while($delta){
   $chunk=max(-100,min(100,$delta));
   st_move($db,$id,$key,$chunk,'admin','player-center','pc-'.bin2hex(random_bytes(16)),$actor,$reason);
   $delta-=$chunk;
  }
 }
}
function pc_character(mysqli $db,int $id,array $op):void{
 $all=array_column(character_catalog(),null,'id');$u=pc_user($db,$id);
 $owned=array_column(character_collection($db,$id,false),null,'id');
 $mode=$op['mode'];st_check(in_array($mode,['give','take','equip','initial'],true));
 if($mode==='initial'){
  $op['ids']=array_column(array_filter($owned,fn($c)=>!$c['initial']&&$c['owned']),'id');
  $op['alternative']=campaign_sex_guide($u['sexo'])??'peregrino';
 }
 $ids=$op['ids'];st_check(is_array($ids)&&($ids||$mode==='initial')&&count($ids)<=count($all));
 if($mode==='equip')st_check(count($ids)===1);
 if($mode==='initial'||($mode==='take'&&in_array($u['avatar'],$ids,true))){
  $alt=$op['alternative']??'';
  st_check(!empty($owned[$alt]['owned'])&&!in_array($alt,$ids,true),'Elige otro personaje adquirido antes de retirar el equipado.');
  pc_write($db,$id,'avatar',$alt);
 }
 foreach($ids as $key){
  $c=$all[$key]??null;st_check($c&&character_ready($c),'El recurso aún no está listo.');
  if($mode==='give'){
   st_check($c['published'],'Personaje sin publicar.');
   if(empty($owned[$key]['owned']))ach_q($db,"INSERT IGNORE INTO user_characters(user_id,character_id,source) VALUES(?,?,'admin')",[$id,$key]);
  }elseif($mode==='equip'){
   st_check(!empty($owned[$key]['owned']),'Adquiere el personaje antes de equiparlo.');
   pc_write($db,$id,'avatar',$key);
  }else{
   st_check(!$c['initial'],'Los dos personajes iniciales permanecen disponibles.');
   ach_q($db,'DELETE FROM user_characters WHERE user_id=? AND character_id=?',[$id,$key]);
  }
 }
}
function pc_showcase_remove(mysqli $db,int $id,int $reward):void{
 $show=st_one($db,'SELECT trophies FROM achievement_showcase WHERE user_id=?',[$id]);
 if($show)ach_q($db,'UPDATE achievement_showcase SET trophies=? WHERE user_id=?',[st_json(array_values(array_diff(json_decode($show['trophies'],true),[$reward]))),$id]);
}
function pc_reward(mysqli $db,int $id,array $op):void{
 $defs=pc_defs($db);$mode=$op['mode'];$ids=$op['ids'];
 st_check(is_array($ids)&&count($ids)>0&&count($ids)<=count($defs));
 st_check(in_array($mode,['pending','claim','revoke','auto','grant','remove','trophy','hide'],true));
 foreach(array_unique($ids) as $rid){
  pc_int($rid,1,PHP_INT_MAX);$d=$defs[$rid]??null;st_check($d,'Logro desconocido.');
  $p=st_one($db,'SELECT * FROM user_reward_progress WHERE user_id=? AND reward_id=? FOR UPDATE',[$id,$rid]);
  $reopened=gp_is_reopened($db,$id,'goal-'.$rid);
  $paid=($p['status']??'')==='claimed'||(!$reopened&&st_one($db,'SELECT 1 FROM achievement_deliveries WHERE user_id=? AND reward_id=?',[$id,$rid]));
  $prizes=json_decode($p['definition_snapshot']??$d['rewards_json'],true);
  if($mode==='trophy'||$mode==='hide'){
   if($mode==='trophy'){
    st_check($d['active'],'Logro inactivo.');
    ach_q($db,"INSERT IGNORE INTO achievement_inventory(user_id,kind,item_key,reward_id) VALUES(?,'trophy',?,?)",[$id,'reward-'.$rid,$rid]);
   }else{
    ach_q($db,"DELETE FROM achievement_inventory WHERE user_id=? AND kind='trophy' AND reward_id=?",[$id,$rid]);
    pc_showcase_remove($db,$id,$rid);
   }
   continue;
  }
  if(in_array($mode,['grant','remove'],true)){
   $item=$prizes[pc_int($op['index']??null,0,count($prizes)-1)];
   $type=$item['type'];$key=(string)$item['value'];thanks_guard($type,$key);
   st_check(!in_array($type,['points','wisdom','xp','character','medallion','trophy'],true),'Usa la sección de ese recurso.');
   if($mode==='grant'){
    st_check($d['active']&&!ach_pending_rewards([$item]),'Este recurso aún no está publicado.');
    ach_q($db,'INSERT IGNORE INTO achievement_inventory(user_id,kind,item_key,reward_id) VALUES(?,?,?,?)',[$id,$type,$key,$rid]);
   }else{
    ach_q($db,'DELETE FROM achievement_inventory WHERE user_id=? AND kind=? AND item_key=?',[$id,$type,$key]);
    if($type==='title'){
     ach_q($db,'UPDATE users SET title=NULL WHERE id=? AND title=?',[$id,$key]);
     ach_q($db,'UPDATE achievement_showcase SET title=NULL WHERE user_id=? AND title=?',[$id,$key]);
    }
    if($type==='frame')ach_q($db,'UPDATE achievement_showcase SET frame=NULL WHERE user_id=? AND frame=?',[$id,$key]);
    
   }
   continue;
  }
  if($mode==='auto'&&$paid){
   pc_reward($db,$id,['mode'=>'claim','ids'=>[$rid]]);
   continue;
  }
  if($mode==='revoke'||$mode==='auto'){
   // Keep the immutable delivery receipt and earned assets. Re-evaluation can never pay twice.
   if($paid&&!st_one($db,'SELECT 1 FROM achievement_deliveries WHERE user_id=? AND reward_id=?',[$id,$rid]))
    ach_q($db,"INSERT INTO achievement_deliveries(user_id,reward_id,payload) VALUES(?,?,?)",[$id,$rid,st_json(['name'=>$d['name'],'already'=>true,'rewards'=>[]])]);
   ach_q($db,"UPDATE user_reward_progress SET status='blocked',current_progress=0,unlocked_at=NULL,claimed_at=NULL,tracked=0 WHERE user_id=? AND reward_id=?",[$id,$rid]);
   pc_flag($db,$id,'revoked',(string)$rid,$mode==='revoke'?'yes':null);
   pc_flag($db,$id,'awarded',(string)$rid,null);
   pc_showcase_remove($db,$id,$rid);
   ach_q($db,"DELETE FROM achievement_inventory WHERE user_id=? AND kind='trophy' AND reward_id=?",[$id,$rid]);
   continue;
  }
  st_check($d['active']&&!ach_pending_rewards($prizes),'Premio pendiente de producción. Elige otro logro.');
  st_check(!$paid||$mode==='claim','Este premio ya fue entregado. Puedes recuperar el logro sin volver a cobrar.');
  pc_flag($db,$id,'revoked',(string)$rid,null);
  pc_flag($db,$id,'awarded',(string)$rid,$mode);
  ach_q($db,"INSERT INTO user_reward_progress(user_id,reward_id,current_progress,required_progress,status,unlocked_at,definition_snapshot)
    VALUES(?,?,10000,10000,'unlocked',NOW(),?) ON DUPLICATE KEY UPDATE current_progress=10000,required_progress=10000,status='unlocked',unlocked_at=COALESCE(unlocked_at,NOW()),definition_snapshot=VALUES(definition_snapshot)",[$id,$rid,st_json($prizes)]);
  if($paid){
   ach_q($db,"UPDATE user_reward_progress SET status='claimed',claimed_at=COALESCE(claimed_at,(SELECT created_at FROM achievement_deliveries WHERE user_id=? AND reward_id=?),NOW()) WHERE user_id=? AND reward_id=?",[$id,$rid,$id,$rid]);
   ach_q($db,"INSERT IGNORE INTO achievement_inventory(user_id,kind,item_key,reward_id) VALUES(?,'trophy',?,?)",[$id,'reward-'.$rid,$rid]);
  }elseif($mode==='claim')ach_claim_locked($db,$id,$rid,false);
 }
}
function pc_story(mysqli $db,int $id,array $op,array $catalog):void{
 $u=pc_user($db,$id);
 foreach($op['ids'] as $key){
  $row=st_one($db,'SELECT * FROM story_editions WHERE id=?',[$key]);
  st_check($row&&$row['id']===$key,'Encuentro desconocido.');
  $s=json_decode($row['script'],true);$level=(int)$s['level'];
  $prior=st_one($db,'SELECT prize FROM story_readings WHERE user_id=? AND story_id=?',[$id,$key]);
  if(!empty($prior['prize']))pc_flag($db,$id,'story_paid',$key,'yes');
  $mode=$op['mode'];st_check(in_array($mode,['prepare','correct','incorrect','reset','eligible'],true));
  if($mode!=='reset')st_check($u['is_test'],'Usa una cuenta de prueba.');
  ach_q($db,'DELETE FROM story_readings WHERE user_id=? AND story_id=?',[$id,$key]);
  ach_q($db,'DELETE FROM achievement_events WHERE user_id=? AND event_key=?',[$id,'story-'.$key]);
  if($mode==='eligible'){
   pc_flag($db,$id,'story_paid',$key,null);
   ach_q($db,"UPDATE story_ledger SET op=CONCAT('past-',id) WHERE user_id=? AND op=?",[$id,'story-'.$key]);
  }
  if($mode==='reset'||$mode==='eligible')continue;
  st_check($row['state']==='published'&&in_array($level,$catalog['live'],true),'Encuentro no publicado.');
  $passed=$s['trigger']!=='reached';
  $next=$passed&&in_array($level+1,$catalog['live'],true)?$level+1:$level;
  pc_campaign($db,$id,['target'=>$next,'levels'=>$passed?[$level]:[],'stars'=>2],$catalog);
  if($mode==='prepare')continue;
  $answers=[];
  foreach($s['steps'] as $i=>$line)if($line['kind']==='pregunta')$answers[$i]=$mode==='correct'?$line['correct']:($line['correct']+1)%count($line['options']);
  ach_q($db,"INSERT INTO story_readings(user_id,story_id,snapshot,step,answers,outcome,completed_at) VALUES(?,?,?,?,?,?,NOW())",[$id,$key,$row['script'],count($s['steps']),st_json($answers),$answers?$mode:'conversation']);
 }
}

function pc_reset(mysqli $db,int $id,int $actor,string $key,string $reason):void{
 $u=pc_user($db,$id);
 switch($key){
  case 'all':
   st_check($u['is_test'],'Solo puedes reiniciar por completo una cuenta de prueba.');
   pc_clear($db,$id,...array_keys(PC_TABLES));
   ach_q($db,'UPDATE users SET level=1,xp=0,points=0,sabiduria=0,title=NULL,avatar=? WHERE id=?',[campaign_sex_guide($u['sexo'])??'peregrino',$id]);
   foreach(['story_runs','level_result_receipts'] as $table)ach_q($db,"DELETE FROM $table WHERE user_id=?",[$id]);
   break;
  case 'campaign':
   pc_clear($db,$id,'user_level_progress','achievement_first_levels');pc_write($db,$id,'level',1);
   ach_q($db,'DELETE FROM story_runs WHERE user_id=?',[$id]);break;
  case 'stars':ach_q($db,'UPDATE user_level_progress SET stars=0 WHERE user_id=?',[$id]);break;
  case 'xp':case 'points':case 'sabiduria':gp_change($db,$id,$key,-$u[$key],'correction',$reason,$actor);break;
  case 'bag':pc_bag($db,$id,$actor,['values'=>array_fill_keys(array_keys(st_bag($db,$id)),0)],$reason);break;
  case 'characters':pc_character($db,$id,['mode'=>'initial']);break;
  case 'collection':pc_clear($db,$id,'achievement_inventory','achievement_showcase');pc_write($db,$id,'title',null);break;
  case 'achievements':case 'rewards':
   $states=$key==='rewards'?"p.status='unlocked'":"p.status IN ('unlocked','claimed')";
   $ids=array_column(st_rows($db,"SELECT p.reward_id FROM user_reward_progress p JOIN reward_definitions d ON d.id=p.reward_id WHERE p.user_id=? AND d.catalog='official-v2' AND $states",[$id]),'reward_id');
   if($ids)pc_reward($db,$id,['ids'=>$ids,'mode'=>'revoke']);
   break;
  case 'tutorials':foreach(['opening',...array_keys(tour_definitions()),...array_keys(campaign_guides())] as $cue)campaign_reset($db,$id,$cue);
   foreach(array_keys(st_tips()) as $tip)pc_reset_cue($db,$id,'stories_'.$tip);
   break;
  case 'cinema':campaign_reset($db,$id,'opening');pc_flag($db,$id,'cinema','crossing',null);break;
  case 'stories':
   foreach(st_rows($db,'SELECT * FROM story_readings WHERE user_id=?',[$id]) as $r)if($r['prize'])pc_flag($db,$id,'story_paid',$r['story_id'],'yes');
   pc_clear($db,$id,'story_readings');ach_q($db,"DELETE FROM achievement_events WHERE user_id=? AND kind='story'",[$id]);break;
  case 'streaks':
   pc_clear($db,$id,'achievement_days','user_win_streaks','daily_logins');
   $s=ach_state($db,$id);foreach(array_keys($s) as $k)if(preg_match('/^(answer|perfect|activity|login)_(current|best)$/',$k))unset($s[$k]);ach_save($db,$id,$s);break;
  case 'stats':pc_clear($db,$id,'achievement_state','achievement_first_levels','achievement_answers');break;
  case 'daily':st_check($u['is_test'],'Solo en pruebas.');pc_clear($db,$id,'daily_rewards');break;
  default:throw new DomainException('Reinicio desconocido.');
 }
}
function pc_reset_cue(mysqli $db,int $id,string $key):void{
 if(!str_starts_with($key,'stories_')){campaign_reset($db,$id,$key);return;}
 st_check(isset(st_tips()[substr($key,8)]),'Guía desconocida.');
 ach_q($db,"INSERT INTO campaign_onboarding(user_id,cue,generation) VALUES(?,?,1)
 ON DUPLICATE KEY UPDATE status='not_started',step=0,generation=generation+1",[$id,$key]);
}
function pc_daily_grant(mysqli $db,int $id,array $op,?DateTimeImmutable $at=null):void{
 $now=daily_reward_clock($at);
 st_check(($op['week']??null)===$now['week'],'Cambió la semana. Recarga la ficha.');
 $week=daily_reward_week($db,$id,$now['week'],true);
 $rules=economy_read($db);
 $bonus=($op['day']??null)==='bonus';
 if($bonus){
  st_check($now['day']===7&&!$week['bonus_claimed'],'El bono solo se entrega una vez el domingo.');
  foreach(array_slice(daily_reward_days(),0,6) as $key)st_check($week[$key],'Falta completar de lunes a sábado.');
  $target=$now;
 }else{
  $day=pc_int($op['day']??null,1,$now['day']);
  $target=daily_reward_clock($now['now']->modify(($day-$now['day']).' days'));
 }
 daily_reward_credit_locked($db,$id,$target,$week,$rules,!$bonus,$bonus);
}

function pc_apply(mysqli $db,int $id,int $actor,array $op,array $catalog,string $reason,bool $undo=false):void{
 $u=pc_user($db,$id);$type=$op['type'];$mode=$op['mode']??'set';
 switch($type){
  case 'growth':
   st_check($u['is_test']&&!$u['is_admin'],'Solo para cuentas de prueba.');
   $cfg=gp_config($db);$thresholds=array_column(realm_ranks($cfg),'min','key');$pass=gp_pass($u['xp'],$cfg);
   $silver=$thresholds['silver']??1000;$gold=$thresholds['gold']??2500;
   $prices=array_column(array_filter($cfg['products'],fn($p)=>$p['enabled']),'price');
   if($mode==='gpBag'){pc_bag($db,$id,$actor,['mode'=>'set','values'=>array_fill_keys(GP_ITEMS,min(10000,$cfg['storage']?:100))],$reason);break;}
   $vals=match($mode){
    'gpSilver'=>['points'=>$silver-1],'gpGold'=>['points'=>$gold-1],'gpDown'=>['points'=>$silver+1],
    'gpDebt'=>['points'=>-1],'gpNext'=>['xp'=>($pass['next']??$pass['last'])-1],
    'gpRewards'=>['xp'=>$cfg['pass'][min(4,count($cfg['pass'])-1)]],'gpRich'=>['sabiduria'=>max($prices?:[100])*2],
    'gpPoor'=>['sabiduria'=>0],'gpBest'=>['points'=>max($thresholds)],default=>throw new DomainException('Escenario desconocido.')};
   foreach($vals as $key=>$v)gp_change($db,$id,$key,$v-$u[$key],'lab',$mode,$actor);
   if($mode==='gpBest')gp_change($db,$id,'points',$silver-max($thresholds),'lab',$mode,$actor);
   break;
  case 'discipline':
   st_check($u['is_test']&&!$u['is_admin'],'Solo para jugadores de prueba.');
   ds_lab($db,$u,$mode,$actor,$reason);break;
  case 'campaign':pc_campaign($db,$id,$op,$catalog);break;
  case 'undo':
   $entry=st_one($db,"SELECT * FROM player_admin_log WHERE user_id=? AND outcome='aplicado' ORDER BY id DESC LIMIT 1 FOR UPDATE",[$id]);
   st_check($entry&&$entry['action']==='wallet'&&$entry['operation_id']===($op['id']??null)&&$entry['state_hash']===hash('sha256',st_json(pc_state($db,$id,true))),'La cuenta ya cambió. No se puede deshacer.');
   $values=[];
   foreach(json_decode($entry['changes'],true) as [$field,$old,$new])if(in_array($field,['points','xp','sabiduria'],true)){
    st_check($u[$field]===$new);$values[$field]=$old;
   }
   st_check($values,'No hay saldos reversibles.');
   pc_apply($db,$id,$actor,['type'=>'wallet','values'=>$values],$catalog,$reason,true);break;
  case 'wallet':
   foreach($op['values'] as $field=>$value){
    st_check(in_array($field,['points','xp','sabiduria'],true));
    $amount=pc_int($value,-2147483647,2147483647)+($mode==='delta'?$u[$field]:0);
    pc_int($amount,$field==='points'?min(-300,$u['points']):0,2147483647);
    $delta=$amount-$u[$field];pc_int($delta,-2147483647,2147483647);
    gp_change($db,$id,$field,$delta,$undo?'undo':'admin',$reason,$actor);
    if($delta)ach_q($db,'INSERT INTO recompensas_log(user_id,tipo,valor,detalle,fecha) VALUES(?,?,?,?,NOW())',[$id,'admin_'.$field,$delta,$reason]);
   }break;
  case 'bag':pc_bag($db,$id,$actor,$op,$reason);break;
  case 'character':pc_character($db,$id,$op);break;
  case 'grant_daily':pc_daily_grant($db,$id,$op);break;
  case 'reopen_rewards':pc_reopen_rewards($db,$id,$actor,$reason);break;
  case 'reward':pc_reward($db,$id,$op);break;
  case 'story':pc_story($db,$id,$op,$catalog);break;
  case 'reset':foreach($op['keys'] as $key)pc_reset($db,$id,$actor,$key,$reason);break;
  case 'cue':
   if($op['key']==='crossing')pc_flag($db,$id,'cinema','crossing',$mode==='cancel'?null:'play');
   else pc_reset_cue($db,$id,$op['key']);
   break;
  case 'guide':
   st_check(in_array($op['key'],['auto','peregrino','peregrina'],true));
   pc_clear($db,$id,'campaign_guide_preferences');
   if($op['key']!=='auto')ach_q($db,'INSERT INTO campaign_guide_preferences(user_id,guide) VALUES(?,?)',[$id,$op['key']]);
   break;
  case 'practice':
   st_check($u['is_test'],'Solo en pruebas.');
   $n=pc_int($op['level'],1,1980);$hits=pc_int($op['hits'],8,10);
   st_check(in_array($n,$catalog['live'],true),'Nivel sin publicar.');
   [$book,$local]=questions_map_global_level_to_book($n);
   $b=questions_get_book_by_slug($db,$book['slug']);
   $questions=questions_fetch_for_game_with_fallback($db,$book['slug'],(int)$b['id'],$local,10,true);
   st_check(count($questions)===10);wisdom_annotate($db,$book,$local,$questions);
   $answers=[];foreach($questions as $i=>$q)$answers[]=$i<$hits?$q['respuesta_correcta']:current(array_diff($q['opciones'],[$q['respuesta_correcta']]));
   $run=['questions'=>$questions];$run['wisdom_result']=wisdom_result($run,$answers);
   $prior=st_one($db,'SELECT stars FROM user_level_progress WHERE user_id=? AND level_id=?',[$id,$n]);
   $stars=($hits-4)*0.5;
   pc_campaign($db,$id,['levels'=>[$n],'stars'=>max((float)($prior['stars']??0),$stars)],$catalog);
   ach_level($db,$id,$n,'practice-'.bin2hex(random_bytes(16)),$stars,$prior,$run,$answers);
   break;
  case 'stats':
   st_check($u['is_test'],'Solo en pruebas.');
   $count=pc_int($op['days'],0,365);$kind=$op['kind'];
   st_check(in_array($kind,['login','activity'],true));
   ach_q($db,'DELETE FROM achievement_days WHERE user_id=? AND kind=?',[$id,$kind]);
   for($i=0;$i<$count;$i++)ach_q($db,'INSERT INTO achievement_days(user_id,kind,day) VALUES(?,?,DATE_SUB(?,INTERVAL ? DAY))',[$id,$kind,ach_day(),$i]);
   break;
  case 'profile':
   $name=identity_name(pc_text($op['username'],50));$email=identity_email(pc_text($op['email'],100));
   st_check(!identity_name_error($name)&&identity_email_valid($email)&&in_array($op['sexo'],['masculino','femenino'],true),'Revisa los datos de perfil.');
   st_check(!st_one($db,'SELECT id FROM users WHERE email_login=? AND id<>?',[$email,$id]),'El correo ya está en uso.');
   ach_q($db,'UPDATE users SET username=?,email=?,sexo=? WHERE id=?',[$name,$email,$op['sexo'],$id]);break;
  case 'security':
   st_check(!$u['is_admin']&&in_array($mode,['sessions','password','test','suspend','activate'],true),'Cuenta protegida.');
   if($mode==='test'){
    st_check(!$u['is_test'],'La cuenta ya es de pruebas.');
    st_check(!st_one($db,"SELECT 1 FROM game_sessions s LEFT JOIN game_session_players p ON s.id=p.session_id AND p.user_id=?
       WHERE (s.host_id=? OR p.user_id IS NOT NULL) AND s.status IN ('waiting','complete','loading','in_game') LIMIT 1 FOR UPDATE",[$id,$id]),
       'Sal primero de la sala activa para convertir esta cuenta.');
    pc_write($db,$id,'is_test',1);
   }
   if($mode==='suspend'||$mode==='activate')pc_write($db,$id,'suspended',(int)($mode==='suspend'));
   if($mode==='password'){
    $value=$op['password']??'';
    st_check(is_string($value)&&mb_strlen($value)>=12&&strlen($value)<=72,'La nueva contraseña debe tener entre 12 y 72 caracteres.');
    pc_write($db,$id,'password',password_hash($value,PASSWORD_DEFAULT));
   }
   ach_q($db,'DELETE FROM device_sessions WHERE user_id=?',[$id]);
   ach_q($db,'UPDATE users SET session_epoch=session_epoch+1 WHERE id=?',[$id]);break;
  case 'restore':
   st_check($u['is_test'],'Solo en pruebas.');
   $save=st_one($db,"SELECT payload FROM player_admin_saves WHERE actor_id=? AND user_id=? AND kind='snapshot' AND id=?",[$actor,$id,$op['id']]);
   st_check($save,'Copia no disponible.');$copy=json_decode($save['payload'],true,512,JSON_THROW_ON_ERROR);
   st_check(in_array($copy['user']['level'],$catalog['live'],true),'El destino ya no está publicado.');
   pc_restore($db,$id,$copy);
   ach_q($db,'DELETE FROM story_runs WHERE user_id=?',[$id]);break;
  case 'evaluate':break;
  default:throw new DomainException('Operación desconocida.');
 }
}

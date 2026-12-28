<?php
declare(strict_types=1);
require_once __DIR__.'/stories.php';
require_once __DIR__.'/daily_rewards.php';
require_once __DIR__.'/ranks.php';
require_once __DIR__.'/reward_art.php';
require_once __DIR__.'/content_progress.php';

// Only account-owned state. No login data, playable attempts, identity or shared records.
const PC_TABLES=[
 'user_level_progress'=>'Niveles','achievement_first_levels'=>'Primeras victorias',
 'user_characters'=>'Personajes','story_bag'=>'Ayudas','story_ledger'=>'Movimientos de ayudas',
 'achievement_inventory'=>'Coleccionables','achievement_showcase'=>'Vitrina','user_reward_progress'=>'Logros',
 'achievement_deliveries'=>'Entregas','daily_rewards'=>'Premios diarios','recompensas_log'=>'Economía',
 'achievement_state'=>'Estadísticas','achievement_answers'=>'Preguntas únicas','achievement_days'=>'Actividad',
 'achievement_events'=>'Sucesos','campaign_onboarding'=>'Guías','campaign_guide_preferences'=>'Narrador',
 'story_readings'=>'Encuentros','player_admin_flags'=>'Ajustes de prueba','user_win_streaks'=>'Rachas',
 'daily_logins'=>'Entradas','abandonment_tracking'=>'Abandonos','abandonment_history'=>'Penalizaciones',
 'discipline_cycles'=>'Ciclo disciplinario','discipline_bans'=>'Descansos temporales',...GP_TABLES
];
const PC_FIELDS=['level','points','xp','sabiduria','avatar','title'];
const PC_USER='id,player_id,username,email,sexo,avatar,title,created_at,last_active,level,xp,points,sabiduria,is_admin,is_test,suspended,session_epoch';
function pc_user(mysqli $db,int $id,bool $lock=false):array{
 $u=st_one($db,'SELECT '.PC_USER.' FROM users WHERE id=?'.($lock?' FOR UPDATE':''),[$id]);
 st_check($u,'No se encuentra la cuenta.');
 foreach(['id','level','xp','points','sabiduria','is_admin','is_test','suspended','session_epoch'] as $f)$u[$f]=(int)$u[$f];
 return $u;
}
function pc_int($v,int $min,int $max):int{
 st_check(is_int($v)&&$v>=$min&&$v<=$max,"Usa un entero entre $min y $max.");return $v;
}
function pc_text($v,int $max=120):string{
 st_check(is_string($v)&&trim($v)!==''&&mb_strlen($v)<=$max,'Revisa el texto y su longitud.');return trim($v);
}
function pc_write(mysqli $db,int $id,string $field,$value):void{
 st_check(in_array($field,[...PC_FIELDS,'suspended','is_test','username','email','sexo','password'],true));
 ach_q($db,"UPDATE users SET `$field`=? WHERE id=?",[$value,$id]);
}
function pc_clear(mysqli $db,int $id,string ...$tables):void{
 foreach($tables as $t){
  st_check(isset(PC_TABLES[$t]));
  ach_q($db,"DELETE FROM `$t` WHERE user_id=?",[$id]);
 }
}
function pc_state(mysqli $db,int $id,bool $lock=false):array{
 $u=pc_user($db,$id,$lock);
 $state=['user'=>array_intersect_key($u,array_flip(PC_FIELDS))];
 foreach(PC_TABLES as $t=>$label){
  $rows=st_rows($db,"SELECT * FROM `$t` WHERE user_id=?".($lock?' FOR UPDATE':''),[$id]);
  foreach($rows as &$row)unset($row['id'],$row['user_id']);
  unset($row);
  $state[$t]=$rows;
 }
 return $state;
}
function pc_restore(mysqli $db,int $id,array $data):void{
 $saved=(int)($data['_captured']??0);unset($data['_captured']);
 $data+=['discipline_cycles'=>[],'discipline_bans'=>[]]+array_fill_keys(array_keys(GP_TABLES),[]);
 if($saved){
  $shift=time()-$saved;
  foreach($data['discipline_cycles'] as &$c){$c['opened']+=$shift;$c['expires']+=$shift;}unset($c);
  foreach($data['discipline_bans'] as &$b)if($b['status']==='active'){$b['started']+=$shift;$b['ends']+=$shift;}unset($b);
 }
 st_check(array_keys($data)===['user',...array_keys(PC_TABLES)],'La versión de esta copia ya no coincide.');
 foreach(PC_FIELDS as $f)pc_write($db,$id,$f,$data['user'][$f]);
 foreach(PC_TABLES as $t=>$label){
  pc_clear($db,$id,$t);
  $fields=array_column(st_rows($db,"SHOW COLUMNS FROM `$t`"),'Field');
  foreach($data[$t] as $r){
   st_check(!isset($r['user_id'])&&!isset($r['id'])&&!array_diff(array_keys($r),$fields));
   if($t==='campaign_onboarding')$r['generation']=(int)$r['generation']+1;
   $keys=implode('`,`',array_keys($r));
   ach_q($db,"INSERT INTO `$t` (user_id,`$keys`) VALUES (?".str_repeat(',?',count($r)).")",[$id,...array_values($r)]);
  }
 }
}
function pc_catalog(mysqli $db):array{
 // Read the existing production report without invoking its DDL inside a player transaction.
 $report=content_report($db,true);
 st_check(empty($report['stale'])&&!empty($report['books']),'Actualiza primero Contenido bíblico.');
 $live=[];$special=[];$planned=[];
 foreach($report['books'] as $book)foreach($book['levels'] as $l){
  if($l['valid']===10&&$l['live']===10&&!$l['errors'])$live[]=$l['global'];
  if($l['active'])$special[]=$l['global'];
  if($l['planned'])$planned[]=$l['global'];
 }
 return compact('live','special','planned');
}
function pc_defs(mysqli $db):array{return array_column(ach_definitions($db),null,'id');}
function pc_flag(mysqli $db,int $id,string $kind,string $key,?string $value):void{
 if($value===null)ach_q($db,'DELETE FROM player_admin_flags WHERE user_id=? AND kind=? AND item=?',[$id,$kind,$key]);
 else ach_q($db,'INSERT INTO player_admin_flags VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)',[$id,$kind,$key,$value]);
}
function pc_read(mysqli $db,int $id,int $actor,array $catalog):array{
 $u=pc_user($db,$id);unset($u['session_epoch']);
 $get=fn($sql)=>st_rows($db,$sql,[$id]);
 $u['rank']=realm_rank($u['points'],gp_config($db));
 $gcfg=gp_config($db);$u['pass']=gp_pass($u['xp'],$gcfg);
 $u['growth']=gp_summary($db,$id);
 $u['growth']['ledger']=$get("SELECT created_at,resource,source,delta,before_value,after_value,notice,actor FROM growth_log WHERE user_id=? ORDER BY id DESC LIMIT 100");
 $u['growth']['history']=$get("SELECT created_at,notice FROM growth_log WHERE user_id=? AND notice IS NOT NULL AND resource IN ('points','revision') ORDER BY id DESC LIMIT 100");
 $u['devices']=(int)st_one($db,'SELECT COUNT(*) n FROM device_sessions WHERE user_id=? AND expires_at>UTC_TIMESTAMP()',[$id])['n'];
 $u['position']=$u['is_test']?null:st_one($db,'SELECT COUNT(*)+1 n FROM users WHERE is_test=0 AND (points>? OR (points=? AND id<?))',[$u['points'],$u['points'],$id])['n'];
 $u['canEdit']=!$u['is_admin']||$actor===$id;
 $stats=json_decode(st_one($db,'SELECT stats FROM achievement_state WHERE user_id=?',[$id])['stats']??'{}',true);
 ach_campaign_metrics($db,$id,$stats);
 $books=array_map(fn($b)=>array_intersect_key($b,array_flip(['key','name','testament','start','group','group_name','art','completed','stars','state'])),$stats['_books']);
 unset($stats['_books']);
 foreach(['login','activity'] as $kind)foreach(ach_days(array_column(st_rows($db,'SELECT day FROM achievement_days WHERE user_id=? AND kind=? ORDER BY day',[$id,$kind]),'day')) as $k=>$v)$stats[$kind.'_'.$k]=$v;
 $stats['campaign_level']=$u['level'];$stats['xp_balance']=$u['xp'];$stats['points_balance']=$u['points'];$stats['wisdom_balance']=$u['sabiduria'];
 $stats['points_earned']=max($stats['points_earned']??0,(int)st_one($db,"SELECT SUM(GREATEST(valor,0)) n FROM recompensas_log WHERE user_id=? AND tipo='puntos_nivel'",[$id])['n']);
 $levels=array_column($get('SELECT level_id,stars,score,completed_at FROM user_level_progress WHERE user_id=?'),null,'level_id');
 $performance=st_one($db,"SELECT COUNT(*) runs,COALESCE(SUM(JSON_VALUE(payload,'$.correct_answers')),0) correct,
 COALESCE(SUM(JSON_VALUE(payload,'$.answered')-JSON_VALUE(payload,'$.correct_answers')),0) incorrect FROM level_result_receipts WHERE user_id=?",[$id]);
 $attempts=array_column($get("SELECT level_id,COUNT(*) n,SUM(assisted=0 AND status='finished') clean FROM story_runs WHERE user_id=? GROUP BY level_id"),null,'level_id');
 $flags=[];foreach($get('SELECT * FROM player_admin_flags WHERE user_id=?') as $f)$flags[$f['kind']][$f['item']]=$f['value'];
 $owned=array_column(character_collection($db,$id,false),null,'id');
 $sources=array_column($get('SELECT * FROM user_characters WHERE user_id=?'),'source','character_id');
 $cast=[];
 foreach(character_catalog() as $ch){
  $c=$owned[$ch['id']]??$ch;
  $cast[]=array_intersect_key($c,array_flip(['id','name','initial','published','owned','acquiredAt','rarity','state','requirement','progress','achievement_id']))+
    ['ready'=>character_ready($ch),'portrait'=>$ch['assets']['portrait']??null,'source'=>$sources[$ch['id']]??null];
 }
 $progress=array_column($get('SELECT * FROM user_reward_progress WHERE user_id=?'),null,'reward_id');
 $deliveries=array_column($get('SELECT reward_id,created_at FROM achievement_deliveries WHERE user_id=?'),'created_at','reward_id');
 $categories=array_column(st_rows($db,'SELECT id,name FROM achievement_categories'),'name','id');
 $defs=[];
 foreach(pc_defs($db) as $d){
  $p=$progress[$d['id']]??[];$items=isset($p['definition_snapshot'])?json_decode($p['definition_snapshot'],true):$d['rewards'];
  $defs[]=['id'=>(int)$d['id'],'name'=>$d['name'],'description'=>$d['description'],'category'=>$categories[$d['category_id']]??$d['category_id'],'key'=>$d['definition_key'],
   'rarity'=>$d['rarity'],'dependencies'=>$d['dependencies'],'asset'=>reward_display_art($d,$items),
   'rewards'=>$items,'active'=>(bool)$d['active'],'pending'=>ach_pending_rewards($items),'state'=>$p['status']??'blocked',
   'progress'=>round(100*ach_condition($d['conditions'],$stats)['ratio'],1),'rule'=>$d['conditions'],'condition'=>ach_requirement($d['conditions']),
   'earned'=>$p['unlocked_at']??null,'claimed'=>$p['claimed_at']??null,'delivered'=>isset($flags['reopen']['goal-'.$d['id']])?null:($deliveries[$d['id']]??null)];
 }
 $inventory=$get('SELECT kind,item_key,reward_id,created_at FROM achievement_inventory WHERE user_id=?');
 $items=st_settings($db)['items'];$bag=st_bag($db,$id);
 $stories=[];$reads=array_column($get('SELECT * FROM story_readings WHERE user_id=?'),null,'story_id');
 foreach(st_rows($db,'SELECT * FROM story_editions ORDER BY level_id') as $row){
  $r=$reads[$row['id']]??[];$s=json_decode($r['snapshot']??$row['script'],true);
  $answers=[];foreach(json_decode($r['answers']??'[]',true) as $i=>$choice)$answers[]=$s['steps'][$i]['options'][$choice]??$choice;
  $stories[]=['id'=>$row['id'],'name'=>$s['title'],'level'=>$s['level'],'trigger'=>$s['trigger'],'reward'=>$s['reward'],'published'=>$row['state']==='published',
    'available'=>st_eligible($db,$u,$s),'outcome'=>$r['outcome']??null,'prize'=>$r['prize']??null,'answers'=>$answers,'date'=>$r['completed_at']??null];
 }
 $cues=['opening'=>'Antiguo Testamento','crossing'=>'Nuevo Testamento'];
 foreach(campaign_guides() as $key=>$g)$cues[$key]=$g['name'];
 foreach(st_tips() as $key=>$text)$cues['stories_'.$key]=['meeting'=>'Primer encuentro','found'=>'Primera ayuda obtenida','bag'=>'Cómo usar la bolsa'][$key]??$text;
 foreach(tour_definitions() as $k=>$t)$cues[$k]=$t['name'];
 $narrator=campaign_guide_id($db,$id,$u['sexo']??'');
 $states=campaign_states($db,$id);$guide=st_one($db,'SELECT guide FROM campaign_guide_preferences WHERE user_id=?',[$id])['guide']??'auto';
 $history=st_rows($db,'SELECT l.operation_id,l.created_at,l.reason,l.action,l.outcome,l.state_hash IS NOT NULL reversible,a.username FROM player_admin_log l LEFT JOIN users a ON a.id=l.actor_id WHERE l.user_id=? ORDER BY l.id DESC LIMIT 100',[$id]);
 $saves=st_rows($db,"SELECT id,kind,name,created_at FROM player_admin_saves WHERE actor_id=? AND (user_id=? OR kind='preset') ORDER BY id DESC",[$actor,$id]);
 $social=st_rows($db,"SELECT f.status,u.username,u.player_id FROM friends f JOIN users u ON u.id=IF(f.requester_id=?,f.receiver_id,f.requester_id) WHERE f.receiver_id=? OR f.requester_id=?",[$id,$id,$id]);
 $clans=$get('SELECT g.id,g.name,g.is_active,m.role,m.joined_at FROM group_members m JOIN groups g ON g.id=m.group_id WHERE m.user_id=?');
 $rooms=$get('SELECT s.room_code,s.status,s.created_at,p.score FROM game_session_players p JOIN game_sessions s ON s.id=p.session_id WHERE p.user_id=? ORDER BY s.id DESC LIMIT 50');
 $daily=daily_reward_snapshot($db,$id);
 $bonus=st_one($db,'SELECT COUNT(*) total, MAX(week_start) last_week FROM daily_rewards WHERE user_id=? AND bonus_claimed=1',[$id]);
 $daily['bonus_count']=(int)$bonus['total'];
 $daily['last_bonus_week']=$bonus['last_week'];
 $daily['days']=array_map(fn($key)=>(bool)$daily['week_data'][$key],daily_reward_days());
 return compact('u','books','stats','levels','performance','attempts','cast','defs','inventory','items','bag','stories','cues','states','guide','narrator','history','saves','social','clans','rooms','daily','flags')+$catalog+[
 'snapshot'=>array_values(PC_TABLES),'ledger'=>$get("SELECT item,delta,source,IF(source='campaign','Partida',origin) origin,reason,created_at FROM story_ledger WHERE user_id=? ORDER BY id DESC LIMIT 100"),
 'money'=>$get('SELECT tipo,valor,detalle,fecha FROM recompensas_log WHERE user_id=? ORDER BY id DESC LIMIT 100'),
 'answers'=>$get("SELECT COALESCE(discipline,'Sin clasificar') discipline, COUNT(*) total,SUM(correct) correct FROM achievement_answers WHERE user_id=? GROUP BY discipline"),
 'wins'=>st_one($db,'SELECT current_streak,best_streak FROM user_win_streaks WHERE user_id=?',[$id])];
}

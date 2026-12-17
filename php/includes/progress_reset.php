<?php
require_once __DIR__.'/achievements.php';
/** Explicit admin test reset. Definitions, identity, authentication and community are preserved. */
function reset_progress_tables():array{return [...array_keys(GP_TABLES),'discipline_cycles','discipline_bans','event_claims','player_admin_flags','story_readings','story_runs','story_bag','story_ledger','achievement_answers','achievement_days','achievement_deliveries','achievement_events','achievement_first_levels','achievement_inventory','achievement_showcase','achievement_state','user_reward_progress','user_rewards','user_characters','user_level_progress','level_result_receipts','user_win_streaks','user_progress','daily_logins','daily_rewards','recompensas_log','abandonment_history','abandonment_tracking','game_session_players','game_sessions'];}
function reset_progress_summary(mysqli $c):array{$tables=[];foreach(reset_progress_tables() as $t)$tables[$t]=(int)$c->query("SELECT COUNT(*) n FROM `$t`")->fetch_assoc()['n'];$u=$c->query('SELECT COUNT(*) accounts,COALESCE(SUM(xp),0) xp,COALESCE(SUM(points),0) points,COALESCE(SUM(sabiduria),0) wisdom FROM users')->fetch_assoc();return ['users'=>array_map('intval',$u),'tables'=>$tables,'latest'=>$c->query('SELECT affected_users,generation,created_at FROM admin_progress_resets ORDER BY created_at DESC LIMIT 1')->fetch_assoc()];}
function reset_progress_backup(mysqli $c,string $request):array{
 $dir=dirname(__DIR__,4).'/backups/camino-al-reino';if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('No se pudo preparar el respaldo; no se borró ningún dato.');
 $path=$dir.'/progress-'.gmdate('Ymd-His').'-'.$request.'.jsonl.gz';$handle=gzopen($path.'.tmp','wb6');if(!$handle)throw new RuntimeException('No se pudo crear el respaldo; no se borró ningún dato.');
 try{$write=function($row)use($handle){$s=json_encode($row,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n";if(gzwrite($handle,$s)!==strlen($s))throw new RuntimeException('El respaldo no se pudo completar.');};$write(['format'=>'camino-progress-backup-v1','database'=>$c->query('SELECT DATABASE() db')->fetch_assoc()['db'],'created_utc'=>gmdate('c'),'request_id'=>$request]);
  foreach($c->query('SELECT id,level,xp,points,sabiduria,avatar,title FROM users') as $row)$write(['table'=>'users','row'=>$row]);
  foreach(reset_progress_tables() as $table)foreach($c->query("SELECT * FROM `$table`") as $row)$write(['table'=>$table,'row'=>$row]);
 }finally{gzclose($handle);}if(!rename($path.'.tmp',$path))throw new RuntimeException('No se pudo finalizar el respaldo.');return ['path'=>$path,'sha256'=>hash_file('sha256',$path)];
}
function reset_all_progress(mysqli $c,int $actor,string $request,int $expectedUsers):array{
 if(!preg_match('/^[a-f0-9]{64}$/D',$request))throw new InvalidArgumentException('Solicitud no válida.');
 $db=$c->query('SELECT DATABASE() db')->fetch_assoc()['db'];$lock='camino-reset-'.substr(hash('sha256',$db),0,35);if((int)ach_q($c,'SELECT GET_LOCK(?,10) locked',[$lock])->get_result()->fetch_assoc()['locked']!==1)throw new RuntimeException('Ya hay un reinicio en curso. Espera un momento.');
 try{$c->begin_transaction();$users=$c->query('SELECT id,is_admin FROM users ORDER BY id FOR UPDATE')->fetch_all(MYSQLI_ASSOC);$admin=false;foreach($users as $u)if((int)$u['id']===$actor&&(int)$u['is_admin']===1)$admin=true;if(!$admin)throw new RuntimeException('Tu cuenta ya no tiene permisos de administrador.');
  $prior=ach_q($c,'SELECT summary FROM admin_progress_resets WHERE request_id=?',[$request])->get_result()->fetch_assoc();if($prior){$c->commit();return json_decode($prior['summary'],true);}
  if(count($users)!==$expectedUsers)throw new RuntimeException('Cambió la cantidad de cuentas. Actualiza el resumen antes de confirmar.');
  $before=reset_progress_summary($c);$backup=reset_progress_backup($c,$request);
  foreach(reset_progress_tables() as $table)$c->query("DELETE FROM `$table`");
  $initial=array_values(array_filter(character_catalog(),fn($ch)=>!empty($ch['initial'])&&!empty($ch['published'])));if(!$initial)throw new RuntimeException('Falta un personaje inicial válido.');$first=$initial[0]['id'];$second=$initial[1]['id']??$first;
  ach_q($c,"UPDATE users SET level=1,xp=0,points=0,sabiduria=0,title=NULL,avatar=IF(sexo='femenino',?,?)",[$second,$first]);
  $c->query('UPDATE achievement_meta SET reset_generation=reset_generation+1,version=version+1 WHERE id=1');$generation=(int)$c->query('SELECT reset_generation FROM achievement_meta WHERE id=1')->fetch_assoc()['reset_generation'];
  $result=['success'=>true,'accounts'=>count($users),'generation'=>$generation,'backup'=>$backup['path'],'backup_sha256'=>$backup['sha256'],'message'=>'Todas las cuentas comienzan en el nivel 1, con sus premios y estadísticas reiniciados.'];
  ach_q($c,'INSERT INTO admin_progress_resets(request_id,actor_id,generation,affected_users,backup_path,backup_sha256,summary) VALUES(?,?,?,?,?,?,?)',[$request,$actor,$generation,count($users),$backup['path'],$backup['sha256'],json_encode($result)]);
  ach_q($c,'INSERT INTO achievement_audit(actor_id,action,target,before_json,after_json) VALUES(?,?,?,?,?)',[$actor,'global-progress-reset','all-accounts',json_encode($before),json_encode($result)]);$c->commit();return $result;
 }catch(Throwable $e){$c->rollback();throw $e;}finally{ach_q($c,'SELECT RELEASE_LOCK(?)',[$lock]);}
}

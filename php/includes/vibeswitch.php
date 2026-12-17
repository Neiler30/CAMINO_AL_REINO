<?php
/** Manual estimates only. No external API, authentication material or account switching. */
function vibe_q(mysqli $c,string $sql,array $values=[]):mysqli_stmt{$s=$c->prepare($sql);$s->execute($values);return $s;}
function vibe_lock(mysqli $c,int $admin):array{
 // Lock the existing owner first: INSERT IGNORE then lock-upgrade can deadlock on parallel tabs.
 $u=vibe_q($c,'SELECT is_admin FROM users WHERE id=? FOR UPDATE',[$admin])->get_result()->fetch_assoc();if(!$u||(int)$u['is_admin']!==1)throw new RuntimeException('Tu cuenta ya no tiene permisos de administrador.');
 vibe_q($c,'INSERT IGNORE INTO vibeswitch_settings(admin_id) VALUES(?)',[$admin]);$settings=vibe_q($c,'SELECT * FROM vibeswitch_settings WHERE admin_id=? FOR UPDATE',[$admin])->get_result()->fetch_assoc();
 foreach(['#5979dd','#9b6bd6','#d99436','#398f8a'] as $i=>$color)vibe_q($c,'INSERT IGNORE INTO vibeswitch_accounts(admin_id,slot,name,color,duration_seconds) VALUES(?,?,?,?,?)',[$admin,$i+1,'Cuenta '.($i+1),$color,$settings['default_seconds']]);return $settings;
}
function vibe_event(mysqli $c,int $admin,?int $slot,string $kind,array $detail=[],?int $time=null):void{vibe_q($c,'INSERT INTO vibeswitch_events(admin_id,slot,kind,occurred_at,detail) VALUES(?,?,?,?,?)',[$admin,$slot,$kind,$time??time(),json_encode($detail,JSON_UNESCAPED_UNICODE)]);vibe_q($c,'UPDATE vibeswitch_settings SET revision=revision+1 WHERE admin_id=?',[$admin]);}
function vibe_expire(mysqli $c,int $admin,int $now):void{
 foreach(vibe_q($c,"SELECT slot,name,reset_at FROM vibeswitch_accounts WHERE admin_id=? AND state='exhausted' AND reset_at<=?",[$admin,$now])->get_result() as $a){vibe_q($c,"UPDATE vibeswitch_accounts SET state='available' WHERE admin_id=? AND slot=?",[$admin,$a['slot']]);vibe_event($c,$admin,(int)$a['slot'],'ready',['name'=>$a['name'],'estimated'=>true],(int)$a['reset_at']);}
}
function vibe_data(mysqli $c,int $admin,int $offset=0,bool $history=false):array{
 $settings=vibe_q($c,'SELECT default_seconds,notify_enabled,sound_enabled,browser_enabled,revision FROM vibeswitch_settings WHERE admin_id=?',[$admin])->get_result()->fetch_assoc();foreach($settings as &$v)$v=(int)$v;
 $accounts=vibe_q($c,'SELECT slot,name,email,color,state,exhausted_at,reset_at,duration_seconds FROM vibeswitch_accounts WHERE admin_id=? ORDER BY slot',[$admin])->get_result()->fetch_all(MYSQLI_ASSOC);foreach($accounts as &$a){$a['slot']=(int)$a['slot'];$a['duration_seconds']=(int)$a['duration_seconds'];foreach(['exhausted_at','reset_at'] as $key)$a[$key]=$a[$key]===null?null:(int)$a[$key];}
 $out=['accounts'=>$accounts,'settings'=>$settings,'server_now'=>time()];if($history){$offset=max(0,min(100000,$offset));$events=vibe_q($c,'SELECT id,slot,kind,occurred_at,detail FROM vibeswitch_events WHERE admin_id=? ORDER BY id DESC LIMIT 51 OFFSET ?',[$admin,$offset])->get_result()->fetch_all(MYSQLI_ASSOC);$out['more']=count($events)>50;$out['history']=array_slice($events,0,50);foreach($out['history'] as &$e){$e['id']=(int)$e['id'];$e['slot']=$e['slot']===null?null:(int)$e['slot'];$e['occurred_at']=(int)$e['occurred_at'];$e['detail']=json_decode($e['detail']??'{}',true);}
  $out['exhaustions']=vibe_q($c,"SELECT slot,occurred_at FROM vibeswitch_events WHERE admin_id=? AND kind='exhausted' AND occurred_at>=? ORDER BY occurred_at DESC",[$admin,time()-9*86400])->get_result()->fetch_all(MYSQLI_ASSOC);
  $out['totals']=vibe_q($c,"SELECT slot,COUNT(*) total FROM vibeswitch_events WHERE admin_id=? AND kind='exhausted' GROUP BY slot ORDER BY total DESC,slot",[$admin])->get_result()->fetch_all(MYSQLI_ASSOC);
 }return $out;
}
function vibe_dispatch(mysqli $c,int $admin,array $d):array{
 $action=$d['action']??'';$slot=(int)($d['slot']??0);$now=time();$c->begin_transaction();try{$s=vibe_lock($c,$admin);vibe_expire($c,$admin,$now);
 if(in_array($action,['use','exhaust','reset','edit','time'])){if($slot<1||$slot>4)throw new InvalidArgumentException('Selecciona una de tus cuatro cuentas.');$a=vibe_q($c,'SELECT * FROM vibeswitch_accounts WHERE admin_id=? AND slot=?',[$admin,$slot])->get_result()->fetch_assoc();}
 if($action==='use'){
  if($a['state']==='exhausted')throw new InvalidArgumentException('Esta cuenta aún está en espera. Restablécela manualmente si ya tiene disponibilidad.');
  if($a['state']!=='using'){vibe_q($c,"UPDATE vibeswitch_accounts SET state='available' WHERE admin_id=? AND state='using'",[$admin]);vibe_q($c,"UPDATE vibeswitch_accounts SET state='using' WHERE admin_id=? AND slot=?",[$admin,$slot]);vibe_event($c,$admin,$slot,'using',['name'=>$a['name']]);}
 }elseif($action==='exhaust'){
  if($a['state']!=='exhausted'){vibe_q($c,"UPDATE vibeswitch_accounts SET state='exhausted',exhausted_at=?,reset_at=?,duration_seconds=? WHERE admin_id=? AND slot=?",[$now,$now+(int)$s['default_seconds'],$s['default_seconds'],$admin,$slot]);vibe_event($c,$admin,$slot,'exhausted',['name'=>$a['name'],'reset_at'=>$now+(int)$s['default_seconds']]);}
 }elseif($action==='reset'){
  if(($d['confirmed']??false)!==true)throw new InvalidArgumentException('Confirma el restablecimiento.');if($a['state']!=='available'||$a['reset_at']!==null){vibe_q($c,"UPDATE vibeswitch_accounts SET state='available',reset_at=NULL,exhausted_at=NULL WHERE admin_id=? AND slot=?",[$admin,$slot]);vibe_event($c,$admin,$slot,'reset',['name'=>$a['name']]);}
 }elseif($action==='edit'){
  $name=trim((string)($d['name']??''));$email=trim((string)($d['email']??''));$color=(string)($d['color']??'');if(mb_strlen($name)<1||mb_strlen($name)>80||preg_match('/[\x00-\x1f]/u',$name))throw new InvalidArgumentException('Escribe un nombre de hasta 80 caracteres.');if(strlen($email)>254||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL)))throw new InvalidArgumentException('Revisa el correo o déjalo vacío.');if(!preg_match('/^#[0-9a-f]{6}$/iD',$color))throw new InvalidArgumentException('Color inválido.');vibe_q($c,'UPDATE vibeswitch_accounts SET name=?,email=?,color=? WHERE admin_id=? AND slot=?',[$name,$email,$color,$admin,$slot]);vibe_event($c,$admin,$slot,'edited',['name'=>$name]);
 }elseif($action==='time'){
  $reset=$d['reset_at']??null;if(!is_int($reset)||$reset<$now-60||$reset>$now+604800)throw new InvalidArgumentException('Elige una hora entre ahora y los próximos siete días.');$start=$a['state']==='exhausted'?(int)$a['exhausted_at']:$now;$duration=max(1,$reset-$start);vibe_q($c,"UPDATE vibeswitch_accounts SET state=?,exhausted_at=?,reset_at=?,duration_seconds=? WHERE admin_id=? AND slot=?",[$reset<=$now?'available':'exhausted',$start,$reset,$duration,$admin,$slot]);vibe_event($c,$admin,$slot,'time-edited',['name'=>$a['name'],'reset_at'=>$reset]);if($reset<=$now)vibe_event($c,$admin,$slot,'ready',['name'=>$a['name'],'estimated'=>true]);
 }elseif($action==='settings'){
  $seconds=$d['default_seconds']??null;if(!is_int($seconds)||$seconds<60||$seconds>604800)throw new InvalidArgumentException('La duración debe estar entre un minuto y siete días.');foreach(['notify_enabled','sound_enabled','browser_enabled'] as $k)if(!is_bool($d[$k]??null))throw new InvalidArgumentException('Preferencia inválida.');vibe_q($c,'UPDATE vibeswitch_settings SET default_seconds=?,notify_enabled=?,sound_enabled=?,browser_enabled=?,revision=revision+1 WHERE admin_id=?',[$seconds,(int)$d['notify_enabled'],(int)$d['sound_enabled'],(int)$d['browser_enabled'],$admin]);
 }elseif($action==='clear-history'){
  if(($d['confirmed']??false)!==true)throw new InvalidArgumentException('Confirma que deseas limpiar el historial.');vibe_q($c,'DELETE FROM vibeswitch_events WHERE admin_id=?',[$admin]);vibe_q($c,'UPDATE vibeswitch_settings SET revision=revision+1 WHERE admin_id=?',[$admin]);
 }elseif($action==='notifications'){
  // Owner lock makes delivery exclusive across tabs, windows and devices.
  $events=vibe_q($c,"SELECT id,slot,detail,occurred_at FROM vibeswitch_events WHERE admin_id=? AND kind='ready' AND notified_at IS NULL ORDER BY id",[$admin])->get_result()->fetch_all(MYSQLI_ASSOC);vibe_q($c,"UPDATE vibeswitch_events SET notified_at=? WHERE admin_id=? AND kind='ready' AND notified_at IS NULL",[$now,$admin]);$send=[];if($s['notify_enabled'])foreach($events as $e)if((int)$e['occurred_at']>=$now-86400)$send[]=['id'=>(int)$e['id'],'slot'=>(int)$e['slot'],'name'=>json_decode($e['detail'],true)['name']??'Cuenta'];$c->commit();return ['notifications'=>$send];
 }else throw new InvalidArgumentException('Acción no permitida.');
 $out=vibe_data($c,$admin,0,!empty($d['history']));$c->commit();return $out;
 }catch(Throwable $e){$c->rollback();throw $e;}
}

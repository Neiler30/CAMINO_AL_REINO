<?php
declare(strict_types=1);
require_once __DIR__.'/ranks.php';
require_once __DIR__.'/achievements.php';

function gp_rows(mysqli $db,string $sql,array $args=[]):array{
 return ach_q($db,$sql,$args)->get_result()->fetch_all(MYSQLI_ASSOC);
}
// A receipt stays immutable. Only an audited reversal grants one restoration.
function gp_is_reopened(mysqli $db,int $id,string $key):bool{
 return (bool)ach_q($db,"SELECT 1 FROM player_admin_flags WHERE user_id=? AND kind='reopen' AND item=?",[$id,$key])->get_result()->num_rows;
}
function gp_consume_reopen(mysqli $db,int $id,string $key):bool{
 if(!$db->query('SELECT @@in_transaction')->fetch_row()[0])throw new LogicException('Se requiere transacción.');
 return ach_q($db,"DELETE FROM player_admin_flags WHERE user_id=? AND kind='reopen' AND item=?",[$id,$key])->affected_rows===1;
}
function gp_mark(mysqli $db,int $id,string $code,string $label,int $min,array $gift,string $source):bool{
 return ach_q($db,'INSERT IGNORE INTO growth_marks(user_id,code,label,threshold_value,gift,origin) VALUES(?,?,?,?,?,?)',[$id,$code,$label,$min,json_encode($gift,JSON_THROW_ON_ERROR),$source])->affected_rows===1;
}
function gp_unlock(mysqli $db,int $id,array $cfg,int $points,string $source,bool $reward=true):array{
 $new=[];
 foreach(realm_ranks($cfg) as $r){
  if($points<$r['min'])break;
  if(gp_mark($db,$id,'rank-'.$r['key'],$r['name'],$r['min'],$reward?$r['gift']:[],$source)&&$r['min']>0)$new[]=$r['name'];
 }
 return $new;
}
function gp_record(mysqli $db,int $uid,string $resource,int $delta,int $after,string $source,string $ref,?int $actor,string $op,?array $notice=null):void{
 $version=gp_config($db)['revision'];
 static $hash=[];
 $key=spl_object_id($db);
 $rules=$hash[$key]??=hash('sha256',json_encode(economy_read($db)));
 ach_q($db,'INSERT INTO growth_log(user_id,resource,delta,before_value,after_value,source,reference_id,actor,operation,revision,rules_hash,notice) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',
 [$uid,$resource,$delta,$after-$delta,$after,$source,mb_substr($ref,0,128),$actor,$op,$version,$rules,$notice?json_encode($notice,JSON_THROW_ON_ERROR):null]);
}
function gp_change(mysqli $db,int $uid,string $field,int $amount,string $source,string $ref,?int $actor=null,?string $op=null):void{
 if(!$amount)return;
 if(!in_array($field,['points','xp','sabiduria'],true)||!$db->query('SELECT @@in_transaction')->fetch_row()[0])throw new LogicException('Movimiento fuera de transacción.');
 $row=gp_rows($db,"SELECT $field FROM users WHERE id=? FOR UPDATE",[$uid])[0]??null;
 if(!$row)throw new DomainException('Cuenta no disponible.');
 $before=(int)$row[$field];$after=$before+$amount;
 if(($after<0&&$field!=='points')||abs($after)>2147483647||($field==='xp'&&$amount<0&&!$actor))throw new DomainException('Saldo fuera del límite.');
 $cfg=gp_config($db);$notice=null;
 ach_q($db,"UPDATE users SET $field=? WHERE id=?",[$after,$uid]);
 if($field==='points'&&$source!=='revoke_claim'){
  $a=realm_rank($before,$cfg);$b=realm_rank($after,$cfg);
  if($a['key']!==$b['key']){
   $new=gp_unlock($db,$uid,$cfg,$after,$source);
   $kind=$after<0?'debt':($before<0?'return':($amount>0?'up':'down'));
   $title=match($kind){'debt'=>'Deudor · Recupera '.(-$after).' puntos para salir.','return'=>'¡Saliste de Deudor! · '.$b['name'],'down'=>'Tu rango ahora es '.$b['name'],'up'=>'¡Has ascendido a '.$b['name'].'!'};
   $notice=['kind'=>$kind,'from'=>$a['name'],'to'=>$b['name'],'old'=>$a['asset'],'image'=>$b['asset'],'title'=>$title,'value'=>$after,'new'=>$new,'animate'=>$b['animate']&&$new,'sound'=>$b['sound'],'notify'=>$b['notify']];
  }
 }
 if($notice&&$notice['notify'])ach_q($db,"INSERT INTO notifications(user_id,type,message) VALUES(?,'progression',?)",[$uid,$notice['title']]);
 gp_record($db,$uid,$field,$amount,$after,$source,$ref,$actor,$op??bin2hex(random_bytes(16)),$notice);
 ach_q($db,'UPDATE achievement_state SET last_evaluated=NULL WHERE user_id=?',[$uid]);
}
function gp_summary(mysqli $db,int $id):array{
 $base=gp_rows($db,'SELECT * FROM growth_base WHERE user_id=?',[$id])[0]??[];
 $out=['earned'=>(int)($base['earned']??0),'record'=>(int)($base['points']??0),'knowledge'=>(int)($base['knowledge']??0),'spent'=>0,'sources'=>[],'best'=>null,'marks'=>[],'trades'=>0];
 $max=-1;
 foreach(gp_rows($db,'SELECT * FROM growth_marks WHERE user_id=? ORDER BY threshold_value',[$id]) as $r){
  if(!preg_match('/^rank-/',$r['code']))continue;
  $r['gift']=json_decode($r['gift'],true);
  $out['marks'][$r['code']]=$r;
  if(str_starts_with($r['code'],'rank-')&&$r['threshold_value']>$max){$max=$r['threshold_value'];$out['best']=$r['label'];}
 }
 foreach(gp_rows($db,"SELECT source,resource,SUM(GREATEST(delta,0)) plus_total,SUM(LEAST(delta,0)) minus_total,MAX(after_value) peak,COUNT(*) n FROM growth_log WHERE user_id=? AND resource IN ('points','sabiduria') GROUP BY source,resource",[$id]) as $r){
  $src=$r['source'];$n=(int)$r['plus_total'];
  if($r['resource']==='points'){
   if(!in_array($src,['refund','undo','reclaim']))$out['earned']+=$n;
   $out['record']=max($out['record'],(int)$r['peak']);
  }else{
   if($n&&!in_array($src,['undo','reclaim'],true)){$out['sources'][$src]=$n;$out['knowledge']+=$n;}
   if(in_array($src,['trade','forge']))$out['spent']-=$r['minus_total'];
   if($src==='trade')$out['trades']+=(int)$r['n'];
  }
 }
 return $out;
}
function gp_metrics(mysqli $db,int $uid,array &$s):void{
 $data=gp_summary($db,$uid);
 unset($s['experience_level']);
 $s['points_earned']=max($s['points_earned']??0,$data['earned']);
 $s['wisdom_earned']=max($s['wisdom_earned']??0,$data['knowledge']);
 $s['trades']=$data['trades'];
 $s['aid_types']=(int)gp_rows($db,"SELECT COUNT(DISTINCT item) n FROM story_ledger WHERE user_id=? AND delta>0 AND item IN ('half','hint','heart','shield')",[$uid])[0]['n'];
 foreach($data['marks'] as $code=>$m)if(str_starts_with($code,'rank-'))$s[str_replace('-','_',$code)]=1;
}

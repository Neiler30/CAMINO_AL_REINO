<?php
declare(strict_types=1);
require_once __DIR__.'/economy_center.php';
require_once __DIR__.'/vault_catalog.php';
function gp_int($n,int $min=0,int $max=1000000):int{
 st_check(is_int($n)&&$n>=$min&&$n<=$max,"Se espera un entero de $min a $max.");return $n;
}
function gp_text($s,int $length=60,bool $empty=false):string{
 st_check(is_string($s)&&($empty||trim($s)!=='')&&mb_strlen($s)<=$length&&!preg_match('/[<>\x00-\x1f]/u',$s),'Texto vacío, demasiado largo o con caracteres no permitidos.');return trim($s);
}
function gp_gift($v,bool $shop=false):array{
 st_check(is_array($v)&&(!$shop||$v),'Selecciona al menos una ayuda.');
 foreach($v as $key=>$n){
  if(in_array($key,GP_ITEMS,true))gp_int($n,1,100);
  elseif(!$shop&&in_array($key,['points','sabiduria'],true))gp_int($n,1);
  elseif(!$shop&&in_array($key,['badge','trophy','title'],true))gp_text($n);
  else throw new DomainException('Recurso no publicado.');
 }
 return $v;
}
function gp_validate(array $input):array{
 $defaults=gp_defaults();$assets=array_column($defaults['ranks'],'asset');
 $cfg=array_intersect_key($input,$defaults);
 gp_int($cfg['storage']);
 st_check(is_array($cfg['pass'])&&array_is_list($cfg['pass'])&&count($cfg['pass'])>=1&&count($cfg['pass'])<=100,'Añade entre una y cien metas de XP.');
 st_check(is_array($cfg['passGifts'])&&array_is_list($cfg['passGifts'])&&count($cfg['passGifts'])===count($cfg['pass']),'Revisa los premios del pase.');
 foreach($cfg['passGifts'] as $i=>$g){
  st_check(is_array($g)&&in_array($g['item']??null,[...GP_ITEMS,'sabiduria'],true),'Premio del pase no válido.');
  $cfg['passGifts'][$i]=['item'=>$g['item'],'qty'=>gp_int($g['qty']??null,1,100)];
 }
 $last=0;foreach($cfg['pass'] as $n)$last=gp_int($n,$last+1,2147483647);
 foreach(['ranks','products'] as $group){
  $rows=$cfg[$group];st_check(is_array($rows)&&array_is_list($rows)&&($group==='products'||$rows));
  $keys=[];$last=-1;$names=['deudor'];
  foreach($rows as $i=>$row){
   $k=$row['key'];st_check(is_string($k)&&preg_match('/^[a-z][a-z0-9_]{0,31}$/D',$k)&&!in_array($k,$keys,true)&&$k!=='debt','Identificador repetido o incorrecto.');$keys[]=$k;
   st_check(is_bool($row['enabled']));
   if($group==='ranks'){
    $name=mb_strtolower(gp_text($row['name'],32));st_check(!in_array($name,$names,true),'Nombre de rango duplicado.');$names[]=$name;
    $min=gp_int($row['min'],0,2147483647);
    st_check($min>$last&&($i||($k==='bronze'&&$min===0&&$row['enabled'])),'Empieza en 0 y ordena los puntos de menor a mayor sin repetir.');$last=$min;
    st_check(in_array($row['asset'],$assets,true)&&preg_match('/^#[a-fA-F0-9]{6}$/D',$row['color']));
    foreach(['animate','notify','sound'] as $flag)st_check(is_bool($row[$flag]));
    gp_gift($row['gift']);
   }else{
    gp_text($row['name'],55,true);gp_text($row['description'],220,true);
    gp_int($row['price'],1);gp_int($row['minXp'],0,2147483647);gp_int($row['limit']);
    gp_gift($row['items'],true);st_check(in_array($row['icon'],GP_ITEMS,true));
    foreach(['start','end'] as $field){$d=$row[$field];st_check($d===''||($d===date('Y-m-d',strtotime($d)?:0)));}
    st_check(!$row['start']||!$row['end']||$row['start']<=$row['end'],'Revisa las fechas del tesoro.');
   }
  }
 }
 return $cfg;
}
function gp_simulate(array $cfg,array $v,int $levels,string $type,int $loss,array $discipline):array{
 gp_int($levels,1,1980);gp_int($loss,0,1000);
 [$half,$correct,$aids]=match($type){'beginner'=>[3,.35,.65],'regular'=>[4,.65,.35],'expert'=>[5,.9,.1],'perfect'=>[6,1,0],default=>throw new DomainException('Perfil desconocido.')};
 $special=0;foreach(range(1,66) as $book)foreach(content_plan($book) as $n=>$slots)if(($book-1)*30+$n<=$levels)$special+=$slots;
 $book=intdiv($levels,30);$perfect=$half===6;
 $unit=economy_payout($v,$half/2,null);
 $points=$levels*$unit['points'];$xp=$levels*$unit['xp'];
 $sab=$levels*$unit['sabiduria']+round($special*$correct)*$v['sab_desafio']+$book*$v['sab_libro'];
 if($perfect)$sab+=$book*$v['sab_oro']+intdiv($levels,5)*$v['bonus_racha_activo']*$v['sabiduria_bonus_racha'];
 $penalty=0;$index=0;
 if($discipline['enabled'])for($n=0;$n<$loss;$n++){
  $stage=$discipline['stages'][$index++];$penalty+=$stage['cost'];if($stage['minutes'])$index=0;
 }
 $target=gp_pass($xp,$cfg)['last'];$gifts=[];$balance=$points-$penalty;
 foreach(realm_ranks($cfg) as $r)if($r['min']<=$balance&&$r['gift']){
  $gifts[]=$r['name'];$sab+=$r['gift']['sabiduria']??0;$balance+=$r['gift']['points']??0;
 }
 foreach($cfg['pass'] as $i=>$threshold)if($threshold<=$xp){
  $g=$cfg['passGifts'][$i];$gifts[]="$threshold XP";
  if($g['item']==='sabiduria')$sab+=$g['qty'];
 }
 $rank=realm_rank($balance,$cfg)['name'];$uses=(int)round($aids*$levels);
 $options=[];foreach($cfg['products'] as $p)if($p['enabled']&&$p['minXp']<=$xp)$options[$p['key']]=min($p['limit']?:PHP_INT_MAX,intdiv((int)$sab,$p['price']));
 return compact('points','balance','rank','penalty','target','xp','sab','gifts','options','special','uses');
}

function gp_report(mysqli $db,array $in):array{
 $cfg=gp_config($db);$test=(int)!empty($in['test']);$source=(string)($in['source']??'');$mode=$in['mode']??'';
 $where='u.is_test=?';$args=[$test];
 $ranks=$levels=[];$sum=0;
 foreach(st_rows($db,'SELECT points,xp FROM users u WHERE '.$where,$args) as $u){
  $k=realm_rank($u['points'],$cfg)['name'];$ranks[$k]=($ranks[$k]??0)+1;
  $n=gp_pass($u['xp'],$cfg)['last'];$levels[$n]=($levels[$n]??0)+1;$sum+=$u['xp'];
 }
 $avg=round($sum/max(1,array_sum($levels)),1);
 $wallet=st_one($db,'SELECT SUM(u.points) points,SUM(u.xp) xp,SUM(u.sabiduria) wisdom,SUM(u.points<0) debt,SUM(b.earned) historical FROM users u LEFT JOIN growth_base b ON b.user_id=u.id WHERE '.$where,$args);
 $wallet['historical']+=(int)st_one($db,"SELECT SUM(delta) n FROM growth_log l JOIN users u ON u.id=l.user_id WHERE l.resource='points' AND delta>0 AND source NOT IN ('refund','undo') AND $where",$args)['n'];
 $wallet['deliveries']=st_one($db,"SELECT COUNT(*) n FROM growth_marks m JOIN users u ON u.id=m.user_id WHERE m.claimed IS NOT NULL AND $where",$args)['n'];
 $from=' FROM growth_log l JOIN users u ON u.id=l.user_id WHERE ';
 $sources=array_column(st_rows($db,'SELECT DISTINCT source'.$from.$where,$args),'source');
 if($source){$where.=' AND source=?';$args[]=$source;}
 if($mode==='campaign')$where.=" AND source IN ('campaign','challenge','perfect','streak','book','medallion','penalty','encounter')";
 if($mode==='room')$where.=" AND source='room'";
 foreach(['start'=>'>=','end'=>'<='] as $k=>$op)if(!empty($in[$k])){$where.=" AND DATE(l.created_at)$op?";$args[]=$in[$k];}
 $from.=$where;
 $stats=st_rows($db,'SELECT resource,source,SUM(GREATEST(delta,0)) credit,SUM(GREATEST(-delta,0)) debit,COUNT(*) n'.$from.' GROUP BY resource,source ORDER BY resource,source',$args);
 $trend=st_rows($db,'SELECT DATE(l.created_at) day,COUNT(*) n'.$from.' GROUP BY day ORDER BY day DESC LIMIT 30',$args);
 $offset=gp_int($in['page']??0,0,100000)*40;
 $log=st_rows($db,"SELECT l.*,u.username,u.player_id".$from." ORDER BY l.id DESC LIMIT $offset,41",$args);
 $history=st_rows($db,'SELECT id,actor,reason,policy,created_at FROM growth_versions ORDER BY id DESC LIMIT 100');
 $vault=wt_rules($db);$passLooks=[];
 foreach(look_pass_slots($vault) as $slot=>$id)$passLooks[$slot]=array_intersect_key($vault['items'][$id],array_flip(['name','asset']));
 return compact('passLooks','wallet','sources','ranks','levels','avg','stats','trend','log','history','cfg')+['items'=>st_settings($db)['items'],'art'=>array_column(gp_defaults()['ranks'],'asset','name')];
}
function gp_admin(mysqli $db,int $actor,array $in):array{
 $action=$in['action']??'';
 st_check(st_one($db,'SELECT id FROM users WHERE id=? AND is_admin=1 AND suspended=0 AND is_test=0',[$actor]),'Solo administradores.');
 if($action==='gp-report')return gp_report($db,$in);
 $next=gp_validate($in['cfg']);$old=gp_config($db);
 if($action==='gp-sim'){
  $args=[$in['levels'],$in['type'],$in['loss'],ds_rules($db)];
  return ['old'=>gp_simulate($old,economy_read($db),...$args),'draft'=>gp_simulate($next,ec_validate($in['values']),...$args)];
 }
 $apply=$action==='gp-apply';st_check($apply||$action==='gp-preview');
 $reason=gp_text($in['reason'],180);$policy=$in['policy'];st_check(in_array($policy,['silent','claim'],true));
 $db->begin_transaction();
 try{
  $users=$db->query('SELECT id,points,xp,is_test FROM users ORDER BY id'.($apply?' FOR UPDATE':''))->fetch_all(MYSQLI_ASSOC);
  $current=st_one($db,'SELECT revision FROM growth_rules WHERE id=1 FOR UPDATE');
  st_check($current['revision']===$old['revision']&&$in['cfg']['revision']===$old['revision'],'Otra sesión publicó ajustes. Recarga el panel.');
  foreach(['products','ranks'] as $key)st_check(!array_diff(array_column($old[$key],'key'),array_column($next[$key],'key')),'Desactiva los elementos sin eliminar su historial.');
  if(count($next['pass'])<count($old['pass'])){
   foreach(look_pass_slots(wt_rules($db)) as $slot=>$id){
    st_check(!isset($old['pass'][$slot])||isset($next['pass'][$slot]),'Hay una pieza vinculada a la meta '.($slot+1).'. Cambia primero su origen en el Taller de apariencia.');
   }
  }
  $impact=['up'=>0,'down'=>0,'xpUp'=>0,'xpDown'=>0,'test'=>0];
  foreach($users as $u){
   $p=(int)$u['points'];$xp=(int)$u['xp'];
   $prev=realm_rank($p,$old);$target=realm_rank($p,$next);
   $a=gp_pass($xp,$old)['last'];$b=gp_pass($xp,$next)['last'];
   if($u['is_test'])$impact['test']++;
   else{
    if($prev['key']!==$target['key'])$impact[$prev['min']<$target['min']?'up':'down']++;
    if($a!==$b)$impact[$b>$a?'xpUp':'xpDown']++;
   }
   if($apply){
    $uid=(int)$u['id'];
    gp_unlock($db,$uid,$next,$p,'revision',$policy==='claim');
    if($a!==$b||$prev['key']!==$target['key']){
     $change=['from'=>$prev['name'],'to'=>$target['name'],'xpFrom'=>$a,'xpTo'=>$b,'kind'=>'revision','animate'=>false,'notify'=>false];
     gp_record($db,$uid,'revision',0,$p,'revision',$reason,$actor,'version-'.($old['revision']+1),$change);
    }
   }
  }
  $hash=hash('sha256',st_json([$actor,$next,$impact,$reason,$policy,$old['revision']]));
  if(!$apply){
   $ticket=bin2hex(random_bytes(20));$_SESSION['gp_preview']=compact('ticket','hash')+['expires'=>time()+300];
   $db->rollback();return compact('ticket','impact');
  }
  $t=$_SESSION['gp_preview']??[];unset($_SESSION['gp_preview']);
  st_check(($t['expires']??0)>time()&&hash_equals($t['hash'],$hash)&&hash_equals($t['ticket'],$in['ticket']??'')&&$in['confirm']==='APLICAR','Revisa de nuevo el impacto.');
  $json=st_json($next);
  ach_q($db,'UPDATE growth_rules SET revision=revision+1,config=? WHERE id=1',[$json]);
  ach_q($db,'INSERT INTO growth_versions(id,actor,reason,policy,config) VALUES(?,?,?,?,?)',[$old['revision']+1,$actor,$reason,$policy,$json]);
  $db->query('UPDATE achievement_meta SET version=version+1 WHERE id=1');
  $db->commit();gp_config($db,true);return ['ok'=>true];
 }catch(Throwable $e){$db->rollback();throw $e;}
}

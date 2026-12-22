<?php
declare(strict_types=1);
const GP_ITEMS=['half','hint','heart','shield'];
const GP_TABLES=['vault_users'=>'Apariencia y efectos','vault_receipts'=>'Recibos de tesoros','growth_base'=>'Origen V2','growth_marks'=>'Hitos','growth_log'=>'Movimientos V2','growth_orders'=>'Tesoros'];
function gp_defaults():array{
 $assets=['bronze'=>'imgs/mobile/profile/rank-path-v1.webp'];
 foreach(['silver','gold','platinum','diamond','master','grand','legend'] as $key)$assets[$key]="imgs/mobile/ranking/$key-v1.webp";
 $names=['Bronce','Plata','Oro','Platino','Diamante','Maestro','Gran Maestro','Legendario'];
 $ranks=[];foreach(array_keys($assets) as $i=>$key){
  $ranks[]=['key'=>$key,'name'=>$names[$i],'asset'=>$assets[$key],'min'=>[0,1000,2500,5000,10000,25000,50000,100000][$i],
   'color'=>['#974e18','#406089','#ad6407','#7945b0','#067591','#087653','#aa2540','#582bb4'][$i],
   'enabled'=>true,'notify'=>true,'animate'=>true,'sound'=>true,'gift'=>$i?['sabiduria'=>5*$i]:[]];
 }
 $products=[];foreach(GP_ITEMS as $i=>$key)$products[]=['key'=>$key,'name'=>'','icon'=>$key,'description'=>'','price'=>[40,50,75,100][$i],'enabled'=>true,'minXp'=>0,'limit'=>0,'start'=>'','end'=>'','items'=>[$key=>1]];
 return ['ranks'=>$ranks,'products'=>$products,'storage'=>0,'pass'=>gp_pass_defaults(),'passGifts'=>gp_pass_gifts()];
}
function gp_pass_gifts():array{
 $gifts=[];
 foreach([['half',1],['hint',1],['sabiduria',20],['heart',1],['shield',1],['half',2],['sabiduria',40],['hint',2],
          ['heart',2],['shield',2],['sabiduria',60],['half',3],['hint',3],['heart',3],['shield',3],['sabiduria',100]] as [$item,$qty]){
  $gifts[]=compact('item','qty');
 }
 return $gifts;
}
function gp_pass_defaults():array{
 return [100,250,500,1000,2000,3500,5000,7500,10000,15000,20000,30000,45000,60000,75000,90000];
}
function gp_pass(int $xp,array $cfg):array{
 $steps=$cfg['pass'];$last=0;$next=null;
 foreach($steps as $step){
  if($xp<$step){$next=$step;break;}
  $last=$step;
 }
 return ['xp'=>$xp,'last'=>$last,'next'=>$next,'steps'=>$steps];
}
// La primera meta ganada sigue en primer plano hasta entregar su premio.
function gp_pass_focus(array $pass,array $received,array $reopened=[]):array{
 $pending=0;$first=null;
 foreach($pass['steps'] as $i=>$threshold){
  if($threshold>$pass['xp']&&!in_array('pass-'.$i,$reopened,true))continue;
  if(in_array('pass-'.$i,$received,true))continue;
  $first??=$threshold;
  $pending++;
 }
 return ['xp'=>$pass['xp'],'target'=>$first??$pass['next'],'pending'=>$pending];
}
function gp_config(mysqli $db,bool $fresh=false):array{
 static $cache=[];
 $id=spl_object_id($db);
 if(!$fresh&&isset($cache[$id]))return $cache[$id];
 $r=$db->query('SELECT revision,config FROM growth_rules WHERE id=1')->fetch_assoc();
 $cfg=$r?json_decode($r['config'],true,512,JSON_THROW_ON_ERROR):gp_defaults();
 // La versión anterior conserva sus definiciones en growth_versions.
 if(isset($cfg['xp'])){
  $x=$cfg['xp'];$curve=[1=>0];
  for($i=2;$i<=$x['max'];$i++)$curve[$i]=$x['custom'][$i]??($curve[$i-1]+$x['base']+($i-2)*$x['step']);
  foreach($cfg['products'] as &$p){$p['minXp']=$curve[$p['level']]??0;unset($p['level']);}unset($p);
  unset($cfg['xp'],$cfg['levels']);
 }
 $cfg['pass']??=gp_pass_defaults();
 $cfg['passGifts']??=array_slice(array_pad(gp_pass_gifts(),count($cfg['pass']),['item'=>'hint','qty'=>1]),0,count($cfg['pass']));
 return $cache[$id]=['revision'=>(int)($r['revision']??1)]+$cfg;
}
function realm_ranks(?array $cfg=null):array{
 if(!$cfg)$cfg=isset($GLOBALS['conn'])?gp_config($GLOBALS['conn']):gp_defaults();
 return array_values(array_filter($cfg['ranks'],fn($r)=>$r['enabled']));
}
function realm_rank(int $points,?array $cfg=null):array{
 $list=realm_ranks($cfg);
 if($points<0)return ['name'=>'Deudor','key'=>'debt','min'=>0,'asset'=>'imgs/mobile/ranking/debtor-v1.webp','color'=>'#585769','next'=>$list[0],'notify'=>true,'sound'=>true,'animate'=>false];
 $i=0;foreach($list as $n=>$r)if($points>=$r['min'])$i=$n;
 return $list[$i]+['next'=>$list[$i+1]??null];
}
function realm_clan_ranks():array{
 $steps=['Peregrino'=>0,'Creyente'=>25000,'Discípulo'=>75000,'Testigo'=>150000,'Vencedor'=>300000,'Heredero'=>500000];
 $list=[];
 foreach($steps as $name=>$min)$list[]=['name'=>$name,'min'=>$min,'asset'=>'imgs/mobile/clans/rank-'.strtolower(str_replace('í','i',$name)).'-v1.webp'];
 return $list;
}
function realm_clan_rank(int $points):array {$rank=realm_clan_ranks()[0];foreach(realm_clan_ranks() as $r)if($points>=$r['min'])$rank=$r;return $rank;}

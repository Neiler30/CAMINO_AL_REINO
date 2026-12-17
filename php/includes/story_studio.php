<?php
declare(strict_types=1);
require_once __DIR__.'/stories.php';
require_once __DIR__.'/content_audit.php';

function st_files(array $s):array{
 $files=[];
 foreach(ST_GUIDES as $guide){
 foreach($s['steps'] as $i=>$line){
  foreach($line['kind']==='pregunta'?['audio'=>'text','yesAudio'=>'yes','noAudio'=>'no']:['audio'=>'text'] as $slot=>$key){
   $files[]=st_voice($s,$i,$guide,$slot)+['step'=>$i,'slot'=>$slot,'text'=>$line[$key]??''];
  }
 }
 if($reward=st_gift_voice($s,$guide))$files[]=$reward+['step'=>-1,'slot'=>'gift'];
 }
 return $files;
}
function st_production(array $s):array{
 $a=st_cast()[$s['actor']]??null;
 return ['script'=>$s,'landscape'=>st_landscape($s['scene']),'narrators'=>array_map('st_narrator_info',ST_GUIDES),'files'=>st_files($s),'actor'=>$a?st_actor($s,true):null,
  'missing'=>!$a||!character_ready($a)||!is_file(__DIR__.'/../../'.st_landscape($s['scene']))];
}
function st_overview(mysqli $db):array{
 st_recordings($db);
 $cfg=st_settings($db);$stories=$actors=$voices=$stats=[];
 foreach(st_rows($db,'SELECT * FROM story_editions ORDER BY level_id') as $row){
  $s=json_decode($row['script'],true);$warning='';
  try{st_validate($db,array_replace($s,['state'=>'published']),$cfg);}
  catch(DomainException $e){$warning=$e->getMessage();}
  $stories[]=st_production($s)+['version'=>(int)$row['version'],'warning'=>$warning];
 }
 foreach(st_cast() as $a)if($a['published'])$actors[$a['id']]=$a['name'];
 foreach(ST_GUIDES as $a)foreach(st_tips() as $k=>$text){
  $path="sonidos/dialogos/$a/stories_$k.mp3";
  $entry=tour_live($db)['stories_'.$k]??null;
  if($entry){
   $v=tour_source($entry['steps'][0],$a);
   $voices[]=['guide'=>$a,'text'=>$v['text'],'path'=>$v['src']??$path,'exists'=>isset($v['src'])];
  }else $voices[]=st_clip($path,$a,$text);
 }
 $stock=array_column(st_rows($db,'SELECT item,SUM(qty) n FROM story_bag GROUP BY item'),'n','item');
 $moves=array_column(st_rows($db,"SELECT item,SUM(IF(delta>0,delta,0)) gained,SUM(IF(source='campaign',-delta,0)) spent FROM story_ledger GROUP BY item"),null,'item');
 foreach(ST_ITEMS as $k)$stats[$k]=['stock'=>$stock[$k]??0,'gained'=>$moves[$k]['gained']??0,'spent'=>$moves[$k]['spent']??0];
 $books=array_map(fn($b)=>$b['name'],ach_seed()['books']);
 return compact('stories','actors','cfg','voices','stats','books')+['scenes'=>ST_SCENES,'narrators'=>array_map('st_narrator_info',ST_GUIDES)];
}
function st_config_check(mysqli $db,array $c):void{
 foreach(['gap'=>[1,1980],'perLevel'=>[1,10],'perQuestion'=>[1,4]] as $k=>[$a,$b])st_check(is_int($c[$k])&&$c[$k]>=$a&&$c[$k]<=$b,'Revisa los límites y la separación.');
 st_check($c['perQuestion']<=$c['perLevel'],'Revisa el límite por nivel.');
 foreach(['encounters','stories','aids','protectSpecial'] as $k)st_check(is_bool($c[$k]));
 foreach(st_tips() as $k=>$_)st_check(is_bool($c['guides'][$k]));
 st_check(array_keys($c['items'])===ST_ITEMS);
 foreach($c['items'] as $k=>$v){
  foreach(['normal','special','enabled'] as $flag)st_check(is_bool($v[$flag]));
  st_check(!$v['special']||in_array($k,['heart','shield'],true));
  st_check(in_array($v['sources']??['encounter'],[[],['encounter']],true));
  foreach(['name'=>44,'description'=>250] as $f=>$max)st_check(is_string($v[$f])&&trim($v[$f])!==''&&mb_strlen($v[$f])<=$max,'Revisa el nombre y la descripción.');
  st_check(preg_match('~^imgs/mobile/stories/[a-z0-9-]+\.webp$~D',$v['icon'])&&is_file(__DIR__.'/../../'.$v['icon']),'Selecciona un icono del kit.');
 }
 $previous=0;
 foreach(st_rows($db,"SELECT script,level_id FROM story_editions WHERE state='published' ORDER BY level_id") as $r){
  st_check(!$previous||$r['level_id']-$previous>=$c['gap'],'La separación entra en conflicto con historias publicadas.');
  $previous=$r['level_id'];$item=json_decode($r['script'],true)['reward'];
  st_check($c['items'][$item]['sources']??['encounter'],'Cambia primero el premio de la historia publicada en el nivel '.$previous);
 }
}
function st_studio(mysqli $db,int $actor,array $d):array{
 st_recordings($db);
 $action=$d['action']??'';
 if($action==='overview')return st_overview($db);
 if($action==='levels'){
  $levels=[];
  foreach(content_scan($db)['books'] as $b)foreach($b['levels'] as $l)$levels[$l['global']]=[$l['live'],$l['topic']];
  return ['levels'=>$levels];
 }
 if($action==='inventory'||$action==='adjust'){
  $uid=$d['uid'];st_check(is_int($uid)&&$uid>0,'Revisa el ID del jugador.');
  return st_tx($db,$uid,function($p)use($db,$actor,$action,$d,$uid){
   if($action==='adjust'){
    st_check(is_string($d['reason'])&&mb_strlen(trim($d['reason']))>=5&&mb_strlen($d['reason'])<=240&&is_int($d['delta'])&&preg_match('/^[a-f0-9-]{32,36}$/D',$d['op']),'Indica una cantidad entera y un motivo.');
    st_move($db,$uid,$d['item'],$d['delta'],'admin',(string)$actor,'admin-'.$d['op'],$actor,trim($d['reason']));
   }
   return ['name'=>$p['username'],'bag'=>st_bag($db,$uid),'log'=>st_rows($db,'SELECT created_at,item,delta,actor,reason,source FROM story_ledger WHERE user_id=? ORDER BY id DESC LIMIT 25',[$uid])];
  });
 }
 if($action==='preview'){
  $s=array_replace($d['script'],['state'=>'ready']);
  st_validate($db,$s,st_settings($db),true);
  return st_production($s)+['catalog'=>journey_catalog()];
 }
 $db->begin_transaction();
 try{
  $cfg=st_settings($db,true);
  if($action==='save'){
   $s=$d['script'];st_validate($db,$s,$cfg);
   $target=$s['id'];$json=st_json($s);
   $old=st_one($db,'SELECT id,version FROM story_editions WHERE id=? FOR UPDATE',[$target]);
   st_check(($d['version']??0)===(int)($old['version']??0),'El ID existe o la versión cambió. Actualiza antes de editar.');
   $params=[$s['level'],$s['state'],$json,$target];
   ach_q($db,$old?'UPDATE story_editions SET level_id=?,state=?,script=?,version=version+1 WHERE id=?':'INSERT INTO story_editions(level_id,state,script,id) VALUES(?,?,?,?)',$params);
  }elseif($action==='config'){
   $c=$d['cfg'];st_check($c['revision']===$cfg['revision'],'Actualiza la configuración antes de guardar.');
   unset($c['revision']);st_config_check($db,$c);$target='@config';$json=st_json($c);
   ach_q($db,'UPDATE story_settings SET config=?,revision=revision+1 WHERE id=1',[$json]);
  }else throw new DomainException('Acción no válida.');
  ach_q($db,'INSERT INTO story_edits(actor,target,data) VALUES(?,?,?)',[$actor,$target,$json]);
  $db->commit();return ['ok'=>true];
 }catch(Throwable $e){$db->rollback();throw $e;}
}

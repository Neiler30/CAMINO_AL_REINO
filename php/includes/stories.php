<?php
declare(strict_types=1);
require_once __DIR__.'/achievements.php';
require_once __DIR__.'/campaign.php';
require_once __DIR__.'/economia.php';
require_once __DIR__.'/discipline.php';
require_once __DIR__.'/balance.php';
const ST_ITEMS=['half','hint','heart','shield'];
function st_json($v):string{return json_encode($v,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);}
function st_check($ok,string $error='La acción ya no está disponible.'):void{if(!$ok)throw new DomainException($error);}
function st_one(mysqli $db,string $sql,array $args=[]):?array{return ach_q($db,$sql,$args)->get_result()->fetch_assoc();}
function st_rows(mysqli $db,string $sql,array $args=[]):array{return ach_q($db,$sql,$args)->get_result()->fetch_all(MYSQLI_ASSOC);}
function st_settings(mysqli $db,bool $lock=false):array{
 $row=st_one($db,'SELECT config,revision FROM story_settings WHERE id=1'.($lock?' FOR UPDATE':''));
 $cfg=json_decode($row['config'],true,512,JSON_THROW_ON_ERROR);
 foreach($cfg['items'] as &$item)$item['sources']??=['encounter'];
 return $cfg+['revision'=>(int)$row['revision']];
}
function st_player(mysqli $db,int $uid,bool $lock=false):array{
 $p=st_one($db,'SELECT id,username,sexo,level FROM users WHERE id=?'.($lock?' FOR UPDATE':''),[$uid]);
 st_check($p,'Inicia sesión de nuevo.');return $p;
}
// All changes to a player's journal, run and inventory take the same row lock first.
function st_tx(mysqli $db,int $uid,callable $fn){
 $db->begin_transaction();
 try{$p=st_player($db,$uid,true);$result=$fn($p,st_settings($db));$db->commit();return $result;}
 catch(Throwable $e){$db->rollback();throw $e;}
}
function st_bag(mysqli $db,int $uid,bool $all=false):array{
 $out=array_fill_keys(ST_ITEMS,0);
 foreach(st_rows($db,'SELECT item,qty FROM story_bag WHERE user_id=?',[$uid]) as $r)if($all||isset($out[$r['item']]))$out[$r['item']]=(int)$r['qty'];
 return $out;
}
function st_move(mysqli $db,int $uid,string $item,int $delta,string $source,string $origin,string $op,?int $actor=null,?string $reason=null):bool{
 st_check($db->query('SELECT @@in_transaction')->fetch_row()[0],'Se requiere una transacción.');
 st_check((in_array($item,ST_ITEMS,true)||preg_match('/^(key[0-4]|elixir[0-3])$/D',$item))&&$delta!==0&&abs($delta)<=100);
 $prior=st_one($db,'SELECT item,delta,source,origin FROM story_ledger WHERE user_id=? AND op=? FOR UPDATE',[$uid,$op]);
 if($prior){
  st_check($prior['item']===$item&&(int)$prior['delta']===$delta&&$prior['source']===$source&&$prior['origin']===$origin);
  return false;
 }
 ach_q($db,'INSERT IGNORE INTO story_bag(user_id,item,qty) VALUES(?,?,0)',[$uid,$item]);
 $q=ach_q($db,'UPDATE story_bag SET qty=CAST(qty AS SIGNED)+? WHERE user_id=? AND item=? AND qty>=?',[$delta,$uid,$item,max(0,-$delta)]);
 st_check($q->affected_rows===1,'No tienes suficientes unidades.');
 ach_q($db,'INSERT INTO story_ledger(user_id,item,delta,source,origin,op,actor,reason) VALUES(?,?,?,?,?,?,?,?)',[$uid,$item,$delta,$source,$origin,$op,$actor,$reason]);
 gp_record($db,$uid,$item,$delta,st_bag($db,$uid,true)[$item],$source,$origin,$actor,$op);
 return true;
}
function st_event(mysqli $db,int $uid,string $key,string $kind,array $payload):void{
 ach_q($db,'INSERT INTO achievement_events(user_id,event_key,kind,payload) VALUES(?,?,?,?)',[$uid,$key,$kind,st_json($payload)]);
}
function st_attempt(mysqli $db,int $uid,string $token,bool $lock=true):array{
 st_check(preg_match('/^[0-9a-f]{64}$/D',$token),'Partida inválida.');
 $rules=ds_rules($db);
 $r=st_one($db,"SELECT payload FROM story_runs WHERE user_id=? AND attempt=? AND status='active' AND (COALESCE(touched_at,created_at)>DATE_SUB(NOW(),INTERVAL ? MINUTE) OR ?=1)".($lock?' FOR UPDATE':''),[$uid,$token,$rules['recoverMinutes'],(int)($rules['interrupted']==='keep')]);
 st_check($r,'Partida cerrada o caducada. Vuelve al Camino.');
 $run=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
 st_check($run['generation']===(int)st_one($db,'SELECT reset_generation FROM achievement_meta WHERE id=1')['reset_generation']);
 return $run;
}
function st_start(mysqli $db,int $uid,int $level,array $questions):string{
 st_check($level>=1&&$level<=1980&&count($questions)===10,'El nivel aún no está completo.');
 foreach($questions as &$q)shuffle($q['opciones']);unset($q);
 $h=bal_hearts($db,$uid);
 st_check($h['count']>0,'Necesitas recuperar un corazón.');
 $token=bin2hex(random_bytes(32));
 $run=['level'=>$level,'at'=>time(),'generation'=>(int)st_one($db,'SELECT reset_generation FROM achievement_meta WHERE id=1')['reset_generation'],
 'count'=>count($questions),'questions'=>$questions,'answers'=>[],'effects'=>[],'uses'=>[],'lives'=>$h['count'],'capacity'=>$h['capacity'],'shield'=>false];
 ach_q($db,'INSERT INTO story_runs(attempt,user_id,level_id,payload) VALUES(?,?,?,?)',[$token,$uid,$level,st_json($run)]);

 st_event($db,$uid,'start-'.$token,'start',['level'=>$level]);
 return $token;
}
function st_restrictions(array $cfg,array $run,array $bag):array{
 $i=count($run['answers']);$q=$run['questions'][$i]??null;$off=[];
 foreach($cfg['items'] as $key=>$item){
  $special=!empty($q['is_wisdom_challenge']);
  $off[$key]=match(true){
   !$q||!$run['lives']=>'Intento terminado.',
   !$cfg['aids']||!$item['enabled']=>'Ayuda desactivada.',
   isset($run['uses'][$i][$key])=>'Utilizada en esta pregunta.',
   $key==='shield'&&$run['shield']=>'El escudo ya está activo.',
   $special&&(!$item['special']||in_array($key,['half','hint'],true)||($key==='shield'&&!$cfg['protectSpecial']))=>'Restringida en el Desafío de Sabiduría.',
   !$special&&!$item['normal']=>'No disponible en esta pregunta.',
   array_sum(array_map('count',$run['uses']))>=$cfg['perLevel']=>'Límite de ayudas del nivel.',
   count($run['uses'][$i]??[])>=$cfg['perQuestion']=>'Límite de ayudas de esta pregunta.',
   $key==='half'&&(count(array_unique($q['opciones']))!==4||count($q['opciones'])!==4||!in_array($q['respuesta_correcta'],$q['opciones'],true))=>'Se requieren cuatro opciones.',
   $key==='hint'&&empty($q['pista'])=>'Esta pregunta aún no tiene pista.',
   $key==='heart'&&$run['lives']>=($run['capacity']??PHP_INT_MAX)=>'Ya tienes todas las vidas.',
   $bag[$key]<1=>'Sin unidades. Descubre historias en el Camino.',
   default=>''
  };
 }
 return $off;
}
function st_public_run(mysqli $db,int $uid,array $cfg,array $r):array{
 $h=bal_hearts($db,$uid);
 $bag=st_bag($db,$uid);$i=count($r['answers']);
 if($r['lives'] && $i<$r['count'])$r['lives']=$h['count'];
 $r['capacity']=$h['capacity'];
 $review=[];
 foreach($r['answers'] as $n=>$answer){
  $q=$r['questions'][$n];$review[]=['selected'=>$answer,'correct'=>$q['respuesta_correcta'],'explanation'=>$q['justificacion']];
 }
 return ['hearts'=>$h,'index'=>$i,'lives'=>$r['lives'],'shield'=>$r['shield'],'protectSpecial'=>$cfg['protectSpecial'],'bag'=>$bag,
 'disabled'=>st_restrictions($cfg,$r,$bag),'applied'=>$r['uses'][$i]??[],'review'=>$review,
 'ended'=>$i===$r['count']||!$r['lives']];
}
function st_play(mysqli $db,int $uid,array $d):array{
 return st_tx($db,$uid,function($p,$cfg)use($db,$uid,$d){
  $token=$d['attempt']??'';$r=st_attempt($db,$uid,$token);
  $i=$d['index']??null;st_check(is_int($i)&&isset($r['questions'][$i])&&$r['level']<=(int)$p['level']);
  // A terminal snapshot is a result, never revive it from the account.
  $h=bal_hearts($db,$uid);
  if($r['lives']&&count($r['answers'])<$r['count'])$r['lives']=$h['count'];
  $r['capacity']=$h['capacity'];
  $q=$r['questions'][$i];$key=$d['item']??'';
  if($d['action']==='answer'&&isset($r['answers'][$i])){
   st_check($r['answers'][$i]===($d['answer']??null),'Esta respuesta ya está registrada.');
  }elseif($d['action']==='use'&&isset($r['uses'][$i][$key])){
   // Return the stored effect on a transport retry. Never roll the elimination again.
  }else{
   st_check($i===count($r['answers'])&&$r['lives']>0,'La pregunta ya terminó.');
   if($d['action']==='use'){
    st_check(in_array($key,ST_ITEMS,true));$reason=st_restrictions($cfg,$r,st_bag($db,$uid))[$key];st_check($reason==='',$reason);
    $effect=true;
    if($key==='half'){
     $wrong=array_values(array_diff($q['opciones'],[$q['respuesta_correcta']]));shuffle($wrong);$effect=array_slice($wrong,0,2);
    }
    if($key==='hint')$effect=$q['pista'];
    if($key==='heart'){
     bal_save_heart($db,$uid,$h,++$r['lives'],'aid',"Nivel {$r['level']} · ".($i+1));
    }
    if($key==='shield')$r['shield']=true;
    $op="use-$token-$i-$key";
    st_check(st_move($db,$uid,$key,-1,'campaign',$token,$op));
    $r['uses'][$i][$key]=$effect;
    st_event($db,$uid,$op,'aid',['level'=>$r['level'],'item'=>$key,'index'=>$i]);
   }else{
    $answer=$d['answer']??null;
    st_check($d['action']==='answer'&&is_string($answer)&&in_array($answer,$q['opciones'],true)&&!in_array($answer,$r['uses'][$i]['half']??[],true),'Opción no válida.');
    $r['answers'][]=$answer;
    if($answer!==$q['respuesta_correcta']){
     if($r['shield']&&(!$q['is_wisdom_challenge']||$cfg['protectSpecial'])){
      $r['shield']=false;$r['effects'][$i]='absorbed';
     }else bal_save_heart($db,$uid,$h,--$r['lives'],'loss',"Nivel {$r['level']} · ".($i+1));
    }
    if(!$r['lives']||count($r['answers'])===$r['count'])$r['shield']=false;
   }
   ach_q($db,'UPDATE story_runs SET payload=?,assisted=? WHERE user_id=? AND attempt=?',[st_json($r),(int)!empty($r['uses']),$uid,$token]);
  }
  return st_public_run($db,$uid,$cfg,$r)+['absorbed'=>isset($r['effects'][$i])];
 });
}

function st_tips():array{
 return [
 'meeting'=>'¡Alguien quiere conversar contigo! Toca la burbuja para conocer su historia. También puedes seguir tu camino y volver después.',
 'found'=>'¡Conseguiste tu primera Ayuda del Camino! La guardé en tu bolsa. Puedes consultarla en Premios y usarla cuando la necesites.',
 'bag'=>'Debajo de las respuestas está tu bolsa de ayudas. Toca una para ver qué hace. Solo la gastarás si confirmas su uso.'
 ];
}
function st_guide(mysqli $db,array $p,array $cfg,string $tip):?array{
 $uid=(int)$p['id'];$settings=campaign_settings($db);
 if(!$cfg['guides'][$tip]||!$settings['flags']['tutorials'])return null;
 $cue='stories_'.$tip;$state=campaign_states($db,$uid)[$cue]??null;
 if($state&&in_array($state['status'],['completed','skipped'],true))return null;
 if($tip!=='meeting'&&(!$cfg['aids']||!array_sum(st_bag($db,$uid))))return null;
 $id=campaign_guide_id($db,$uid,$p['sexo']??'',$settings['opening']['guide']);
 $audio="sonidos/dialogos/$id/stories_$tip.mp3";
 $edition=tour_live($db)[$cue]??null;
 if($edition&&!$edition['active'])return null;
 $v=$edition?tour_source($edition['steps'][0],$id):['text'=>st_tips()[$tip],'src'=>$audio];
 $audio=$v['src']??'';
 return ['generation'=>(int)($state['generation']??0),'tip'=>$tip,'name'=>ucfirst($id),'text'=>$v['text'],'poster'=>character_asset($id),
 'audio'=>!empty($settings['flags']['voice'])&&!empty($settings['guides']['voice'])&&is_file(__DIR__.'/../../'.$audio)?$audio:null];
}
function st_dismiss(mysqli $db,int $uid,array $d):array{
 st_check(isset(st_tips()[$d['tip']??'']));
 $cue='stories_'.$d['tip'];
 ach_q($db,"INSERT IGNORE INTO campaign_onboarding(user_id,cue) VALUES(?,?)",[$uid,$cue]);
 ach_q($db,"UPDATE campaign_onboarding SET status=? WHERE user_id=? AND cue=? AND generation=? AND status IN ('not_started','in_progress')",[!empty($d['skip'])?'skipped':'completed',$uid,$cue,(int)($d['generation']??0)]);
 return ['ok'=>true];
}

const ST_TYPES=['identity','personal','knowledge','reflection','decision','conversation','challenge'];
const ST_STATES=['draft','production','review','ready','published','disabled'];
require_once __DIR__.'/story_voice.php';
function st_cast():array{static $cast;return $cast??=array_column(character_catalog(),null,'id');}
function st_book(int $level):array{return questions_book_catalog()[intdiv($level-1,30)];}
function st_ready_level(mysqli $db,int $level):bool{
 [$entry,$local]=questions_map_global_level_to_book($level);
 $b=questions_get_book_by_slug($db,$entry['slug']);
 return $b&&count(questions_fetch_for_game_with_fallback($db,$entry['slug'],(int)$b['id'],$local,10,true))===10;
}
function st_validate(mysqli $db,array $s,array $cfg,bool $preview=false):void{
 $id=$s['id']??'';$l=$s['level']??0;
 st_check(is_string($id)&&preg_match('/^[a-z0-9_-]{2,60}$/D',$id),'Usa un ID estable en minúsculas, sin espacios.');
 st_check(is_int($l)&&$l>=1&&$l<=1980,'Nivel no válido.');
 foreach(['state'=>ST_STATES,'type'=>ST_TYPES,'trigger'=>['passed','reached'],'scene'=>array_keys(ST_SCENES),'motion'=>['idle','still'],'side'=>['left','right','auto'],'reward'=>['none','wisdom',...ST_ITEMS]] as $key=>$allowed)
  st_check(in_array($s[$key]??'', $allowed,true),'Revisa el campo '.$key);
 $strict=in_array($s['state'],['ready','published'],true);
 $cast=st_cast()[$s['actor']??'']??null;
 st_check($cast&&(!$strict||($cast['published']&&character_ready($cast))),'Selecciona un personaje con arte publicado.');
 foreach(['internal','title','refs'] as $k)st_check(is_string($s[$k]??null)&&mb_strlen($s[$k])<=300&&(!$strict||trim($s[$k])!==''),'Revisa título y referencias.');
 st_check(is_int($s['amount'])&&($s['reward']==='wisdom'?in_array($s['amount'],[5,10,15],true):$s['amount']===($s['reward']==='none'?0:1)),'Solo un premio por historia.');
 $steps=$s['steps']??[];st_check(is_array($steps)&&array_is_list($steps)&&count($steps)<=32,'Secuencia no válida.');
 $questions=0;
 foreach($steps as $i=>$step){
  $kind=$step['kind']??'';st_check(in_array($kind,['saludo','relato','pregunta','ensenanza','despedida'],true),'Tipo de escena no válido.');
  foreach(['audio','yesAudio','noAudio'] as $k)st_check(empty($step[$k])||st_valid_file($step[$k]),'Usa nombres .mp3 simples, sin rutas.');
  st_check(is_array($step['voices']??[]));
  foreach(($step['voices']??[]) as $guide=>$slots){
   st_check(in_array($guide,ST_GUIDES,true)&&is_array($slots));
   foreach($slots as $key=>$file)st_check(in_array($key,['audio','yesAudio','noAudio'],true)&&($file===''||st_valid_file($file)),'Usa solo nombres de archivo .mp3 en minúsculas.');
  }
  if($strict&&$s['type']==='identity'&&!$questions){
   st_check(!preg_match('/(?<![\p{L}])'.preg_quote($cast['name'],'/').'(?![\p{L}])/iu',$step['text']??''),'Evita revelar el nombre antes de la respuesta.');
  }
  if($kind==='pregunta')$questions++;
  foreach(['text','yes','no'] as $key)if(isset($step[$key]))st_check(is_string($step[$key])&&mb_strlen($step[$key])<=600,'Revisa el largo del diálogo.');
  if(!$strict)continue;
  foreach($kind==='pregunta'?['text','yes','no']:['text'] as $k)st_check(is_string($step[$k]??null)&&trim($step[$k])!==''&&mb_strlen($step[$k])<=600,'Completa el texto o la reacción del paso '.($i+1));
  if($kind==='pregunta'){
   $opts=$step['options']??[];
   st_check(is_array($opts)&&array_is_list($opts)&&count($opts)>=2&&count($opts)<=6&&count(array_unique(array_map('trim',$opts)))===count($opts)&&is_int($step['correct'])&&isset($opts[$step['correct']]),'Faltan opciones distintas o una respuesta válida.');
   foreach($opts as $o)st_check(is_string($o)&&trim($o)!==''&&mb_strlen($o)<=300,'Revisa las opciones.');
  }
 }
 if(!$strict)return;
 if(in_array($s['reward'],ST_ITEMS,true))st_check($cfg['items'][$s['reward']]['sources']??['encounter'],'Habilita la fuente Encuentros para publicar este premio.');
 $kinds=array_column($steps,'kind');
 st_check(($kinds[0]??null)==='saludo'&&array_slice($kinds,-2)===['ensenanza','despedida'],'Empieza con saludo y cierra con enseñanza y despedida.');
 st_check(($s['type']==='conversation')===($questions===0),'Usa Conversación si no hay preguntas.');
 if(!preg_match('/[0-9]/',$s['refs']))throw new DomainException('Incluye capítulo y referencia bíblica.');
 if($preview)return;
 st_check(st_ready_level($db,$l),'El nivel todavía no tiene diez preguntas jugables.');
 st_check(st_one($db,"SELECT COUNT(*) n FROM story_editions WHERE state='published' AND id<>? AND ABS(level_id-?)<?",[$id,$l,$cfg['gap']])['n']==0,'Hay otro encuentro demasiado cerca en la campaña.');
}
function st_eligible(mysqli $db,array $p,array $s):bool{
 if($s['level']>(int)$p['level'])return false;
 return $s['trigger']==='reached'||(bool)st_one($db,'SELECT 1 FROM user_level_progress WHERE user_id=? AND level_id=? AND stars>0',[$p['id'],$s['level']]);
}
function st_actor(array $s,bool $reveal):array{
 $c=st_cast()[$s['actor']];
 return ['id'=>$c['id'],'name'=>$reveal?$c['name']:'','poster'=>$c['assets']['still'],'atlas'=>$c['assets']['idle']??null,
  'portrait'=>$c['assets']['portrait'],'motion'=>array_intersect_key($c,array_flip(['period','breath','times'])),'idle'=>$s['motion']==='idle'];
}
function st_journal(mysqli $db,int $uid):array{
 $cfg=st_settings($db);$p=st_player($db,$uid);$items=[];
 $read=array_column(st_rows($db,'SELECT * FROM story_readings WHERE user_id=?',[$uid]),null,'story_id');
 $published=st_rows($db,"SELECT * FROM story_editions WHERE state='published' ORDER BY level_id");
 $levels=array_column(st_rows($db,'SELECT level_id FROM user_level_progress WHERE user_id=? AND stars>0',[$uid]),'level_id');
 foreach($published as $row){
  $id=$row['id'];$r=$read[$id]??null;$s=json_decode($r['snapshot']??$row['script'],true);
  $done=!empty($r['completed_at']);
  $available=$cfg['encounters']&&($r||($s['level']<=$p['level']&&($s['trigger']==='reached'||in_array($s['level'],$levels))));
  // The marker follows the published location. A saved reading keeps its original script.
  $level=(int)$row['level_id'];
  $items[]=['id'=>$id,'book'=>ach_seed()['books'][intdiv($level-1,30)]['name'],'level'=>$level,'side'=>$s['side'],
   'available'=>$available,'done'=>$done,'state'=>$r['outcome']??($available?'available':'unavailable'),
   'actor'=>$available||$done?st_actor($s,$done):null,'title'=>$done?$s['title']:null,'date'=>$r['completed_at']??null,'prize'=>$r['prize']??null,
   'lesson'=>$done?$s['steps'][count($s['steps'])-2]['text']:null,'refs'=>$done?$s['refs']:null];
 }
 return ['list'=>$items,'config'=>$cfg,'bag'=>st_bag($db,$uid),'guide'=>$cfg['encounters']?st_guide($db,$p,$cfg,'meeting'):null,
 'found'=>st_guide($db,$p,$cfg,'found'),'moves'=>st_rows($db,'SELECT item,delta,source,created_at,origin FROM story_ledger WHERE user_id=? AND item IN (\'half\',\'hint\',\'heart\',\'shield\') ORDER BY id DESC LIMIT 60',[$uid])];
}
function st_line(array $s,int $i,string $name,array $narrator,?int $pick=null):array{
 $line=$s['steps'][$i];$slot='audio';$text=$line['text'];$result=null;
 if($pick!==null){
  $result=$pick===$line['correct'];$slot=$result?'yesAudio':'noAudio';$text=$line[$result?'yes':'no'];
 }
 $v=st_voice($s,$i,$narrator['id'],$slot);
 return ['kind'=>$pick===null?$line['kind']:'reaction','text'=>str_replace('{player_name}',$name,$text),'audio'=>$v['exists']&&$narrator['enabled']?$v['path']:null,
  'options'=>$pick===null&&$line['kind']==='pregunta'?$line['options']:[],'right'=>$result,
  'answer'=>$pick===null?null:$line['options'][$line['correct']]];
}
function st_replay(array $s,string $name,array $answers,array $narrator):array{
 $lines=[];
 foreach($s['steps'] as $i=>$line){
  $page=st_line($s,$i,$name,$narrator);
  if($line['kind']==='pregunta'){
   $page['text'].=' · '.$line['options'][$answers[$i]];$page['options']=[];
   $lines[]=$page;$page=st_line($s,$i,$name,$narrator,$answers[$i]);
  }
  $lines[]=$page;
 }
 return $lines;
}
function st_visit(mysqli $db,int $uid,array $d):array{
 return st_tx($db,$uid,function($p,$cfg)use($db,$uid,$d){
  $id=$d['id']??'';st_check(is_string($id)&&preg_match('/^[a-z0-9_-]{2,60}$/D',$id));
  $row=st_one($db,"SELECT * FROM story_editions WHERE id=? AND state='published'",[$id]);
  st_check($row&&$id===$row['id'],'Encuentro no disponible.');
  $r=st_one($db,'SELECT * FROM story_readings WHERE user_id=? AND story_id=? FOR UPDATE',[$uid,$id]);
  $s=json_decode($r['snapshot']??$row['script'],true);$name=$p['username'];
  $narrator=st_narrator($db,$p);
  $steps=$s['steps'];$i=(int)($r['step']??0);$answers=json_decode($r['answers']??'[]',true);
  $replay=!empty($r['completed_at']);
  st_check($replay?$cfg['stories']:$cfg['encounters'],'Función en pausa.');
  if(!$r){
   st_check($d['action']==='open'&&st_eligible($db,$p,$s),'Supera primero el nivel del encuentro.');
   ach_q($db,"INSERT INTO story_readings(user_id,story_id,snapshot,answers) VALUES(?,?,?,'[]')",[$uid,$id,$row['script']]);
  }
  $response=['narrator'=>$narrator,'scene'=>st_landscape($s['scene']),'mystery'=>$s['type']==='identity','total'=>count($steps)];
  // V2 commits at the end of the lesson. The confirmed gift precedes the closing line.
  $ending=($d['finish']??false)===true && ($d['step']??null)===count($steps)-2 && $d['action']==='advance';
  if($replay)$response['refs']=$s['refs'];
  if($ending&&($replay||$i===count($steps)-2))$response['farewell']=st_line($s,count($steps)-1,$name,$narrator);
  if($replay&&$d['action']==='advance'&&($ending||($d['step']??null)===count($steps)-1)){
   return $response+['actor'=>st_actor($s,true),'done'=>true,'outcome'=>$r['outcome'],'prize'=>$r['prize'],'gift'=>st_gift($s,$narrator,$r['prize']),'title'=>$s['title'],'guide'=>in_array($r['prize'],ST_ITEMS,true)?st_guide($db,$p,$cfg,'found'):null];
  }
  if($replay)return $response+['actor'=>st_actor($s,true),'replay'=>st_replay($s,$name,$answers,$narrator),'prize'=>$r['prize'],'title'=>$s['title']];
  if($d['action']==='advance'&&($d['step']??null)===$i){
   $line=$steps[$i];
   if($line['kind']==='pregunta'){
    $choice=$d['choice']??null;st_check(is_int($choice)&&isset($line['options'][$choice]),'Elige una opción válida.');
    $answers[$i]=$choice;
    $response['reaction']=st_line($s,$i,$name,$narrator,$choice);
   }
   $i+=$ending?2:1;$outcome='progress';$prize=null;$done=$i===count($steps);
   if($done){
    $outcome=$answers?'correct':'conversation';
    foreach($answers as $index=>$pick)if($steps[$index]['correct']!==$pick)$outcome='incorrect';
    if($outcome!=='incorrect'&&$s['reward']!=='none'&&!st_one($db,"SELECT 1 FROM player_admin_flags WHERE user_id=? AND kind='story_paid' AND item=?",[$uid,$id])){
     $prize=$s['reward'];
     if($prize==='wisdom'){
      st_check(ganarSabiduria($db,$uid,$s['amount'],'Encuentro '.$id));
      $prize='wisdom:'.$s['amount'];
      ach_q($db,'UPDATE achievement_state SET last_evaluated=NULL WHERE user_id=?',[$uid]);
     }else st_check(st_move($db,$uid,$prize,1,'encounter',$id,'story-'.$id));
    }
    if($prize!==null)ach_q($db,"INSERT IGNORE INTO player_admin_flags VALUES(?,'story_paid',?,'yes')",[$uid,$id]);
    st_event($db,$uid,'story-'.$id,'story',['story'=>$id,'actor'=>$s['actor'],'book'=>st_book($s['level'])['slug'],'level'=>$s['level'],'outcome'=>$outcome,'prize'=>$prize]);
    $response+=['done'=>true,'outcome'=>$outcome,'prize'=>$prize,'gift'=>st_gift($s,$narrator,$prize),'title'=>$s['title'],'guide'=>in_array($prize,ST_ITEMS,true)?st_guide($db,$p,$cfg,'found'):null];
   }
   ach_q($db,'UPDATE story_readings SET step=?,answers=?,outcome=?,prize=?,completed_at=IF(?,NOW(),NULL) WHERE user_id=? AND story_id=?',[$i,st_json($answers),$outcome,$prize,(int)$done,$uid,$id]);
  }elseif($d['action']==='advance'){
   st_check(($d['step']??null)===$i-1&&$i>0,'Vuelve a abrir la historia.');
   if(isset($answers[$i-1]))$response['reaction']=st_line($s,$i-1,$name,$narrator,$answers[$i-1]);
  }elseif(isset($answers[$i-1]))$response['reaction']=st_line($s,$i-1,$name,$narrator,$answers[$i-1]);
  $show=$s['type']!=='identity'||count($answers)>0;
  if($show)$response['refs']=$s['refs'];
  return $response+['actor'=>st_actor($s,$show),'step'=>$i,'line'=>isset($steps[$i])?st_line($s,$i,$name,$narrator):null];
 });
}

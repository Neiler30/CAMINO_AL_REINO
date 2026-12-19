<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/stories.php';
header_remove('Access-Control-Allow-Origin');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
$uid=(int)($_SESSION['user_id']??0);
if(!$uid||$_SERVER['REQUEST_METHOD']!=='POST'||!campaign_csrf_ok()){http_response_code(403);exit;}
try{
 $input=json_decode(file_get_contents('php://input'),true,10,JSON_THROW_ON_ERROR);
 $level=$input['level']??0;
 st_check(is_int($level)&&$level>=1&&$level<=1980&&($input['mode']??null)==='aventura');
 ds_sync($conn,$uid);
 $out=st_tx($conn,$uid,function($p,$cfg)use($conn,$uid,$level,$input){
  st_check($level<=(int)$p['level'],'Este nivel no está disponible.');
  if($block=ds_block($conn,$uid,'campaign'))return ['block'=>$block,'now'=>time()];
  $h=bal_hearts($conn,$uid);
  $token=ds_resume($conn,$uid,$level);
  if($token){
   $run=st_attempt($conn,$uid,$token);
   if(!$h['count']&&$run['lives']&&count($run['answers'])<$run['count'])return ['emptyHearts'=>$h];
   ach_q($conn,'UPDATE story_runs SET touched_at=NOW() WHERE attempt=?',[$token]);
  }else{
   if(!$h['count'])return ['emptyHearts'=>$h];
   st_check(empty($input['resume']),'Este intento se cerró. Vuelve a abrir el nivel.');
   [$entry,$local]=questions_map_global_level_to_book($level);
   $b=questions_get_book_by_slug($conn,$entry['slug']);
   $q=questions_fetch_for_game_with_fallback($conn,$entry['slug'],(int)$b['id'],$local,10,$entry['slug']==='genesis'&&$local>=3);
   if(count($q)!==10)return ['questions'=>[]];
   wisdom_annotate($conn,$entry,$local,$q);
   $token=st_start($conn,$uid,$level,$q);$run=st_attempt($conn,$uid,$token);
  }
  $safe=array_flip(['opciones','pregunta','referencia','difficulty','is_wisdom_challenge']);
  return st_public_run($conn,$uid,$cfg,$run)+['attempt'=>$token,'questions'=>array_map(fn($q)=>array_intersect_key($q,$safe),$run['questions']),
   'config'=>$cfg,'guide'=>st_guide($conn,$p,$cfg,'bag')];
 });
 echo st_json($out);
}catch(Throwable $e){http_response_code(409);echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'No pudimos abrir este intento.']);}

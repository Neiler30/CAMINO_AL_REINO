<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
require_once __DIR__.'/stories.php';

// Preview modes belong to one signed-in admin. They never alter story_settings or readings.
function st_map_request(mysqli $db,int $uid,array $d):array{
 $action=$d['action'];
 $mode=$_SESSION['story_map'][$uid]??'normal';
 if($action!=='map'||$mode!=='normal'){
  if(!auth_is_admin($db)){
   unset($_SESSION['story_map'][$uid]);
   if($action!=='map')throw new DomainException('Solo administradores.',403);
   $mode='normal';
  }
 }
 if($action==='mapMode'){
  $mode=$d['modeId']??null;
  st_check(in_array($mode,['normal','all','none'],true),'Vista no válida.');
  $_SESSION['story_map'][$uid]=$mode;
  return ['modeId'=>$mode];
 }
 if($action==='mapPreview'){
  st_check($mode==='all'&&is_string($d['id']??null),'Activa la vista de prueba.');
  $row=st_one($db,"SELECT id,script FROM story_editions WHERE id=? AND state='published'",[$d['id']]);
  st_check($row&&$row['id']===$d['id'],'Encuentro no disponible.');
  require_once __DIR__.'/story_studio.php';
  $s=json_decode($row['script'],true,512,JSON_THROW_ON_ERROR);
  $guide=st_narrator($db,st_player($db,$uid));
  return ['script'=>$s,'guide'=>$guide,'landscape'=>st_landscape($s['scene']),
   'actor'=>st_actor($s,true),'files'=>array_values(array_filter(st_files($s),fn($f)=>$f['guide']===$guide['id']))];
 }
 if($mode==='normal')return ['modeId'=>$mode]+st_journal($db,$uid);
 $items=[];
 if($mode==='all'){
  foreach(st_rows($db,"SELECT id,level_id,script FROM story_editions WHERE state='published' ORDER BY level_id") as $row){
   $s=json_decode($row['script'],true,512,JSON_THROW_ON_ERROR);
   $items[]=['id'=>$row['id'],'level'=>(int)$row['level_id'],'side'=>$s['side'],
    'available'=>true,'done'=>false,'actor'=>st_actor($s,false)];
  }
 }
 return ['modeId'=>$mode,'list'=>$items,'config'=>st_settings($db)];
}

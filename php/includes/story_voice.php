<?php
declare(strict_types=1);
// Each path belongs to one narrator. Missing recordings never fall back to another speaker.
const ST_GUIDES=['peregrino','peregrina'];
const ST_SCENES=['ark'=>'El arca','canaan'=>'Tiendas de Canaán','egypt'=>'Egipto','bush'=>'La zarza','sinai'=>'El becerro en el Sinaí','tent'=>'El tabernáculo','terrace'=>'Terraza','hall'=>'Salón','shelf'=>'Biblioteca'];
function st_landscape(string $key):string{
 return in_array($key,['terrace','hall','shelf'],true)?"imgs/mobile/achievements/$key-v1.webp":"imgs/mobile/stories/$key-v2.webp";
}
function st_narrator_info(string $id):array{
 return ['id'=>$id,'name'=>ucfirst($id),'portrait'=>character_asset($id,'portrait'),'poster'=>character_asset($id)];
}
// Request-local registry. Clients receive only the selected published recording.
function st_recordings(?mysqli $db=null):array{
 static $clips=[];
 if($db)$clips=tour_live($db);
 return $clips;
}
function st_narrator(mysqli $db,array $p):array{
 st_recordings($db);
 $settings=campaign_settings($db);
 $id=campaign_guide_id($db,(int)$p['id'],$p['sexo']??'',$settings['opening']['guide']);
 return st_narrator_info($id)+['choose'=>!campaign_sex_guide($p['sexo']??''),'enabled'=>(bool)$settings['flags']['voice'],'volume'=>($settings['mix']['voice']??100)/100];
}
function st_choose(mysqli $db,int $uid,string $id):array{
 return st_tx($db,$uid,function($p)use($db,$uid,$id){
  st_check(in_array($id,ST_GUIDES,true)&&!campaign_sex_guide($p['sexo']??''));
  ach_q($db,'INSERT INTO campaign_guide_preferences(user_id,guide) VALUES(?,?) ON DUPLICATE KEY UPDATE guide=VALUES(guide)',[$uid,$id]);
  return ['narrator'=>st_narrator($db,$p)];
 });
}
function st_valid_file($file):bool{return is_string($file)&&preg_match('/^[a-z0-9_-]{1,65}\.mp3$/D',$file);}
function st_clip(string $path,string $guide,string $text):array{
 $source=$path;
 $code='clip-'.substr(hash('sha256',$path),0,40);
 $live=st_recordings()[$code]??null;
 $outdated=$live&&($live['text']??null)!==$text;
 if($live)$path=$live['src']??'';
 $full=__DIR__.'/../../'.$path;
 return compact('code','source','outdated','guide','text')+['path'=>$path?:$source,'exists'=>!$outdated&&$path!==''&&is_file($full)&&filesize($full)>0];
}
function st_voice(array $s,int $i,string $guide,string $slot='audio'):array{
 $line=$s['steps'][$i];
 $text=$line[['audio'=>'text','yesAudio'=>'yes','noAudio'=>'no'][$slot]]??'';
 $text=str_replace('{player_name}','viajero',$text);
 $kind=['yesAudio'=>'correcta','noAudio'=>'incorrecta'][$slot]??$line['kind'];
 $custom=$line['voices'][$guide][$slot]??'';
 $folder=$s['id'];
 if(!empty($custom)&&st_valid_file($custom)){
  $name=$custom;
  if(str_starts_with($name,'comun_'))$folder='_comunes';
 }elseif($kind==='despedida'){
  $folder='_comunes';$name='despedida_'.substr(hash('sha256',$text),0,10).'.mp3';
 }else{
  $name=($i+1).'_'.$kind.'_'.substr(hash('sha256',$text),0,8).'.mp3';
 }
 return st_clip("sonidos/dialogos/encuentros/$guide/$folder/$name",$guide,$text);
}
function st_gift_voice(array $s,string $guide):?array{
 $key=$s['reward'];
 if($key==='none')return null;
 $n=$s['amount'];
 $text=match($key){
  'wisdom'=>"¡Lo lograste! Ganaste $n puntos de Sabiduría. ¡Sigamos nuestra aventura!",
  'half'=>'¡Conseguiste una ayuda cincuenta y cincuenta! Podrás descartar dos opciones incorrectas en una pregunta difícil.',
  'shield'=>'¡Ganaste un escudo protector! Actívalo antes de responder para proteger una vida si te equivocas.',
  'heart'=>'¡Ganaste una segunda oportunidad! Úsala para recuperar una vida antes de terminar el nivel.',
  'hint'=>'¡Conseguiste un pergamino de Sabiduría! Ábrelo en una pregunta con pista para descubrir por dónde empezar.'
 };
 $name=$key==='wisdom'?"wisdom_$n":$key;
 return st_clip("sonidos/dialogos/encuentros/$guide/_comunes/premio_$name.mp3",$guide,$text);
}
function st_gift(array $s,array $narrator,?string $prize):?array{
 if(!$prize)return null;
 $f=st_gift_voice($s,$narrator['id']);
 return ['text'=>$f['text'],'audio'=>$f['exists']&&$narrator['enabled']?$f['path']:null];
}

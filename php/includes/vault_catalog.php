<?php
declare(strict_types=1);
require_once __DIR__.'/stories.php';
require_once __DIR__.'/vault_draw.php';
const WT_ART='imgs/mobile/vault/';
const WT_TIERS=['common','uncommon','rare','epic','legendary'];
const WT_KINDS=['frame','title','backdrop','effect','plate','banner','stars','clan','benefit','boost','arrival','emblem','ornament'];
require_once __DIR__.'/appearance.php';
const WT_LIVE=['stars','frame','title','backdrop','effect','boost','benefit'];
const WT_SOUNDS=['hallEnter','hallAir','smithEnter','smithAir','pedestal','materialize','chest','key','forge','gather','form','obtain','fly','insert','turn','unlock','shake','common','uncommon','rare','epic','legendary','reveal','character','benefit','update'];
function wt_cast():array{
 return array_column(array_filter(character_catalog(true),fn($c)=>$c['requirement']['type']==='treasure'),null,'id');
}
function wt_defaults():array{
 $families=[];$items=[];$editions=[];
 $names=['Caminante','Explorador','Sabio','Escribas','Reino'];
 $frames=['Olivo','Madera antigua','Bronce','Sendero','Oasis','Plata','Cedros del Líbano','Pergamino','Oro de Ofir','Murallas de Jerusalén','Zafiro','Corona de laurel','Llama de sabiduría','Amatista','Firmamento','Resplandor','Corona de Salem','Luz del Reino','Eternidad','Gloria dorada'];
 $titles=['Caminante del alba','Joven explorador','Viajero del desierto','Semilla de esperanza','Amigo del Camino','Explorador de Salem','Buscador de tesoros','Guardián del pergamino','Custodio de la historia','Heredero de la promesa','Luz del sendero','Viajero de los siglos','Guardián de los misterios','Maestro de los pergaminos','Centinela del Reino','Cronista de las Escrituras','Heredero de Sabiduría','Custodio del Reino','Portador de luz','Viajero de la eternidad'];
 $add=function($id,$kind,$name,$family,$desc,$asset='',$live=false,$factor=1,$minutes=0)use(&$items){
  $items[$id]=compact('kind','name','family','desc','asset','factor','minutes')+['state'=>$live?'published':'planned','scope'=>$kind==='clan'?'clan':'personal','source'=>'Tesoros'];
 };
 foreach($frames as $i=>$name)$add("frame$i",'frame',$name,intdiv($i,4),"Decora tu avatar con el marco $name.",WT_ART."frame$i.svg",in_array($i,[0,4,8,14,17]));
 foreach($titles as $i=>$name)$add("title$i",'title',$name,intdiv($i,4),"Luce «{$name}» bajo tu nombre en el perfil y el HUD.",WT_ART.'title.svg',in_array($i,[0,6,8,16]));
 foreach([[1.5,30],[2,30],[2,120],[3,15]] as $i=>[$m,$mins])$add("elixir$i",'boost',"XP ×$m · $mins min",$i+1,"Multiplica la XP ganada al superar niveles durante $mins minutos. El reloj sigue al salir.",WT_ART.'elixir.webp',true,$m,$mins);
 foreach(['Espíritu de aprendizaje','Discípulo perseverante','Mente sabia','Sabiduría extraordinaria'] as $i=>$name){
  $m=[1.1,1.25,1.5,2][$i];$add("perk$i",'benefit',$name,$i+1,"XP de campaña ×$m permanente. Se aplica el mayor beneficio.",WT_ART.'benefit.svg',true,$m);
 }
 $add('oasis','backdrop','Jardín del oasis',1,'Cambia el paisaje de tu perfil.','imgs/mobile/world/v4/genesis-dawn-v1.webp',true);
 $add('sky','effect','Lluvia del firmamento',3,'Estrellas azules y doradas al superar niveles.',WT_ART.'effect.svg',true);
 foreach(['skyline'=>['backdrop','Horizonte celestial'],'eternal'=>['effect','Destellos de eternidad'],'weekly'=>['benefit','Provisión semanal'],'extra'=>['benefit','Provisión extraordinaria'],'pack'=>['benefit','Mochila ampliada'],'royalpack'=>['benefit','Mochila del Reino'],'plaque'=>['plate','Placa real'],'tribute'=>['banner','Homenaje de los siglos'],'temple'=>['backdrop','Templo restaurado'],'beacon'=>['effect','Luz del Reino'],'stars'=>['stars','Estrellas de cristal'],'arrival'=>['arrival','Entrada real'],'emblem'=>['emblem','Emblema antiguo'],'ornament'=>['ornament','Hojas del Reino']] as $id=>[$kind,$n])$add($id,$kind,$n,4,'Diseño pendiente de producción.');
 foreach(['Estandarte','Emblema','Fondo','Ornamento','Marco colectivo','Título colectivo','Potenciador de XP'] as $i=>$n)$add("clan$i",'clan',$n.' de clan',4,'Transferencia al clan pendiente de implementación.');
 $edition=function($id,$name,$family,$rewards,$unique=true,$live=false)use(&$editions){
  $editions[$id]=compact('name','family','rewards','unique')+['state'=>$live?'published':'planned','desc'=>$unique?'Una pieza de colección para tu aventura.':'Provisiones para los próximos desafíos.','minLevel'=>1,'minXp'=>0,'limit'=>$unique?1:0,'wait'=>$unique?0:1440,'start'=>'','end'=>'','art'=>$family,'sound'=>WT_TIERS[$family],'motion'=>$family];
 };
 foreach($names as $i=>$name){
  $families[]=['name'=>$name,'key'=>['Bronce','Plata','Oro','Épica','Legendaria'][$i],'price'=>[50,150,350,750,2000][$i],'tier'=>WT_TIERS[$i],'enabled'=>true,'minLevel'=>1,'art'=>$i,'motion'=>$i,'sound'=>'obtain'];
  $edition("supply$i",['Provisiones del Caminante','Equipaje del Explorador','Provisiones del Sabio','Reserva de los Escribas','Provisiones del Reino'][$i],$i,[
   ['half'=>1,'hint'=>1,'xp'=>25],['half'=>2,'hint'=>2,'shield'=>1,'elixir0'=>1],
   ['half'=>3,'hint'=>3,'heart'=>1,'shield'=>1,'elixir1'=>1],['half'=>5,'hint'=>5,'heart'=>3,'shield'=>3,'elixir2'=>1],
   ['half'=>10,'hint'=>10,'heart'=>8,'shield'=>8,'elixir3'=>1]
  ][$i],false,true);
  $edition("jewel$i",'Tesoro '.['del Olivo','del Oasis','de Ofir','del Firmamento','de la Luz del Reino'][$i],$i,[
   ['frame0'=>1,'title0'=>1],['frame4'=>1,'title6'=>1,'oasis'=>1],['frame8'=>1,'title8'=>1],['frame14'=>1,'sky'=>1],['frame17'=>1,'title16'=>1]
  ][$i],true,true);
 }
 $legend=[
 'melquisedec'=>['del Rey de Salem',['frame16'=>1,'title17'=>1,'perk3'=>1,'half'=>5,'hint'=>5,'heart'=>5,'shield'=>5]],
 'enoc'=>['de la Eternidad',['frame18'=>1,'title19'=>1,'skyline'=>1,'eternal'=>1]],
 'matusalen'=>['de los Siglos',['extra'=>1,'title11'=>1,'tribute'=>1]],
 'josias'=>['de la Reforma',['frame19'=>1,'plaque'=>1,'points'=>50,'clan0'=>1]],
 'zorobabel'=>['de la Restauración',['royalpack'=>1,'temple'=>1,'half'=>5,'hint'=>5,'clan3'=>1]],
 'simeon_templo'=>['de la Esperanza',['frame17'=>1,'title18'=>1,'beacon'=>1,'shield'=>5]]
 ];
 foreach(wt_cast() as $id=>$c){
  [$name,$lot]=$legend[$id]??['de '.$c['name'],[]];
  $edition($c['requirement']['edition'],'Tesoro '.$name,array_search($c['rarity'],WT_TIERS,true),['cast_'.$id=>1]+$lot);
 }
 return ['families'=>$families,'items'=>$items,'editions'=>$editions,'cap'=>3,'campaign'=>true,'sounds'=>array_fill_keys(WT_SOUNDS,'')];
}
function wt_rules(mysqli $db):array{
 $r=st_one($db,'SELECT revision,config FROM vault_versions ORDER BY revision DESC LIMIT 1');
 $cfg=wt_series(['revision'=>(int)$r['revision']]+json_decode($r['config'],true,32,JSON_THROW_ON_ERROR));
 $cfg['sounds']+=array_fill_keys(WT_SOUNDS,'');return look_catalog($cfg);
}
function wt_asset(string $path):bool{
 return preg_match('~^imgs/mobile/[\w/-]+\.(?:webp|png|svg)$~D',$path)&&is_file(__DIR__.'/../../'.$path);
}
function wt_reasons(array $cfg,string $id,array $e,array $cast):array{
 $errors=[];$family=$cfg['families'][$e['family']];
 foreach(['chest'.$e['art'],'lid'.$e['art'],'base'.$e['art'],'lock'.$e['art'],'key'.$family['art']] as $file)if(!wt_asset(WT_ART.$file.'.webp'))$errors[]="Falta $file";
 if(!$family['enabled'])$errors[]='Llave deshabilitada';
 foreach($e['rewards']+($e['pool']??[]) as $k=>$qty){
  if(str_starts_with($k,'cast_')){
   $c=$cast[substr($k,5)]??null;
   if(!$c||!$c['published']||!character_ready($c)||$c['requirement']['edition']!==$id||WT_TIERS[$e['family']]!==$c['rarity'])$errors[]='Personaje pendiente o ajeno a la edición';
  }elseif(!in_array($k,[...GP_ITEMS,'xp','points','sabiduria'],true)){
   $p=$cfg['items'][$k]??null;
   if(!$p||$p['state']!=='published'||!wt_asset($p['asset']))$errors[]='Pendiente · '.($p['name']??$k);
  }
 }
 return $errors;
}

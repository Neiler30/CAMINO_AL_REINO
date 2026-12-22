<?php
declare(strict_types=1);
require_once __DIR__.'/vault_admin.php';

function look_report(mysqli $db):array{
 $cfg=wt_rules($db);$items=[];$owned=[];$worn=[];
 foreach(st_rows($db,"SELECT kind,item_key,COUNT(*) n FROM achievement_inventory WHERE kind IN ('title','frame','backdrop','stars','effect') GROUP BY kind,item_key") as $r)
  $owned[$r['kind']][$r['item_key']]=(int)$r['n'];
 foreach(st_rows($db,"SELECT title,COUNT(*) n FROM users WHERE title IS NOT NULL GROUP BY title") as $r)$worn['title'][$r['title']]=(int)$r['n'];
 foreach(['frame','backdrop','stars','effect'] as $k)
  foreach(st_rows($db,"SELECT JSON_UNQUOTE(JSON_EXTRACT(equipment,'$.$k')) item,COUNT(*) n FROM vault_users GROUP BY item") as $r)
   if($r['item'])$worn[$k][$r['item']]=(int)$r['n'];
 foreach($cfg['items'] as $id=>$p)if(isset($p['lookVersion'])){
  $k=$p['kind'];$key=look_key($id,$p);
  $items[$id]=$p+['owned'=>$owned[$k][$key]??0,'equipped'=>$worn[$k][$key]??0];
 }
 return ['items'=>$items,'goals'=>LOOK_GOALS,'motions'=>LOOK_MOTIONS,'revision'=>$cfg['revision'],'history'=>st_rows($db,"SELECT actor,reason,created FROM vault_audit WHERE changes LIKE '%\"appearance\"%' ORDER BY id DESC LIMIT 12")];
}

// El cliente convierte las transparencias a PNG RGBA8. Se valida el canal alfa
// también en XAMPP sin GD y se conservan únicamente los bloques necesarios.
function look_png(string $data,int $w,int $h,string $kind):string{
 $pos=8;$idat='';$header='';$end=false;
 while($pos+12<=strlen($data)){
  $size=unpack('N',substr($data,$pos,4))[1];$tag=substr($data,$pos+4,4);
  st_check($size<=strlen($data)-$pos-12);
  $chunk=substr($data,$pos+8,$size);
  st_check(hash('crc32b',$tag.$chunk,true)===substr($data,$pos+8+$size,4),'PNG dañado.');
  if($tag==='IHDR'){
   st_check($pos===8&&$size===13&&substr($chunk,8)==="\x08\x06\0\0\0",'Usa PNG RGBA de 8 bits.');
   $header=substr($data,0,33);
  }elseif($tag==='IDAT')$idat.=$chunk;
  elseif($tag==='IEND'){$end=true;break;}
  else st_check(in_array($tag,['sRGB','gAMA','pHYs','cHRM','iCCP','cICP'],true),'PNG animado o no compatible.');
  $pos+=$size+12;
 }
 $stride=$w*4+1;$len=$stride*$h;
 $pixels=@gzuncompress($idat,$len);
 st_check($header&&$end&&$pos+12===strlen($data)&&is_string($pixels)&&strlen($pixels)===$len,'Imagen incompleta.');
 $line=array_fill(0,$w,0);$opaque=$clear=0;
 for($y=0;$y<$h;$y++){
  $i=$stride*$y;$filter=ord($pixels[$i]);$l=$ul=0;
  st_check($filter<=4);
  for($x=0;$x<$w;$x++){
   $u=$line[$x];
   if($filter===4){
    $a=abs($u-$ul);$b=abs($l-$ul);$c=abs($l+$u-2*$ul);
    $base=$a<=$b&&$a<=$c?$l:($b<=$c?$u:$ul);
   }else $base=match($filter){0=>0,1=>$l,2=>$u,3=>($l+$u)>>1};
   $l=$line[$x]=($base+ord($pixels[$i+4+4*$x]))&255;$ul=$u;
   if($l<8)$clear++;if($l>200)$opaque++;
   if(($x===0||$x===$w-1)&&($y===0||$y===$h-1))st_check($l<8,'Deja las esquinas transparentes.');
   if($kind==='frame'&&($x-$w/2)**2+($y-$h/2)**2<($w*.2)**2)st_check($l<5,'Deja transparente el centro del marco.');
  }
 }
 st_check($clear>$w*$h*.02&&$opaque>$w*$h*.05,'Falta transparencia o contenido visible.');
 return $header.pack('N',strlen($idat)).'IDAT'.$idat.hash('crc32b','IDAT'.$idat,true).substr($data,-12);
}
function look_art(string $data,string $kind):string{
 st_check(strlen($data)<=2097152&&!str_contains(strtolower($data),'<?php'),'Archivo demasiado grande o no válido.');
 $size=@getimagesizefromstring($data);st_check($size,'Elige una imagen válida.');[$w,$h,$type]=$size;
 st_check($w<=1920&&$h<=1200&&$w>=128&&$h>=64,'Dimensiones fuera del intervalo.');
 if($kind==='backdrop'){
  st_check($type===IMAGETYPE_WEBP&&$w>=600&&$h>=360&&$w>$h&&substr($data,8,4)==='WEBP'&&unpack('V',substr($data,4,4))[1]+8===strlen($data),'Se requiere un paisaje WebP sin animación.');
  // Chromium puede envolver el fotograma en VP8X + un perfil ICC.
  $pos=12;$order=[];$frame='';
  while($pos+8<=strlen($data)){
   $tag=substr($data,$pos,4);$order[]=$tag;
   $n=unpack('V',substr($data,$pos+4,4))[1];$len=8+$n+($n%2);
   st_check($pos+$len<=strlen($data)&&in_array($tag,['VP8X','ICCP','VP8 '],true),'WebP no válido.');
   if($tag==='VP8X')st_check($n===10&&ord($data[$pos+8])===32,'Se requiere un paisaje opaco sin animación.');
   if($tag==='VP8 ')$frame=substr($data,$pos,$len);
   $pos+=$len;
  }
  st_check($pos===strlen($data)&&in_array($order,[['VP8 '],['VP8X','ICCP','VP8 ']],true),'Solo se admite un fotograma.');
  $clean='RIFF'.pack('V',strlen($frame)+4).'WEBP'.$frame;
  $actual=@getimagesizefromstring($clean);
  st_check($actual&&$actual[0]===$w&&$actual[1]===$h,'Dimensiones WebP no válidas.');
  return $clean;
 }
 st_check($type===IMAGETYPE_PNG&&($kind==='title'?($w>=320&&$w/$h>=3&&$w/$h<=7):($w===$h&&$w<=1024)),'Los marcos, las estrellas y los efectos son cuadrados. Las cintas deben medir entre 3 y 7 veces su altura.');
 return look_png($data,$w,$h,$kind);
}
function look_publish(mysqli $db,int $actor,array $in,?string $bytes):array{
 st_check(st_one($db,'SELECT id FROM users WHERE id=? AND is_admin=1 AND suspended=0 AND is_test=0',[$actor]),'Solo administradores.');
 $id=$in['code']??'';$kind=$in['kind']??'';
 st_check(is_string($id)&&preg_match('/^[a-z][a-z0-9_]{1,30}$/D',$id)&&!in_array($id,['reset','constructor','prototype','__proto__'],true)&&isset(LOOK_DIR[$kind]),'Revisa el identificador y la categoría.');
 $cfg=wt_rules($db);$prior=$cfg['items'][$id]??null;
 st_check($cfg['revision']===($in['revision']??0)&&(!$prior||isset($prior['lookVersion'])&&$prior['kind']===$kind),'Id ocupado, categoría distinta o catálogo desactualizado.');
 st_check($id!==THANKS_KEY&&($in['goal']??'')!=='gratitude'&&!thanks_reserved($in['name']??''),'Edición limitada protegida.');
 $p=$prior??['lookVersion'=>1,'kind'=>$kind,'factor'=>1,'minutes'=>0,'scope'=>'personal'];
 $reason=gp_text($in['reason'],180);
 $p['name']=gp_text($in['name'],42);$p['desc']=gp_text($in['desc'],260);$p['family']=gp_int($in['family'],0,4);
 $p['state']=!empty($in['active'])?'published':'disabled';
 $p['goal']=$in['goal'];$p['target']=gp_int($in['target'],1,10000);
 st_check(isset(LOOK_GOALS[$p['goal']]),'Procedencia no válida.');
 if($p['goal']==='pass'&&$p['state']==='published'){
  $slot=$p['target']-1;
  st_check(isset(gp_config($db)['pass'][$slot]),'Indica el número de una meta existente del Pase, empezando en 1.');
  $other=look_pass_slots($cfg)[$slot]??$id;
  st_check($other===$id,'Esta meta ya entrega '.$cfg['items'][$other]['name'].'. Cambia primero su origen.');
 }

 if($p['goal']==='legacy')st_check(($prior['goal']??null)==='legacy','Reserva esta opción para títulos de Logros.');
 if($p['state']==='disabled')foreach($cfg['editions'] as $edition){
  if($edition['state']==='published')st_check(!isset($edition['pool'][$id])&&!isset($edition['rewards'][$id]),'Antes de retirar la pieza, sustitúyela en el cofre '.$edition['name'].'.');
 }
 $p['source']=gp_text($in['source'],100,true)?:LOOK_GOALS[$p['goal']];
 if($kind==='effect'){
  $p['motion']=$in['motion']??'';
  st_check(is_string($p['motion'])&&isset(LOOK_MOTIONS[$p['motion']]),'Elige un movimiento para el efecto.');
 }
 if($kind==='title'){
  $p['inventory']??=$p['name'];
  if($bytes)$p['lettered']=($in['lettered']??false)===true;
  elseif(!empty($prior['lettered'])&&$p['name']!==$prior['name']){
   // La versión sin letras conserva la edición de nombres de la colección original.
   $blank="imgs/mobile/appearance/titles/$id.png";
   st_check($prior['asset']==="imgs/mobile/appearance/titles/named/$id.png"&&wt_asset($blank),'Sube la ilustración con el nuevo nombre.');
   $p['lettered']=false;$p['asset']=$blank;
  }
  st_check(in_array($in['font'],['round','bold','serif'],true)&&preg_match('/^#[a-fA-F0-9]{6}$/D',$in['ink']));
  $p['font']=$in['font'];$p['ink']=$in['ink'];
 }
 st_check($bytes||$prior,'Elige un archivo para la nueva pieza.');
 if($bytes){
  $bytes=look_art($bytes,$kind);
  foreach($cfg['items'] as $key=>$item){
   if($id!==$key&&isset($item['lookVersion'])&&wt_asset($item['asset']))
    st_check(hash_file('sha256',__DIR__.'/../../'.$item['asset'])!==hash('sha256',$bytes),'Ya hay otra pieza que usa esta imagen.');
  }
  $p['asset']='imgs/mobile/appearance/'.LOOK_DIR[$kind].'/'.$id.'-'.substr(hash('sha256',$bytes),0,20).($kind==='backdrop'?'.webp':'.png');
  $file=__DIR__.'/../../'.$p['asset'];
  if(!is_file($file))st_check(file_put_contents($file,$bytes,LOCK_EX)===strlen($bytes),'No se pudo guardar la imagen.');
 }
 $cfg['items'][$id]=$p;
 wt_admin($db,$actor,['action'=>'publish','reason'=>$reason,'revision'=>$cfg['revision'],'cfg'=>$cfg,'op'=>bin2hex(random_bytes(16)),'confirm'=>'APLICAR'],['id'=>$id,'before'=>$prior,'after'=>$p]);
 return look_report($db);
}

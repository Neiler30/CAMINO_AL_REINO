<?php
// CLI only. Pass the directory of original PNG sheets; see docs/APARIENCIA.md.
if (PHP_SAPI!=='cli')exit;
$root=__DIR__.'/../imgs/mobile/appearance/';
$data=json_decode(file_get_contents(__DIR__.'/../data/appearance.json'),true);
$dirs=['frame'=>'frames','title'=>'titles','stars'=>'victory-stars','backdrop'=>'backgrounds','effect'=>'effects'];
$source=json_decode(file_get_contents(__DIR__.'/../docs/appearance-sources.json'),true);
function clear_canvas($w,$h){
 $im=imagecreatetruecolor($w,$h);imagealphablending($im,false);imagesavealpha($im,true);
 imagefill($im,0,0,0x7f000000);return $im;
}
foreach($source as $key=>$entry){
 if(isset($argv[2])&&$argv[2]!==$key)continue;
 $file=$argv[1].'/'.$entry['file'];
 if(!is_file($file))throw new RuntimeException($file);
 $im=imagecreatefrompng($file);$w=imagesx($im);$h=imagesy($im);
 [$kind,$cols,$rows,$offset]=match(true){
  $key==='effects'=>['effect',4,2,0],$key==='frames'=>['frame',5,4,0],$key==='stars'=>['stars',5,2,0],
  str_starts_with($key,'title'),str_starts_with($key,'named')=>['title',2,5,10*(int)substr($key,-1)],
  default=>['backdrop',2,2,4*(int)substr($key,-1)]
 };
 $dir=$root.$dirs[$kind].(isset($entry['cuts'])?'/named':'');if(!is_dir($dir))mkdir($dir,0755,true);
 $keys=array_keys(array_filter($data,fn($p)=>$p['kind']===$kind));
 for($i=0;$i<$cols*$rows;$i++){
  $r=intdiv($i,$cols);$c=$i%$cols;$id=$keys[$offset+$i];
  $x=round($w*$c/$cols);$y=round($h*$r/$rows);
  $dw=round($w*($c+1)/$cols)-$x;$dh=round($h*($r+1)/$rows)-$y;
  if($kind==='backdrop'){
   $tile=imagecrop($im,['x'=>$x+4,'y'=>$y+4,'width'=>$dw-8,'height'=>$dh-8]);
   if(!imagewebp($tile,"$dir/$id.webp",87))throw new RuntimeException("No se pudo escribir $id");continue;
  }
  if($kind==='frame'){
   // Separaciones medidas en la lámina original de 1402 × 1122.
   $cuts=[[0,280,561,835,1113,1402],[0,280,558,834,1112,1402],[0,277,559,832,1112,1402],[0,283,557,833,1113,1402]][$r];
   $x=$cuts[$c];$dw=$cuts[$c+1]-$x;
   $cuts=[0,280,554,821,1112];
   $y=$cuts[$r];$dh=$cuts[$r+1]-$y;
  }
  if($kind==='stars'){$y+=round($dh*.08);$dh=round($dh*.84);}
  if($kind==='title'){
   $cuts=['title0'=>[0,202,404,597,793,992],'title1'=>[0,197,387,577,780,992],'title2'=>[0,218,413,601,800,992],'title3'=>[0,200,387,580,780,992]];
   if(isset($entry['cuts']))$cuts[$key]=$entry['cuts'];
   $y=round($cuts[$key][$r]*$h/end($cuts[$key]));$dh=round($cuts[$key][$r+1]*$h/end($cuts[$key]))-$y;
  }
  // Trim nearly invisible outer padding and isolate the frame's transparent opening.
  $tile=clear_canvas($dw,$dh);imagecopy($tile,$im,0,0,$x,$y,$dw,$dh);
  $left=$dw;$top=$dh;$right=$bottom=0;
  for($v=0;$v<$dh;$v++)for($u=0;$u<$dw;$u++){
   $alpha=imagecolorat($tile,$u,$v)>>24;
   $radius=hypot(($u+.5)/$dw-.5,($v+.5)/$dh-.5);
   if($alpha>=116||($kind==='frame'&&($radius<.202||($id==='frame12'&&$v<10&&abs($u/$dw-.5)>.038)))){imagesetpixel($tile,$u,$v,0x7f000000);continue;}
   if($alpha<65){$left=min($left,$u);$right=max($right,$u);$top=min($top,$v);$bottom=max($bottom,$v);}
  }
  if($kind==='frame'){
   // Mantener un margen transparente uniforme alrededor del anillo.
   $left=max(0,$left-2);$top=max(0,$top-2);$right=min($dw-1,$right+2);$bottom=min($dh-1,$bottom+2);
  }
  $sw=$right-$left+1;$sh=$bottom-$top+1;
  $limit=['frame'=>256,'stars'=>288,'title'=>512,'effect'=>224][$kind];
  $scale=min(1,$limit/max($sw,$sh));$nw=round($sw*$scale);$nh=round($sh*$scale);
  $side=max($nw,$nh)+4;
  $out=clear_canvas($side,$kind==='title'?$nh+4:$side);
  imagecopyresampled($out,$tile,intdiv($side-$nw,2),intdiv(imagesy($out)-$nh,2),$left,$top,$nw,$nh,$sw,$sh);
  if(!imagepng($out,"$dir/$id.png",9))throw new RuntimeException("No se pudo escribir $id");
 }
 echo "$key $w x $h\n";
}

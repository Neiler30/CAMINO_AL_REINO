<?php
declare(strict_types=1);
function tour_bytes(string $v):int{
    $n=(int)$v;
    return $n<=0?PHP_INT_MAX:$n*match(strtolower(substr(trim($v),-1))){'g'=>1073741824,'m'=>1048576,'k'=>1024,default=>1};
}
function tour_limit():int{
    return max(0,min(10000000,(int)(getenv('CAR_GUIDE_MAX_BYTES')?:8000000),tour_bytes(ini_get('upload_max_filesize')),tour_bytes(ini_get('post_max_size'))-32768));
}
// MPEG-1/2/2.5 Layer III. Verify every frame, including VBR, not just the ID3 header.
function tour_duration(string $path):float{
    $s=file_get_contents($path);$size=strlen($s);$i=0;$ms=0;
    if(substr($s,0,3)==='ID3'&&$size>=10){
        for($p=6;$p<10;$p++){
            $byte=ord($s[$p]);if($byte>127)return 0;
            $i=$i*128+$byte;
        }
        $i+=10;
    }
    if($size>=128&&substr($s,-128,3)==='TAG')$size-=128;
    while($i+4<=$size){
        $h=unpack('N',$s,$i)[1];$ver=($h>>19)&3;$bit=($h>>12)&15;$rate=($h>>10)&3;
        if(($h>>21)!==2047||$ver===1||(($h>>17)&3)!==1||!$bit||$bit===15||$rate===3)return 0;
        $speed=($ver===3?[0,32,40,48,56,64,80,96,112,128,160,192,224,256,320]:[0,8,16,24,32,40,48,56,64,80,96,112,128,144,160])[$bit];
        $hz=[44100,48000,32000][$rate]/($ver===3?1:($ver===2?2:4));
        $i+=(int)floor(($ver===3?144000:72000)*$speed/$hz)+(($h>>9)&1);
        $ms+=($ver===3?1152:576)/$hz;
    }
    return $i===$size?round($ms,2):0;
}
function tour_folder(string $actor):string{
    if(!in_array($actor,TOUR_ACTORS,true))throw new DomainException('Voz desconocida.');
    $folder=__DIR__.'/../../sonidos/dialogos/'.$actor.'/ediciones';
    if(!is_dir($folder)&&!@mkdir($folder,0755,true)&&!is_dir($folder))throw new DomainException('Sin permiso para crear la carpeta de audio.');
    return $folder;
}
function tour_writable(string $actor):bool{
    try{
        $file=tour_folder($actor).'/.check-'.bin2hex(random_bytes(8));
        return @file_put_contents($file,'ok')===2&&@unlink($file);
    }catch(Throwable){return false;}
}
function tour_store(array $f,string $actor,string $id,?string $encounter=null):string{
    if(!in_array($actor,TOUR_ACTORS,true))throw new DomainException('Narrador desconocido.');
    if(($f['error']??1)!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name'])||!preg_match('/^[a-z0-9_]+$/D',$id))throw new DomainException('Carga incompleta. Revisa el tamaño máximo del servidor.');
    $p=$f['tmp_name'];
    if(strtolower(pathinfo($f['name'],PATHINFO_EXTENSION))!=='mp3'||filesize($p)>tour_limit()||filesize($p)<512)throw new DomainException('Selecciona un MP3 dentro del límite.');
    if(class_exists('finfo')&&!in_array((new finfo(FILEINFO_MIME_TYPE))->file($p),['audio/mpeg','audio/mp3'],true))throw new DomainException('El formato de audio no es MP3.');
    if(stripos(file_get_contents($p),'<?php')!==false||tour_duration($p)<0.25)throw new DomainException('MP3 inválido, incompleto o demasiado corto.');
    $hash=hash_file('sha256',$p);
    $name=$actor.'_'.$id.'.mp3';
    $relative="sonidos/dialogos/$actor/ediciones/$hash";
    if($encounter!==null){
        if(!preg_match("~^sonidos/dialogos/encuentros/$actor/([a-z0-9_-]{2,60})/([a-z0-9_-]{1,65}\\.mp3)$~D",$encounter,$parts))throw new DomainException('Ruta de encuentro no válida.');
        $name=$parts[2];
        $relative=dirname($encounter)."/ediciones/$hash";
    }
    $dir=dirname(__DIR__,2).'/'.$relative;
    if(!is_dir($dir)&&!@mkdir($dir,0755,true)&&!is_dir($dir))throw new DomainException('No hay permiso de almacenamiento.');
    $dest=$dir.'/'.$name;
    if(!is_file($dest)&&!@move_uploaded_file($p,$dest)||!is_file($dest)||hash_file('sha256',$dest)!==$hash)throw new DomainException('No se pudo guardar el MP3. Se conserva la edición anterior.');
    return "$relative/$name";
}

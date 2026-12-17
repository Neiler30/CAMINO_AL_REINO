<?php
declare(strict_types=1);
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/campaign.php';
require_once __DIR__.'/../php/includes/guide_audio.php';
header_remove('Access-Control-Allow-Origin');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
ini_set('display_errors','0');
$uid=(int)($_SESSION['user_id']??0);
if(!$uid||!auth_is_admin($conn)){http_response_code(403);exit('{"error":"Acceso administrativo requerido."}');}
if($_SERVER['REQUEST_METHOD']!=='POST'||!campaign_csrf_ok()){http_response_code(403);exit('{"error":"Sesión caducada o solicitud demasiado grande."}');}
function studio_expect(bool $result,string $error='Revisa los campos del tutorial.'):void{
    if(!$result)throw new DomainException($error);
}
function studio_pick(string $field,array $allowed):string{
    $value=$_POST[$field]??'';
    studio_expect(in_array($value,$allowed,true));
    return $value;
}
function studio_view(mysqli $db,array $base,array $cfg):array{
    $rows=array_column($db->query("SELECT * FROM campaign_guide_editions WHERE cue<>'_existing' AND cue NOT LIKE 'clip-%'")->fetch_all(MYSQLI_ASSOC),null,'cue');
    $tours=[];$meta=[];$targets=[];
    foreach($base as $key=>$initial){
        $row=$rows[$key]??[];
        $live=isset($row['live'])?json_decode($row['live'],true):$initial;
        $t=isset($row['draft'])?json_decode($row['draft'],true):$live;
        $t['revision']=(int)($row['revision']??0);
        $t['published']=tour_active($cfg,$key,$live);
        $t['draft']=isset($row['draft']);
        $t['issues']=[];
        if(empty($initial['native']))foreach($initial['steps'] as $s)$targets[$key][$s['target']]=$s['name'];
        foreach($t['steps'] as &$step){
            foreach(TOUR_ACTORS as $actor){
                $step['voices'][$actor]??=['text'=>$step['text']];
                $v=$step['voices'][$actor];$src=$v['src']??null;
                if(!$src)continue;
                $file=__DIR__.'/../'.$src;
                if(!is_file($file)||!is_readable($file)){$t['issues'][]='Archivo ausente · '.$step['id'];continue;}
                $meta[$src]=['size'=>filesize($file),'seconds'=>tour_duration($file),'date'=>date('Y-m-d H:i',filemtime($file))];
            }
        }
        unset($step);
        if(!array_filter($t['steps'],fn($s)=>$s['active']??true))$t['issues'][]='Sin pasos visibles';
        $tours[$key]=$t;
    }
    $log=$db->query("SELECT id,cue,operation,clip,created_at,actor_id FROM campaign_guide_log WHERE cue NOT LIKE 'clip-%' ORDER BY id DESC LIMIT 100")->fetch_all(MYSQLI_ASSOC);
    return compact('tours','meta','targets','log')+['cast'=>tour_cast(),'limit'=>tour_limit(),'upload'=>ini_get('upload_max_filesize'),'post'=>ini_get('post_max_size'),'write'=>array_map('tour_writable',TOUR_ACTORS)];
}
$tx=false;
try{
    $op=studio_pick('op',['list','save','upload','remove','publish','restore']);
    if($op==='list')tour_install($conn);
    $cfg=campaign_settings($conn);
    $base=tour_definitions()+tour_native($cfg);
    if($op!=='list'){
        $key=studio_pick('cue',array_keys($base));
        $actor=studio_pick('actor',TOUR_ACTORS);
        $conn->begin_transaction();$tx=true;
        $conn->prepare('INSERT IGNORE INTO campaign_guide_editions(cue) VALUES(?)')->execute([$key]);
        $q=$conn->prepare('SELECT * FROM campaign_guide_editions WHERE cue=? FOR UPDATE');
        $q->execute([$key]);$row=$q->get_result()->fetch_assoc();
        $revision=(int)$row['revision'];
        studio_expect((int)($_POST['revision']??-1)===$revision,'Otra pestaña guardó cambios. Recarga el estudio.');
        $initial=$base[$key];$live=$row['live'];
        $prior=$live??st_json($initial);
        $t=json_decode($row['draft']??$prior,true,512,JSON_THROW_ON_ERROR);
        $i=array_search($_POST['step']??'',array_column($t['steps'],'id'),true);
        studio_expect($i!==false,'Paso desconocido.');
        $s=&$t['steps'][$i];$id=$s['id'];$clip=$actor.'_'.$id;
        if($op==='restore'){
            $backup=$conn->prepare("SELECT previous_live FROM campaign_guide_log WHERE cue=? AND id=? AND operation='publish'");
            $backup->execute([$key,(int)($_POST['backup']??0)]);
            $saved=$backup->get_result()->fetch_column();
            studio_expect(is_string($saved),'Edición no disponible.');
            $t=json_decode($saved,true,512,JSON_THROW_ON_ERROR);
        }else{
            $text=trim((string)($_POST['text']??''));
            studio_expect($text!==''&&mb_strlen($text)<=800&&mb_check_encoding($text)&&!str_contains($text,'<'),'Usa entre 1 y 800 caracteres de texto plano.');
            $t['active']=($_POST['active']??'')==='1';
            if(empty($initial['native'])){
                $t['skip']=($_POST['skip']??'')==='1';
                $t['trigger']=studio_pick('trigger',['auto','manual']);
                $s['position']=studio_pick('position',['auto','above','below']);
                $s['pose']=studio_pick('pose',['welcome','point','cheer']);
                $s['animation']=studio_pick('animation',['idle','still']);
                $s['action']=studio_pick('action',['block','continue']);
                $s['advance']=studio_pick('advance',['manual','audio']);
                $s['target']=studio_pick('target',array_column($initial['steps'],'target'));
                $s['active']=($_POST['enabled']??'')==='1';
            }
            $v=&$s['voices'][$actor];$v['text']=$text;
            if($op==='remove')unset($v['src'],$v['recorded']);
            if($op==='upload'){
                $v['src']=tour_store($_FILES['audio']??[],$actor,$id);
                $v['recorded']=$text;
            }
            unset($s,$v);
            if(empty($initial['native'])){
                $position=(int)($_POST['order']??0)-1;
                studio_expect($position>=0&&$position<count($t['steps']));
                $moving=array_splice($t['steps'],$i,1);
                array_splice($t['steps'],$position,0,$moving);
            }
        }
        $draft=st_json($t);
        if($op==='publish'){
            $visible=array_filter($t['steps'],fn($s)=>$s['active']??true);
            studio_expect(!$t['active']||count($visible)>0,'Activa al menos un paso.');
            if($t['active']&&empty($_POST['textOnly']))foreach($visible as $s)foreach(TOUR_ACTORS as $a)
                studio_expect(!empty(tour_source($s,$a)['src']),'Hay voces pendientes o con texto modificado. Autoriza la publicación con texto para continuar.');
            $live=$draft;$draft=null;
        }
        $conn->prepare('UPDATE campaign_guide_editions SET draft=?,live=?,revision=revision+1 WHERE cue=?')->execute([$draft,$live,$key]);
        $conn->prepare('INSERT INTO campaign_guide_log(cue,actor_id,operation,clip,revision,previous_live) VALUES(?,?,?,?,?,?)')->execute([$key,$uid,$op,$clip,$revision+1,$op==='publish'?$prior:null]);
        $conn->commit();$tx=false;
    }
    echo st_json(studio_view($conn,$base,$cfg));
}catch(Throwable $e){
    if($tx)$conn->rollback();
    http_response_code($e instanceof DomainException?422:500);
    error_log('Estudio de tutoriales: '.$e->getMessage());
    echo json_encode(['error'=>$e instanceof DomainException?$e->getMessage():'No se pudo completar la operación. Comprueba la conexión y los permisos de almacenamiento.']);
}

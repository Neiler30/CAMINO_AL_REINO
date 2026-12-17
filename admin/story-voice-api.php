<?php
declare(strict_types=1);
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/story_studio.php';
require_once __DIR__.'/../php/includes/guide_audio.php';
header_remove('Access-Control-Allow-Origin');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
ini_set('display_errors','0');
$uid=(int)($_SESSION['user_id']??0);
if(!$uid||!auth_is_admin($conn)||$_SERVER['REQUEST_METHOD']!=='POST'||!campaign_csrf_ok()){
    http_response_code(403);exit('{"error":"Acceso administrativo y sesión vigente requeridos."}');
}
function voice_library(mysqli $db,bool $lock):array{
    $files=[];
    foreach(st_rows($db,'SELECT script FROM story_editions ORDER BY id'.($lock?' FOR UPDATE':'')) as $row){
        $story=json_decode($row['script'],true,512,JSON_THROW_ON_ERROR);
        foreach(st_files($story) as $clip){
            $id=$clip['code'];
            if(isset($files[$id])&&$files[$id]['text']!==$clip['text'])$files[$id]['conflict']=true;
            else $files[$id]??=$clip;
        }
    }
    return $files;
}
function voice_meta(array $rec):array{
    $file=__DIR__.'/../'.($rec['src']??'');
    if(!is_file($file))return [];
    return ['src'=>$rec['src'],'seconds'=>tour_duration($file),'size'=>filesize($file),'updated'=>date('d/m/Y H:i',filemtime($file))];
}
$tx=false;
try{
    $op=$_POST['op']??'';
    st_check(in_array($op,['list','upload','remove','publish','restore','discard'],true));
    if($op==='list')tour_install($conn);
    else{
        $conn->begin_transaction();$tx=true;
        $code=$_POST['code']??'';
        $f=voice_library($conn,true)[$code]??null;
        st_check($f&&!isset($f['conflict'])&&hash_equals(hash('sha256',$f['text']),$_POST['textHash']??''),'El guion cambió o hay textos distintos para el mismo archivo. Actualiza la biblioteca.');
        ach_q($conn,'INSERT IGNORE INTO campaign_guide_editions(cue) VALUES(?)',[$code]);
        $row=st_one($conn,'SELECT * FROM campaign_guide_editions WHERE cue=? FOR UPDATE',[$code]);
        $rev=(int)$row['revision'];
        st_check($rev===(int)($_POST['revision']??-1),'Ya se modificó la grabación. Actualiza la biblioteca.');
        $live=$row['live'];$draft=$row['draft'];$prior=null;
        if($op==='upload'){
            $src=tour_store($_FILES['audio']??[],$f['guide'],'voice',$f['source']);
            $draft=st_json(['src'=>$src,'text'=>$f['text']]);
        }elseif($op==='discard')$draft=null;
        elseif($op==='restore'){
            $draft=st_one($conn,"SELECT previous_live FROM campaign_guide_log WHERE cue=? AND operation IN ('publish','remove') ORDER BY id DESC LIMIT 1",[$code])['previous_live']??null;
            st_check($draft!==null,'No hay una edición previa.');
        }else{
            $prior=$live??st_json(['src'=>$f['exists']?$f['source']:null,'text'=>$f['text']]);
            if($op==='publish'){
                $candidate=json_decode($draft??'null',true);
                st_check($candidate&&$candidate['text']===$f['text'],'Graba primero la versión actual del guion.');
                st_check(empty($candidate['src'])||is_file(__DIR__.'/../'.$candidate['src']),'No se encontró el audio.');
                $live=$draft;
            }else $live=st_json(['src'=>null,'text'=>$f['text']]);
            $draft=null;
        }
        ach_q($conn,'UPDATE campaign_guide_editions SET draft=?,live=?,revision=revision+1 WHERE cue=?',[$draft,$live,$code]);
        ach_q($conn,'INSERT INTO campaign_guide_log(cue,actor_id,operation,clip,revision,previous_live) VALUES(?,?,?,?,?,?)',[$code,$uid,$op,$f['guide'].'/'.basename($f['source']),$rev+1,$prior]);
        $conn->commit();$tx=false;
    }
    $rows=array_column(st_rows($conn,"SELECT * FROM campaign_guide_editions WHERE cue LIKE 'clip-%'"),null,'cue');
    $history=array_flip(array_column(st_rows($conn,"SELECT DISTINCT cue FROM campaign_guide_log WHERE cue LIKE 'clip-%' AND previous_live IS NOT NULL"),'cue'));
    $clips=[];
    foreach(voice_library($conn,false) as $code=>$file){
        $row=$rows[$code]??[];
        $draft=json_decode($row['draft']??'null',true);
        $live=json_decode($row['live']??'null',true);
        $src=$live?$live['src']:$file['source'];
        $clips[$code]=['revision'=>(int)($row['revision']??0),'textHash'=>hash('sha256',$file['text']),
            'draft'=>$draft?voice_meta($draft)+['changed'=>$draft['text']!==$file['text']]:null,
            'current'=>voice_meta(['src'=>$src]),'changed'=>$live&&$live['text']!==$file['text'],
            'restore'=>isset($history[$code])];
    }
    echo st_json(['clips'=>$clips,'limit'=>tour_limit()]);
}catch(Throwable $e){
    if($tx)$conn->rollback();
    error_log('Voces de encuentros: '.$e->getMessage());
    http_response_code(422);
    echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'Error al guardar. Revisa los permisos y el espacio disponible.']);
}

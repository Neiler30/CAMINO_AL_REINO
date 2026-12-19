<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/player_identity.php';
require_once __DIR__.'/../php/includes/room_studio.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private,no-store');
header('Content-Type: application/json; charset=utf-8');
$method=$_SERVER['REQUEST_METHOD'];
if(!auth_is_admin($conn)||!identity_same_origin()||!in_array($method,['GET','POST'],true)||
    ($method==='POST'&&!hash_equals(identity_csrf(),$_SERVER['HTTP_X_CSRF_TOKEN']??''))){
    http_response_code(403);exit('{"error":"Acceso denegado. Recarga el panel."}');
}
try{
    $doc=rs_read($conn);
    if($method==='POST'){
        rs_require((int)($_SERVER['CONTENT_LENGTH']??0)<16000,'Solicitud demasiado grande.');
        $d=json_decode(file_get_contents('php://input'),true,12,JSON_THROW_ON_ERROR);
        rs_require(($d['revision']??null)===$doc['revision'],'La configuración cambió. Recarga el panel.');
        if($d['action']==='rules')$doc['rules']=rs_validate_rules($d['rules']);
        elseif(in_array($d['action'],['edit','restore'],true))$doc=rs_edit($doc,$d,(int)$_SESSION['user_id']);
        elseif($d['action']==='publish')$doc=rs_publish_batch($doc,$d['tanda'],(int)$_SESSION['user_id']);
        else throw new DomainException('Acción desconocida.');
        rs_save($conn,$doc,(int)$_SESSION['user_id']);
        echo json_encode(['revision'=>$doc['revision']+1,'counts'=>rs_count(rs_banks($doc)),'capacity'=>rs_capacity(rs_banks($doc))]);exit;
    }
    if(($_GET['view']??'')==='rooms'){
        $rooms=$conn->query("SELECT s.room_code,s.status,s.config,u.username,
            (SELECT COUNT(*) FROM game_session_players p WHERE p.session_id=s.id) occupants
            FROM game_sessions s JOIN users u ON s.host_id=u.id
            WHERE s.status IN ('waiting','complete','loading','in_game') ORDER BY s.id DESC LIMIT 100")->fetch_all(MYSQLI_ASSOC);
        foreach($rooms as &$room){
            $config=room_settings(json_decode($room['config'],true)??[]);
            unset($room['config']);
            $room+=['mode'=>$config['mode'],'limit'=>$config['max_jugadores'],
                'settings'=>array_intersect_key($config,array_flip(['tematica','tipo_preguntas','dificultad','num_preguntas','num_rondas','tiempo_por_pregunta','num_vidas','vida_inicial','objetivo_aciertos','activar_poderes','bonus_velocidad','sistema_vidas']))];
        }
        echo json_encode(['rooms'=>$rooms]);exit;
    }
    $rows=rs_rows($doc);
    $report=rs_audit($rows);
    if(($_GET['view']??'')==='progress'){
        foreach(['errors','duplicates','warnings'] as $field)$report[$field]=count($report[$field]);
        echo json_encode($report+['revision'=>$doc['revision']],JSON_THROW_ON_ERROR);exit;
    }
    $matches=[];
    $search=mb_strtolower(trim($_GET['q']??''));
    $counts=[];
    foreach($rows as $id=>$q){
        foreach(['tipo','testamento','dificultad','libro','tanda'] as $k)if(!empty($_GET[$k])&&$_GET[$k]!==$q[$k])continue 2;
        if($search!==''&&!str_contains(mb_strtolower(implode(' ',[$id,$q['disciplina'],...$q['etiquetas'],...$q['complementarias'],$q['pregunta'],$q['referencia'],$q['justificacion'],...$q['opciones']])),$search))continue;
        $edited=isset($doc['edits'][$id]);
        if(!match($_GET['status']??''){
            'valid'=>!isset($report['errors'][$id]),'pending'=>$q['revision']==='pendiente','reviewed'=>$q['revision']==='revisada',
            'errors'=>isset($report['errors'][$id]),'warnings'=>isset($report['warnings'][$id]),'duplicates'=>isset($report['duplicates'][$id]),
            'edited'=>$edited,'active'=>$q['active'],'paused'=>!$q['active'],default=>true
        })continue;
        $q['issues']=array_merge($report['errors'][$id]??[],$report['warnings'][$id]??[]);
        $matches[]=$q+['id'=>$id,'edited'=>$edited,'extra'=>str_starts_with($id,'extra-')];
        $counts[$q['dificultad']]=1+($counts[$q['dificultad']]??0);
    }
    $total=count($matches);
    $page=max(1,min((int)ceil($total/12),(int)($_GET['page']??1)));
    echo json_encode(['rows'=>array_slice(array_reverse($matches),($page-1)*12,12),'total'=>$total,'page'=>$page,'grades'=>$counts,'revision'=>$doc['revision']],JSON_THROW_ON_ERROR);
}catch(Throwable $e){
    http_response_code(422);
    if(!$e instanceof DomainException)error_log('Sala · '.$e->getMessage());
    echo json_encode(['error'=>$e instanceof DomainException?$e->getMessage():'No se pudo completar la operación. Revisa los datos.']);
}

<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/characters.php';
require_once __DIR__.'/../php/includes/room_studio.php';
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private,no-store');
header('X-Frame-Options: SAMEORIGIN');
if(!auth_is_admin($conn)||!identity_same_origin()||$_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals(identity_csrf(),$_POST['csrf']??'')){
    http_response_code(403);exit('Vista reservada al administrador.');
}
session_write_close();
$doc=rs_read($conn);
$num=(int)($_POST['players']??0);
try{
    $raw=array_intersect_key($_POST,array_flip(['mode','tematica','tipo_preguntas','dificultad','num_preguntas','tiempo_por_pregunta','max_jugadores','objetivo_aciertos','num_vidas']));
    $raw['num_rondas']=$raw['num_preguntas']??1;
    $raw['vida_inicial']=$raw['num_vidas']??1;
    foreach(['activar_poderes','bonus_velocidad','sistema_vidas'] as $key)$raw[$key]=isset($_POST[$key]);
    if(!empty($_POST['question_id'])){
        $chosen=rs_rows($doc)[$_POST['question_id']]??null;
        rs_require($chosen&&!empty($chosen['active']),'La pregunta cambió o está en pausa. Actualiza el banco.');
        $raw['num_rondas']=$raw['num_preguntas']=1;
        $raw['tematica']=$chosen['testamento'];
        $raw['tipo_preguntas']=$chosen['tipo'];
        $raw['dificultad']=$chosen['dificultad'];
    }
    $cfg=rs_validate_config($raw,$doc['rules'],$num,true);
    rs_require($num>=2,'Se necesitan al menos dos participantes.');
    $doc['rules']=rs_default_rules();
    if(isset($chosen)){
        unset($chosen['active']);
        $chosen['respuesta_correcta']=$chosen['opciones'][0];
        shuffle($chosen['opciones']);
        $questions=[$chosen];
    }else{
        $questions=room_questions($cfg,$doc);
    }
} catch(DomainException $e){
    http_response_code(422);exit(htmlspecialchars($e->getMessage()));
}
$players=[];
foreach(array_slice(character_catalog(),0,$num) as $i=>$hero){
    $players[]=['player_id'=>(string)(90000001+$i),'name'=>$i?$hero['name']:'Tú','avatar'=>$hero['id'],
        'portrait'=>$hero['assets']['portrait'],'still'=>$hero['assets']['still'],'ready'=>true];
}
$combatPlayerId=$previewPlayerId=$players[0]['player_id'];
$isHost=true;$currentRoom='PRUEBA';
$roomData=['room'=>['code'=>$currentRoom,'is_host'=>true,'config'=>$cfg,'players'=>$players,'simulation'=>true,
    'clan'=>$cfg['mode']==='cooperativo'?['name'=>'Leones de Judá','shield'=>4]:null]];
$demo=$roomData['room']+['questions'=>$questions,'types'=>ROOM_CATEGORIES,'wait'=>($_POST['bots']??'')==='wait','play'=>($_POST['stage']??'')==='play'];
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><base href="../">
<meta name="viewport" content="width=device-width,initial-scale=1"><title>Prueba de Sala</title>
<?php foreach(['style','game-ui','kingdom-mobile','realm-cartoon','room-mobile','combat-mobile','room-stage'] as $sheet): ?>
<link rel="stylesheet" href="css/<?=$sheet?>.css?v=studio3">
<?php endforeach; ?>
<style>
body.rs-preview{--top:0px;--bottom:0px;margin:0;background:#123959}
.rs-preview #rs-play,.rs-preview #rs-wait{width:100%;min-width:0;box-sizing:border-box}
.rs-preview .game-container{height:100dvh!important;width:100%;padding:0!important}
.rs-preview #rs-wait{height:100dvh;overflow:auto;position:relative}
.rs-preview [hidden]{display:none!important}
</style>
</head><body class="rs-preview kingdom-page kingdom-play">
<div id="rs-wait" class="sala-scene"><?php include __DIR__.'/../includes/room-lobby.php';?></div>
<div id="rs-play" hidden>
<div class="game-container">
<?php include __DIR__.'/../includes/room-arena.php';?>
</div>
</div>
<script type="application/json" id="rs-simulation"><?=json_encode($demo,JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR)?></script>
<script src="js/room-stage.js?v=2"></script>
<script src="js/room-presentation.js?v=10"></script>
<script src="admin/js/sala-preview.js?v=2"></script>
</body></html>

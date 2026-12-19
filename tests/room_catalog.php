<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require_once __DIR__.'/../php/includes/room_studio.php';

function bank_assert(bool $test,string $message):void{
    if(!$test)throw new RuntimeException($message);
}
function bank_denied(callable $action):void{
    try{$action();}catch(DomainException){return;}
    throw new RuntimeException('Operación inválida aceptada.');
}

$doc=['rules'=>rs_default_rules(),'edits'=>[]];
$rows=rs_rows($doc);
$a=rs_audit($rows);
bank_assert($a['valid']===count($rows)&&!$a['errors']&&!$a['duplicates'],json_encode($a['errors'],JSON_UNESCAPED_UNICODE));
bank_assert(count($a['cells'])===24&&$a['target']===4800&&count($a['books'])===66,'Matriz incompleta.');
bank_assert(array_sum($a['books'])===$a['valid'],'Se contó más de un libro por pregunta.');
bank_assert($a['published']===3000&&$a['reviewed']===1800,'Revisa las tandas aprobadas por el titular hasta R005.');
$live=rs_catalog([],false);
bank_assert(count($live)===3000,'Cantidad jugable incorrecta.');
foreach($rows as $key=>$item){
    if(!str_starts_with($key,'sala-'))continue;
    $approved=(int)substr($key,5,3)<=23;
    bank_assert($item['active']===$approved&&isset($live[$key])===$approved,"Publicación incorrecta de $key");
    if(!$approved)continue;
    bank_assert($item['revision']==='revisada'&&isset($item['published_at'],$item['revisor']),"Sin aprobación en $key");
    // Reconstruir el estado anterior para probar la publicación manual aislada.
    unset($item['revisor'],$item['reviewed_at'],$item['published_at'],$item['publisher']);
    $doc['edits'][$key]=['active'=>false,'revision'=>'pendiente']+$item;
}
bank_assert(count(rs_catalog($doc['edits'],false))===1200,'Una edición pendiente entró en el sorteo.');
$rows=rs_rows($doc);
bank_assert(!rs_reference('Rut 1:1-99')&&!rs_reference('Mateo 2:1','antiguo')&&!rs_reference('Mateo 5:7-3'),'Referencia inválida.');
$campaign=[];
foreach(glob(__DIR__.'/../php/api/questions/*/*.json') as $file){
    $book=json_decode(file_get_contents($file),true,64,JSON_THROW_ON_ERROR);
    foreach($book['levels']??[] as $level)foreach($level['questions']??[] as $q){
        $campaign[rs_key($q['pregunta'])]=true;
    }
}
bank_assert(count($campaign)>0,'Falta la muestra de campaña.');
foreach($rows as $id=>$q)bank_assert(!isset($campaign[rs_key($q['pregunta'])]),"Coincidencia literal con campaña en $id");
$batch='SALA-001';
$testId='sala-001-001';
bank_denied(fn()=>rs_publish_batch($doc,$batch,1));
bank_denied(fn()=>room_questions(['dificultad'=>'desconocida'],$doc));
$bad=$rows;
$bad[$testId]['pregunta']='  '.mb_strtoupper($rows['nuevo-1-historia']['pregunta']);
$bad['sala-001-002']['opciones'][1]=$bad['sala-001-002']['opciones'][0];
$bad['sala-001-003']['pregunta']=$rows['sala-001-004']['pregunta'].' aquí';
$bad['sala-001-005']['referencia']='Ester 88:5';
$issues=rs_audit($bad);
bank_assert(isset($issues['duplicates'][$testId],$issues['errors']['sala-001-002'],$issues['warnings']['sala-001-003'],$issues['errors']['sala-001-005']),'Control de duplicados, similitud, referencias y opciones.');
$before=rs_banks($doc);
bank_assert(rs_batch_size(16)===50&&rs_batch_size(17)===150&&rs_batch_size(22)===150&&rs_batch_size(23)===100&&rs_batch_size(24)===150&&rs_batch_size(35)===150&&rs_batch_size(36)===0,'Tamaños de las tandas editoriales.');
bank_assert(rs_batch_offset(17)===800&&rs_batch_offset(23)===1700&&rs_batch_offset(24)===1800&&rs_batch_offset(35)===3450&&rs_batch_offset(36)===3600,'Continuidad de temas.');
foreach(glob(__DIR__.'/../data/sala/tandas/SALA-*.json') as $path){
    $items=json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR);
    $positions=[0,0,0,0];
    $batchNumber=(int)substr(basename($path,'.json'),5);
    bank_assert(count($items)>0&&count($items)===rs_batch_size($batchNumber),'Tanda incompleta.');
    foreach($items as $i=>$item){
        $id=$item['id'];
        bank_assert($item['tema']===ROOM_TOPICS_PER_TESTAMENT+rs_batch_offset($batchNumber)+$i+1,"Tema fuera de secuencia en $id");
        bank_assert($rows[$id]['tanda']===basename($path,'.json')&&str_starts_with($id,strtolower($rows[$id]['tanda']).'-'),"Tanda incorrecta en $id");
        bank_assert($item['active']===false&&$item['revision']==='pendiente'&&$item['opciones'][$item['correcta']]===$rows[$id]['opciones'][0],"Original de $id");
        $positions[$item['correcta']]++;
        if($rows[$id]['tanda']==='SALA-002'){
            $number=(int)substr($id,-3);
            bank_assert($number>=1&&$number<=50&&$item['tema']===200+$number,"Tema de $id");
            bank_assert($item['testamento']==='antiguo'&&$item['tipo']==='historia'&&$item['dificultad']===($number<=48?'facil':'media'),"Clasificación de $id");
        }
        if($rows[$id]['tanda']!==$batch)continue;
        bank_assert($item['testamento']==='antiguo'&&$item['tipo']==='historia'&&$item['dificultad']==='facil',"Clasificación de $id");
        $doc=rs_edit($doc,['id'=>$id,'action'=>'edit','question'=>['reviewed'=>true,'active'=>true]+$rows[$id]],7);
    }
    bank_assert(max($positions)-min($positions)<=1,'Distribución de soluciones.');
}
bank_assert(rs_banks($doc)===$before,'Una revisión publicó preguntas.');
$invalid=$doc;
$invalid['edits'][$testId]['libro']='Mateo';
bank_denied(fn()=>rs_publish_batch($invalid,$batch,7));
$published=rs_publish_batch($doc,$batch,7);
bank_denied(fn()=>rs_publish_batch($published,$batch,7));
bank_assert(rs_capacity(rs_banks($published))['antiguo']['historia']['facil']===102,'Faltan preguntas tras publicar.');
bank_assert(count(room_questions(['num_preguntas'=>100,'dificultad'=>'facil','tematica'=>'antiguo','tipo_preguntas'=>'historia'],$published))===100,'Sesión larga.');
// Una segunda tanda se valida y publica de forma independiente, sin alterar la primera.
$next='SALA-002';
bank_denied(fn()=>rs_publish_batch($published,$next,7));
$combined=$published;
foreach($rows as $id=>$q){
    if($q['tanda']!==$next)continue;
    $combined=rs_edit($combined,['id'=>$id,'action'=>'edit','question'=>['reviewed'=>true,'active'=>true]+$q],7);
}
bank_assert(rs_banks($combined)===rs_banks($published),'Una revisión de SALA-002 alteró el catálogo jugable.');
$combined=rs_publish_batch($combined,$next,7);
$capacity=rs_capacity(rs_banks($combined))['antiguo']['historia'];
bank_assert($capacity['facil']===150&&$capacity['media']===62,'Capacidad con ambas tandas.');
$unchanged=array_filter($published['edits'],fn($row)=>$row['tanda']!==$next);
bank_assert(array_intersect_key($combined['edits'],$unchanged)===$unchanged,'Se modificó la primera tanda.');
$medium=room_questions(['tematica'=>'antiguo','tipo_preguntas'=>'historia','dificultad'=>'media','num_preguntas'=>62],$combined);
bank_assert(!array_diff([249,250],array_column($medium,'tema')),'Faltan las dos escenas de dificultad media.');
// Prueba de capacidad con todas las tandas, incluida la compatibilidad con partidas previas.
$candidates=[];
$simulated=[];
foreach($rows as $id=>$row){
    $q=rs_payload($row)+['testamento'=>$row['testamento'],'respuesta_correcta'=>$row['opciones'][0]];
    $i=count($candidates)%4;
    [$q['opciones'][0],$q['opciones'][$i]]=[$q['opciones'][$i],$q['opciones'][0]];
    $candidates[]=$q;
    if(!$row['active'])$simulated[$id]=['active'=>true,'published_at'=>'prueba']+$row;
}
rs_guard_size(['edits'=>$simulated]);
$old=array_slice($candidates,0,10);
bank_assert(rs_decode_game(json_encode($old))===$old,'Lectura de partida anterior.');
$lengths=array_map(fn($q)=>strlen(json_encode(rs_compact_row($q),JSON_UNESCAPED_UNICODE)),$candidates);
array_multisort($lengths,SORT_DESC,$candidates);
$long=array_slice($candidates,0,100);
$stored=rs_encode_game($long);
bank_assert(strlen($stored)<=65535&&rs_decode_game($stored)==$long,'Se perdió información en la partida larga.');
bank_assert(isset(json_decode($stored,true)['v']),'Se esperaba una prueba de la ruta compacta.');
echo 'Partida de 100 rondas · '.strlen($stored)." bytes.\n";
echo $a['valid']." válidas · ".$a['remaining']." pendientes de producir · ".count($a['warnings'])." alertas · ".count($campaign)." enunciados de campaña comparados. Publicación simulada en memoria OK.\n";

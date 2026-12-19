<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit;
require_once __DIR__.'/../php/includes/room_studio.php';

function studio_check(bool $ok,string $message):void {
    if(!$ok) throw new RuntimeException($message);
}
function studio_reject(callable $fn):void {
    try { $fn(); } catch (DomainException $e) { return; }
    throw new RuntimeException('Se aceptó una configuración inválida.');
}

$rules=rs_default_rules();
studio_check(rs_validate_rules($rules)===$rules,'Reglas iniciales inválidas.');
foreach(['duelo','rapido'] as $mode){
    $bad=$rules;
    $bad['modes'][$mode]['limit']=3;
    studio_reject(fn()=>rs_validate_rules($bad));
    $input=['mode'=>$mode,'max_jugadores'=>10];
    studio_check(rs_validate_config($input,$rules)['max_jugadores']===2,"Cupo de $mode");
    studio_reject(fn()=>rs_validate_config($input,$rules,3));
    studio_reject(fn()=>rs_validate_config($input,$rules,3,true));
}
foreach(['eliminacion','puntuacion','cooperativo'] as $mode){
    $policy=$rules;
    $policy['modes'][$mode]['limit']=6;
    $policy['modes'][$mode]['grade']='dificil';
    $input=['mode'=>$mode,'max_jugadores'=>6];
    $cfg=rs_validate_config($input,rs_validate_rules($policy),6);
    studio_check($cfg['max_jugadores']===6&&$cfg['dificultad']==='dificil',"Reglas de $mode");
    studio_reject(fn()=>rs_validate_config($input,$policy,7));
    studio_reject(fn()=>rs_validate_config(['max_jugadores'=>7]+$input,$policy));
    $policy['modes'][$mode]['open']=false;
    studio_reject(fn()=>rs_validate_config($input,$policy));
    rs_validate_config($input,$policy,6,true);
}
studio_reject(fn()=>rs_validate_rules(['books'=>[]]+$rules));
studio_reject(fn()=>rs_validate_rules(['types'=>[]]+$rules));
$doc=['edits'=>[],'rules'=>$rules];
$id='nuevo-1-historia';
$q=rs_rows($doc)[$id];
$q['active']=false;
$edited=rs_edit($doc,['action'=>'edit','question'=>$q,'id'=>$id]);
studio_check(!isset(rs_banks($edited)['nuevo'][1]['historia']),'Se incluyó una pregunta en pausa.');
studio_check(rs_edit($edited,['action'=>'restore','id'=>$id])===$doc,'Restaurar modificó el original.');
studio_reject(fn()=>rs_edit($doc,['action'=>'edit','question'=>$q]));
$q['pregunta']='¿Pregunta del simulador para comprobar las reglas del banco?';
$q['active']=true;
$added=rs_edit($doc,['action'=>'edit','question'=>$q]);
studio_check(count(rs_rows($added))===count(rs_rows($doc))+1,'No se creó la pregunta.');
studio_check(rs_edit($added,['action'=>'restore','id'=>array_key_first($added['edits'])])===$doc,'No se retiró la pregunta nueva.');
$q['opciones'][1]=$q['opciones'][0];
studio_reject(fn()=>rs_edit($doc,['action'=>'edit','question'=>$q]));

foreach([['nuevo'],['antiguo','nuevo']] as $books)foreach(range(1,4) as $n){
    $types=array_slice(array_keys(ROOM_CATEGORIES),0,$n);
    $edited['rules']['books']=$books;
    $edited['rules']['types']=$types;
    $max=min(100,rs_capacity(rs_banks($edited),$edited['rules'])['completa']['mixto']['media']);
    $questions=room_questions(['num_preguntas'=>$max],$edited);
    $seen=[];
    foreach($questions as $question){
        $key=$question['testamento'].'-'.$question['tema'];
        studio_check(!isset($seen[$key]),"Tema duplicado $key");
        $seen[$key]=true;
        studio_check(in_array($question['testamento'],$books,true)&&in_array($question['tipo'],$types,true),'Entró contenido desactivado.');
        studio_check($key.'-'.$question['tipo']!==$id,'Se sorteó una pregunta en pausa.');
    }
    studio_check(count($seen)===$max,'Partida incompleta.');
    $distribution=array_count_values(array_column($questions,'tipo'));
    studio_check(count($distribution)===$n&&min($distribution)>0,'Mezcla desequilibrada.');
}
echo "Centro de Sala OK · cupos, reglas, edición, restauración y mezclas de 100 rondas.\n";

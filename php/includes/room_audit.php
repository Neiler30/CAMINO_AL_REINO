<?php
declare(strict_types=1);
require_once __DIR__.'/room_questions.php';

// Los temas de la base se comparten entre las cuatro categorías y ambos testamentos.
const RS_LEGACY_BATCHES=16;
const RS_BATCH_SIZE=150;
// SALA-023 cierra Personajes y deja el banco en 3.000 preguntas.
const RS_PERSONAJES_BATCH=23;
const RS_PERSONAJES_SIZE=100;
function rs_draft_target():int {
    return (array_sum(RS_TARGETS)-ROOM_TOPICS_PER_TESTAMENT)*count(ROOM_CATEGORIES)*2;
}
function rs_batch_offset(int $number):int {
    $prior=max(0,$number-1);
    $offset=min($prior,RS_LEGACY_BATCHES)*50+max(0,$prior-RS_LEGACY_BATCHES)*RS_BATCH_SIZE;
    if($prior>=RS_PERSONAJES_BATCH)$offset-=RS_BATCH_SIZE-RS_PERSONAJES_SIZE;
    return min(rs_draft_target(),$offset);
}
function rs_batch_size(int $number):int {
    if($number<1)return 0;
    return rs_batch_offset($number+1)-rs_batch_offset($number);
}

// El motor conserva la solución en la posición cero hasta sortear la partida.
function rs_errors(array $q):array {
    $issues=[];
    if(!isset(ROOM_CATEGORIES[$q['tipo']],RS_TARGETS[$q['dificultad']])||
        !in_array($q['testamento'],['antiguo','nuevo'],true)||!is_int($q['tema'])||$q['tema']<1)$issues[]='Clasificación inválida.';
    if(!rs_reference($q['referencia'],$q['testamento'])||rs_reference($q['referencia'])!==$q['libro'])$issues[]='Revisa libro, testamento y cita principal.';
    foreach($q['complementarias'] as $ref)if(!rs_reference($ref))$issues[]="Cita inválida ($ref).";
    if(!$q['etiquetas']||!trim($q['disciplina']))$issues[]='Faltan etiquetas o disciplina.';
    if(!str_contains($q['pregunta'],'¿')||!str_contains($q['pregunta'],'?')||mb_strlen($q['pregunta'])>145)$issues[]='Revisa el enunciado.';
    if(mb_strlen($q['justificacion'])<30||mb_strlen($q['justificacion'])>130||rs_key($q['pregunta'])===rs_key($q['justificacion']))$issues[]='Revisa la explicación.';
    $opts=array_map('rs_key',$q['opciones']);
    if(array_keys($opts)!==[0,1,2,3]||count(array_unique($opts))!==4||in_array('',$opts,true)||max(array_map('mb_strlen',$q['opciones']))>70)$issues[]='Se necesitan cuatro opciones distintas.';
    if($q['tipo']==='versiculos'&&!isset($q['formato'])&&$q['opciones'][0]!==$q['referencia'])$issues[]='La solución debe coincidir con la referencia.';
    return $issues;
}

// Índice invertido de palabras significativas. Las coincidencias parciales son pistas para el editor.
function rs_audit(array $rows):array {
    $errors=$warnings=$duplicates=$titles=$topics=$index=$lengths=$cells=$groups=$batches=[];
    $valid=$published=$reviewed=$credited=0;
    $books=array_fill_keys(array_keys(rs_verses()),0);
    foreach(ROOM_CATEGORIES as $type=>$_)foreach(['antiguo','nuevo'] as $side)foreach(RS_TARGETS as $grade=>$target){
        $cells["$type-$side-$grade"]=compact('type','side','grade','target')+['count'=>0,'published'=>0];
    }
    foreach($rows as $id=>$q){
        if($issues=rs_errors($q))$errors[$id]=$issues;
        if($q['id']!==$id)$errors[$id][]='Identificador inconsistente.';
        $slot=$q['testamento'].'-'.$q['tema'].'-'.$q['tipo'];
        if(isset($topics[$slot]))$errors[$id][]='Colisión de escena con '.$topics[$slot];
        $topics[$slot]=$id;
        $key=rs_key($q['pregunta']);
        if(isset($titles[$key])){
            $original=$titles[$key];
            $duplicates[$id]=$original;
            $errors[$id][]="Enunciado repetido de $original.";
            $warnings[$original][]="Coincide con $id.";
        }else $titles[$key]=$id;
        $words=array_unique(array_filter(explode(' ',$key),fn($w)=>mb_strlen($w)>2&&!in_array($w,['que','los','las','del','una','por','con','para','como','cual','segun'],true)));
        $lengths[$id]=count($words);
        $hits=[];
        foreach($words as $word){
            foreach($index[$word]??[] as $other)$hits[$other]=1+($hits[$other]??0);
            $index[$word][]=$id;
        }
        foreach($hits as $other=>$n){
            if($n>=4&&2*$n>=0.86*($lengths[$id]+$lengths[$other])&&!isset($duplicates[$id])){
                $warnings[$id][]="Comparar con $other por similitud.";
                $warnings[$other][]="Comparar con $id por similitud.";
            }
        }
        if($q['dificultad']==='dificil'&&mb_strlen($key)<65&&preg_match('/^(que |donde |quien|en que |a quien |como se llam)/',$key)){
            $warnings[$id][]='Verificar si requiere análisis o solo memoria.';
        }
    }
    foreach($rows as $id=>$q){
        $batch=$q['tanda'];
        $ok=!isset($errors[$id]);
        $live=(int)$q['active'];
        $checked=(int)($q['revision']==='revisada');
        $published+=$live;
        $reviewed+=$checked;
        $batches[$batch]??=['total'=>0,'errors'=>0,'warnings'=>0,'reviewed'=>0,'live'=>0,'released'=>0,
            'expected'=>str_starts_with($batch,'SALA-')?rs_batch_size((int)substr($batch,5)):null];
        $batches[$batch]['total']++;
        $batches[$batch]['errors']+=(int)!$ok;
        $batches[$batch]['warnings']+=(int)isset($warnings[$id]);
        $batches[$batch]['reviewed']+=$checked;
        $batches[$batch]['live']+=$live;
        $batches[$batch]['released']+=(int)isset($q['published_at']);
        if(!$ok)continue;
        $valid++;
        $books[$q['libro']]++;
        foreach(['tipo','testamento','dificultad'] as $k)$groups[$q[$k]]=1+($groups[$q[$k]]??0);
        $k=$q['tipo'].'-'.$q['testamento'].'-'.$q['dificultad'];
        $cells[$k]['count']++;
        $cells[$k]['published']+=$live;
        if($cells[$k]['count']<=$cells[$k]['target'])$credited++;
    }
    $total=count($rows);
    $target=array_sum(array_column($cells,'target'));
    $pending=$total-$reviewed;
    $remaining=$target-$credited;
    return compact('total','target','credited','remaining','published','pending','reviewed','valid','cells','books','groups','batches','errors','warnings','duplicates');
}

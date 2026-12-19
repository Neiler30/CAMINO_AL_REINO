<?php
declare(strict_types=1);

require_once __DIR__.'/room_catalog.php';

const ROOM_TOPICS_PER_TESTAMENT = 150;
const ROOM_CATEGORIES = [
    'historia'=>'Historia bíblica', 'personajes'=>'Personajes',
    'versiculos'=>'Versículos', 'doctrina'=>'Doctrina bíblica',
];

function room_settings(array $raw): array {
    if(isset($raw['dificultad'])&&!isset(RS_TARGETS[$raw['dificultad']]))throw new DomainException('Elige una dificultad válida.');
    $settings = $raw;
    foreach ([
        'mode'=>['puntuacion','duelo','rapido','eliminacion','cooperativo'],
        'tematica'=>['completa','antiguo','nuevo'],
        'tipo_preguntas'=>['mixto', ...array_keys(ROOM_CATEGORIES)],
        'dificultad'=>['media','facil','dificil'],
    ] as $key=>$choices) {
        if (!in_array($raw[$key] ?? null, $choices, true)) $settings[$key] = $choices[0];
    }
    foreach (['num_rondas'=>5,'num_preguntas'=>10,'num_vidas'=>3,'vida_inicial'=>1,'objetivo_aciertos'=>15,'tiempo_por_pregunta'=>30] as $key=>$fallback) {
        $settings[$key] = max($key==='tiempo_por_pregunta'?5:1, min(100, (int)($raw[$key] ?? $fallback)));
    }
    $settings['max_jugadores'] = in_array($settings['mode'],['duelo','rapido'],true) ? 2 : min(10,max(2,(int)($raw['max_jugadores']??2)));
    $settings['objetivo_aciertos'] = min($settings['num_preguntas'],$settings['objetivo_aciertos']);
    return $settings;
}

function room_bank(string $testament): array {
    if (!in_array($testament,['antiguo','nuevo'],true)) throw new InvalidArgumentException('Testamento desconocido');
    return rs_index(rs_catalog([],false))[$testament];
}

// Se sortea una vez al iniciar la sesión. El servidor guarda el orden para toda la sala.
function room_questions(array $config, ?array $studio=null): array {
    $cfg = room_settings($config);
    $limit = $cfg['mode']==='duelo' ? $cfg['num_rondas'] : $cfg['num_preguntas'];
    $books = $cfg['tematica']==='completa' ? ['antiguo','nuevo'] : [$cfg['tematica']];
    $types = $cfg['tipo_preguntas']==='mixto' ? array_keys(ROOM_CATEGORIES) : [$cfg['tipo_preguntas']];
    if ($studio!==null) {
        $books=array_values(array_intersect($books,$studio['rules']['books']));
        $types=array_values(array_intersect($types,$studio['rules']['types']));
        if(!$books||!$types)throw new DomainException('Esta selección está en pausa.');
    }
    $banks=$studio===null?rs_index(rs_catalog([],false)):rs_banks($studio);
    rs_available($cfg,rs_capacity($banks,$studio['rules']??null));
    $queues=$out=$bookCount=$typeCount=$pairCount=$slots=[];
    foreach($books as $book){
        $ids=array_keys($banks[$book]);
        shuffle($ids);
        foreach($ids as $id)foreach($types as $type){
            if(($banks[$book][$id][$type]['dificultad']??null)===$cfg['dificultad']){
                $queues[$book][$type][$id]=true;
            }
        }
    }
    // Priorizar los grupos menos usados, redistribuyendo solo entre los filtros elegidos.
    for($i=0;$i<$limit;$i++){
        $best=null;
        foreach($queues as $b=>$groups)foreach($groups as $t=>$pool){
            if(!$pool)continue;
            $rank=[$bookCount[$b]??0,$typeCount[$t]??0,$pairCount[$b][$t]??0,random_int(0,99999)];
            if($best===null||$rank<$best){$best=$rank;$book=$b;$type=$t;}
        }
        $id=array_key_last($queues[$book][$type]);
        foreach($types as $t)unset($queues[$book][$t][$id]);
        $bookCount[$book]=1+($bookCount[$book]??0);
        $typeCount[$type]=1+($typeCount[$type]??0);
        $pairCount[$book][$type]=1+($pairCount[$book][$type]??0);
        $q=$banks[$book][$id][$type];
        $q['testamento']=$book;
        $q['respuesta_correcta']=array_shift($q['opciones']);
        shuffle($q['opciones']);
        if(!$slots){$slots=range(0,3);shuffle($slots);}
        array_splice($q['opciones'],array_pop($slots),0,[$q['respuesta_correcta']]);
        $out[]=$q;
    }
    return $out;
}

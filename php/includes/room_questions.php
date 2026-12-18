<?php
declare(strict_types=1);

const ROOM_TOPICS_PER_TESTAMENT = 150;
const ROOM_CATEGORIES = [
    'historia'=>'Historia bíblica', 'personajes'=>'Personajes',
    'versiculos'=>'Versículos', 'doctrina'=>'Doctrina bíblica',
];

function room_settings(array $raw): array {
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
    $rows = json_decode(file_get_contents(__DIR__."/../../data/sala/$testament.json"),true,512,JSON_THROW_ON_ERROR);
    $bank = [];
    foreach ($rows as $row) $bank[$row['tema']][$row['tipo']] = $row;
    return $bank;
}

// Una sola perspectiva de cada escena por partida. Rotar los cuatro tipos
// independientemente en cada testamento evita agotar un grupo antes que otro.
function room_questions(array $config, ?array $studio=null): array {
    $cfg = room_settings($config);
    $limit = $cfg['mode']==='duelo' ? $cfg['num_rondas'] : $cfg['num_preguntas'];
    $books = $cfg['tematica']==='completa' ? ['antiguo','nuevo'] : [$cfg['tematica']];
    $types = $cfg['tipo_preguntas']==='mixto' ? array_keys(ROOM_CATEGORIES) : [$cfg['tipo_preguntas']];
    if ($studio!==null) {
        $books=array_values(array_intersect($books,$studio['rules']['books']));
        $types=array_values(array_intersect($types,$studio['rules']['types']));
        if(!$books||!$types)throw new DomainException('Esta selección está en pausa.');
        $available=rs_banks($studio);
    }
    shuffle($types);
    shuffle($books);
    $banks = $queues = $out = [];
    foreach ($books as $book) {
        $banks[$book] = $available[$book] ?? room_bank($book);
        foreach ($types as $type) {
            $queues[$book][$type] = [];
            foreach ($banks[$book] as $id=>$topic) {
                if(!isset($topic[$type]))continue;
                $grade = $topic[$type]['dificultad'];
                $weight = $cfg['dificultad']===$grade ? 3 : ($grade==='media'||$cfg['dificultad']==='media'?2:1);
                $queues[$book][$type][$id] = (random_int(1,100000)/100000) ** (1/$weight);
            }
            asort($queues[$book][$type]);
        }
    }
    for ($i=0;$i<$limit;$i++) {
        $book = $books[$i % count($books)];
        $rotation=count($types)===3 ? $i : intdiv($i,count($books))+($i%count($books))*intdiv(count($types),2);
        $type = $types[$rotation % count($types)];
        $id = array_key_last($queues[$book][$type]);
        if ($id===null) throw new RuntimeException('Banco de Sala incompleto');
        foreach ($types as $t) unset($queues[$book][$t][$id]);
        $q = $banks[$book][$id][$type];
        $q['testamento'] = $book;
        $q['respuesta_correcta'] = $q['opciones'][0];
        shuffle($q['opciones']);
        $out[] = $q;
    }
    return $out;
}

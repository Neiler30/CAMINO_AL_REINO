<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require_once __DIR__.'/../php/includes/room_questions.php';

function check_room(bool $ok,string $msg):void {
    if (!$ok) throw new RuntimeException($msg);
}

$seen = [];
$sizes = [];
foreach (['antiguo','nuevo'] as $book) {
    $raw=json_decode(file_get_contents(__DIR__."/../data/sala/$book.json"),true,512,JSON_THROW_ON_ERROR);
    check_room(count($raw)===ROOM_TOPICS_PER_TESTAMENT*count(ROOM_CATEGORIES),"Entradas duplicadas o ausentes en $book");
    $bank=room_bank($book);
    check_room(count($bank)===ROOM_TOPICS_PER_TESTAMENT+900,"Temas incompletos en $book");
    check_room(!array_diff(range(1,ROOM_TOPICS_PER_TESTAMENT),array_keys($bank)),"Faltan temas en $book");
    foreach ($bank as $id=>$parts) {
        $base=$id<=ROOM_TOPICS_PER_TESTAMENT;
        if(!$base)check_room(count($parts)===1,"Tanda con temas repetidos en $book $id");
        if($base)check_room(count($parts)===count(ROOM_CATEGORIES) && !array_diff_key(ROOM_CATEGORIES,$parts),"Tema incompleto en $book $id");
        foreach ($parts as $type=>$q) {
            $text=$q['pregunta'];
            $normalized=mb_strtolower(trim($text));
            check_room(!isset($seen[$normalized]) && str_contains($text,'¿') && str_contains($text,'?'),$text);
            $seen[$normalized]=true;
            $why=trim($q['justificacion']??'');
            check_room(mb_strlen($why)>=30 && mb_strlen($why)<=130 && $why!==$text,"Justificación de $text");
            check_room(count($q['opciones'])===4 && count(array_unique(array_filter($q['opciones'])))===4,$text);
            check_room(in_array($q['dificultad'],['facil','media','dificil'],true),$text);
            check_room((bool)preg_match('/^.+ [1-9]\d*:[1-9]\d*(?:-\d+)?$/u',$q['referencia']),$text);
            if ($type==='versiculos' && !isset($q['formato'])) check_room($q['opciones'][0]===$q['referencia'],$text);
            $q['testamento']=$book;
            $q['respuesta_correcta']=$q['opciones'][0];
            $sizes[]=strlen(json_encode(rs_compact_row($q),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        }
    }
}
// Incluso las 100 entradas más largas deben caber juntas en la columna TEXT.
rsort($sizes);
check_room(array_sum(array_slice($sizes,0,100))+118<=65535,'Lote máximo excede questions_json');
$capacities=rs_capacity(rs_index(rs_catalog()));
$runs=$refusals=0;
foreach (['antiguo','nuevo','completa'] as $book) {
    foreach (['mixto',...array_keys(ROOM_CATEGORIES)] as $type) {
        foreach (RS_TARGETS as $grade=>$_)foreach ([1,5,10,99,100] as $size) {
            $capacity=$capacities[$book][$type][$grade]??0;
            try{
                $game=room_questions(['tematica'=>$book,'tipo_preguntas'=>$type,'num_preguntas'=>$size,'dificultad'=>$grade]);
            }catch(DomainException $e){
                check_room($capacity<$size&&str_contains($e->getMessage(),"$capacity rondas"),$e->getMessage());
                $refusals++;
                continue;
            }
            $runs++;
            check_room($size<=$capacity,'Se sustituyó la dificultad');
            $positions=[0,0,0,0];
            check_room(count($game)===$size,'Tamaño incorrecto');
            check_room(strlen(rs_encode_game($game))<=65535 && rs_decode_game(rs_encode_game($game))==$game,'Excede questions_json');
            $topics=[];
            foreach ($game as $q) {
                $key=$q['testamento'].'-'.$q['tema'];
                check_room(!isset($topics[$key]),"Tema repetido $key");
                $topics[$key]=1;
                check_room($q['dificultad']===$grade,'Dificultad incorrecta');
                $positions[array_search($q['respuesta_correcta'],$q['opciones'],true)]++;
                check_room($book==='completa'||$book===$q['testamento'],'Testamento equivocado');
                check_room($type==='mixto'||$type===$q['tipo'],'Tipo equivocado');
                check_room(in_array($q['respuesta_correcta'],$q['opciones'],true),'Sin solución');
            }
            check_room(max($positions)-min($positions)<=1,'Posiciones desequilibradas');
            if ($type==='mixto' && $size>=4 && $size<=20) {
                $counts=array_count_values(array_column($game,'tipo'));
                check_room(count($counts)===4 && max($counts)-min($counts)<=1,'Mezcla desigual');
            }
        }
    }
}
check_room(count(room_questions(['mode'=>'duelo','num_rondas'=>6]))===6,'Rondas de duelo');
echo count($seen)." preguntas únicas, $runs partidas y $refusals rechazos por capacidad, duelo OK.\n";

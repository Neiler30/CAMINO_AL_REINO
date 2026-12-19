<?php
declare(strict_types=1);

// Los JSON publicados y las tandas comparten el mismo modelo en memoria.
// Las opciones se normalizan al formato histórico (solución primero) antes de editar.
const RS_TARGETS=['facil'=>150,'media'=>200,'dificil'=>250];

function rs_verses():array {
    static $limits;
    return $limits??=json_decode(file_get_contents(__DIR__.'/../../data/sala/versificacion.json'),true,8,JSON_THROW_ON_ERROR);
}

function rs_reference(string $ref,?string $testament=null):?string {
    if(!preg_match('/^(.+) ([1-9]\d*):([1-9]\d*)(?:-([1-9]\d*))?$/Du',$ref,$m))return null;
    $limits=rs_verses();
    $last=(int)($m[4]??$m[3]);
    if($last<(int)$m[3]||$last>($limits[$m[1]][$m[2]-1]??0))return null;
    $side=array_search($m[1],array_keys($limits),true)<39?'antiguo':'nuevo';
    return $testament===null||$side===$testament?$m[1]:null;
}
function rs_key(string $s):string {
    return trim(preg_replace('/[^\pL\pN]+/u',' ',strtr(mb_strtolower($s),['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u'])));
}
function rs_metadata(string $id,array $q):array {
    $book=rs_reference($q['referencia'],$q['testamento'])??'';
    $discipline=['historia'=>'Historia bíblica','personajes'=>'Biografía bíblica','versiculos'=>'Contexto literario','doctrina'=>'Teología bíblica'];
    return $q+['id'=>$id,'libro'=>$book,'etiquetas'=>[$book,$q['tipo']],'complementarias'=>[],
        'disciplina'=>$discipline[$q['tipo']]??'','revision'=>'pendiente','tanda'=>str_starts_with($id,'extra-')?'Manual':'Base','active'=>true];
}
function rs_catalog(array $edits=[],bool $drafts=true):array {
    static $sources=[];
    if(!isset($sources[$drafts])){
        $dir=__DIR__.'/../../data/sala';
        $rows=[];
        foreach(['antiguo','nuevo'] as $book){
            foreach(json_decode(file_get_contents("$dir/$book.json"),true,16,JSON_THROW_ON_ERROR) as $q){
                $id=$book.'-'.$q['tema'].'-'.$q['tipo'];
                if(isset($rows[$id]))throw new DomainException("ID repetido en la base de Sala ($id).");
                $rows[$id]=rs_metadata($id,$q+['testamento'=>$book]);
            }
        }
        // La aprobación del titular solo cubre la versión exacta de cada tanda.
        $manifest="$dir/publicadas.json";
        $approved=is_file($manifest)?json_decode(file_get_contents($manifest),true,8,JSON_THROW_ON_ERROR):[];
        foreach(glob("$dir/tandas/SALA-*.json") as $file){
            $batch=basename($file,'.json');
            $entry=$approved[$batch]??null;
            if(!$drafts&&!$entry)continue;
            $source=str_replace("\r\n","\n",file_get_contents($file));
            $live=$entry&&hash_equals($entry['sha256'],hash('sha256',$source));
            if(!$live&&!$drafts)continue;
            $items=json_decode($source,true,16,JSON_THROW_ON_ERROR);
            $status=$live?['active'=>true,'revision'=>'revisada','revisor'=>$entry['aprobacion'],
                'reviewed_at'=>$entry['fecha'],'published_at'=>$entry['fecha'],'publisher'=>$entry['aprobacion']]
                :['active'=>false,'revision'=>'pendiente'];
            foreach($items as $q){
                $id=$q['id']??'';
                if(!preg_match('/^SALA-\d{3,}$/D',$batch)||!preg_match('/^'.strtolower($batch).'-\d{3}$/D',$id)||isset($rows[$id]))throw new DomainException("ID ausente o repetido en $batch.");
                $index=$q['correcta']??null;
                if(!is_int($index)||$index<0||$index>3||!isset($q['opciones'][$index]))throw new DomainException("Falta la solución en $id.");
                $opts=$q['opciones'];
                [$opts[0],$opts[$index]]=[$opts[$index],$opts[0]];
                unset($q['correcta']);
                $rows[$id]=$status+['tanda'=>$batch,'opciones'=>$opts]+$q;
            }
        }
        $sources[$drafts]=$rows;
    }
    $rows=$sources[$drafts];
    foreach($edits as $id=>$q){
        if(str_starts_with($id,'sala-')){
            if($drafts&&!isset($rows[$id]))continue;
            if(!$drafts&&empty($q['published_at'])){
                unset($rows[$id]);
                continue;
            }
        }
        $rows[$id]=rs_metadata($id,$q);
    }
    return $rows;
}

// Proyección compacta para el TEXT de game_sessions. No se envía la ficha editorial.
function rs_payload(array $q):array {
    return array_intersect_key($q,array_flip(['tema','tipo','pregunta','opciones','referencia','dificultad','justificacion','formato']));
}
function rs_index(array $rows):array {
    $banks=['antiguo'=>[],'nuevo'=>[]];
    foreach($rows as $q){
        if(!$q['active'])continue;
        $banks[$q['testamento']][$q['tema']][$q['tipo']]=rs_payload($q);
    }
    return $banks;
}
function rs_capacity(array $banks,?array $rules=null):array {
    $out=[];
    foreach($banks as $book=>$topics){
        if($rules&&!in_array($book,$rules['books'],true))continue;
        foreach($topics as $parts){
            $seen=[];
            foreach($parts as $type=>$q){
                if($rules&&!in_array($type,$rules['types'],true))continue;
                $g=$q['dificultad'];
                foreach([$book,'completa'] as $b){
                    $out[$b][$type][$g]=1+($out[$b][$type][$g]??0);
                    if(!isset($seen[$g]))$out[$b]['mixto'][$g]=1+($out[$b]['mixto'][$g]??0);
                }
                $seen[$g]=true;
            }
        }
    }
    return $out;
}
function rs_available(array $cfg,array $capacity):void {
    $limit=$cfg['mode']==='duelo'?$cfg['num_rondas']:$cfg['num_preguntas'];
    $b=$cfg['tematica'];$t=$cfg['tipo_preguntas'];$g=$cfg['dificultad'];
    $n=$capacity[$b][$t][$g]??0;
    if($limit<=$n)return;
    $suggestions=[];
    if($n)$suggestions[]="reduce la partida a $n rondas";
    foreach([['completa',$t,'Toda la Biblia'],[$b,'mixto','Mixto'],['completa','mixto','Toda la Biblia y Mixto']] as [$book,$type,$label]){
        if(($capacity[$book][$type][$g]??0)>=$limit){$suggestions[]="elige $label";break;}
    }
    if(!$suggestions){
        $max=$capacity['completa']['mixto'][$g]??0;
        $suggestions[]=$max?"elige Toda la Biblia y Mixto con hasta $max rondas":'elige otra dificultad disponible';
    }
    throw new DomainException("Hay $n rondas disponibles para esta dificultad. Para continuar, ".implode(' o ',$suggestions).'.');
}

// Instantánea v2. El índice de la opción evita duplicar el texto de la solución.
function rs_compact_row(array $q):array {
    $answer=array_search($q['respuesta_correcta']??$q['opciones'][0],$q['opciones'],true);
    if($answer===false)throw new DomainException('La solución no está entre las opciones.');
    return [$q['tema'],$q['tipo'],$q['testamento'],$q['dificultad'],$q['pregunta'],$q['opciones'],
        $answer,$q['referencia'],$q['justificacion'],$q['formato']??null];
}
function rs_encode_game(array $questions):string {
    $flags=JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR;
    $json=json_encode($questions,$flags);
    if(strlen($json)<=65535)return $json;
    $json=json_encode(['v'=>2,'rows'=>array_map('rs_compact_row',$questions)],$flags);
    if(strlen($json)>65535)throw new DomainException('La partida es demasiado larga. Reduce la cantidad de rondas.');
    return $json;
}
function rs_decode_game(string $json):array {
    $data=json_decode($json,true);
    if(!is_array($data))return [];
    if(!isset($data['v']))return $data;
    if($data['v']!==2||!is_array($data['rows']??null))return [];
    $questions=[];
    foreach($data['rows'] as $row){
        if(!is_array($row)||count($row)!==10||!isset($row[5][$row[6]]))return [];
        $q=['tema'=>$row[0],'tipo'=>$row[1],'testamento'=>$row[2],'dificultad'=>$row[3],
            'pregunta'=>$row[4],'opciones'=>$row[5],'respuesta_correcta'=>$row[5][$row[6]],
            'referencia'=>$row[7],'justificacion'=>$row[8]];
        if($row[9]!==null)$q['formato']=$row[9];
        $questions[]=$q;
    }
    return $questions;
}

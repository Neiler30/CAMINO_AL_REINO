<?php
declare(strict_types=1);
require_once __DIR__.'/wisdom.php';
require_once __DIR__.'/journey.php';

function content_text(mixed $v): string {
    return is_string($v) || is_int($v) ? trim((string)$v) : '';
}

function content_key(string $text): string {
    return trim(preg_replace('/[^\pL\pN]+/u',' ',mb_strtolower($text,'UTF-8')));
}

function content_issue(array &$issues, int $book, int $level, string $severity, string $message): void {
    $issues[] = compact('book','level','severity','message');
}

// The loader tries the first decodable alias. Wisdom uses the first existing file.
function content_read(array $entry, array &$issues): array {
    $order=$entry['order'];
    $found=false;
    foreach ($entry['files'] as $file) {
        $path=__DIR__.'/../api/questions/'.$entry['testament'].'/'.$file;
        if (!is_file($path)) continue;
        $found=true;
        $raw=@file_get_contents($path);
        if ($raw===false) throw new RuntimeException("No se pudo leer $file");
        $data=json_decode($raw,true);
        if (!is_array($data)) {
            content_issue($issues,$order,0,'error',"$file no contiene un JSON válido.");
            continue;
        }
        return [$data,$path===wisdom_path($entry)?$raw:'',filemtime($path),$file];
    }
    if (!$found) content_issue($issues,$order,0,'warning','Falta el archivo '.$entry['files'][0]);
    return [[], '', 0, null];
}

function content_database(mysqli $conn,int $id, int $level=0): array {
    $stmt=$conn->prepare('SELECT * FROM questions WHERE book_id=?'.($level?' AND level=?':'').' ORDER BY id');
    $stmt->execute($level?[$id,$level]:[$id]);
    $rows=[];
    foreach ($stmt->get_result() as $row) $rows[(int)$row['level']][]=$row;
    return $rows;
}

function content_citation(array $q, string $text): array {
    $ref=content_text($q['referencia_biblica']??$q['bible_reference']??$q['biblical_reference']??'');
    $pattern='/\b(?:[123]\s*)?\pL{2,}\.?\s+[1-9]\d{0,2}:[1-9]\d{0,2}(?:[-–]\d+)?/u';
    if ($ref!=='') return [$ref,preg_match($pattern,$ref)?'campo':'formato'];
    return preg_match($pattern,$text,$m)?[$m[0],'mención']:['','ausente'];
}

function content_row(array $q,bool $sql): array {
    $text=content_text($q['pregunta']??$q['question']??'');
    $answer=content_text($q['respuesta_correcta']??$q['correct']??$q['correct_answer']??'');
    $why=content_text($q['justificacion']??$q['justification']??'');
    $options=$sql?[$answer,$q['wrong_answer1'],$q['wrong_answer2'],$q['wrong_answer3']]:($q['opciones']??[]);
    if (!is_array($options)) $options=array_merge(is_array($q['wrong']??null)?$q['wrong']:[],[$answer]);
    $opts=array_unique(array_filter(array_map('content_text',$options),'strlen'));
    sort($opts);
    $usable=$sql ? ($answer!=='' && count($opts)>=2)
        : ($text!=='' && $answer!=='' && count(array_unique([...$opts,$answer]))>=2);
    $errors=[];
    $id=$sql?'DB-'.$q['id']:content_text($q['referencia']??$q['id']??'');
    if (!$id || !$text || !$why) $errors[]='falta identificador, enunciado o justificación';
    if (!array_is_list($options) || count($options)!==4 || count($opts)!==4 || count(array_filter($options,'is_string'))!==4) $errors[]='se necesitan cuatro opciones distintas';
    if ($answer==='' || !in_array($answer,$opts,true)) $errors[]='respuesta correcta inválida';
    $special=($q['is_wisdom_challenge']??false)===true;
    if (!$sql && ((array_key_exists('difficulty',$q) && !in_array($q['difficulty'],WISDOM_DIFFICULTIES,true)) ||
        (array_key_exists('is_wisdom_challenge',$q) && !is_bool($q['is_wisdom_challenge'])))) $errors[]='dificultad o marca de desafío inválida';
    [$citation,$kind]=content_citation($q,$text.' '.$why);
    $key=hash('sha256',content_key($text));
    return compact('id','text','answer','opts','why','usable','errors','special','citation','kind','key');
}

// Merge matching statements within a level, retaining both originals for inspection.
function content_pairs(array $json,array $db): array {
    $pairs=$pending=[];
    foreach ($json as $i=>$q) {
        $raw=is_array($q)?$q:[];
        $row=content_row($raw,false);
        $pending[$row['key']][]=count($pairs);
        $pairs[]=['json'=>$raw,'j'=>$row];
    }
    foreach ($db as $q) {
        $row=content_row($q,true);
        $key=$row['key'];
        $i=!empty($pending[$key])?array_shift($pending[$key]):count($pairs);
        $pairs[$i]['db']=$q;
        $pairs[$i]['d']=$row;
    }
    return $pairs;
}

function content_scan_level(array $entry,int $n,array $json,array $db,int $active,array &$index,array &$issues,bool $mapped=true): array {
    $book=$entry['order'];
    $global=($book-1)*CONTENT_LEVELS+$n;
    $planned=content_plan($book)[$n]??0;
    $issue=static function($severity,$message) use (&$issues,$book,$n) {
        content_issue($issues,$book,$n,$severity,$message);
    };
    $before=count($issues);
    $pairs=content_pairs($json,$db);
    $created=$valid=$special=$sqlLive=$jsonLive=$absent=0;
    $diff=false;
    $pool=$book===1 && $n>=3 ? array_slice($db,0,CONTENT_SLOTS):$db;
    foreach ($pool as $q) $sqlLive+=(int)content_row($q,true)['usable'];
    $source=$sqlLive?'MySQL':($json?'JSON':'—');
    foreach ($pairs as $i=>$pair) {
        $j=$pair['j']??null;
        $d=$pair['d']??null;
        $row=$j??$d;
        $raw=$pair['json']??$pair['db'];
        $id=$row['id']?:'#'.($i+1);
        $jsonLive+=(int)($j['usable']??false);
        $errors=$row['errors'];
        if ($d && $j && $sqlLive) $errors=array_merge($errors,$d['errors']);
        if ($db && (!$j || !$d || $j['text']!==$d['text'] || $j['answer']!==$d['answer'] ||
            $j['why']!==$d['why'] || $j['opts']!==$d['opts'])) $diff=true;
        if ($j && (isset($raw['level']) && (int)$raw['level']!==$n ||
            isset($raw['book']) && !in_array($raw['book'],content_aliases($entry),true))) $errors[]='asignación a otro libro o nivel';
        if ($j && preg_match('/^([A-Z0-9]+)-(\d+)-\d+$/u',$id,$m) &&
            ((int)$m[2]!==$n || (in_array($m[1],['GEN','EXO'],true) && $m[1]!==(['','GEN','EXO'][$book]??'')))) $errors[]='identificador de otro libro o nivel';
        if ($row['id']!=='') {
            if (isset($index['ids'][$id])) $errors[]='identificador repetido en '.$index['ids'][$id];
            else $index['ids'][$id]="$book/$n";
        }
        if ($row['text']!=='' && isset($index['texts'][$row['key']])) {
            $errors[]='enunciado duplicado de '.$index['texts'][$row['key']];
        } else {
            $created++;
            $index['texts'][$row['key']]=mb_substr($id,0,60);
            $index['keys'][]=substr(hash('sha256',"$book/$n/".($row['id']?:$row['key'])),0,24);
            $words=array_unique(explode(' ',content_key($row['text'])));
            if (count($words)>=10) {
                sort($words);
                $finger=md5(implode(' ',array_filter($words,fn($w)=>mb_strlen($w)>3)));
                if (isset($index['similar'][$finger])) $issue('warning',"$id · Posible repetición de ".$index['similar'][$finger]);
                $index['similar'][$finger]=$id;
            }
        }
        if ($row['kind']==='ausente') $absent++;
        if ($row['kind']==='formato') $issue('warning',"$id · Revisa el formato de la referencia bíblica.");
        if ($row['special'] && !in_array($raw['difficulty']??null,['intermediate','advanced','expert'],true)) $issue('warning',"$id · Revisa la dificultad del desafío.");
        if ($errors) {
            $issue('error',"$id · ".implode(', ',array_unique($errors)).'.');
            continue;
        }
        if ($valid>=CONTENT_SLOTS || !$mapped) continue;
        $valid++;
        $special+=(int)$row['special'];
        $discipline=content_text($raw['academic_discipline']??$raw['disciplina']??$pair['db']['academic_discipline']??'')?:'Sin clasificar';
        $difficulty=content_text($raw['difficulty']??'')?:'Sin clasificar';
        // Legacy MySQL sets Fácil on import, even when no difficulty was supplied.
        if (!$j && $difficulty==='Fácil') $difficulty='Sin clasificar';
        foreach (compact('discipline','difficulty') as $field=>$value) {
            $index[$field][$value]=($index[$field][$value]??0)+1;
        }
    }
    $live=min(CONTENT_SLOTS,$sqlLive?:$jsonLive);
    if ($diff) $issue('warning','MySQL y JSON difieren. La campaña prioriza las filas utilizables de MySQL.');
    if ($absent) $issue('tip',"$absent sin cita bíblica reconocible. Revisa el pasaje manualmente.");
    if (count($pairs)>CONTENT_SLOTS) $issue('error','Más de diez registros distintos o versiones sin correspondencia.');
    if (count($pairs)<CONTENT_SLOTS) $issue($pairs?'warning':'tip',count($pairs).' de '.CONTENT_SLOTS.' preguntas registradas.');
    if ($special!==$planned) $issue($pairs?'warning':'tip',"Desafíos previstos $planned · válidos $special.");
    if ($special!==$active) $issue('warning',"Desafíos publicados $active de $special válidos.");
    $errors=0;
    for ($i=$before;$i<count($issues);$i++) $errors+=(int)($issues[$i]['severity']==='error');
    $status=$errors?'error':(!$pairs?'empty':($valid<CONTENT_SLOTS?'partial':($diff||$special!==$planned||$special!==$active||$live<CONTENT_SLOTS?'review':'done')));
    return compact('n','global','planned','created','valid','special','active','live','source','status','errors');
}

function content_aliases(array $entry): array {
    return [$entry['slug'],...array_map(fn($f)=>pathinfo($f,PATHINFO_FILENAME),$entry['files'])];
}

function content_scan(mysqli $conn): array {
    $names=journey_catalog()['books'];
    $ids=array_column($conn->query('SELECT id,slug FROM books')->fetch_all(MYSQLI_ASSOC),'id','slug');
    $issues=$books=$hashes=[];
    $index=['keys'=>[],'discipline'=>[],'difficulty'=>[]];
    foreach (questions_book_catalog() as $i=>$entry) {
        $order=$entry['order'];
        $slug=$entry['slug'];
        $testament=$entry['testament'];
        $collection=content_collection($order);
        $name=$names[$i]['name'];
        $start=count($issues);
        [$data,$raw,$modified,$file]=content_read($entry,$issues);
        $db=isset($ids[$slug])?content_database($conn,(int)$ids[$slug]):[];
        $hashes[$slug]=hash('sha256',serialize([$data,$db,$file]));
        $mapped=(!isset($data['book']) || in_array($data['book'],content_aliases($entry),true)) && ($data['testament']??$testament)===$testament;
        if (!$mapped) content_issue($issues,$order,0,'error','El libro o Testamento del JSON no coincide con la campaña.');
        if (isset($data['levels']) && empty($data['book'])) content_issue($issues,$order,0,'warning','Falta el identificador del libro.');
        $blocks=is_array($data['levels']??null)?$data['levels']:$data;
        foreach (array_keys($blocks+$db) as $k) {
            if (is_numeric($k) && ($k<1 || $k>CONTENT_LEVELS)) content_issue($issues,$order,0,'error',"Nivel fuera de rango · $k");
        }
        $publication=[];
        if ($raw && str_contains($raw,'"is_wisdom_challenge"')) {
            try { $publication=wisdom_publication($conn,$entry,$raw); }
            catch (TypeError) { content_issue($issues,$order,0,'error','Formato incompatible con la publicación de desafíos.'); }
        }
        $levels=[];
        for ($n=1;$n<=CONTENT_LEVELS;$n++) {
            $rows=$blocks[$n]['questions']??$data[$n]??null;
            $missing=(!is_array($rows)||!array_is_list($rows)) && $file;
            if ($missing) content_issue($issues,$order,$n,'error','Nivel inexistente o lista de preguntas inválida en JSON.');
            $level=content_scan_level($entry,$n,is_array($rows)?$rows:[],$db[$n]??[],$publication['special'][$n]??0,$index,$issues,$mapped);
            if ($missing || !$mapped) { $level['status']='error'; $level['errors']++; }
            $level['topic']=content_text($blocks[$n]['topic']??'');
            $levels[]=$level;
        }
        $book=compact('order','slug','name','testament','collection','modified','file','levels');
        foreach (['valid','live','special','planned','active','created'] as $key) $book[$key]=array_sum(array_column($levels,$key));
        $book['complete']=count(array_filter($levels,fn($l)=>$l['valid']===CONTENT_SLOTS && !$l['errors']));
        $book['missing']=array_sum(array_map(fn($l)=>max(0,$l['planned']-$l['special']),$levels));
        $book['errors']=count(array_filter(array_slice($issues,$start),fn($r)=>$r['severity']==='error'));
        $book['status']=$book['errors']?'error':(!$book['created']?'empty':($book['complete']<CONTENT_LEVELS?'partial':(in_array('review',array_column($levels,'status'),true)?'review':'done')));
        $books[]=$book;
    }
    $totals=content_totals($books);
    return ['books'=>$books,'totals'=>$totals,'issues'=>$issues,'hashes'=>$hashes,'keys'=>$index['keys'],
        'difficulty'=>$index['difficulty'],'discipline'=>$index['discipline'],'scanned'=>time()];
}

function content_totals(array $books): array {
    $bookCount=count($books);
    $levelCount=$bookCount*CONTENT_LEVELS;
    $capacity=$levelCount*CONTENT_SLOTS;
    $done=count(array_filter($books,fn($b)=>$b['complete']===CONTENT_LEVELS && !$b['errors']));
    $next=$stage=null;
    foreach (['partial'=>'En producción','error'=>'Por revisar','empty'=>'Próximo libro','review'=>'Por validar'] as $state=>$label) foreach ($books as $b) {
        if ($b['status']===$state) { $next=$b['name']; $stage=$label; break 2; }
    }
    $totals=compact('bookCount','levelCount','capacity','done','next','stage')+['slots'=>CONTENT_SLOTS,'perBook'=>CONTENT_LEVELS,'stars'=>$levelCount*3];
    foreach (['complete','valid','live','special','planned','active','missing','created','errors'] as $key) $totals[$key]=array_sum(array_column($books,$key));
    $totals['percent']=round(100*$totals['valid']/$capacity,2);
    $totals['plannedLevels']=array_sum(array_map(fn($b)=>count(content_plan($b['order'])),$books));
    $totals['declaredLevels']=CONTENT_DECLARED_SPECIAL_LEVELS;
    return $totals;
}

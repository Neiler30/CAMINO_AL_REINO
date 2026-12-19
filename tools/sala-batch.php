<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../php/includes/room_studio.php';

// Importación editorial local. Nunca se conecta a MySQL ni activa preguntas.
function batch_plan(array $audit): array {
    $plan=[];
    $size=rs_batch_size(batch_next($audit));
    foreach($audit['cells'] as $cell){
        $left=$cell['target']-$cell['count'];
        rs_require($left>=0,'Hay una combinación por encima del objetivo.');
        if($left>0&&count($plan)<$size){
            $plan=array_merge($plan,array_fill(0,min($size-count($plan),$left),$cell));
        }
    }
    return $plan;
}
function batch_label(array $plan):string {
    $labels=[];
    foreach($plan as $c){
        $key=ROOM_CATEGORIES[$c['type']].' '.($c['side']==='antiguo'?'AT':'NT').' · '.ROOM_GRADES[$c['grade']];
        $labels[$key]=1+($labels[$key]??0);
    }
    return implode(' y ',array_map(fn($key)=>$labels[$key].' de '.$key,array_keys($labels)));
}
function batch_next(array $audit):int {
    $n=1;
    while(isset($audit['batches'][sprintf('SALA-%03d',$n)]))$n++;
    return $n;
}
function batch_matrix(array $audit):string {
    $lines=[];
    foreach(ROOM_CATEGORIES as $type=>$name)foreach(['antiguo'=>'Antiguo','nuevo'=>'Nuevo'] as $side=>$testament){
        $counts=[];
        foreach(RS_TARGETS as $grade=>$_)$counts[]=$audit['cells']["$type-$side-$grade"]['count'];
        $lines[]="| $name | $testament | ".implode(' | ',$counts).' | '.array_sum($counts).' |';
    }
    $fmt=fn($n)=>number_format($n,0,',','.');
    $g=array_map($fmt,$audit['groups']);
    $lines[]="| **Total** | **$g[antiguo] AT y $g[nuevo] NT** | **$g[facil] / 1.200** | **$g[media] / 1.600** | **$g[dificil] / 2.000** | **".$fmt($audit['total'])." / 4.800** |";
    return implode("\n",$lines);
}
function batch_document(array $audit,int $number,array $plan,array $items):void {
    $path=__DIR__.'/../docs/SALA.md';
    $s=str_replace("\r\n","\n",file_get_contents($path));
    $name=sprintf('SALA-%03d',$number);
    $fmt=fn($n)=>number_format($n,0,',','.');
    $pct=number_format(100*$audit['credited']/$audit['target'],2,',','.');
    $header='El trabajo local agrega '.$fmt($audit['total']-$audit['published']).' borradores. El avance técnico es **'.$fmt($audit['credited']).' de 4.800 ('.$pct.' %)**. Faltan '.$fmt($audit['remaining']).'.';
    $s=preg_replace('/El trabajo local agrega .*?(?= El progreso cuenta)/',$header,$s,1,$changed);
    rs_require($changed===1,'Revisar cabecera de docs/SALA.md.');
    $s=preg_replace('/^\| Historia bíblica \| Antiguo .*?^\| \*\*Total\*\* [^\n]*/ms',batch_matrix($audit),$s,1,$changed);
    rs_require($changed===1,'Revisar matriz de docs/SALA.md.');
    $missing=array_keys(array_filter($audit['books'],fn($n)=>!$n));
    $coverage='Hay referencias principales de '.(66-count($missing)).' libros.';
    if($missing)$coverage.=' Pendientes de cobertura en el banco local — '.implode(', ',$missing).'.';
    $s=preg_replace('/Hay referencias principales de .*?(?= Elegir pasajes)/',$coverage,$s,1,$changed);
    rs_require($changed===1,'Revisar cobertura de docs/SALA.md.');
    $from=$items[0]['tema'];$to=$items[array_key_last($items)]['tema'];
    $line="- **[$name](../data/sala/tandas/$name.json)**. ".batch_label($plan).". Temas {$from}–{$to} en ".count(array_unique(array_column($items,'libro'))).' libros. Validación técnica superada. Pendiente de revisión humana.';
    $next=batch_plan($audit);
    $line.=$next?"\n- **Siguiente tanda ".sprintf('SALA-%03d',$number+1).'**. '.batch_label($next).'. Temas '.($to+1).'–'.($to+count($next)).'.':"\n- **Objetivo técnico completo.** Continuar con la revisión académica.";
    $s=preg_replace('/^- \*\*Siguiente tanda '.$name.'\*\*.*$/m',$line,$s,1,$changed);
    rs_require($changed===1,'Verificar el registro de la tanda antes de continuar.');
    rs_require(file_put_contents($path,$s,LOCK_EX)===strlen($s),'No se pudo actualizar el registro.');
}
try {
    $rows=rs_catalog();
    $audit=rs_audit($rows);
    $n=batch_next($audit);
    $size=rs_batch_size($n);
    $offset=rs_batch_offset($n);
    rs_require($audit['total']-$audit['batches']['Base']['total']===$offset,'Hay una tanda incompleta o fuera de secuencia.');
    foreach($audit['batches'] as $name=>$info){
        if($info['expected']!==null)rs_require($info['total']===$info['expected'],"Revisa el tamaño de $name.");
    }
    $batch=sprintf('SALA-%03d',$n);
    $plan=batch_plan($audit);
    echo $audit['credited']." / 4800 · ".($plan?$batch.' · '.batch_label($plan):'Objetivo técnico completo')."\n";
    if(!$plan||!isset($argv[1]))exit;
    rs_require($argv[1]===$batch&&count($plan)===$size&&empty($audit['errors']),'Revisa la tanda, la matriz y el catálogo.');
    $lines=file('php://stdin',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES);
    rs_require(count($lines)===$size,"Se esperaban $size líneas y llegaron ".count($lines).'.');
    $slots=[];
    for($i=0;$i<$size;$i++)$slots[]=($offset+$i)%4;
    shuffle($slots);
    $items=[];
    foreach($lines as $i=>$line){
        $id=strtolower($batch).sprintf('-%03d',$i+1);
        $fields=array_map('trim',explode('|',preg_replace('/^\xEF\xBB\xBF/','',$line)));
        rs_require(count($fields)===8||count($fields)===9,"Revisa los campos de $id.");
        [$refs,$tags,$title,$answer,$b,$c,$d,$why]=$fields;
        $refs=array_map('trim',explode(',',$refs));
        $ref=array_shift($refs);
        ['type'=>$type,'side'=>$side,'grade'=>$grade]=$plan[$i];
        $book=rs_reference($ref,$side);
        rs_require($book!==null,"$id · $ref · se esperaba $side.");
        $base=['historia'=>'Contexto histórico','personajes'=>'Biografía bíblica','versiculos'=>'Contexto literario','doctrina'=>'Teología bíblica'];
        $opts=[$b,$c,$d];
        shuffle($opts);
        array_splice($opts,$slots[$i],0,[$answer]);
        $q=['id'=>$id,'tema'=>ROOM_TOPICS_PER_TESTAMENT+1+$offset+$i,'tipo'=>$type,'testamento'=>$side,'libro'=>$book,'dificultad'=>$grade,
            'etiquetas'=>array_map('trim',explode(',',$tags)),'disciplina'=>$fields[8]??$base[$type],'pregunta'=>$title,
            'opciones'=>$opts,'correcta'=>$slots[$i],'referencia'=>$ref,'complementarias'=>$refs,'justificacion'=>$why,
            'revision'=>'pendiente','active'=>false];
        if($type==='versiculos'&&$answer!==$ref)$q['formato']='idea';
        $items[]=$q;
        [$q['opciones'][0],$q['opciones'][$slots[$i]]]=[$answer,$opts[0]];
        unset($q['correcta']);
        $q['tanda']=$batch;
        $rows[$id]=$q;
        if($errors=rs_errors($q))echo "$id ".implode(' ',$errors).' '.mb_strlen($title).'/'.max(array_map('mb_strlen',$opts)).'/'.mb_strlen($why)."\n";
        foreach($q['etiquetas'] as $tag)rs_require($tag!==''&&mb_strlen($tag)<=55,"Etiqueta inválida en $id.");
    }
    $result=rs_audit($rows);
    $alerts=array_diff_key($result['warnings'],$audit['warnings']);
    rs_require(!$result['errors']&&!$alerts&&$result['credited']===$audit['credited']+$size,
        json_encode([$result['errors'],$alerts],JSON_UNESCAPED_UNICODE));
    $seen=array_flip(array_map('rs_key',array_column($items,'pregunta')));
    foreach(glob(__DIR__.'/../php/api/questions/*/*.json') as $file){
        $data=json_decode(file_get_contents($file),true,64,JSON_THROW_ON_ERROR);
        foreach($data['levels']??[] as $level)foreach($level['questions']??[] as $q){
            rs_require(!isset($seen[rs_key($q['pregunta'])]),'Coincidencia con campaña en '.$q['pregunta']);
        }
    }
    // Incluir todos los borradores en la prueba de espacio sin escribir en el estudio.
    $edits=[];
    foreach($rows as $id=>$q)if(!$q['active'])$edits[$id]=['active'=>true,'published_at'=>'prueba']+$q;
    rs_guard_size(['edits'=>$edits]);
    $json=json_encode($items,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT)."\n";
    $file=__DIR__."/../data/sala/tandas/$batch.json";
    $handle=fopen($file,'xb');
    rs_require($handle!==false,'Ya existe el fichero.');
    try{
        rs_require(fwrite($handle,$json)===strlen($json),'Error de escritura.');
        fclose($handle);
        batch_document($result,$n,$plan,$items);
    }catch(Throwable $e){
        if(is_resource($handle))fclose($handle);
        unlink($file);
        throw $e;
    }
    echo "$batch guardada · ".$result['credited']." válidas · 0 alertas nuevas.\n";
}catch(Throwable $e){
    fwrite(STDERR,$e->getMessage()."\n");exit(1);
}

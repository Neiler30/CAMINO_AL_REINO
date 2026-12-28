<?php
declare(strict_types=1);
require_once __DIR__.'/studio_operations.php';

function editorial_catalog():array {
    return require __DIR__.'/../../data/studio-cases.php';
}
function editorial_brief(mysqli $db,int $book,int $level):array {
    $entry=questions_book_catalog()[$book-1]??null;
    if(!$entry||$level<1||$level>30)throw new InvalidArgumentException();
    $issues=[];
    [$local]=content_read($entry,$issues);
    $levels=$local['levels']??[];
    $id=studio_rows($db,'SELECT id FROM books WHERE slug=?',[$entry['slug']])[0]['id']??null;
    $dbRows=$id?content_database($db,(int)$id):[];
    $previous=0;$refs=[];$examples=[];
    for($i=1;$i<=$level;$i++){
        $pairs=content_pairs($levels[$i]['questions']??[],$dbRows[$i]??[]);
        if($i>=$level-1)foreach($pairs as $pair){
            $row=$pair['j']??$pair['d'];
            $examples[]=['id'=>$row['id'],'question'=>$row['text'],'level'=>$i];
        }
        if($i<$level)$previous+=count($pairs);
        else foreach($pairs as $pair)$refs[]=($pair['j']??$pair['d'])['citation'];
    }
    return ['previous'=>$previous,'count'=>count($refs),'examples'=>$examples,'refs'=>array_values(array_unique($refs)),
        'before'=>$levels[$level-1]['topic']??'Inicio','topic'=>$levels[$level]['topic']??'Por definir',
        'after'=>$levels[$level+1]['topic']??'Fin del libro'];
}
function editorial_input(array $raw):array {
    $out=[];
    foreach(['book'=>66,'level'=>30] as $key=>$top){
        $n=$raw[$key]??null;
        if(!is_int($n)||$n<1||$n>$top)throw new InvalidArgumentException();
        $out[$key]=$n;
    }
    if(!in_array($raw['difficulty']??'',WISDOM_DIFFICULTIES,true)) throw new InvalidArgumentException();
    $text=function($s,int $limit=700){
        if(!is_string($s)||trim($s)===''||mb_strlen($s)>$limit)throw new InvalidArgumentException();
        return trim($s);
    };
    foreach(['difficulty','discipline','theme','main','related','problem','hypothesis','goal','indu','sword','exegesis','hermeneutics','theology','history','stem','hint'] as $k){
        $out[$k]=$text($raw[$k]??null,$k==='theme'?160:700);
    }
    $rows=$raw['answers']??null;
    if(!is_array($rows)||!array_is_list($rows)||count($rows)!==4)throw new InvalidArgumentException();
    foreach($rows as $a){
        if(!is_array($a)||!array_is_list($a)||count($a)!==5)throw new InvalidArgumentException();
        $out['answers'][]=array_map($text,$a);
    }
    return $out;
}

function editorial_terms(string $text):array {
    $text=preg_replace('/\([^)]*\d+:\d+[^)]*\)/u','',$text);
    $skip=explode(' ','como esta este para sobre entre quien porque cuando donde cual cuales antes despues segun solo desde hasta texto pasaje relato versiculo tiene expresa pregunta significa');
    return array_unique(array_diff(array_filter(explode(' ',rs_key($text)),fn($w)=>mb_strlen($w)>=4),$skip));
}
function editorial_similarity(array $a,array $b):float {
    return 2*count(array_intersect($a,$b))/max(1,count($a)+count($b));
}
function editorial_overlap(string $a,string $b):bool {
    $pattern='/^(.+?)\s+(\d+):(\d+)(?:[-–](\d+))?/u';
    return preg_match($pattern,$a,$x)&&preg_match($pattern,$b,$y)&&rs_key($x[1])===rs_key($y[1])
        &&$x[2]===$y[2]&&max((int)$x[3],(int)$y[3])<=min((int)($x[4]??$x[3]),(int)($y[4]??$y[3]));
}

// Canonical book order, SQL and the file repository. Persist references and topic summaries, never a copy of the bank.
function editorial_context(mysqli $db,array $spec,int $exclude=0):array {
    $book=$spec['book'];$level=$spec['level'];
    $ids=array_column(studio_rows($db,'SELECT id,slug FROM books'),'id','slug');
    $counts=array_fill(0,4,0);$recent=[];$prior=[];$same=[];$warnings=[];$blocks=[];$matches=[];
    $topics=[];$total=$samePassage=$sameDiscipline=$longest=$special=0;$chapters=[];$near=[];$covered=[];
    $terms=editorial_terms($spec['stem']);
    $goal=editorial_terms($spec['goal']);
    $scan=function($order,$n,$row,$raw,$isSlot)use(&$counts,&$recent,&$prior,&$same,&$matches,&$total,&$warnings,&$blocks,
        &$samePassage,&$sameDiscipline,&$longest,&$special,&$chapters,&$near,&$covered,$level,$book,$terms,$spec,$goal){
        if(!$row['text']) return;
        $total++;
        $ref=$row['id']?:'Sin ID';
        $passage=$row['citation'];
        $discipline=$raw['academic_discipline']??'';
        if($discipline&&rs_key($discipline)===rs_key($spec['discipline']))$sameDiscipline++;
        $overlap=editorial_overlap($spec['main'],$passage);
        if($overlap)$samePassage++;
        if($order===$book&&$n===$level&&preg_match('/ (\d+):/',$passage,$m))$chapters[]=(int)$m[1];
        if($order===$book && $isSlot && $n<=$level){
            foreach(array_intersect($goal,editorial_terms($row['text'].' '.$row['answer'])) as $word)
                $covered[$word]=($covered[$word]??0)+1;
            if($n===$level){
                $same[]=$ref.' · '.$passage;
                $special+=(int)$row['special'];
            }else $prior[]=$ref.' · '.$passage;
        }
        if($isSlot && ($order<$book || ($order===$book && $n<=$level)) && isset($raw['opciones']) && is_array($raw['opciones'])){
            $i=array_search($row['answer'],$raw['opciones'],true);
            if(is_int($i)&&$i<4){
                $counts[$i]++;$recent[]=$i;
                $lens=array_map(fn($s)=>mb_strlen(content_text($s)),$raw['opciones']);
                if($lens[$i]===max($lens)&&count(array_keys($lens,max($lens)))===1)$longest++;
            }
        }
        $score=editorial_similarity($terms,editorial_terms($row['text']));
        $exact=rs_key($row['text'])===rs_key($spec['stem']);
        $concept=editorial_similarity($goal,editorial_terms($raw['goal']??$row['text'].' '.$row['answer']));
        $sameAnswer=editorial_similarity(editorial_terms($row['answer']),editorial_terms($spec['answers'][0][0]));
        if($overlap&&$sameAnswer>=.8)$blocks[]="El mismo pasaje ya evalúa una respuesta equivalente en $ref.";
        if($order===$book&&$n<=$level&&($overlap||$n===$level))$near[$ref]=(int)round(100*max($score,$concept));
        if($exact||$score>=.5||$concept>=.55){
            $matches[]=$ref.' · similitud '.round(100*max($score,$concept)).'%';
            if($exact||$score>=.82||$concept>=.85)$blocks[]="Reformular el objetivo o el enunciado por coincidencia con $ref.";
            else $warnings[]="Revisar posible solapamiento con $ref.";
        }
    };
    foreach(questions_book_catalog() as $entry){
        $order=$entry['order'];$issues=[];
        [$local]=content_read($entry,$issues);
        $sql=isset($ids[$entry['slug']])?content_database($db,(int)$ids[$entry['slug']]):[];
        if($order===$book && !$local && !$sql) throw new DomainException('Falta el contexto del libro.');
        for($n=1;$n<=30;$n++){
            $l=$local['levels'][$n]??[];
            if($book===$order && $n<=$level+1)$topics[$n]=$l['topic']??"Nivel $n";
            foreach(content_pairs($l['questions']??[],$sql[$n]??[]) as $pair){
                $row=$pair['j']??$pair['d'];
                $raw=$pair['json']??$pair['db'];
                $scan($order,$n,$row,$raw,true);
                if(isset($pair['j'],$pair['d'])&&$pair['j']['answer']!==$pair['d']['answer'])$scan($order,$n,$pair['d'],$pair['db'],false);
            }
        }
    }
    // Only reviewed proposals influence future questions. Concurrent drafts may be compared at approval.
    $approved=studio_rows($db,"SELECT d.book,d.level_no,r.payload FROM studio_dossiers d JOIN studio_revisions r
        ON d.id=r.dossier_id AND d.revision=r.revision WHERE d.state='approved' AND d.id<>? ORDER BY d.id",[$exclude]);
    foreach($approved as $item){
        $p=json_decode($item['payload'],true,20,JSON_THROW_ON_ERROR);
        $q=$p['question'];
        $scan((int)$item['book'],(int)$item['level_no'],content_row($q,false),$q+['goal'=>$p['spec']['goal']],true);
    }
    $last=array_slice($recent,-8);
    $pool=[0,1,2,3];
    $avoid=end($last);
    if(count($last)>=4&&$last[count($last)-4]===$last[count($last)-2]&&$last[count($last)-3]===$avoid)
        $pool=array_diff($pool,[$last[count($last)-2]]);
    if(count($pool)>1)$pool=array_diff($pool,[$avoid]);
    $weights=array_count_values($last);
    usort($pool,fn($a,$b)=>[$counts[$a],$weights[$a]??0,($a+$level+$book)%4]<=>[$counts[$b],$weights[$b]??0,($b+$level+$book)%4]);
    $position=$pool[0];
    if($chapters&&preg_match('/ (\d+):/',$spec['main'],$m)&&!in_array((int)$m[1],$chapters,true))
        $blocks[]='El capítulo principal queda fuera del recorrido registrado en el nivel. Revisa el destino.';
    arsort($near);$near=array_slice($near,0,3,true);
    $unseen=array_values(array_diff($goal,array_keys($covered)));
    if(count($same)>=CONTENT_SLOTS)$warnings[]='Nivel completo. Solo propuesta alternativa, sin sustitución automática.';
    if(count($recent)>10&&$longest/count($recent)>.5)$warnings[]='La opción correcta suele ser la más extensa en el histórico.';
    if($level>1&&!$prior)$warnings[]='Faltan niveles previos. Revisar continuidad.';
    $previous=count($prior);
    $prior=array_slice($prior,-5);
    $last=implode(' ',array_map(fn($i)=>'ABCD'[$i],$last));
    $planned=content_plan($book)[$level]??0;
    return compact('total','topics','near','covered','unseen','prior','previous','same','samePassage','sameDiscipline','matches','counts','last','longest','position','warnings','blocks','special','planned');
}
function editorial_build(mysqli $db,array $spec,int $id):array {
    $start=hrtime(true);
    $ctx=editorial_context($db,$spec,$id);
    $contextMs=round((hrtime(true)-$start)/1e6,2);
    $book=$spec['book'];$level=$spec['level'];$name=array_keys(rs_verses())[$book-1];
    $ref="ED-$book-$level-$id";
    $warnings=$ctx['warnings'];$blocks=$ctx['blocks'];
    $rows=$spec['answers'];$answer=array_shift($rows);
    array_splice($rows,$ctx['position'],0,[$answer]);
    $q=['referencia'=>$ref,'referencia_biblica'=>$spec['main'],'academic_discipline'=>$spec['discipline'],
        'pregunta'=>$spec['stem'],'opciones'=>array_column($rows,0),'respuesta_correcta'=>$answer[0],
        'justificacion'=>$answer[4],'pista'=>$spec['hint'],'difficulty'=>$spec['difficulty'],'is_wisdom_challenge'=>false];
    $check=hrtime(true);
    $seen=[];
    $errors=studio_validate_candidate($q,$seen);
    if(rs_reference($spec['main'])!==$name||!rs_reference($spec['related']))$errors[]='Revisar libro y numeración de los pasajes.';
    $core=array_merge(editorial_terms($spec['theme']),editorial_terms($spec['hypothesis']),editorial_terms($spec['goal']));
    if(!array_intersect($core,editorial_terms($spec['stem'].' '.$answer[0])))$errors[]='Falta conexión léxica entre hipótesis y pregunta.';
    $lens=array_map('mb_strlen',$q['opciones']);$notes=[];
    foreach($rows as $i=>[$value,$concept,$attraction,$cite,$reason]){
        $letter='ABCD'[$i];$faults=[];
        if(!rs_reference($cite))$faults[]='Fundamento sin referencia válida';
        elseif(!editorial_overlap($cite,$spec['main'])&&!editorial_overlap($cite,$spec['related']))
            $warnings[]="$letter · Contrastar la referencia adicional $cite con los pasajes previstos.";
        if(mb_strlen($value)<5||mb_strlen($concept)<3)$faults[]='Opción o concepto demasiado breve';
        if(rs_key($reason)===rs_key($value))$faults[]='La justificación repite la opción';
        if(mb_strlen($reason)<35||mb_strlen($attraction)<12||count(editorial_terms($reason))<3)$faults[]='Argumentación insuficiente';
        if(preg_match('/\b(todas las anteriores|ninguna de las anteriores|siempre|jamás|nunca)\b/iu',$value))$faults[]='Revisar generalización o pista evidente';
        foreach($rows as $j=>$other){
            if($j===$i)continue;
            if(rs_key($value)===rs_key($other[0])||editorial_similarity(editorial_terms($value),editorial_terms($other[0]))>=.85)
                $faults[]='Posible ambigüedad con '.'ABCD'[$j];
            if(rs_key($reason)===rs_key($other[4]))$faults[]='Justificación repetida';
        }
        $ratio=$lens[$i]/max(1,(array_sum($lens)-$lens[$i])/3);
        if($ratio>1.65||$ratio<.48)$faults[]='La longitud revela una posible pista';
        foreach($faults as $fault)$errors[]="$letter · $fault";
        $notes[]=['letter'=>$letter,'correct'=>$i===$ctx['position'],'length'=>$lens[$i],'faults'=>$faults];
    }
    $blocks=array_values(array_unique([...$blocks,...$errors]));
    $checkMs=round((hrtime(true)-$check)/1e6,2);
    $stages=[];
    $add=function($node,$label,$op,$input,$result,$seconds,$type='Simulado',$time=null,$alerts=[])use(&$stages){
        $stages[]=compact('node','label','op','input','result','seconds','type','time','alerts');
    };
    $topic=$ctx['topics'][$level];$before=$ctx['topics'][$level-1]??'Inicio del libro';
    $context="$ref · $name · ".questions_book_catalog()[$book-1]['testament']." · Nivel $level · ".$spec['difficulty'].
        "\n$before → $topic\n".$ctx['previous'].' preguntas previas en el libro · '.count($ctx['same'])." en el nivel.\nObjetivo propuesto · ".$spec['goal'];
    $context.="\nPasajes solapados · ".$ctx['samePassage']." preguntas. Coincidencias por disciplina · ".$ctx['sameDiscipline'].'.';
    $add('context','Contexto','Situar la pregunta en la campaña',"$name · Nivel $level",$context,7,'Datos locales',$contextMs,$ctx['warnings']);
    $plan=$spec['theme']."\n".$spec['problem']."\nHipótesis · ".$spec['hypothesis']."\n".$spec['discipline'].' · '.$spec['main'].' / '.$spec['related'];
    $context.="\nTérminos del objetivo ya presentes · ".(implode(', ',array_keys($ctx['covered']))?:'Ninguno');
    $plan.="\nPor contrastar en el libro · ".(implode(', ',$ctx['unseen'])?:'Revisar si el enfoque aporta algo nuevo.');
    $add('plan','Investigación','Formular el problema y la hipótesis',$context,$plan,9);
    $add('indu','Indubiblia','Consulta temática hipotética',$spec['main'].' · '.$spec['problem']."\n".$spec['hypothesis'],$spec['indu'],6,'Fuente simulada');
    $add('sword','e‑Sword','Concordancia y referencias cruzadas',$spec['indu']."\n".$spec['main'].' ↔ '.$spec['related'],$spec['sword'],6,'Fuente simulada');
    $add('exegesis','Exégesis','Leer la estructura del pasaje',$spec['indu']."\n".$spec['sword'],$spec['exegesis'],7);
    $add('hermeneutics','Hermenéutica','Delimitar la interpretación',$spec['exegesis'],$spec['hermeneutics'],6);
    $add('theology','Teología','Contrastar la implicación doctrinal',$spec['hermeneutics']."\n".$spec['hypothesis'],$spec['theology'],7);
    $add('history','Historia y lugar','Situar la escena',$spec['main'].' · '.$spec['theology'],$spec['history'],5);
    $add('writing','Redacción','Formular la pregunta y sus alternativas',$spec['goal']."\n".$spec['history']."\n".$spec['hermeneutics'],$spec['stem']."\n".implode("\n",array_map(fn($i)=>'ABCD'[$i].' · '.$rows[$i][0],range(0,3))),9);
    foreach($rows as $i=>[$value,$concept,$why,$bib,$reason]){
        $n=$notes[$i];$type=$n['correct']?'Correcta':'Distractor';
        $add('options','Alternativas','Revisar opción '.$n['letter'].' · '.$type,$spec['stem']."\n".$value,
            "$concept · $bib\nPor qué atrae · $why\n".($n['correct']?'Fundamento':'Error')." · $reason",7,'Análisis simulado',null,$n['faults']);
    }
    $add('validation','Validación','Comprobar estructura y citas',$ref,implode("\n",$errors)?:'Cuatro alternativas y una clave. Referencias dentro del índice local. El respaldo interpretativo requiere lectura humana.',5,'Automática local',$checkMs,$errors);
    $add('quality','Calidad','Revisar continuidad, distribución y pistas',$ctx['total'].' preguntas comparadas',
        'Histórico A / B / C / D · '.implode(' / ',$ctx['counts'])."\nÚltimas · ".$ctx['last']." → ".'ABCD'[$ctx['position']]."\nLongitudes · ".implode(' / ',$lens)."\n".implode("\n",$ctx['matches']),6,'Automática local',null,array_merge($warnings,$blocks));
    $add('json','JSON',$blocks?'Devolver a redacción':'Preparar revisión humana',$ref,$blocks?'Corrige las incidencias y vuelve a validar.':'Propuesta preparada. Sin publicación automática.',4,'Local',null,$blocks);
    return ['spec'=>$spec,'context'=>$ctx,'stages'=>$stages,'question'=>$q,'notes'=>$notes,'warnings'=>$warnings,'blocks'=>$blocks];
}

function editorial_get(mysqli $db,int $id,int $revision=0):array {
    $row=studio_rows($db,"SELECT r.*,d.revision latest FROM studio_revisions r JOIN studio_dossiers d ON d.id=r.dossier_id
        WHERE d.id=? AND r.revision=IF(?=0,d.revision,?)",[$id,$revision,$revision])[0]??null;
    if(!$row) throw new DomainException('Expediente no disponible.');
    $payload=json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR);
    unset($row['payload']);
    return $row+$payload;
}
function editorial_list(mysqli $db,int $page):array {
    $total=(int)studio_rows($db,'SELECT COUNT(*) n FROM studio_dossiers')[0]['n'];
    $pages=max(1,(int)ceil($total/8));$page=min($pages,max(1,$page));
    $records=studio_rows($db,'SELECT * FROM studio_dossiers ORDER BY updated_at DESC,id DESC LIMIT 8 OFFSET '.(($page-1)*8));
    $books=array_keys(rs_verses());$cases=editorial_catalog();$difficulties=WISDOM_DIFFICULTIES;
    return compact('records','page','pages','total','books','cases','difficulties');
}
function editorial_save(mysqli $db,array $input):array {
    $id=$input['id']??0;
    $action=$input['decision']??'draft';
    $note=$input['note']??'';
    if(!is_int($id)||$id<0||!is_string($note)||mb_strlen($note)>600||
       !in_array($action,['draft','approved','rejected'],true)) throw new InvalidArgumentException();
    $db->begin_transaction();
    try {
        if($id){
            if($action==='approved')studio_rows($db,'SELECT id FROM studio_dossiers ORDER BY id FOR UPDATE');
            $head=studio_rows($db,'SELECT * FROM studio_dossiers WHERE id=? FOR UPDATE',[$id])[0]??null;
            if(!$head||(int)$head['revision']!==($input['revision']??null)) throw new DomainException('Existe otra revisión. Vuelve a abrir el expediente.');
            $old=editorial_get($db,$id);
            $revision=(int)$head['revision']+1;
            if(!trim($note))throw new DomainException('Describe la corrección o el motivo del dictamen.');
            if($action==='draft'){
                $spec=editorial_input($input['spec']??[]);
                if($spec['book']!==$old['spec']['book']||$spec['level']!==$old['spec']['level'])throw new DomainException('El libro y el nivel pertenecen al expediente original.');
            }else{
                if($head['state']==='approved'||$head['state']==='rejected')throw new DomainException('Crea una nueva revisión antes de dictaminar.');
                $spec=$old['spec'];
            }
        }else{
            if($action!=='draft')throw new InvalidArgumentException();
            $spec=editorial_input($input['spec']??[]);
            $revision=1;
            $stmt=$db->prepare('INSERT INTO studio_dossiers(book,level_no,title,updated_at) VALUES(?,?,?,UTC_TIMESTAMP())');
            $stmt->execute([$spec['book'],$spec['level'],$spec['theme']]);
            $id=$stmt->insert_id;
        }
        if($action==='draft'){
            $p=editorial_build($db,$spec,$id);
            $state=$p['blocks']?'correction':'pending';
        }else{
            $p=array_intersect_key($old,array_flip(['spec','context','stages','question','notes','warnings','blocks']));
            if($action==='approved'){
                if($head['state']!=='pending'||($input['checked']??false)!==true)throw new DomainException('Revisa las cuatro alternativas, pasajes y continuidad.');
                $fresh=editorial_build($db,$spec,$id);
                if($fresh['blocks']||$fresh['question']!==$old['question']||$fresh['context']!==$old['context'])
                    throw new DomainException('El contexto ha cambiado. Edita y revalida antes de aprobar.');
            }
            $state=$action;
        }
        $p['note']=$note;
        $db->prepare('INSERT INTO studio_revisions(dossier_id,revision,state,payload,created_at) VALUES(?,?,?,?,UTC_TIMESTAMP())')
            ->execute([$id,$revision,$state,json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
        $db->prepare('UPDATE studio_dossiers SET state=?, revision=?, title=?, updated_at=UTC_TIMESTAMP() WHERE id=?')
            ->execute([$state,$revision,$spec['theme'],$id]);
        $db->commit();
        return editorial_get($db,$id);
    }catch(Throwable $e){$db->rollback();throw $e;}
}

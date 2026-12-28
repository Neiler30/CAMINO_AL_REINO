<?php
declare(strict_types=1);
require_once __DIR__.'/content_audit.php';
require_once __DIR__.'/room_catalog.php';

const STUDIO_TOOLS = [
    'campaign_inventory' => 'Inventario de preguntas',
    'campaign_validate' => 'Validación de campaña',
];
const STUDIO_STAGES = ['Investigación','Consulta de fuentes','Análisis exegético','Análisis teológico','Redacción','Validación','Estructuración JSON','Almacenamiento'];
const STUDIO_SPECIALTIES = [
    'research'=>'Investigación bíblica','hermeneutics'=>'Hermenéutica','exegesis'=>'Exégesis',
    'theology'=>'Teología sistemática','history'=>'Contexto histórico','geography'=>'Geografía bíblica',
    'languages'=>'Idiomas bíblicos','intertext'=>'Intertextualidad','writing'=>'Redacción de preguntas',
    'review'=>'Validación académica','json'=>'Generación JSON'
];

function studio_rows(mysqli $db, string $sql, array $values=[]): array {
    $stmt=$db->prepare($sql);
    $stmt->execute($values);
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Shared by campaign_validate (stdio and panel) and the private editorial review.
function studio_validate_candidate(array $q,array &$seen):array {
    $r=content_row($q,false);
    if(isset($seen[$r['key']]))$r['errors'][]='Enunciado repetido';
    $seen[$r['key']]=true;
    return $r['errors'];
}

// Only predefined labels, catalog keys and aggregate counts can reach telemetry.
function studio_run(mysqli $db,string $tool,int $book,string $transport): array {
    $entry=questions_book_catalog()[$book-1]??null;
    if (!$entry || !isset(STUDIO_TOOLS[$tool]) || !in_array($transport,['panel','stdio'],true)) {
        throw new InvalidArgumentException();
    }
    $start=hrtime(true);
    $date=(new DateTimeImmutable('now',new DateTimeZone('UTC')))->format('Y-m-d H:i:s.v');
    $agent='Inspector de campaña';
    $stages=[];
    $failure=false;
    $step=function(int $id,string $label,?callable $work) use (&$stages,&$failure,$start,$agent) {
        $t=hrtime(true);
        $state='skipped';
        $result=$failure?'Omitida tras un error':'Requiere intervención editorial';
        if ($work && !$failure) {
            try {
                [$state,$result]=$work();
            } catch (Throwable $e) {
                $state='error';
                $result='No fue posible completar esta etapa. Revisa la fuente y su formato.';
            }
            $failure=$state==='error';
        }
        $stages[]=['step'=>$id,'offset'=>round(($t-$start)/1e6,3),'ms'=>$state==='skipped'?0:round((hrtime(true)-$t)/1e6,3),
            'state'=>$state,'agent'=>$state==='skipped'?null:$agent,'tool'=>$label,'result'=>$result];
    };
    $data=$rows=[];
    $step(0,'Catálogo de campaña',function()use(&$data,&$rows,$entry){
        $issues=[];
        [$data]=content_read($entry,$issues);
        if (empty($data['levels']) || $issues) return ['error','Archivo ausente o ilegible'];
        foreach ($data['levels'] as $level) foreach ($level['questions'] as $q) $rows[]=$q;
        return ['ok',count($rows).' preguntas localizadas en '.count($data['levels']).' niveles del archivo'];
    });
    $step(1,'Índice de versificación',function()use(&$rows){
        $refs=0;
        foreach ($rows as $q) {
            [$ref]=content_citation($q,content_text($q['pregunta']??''));
            if (rs_reference($ref)) $refs++;
        }
        $other=count($rows)-$refs;
        return [$other?'warning':'ok',"$refs referencias simples verificadas por numeración. $other compuestas o por revisar."];
    });
    // Editorial work is never inferred from the presence of a file.
    foreach ([2,3,4] as $id) $step($id,'Sin asignar',null);
    $step(5,$tool==='campaign_validate'?'Auditoría y Sabiduría':'Recuento de niveles',function()use($tool,$entry,&$data,&$rows){
        if (!$rows) return ['error','El libro aún no contiene preguntas'];
        if ($tool==='campaign_inventory') {
            $n=count(array_filter($data['levels'],fn($l)=>count($l['questions'])===CONTENT_SLOTS));
            return ['ok',"$n niveles con diez preguntas"];
        }
        $errors=count(wisdom_audit($entry,$data)['errors']);
        $seen=[];
        foreach ($rows as $q) {
            if(studio_validate_candidate($q,$seen))$errors++;
        }
        return [$errors?'error':'ok',"$errors incidencias de estructura, duplicados y desafíos"];
    });
    $summary=[];
    $step(6,'Serializador JSON',function()use(&$summary,&$rows,$book){
        $summary=['book'=>$book,'questions'=>count($rows),'challenges'=>count(array_filter(array_column($rows,'is_wisdom_challenge')))];
        $encoded=json_encode($summary,JSON_THROW_ON_ERROR);
        return ['ok','Informe agregado de '.strlen($encoded).' bytes'];
    });
    $step(7,'Repositorio JSON',function()use($entry){
        return is_readable(wisdom_path($entry)??'')?['ok','Origen legible · sin escritura en el banco']:['error','Repositorio inaccesible'];
    });
    $status=$failure?'error':'ok';
    $result=$failure?array_values(array_filter($stages,fn($s)=>$s['state']==='error'))[0]['result']
        :$summary['questions'].' preguntas · '.$summary['challenges'].' desafíos · Alertas '.count(array_filter($stages,fn($s)=>$s['state']==='warning'));
    $duration=round((hrtime(true)-$start)/1e6,3);
    $stmt=$db->prepare('INSERT INTO studio_operations (started,agent,tool,transport,book,duration_ms,status,result,stages) VALUES (?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$date,$agent,$tool,$transport,$book,$duration,$status,$result,json_encode($stages,JSON_THROW_ON_ERROR)]);
    return ['id'=>$stmt->insert_id,'status'=>$status,'result'=>$result,'summary'=>$summary];
}

function studio_register(mysqli $db,array $input): void {
    $alias=$input['alias']??null;
    $specialty=$input['specialty']??'';
    if (!is_string($alias)||!preg_match('/^[\pL][\pL -]{2,39}$/uD',$alias)||!is_string($specialty)
        ||!isset(STUDIO_SPECIALTIES[$specialty])||!in_array($input['state']??null,['planned','configured'],true)
        ||mb_strtolower($alias)==='inspector de campaña') throw new InvalidArgumentException();
    $stmt=$db->prepare('INSERT INTO studio_agents(alias,specialty,state,created_at) VALUES (?,?,?,UTC_TIMESTAMP())');
    $stmt->execute([$alias,$specialty,$input['state']]);
}

function studio_snapshot(mysqli $db,array $input): array {
    $where=[];
    $values=[];
    foreach (['tool'=>array_keys(STUDIO_TOOLS),'status'=>['ok','error'],'transport'=>['panel','stdio'],'agent'=>['Inspector de campaña']] as $field=>$allowed) {
        $v=$input[$field]??'';
        if ($v==='') continue;
        if (!in_array($v,$allowed,true)) throw new InvalidArgumentException();
        $where[]="$field=?";
        $values[]=$v;
    }
    $filter=$where?' WHERE '.implode(' AND ',$where):'';
    $total=(int)studio_rows($db,'SELECT COUNT(*) n FROM studio_operations'.$filter,$values)[0]['n'];
    $pages=max(1,(int)ceil($total/10));
    $page=min($pages,max(1,(int)($input['page']??1)));
    $history=studio_rows($db,'SELECT * FROM studio_operations'.$filter.' ORDER BY id DESC LIMIT 10 OFFSET '.(($page-1)*10),$values);
    foreach ($history as &$row) $row['stages']=json_decode($row['stages'],true,32,JSON_THROW_ON_ERROR);
    $stats=studio_rows($db,"SELECT COUNT(*) total,COALESCE(SUM(status='ok'),0) success,COALESCE(SUM(status='error'),0) failed,
        ROUND(AVG(duration_ms),2) average,MAX(id) latest,MAX(started) lastRun,MAX(IF(transport='stdio',started,NULL)) lastMcp,
        MAX(IF(transport='panel',started,NULL)) lastPanel
        FROM studio_operations")[0];
    $activity=studio_rows($db,"SELECT DATE(started) day,COUNT(*) total,SUM(status='error') failed FROM studio_operations
        WHERE started>=UTC_DATE()-INTERVAL 6 DAY GROUP BY DATE(started) ORDER BY day");
    $agents=studio_rows($db,'SELECT alias,specialty,state FROM studio_agents ORDER BY id DESC');
    $books=array_map(fn($b)=>$b['name'],questions_book_catalog());
    $available=is_readable(__DIR__.'/../api/questions/antiguo') && is_readable(__DIR__.'/../../data/sala/versificacion.json');
    $server=is_readable(__DIR__.'/../../tools/studio_mcp.php');
    $usage=array_column(studio_rows($db,'SELECT tool,MAX(started) lastRun FROM studio_operations GROUP BY tool'),'lastRun','tool');
    return compact('agents','history','stats','pages','page','total','activity','books','available','server','usage')+
        ['tools'=>STUDIO_TOOLS,'connections'=>[],'steps'=>STUDIO_STAGES,'categories'=>STUDIO_SPECIALTIES,'today'=>gmdate('Y-m-d')];
}

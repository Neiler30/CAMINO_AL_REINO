<?php
declare(strict_types=1);
require_once __DIR__.'/room_audit.php';

const ROOM_BOOKS = ['antiguo'=>'Antiguo Testamento','nuevo'=>'Nuevo Testamento'];
const ROOM_GRADES = ['facil'=>'Fácil','media'=>'Media','dificil'=>'Difícil'];
const ROOM_MODES = [
    'puntuacion'=>['Desafío entre amigos',10,30,10,'Cada participante compite por su propio marcador. Gana quien suma más puntos.'],
    'duelo'=>['Duelo 1 vs 1',5,20,2,'Dos rivales y un único ganador por ronda.'],
    'rapido'=>['Rápida 1 vs 1',8,8,2,'Dos jugadores contra el reloj. El primer acierto cierra la ronda.'],
    'eliminacion'=>['Eliminación',10,25,10,'Cada error cuesta una vida. Sin vidas sigues como espectador.'],
    'cooperativo'=>['Cooperativo de clan',20,30,10,'Miembros de un mismo clan activo suman aciertos para una meta común.']
];

function rs_default_rules():array {
    $modes=[];
    foreach(ROOM_MODES as $id=>[$name,$rounds,$seconds,$limit]){
        $modes[$id]=['open'=>true,'grade'=>'media','rounds'=>$rounds,'seconds'=>$seconds,'limit'=>$limit];
    }
    return ['modes'=>$modes,'books'=>array_keys(ROOM_BOOKS),'types'=>array_keys(ROOM_CATEGORIES)];
}

function rs_install(mysqli $db):void {
    $db->query("CREATE TABLE IF NOT EXISTS room_studio (
        id TINYINT PRIMARY KEY, revision INT UNSIGNED NOT NULL DEFAULT 0,
        content MEDIUMTEXT NOT NULL, actor INT NULL, changed_at DATETIME NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->query("INSERT IGNORE INTO room_studio(id,content) VALUES(1,'{}')");
}

// El catálogo desplegado es inmutable. Los ajustes locales sobreviven a las actualizaciones.
function rs_read(mysqli $db):array {
    $row=null;
    try {
        $row=$db->query('SELECT revision,content FROM room_studio WHERE id=1')->fetch_assoc();
    } catch(mysqli_sql_exception $e) {
        if($e->getCode()!==1146) throw $e;
    }
    $data=json_decode($row['content']??'{}',true,32,JSON_THROW_ON_ERROR);
    return ['revision'=>(int)($row['revision']??0),'rules'=>$data['rules']??rs_default_rules(),'edits'=>$data['edits']??[]];
}

function rs_require(bool $valid,string $message):void {
    if(!$valid) throw new DomainException($message);
}
function rs_save(mysqli $db,array $doc,int $actor):void {
    $stmt=$db->prepare('UPDATE room_studio SET revision=revision+1,content=?,actor=?,changed_at=NOW() WHERE id=1 AND revision=?');
    $stmt->execute([json_encode(['rules'=>$doc['rules'],'edits'=>$doc['edits']],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$actor,$doc['revision']]);
    rs_require($stmt->affected_rows===1,'Otro administrador guardó cambios. Recarga la página antes de editar.');
}
function rs_validate_rules(array $raw):array {
    $rules=rs_default_rules();
    foreach(['books','types'] as $field) {
        $rules[$field]=array_values(array_intersect($rules[$field],$raw[$field]??[]));
        rs_require((bool)$rules[$field],'Deja al menos un testamento y una categoría activos.');
    }
    foreach(ROOM_MODES as $id=>[$name,,,$limit]){
        $p=$raw['modes'][$id]??[];
        foreach(['limit'=>[2,$limit],'rounds'=>[1,100],'seconds'=>[5,100]] as $field=>[$min,$max]){
            $v=$p[$field]??null;
            rs_require(is_int($v)&&$v>=$min&&$v<=$max,"Revisa los valores de $name.");
            $rules['modes'][$id][$field]=$v;
        }
        $grade=$p['grade']??'media';
        rs_require(isset(ROOM_GRADES[$grade]),"Revisa la dificultad de $name.");
        $rules['modes'][$id]['grade']=$grade;
        $rules['modes'][$id]['open']=($p['open']??false)===true;
    }
    rs_require((bool)array_filter(array_column($rules['modes'],'open')),'Mantén una modalidad activa.');
    return $rules;
}

function rs_rows(array $doc):array {
    return rs_catalog($doc['edits']);
}
function rs_banks(array $doc):array {
    // Las partidas solo leen la base, las tandas aprobadas y las ediciones publicadas.
    return rs_index(rs_catalog($doc['edits'],false));
}
function rs_count(array $banks):array {
    $counts=[];
    foreach($banks as $book=>$bank) {
        $counts[$book]=array_fill_keys(array_keys(ROOM_CATEGORIES),0);
        foreach($bank as $parts)foreach($parts as $type=>$_)$counts[$book][$type]++;
    }
    return $counts;
}

function rs_edit(array $doc,array $input,int $actor=0):array {
    $rows=rs_rows($doc);
    $id=$input['id']??'';
    rs_require($id===''||isset($rows[$id]),'Pregunta desconocida.');
    if($input['action']==='restore'){
        rs_require(isset($doc['edits'][$id]),'Esta pregunta no tiene cambios.');
        rs_require(!isset($rows[$id]['published_at']),'Edita o pausa la pregunta publicada para conservar el registro de su tanda.');
        unset($doc['edits'][$id]);
        $restored=rs_rows($doc);
        if(isset($restored[$id])){
            $title=rs_key($restored[$id]['pregunta']);
            foreach($restored as $key=>$q)rs_require($id===$key||rs_key($q['pregunta'])!==$title,'Otra pregunta usa el enunciado original. Modifícala antes de restaurar.');
        }
    } else {
        $old=$rows[$id]??null;
        $d=$input['question'];
        $book=$d['testamento'];$type=$d['tipo'];
        rs_require(isset(ROOM_BOOKS[$book],ROOM_CATEGORIES[$type],ROOM_GRADES[$d['dificultad']]),'Revisa la clasificación.');
        $text=static function($s,$max,$min=1){
            $s=trim((string)$s);
            rs_require(mb_strlen($s)>=$min&&mb_strlen($s)<=$max&&!preg_match('/[[:cntrl:]]/u',$s),"Cada campo debe tener entre $min y $max caracteres.");
            return $s;
        };
        $title=$text($d['pregunta'],145,6);
        foreach($rows as $key=>$row)rs_require($id===$key||rs_key($row['pregunta'])!==rs_key($title),'Ese enunciado ya existe.');
        $answers=array_values(array_map(fn($a)=>$text($a,70),$d['opciones']));
        rs_require(count($answers)===4&&count(array_unique(array_map('mb_strtolower',$answers)))===4,'Escribe cuatro opciones diferentes.');
        $ref=$text($d['referencia'],45);
        rs_require((bool)preg_match('/^.+ [1-9]\d*:[1-9]\d*(?:-\d+)?$/u',$ref),'Usa una cita como Mateo 5:1-12.');
        $topic=$old['tema']??null;
        if(!$old||$old['testamento']!==$book||$old['tipo']!==$type){
            $topic=max(10000,max(array_column($rows,'tema'))+1);
        }
        $q=['tema'=>$topic,'tipo'=>$type,'pregunta'=>$title,'opciones'=>$answers,'referencia'=>$ref,
            'dificultad'=>$d['dificultad'],'justificacion'=>$text($d['justificacion'],130,30),'testamento'=>$book,'active'=>($d['active']??false)===true];
        if($type==='versiculos'&&$answers[0]!==$ref)$q['formato']='idea';
        if(!$id)$id='extra-'.bin2hex(random_bytes(8));
        $q=rs_metadata($id,$q);
        foreach(['etiquetas','complementarias'] as $field){
            $values=$d[$field]??$q[$field];
            rs_require(is_array($values)&&count($values)<=12,'Máximo 12 etiquetas o referencias adicionales.');
            $q[$field]=array_values(array_unique(array_map(fn($v)=>$text($v,55),$values)));
        }
        $q['disciplina']=$text($d['disciplina']??$q['disciplina'],65);
        $q['tanda']=$old['tanda']??'Manual';
        if(isset($old['published_at']))$q+=array_intersect_key($old,array_flip(['published_at','publisher']));
        $errors=rs_errors($q);
        rs_require(!$errors,implode(' ',$errors));
        if(($d['reviewed']??false)===true){
            rs_require($actor>0,'La revisión requiere un administrador.');
            $q['revision']='revisada';
            $q['revisor']=$actor;
            $q['reviewed_at']=gmdate('c');
        }
        $batchDraft=str_starts_with($id,'sala-')&&!isset($q['published_at']);
        $legacy=$old&&$q['tanda']==='Base'&&$old['revision']==='pendiente'&&empty($old['needs_review'])&&
            rs_payload($old)==rs_payload($q)&&$old['testamento']===$book;
        if(!$legacy&&$q['revision']!=='revisada')$q['needs_review']=true;
        if($batchDraft||!empty($q['needs_review']))$q['active']=false;
        $doc['edits'][$id]=$q;
    }
    rs_guard_size($doc);
    return $doc;
}

function rs_publish_batch(array $doc,string $batch,int $actor):array {
    rs_require($actor>0&&preg_match('/^SALA-\d{3,}$/D',$batch)===1,'Tanda desconocida.');
    $rows=rs_rows($doc);
    $report=rs_audit($rows);
    $info=$report['batches'][$batch]??null;
    rs_require($info&&$info['expected']>0&&$info['total']===$info['expected']&&!$info['errors']&&$info['reviewed']===$info['total']&&!$info['released'],
        'Se requiere una tanda completa con todas sus preguntas válidas, revisadas y sin publicar.');
    $now=gmdate('c');
    foreach($rows as $id=>$q){
        if($q['tanda']!==$batch)continue;
        rs_require(!empty($q['revisor']),'Falta identificar al revisor.');
        $doc['edits'][$id]=['active'=>true,'published_at'=>$now,'publisher'=>$actor]+$q;
    }
    rs_guard_size($doc);
    return $doc;
}

function rs_guard_size(array $doc):void {
    $bytes=[];
    foreach(rs_banks($doc) as $book=>$bank){
        foreach($bank as $parts){
            foreach($parts as $q){
                $bytes[]=strlen(json_encode(rs_compact_row($q+['testamento'=>$book]),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
            }
        }
    }
    rsort($bytes);
    rs_require(array_sum(array_slice($bytes,0,100))+strlen('{"v":2,"rows":[]}')+99<=65535,'Acorta las preguntas más largas para conservar las partidas de 100 rondas.');
}

// Solo la identidad pública del clan del anfitrión en las partidas cooperativas.
function rs_room_clan(mysqli $db,int $host,array $config):?array {
    if(($config['mode']??'')!=='cooperativo')return null;
    $s=$db->prepare('SELECT g.name,g.shield_id FROM group_members m JOIN groups g ON g.id=m.group_id AND g.is_active=1 WHERE m.user_id=? LIMIT 1');
    $s->execute([$host]);
    $row=$s->get_result()->fetch_assoc();
    if(!$row)return null;
    return ['name'=>$row['name'],'shield'=>max(1,min(6,(int)$row['shield_id']))];
}
function rs_clan(mysqli $db,int $user):int {
    $s=$db->prepare('SELECT m.group_id FROM group_members m JOIN groups g ON g.id=m.group_id AND g.is_active=1 WHERE m.user_id=? LIMIT 1');
    $s->execute([$user]);
    return (int)($s->get_result()->fetch_row()[0]??0);
}
function rs_check_clan(mysqli $db,int $host,array $members):void {
    $clan=rs_clan($db,$host);
    rs_require($clan>0,'Para jugar en cooperativo necesitas un clan activo.');
    foreach($members as $uid)rs_require(rs_clan($db,(int)$uid)===$clan,'El cooperativo es solo para integrantes del mismo clan activo.');
}
function rs_validate_config(array $raw,array $rules,int $count=1,bool $preview=false):array {
    $mode=$raw['mode']??'puntuacion';
    $rule=$rules['modes'][$mode]??null;
    rs_require($rule&&($preview||$rule['open']),'Esa modalidad está en pausa. Elige otra.');
    $cfg=room_settings($raw+['dificultad'=>$rule['grade']??'media','num_preguntas'=>$rule['rounds'],'num_rondas'=>$rule['rounds'],'tiempo_por_pregunta'=>$rule['seconds']]);
    rs_require($preview||(($cfg['tematica']==='completa'||in_array($cfg['tematica'],$rules['books'],true))&&
        ($cfg['tipo_preguntas']==='mixto'||in_array($cfg['tipo_preguntas'],$rules['types'],true))),'La selección ha cambiado. Actualiza las reglas de la sala.');
    rs_require($count<=$cfg['max_jugadores']&&$cfg['max_jugadores']<=$rule['limit'],'Revisa el cupo. Esta modalidad admite hasta '.$rule['limit'].' jugadores y debe haber espacio para todos.');
    return $cfg;
}
function rs_post_config(mysqli $db,int $host,array $input,array $members=[]):array {
    $fields=['tematica','tipo_preguntas','dificultad','num_preguntas','num_rondas','tiempo_por_pregunta','max_jugadores','num_vidas','vida_inicial','objetivo_aciertos'];
    $raw=['mode'=>$input['modo']??'puntuacion']+array_intersect_key($input,array_flip($fields));
    foreach(['activar_poderes','bonus_velocidad','sistema_vidas'] as $key)$raw[$key]=!empty($input[$key]);
    require_once __DIR__.'/room_balance.php';
    $policy=bal_rules($db);
    $raw['roomPrize']=rb_options($policy,$raw['mode'],isset($input['roomPrize'])?$input['roomPrize']==='1':$policy['default']);
    $doc=rs_read($db);
    $cfg=rs_validate_config($raw,$doc['rules'],count($members));
    rs_available($cfg,rs_capacity(rs_banks($doc),$doc['rules']));
    if($cfg['mode']==='cooperativo')rs_check_clan($db,$host,$members);
    return $cfg;
}

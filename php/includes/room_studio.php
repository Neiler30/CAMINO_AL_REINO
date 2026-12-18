<?php
declare(strict_types=1);
require_once __DIR__.'/room_questions.php';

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
    $rows=[];
    foreach(ROOM_BOOKS as $book=>$_){
        foreach(room_bank($book) as $topic=>$parts) foreach($parts as $type=>$q){
            $id="$book-$topic-$type";
            $rows[$id]=$q+['testamento'=>$book,'active'=>true];
        }
    }
    return array_replace($rows,$doc['edits']);
}
function rs_banks(array $doc):array {
    $banks=['antiguo'=>[],'nuevo'=>[]];
    foreach(rs_rows($doc) as $q){
        if(!$q['active'])continue;
        $book=$q['testamento'];
        unset($q['active'],$q['testamento']);
        $banks[$book][$q['tema']][$q['tipo']]=$q;
    }
    return $banks;
}
function rs_count(array $banks):array {
    $counts=[];
    foreach($banks as $book=>$bank) {
        $counts[$book]=array_fill_keys(array_keys(ROOM_CATEGORIES),0);
        foreach($bank as $parts)foreach($parts as $type=>$_)$counts[$book][$type]++;
    }
    return $counts;
}

function rs_edit(array $doc,array $input):array {
    $rows=rs_rows($doc);
    $id=$input['id']??'';
    rs_require($id===''||isset($rows[$id]),'Pregunta desconocida.');
    if($input['action']==='restore'){
        rs_require(isset($doc['edits'][$id]),'Esta pregunta no tiene cambios.');
        unset($doc['edits'][$id]);
        $restored=rs_rows($doc);
        if(isset($restored[$id])){
            $title=mb_strtolower($restored[$id]['pregunta']);
            foreach($restored as $key=>$q)rs_require($id===$key||mb_strtolower($q['pregunta'])!==$title,'Otra pregunta usa el enunciado original. Modifícala antes de restaurar.');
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
        foreach($rows as $key=>$row)rs_require($id===$key||mb_strtolower($row['pregunta'])!==mb_strtolower($title),'Ese enunciado ya existe.');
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
        $doc['edits'][$id]=$q;
    }
    $bytes=[];
    foreach(rs_banks($doc) as $book=>$bank){
        $complete=0;
        foreach($bank as $parts){
            if(count($parts)===count(ROOM_CATEGORIES))$complete++;
            foreach($parts as $q){
                $bytes[]=strlen(json_encode($q+['testamento'=>$book,'respuesta_correcta'=>$q['opciones'][0]],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
            }
        }
        rs_require($complete>=100,'Conserva 100 temas completos por testamento para admitir partidas largas sin repetir escenas.');
    }
    rsort($bytes);
    rs_require(array_sum(array_slice($bytes,0,100))+101<=65535,'Acorta las preguntas más largas para conservar las partidas de 100 rondas.');
    return $doc;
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
    $cfg=rs_validate_config($raw,rs_read($db)['rules'],count($members));
    if($cfg['mode']==='cooperativo')rs_check_clan($db,$host,$members);
    return $cfg;
}

<?php
declare(strict_types=1);
require_once __DIR__.'/campaign.php';
require_once __DIR__.'/treasures.php';
require_once __DIR__.'/balance.php';

require_once __DIR__.'/pulse_rich.php';
const KP_CATEGORIES=['daily'=>'Recompensas diarias','gifts'=>'Premios pendientes','achievements'=>'Logros','rank'=>'Ranking','campaign'=>'Campaña','hearts'=>'Vidas','events'=>'Eventos','clans'=>'Clanes','news'=>'Noticias'];
// Category, route, default title, body, additional allowed substitutions, transactional.
const KP_MESSAGES=[
 'daily'=>['daily','inicio#diaria','¡Tu recompensa diaria te espera!','No olvides recogerla antes de que termine el día.',[],true],
 'daily_again'=>['daily','inicio#diaria','Un regalo para ti, {player_name}','Tu recompensa de hoy sigue disponible.',[],true],
 'gifts'=>['gifts','premios#rewards','¡Tienes un reconocimiento esperándote!','Entra a Camino al Reino y descubre tu recompensa.',['pending_rewards'],true],
 'gifts_again'=>['gifts','premios#rewards','Premios por recoger','Aún tienes regalos pendientes en el Reino. Total · {pending_rewards}',['pending_rewards'],true],
 'achievement'=>['achievements','premios#achievements','¡Nuevo reconocimiento!','Has conseguido el logro «{achievement_name}». Tu colección sigue creciendo.',['achievement_name'],true],
 'passed'=>['rank','ranking','Han superado tu puntuación','Ahora ocupas el puesto #{rank_position}. ¿Volvemos al Camino?',['rank_position','points_difference'],false],
 'near'=>['rank','ranking','¡Estás muy cerca!','Te faltan {points_difference} puntos para alcanzar el siguiente puesto.',['rank_position','points_difference'],false],
 'campaign'=>['campaign','camino','¡Tu aventura continúa!','Te esperan nuevos desafíos en {book_name}, nivel {current_level}.',['current_level','book_name'],false],
 'hearts'=>['hearts','camino','¡Tus corazones están listos!','Ya puedes continuar tu aventura.',[],true],
 'upcoming'=>['events','eventos','Nuevo evento en el Reino','Muy pronto comienza {event_name}.',['event_name'],false],
 'started'=>['events','eventos','¡Comenzó el evento!','Ya puedes participar en {event_name}.',['event_name'],false],
 'closing'=>['events','eventos','Últimas horas','Aún estás a tiempo de participar en {event_name}.',['event_name'],false],
 'event_gift'=>['events','eventos','¡Ganaste un premio!','Recoge tu recompensa de {event_name}.',['event_name'],true],
 'invite'=>['clans','clanes','Invitación de clan','Un clan te invita a caminar en compañía.',[],true],
 'activity'=>['clans','clanes','Noticias de tu clan','Tienes novedades de tu equipo. Entra para verlas.',[],false],
 'mission'=>['clans','clanes','Misión colectiva','Tu clan tiene una nueva misión.',[],false],
 'goal'=>['clans','clanes','¡Objetivo completado!','Descubre lo que ha conseguido tu clan.',[],false],
 'news'=>['news','documentacion#versiones','Novedades del Reino','{release_name}',['release_name'],false]
];
const KP_RANGES=[
 'promo'=>[3,0,10,'Promocionales por día'],'gap'=>[30,1,240,'Pausa entre avisos (min)'],
 'dailyDelay'=>[3,3,12,'Segundo aviso diario (h)'],'giftPeriod'=>[72,24,720,'Ciclo de premios (h)'],
 'giftDelay'=>[24,3,360,'Segundo aviso de premios (h)'],'inactive'=>[72,24,720,'Inactividad de campaña (h)'],
 'near'=>[50,1,500,'Cercanía en puntos'],'ending'=>[3,1,12,'Final de evento (h)']
];
function kp_defaults():array {
    $cfg=['start'=>'21:00','end'=>'08:00','limits'=>array_map(fn($limit)=>$limit[0],KP_RANGES)];
    foreach(KP_CATEGORIES as $cat=>$label){
        $cfg['rules'][$cat]=['enabled'=>true,'hours'=>['daily'=>3,'achievements'=>6,'gifts'=>12,'rank'=>24,'campaign'=>168,'hearts'=>6,'events'=>2,'clans'=>4,'news'=>24][$cat],
            'max'=>in_array($cat,['daily','gifts','hearts','clans','events'])?2:1,'priority'=>'normal'];
    }
    foreach(KP_MESSAGES as $key=>$m) $cfg['templates'][$key]=['title'=>$m[2],'message'=>$m[3]]+kp_design($key,$m[0]);
    return $cfg;
}
function kp_config(mysqli $db):array {
    $row=gp_rows($db,'SELECT settings FROM pulse_config WHERE id=1')[0]??[];
    return array_replace_recursive(kp_defaults(),json_decode($row['settings']??'{}',true));
}
function kp_vars(string $key):array {return array_merge(['player_name','guide'],KP_MESSAGES[$key][4]);}
function kp_check(bool $ok,string $error='Datos incorrectos.'):void { if(!$ok)throw new DomainException($error); }
function kp_hours(array $input):array {
    foreach(['start','end'] as $name) kp_check(is_string($input[$name]??null)&&preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$input[$name]),'Revisa el horario de descanso.');
    return ['start'=>$input['start'],'end'=>$input['end']];
}
function kp_validate(array $data):array {
    $out=kp_hours($data);
    foreach(KP_RANGES as $key=>[$initial,$min,$max,$label]){
        $n=$data['limits'][$key]??null;
        kp_check(is_int($n)&&$n>=$min&&$n<=$max,"Revisa $label.");
        $out['limits'][$key]=$n;
    }
    kp_check($out['limits']['giftDelay']<$out['limits']['giftPeriod'],'El segundo aviso debe caber en el ciclo de premios.');
    foreach(KP_CATEGORIES as $key=>$label){
        $r=$data['rules'][$key]??[];
        $h=$r['hours']??null;$n=$r['max']??null;$p=$r['priority']??null;
        kp_check(is_bool($r['enabled']??null)&&is_int($h)&&$h>=1&&$h<=720&&is_int($n)&&$n>=1&&$n<=(in_array($key,['daily','gifts'])?2:5)&&in_array($p,['low','normal','high'],true),"Revisa $label.");
        $out['rules'][$key]=['enabled'=>$r['enabled'],'hours'=>$h,'max'=>$n,'priority'=>$p];
    }
    foreach(KP_MESSAGES as $key=>$m)foreach(['title'=>80,'message'=>220] as $field=>$length){
        $s=trim($data['templates'][$key][$field]??'');
        $rest=str_replace(array_map(fn($v)=>'{'.$v.'}',kp_vars($key)),'',$s);
        kp_check($s!==''&&mb_strlen($s)<=$length&&!preg_match('/[{}<>\x00-\x1F]/',$rest),'Revisa las variables y el texto de «'.$m[2].'».');
        $out['templates'][$key][$field]=$s;
    }
    $ids=[];
    foreach(KP_MESSAGES as $key=>$m){
        $design=kp_validate_design($data['templates'][$key]);
        kp_check(!isset($ids[$design['id']]),'Ese identificador ya está en uso.');
        $ids[$design['id']]=1;
        $out['templates'][$key]+=$design;
    }
    return $out;
}
function kp_rest(array $prefs,string $clock):bool {
    $a=$prefs['start'];$b=$prefs['end'];
    return $a<$b ? ($clock>=$a && $clock<$b) : ($a!==$b && ($clock>=$a || $clock<$b));
}
function kp_prefs(mysqli $db,int $uid):array {
    $r=gp_rows($db,'SELECT * FROM pulse_preferences WHERE user_id=?',[$uid])[0]??[];
    return ['categories'=>json_decode($r['settings']??'{}',true)+['enabled'=>array_keys(KP_CATEGORIES)]]+$r;
}
function kp_guide(mysqli $db,int $uid,string $sex):array {
    $id=campaign_guide_id($db,$uid,$sex);
    return array_column(character_catalog(),null,'id')[$id];
}

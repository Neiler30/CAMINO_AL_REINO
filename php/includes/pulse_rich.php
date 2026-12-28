<?php
declare(strict_types=1);
// The editor stores keys, never URLs or arbitrary notification options.
const KP_PATHS=['auto'=>'','inicio'=>'inicio','daily'=>'inicio#diaria','gifts'=>'premios#rewards',
 'achievements'=>'premios#achievements','rank'=>'ranking','campaign'=>'camino','events'=>'eventos',
 'clans'=>'clanes','news'=>'documentacion#versiones','pass'=>'premios#experience','look'=>'perfil#look','profile'=>'perfil','social'=>'comunidad','rewards'=>'premios','help'=>'documentacion?desde=juego#guia','changes'=>'documentacion?desde=juego#versiones'];
const KP_BUTTONS=['inicio'=>'Abrir el juego','daily'=>'Ver regalo','gifts'=>'Ver premio','achievements'=>'Ver colección',
 'rank'=>'Ver ranking','campaign'=>'Ir al mapa','events'=>'Ver evento','clans'=>'Ver clan','news'=>'Ver novedades',
 'pass'=>'Ver el Pase','look'=>'Mi apariencia','profile'=>'Ver perfil','social'=>'Comunidad','rewards'=>'Premios','help'=>'Ver guía','changes'=>'Ver novedades'];
const KP_ICONS=['daily'=>'icons/gift','gifts'=>'achievements/collectible','achievements'=>'achievements/badge',
 'rank'=>'icons/ranking','campaign'=>'icons/path','hearts'=>'icons/heart','events'=>'icons/events','clans'=>'icons/clan','news'=>'icons/home-logo'];
function kp_design(string $key,string $cat):array {
    return ['id'=>$key,'category'=>$cat,'art'=>$cat,'icon'=>$cat,'guide'=>'auto','target'=>'auto','priority'=>'auto',
      'buttons'=>'both','enabled'=>true,'vibrate'=>false];
}
function kp_catalog():array {
    $guides=[];
    foreach(character_catalog() as $c)if(in_array($c['id'],['peregrino','peregrina'],true))$guides[$c['id']]=$c['assets']['portrait'];
    return ['art'=>KP_CATEGORIES+['medal'=>'Medalla','none'=>'Sin imagen'],'icons'=>array_map(fn($s)=>'imgs/mobile/'.$s.'-v1.webp',KP_ICONS)+$guides,
      'targets'=>['auto'=>'Según el aviso']+KP_BUTTONS,'paths'=>KP_PATHS];
}
function kp_validate_design(array $t):array {
    kp_check(is_string($t['id']??null)&&preg_match('/^[a-z][a-z0-9_-]{0,31}$/D',$t['id']),'El identificador debe empezar con letra minúscula y tener hasta 32 caracteres.');
    $cat=kp_catalog();
    foreach(['art'=>array_keys($cat['art']),'category'=>array_keys(KP_CATEGORIES),'icon'=>array_merge(array_keys($cat['icons']),['guide']),
      'guide'=>['auto','peregrino','peregrina'],'target'=>array_keys(KP_PATHS),'priority'=>['auto','low','normal','high'],
      'buttons'=>['none','target','both'],'enabled'=>[true,false],'vibrate'=>[true,false]] as $k=>$values)
        kp_check(in_array($t[$k]??null,$values,true),'Revisa el diseño de '.$t['id'].'.');
    return array_intersect_key($t,kp_design('',''));
}
function kp_path(string $path):string {
    kp_check(($path!==''&&in_array($path,KP_PATHS,true))||preg_match('~^(?:eventos/detalle\?id=|documentacion#publicacion-|camino\?descanso=)[1-9][0-9]{0,9}$~D',$path),'Destino desconocido.');
    return $path;
}
function kp_visual(array $t,string $guide,string $path,?string $rarity=null):array {
    $who=$t['guide']==='auto'?(strtolower($guide)==='peregrina'?'peregrina':'peregrino'):$t['guide'];
    $art=$t['art'];
    if($art==='achievements'&&in_array($rarity,['epic','legendary','mythic'],true))$art='medal';
    $key=array_search(kp_path($path),KP_PATHS,true)?:explode('?',explode('#',$path)[0])[0];
    $key=['eventos/detalle'=>'events','camino'=>'campaign','documentacion'=>'news'][$key]??$key;
    $actions=[];
    if($t['buttons']!=='none')$actions[]=['action'=>'target','title'=>KP_BUTTONS[$key]];
    if($t['buttons']==='both'&&$key!=='inicio')$actions[]=['action'=>'home','title'=>KP_BUTTONS['inicio']];
    return ['template'=>$t['id'],'guide'=>$who,'image'=>$art==='none'?null:"imgs/mobile/pulse/$art-$who.webp",
        'icon'=>kp_catalog()['icons'][$t['icon']==='guide'?$who:$t['icon']],
        'badge'=>'imgs/mobile/pulse/badge.png','actions'=>$actions,'vibrate'=>$t['vibrate']];
}
function kp_rich_schema(mysqli $db):void {
    // Additive, no ALTER of existing device, configuration or gameplay tables.
    $db->query("CREATE TABLE IF NOT EXISTS pulse_visual (
      delivery_id BIGINT UNSIGNED PRIMARY KEY, payload TEXT NOT NULL, received BIGINT, chosen VARCHAR(12), visited BIGINT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function kp_visit_path(string $path,int $id):string {
    $parts=explode('#',kp_path($path),2);
    return $parts[0].(str_contains($parts[0],'?')?'&':'?').'kp_visit='.$id.(isset($parts[1])?'#'.$parts[1]:'');
}

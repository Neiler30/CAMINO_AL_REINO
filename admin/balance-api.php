<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/stories.php';
require_once __DIR__.'/../php/includes/room_studio.php';
require_once __DIR__.'/../php/includes/room_balance.php';
header_remove('Access-Control-Allow-Origin');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
if(!auth_is_admin($conn)||$_SERVER['REQUEST_METHOD']!=='POST'||!campaign_csrf_ok()){
    http_response_code(403);exit('{"error":"Acceso denegado."}');
}
function balance_number($n,int $min,int $max):int {
    st_check(is_int($n)&&$n>=$min&&$n<=$max,"Usa números enteros entre $min y $max.");
    return $n;
}
function balance_update(mysqli $db,array $data,int $actor,string $reason):void {
    $db->begin_transaction();
    $previous=bal_rules($db,true);
    st_check($previous['revision']===($data['revision']??null),'Las reglas cambiaron. Recarga el panel.');
    $rules=[];
    foreach(['enabled','default','alert','shop','notify'] as $k){
        st_check(is_bool($data[$k]??null));
        $rules[$k]=$data[$k];
    }
    foreach(['rate'=>[1,100],'cap'=>[1,10000],'minPlayers'=>[2,10],'repeat'=>[2,100],
        'minutes'=>[1,1440],'capacity'=>[1,6]] as $k=>$limits){
        $rules[$k]=balance_number($data[$k]??null,...$limits);
    }
    st_check($rules['cap']%$rules['rate']===0,'El tope debe ser múltiplo del premio por victoria.');
    foreach(range(0,5) as $i){
        $rules['prices'][]=balance_number($data['prices'][$i]??null,1,100000);
        if($i)st_check($rules['prices'][$i]>=$rules['prices'][$i-1]&&$rules['prices'][$i]<=$rules['prices'][$i-1]+$rules['prices'][0],'Revisa los precios. El paquete debe costar al menos lo que cuesta el anterior y como máximo una vida más.');
    }
    st_check(is_array($data['disabled']??null)&&!array_diff($data['disabled'],array_keys(ROOM_MODES)));
    $rules['disabled']=array_values($data['disabled']);
    ach_q($db,'UPDATE balance_settings SET revision=revision+1,rules=? WHERE id=1',[st_json($rules)]);
    bal_event($db,null,'policy',$previous['revision']+1,st_json(['reason'=>$reason,'previous'=>$previous,'next'=>$rules]),0,$actor);
    $db->commit();
}
try {
    $d=json_decode(file_get_contents('php://input'),true,10,JSON_THROW_ON_ERROR);
    $actor=(int)$_SESSION['user_id'];
    $action=$d['action']??'read';
    $reason=trim($d['reason']??'');
    if($action!=='read')st_check(mb_strlen($reason)>=5&&mb_strlen($reason)<=180,'Indica un motivo de 5 a 180 caracteres.');
    $where='';$args=[];
    if(isset($d['player'])){
        $uid=identity_internal_id($conn,$d['player']);
        st_check($uid>0&&in_array($action,['read','adjust'],true));
        $out=['wallet'=>rb_wallet($conn,$uid),'hearts'=>st_tx($conn,$uid,function()use($conn,$uid,$d,$action,$reason,$actor){
            $h=bal_hearts($conn,$uid);
            if($action==='adjust'){
                st_check($h['revision']===($d['revision']??null),'Las vidas cambiaron. Actualiza la ficha.');
                $n=balance_number($d['count']??null,0,$h['capacity']);
                bal_save_heart($conn,$uid,$h,$n,'admin',$reason,0,$actor);
            }
            return $h;
        })];
        $where="WHERE e.user_id=? AND e.kind IN ('admin','regen','purchase','aid','loss','capacity')";
        $args=[$uid];
    }else{
        st_check(in_array($action,['read','save'],true));
        if($action==='save')balance_update($conn,$d,$actor,$reason);
        $out=['rules'=>bal_rules($conn),'modes'=>array_map(fn($m)=>$m[0],ROOM_MODES)];
        $out['stats']=st_one($conn,"SELECT SUM(IF(kind='regen',amount,0)) AS gratis,
            SUM(IF(kind='purchase',amount,0)) AS compradas,SUM(cost) AS gastado,
            SUM(kind='review') AS alertas,SUM(IF(kind='victory',amount,0)) AS puntos FROM balance_events")
            +st_one($conn,"SELECT SUM(ranked) AS puntuables,SUM(1-ranked) AS amistosas,SUM(state='abandoned') AS abandonos FROM room_balance")
            +st_one($conn,'SELECT COUNT(*) AS limite FROM room_allowance WHERE day_key=? AND capped=1',[rb_day()]);
        $out['capped']=array_column(st_rows($conn,'SELECT u.player_id FROM room_allowance r JOIN users u ON u.id=r.user_id WHERE day_key=? AND r.capped=1 ORDER BY u.id LIMIT 100',[rb_day()]),'player_id');
        $out['flags']=st_rows($conn,"SELECT match_id,flag,mode,created_at FROM room_balance WHERE flag<>'' ORDER BY created_at DESC LIMIT 20");
    }
    $out['events']=st_rows($conn,"SELECT e.created_at,e.kind,e.amount,e.cost,e.detail,u.player_id,a.username actor
        FROM balance_events e LEFT JOIN users u ON u.id=e.user_id LEFT JOIN users a ON a.id=e.actor
        $where ORDER BY e.id DESC LIMIT 50",$args);
    echo st_json($out);
}catch(Throwable $e){
    $conn->rollback();http_response_code(422);
    echo st_json(['error'=>$e instanceof DomainException?$e->getMessage():'No se pudo cargar el balance.']);
}

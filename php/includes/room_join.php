<?php
declare(strict_types=1);
require_once __DIR__.'/player_identity.php';
require_once __DIR__.'/room_studio.php';
require_once __DIR__.'/discipline.php';

function room_active_code(mysqli $db,int $uid):?string {
    $q=$db->prepare("SELECT s.room_code FROM game_sessions s LEFT JOIN game_session_players p
        ON p.session_id=s.id AND p.user_id=? WHERE (p.user_id IS NOT NULL OR s.host_id=?)
        AND s.status IN ('waiting','complete','loading','in_game') ORDER BY s.id DESC LIMIT 1");
    $q->execute([$uid,$uid]);
    return $q->get_result()->fetch_row()[0]??null;
}

function room_join(mysqli $db,int $uid,string $code):array {
    if(!preg_match('/^[A-Z0-9]{6}$/D',$code)) return ['success'=>false,'message'=>'Código de sala inválido'];
    if(ds_block($db,$uid,'room'))return ['success'=>false,'message'=>'Tienes un descanso temporal en Sala.'];
    $db->begin_transaction();
    try {
        // El último cupo se asigna con el mismo bloqueo usado al iniciar o editar.
        $s=$db->prepare('SELECT id,host_id,status,config FROM game_sessions WHERE room_code=? FOR UPDATE');
        $s->execute([$code]);
        $row=$s->get_result()->fetch_assoc();
        rs_require((bool)$row,'Sala no encontrada');
        $active=room_active_code($db,$uid);
        rs_require(!$active||$active===$code,'Ya tienes una sala activa');
        $host=(int)$row['host_id'];
        $id=(int)$row['id'];
        rs_require(identity_same_pool($db,$host,$uid),'Las cuentas de prueba juegan en salas separadas.');
        $s=$db->prepare('SELECT user_id FROM game_session_players WHERE session_id=?');
        $s->execute([$id]);
        $members=array_map('intval',array_column($s->get_result()->fetch_all(MYSQLI_ASSOC),'user_id'));
        if(!in_array($uid,$members,true)){
            $cfg=room_settings(json_decode($row['config'],true)??[]);
            $max=$cfg['max_jugadores'];
            if($host!==$uid) {
                rs_require($row['status']==='waiting','Sala no disponible');
                rs_validate_config($cfg,rs_read($db)['rules'],count($members));
                if($cfg['mode']==='cooperativo')rs_check_clan($db,$host,[$uid]);
            }
            rs_require(count($members)<$max,'Sala llena');
            $db->prepare('INSERT INTO game_session_players(session_id,user_id,ready) VALUES (?,?,1)')->execute([$id,$uid]);
            if(count($members)+1>=$max&&$row['status']==='waiting'){
                $db->prepare("UPDATE game_sessions SET status='complete' WHERE id=?")->execute([$id]);
            }
        }
        $db->commit();
        $_SESSION['room_id']=$id;
        return ['success'=>true,'room_code'=>$code,'message'=>'Estás en la sala'];
    } catch(Throwable $e){
        $db->rollback();
        if(!$e instanceof DomainException)throw $e;
        return ['success'=>false,'message'=>$e->getMessage()];
    }
}

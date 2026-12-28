<?php
/** Public player identity. All database relations continue to use users.id. */
class IdentityEmailExists extends RuntimeException {}

function identity_valid_id($value): bool { return is_string($value) && preg_match('/^[0-9]{8}$/D', $value) === 1; }
function identity_new_id(): string { return str_pad((string)random_int(0, 99999999), 8, '0', STR_PAD_LEFT); }
function identity_name(string $value): string { return preg_replace('/ {2,}/u', ' ', trim($value)); }
function identity_name_error(string $value): ?string {
    if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') < 2 || mb_strlen($value, 'UTF-8') > 50) return 'El nombre debe tener entre 2 y 50 caracteres.';
    if (!preg_match("/^[\\p{L}\\p{M}\\p{N} ._'’\\-]+$/uD", $value) || !preg_match('/[\p{L}\p{N}]/u', $value)) return 'Usa letras, números, espacios, puntos, guiones o apóstrofes.';
    return null;
}
function identity_email(string $value): string { return mb_strtolower(trim($value), 'UTF-8'); }
function identity_email_valid(string $value): bool { return strlen($value) <= 100 && filter_var($value, FILTER_VALIDATE_EMAIL) !== false; }
function identity_internal_id(mysqli $conn, $playerId): int {
    if (!identity_valid_id($playerId)) return 0;
    $q=$conn->prepare('SELECT id FROM users WHERE player_id=? LIMIT 1');$q->bind_param('s',$playerId);$q->execute();$row=$q->get_result()->fetch_assoc();$q->close();return (int)($row['id']??0);
}
function identity_public_id(mysqli $conn, int $id): ?string {
    static $cache=[];if(array_key_exists($id,$cache))return $cache[$id];
    $q=$conn->prepare('SELECT player_id FROM users WHERE id=? LIMIT 1');$q->bind_param('i',$id);$q->execute();$row=$q->get_result()->fetch_assoc();$q->close();return $cache[$id]=$row['player_id']??null;
}
function identity_target_id(mysqli $conn, array $data, string $key='target_player_id'): int { return identity_internal_id($conn,$data[$key]??null); }

/** Uniqueness is enforced by both tables even on hosts without triggers. */
function identity_create_user(mysqli $conn, string $name, string $email, string $hash, string $sex='masculino', string $avatar='peregrino', array $stats=[], ?callable $generator=null, bool $inTransaction=false): array {
    $name=identity_name($name);$email=identity_email($email);
    if($error=identity_name_error($name))throw new InvalidArgumentException($error);
    if(!identity_email_valid($email))throw new InvalidArgumentException('Escribe un correo electrónico válido.');
    if(!in_array($sex,['masculino','femenino'],true))throw new InvalidArgumentException('Elige un personaje válido.');
    if(!in_array($avatar,['peregrino','peregrina','moises','abraham','noe','sara'],true))throw new InvalidArgumentException('Elige un personaje válido.');
    $level=max(1,(int)($stats['level']??1));$points=max(0,(int)($stats['points']??0));$xp=max(0,(int)($stats['xp']??0));
    for($attempt=0;$attempt<32;$attempt++){
        $publicId=$generator ? $generator() : identity_new_id();
        if(!identity_valid_id($publicId))throw new InvalidArgumentException('Formato de ID no válido.');
        $q=$conn->prepare('INSERT INTO users(username,email,password,sexo,avatar,level,points,xp,player_id) VALUES(?,?,?,?,?,?,?,?,?)');
        if ($inTransaction) $conn->savepoint('car_register');
        else $conn->begin_transaction();
        try {
            $q->bind_param('sssssiiis',$name,$email,$hash,$sex,$avatar,$level,$points,$xp,$publicId);$q->execute();
            $id = (int)$q->insert_id;
            // A local AFTER INSERT trigger may already have reserved this exact pair.
            $reserved = $conn->prepare('SELECT internal_user_id FROM player_id_registry WHERE player_id=?');
            $reserved->execute([$publicId]);
            $owner = $reserved->get_result()->fetch_row();
            if (!$owner || (int)$owner[0] !== $id) {
                $conn->prepare('INSERT INTO player_id_registry(player_id,internal_user_id) VALUES(?,?)')->execute([$publicId,$id]);
            }
            if ($inTransaction) $conn->release_savepoint('car_register');
            else $conn->commit();
            return ['id'=>$id,'player_id'=>$publicId,'username'=>$name,'email'=>$email,'is_admin'=>0,'level'=>$level,'points'=>$points,'avatar'=>$avatar];
        } catch(Throwable $e){
            if ($inTransaction) $conn->query('ROLLBACK TO SAVEPOINT car_register');
            else $conn->rollback();
            if(!($e instanceof mysqli_sql_exception) || $e->getCode()!==1062)throw $e;
            // Distinguish email collisions from ID collisions; no name uniqueness check.
            $emailQuery=$conn->prepare('SELECT 1 FROM users WHERE email_login=? LIMIT 1');$emailQuery->bind_param('s',$email);$emailQuery->execute();$exists=$emailQuery->get_result()->num_rows>0;$emailQuery->close();
            if($exists)throw new IdentityEmailExists('Ese correo ya tiene una cuenta. Inicia sesión con él.');
        } finally {$q->close();}
    }
    throw new RuntimeException('No pudimos asignar tu ID. Inténtalo de nuevo.');
}

/** Test accounts compete in separate rooms, including private invitations. */
function identity_same_pool(mysqli $db,int $a,int $b):bool{
    $q=$db->prepare('SELECT 1 FROM users a JOIN users b ON a.is_test=b.is_test WHERE a.id=? AND b.id=?');
    $q->execute([$a,$b]);
    return (bool)$q->get_result()->fetch_row();
}
function identity_csrf(): string { $_SESSION['auth_csrf']??=bin2hex(random_bytes(32));return $_SESSION['auth_csrf']; }
function identity_start_session(array $user): void {
    if(!empty($_COOKIE['car_pulse']) && isset($GLOBALS['conn'])){
        require_once __DIR__.'/pulse_device.php';
        kp_forget($GLOBALS['conn'],(int)$user['id']);
    }
    session_regenerate_id(true);
    $_SESSION['player_epoch']=(int)($user['session_epoch']??0);
    $_SESSION['user_id']=(int)$user['id'];$_SESSION['player_id']=(string)$user['player_id'];
    $_SESSION['username']=$user['username'];$_SESSION['user_email']=$user['email'];
    $_SESSION['user_logged_in']=true;$_SESSION['is_admin']=(int)($user['is_admin']??0)===1;
    $_SESSION['auth_csrf']=bin2hex(random_bytes(32));
}
function identity_same_origin(): bool {
    if(($_SERVER['HTTP_SEC_FETCH_SITE']??'')==='cross-site')return false;
    $origin=$_SERVER['HTTP_ORIGIN']??'';if($origin==='')return true;
    $parts=parse_url($origin);if(!$parts||!in_array($parts['scheme']??'', ['http','https'],true))return false;
    $authority=strtolower(($parts['host']??'').(isset($parts['port'])?':'.$parts['port']:''));
    return $authority===strtolower($_SERVER['HTTP_HOST']??'');
}
/** Atomic fixed-window limiter shared across PHP workers, sessions and devices. */
function identity_rate_allowed(mysqli $conn, string $scope, string $key, int $limit, int $seconds): bool {
    $now=time();$window=intdiv($now,$seconds);$bucket=hash('sha256',$scope.'|'.$key.'|'.$window);$expires=($window+1)*$seconds;
    $q=$conn->prepare('INSERT INTO identity_rate_limits(bucket,hits,expires_at) VALUES(?,1,?) ON DUPLICATE KEY UPDATE hits=hits+1');$q->bind_param('si',$bucket,$expires);$q->execute();$q->close();
    $q=$conn->prepare('SELECT hits FROM identity_rate_limits WHERE bucket=?');$q->bind_param('s',$bucket);$q->execute();$hits=(int)$q->get_result()->fetch_assoc()['hits'];$q->close();
    if(random_int(1,100)===1){$q=$conn->prepare('DELETE FROM identity_rate_limits WHERE expires_at<? LIMIT 1000');$q->bind_param('i',$now);$q->execute();$q->close();}
    return $hits<=$limit;
}
function identity_search_allowed(mysqli $conn, int $userId): bool {
    return identity_rate_allowed($conn,'player-search-user',(string)$userId,60,60) && identity_rate_allowed($conn,'player-search-ip',$_SERVER['REMOTE_ADDR']??'local',120,60);
}

<?php
session_start();
require_once dirname(__DIR__, 2).'/php/includes/db.php';
require_once dirname(__DIR__, 2).'/php/includes/auth.php';
require_once dirname(__DIR__, 2).'/php/includes/player_identity.php';
require_once dirname(__DIR__, 2).'/php/includes/device_session.php';
header('Cache-Control: no-store, private');
identity_csrf();
$errors=[];$success='';$user_val='';
$adminReturn=($_POST['next']??$_GET['next']??'')==='admin';
$json=json_decode(file_get_contents('php://input'),true);
$input=is_array($json)?$json:$_POST;
$apiLoginRequested=(string)($input['api']??'')==='1';
function login_reply(bool $success,string $message,array $extra=[],int $status=200): never {
    http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode(array_merge(['success'=>$success,'message'=>$message],$extra));exit;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!identity_same_origin()||(!$apiLoginRequested&&!hash_equals(identity_csrf(),(string)($input['csrf_token']??'')))){
        if($apiLoginRequested)login_reply(false,'Tu sesión expiró. Vuelve a intentarlo.',[],403);
        $errors[]='Tu sesión expiró. Vuelve a intentarlo.';
    }elseif(!$apiLoginRequested && (isset($input['switch_account']) || isset($input['create_account']) || isset($input['forget_device']))){
        require_once dirname(__DIR__,2).'/php/includes/pulse_device.php';
        kp_forget($conn);
        if(isset($input['forget_device']))device_forget($conn);
        $_SESSION=[];
        session_regenerate_id(true);
        if(isset($input['create_account']))$destination='registro';
        elseif(isset($input['switch_account']))$destination='entrar?account=other'.($adminReturn?'&next=admin':'');
        else $destination='./'.($adminReturn?'?next=admin':'');
        header('Location: '.$destination,true,303);exit;
    }elseif(!$apiLoginRequested && isset($input['resume'])){
        if(empty($_SESSION['user_id'])){
            $saved=device_resume($conn);
            if($saved)identity_start_session($saved);
            else $errors[]='La sesión guardada ha caducado. Entra con tu correo y contraseña.';
        }
        if(!$errors){
            // A saved account can enter again while the previous PHP session is still alive.
            unset($_SESSION['release_closed'], $_SESSION['shown_global_modals_user_'.(int)$_SESSION['user_id']]);
            header('Location: '.($adminReturn&&auth_is_admin($conn)?'admin/':'inicio'),true,303);exit;
        }
    }else{
        $email=identity_email(is_string($input['email']??null)?$input['email']:'');
        $password=is_string($input['password']??null)?$input['password']:'';
        $user_val=$email;
        $allowed=identity_rate_allowed($conn,'login-ip',$_SERVER['REMOTE_ADDR']??'local',80,900)
            && identity_rate_allowed($conn,'login-email',$email,20,900);
        if(!$allowed){http_response_code(429);header('Retry-After: 900');$errors[]='Demasiados intentos. Espera unos minutos antes de volver a entrar.';}
        elseif(!identity_email_valid($email)||$password===''||strlen($password)>4096){$errors[]='Revisa tu correo electrónico y contraseña.';}
        else{
            $q=$conn->prepare('SELECT id,player_id,username,email,password,is_admin,session_epoch,suspended,level,points,avatar FROM users WHERE email_login=? LIMIT 1');
            $q->bind_param('s',$email);$q->execute();$user=$q->get_result()->fetch_assoc();$q->close();
            $dummy='$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            $valid=password_verify($password,$user['password']??$dummy);
            if(!$user||!$valid||$user['suspended'])$errors[]='Revisa tu correo electrónico y contraseña.';
            else{
                if(password_needs_rehash($user['password'],PASSWORD_DEFAULT)){$hash=password_hash($password,PASSWORD_DEFAULT);$q=$conn->prepare('UPDATE users SET password=? WHERE id=?');$q->bind_param('si',$hash,$user['id']);$q->execute();$q->close();$user['password']=$hash;}
                device_forget($conn);
                if(!$apiLoginRequested && !empty($input['remember']))device_save($conn,$user);
                $_SESSION=[];
                identity_start_session($user);
                setcookie('remember_me_user','',['expires'=>time()-3600,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
                setcookie('remember_me_token','',['expires'=>time()-3600,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
                if($apiLoginRequested)login_reply(true,'Bienvenido al Reino.',['player_id'=>$user['player_id'],'username'=>$user['username'],'nivel'=>(int)$user['level'],'puntos'=>(int)$user['points'],'avatar'=>$user['avatar']]);
                header('Location: '.($adminReturn&&auth_is_admin($conn)?'admin/':'inicio'));exit;
            }
        }
        if($apiLoginRequested)login_reply(false,$errors[0],[],http_response_code()===429?429:401);
    }
}
if(isset($_COOKIE['remember_me_email']))setcookie('remember_me_email','',['expires'=>time()-3600,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
$returning = null;
if (!empty($_SESSION['user_id'])) {
    $profile = $conn->prepare('SELECT username, avatar, level FROM users WHERE id=? AND suspended=0');
    $profile->execute([(int)$_SESSION['user_id']]);
    $returning = $profile->get_result()->fetch_assoc();
} elseif (($_GET['account'] ?? '') !== 'other') {
    $returning = device_user($conn);
}
if ($returning) {
    require_once dirname(__DIR__, 2).'/php/includes/characters.php';
    $catalog = array_column(character_catalog(), null, 'id');
    $hero = $catalog[$returning['avatar']] ?? null;
    if (!$hero || !character_ready($hero)) $hero = $catalog['peregrino'];
}
$authScreen='login';require dirname(__DIR__, 2).'/includes/auth-screen.php';

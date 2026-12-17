<?php
session_start();
require_once dirname(__DIR__, 2).'/php/includes/db.php';
require_once dirname(__DIR__, 2).'/php/includes/player_identity.php';
require_once dirname(__DIR__, 2).'/php/includes/device_session.php';
header('Cache-Control: no-store, private');
$errors=[];$username='';$email='';$success='';
identity_csrf();
if($_SERVER['REQUEST_METHOD']==='GET'&&!empty($_SESSION['user_id'])){header('Location: inicio');exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){
    $username=identity_name(is_string($_POST['username']??null)?$_POST['username']:'');
    $email=identity_email(is_string($_POST['email']??null)?$_POST['email']:'');
    $password=is_string($_POST['password']??null)?$_POST['password']:'';
    $confirm=is_string($_POST['password_confirm']??null)?$_POST['password_confirm']:'';
    $sexo=is_string($_POST['sexo']??null)?$_POST['sexo']:'masculino';
    if(!identity_same_origin()||!hash_equals(identity_csrf(),(string)($_POST['csrf_token']??'')))$errors[]='Tu sesión expiró. Vuelve a intentarlo.';
    if($error=identity_name_error($username))$errors[]=$error;
    if(!identity_email_valid($email))$errors[]='Escribe un correo electrónico válido.';
    if(strlen($password)<6||strlen($password)>72)$errors[]='Usa una contraseña de entre 6 y 72 caracteres.';
    if($password!==$confirm)$errors[]='Las contraseñas no coinciden.';
    if(!in_array($sexo,['masculino','femenino'],true))$errors[]='Elige un personaje válido.';
    if(!$errors){
        if(!identity_rate_allowed($conn,'register-ip',$_SERVER['REMOTE_ADDR']??'local',12,3600)){http_response_code(429);header('Retry-After: 3600');$errors[]='Demasiados registros. Inténtalo más tarde.';}
        else try{
            $user=identity_create_user($conn,$username,$email,password_hash($password,PASSWORD_DEFAULT),$sexo,$sexo==='femenino'?'peregrina':'peregrino');
            device_forget($conn);$_SESSION=[];identity_start_session($user);header('Location: inicio');exit;
        }catch(IdentityEmailExists $e){$errors[]=$e->getMessage();}
        catch(Throwable $e){error_log('Registration: '.$e->getMessage());$errors[]='No pudimos crear la cuenta. Intenta de nuevo.';}
    }
}
$authScreen='register';require dirname(__DIR__, 2).'/includes/auth-screen.php';

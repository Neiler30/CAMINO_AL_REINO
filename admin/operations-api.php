<?php
declare(strict_types=1);
ini_set('display_errors','0');
define('CAR_NOTICE_POLL', true);
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/player_identity.php';
require_once __DIR__.'/../php/includes/studio_operations.php';
require_once __DIR__.'/../php/includes/studio_editorial.php';
header_remove('Access-Control-Allow-Origin');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');

function ops_reply(array $out,int $code=200):never {
    http_response_code($code);
    echo json_encode($out,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    exit;
}
try {
    if (!auth_is_admin($conn)||!identity_same_origin()) ops_reply(['error'=>'Acceso restringido'],403);
    $method=$_SERVER['REQUEST_METHOD'];
    if ($method==='POST') {
        if (!hash_equals(identity_csrf(),$_SERVER['HTTP_X_CSRF_TOKEN']??'')) ops_reply(['error'=>'Actualiza tu sesión'],403);
        if (($_SERVER['CONTENT_LENGTH']??0)>64000) ops_reply(['error'=>'Solicitud demasiado grande'],413);
        $input=json_decode(file_get_contents('php://input'),true,8,JSON_THROW_ON_ERROR);
        if (!is_array($input)) throw new InvalidArgumentException();
        if (($input['action']??'')==='editorial') {
            if(isset($input['spec'])&&!is_array($input['spec']))throw new InvalidArgumentException();
            ops_reply(editorial_save($conn,$input),201);
        }
        if (($input['action']??'')==='register') {
            studio_register($conn,$input);
            ops_reply(['saved'=>true],201);
        }
        if (($input['action']??'')!=='run'||!is_string($input['tool']??null)||!is_int($input['book']??null)) throw new InvalidArgumentException();
        ops_reply(studio_run($conn,$input['tool'],$input['book'],'panel'));
    }
    if ($method!=='GET') ops_reply(['error'=>'Método no permitido'],405);
    session_write_close();
    if(isset($_GET['context']))ops_reply(editorial_brief($conn,(int)$_GET['context'],(int)($_GET['level']??0)));
    if(isset($_GET['archive']))ops_reply(editorial_list($conn,(int)$_GET['archive']));
    if(isset($_GET['dossier']))ops_reply(editorial_get($conn,(int)$_GET['dossier'],(int)($_GET['revision']??0)));
    if (isset($_GET['since'])) {
        $latest=studio_rows($conn,'SELECT MAX(id) id FROM studio_operations')[0]['id'];
        ops_reply(['changed'=>(int)$latest!==(int)$_GET['since']]);
    }
    ops_reply(studio_snapshot($conn,$_GET));
} catch (DomainException $e) {
    ops_reply(['error'=>$e->getMessage()],409);
} catch (InvalidArgumentException|JsonException $e) {
    ops_reply(['error'=>'Revisa los campos obligatorios, sus longitudes y los filtros.'],400);
} catch (Throwable $e) {
    if ($e->getCode()===1062) ops_reply(['error'=>'El alias ya está registrado.'],409);
    ops_reply(['error'=>'Telemetría no disponible. Comprueba la migración del estudio.'],503);
}

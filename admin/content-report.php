<?php
declare(strict_types=1);
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
require_once __DIR__.'/../php/includes/player_identity.php';
require_once __DIR__.'/../php/includes/content_progress.php';
header_remove('Access-Control-Allow-Origin');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');

function report_reply(array $result,int $status=200): never {
    http_response_code($status);
    $json=content_pack($result);
    if (strlen($json)>4096 && !ini_get('zlib.output_compression') && preg_match('/\bgzip\b/',$_SERVER['HTTP_ACCEPT_ENCODING']??'')) {
        header('Vary: Accept-Encoding');
        header('Content-Encoding: gzip');
        $json=gzencode($json,4);
    }
    echo $json;
    exit;
}

if (!auth_is_admin($conn) || !identity_same_origin()) report_reply(['error'=>'Acceso denegado.'],403);
$post=$_SERVER['REQUEST_METHOD']==='POST';
if (!$post && $_SERVER['REQUEST_METHOD']!=='GET') report_reply(['error'=>'Método no permitido.'],405);
if ($post && !hash_equals(identity_csrf(),$_SERVER['HTTP_X_CSRF_TOKEN']??'')) report_reply(['error'=>'Recarga la página para continuar.'],403);
session_write_close();
try {
    if (isset($_GET['book'])) {
        $entry=questions_book_catalog()[(int)$_GET['book']-1]??null;
        $n=(int)($_GET['level']??0);
        if (!$entry || $n<1 || $n>CONTENT_LEVELS) report_reply(['error'=>'Nivel desconocido.'],400);
        $issues=[];
        [$data]=content_read($entry,$issues);
        $book=questions_get_book_by_slug($conn,$entry['slug']);
        $rows=$data['levels'][$n]['questions']??$data[$n]??[];
        $db=$book?content_database($conn,(int)$book['id'],$n):[];
        report_reply(['items'=>content_pairs(is_array($rows)?$rows:[],$db[$n]??[])]);
    }
    $scope=$post && ($_POST['action']??'')==='validate'?array_intersect_key($_POST,array_flip(['book','testament','collection','level'])):null;
    if ($scope!==null) {
        foreach ($scope as $value) if (!is_string($value)) throw new InvalidArgumentException();
        content_scope(array_map(fn($b)=>$b+['collection'=>content_collection($b['order'])],questions_book_catalog()),$scope);
    }
    $r=content_report($conn,true,$post && ($_POST['action']??'')!=='refresh',$scope);
    if (!isset($r['books'])) report_reply(['error'=>$r['stale']],503);
    unset($r['hashes'],$r['keys']);
    $r['history']=content_history($conn);
    if ($post) {
        require_once __DIR__.'/includes/sections.php';
        $cardReport=$r;
        ob_start();
        include __DIR__.'/includes/content-card.php';
        $r['card']=ob_get_clean();
    }
    report_reply($r);
} catch (InvalidArgumentException $e) {
    report_reply(['error'=>'Revisa la selección de libros y niveles.'],400);
} catch (Throwable $e) {
    error_log('Informe de campaña · '.$e->getMessage());
    report_reply(['error'=>'No se pudo abrir el informe. Vuelve a intentarlo.'],500);
}

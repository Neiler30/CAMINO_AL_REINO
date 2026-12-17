<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/discipline.php';
header_remove('Access-Control-Allow-Origin');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private,no-store');
$uid=(int)($_SESSION['user_id']??0);
if(!$uid||!identity_same_origin()||$_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(403);exit;}
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
ds_sync($conn,$uid);
$rules=ds_rules($conn);
$running=st_one($conn,"SELECT level_id,JSON_LENGTH(JSON_EXTRACT(payload,'$.answers')) answered FROM story_runs
 WHERE user_id=? AND status='active' AND (COALESCE(touched_at,created_at)>DATE_SUB(NOW(),INTERVAL ? MINUTE) OR ?=1)
 ORDER BY COALESCE(touched_at,created_at) DESC LIMIT 1",[$uid,$rules['recoverMinutes'],(int)($rules['interrupted']==='keep')]);
echo st_json(['block'=>ds_block($conn,$uid,'campaign'),'now'=>time(),'resume'=>$running]);

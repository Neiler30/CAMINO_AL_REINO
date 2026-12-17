<?php
session_start();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');
require_once __DIR__.'/../includes/characters.php';
require_once __DIR__.'/../includes/db.php';require_once __DIR__.'/../includes/social_helpers.php';
$userId=(int)get_authenticated_user();if(!$userId){http_response_code(401);send_json_response(false,'Vuelve a iniciar sesión.');}
if(!identity_search_allowed($conn,$userId)){http_response_code(429);header('Retry-After: 60');send_json_response(false,'Has hecho muchas búsquedas. Espera un minuto.');}
$query=is_string($_GET['q']??null)?trim($_GET['q']):'';
if(mb_strlen($query)<2||mb_strlen($query)>50){http_response_code(400);send_json_response(false,'Escribe un nombre de al menos 2 caracteres o el ID completo.');}
$limit=21;$cursor=is_string($_GET['after']??null)?$_GET['after']:'';if($cursor!==''&&!identity_valid_id($cursor)){http_response_code(400);send_json_response(false,'Página no válida.');}
$exact=identity_valid_id($query);$like=strtr($query,['='=>'==','%'=>'=%','_'=>'=_']).'%';
$where=$exact?'u.player_id=?':"u.username LIKE ? ESCAPE '='";$term=$exact?$query:$like;
$q=$conn->prepare("SELECT u.player_id,u.username,u.avatar,u.level,
 EXISTS(SELECT 1 FROM friends f WHERE ((f.requester_id=? AND f.receiver_id=u.id) OR (f.receiver_id=? AND f.requester_id=u.id)) AND f.status IN ('aceptada','pendiente')) AS connected
 FROM users u WHERE u.id<>? AND $where AND u.player_id>? ORDER BY u.player_id LIMIT ?");
$q->bind_param('iiissi',$userId,$userId,$userId,$term,$cursor,$limit);$q->execute();$users=$q->get_result()->fetch_all(MYSQLI_ASSOC);$q->close();
$more=count($users)>20;$users=array_slice($users,0,20);foreach($users as &$user){$user['portrait']=character_asset($user['avatar'],'portrait');$user['level']=(int)$user['level'];$user['connected']=(bool)$user['connected'];}unset($user);
send_json_response(true,'Jugadores encontrados.',['players'=>$users,'next_cursor'=>$more?end($users)['player_id']:null]);

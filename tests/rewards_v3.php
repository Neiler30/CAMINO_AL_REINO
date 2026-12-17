<?php
// CLI only. The character suite shadows all mutable player tables on this connection.
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
ob_start();
require __DIR__.'/character_collection_v2.php';
ob_end_clean();
require_once 'php/includes/profile_view.php';
foreach($hall['categories'] as $cat)check_cast(is_file('imgs/mobile/achievements/'.$cat['id'].'-v1.webp'),$cat['id']);
foreach($hall['books'] as $b){
 $art=$b['art']['center'];
 $size=getimagesize($art);
 check_cast($size[0]===256&&$size[1]===256&&$size[2]===IMAGETYPE_WEBP,$art);
 $hashes[]=sha1_file($art);
}
check_cast(count(array_unique($hashes))===66,'Medallones repetidos');
check_cast(!$hall['showcase_configured'],'Configuración inicial');
check_cast(count(array_filter($hall['items'],fn($r)=>$r['claimable']))>1,'Faltan pendientes');
$queue=array_column(array_filter($hall['items'],fn($r)=>$r['claimable']),'id');
$rows=array_column($hall['items'],null,'id');
foreach($queue as $rid){
 $first=ach_claim($conn,1,$rid);
 $second=ach_claim($conn,1,$rid);
 check_cast($first==$second,'No es idempotente');
 $row=ach_q($conn,"SELECT d.*,p.definition_snapshot FROM reward_definitions d JOIN user_reward_progress p ON d.id=p.reward_id WHERE d.id=? AND p.user_id=1",[$rid])->get_result()->fetch_assoc();
 check_cast(profile_reward_art($row)===$rows[$rid]['asset']&&is_file($rows[$rid]['asset']),'Perfil y colección no coinciden');
}
check_cast(count($queue)===(int)$conn->query('SELECT COUNT(*) FROM achievement_deliveries WHERE user_id=1')->fetch_row()[0],'Entrega repetida');
check_cast(cast_fixture($conn)['noe']['owned'],'Falta Noé');
foreach([['trophies'=>[-1]],['trophies'=>array_slice($queue,0,4)],['title'=>'inexistente']] as $bad){
 $failed=false;try{ach_save_showcase($conn,1,$bad);}catch(RuntimeException $e){$failed=true;}
 check_cast($failed,'Vitrina inválida');
}
$chosen=array_slice($queue,0,3);
ach_save_showcase($conn,1,['trophies'=>$chosen]);
$after=ach_public($conn,1);
check_cast($after['showcase_configured']&&$after['showcase']['trophies']===$chosen,'No guardó los pedestales');
ach_save_showcase($conn,1,['trophies'=>[]]);
$empty=ach_public($conn,1);
check_cast($empty['showcase_configured']&&!$empty['showcase']['trophies'],'No conservó una vitrina vacía');
if(defined('REWARDS_UI_TEST'))echo json_encode([$hall,$after],JSON_THROW_ON_ERROR);
else echo count($hall['items']).' logros, '.count($hashes).' libros, '.count($queue).' entregas únicas. OK'.PHP_EOL;

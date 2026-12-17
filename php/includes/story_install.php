<?php
// Run once per installation. Re-running never replaces an editor's work.
if(PHP_SAPI!=='cli') {http_response_code(404);exit;}
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/db.php';
require_once __DIR__.'/stories.php';
foreach(explode(';',file_get_contents(__DIR__.'/story_schema.sql')) as $sql)if(trim($sql)!=='')$conn->query($sql);
$initial=json_decode(file_get_contents(__DIR__.'/../../data/story-settings.json'),true,512,JSON_THROW_ON_ERROR);
ach_q($conn,'INSERT IGNORE INTO story_settings(id,config) VALUES(1,?)',[st_json($initial)]);
$v1=[
'arco'=>'9cb59261ca5e654127241f4ad8cebcd73c3a3bb2ac1363c36f575f08c9c768cd',
'promesa'=>'64f06ce57391af05f5468ab2ee0ebcd34df9120afd3e23a5599479fdb894d776',
'hermano'=>'b7135095576a7a20a71f28c36a52687872e2668a5a9a7c7a8d5817d518835f3f',
'mana'=>'5ce7738ad8bc6bd7a2ac468d55b67c93b4405cade387b77c06e6d90fcd21b8ab',
'becerro'=>'672bf39a494819b2e2f8bf25d5d9c98588376108b59b98538804e36245ccd61c',
'escuchar'=>'597f7cb7ecb56b40293a92b2364ec945aa8cab8eded67084c4f4974d1a3ea939',
];
if(is_file(__DIR__.'/story_seed.php')){
 $conn->begin_transaction();
 try{
  $cfg=st_settings($conn,true);
  foreach(require __DIR__.'/story_seed.php' as $story){
   $previous=st_one($conn,'SELECT script FROM story_editions WHERE id=? FOR UPDATE',[$story['id']]);
   // Only upgrade factory scripts. Never overwrite an editor's copy or a saved reading.
   if($previous){
    $old=$previous['script'];
    $factoryNoah=$story['id']==='arco' && $old===st_json(array_replace($story,['level'=>7]));
    if(!$factoryNoah && hash('sha256',$old)!==($v1[$story['id']]??''))continue;
    st_validate($conn,$story,$cfg,$story['id']!=='arco');
    ach_q($conn,'UPDATE story_editions SET script=?,level_id=?,version=version+1 WHERE id=?',[st_json($story),$story['level'],$story['id']]);
    continue;
   }
   st_validate($conn,$story,$cfg);
   ach_q($conn,'INSERT INTO story_editions(id,level_id,state,script) VALUES(?,?,?,?)',[$story['id'],$story['level'],$story['state'],st_json($story)]);
  }
  $conn->commit();
 }catch(Throwable $e){$conn->rollback();throw $e;}
}
echo "Historias Vivientes · esquema instalado\n";

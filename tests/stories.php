<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$_SERVER['REQUEST_METHOD']='GET';
chdir(dirname(__DIR__));
require 'php/includes/db.php';
require_once 'php/includes/stories.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
function ok($value,$why){if(!$value)throw new RuntimeException($why);}
function denied(callable $f){try{$f();}catch(DomainException $e){return;}throw new RuntimeException('Se aceptó una petición inválida');}
foreach(['campaign_hearts','balance_events','growth_log','growth_marks','notifications','campaign_guide_preferences','story_settings','story_editions','story_bag','story_ledger','story_runs','story_readings','story_edits','achievement_events','campaign_onboarding','user_level_progress','user_characters','recompensas_log','achievement_state','user_reward_progress'] as $table){
 $conn->query("CREATE TEMPORARY TABLE shadow_$table LIKE $table");
 $conn->query("CREATE TEMPORARY TABLE $table LIKE shadow_$table");
}
$conn->query("CREATE TEMPORARY TABLE users(id INT PRIMARY KEY, username VARCHAR(60),sexo VARCHAR(20),level INT,sabiduria INT,avatar VARCHAR(40),is_admin INT,title VARCHAR(80),points INT,xp INT)");
$conn->query("INSERT INTO users VALUES(1,'Sara','femenino',150,0,'peregrina',0,'',0,0),(2,'Mateo','masculino',1,0,'peregrino',0,'',0,0)");
ach_q($conn,'INSERT INTO story_settings(id,config) VALUES(1,?)',[file_get_contents('data/story-settings.json')]);
$cfg=st_settings($conn);
function sample(int $special=8):array{
 $rows=array_fill(0,10,['opciones'=>['a','b','c','d'],'pregunta'=>'texto','respuesta_correcta'=>'c','is_wisdom_challenge'=>false,'justificacion'=>'explicación','difficulty'=>'standard']);
 $rows[0]['pista']='Observa la secuencia.';$rows[$special]['is_wisdom_challenge']=true;return $rows;
}
function play(string $token,int $i,string $key,string $value,int $uid=1):array{
 global $conn;return st_play($conn,$uid,['attempt'=>$token,'index'=>$i,'action'=>$key==='item'?'use':'answer',$key=>$value]);
}
function begin_test(int $special=8):string{
 global $conn;return st_tx($conn,1,fn()=>st_start($conn,1,1,sample($special)));
}
ok(!array_sum(st_bag($conn,1)),'Inventario inicial');
$t=begin_test();
denied(fn()=>play($t,0,'item','half'));
st_tx($conn,1,function()use($conn){foreach(ST_ITEMS as $k)st_move($conn,1,$k,4,'test','test','grant-'.$k);});
denied(fn()=>play($t,0,'item','heart'));
denied(fn()=>play($t,0,'item','half',2));
$r=play($t,0,'item','half');$removed=$r['applied']['half'];
ok(count($removed)===2&&!in_array('c',$removed),'Opciones');
ok(play($t,0,'item','half')['applied']['half']===$removed&&st_bag($conn,1)['half']===3,'Doble consumo');
denied(fn()=>play($t,0,'item','shield'));
denied(fn()=>play($t,0,'answer',$removed[0]));
play($t,0,'answer','c');denied(fn()=>play($t,0,'answer','a'));
denied(fn()=>play($t,1,'item','hint'));
play($t,1,'answer','a');ok(play($t,2,'item','heart')['lives']===3,'Vida');
play($t,2,'answer','c');denied(fn()=>play($t,3,'item','shield'));
$t=begin_test(1);
ok(play($t,0,'item','hint')['applied']['hint']==='Observa la secuencia.','Pista');
play($t,0,'answer','c');
denied(fn()=>play($t,1,'item','half'));denied(fn()=>play($t,1,'item','hint'));
play($t,1,'item','shield');play($t,1,'answer','c');
$r=play($t,2,'answer','a');
ok($r['absorbed']&&$r['lives']===3&&!$r['shield']&&$r['review'][2]['selected']==='a','Escudo');
for($n=3;$n<=5;$n++)$r=play($t,$n,'answer','b');
ok($r['ended']&&!$r['lives'],'Fin sin vidas');
denied(fn()=>play($t,6,'item','heart'));
denied(fn()=>begin_test());
$conn->query("UPDATE campaign_hearts SET next_at=UNIX_TIMESTAMP()-1200 WHERE user_id=1");
$t=begin_test();play($t,0,'item','shield');
for($n=0;$n<10;$n++)$r=play($t,$n,'answer','c');
ok($r['ended']&&!$r['shield'],'No se conserva un escudo tras terminar');
$t=begin_test(1);play($t,0,'item','shield');play($t,0,'answer','c');
ok(play($t,1,'answer','a')['absorbed'],'Escudo previo al desafío');
echo "Ayudas y validación de intento OK\n";

require_once 'php/includes/story_studio.php';
$stories=require 'php/includes/story_seed.php';
foreach($stories as $s){
 st_validate($conn,$s,$cfg);
 ach_q($conn,'INSERT INTO story_editions(id,level_id,state,script) VALUES(?,?,?,?)',[$s['id'],$s['level'],$s['state'],st_json($s)]);
 ach_q($conn,'INSERT INTO user_level_progress(user_id,level_id,stars,score) VALUES(1,?,1,50)',[$s['level']]);
}
function visit($id,$step=null,$choice=null,$uid=1){
 global $conn;
 return st_visit($conn,$uid,['id'=>$id,'action'=>$step===null?'open':'advance','step'=>$step,'choice'=>$choice]);
}
denied(fn()=>visit('arco',null,null,2));
require_once 'php/includes/story_map.php';
$_SESSION['user_id']=2;
$all=['action'=>'mapMode','modeId'=>'all'];
$inspect=['action'=>'mapPreview','id'=>'arco'];
denied(fn()=>st_map_request($conn,2,$all));
$conn->query('UPDATE users SET is_admin=1 WHERE id=2');
st_map_request($conn,2,$all);
$markers=st_map_request($conn,2,['action'=>'map'])['list'];
ok(array_column($markers,'level')===[6,17,28,39,53,72]&&count(array_filter(array_column($markers,'available')))===6,'Todos los marcadores publicados');
ok(st_map_request($conn,2,$inspect)['actor']['name']==='Noé','Ensayar a Noé junto al 6');
denied(fn()=>visit('arco',null,null,2));
ok(!st_one($conn,'SELECT 1 FROM story_readings WHERE user_id=2'),'Probar sin iniciar una lectura');
st_map_request($conn,2,['action'=>'mapMode','modeId'=>'none']);
ok(!st_map_request($conn,2,['action'=>'map'])['list'],'Ocultar todos');
denied(fn()=>st_map_request($conn,2,$inspect));
st_map_request($conn,2,$all);
$conn->query('UPDATE users SET is_admin=0 WHERE id=2');
ok(st_map_request($conn,2,['action'=>'map'])['modeId']==='normal','Restaurar mapa si pierde el rol');
denied(fn()=>st_map_request($conn,2,$inspect));
unset($_SESSION['user_id']);
echo "Mapa · permisos, ensayo aislado y visibilidad OK\n";
ok(st_journal($conn,1)['list'][0]['available'],'Disponible');
ok(!st_journal($conn,2)['list'][0]['actor'],'No revelar');
ok(!st_one($conn,'SELECT 1 FROM story_readings'),'Ignorar');
denied(fn()=>st_validate($conn,array_replace($stories[0],['id'=>'cerca','level'=>31]),$cfg));
$before=st_bag($conn,1);
foreach($stories as $s){
 $id=$s['id'];
 $preview=st_studio($conn,1,['action'=>'preview','script'=>$s]);
 ok(!st_one($conn,'SELECT 1 FROM story_readings WHERE story_id=?',[$id]),'Ensayo');
 $r=visit($id);
 if($id==='promesa')ok($r['actor']['name']==='','Misterio');
 foreach($s['steps'] as $i=>$line){
  ok($r['step']===$i&&visit($id)['step']===$i,'Reanudar');
  $pick=$line['correct']??null;
  if($id==='becerro'&&$pick!==null)$pick=0;
  $r=visit($id,$i,$pick);
  if($pick!==null){
   $correct=$pick===$line['correct'];
   ok(visit($id)['reaction']['right']===$correct&&visit($id,$i,1-$pick)['reaction']['right']===$correct,'Resolución inmutable');
   ok($r['actor']['name']!=='','Revelación');
  }
 }
 ok($r['done']&&visit($id,$i)['done']&&visit($id)['replay'],'Respuesta final perdida y repetición');
 if($id==='becerro')ok(!$r['prize']&&$r['outcome']==='incorrect','Sin premio por error');
 if($s['type']==='conversation')ok(!$r['prize']&&$r['outcome']==='conversation','Conversación');
}
$after=st_bag($conn,1);
ok($after['shield']===$before['shield']+1&&$after['half']===$before['half']+1,'Premios únicos');
ok(st_one($conn,'SELECT sabiduria FROM users WHERE id=1')['sabiduria']==10,'Sabiduría una vez');
ok(!st_one($conn,'SELECT 1 FROM user_characters'),'Independencia de personajes');
ok(count(array_filter(st_journal($conn,1)['list'],fn($r)=>$r['done']))===6,'Diario');
foreach([false,true] as $enable){
 $c=st_settings($conn);$c['stories']=$c['encounters']=$c['aids']=$enable;
 st_studio($conn,1,['action'=>'config','cfg'=>$c]);
 if(!$enable){denied(fn()=>visit('arco'));$t=begin_test();denied(fn()=>play($t,0,'item','half'));}
 else ok(visit('arco')['replay']&&st_bag($conn,1)===$after,'Reactivar');
}
$adjust=['action'=>'adjust','uid'=>1,'item'=>'heart','delta'=>1,'op'=>bin2hex(random_bytes(16)),'reason'=>'Prueba con tablas temporales'];
st_studio($conn,2,$adjust);$resp=st_studio($conn,2,$adjust);
ok($resp['bag']['heart']===$after['heart']+1&&$resp['log'][0]['actor']==2,'Auditoría');
echo "Historias, diario, permisos de progreso, reanudación y estudio OK\n";

// V2 · independent narrators and the shared production manifest.
$catalog=st_overview($conn);
ok(count($catalog['stories'])===6&&count($catalog['narrators'])===2,'Estudio V2');
foreach($catalog['stories'] as $story){
 ok(!$story['warning']&&!$story['missing'],'Guion y escenario disponibles');
 $voices=array_count_values(array_column($story['files'],'guide'));
 ok($voices['peregrino']===$voices['peregrina'],'Cobertura de voces');
 foreach($story['files'] as $f)ok(str_contains($f['path'],'/'.$f['guide'].'/'),'Voz fuera de su carpeta');
}
ok(st_narrator($conn,st_player($conn,1))['id']==='peregrina','Guía femenina');
$conn->query("UPDATE users SET avatar='moises' WHERE id=1");
ok(st_narrator($conn,st_player($conn,1))['id']==='peregrina','Cambiar personaje no cambia guía');
denied(fn()=>st_choose($conn,1,'peregrino'));
ok(st_narrator($conn,st_player($conn,2))['id']==='peregrino','Guía masculina');
$conn->query("UPDATE users SET sexo=NULL,level=40 WHERE id=2");
st_choose($conn,2,'peregrina');
denied(fn()=>st_choose($conn,2,'aaron'));
ok(st_narrator($conn,st_player($conn,2))['id']==='peregrina','Preferencia guardada');
$conn->query("INSERT INTO user_level_progress(user_id,level_id,stars,score) VALUES(2,39,1,50)");
$r=visit('mana',null,null,2);
ok(!$r['actor']['name']&&!isset($r['refs'])&&!str_contains($r['line']['text'],'Moisés'),'Misterio sin revelar');
visit('mana',0,null,2);$q=visit('mana',1,null,2);
ok(!$q['actor']['name']&&$q['line']['answer']===null&&$q['line']['right']===null,'Pregunta sin solución');
$reveal=visit('mana',2,0,2);
ok($reveal['actor']['name']==='Moisés'&&$reveal['narrator']['id']==='peregrina','Protagonista y narradora');
$request=['action'=>'advance','id'=>'mana','step'=>3,'finish'=>true];
foreach([1,2] as $try){
 $end=st_visit($conn,2,$request);
 ok($end['done']&&$end['gift']['text']&&$end['farewell']['kind']==='despedida','Cierre y despedida');
}
ok(st_bag($conn,2)['half']===1,'Un solo cobro V2');
$bad=$stories[3];$bad['steps'][0]['text']='Moisés está aquí.';
denied(fn()=>st_validate($conn,$bad,$cfg,true));
$bad=$stories[3];$bad['steps'][0]['voices']['peregrina']['audio']='../peregrino/1.mp3';
denied(fn()=>st_validate($conn,$bad,$cfg,true));
echo "V2 · narradores, misterio, recursos, guion y cierre OK\n";

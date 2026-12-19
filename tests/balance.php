<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/stories.php';
require_once __DIR__.'/../php/includes/room_balance.php';
require_once __DIR__.'/../php/includes/room_studio.php';
function verify($value,string $case):void {
    if(!$value)throw new RuntimeException($case);
    echo "OK $case\n";
}
function apply_balance(mysqli $db):void {
    $db->multi_query(file_get_contents(__DIR__.'/../php/includes/balance_schema.sql'));
    while($db->more_results())$db->next_result();
}
function quote_for(array $h,int $n):array {
    return ['quantity'=>$n,'cost'=>$h['prices'][$n-1]]+$h;
}
function sim_answer(mysqli $db,string $token,int $i,string $a):array {
    return st_play($db,1,['action'=>'answer','attempt'=>$token,'index'=>$i,'answer'=>$a]);
}
if(($argv[1]??'')==='worker'){
    if(!preg_match('/^car_baltest_[0-9a-f]{12}$/D',$argv[2]))exit(2);
    $conn->select_db($argv[2]);
    $q=json_decode(base64_decode($argv[3]),true);
    $result=st_tx($conn,1,fn()=>bal_buy($conn,1,$q));
    echo isset($result['warning'])?'stale':'ok';
    exit;
}
$source=$conn->query('SELECT DATABASE()')->fetch_row()[0];
$test='car_baltest_'.bin2hex(random_bytes(6));
$conn->query("CREATE DATABASE `$test` CHARACTER SET utf8mb4");
try {
    $conn->select_db($test);
    $copy=['achievement_meta','story_settings','config_economia','discipline_rules','growth_rules'];
    foreach([...$copy,'users','notifications','growth_log','growth_marks','achievement_events','achievement_state','story_bag','story_runs','story_ledger','recompensas_log','game_session_players'] as $table){
        $conn->query("CREATE TABLE `$table` LIKE `$source`.`$table`");
        if(in_array($table,$copy,true))$conn->query("INSERT INTO `$table` SELECT * FROM `$source`.`$table`");
    }
    $conn->query("INSERT INTO users(id,player_id,username,email,password,sabiduria,level,points,xp) VALUES(1,'70000001','Sara','s@example.test','!',90,3,800,23)");
    apply_balance($conn);
    $conn->query("INSERT INTO users(id,player_id,username,email,password) VALUES(2,'70000002','Juan','j@example.test','!')");
    $hearts=fn($id=1)=>st_tx($conn,$id,fn()=>bal_hearts($conn,$id));
    $buy=fn($quote)=>st_tx($conn,1,fn()=>bal_buy($conn,1,$quote));
    $qs=array_fill(0,10,['opciones'=>['a','b','c','d'],'pregunta'=>'Prueba','respuesta_correcta'=>'a','justificacion'=>'Texto','is_wisdom_challenge'=>false]);
    $start=fn($n)=>st_tx($conn,1,fn()=>st_start($conn,1,$n,$qs));
    $player=fn()=>st_one($conn,'SELECT points,xp,sabiduria FROM users WHERE id=1');
    verify($hearts()['count']===3&&$hearts(2)['count']===3&&(int)$player()['xp']===23,'Migración y cuenta nueva');
    foreach([1,2] as $level){
        $t=$start($level);
        $r=sim_answer($conn,$t,0,'b');
        $deadline??=$r['hearts']['next'];
        verify(sim_answer($conn,$t,0,'b')['lives']===3-$level,'Reintento de respuesta idempotente');
        for($i=1;$i<10;$i++)$r=sim_answer($conn,$t,$i,'a');
        verify($r['ended']&&$r['lives']===3-$level&&$r['hearts']['next']===$deadline,"Cierre nivel $level y plazo intacto");
        apply_balance($conn);
        verify($hearts()['count']===3-$level,'Reaplicación sin restablecer');
    }
    $t=$start(3);
    verify(sim_answer($conn,$t,0,'b')['lives']===0,'Derrota');
    try{$start(1);throw new RuntimeException('Inicio sin vidas');}catch(DomainException){}
    $conn->query('UPDATE campaign_hearts SET next_at=UNIX_TIMESTAMP() WHERE user_id=1');
    $h=$hearts();
    verify($h['count']===1&&$h['next']-$h['now']===600,'Primer vencimiento y recarga secuencial');
    verify(sim_answer($conn,$t,0,'b')['ended'],'Derrota no reabierta');
    $t=$start(1);
    $conn->query('UPDATE campaign_hearts SET next_at=UNIX_TIMESTAMP() WHERE user_id=1');
    verify(sim_answer($conn,$t,0,'a')['lives']===2,'Recuperación durante el intento');
    sim_answer($conn,$t,1,'b');sim_answer($conn,$t,2,'b');
    $conn->query('UPDATE campaign_hearts SET next_at=UNIX_TIMESTAMP()-1200 WHERE user_id=1');
    verify($hearts()['count']===3&&$hearts()['next']===null,'Treinta minutos sin conexión');
    $t=$start(2);
    for($i=0;$i<3;$i++)sim_answer($conn,$t,$i,'b');
    $h=$hearts();
    $one=quote_for($h,1);
    $workers=[];
    $conn->begin_transaction();
    st_player($conn,1,true);
    for($i=0;$i<2;$i++){
        $proc=proc_open([PHP_BINARY,__FILE__,'worker',$test,base64_encode(st_json($one))],[1=>['pipe','w']],$pipes);
        $workers[]=[$proc,$pipes[1]];
    }
    usleep(350000);
    $conn->commit();
    $results=[];
    foreach($workers as [$proc,$pipe]){
        $results[]=stream_get_contents($pipe);fclose($pipe);proc_close($proc);
    }
    sort($results);
    $current=$hearts();
    verify($results===['ok','stale']&&$current['count']===1&&$current['balance']===75&&$current['next']===$h['next'],'Compra concurrente única y progreso intacto');
    $full=$buy(quote_for($current,2));
    verify($full['count']===3&&$full['balance']===45&&$full['next']===null,'Compra de dos por 30');
    $t=$start(1);
    for($i=0;$i<3;$i++)sim_answer($conn,$t,$i,'b');
    verify($buy(quote_for($hearts(),3))['balance']===5,'Compra de tres por 40');
    $t=$start(1);sim_answer($conn,$t,0,'b');
    verify(isset($buy(quote_for($hearts(),1))['warning'])&&$hearts()['count']===2,'Saldo insuficiente');
    $conn->query('INSERT INTO game_session_players(session_id,user_id) VALUES(1,1),(1,2)');
    $rules=bal_rules($conn);
    $members=[1=>true,2=>true];
    $match=function(bool $rank,int $n,array $roster,bool $duplicate=false)use($conn,$rules){
        $conn->begin_transaction();
        $cfg=['mode'=>'duelo','match_id'=>bin2hex(random_bytes(8)),'roomPrize'=>rb_options($rules,'duelo',$rank),'bonus_velocidad'=>true];
        rb_start($conn,1,$cfg);
        $conn->query("UPDATE game_session_players SET score=IF(user_id=1,15,0) WHERE session_id=1");
        $cfg['seen']=[1=>time(),2=>time()];
        for($i=0;$i<$n;$i++){
            rb_answer($conn,$cfg,$i,2,false,170);
            rb_answer($conn,$cfg,$i,1,true,250);
        }
        if($duplicate){
            try{rb_answer($conn,$cfg,0,1,true,100);throw new RuntimeException('Recibo repetido');}
            catch(mysqli_sql_exception $e){if($e->getCode()!==1062)throw $e;}
        }
        rb_settle($conn,1,$cfg,$roster);
        rb_settle($conn,1,$cfg,$roster);
        $conn->commit();
        return $cfg;
    };
    $before=$player();
    $match(true,2,[1=>true]);
    verify($player()===$before,'Abandono sin recompensas');
    $match(false,2,$members);
    verify((int)$player()['points']===800&&rb_wallet($conn,1)===0,'Sin premio');
    $res=$match(true,3,$members,true);
    verify((int)$player()['points']===800&&$res['totals'][2]['roomPrize']===0&&rb_wallet($conn,1)===10,'Rapidez sin multiplicador, error y duplicado');
    verify(rb_winners(['mode'=>'duelo'],$members,[1=>5,2=>5])===[],'Empate sin premio');
    verify(rb_winners(['mode'=>'eliminacion'],[1=>false,2=>true],[1=>15,2=>0])===[2],'Último superviviente');
    verify(rb_winners(['mode'=>'cooperativo','hits'=>2,'objetivo_aciertos'=>2],$members,[])===[1,2],'Meta del clan');
    for($n=0;$n<9;$n++)$match(true,1,$members);
    $res=$match(true,1,$members);
    verify((int)$player()['points']===800&&rb_wallet($conn,1)===100&&rb_wallet($conn,2)===0&&$res['totals'][1]['limited'],'Tope diario incluso tras nuevas partidas');
    verify($hearts()['count']===2&&$hearts(2)['count']===3,'Independencia de Sala y campaña');
    verify((int)st_one($conn,"SELECT COUNT(*) n FROM balance_events WHERE kind='review'")['n']>0,'Detección sin sanción');
    verify((int)st_one($conn,"SELECT COUNT(*) n FROM notifications WHERE message LIKE '%límite diario%'")['n']===1,'Un solo aviso de límite');
}finally{
    $conn->select_db($source);
    if(preg_match('/^car_baltest_[0-9a-f]{12}$/D',$test))$conn->query("DROP DATABASE `$test`");
}

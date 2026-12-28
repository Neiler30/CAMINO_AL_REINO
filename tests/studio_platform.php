<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../app/api-contract.php';
require __DIR__.'/../php/includes/studio_operations.php';
require __DIR__.'/../php/includes/studio_editorial.php';

function verify_studio(bool $pass,string $note):void {
    if (!$pass) throw new RuntimeException($note);
}
$public=studio_contract(false);
$admin=studio_contract(true);
verify_studio(array_keys($public['paths'])===['/daily_verse'],'Public allowlist');
verify_studio(!isset($public['components']['securitySchemes']),'Public authentication');
$enabled=[];
foreach($admin['paths'] as $route=>$actions){
    verify_studio(is_file(__DIR__.'/../php/api'.$route.'.php'),'Missing '.$route);
    foreach($actions as $method=>$op){
        if($op['x-executable']) $enabled[]=$method.$route;
        foreach($op['responses'] as $response){
            $ref=$response['content']['application/json']['schema']['$ref']??null;
            if($ref) verify_studio(isset($admin['components']['schemas'][basename($ref)]),'Missing '.$ref);
        }
        foreach($op['requestBody']['content']??[] as $body){
            foreach($body['schema']['properties'] as $key=>$field){
                if(isset($field['enum'])) verify_studio(in_array($body['example'][$key],$field['enum'],true),$key);
            }
        }
    }
}
verify_studio($enabled===['get/daily_verse','get/get_adventure_progress','post/progression'],'Explorer allowlist');
verify_studio($admin['paths']['/progression']['post']['requestBody']['content']['application/json']['schema']['properties']['action']['enum']===['view'],'Inventory action');
if(in_array('--db',$argv,true)){
    require __DIR__.'/../php/includes/db.php';
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    // Connection-local shadow tables. Tests cannot add records to the real history.
    foreach(['studio_operations','studio_agents','studio_dossiers','studio_revisions'] as $table) {
        $conn->query("CREATE TEMPORARY TABLE test_$table LIKE $table");
        $conn->query("CREATE TEMPORARY TABLE $table LIKE test_$table");
    }
    verify_studio(studio_snapshot($conn,[])['total']===0,'Unisolated database');
    studio_register($conn,['alias'=>'Editor auxiliar','specialty'=>'writing','state'=>'planned']);
    foreach([
        fn()=>studio_register($conn,['alias'=>'Editor activo','specialty'=>'writing','state'=>'available']),
        fn()=>studio_snapshot($conn,['status'=>'invalid']),
        fn()=>studio_run($conn,'campaign_inventory',67,'panel'),
        fn()=>studio_run($conn,'other',7,'panel')
    ] as $invalid){
        try{$invalid(); throw new RuntimeException('Invalid input accepted');}catch(InvalidArgumentException $expected){}
    }
    $r=studio_run($conn,'campaign_validate',7,'stdio');
    verify_studio($r['status']==='ok'&&$r['summary']['questions']===300,'Jueces');
    for($i=0;$i<10;$i++) studio_run($conn,'campaign_inventory',7,'panel');
    $page=studio_snapshot($conn,['page'=>2]);
    verify_studio($page['pages']===2&&count($page['history'])===1&&count($page['agents'])===1,'Pagination');
    $only=studio_snapshot($conn,['transport'=>'stdio','tool'=>'campaign_validate','status'=>'ok']);
    $stages=$only['history'][0]['stages'];
    verify_studio($only['total']===1&&count($stages)===8&&$stages[2]['state']==='skipped','Stage attribution');
    verify_studio(!preg_match('/"pregunta"|"opciones"|"respuesta"|token|password/i',json_encode($only['history'])),'Unexpected fields');
    foreach(editorial_catalog() as $key=>$spec){
        $p=editorial_save($conn,compact('spec'));
        verify_studio($p['state']==='pending'&&count($p['stages'])===16,$key.' pending');
        verify_studio($p['stages'][2]['node']==='indu'&&$p['stages'][3]['node']==='sword','Sequential sources');
        $id=(int)$p['dossier_id'];
        $input=['id'=>$id,'revision'=>1,'note'=>'Prueba aislada','checked'=>true,'decision'=>'approved'];
        $approved=editorial_save($conn,$input);
        verify_studio($approved['state']==='approved','Approval');
        verify_studio(editorial_get($conn,$id,1)['state']==='pending','History');
        try{editorial_save($conn,$input);throw new RuntimeException('Stale revision accepted');}catch(DomainException $e){}
        $duplicate=editorial_save($conn,compact('spec'));
        verify_studio($duplicate['state']==='correction','Duplicate accepted');
        $input['id']=(int)$duplicate['dossier_id'];
        try{editorial_save($conn,$input);throw new RuntimeException('Duplicate approved');}catch(DomainException $e){}
        $input['decision']='rejected';
        verify_studio(editorial_save($conn,$input)['state']==='rejected','Rejection');
        $spec['answers'][1][0]=$spec['answers'][0][0];
        $spec['answers'][2][3]='Rut 50:90';
        $change=editorial_save($conn,['id'=>$id,'revision'=>2,'spec'=>$spec,'note'=>'Revisión de opciones']);
        verify_studio($change['state']==='correction'&&count($change['blocks'])>=3,'Invalid alternatives');
        echo $key.' · '.$p['context']['total']." comparaciones · expediente y dictámenes OK\n";
    }
    verify_studio(studio_snapshot($conn,[])['total']===11,'Mixed telemetry');
}
echo "OK · ".count($admin['paths'])." operaciones documentadas\n";

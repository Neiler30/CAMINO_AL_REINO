<?php
declare(strict_types=1);
// A preview and a send are rendered by the same allowlisted templates and routes.
function kp_test_notices(array $cfg,string $player,string $guide):array {
    $values=['{achievement_name}'=>'Primeros pasos','{release_name}'=>'Noticias del Camino','{player_name}'=>$player,'{guide}'=>$guide,'{pending_rewards}'=>'3',
        '{rank_position}'=>'4','{points_difference}'=>'25','{current_level}'=>'6',
        '{book_name}'=>'Génesis','{event_name}'=>'Festival del Reino'];
    $notices=[];
    foreach(KP_MESSAGES as $key=>[$category,$destination,$label]){
        $t=$cfg['templates'][$key];
        if($t['target']!=='auto')$destination=KP_PATHS[$t['target']];
        $values['{guide}']=$t['guide']==='auto'?$guide:ucfirst($t['guide']);
        $item=['defaultPath'=>KP_MESSAGES[$key][1],'autoGuide'=>strtolower($guide),'visual'=>kp_visual($t,$guide,$destination),'values'=>$values,'template'=>$t,'category'=>$t['category'],'variant'=>strtr($label,$values),'destination'=>$destination,
            'title'=>'[Prueba] '.mb_substr(strtr($t['title'],$values),0,150),
            'message'=>mb_substr(strtr($t['message'],$values),0,480)];
        $notices[$key]=$item+['revision'=>hash('sha256',json_encode($item,JSON_THROW_ON_ERROR))];
    }
    return $notices;
}
function kp_test_choice(array $notices,array $request):array {
    $key=$request['variant']??null;
    kp_check(is_string($key)&&isset($notices[$key]),'Selecciona una prueba válida.');
    kp_check(($request['revision']??null)===$notices[$key]['revision'],'La plantilla cambió. Actualiza la vista previa antes de enviar.');
    $sample=$notices[$key];
    $vars=$request['values']??[];
    kp_check(is_array($vars));
    foreach($vars as $k=>$v){
        kp_check(in_array($k,kp_vars($key),true)&&is_string($v)&&mb_strlen($v)<=60&&!preg_match('/[{}<>\x00-\x1f]/',$v),'Revisa los datos de prueba.');
        if(trim($v)!=='')$sample['values']['{'.$k.'}']=trim($v);
    }
    $sample['title']='[Prueba] '.mb_substr(strtr($sample['template']['title'],$sample['values']),0,150);
    $sample['message']=mb_substr(strtr($sample['template']['message'],$sample['values']),0,480);
    if(($request['plain']??false)===true)$sample['visual']['image']=null;
    return $sample;
}
function kp_admin_samples(mysqli $db,int $uid,array $cfg):array {
    $user=kp_user($db,$uid);
    kp_check((bool)$user);
    return kp_test_notices($cfg,$user['username'],kp_guide($db,$uid,$user['sexo'])['name']);
}
function kp_admin(mysqli $db,int $uid,string $op,array $in):array {
    kp_rich_schema($db);
    if($op==='configure'){
        $cfg=kp_validate($in['config']);
        ach_q($db,'INSERT INTO pulse_config(id,settings,actor,updated) VALUES(1,?,?,UNIX_TIMESTAMP()) ON DUPLICATE KEY UPDATE settings=VALUES(settings),actor=VALUES(actor),updated=VALUES(updated)',[json_encode($cfg),$uid]);
    }
    if(in_array($op,['invalidate','remove','test'],true)){
        $id=(int)$in['device'];
        $d=gp_rows($db,'SELECT id,user_id,state FROM pulse_devices WHERE id=?',[$id])[0]??null;
        kp_check($d!==null);
        if($op==='test'){
            kp_check(kp_permitted($db,(int)$d['user_id']),'Solo se permiten pruebas en la cuenta administradora autorizada.');
            $sample=kp_test_choice(kp_admin_samples($db,$uid,kp_config($db)),$in);
            kp_check($d['state']==='active'&&identity_rate_allowed($db,'kp-test',(string)$uid,5,600),'Verifica el dispositivo o espera antes de volver a probar.');
            $q=ach_q($db,"INSERT INTO pulse_jobs(user_id,dedupe,category,reason,title,message,destination,due,priority,promo,status,modified) VALUES(?,?,'test',?,?,?,?,UNIX_TIMESTAMP(),'high',0,'pending',UNIX_TIMESTAMP())",[$d['user_id'],bin2hex(random_bytes(32)),'admin-'.$uid.':'.$in['variant'],$sample['title'],$sample['message'],$sample['destination']]);
            $job=(int)$q->insert_id;
            kp_send($db,$d['user_id'],$job,$id,$sample['visual']);
            return gp_rows($db,'SELECT status,error FROM pulse_jobs WHERE id=?',[$job])[0];
        }
        kp_remove($db,$id,$op==='remove'?'removed':'invalid',null,'admin-'.$uid);
    }
    $term='%'.mb_substr((string)($in['query']??''),0,60).'%';
    $category=(string)($in['category']??'');$status=(string)($in['status']??'');
    $offset=50*min(100000,max(0,(int)($in['page']??0)));
    $metrics=gp_rows($db,"SELECT COUNT(*) total,COUNT(IF(state='active',1,NULL)) active FROM pulse_devices")[0]
        +gp_rows($db,"SELECT COUNT(IF(status='sent',1,NULL)) sent,COUNT(IF(status='failed',1,NULL)) failed,COUNT(IF(status='pending',1,NULL)) pending FROM pulse_jobs")[0]
        +gp_rows($db,'SELECT COUNT(accepted) accepted,COUNT(displayed) displayed,COUNT(opened) opened,COUNT(error) errors FROM pulse_deliveries')[0];
    $history=gp_rows($db,"SELECT j.id,j.sent,j.due,j.category,j.message,j.title,j.status,j.reason,j.error,u.username,u.player_id,a.device_id,a.error device_error,a.created,a.accepted,a.displayed,a.opened,v.received,v.chosen,v.visited,v.payload,j.destination FROM pulse_jobs j JOIN users u ON j.user_id=u.id LEFT JOIN pulse_deliveries a ON j.id=a.job_id LEFT JOIN pulse_visual v ON v.delivery_id=a.id
      WHERE (?='' OR j.category=?) AND (?='' OR j.status=?) AND (u.username LIKE ? OR u.player_id LIKE ? OR j.message LIKE ? OR j.title LIKE ?) ORDER BY j.id DESC,a.id DESC LIMIT 50 OFFSET $offset",[$category,$category,$status,$status,$term,$term,$term,$term]);
    foreach($history as &$entry){
        $entry['media']=json_decode($entry['payload']??'{}',true)['media']??null;
        unset($entry['payload']);
    }
    unset($entry);
    $devices=gp_rows($db,"SELECT d.id,d.platform,d.browser,d.last_active,d.registered,d.token_at,d.state,d.error,u.username,u.player_id FROM pulse_devices d JOIN users u ON u.id=d.user_id WHERE (u.username LIKE ? OR u.player_id LIKE ?) ORDER BY d.last_active DESC,d.id DESC LIMIT 50 OFFSET $offset",[$term,$term]);
    foreach($devices as &$device)$device['testAllowed']=!kp_pilot()||(string)$device['player_id']===KP_PILOT_ID;
    unset($device);
    $chart=gp_rows($db,"SELECT category,COUNT(*) n FROM pulse_jobs WHERE sent>UNIX_TIMESTAMP()-604800 GROUP BY category ORDER BY n DESC");
    $vars=$names=[];
    foreach(KP_MESSAGES as $key=>$m){$vars[$key]=kp_vars($key);$names[$key]=KP_CATEGORIES[$m[0]].' · '.$m[2];}
    try{pulse_credentials();$ready=true;}catch(Throwable $e){$ready=false;}
    $config=kp_config($db);
    $samples=kp_admin_samples($db,$uid,$config);
    return compact('ready','metrics','history','devices','chart','vars','names','samples','config')+['catalog'=>kp_catalog(),'labels'=>KP_CATEGORIES,'ranges'=>KP_RANGES];
}

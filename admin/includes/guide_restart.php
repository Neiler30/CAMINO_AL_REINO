<?php
declare(strict_types=1);

// Called by the admin-only, CSRF-checked POST in guides.php.
function admin_restart_guides(mysqli $db,int $actor,int $revision,bool $publishReady):string{
    tour_install($db);
    $db->begin_transaction();
    try{
        $cfg=campaign_settings($db);
        if($revision!==$cfg['revision'])throw new InvalidArgumentException('El estudio cambió. Revisa los ajustes antes de reiniciar.');
        $cfg['tutorialsForAll']=true;
        $cfg['flags']['tutorials']=$cfg['flags']['opening']=true;
        campaign_publish($db,$cfg,$revision);
        $catalog=tour_definitions()+tour_native($cfg);
        $published=0;
        $voices=0;
        $read=$db->prepare('SELECT draft,live,revision FROM campaign_guide_editions WHERE cue=? FOR UPDATE');
        $publish=$db->prepare('UPDATE campaign_guide_editions SET live=draft,draft=NULL,revision=revision+1 WHERE cue=?');
        $log=$db->prepare('INSERT INTO campaign_guide_log(cue,actor_id,operation,clip,revision,previous_live) VALUES(?,?,?,?,?,?)');
        foreach($catalog as $cue=>$base){
            $read->execute([$cue]);
            $row=$read->get_result()->fetch_assoc();
            $live=isset($row['live'])?json_decode($row['live'],true,512,JSON_THROW_ON_ERROR):$base;
            if($publishReady&&isset($row['draft'])){
                $draft=json_decode($row['draft'],true,512,JSON_THROW_ON_ERROR);
                $steps=array_filter($draft['steps'],fn($s)=>$s['active']??true);
                $ready=$steps&&tour_active($cfg,$cue,$draft);
                foreach($steps as $step)foreach(TOUR_ACTORS as $a){
                    if(empty(tour_source($step,$a)['src']))$ready=false;
                }
                if($ready){
                    $publish->execute([$cue]);
                    $log->execute([$cue,$actor,'publish','both',$row['revision']+1,$row['live']??st_json($base)]);
                    $live=$draft;
                    $published++;
                }
            }
            if(tour_active($cfg,$cue,$live))foreach($live['steps'] as $step){
                if(!($step['active']??true))continue;
                foreach(TOUR_ACTORS as $a)if(!empty(tour_source($step,$a)['src']))$voices++;
            }
        }
        // Seed missing states for advanced players too. Older tabs cannot save over the new generation.
        $count=(int)$db->query('SELECT COUNT(*) FROM users')->fetch_row()[0];
        $reset=$db->prepare("INSERT INTO campaign_onboarding(user_id,cue,generation)
            SELECT id,?,1 FROM users WHERE 1
            ON DUPLICATE KEY UPDATE status='not_started',step=0,generation=campaign_onboarding.generation+1");
        foreach(array_keys($catalog) as $cue)$reset->execute([$cue]);
        $total=count($catalog);
        $log->execute(['_audience',$actor,'restart_all',"$count cuentas · $total guías · $voices voces",$revision+1,null]);
        $db->commit();
        return "Reinicio completo · $count cuentas · $total guías por cuenta · $voices voces publicadas · $published borradores publicados.";
    }catch(Throwable $e){
        $db->rollback();
        throw $e;
    }
}

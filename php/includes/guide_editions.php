<?php
declare(strict_types=1);

const TOUR_ACTORS=['peregrino','peregrina'];
function tour_definitions():array{
    static $definitions;
    return $definitions??=json_decode(file_get_contents(__DIR__.'/../../data/peregrino-guides.json'),true,512,JSON_THROW_ON_ERROR)['tours'];
}
function tour_install(mysqli $db):void{
    $db->query("CREATE TABLE IF NOT EXISTS campaign_guide_editions(
      cue VARCHAR(48) PRIMARY KEY, revision INT UNSIGNED NOT NULL DEFAULT 0,
      draft LONGTEXT NULL, live LONGTEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->query("CREATE TABLE IF NOT EXISTS campaign_guide_log(
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, cue VARCHAR(48), actor_id INT,
      operation VARCHAR(32), clip VARCHAR(96), revision INT UNSIGNED,
      previous_live LONGTEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY(cue,id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->query("INSERT IGNORE INTO campaign_guide_editions(cue,revision) SELECT '_existing',COALESCE(MAX(id),0) FROM users");
}
function tour_live(mysqli $db):array{
    static $cached;
    if(isset($cached[$db->thread_id]))return $cached[$db->thread_id];
    $all=['_existing'=>PHP_INT_MAX];
    try{
        foreach($db->query("SELECT cue,revision,live FROM campaign_guide_editions WHERE cue='_existing' OR live IS NOT NULL") as $row){
            $all[$row['cue']]=$row['cue']==='_existing'?(int)$row['revision']:json_decode($row['live'],true,512,JSON_THROW_ON_ERROR);
        }
    }catch(Throwable $e){error_log('Guías contextuales pendientes de instalación');}
    return $cached[$db->thread_id]=$all;
}
function tour_cast():array{
    $result=[];
    foreach(character_catalog() as $c)if(in_array($c['id'],TOUR_ACTORS,true)){
        $result[$c['id']]=['name'=>$c['name'],'poster'=>$c['assets']['still'],'atlas'=>$c['assets']['idle'],
        'portrait'=>$c['assets']['portrait'],'motion'=>array_intersect_key($c,array_flip(['times','period','breath']))];
    }
    return $result;
}
function tour_source(array $step,string $actor):array{
    $v=$step['voices'][$actor]??['text'=>$step['text']];
    if(empty($v['src'])||($v['recorded']??'')!==$v['text']||!is_file(__DIR__.'/../../'.$v['src']))unset($v['src']);
    return $v;
}
function tour_active(array $cfg,string $cue,array $tour):bool{
    return ($tour['active']??true)&&$cfg['flags'][$cue==='opening'?'opening':'tutorials']&&($cfg['guides'][$cue]??true);
}
function tour_payload(mysqli $db,int $uid,string $screen,bool $own,bool $canReplay=false):?array{
    $cfg=campaign_settings($db);
    if(!$cfg['flags']['tutorials'])return null;
    $states=campaign_states($db,$uid);
    $published=tour_live($db);
    $q=$db->prepare('SELECT sexo FROM users WHERE id=?');
    $q->execute([$uid]);
    $actor=campaign_guide_id($db,$uid,$q->get_result()->fetch_assoc()['sexo']??'',$cfg['opening']['guide']);
    $result=[];
    foreach(tour_definitions() as $key=>$base){
        $t=$published[$key]??$base;
        if(!tour_active($cfg,$key,$t))continue;
        $state=$states[$key]??['status'=>'not_started','generation'=>0,'step'=>0];
        $here=$screen===$t['screen']||$t['screen']==='global';
        if(!$canReplay&&!$here)continue;
        $legacy=empty($cfg['tutorialsForAll'])&&$uid<=$published['_existing'];
        $auto=$here&&$own&&($t['trigger']??'auto')==='auto'&&campaign_pending($states,$key,$legacy);
        $steps=[];
        foreach($t['steps'] as $step){
            if(!($step['active']??true))continue;
            $v=tour_source($step,$actor);
            // Keep the published files, but do not narrate the superseded refill rule.
            if(in_array($step['id']??'',['nivel_vidas','derrota_primera'],true)
                &&preg_match('/comenzarás con todas tus vidas|vuelve a intentarlo con todas tus vidas/iu',$v['text'])){
                foreach($base['steps'] as $fresh)if($fresh['id']===$step['id'])$v=['text'=>$fresh['text']];
            }
            unset($step['voices']);
            $step['text']=$v['text'];
            if($cfg['flags']['voice']&&$cfg['guides']['voice'])$step['src']=$v['src']??null;
            $steps[]=$step;
        }
        if($steps)$result[$key]=['steps'=>$steps,'here'=>$here,'name'=>$t['name'],'auto'=>$auto,'state'=>$state,'skip'=>($t['skip']??true)&&$cfg['flags']['skip']];
    }
    // Legacy cinematic replays are read-only in Help.
    foreach(tour_native($cfg) as $key=>$base){
        if(!$canReplay&&!str_starts_with($key,'stories_'))continue;
        $t=$published[$key]??$base;
        if(!tour_active($cfg,$key,$t))continue;
        $steps=[];
        foreach($t['steps'] as $s){
            $v=tour_source($s,$actor);
            $steps[]=['id'=>$s['id'],'name'=>$s['name'],'text'=>$v['text'],'target'=>'','src'=>$cfg['flags']['voice']&&$cfg['guides']['voice']?($v['src']??null):null];
        }
        $result[$key]=['name'=>$t['name'],'steps'=>$steps,'here'=>false,'auto'=>false,'skip'=>true];
    }
    return ['canReplay'=>$canReplay,'volume'=>($cfg['mix']['voice']??100)/100,'actor'=>$actor,'cast'=>tour_cast()[$actor],'screen'=>$screen,'tours'=>$result,'token'=>identity_csrf()];
}
// Keep the cinematic choreography, timeline and original MP3s as the first edition.
function tour_native(array $cfg):array{
    require_once __DIR__.'/stories.php';
    $sources=['opening'=>['Antiguo Testamento',$cfg['opening']['lines']]];
    foreach(campaign_guides() as $k=>$g)$sources[$k]=[$g['name'],[$g]];
    foreach(st_tips() as $k=>$text)$sources['stories_'.$k]=[['meeting'=>'Primer encuentro','found'=>'Ayuda obtenida','bag'=>'Primera ayuda en partida'][$k],[['id'=>'stories_'.$k,'text'=>$text]]];
    $out=[];
    foreach($sources as $key=>[$name,$lines]){
        $steps=[];
        foreach($lines as $line){
            $id=$line['id'];$voices=[];
            foreach(TOUR_ACTORS as $actor){
                $custom=$key==='opening'&&$line['text']!==array_column(campaign_defaults()['opening']['lines'],'text','id')[$id];
                $l=$custom?$line:campaign_narration($line,$actor);
                $text=isset($l['pages'])?implode("\n",$l['pages']):$l['text'];
                $src=$l['track']['src']??"sonidos/dialogos/$actor/$id.mp3";
                $voices[$actor]=['text'=>$text];
                if(is_file(__DIR__.'/../../'.$src))$voices[$actor]+=compact('src')+['recorded'=>$text];
            }
            $steps[]=['id'=>$id,'name'=>ucfirst(str_replace('_',' ',$id)),'voices'=>$voices,'target'=>$line['target']??''];
        }
        $out[$key]=['name'=>$name,'native'=>true,'screen'=>$key==='stories_bag'?'nivel':'camino','steps'=>$steps];
    }
    return $out;
}
function tour_overlay_line(array &$line,array $tour,string $actor):void{
    if(!in_array($actor,TOUR_ACTORS,true))return;
    foreach($tour['steps'] as $s)if($s['id']===$line['id']){
        $v=tour_source($s,$actor);
        if(($line['track']['src']??null)===($v['src']??null)&&isset($v['src']))return;
        $line['text']=str_replace("\n",' ',$v['text']);
        if(isset($line['pages']))$line['pages']=explode("\n",$v['text']);
        unset($line['track']);
        if(isset($v['src'])){
            $line['talk']='pilgrim-v1';
            $line['track']=['src'=>$v['src'],'stepMs'=>80,'envelope'=>[],'segments'=>[]];
        }
    }
}

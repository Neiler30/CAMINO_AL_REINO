<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
require_once __DIR__.'/guide_editions.php';
require_once __DIR__.'/player_identity.php';
require_once __DIR__.'/characters.php';

function campaign_sex_guide(string $sex):?string{
    return match(strtolower(trim($sex))){'femenino'=>'peregrina','masculino'=>'peregrino',default=>null};
}
function campaign_guide_id(mysqli $db,int $uid,string $sex,string $fallback='auto'):string{
    if($uid){
        $q=$db->prepare('SELECT guide FROM campaign_guide_preferences WHERE user_id=?');
        $q->execute([$uid]);
        $saved=$q->get_result()->fetch_assoc()['guide']??null;
        if(in_array($saved,['peregrina','peregrino'],true))return $saved;
    }
    if($id=campaign_sex_guide($sex))return $id;
    return $fallback==='peregrina'?'peregrina':'peregrino';
}
function campaign_defaults(): array {
    return json_decode(file_get_contents(__DIR__.'/../../data/campaign-cinematics.json'),true,512,JSON_THROW_ON_ERROR);
}
function campaign_voices(): array {
    static $library;
    return $library??=json_decode(file_get_contents(__DIR__.'/../../data/character-voices.json'),true,512,JSON_THROW_ON_ERROR);
}
function campaign_track(string $id,string $actor): ?array {
    $library=campaign_voices();
    $default=$library['tracks'][$id]??null;
    if(!$default)return null;
    $track=$actor===$default['character']?$default:($library['variants'][$actor][$id]??null);
    if(!$track)return null;
    $track['stepMs']=$library['stepMs'];
    return $track;
}
function campaign_audio_available(?array $track): bool {
    if(!$track)return false;
    $path=__DIR__.'/../../'.$track['src'];
    return is_file($path)&&is_readable($path)&&filesize($path)>0;
}
function campaign_narration(array $line,string $actor): array {
    $track=campaign_track($line['id'],$actor);
    if(!$track)return $line;
    if(isset($track['text']))$line['text']=$track['text'];
    if(isset($track['pages']))$line['pages']=array_replace($line['pages'],$track['pages']);
    if(isset($track['events']))$line['events']=$track['events'];
    if(campaign_audio_available($track)){
        unset($track['text'],$track['pages'],$track['events']);
        $line['track']=$track;
    }
    return $line;
}
function campaign_guides(): array {
    return array_column(json_decode(file_get_contents(__DIR__.'/../../data/peregrino-guides.json'),true,512,JSON_THROW_ON_ERROR)['guides'],null,'stateKey');
}
function campaign_first_wisdom(array $catalog): ?int {
    $first=null;
    foreach($catalog['books'] as $book){
        foreach($book['wisdom']??[] as $level=>$count){
            if($count>0 && ($first===null || $level<$first))$first=(int)$level;
        }
    }
    return $first;
}
function campaign_guide_queue(array $catalog,array $player,array $cfg,array $states,string $preview,bool $advanced,string $id): array {
    if(!$preview && (!$player['loggedIn']||!$cfg['flags']['tutorials']))return [];
    $queue=[];
    foreach(campaign_guides() as $key=>$guide){
        $level=match($guide['condition']){
            'first_entry'=>1,
            'first_wisdom'=>campaign_first_wisdom($catalog),
            default=>null
        };
        if(!$level)continue;
        if($preview){
            if($preview!==$key && !($preview==='test'&&$key==='first_level'))continue;
        }else{
            $past=$level===1?$advanced:($player['currentLevel']>$level || ($player['progress'][$level]??0)>0);
            if(!$cfg['guides'][$key] || $player['currentLevel']<$level || !campaign_pending($states,$key,$past))continue;
        }
        $cast??=array_column(character_catalog(),null,'id');
        $guide=campaign_narration($guide,$id);
        $guide['actor']=['id'=>$id,'name'=>$cast[$id]['name'],'poster'=>$cast[$id]['assets']['still']];
        $guide['text']=implode(' ',$guide['pages']);
        $guide['level']=$level;
        $queue[]=$guide;
    }
    usort($queue,fn($a,$b)=>$a['priority']<=>$b['priority']);
    return $queue;
}
function campaign_settings(mysqli $db): array {
    $row=$db->query('SELECT revision,settings FROM campaign_cinematics WHERE id=1')->fetch_assoc();
    $settings=$row['settings'] ? json_decode($row['settings'],true,512,JSON_THROW_ON_ERROR) : campaign_defaults();
    if(($settings['version']??1)<2){
        $base=campaign_defaults();
        $settings['opening']['lines']=$base['opening']['lines'];
        $settings['opening']['guide']='peregrino';
        $settings=array_replace_recursive($base,$settings);
        $settings['version']=2;
    }
    if($settings['version']<3){
        // Version 2 shipped with a fixed narrator before both voices were available.
        if($settings['opening']['guide']==='peregrino')$settings['opening']['guide']='auto';
        $settings['version']=3;
    }
    $settings['revision']=(int)$row['revision'];
    $settings['guides']=($settings['guides']??[])+array_fill_keys(['voice',...array_keys(campaign_guides())],true);
    // Keep timing cues up to date even when the admin saved an earlier script.
    $definitions=array_column(campaign_defaults()['opening']['lines'],null,'id');
    foreach($settings['opening']['lines'] as &$line){
        $definition=$definitions[$line['id']]??[];
        $line['end']=$definition['end']??'manual';
        $line['events']=$definition['events']??[];
    }
    unset($line);
    return $settings;
}
function campaign_states(mysqli $db,int $uid): array {
    $stmt=$db->prepare('SELECT cue,status,step,generation,updated_at FROM campaign_onboarding WHERE user_id=?');
    $stmt->execute([$uid]);
    $result=[];
    foreach($stmt->get_result() as $row) {
        $result[$row['cue']]=['status'=>$row['status'],'step'=>(int)$row['step'],'generation'=>(int)$row['generation'],'updated'=>$row['updated_at']];
    }
    return $result;
}
function campaign_pending(array $states,string $key,bool $advanced): bool {
    if (!isset($states[$key])) return !$advanced;
    return in_array($states[$key]['status'],['not_started','in_progress'],true)
        && (!$advanced || $states[$key]['generation']>0);
}
function campaign_csrf_ok(): bool {
    $token=$_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf'] ?? '';
    return is_string($token) && identity_same_origin() && hash_equals(identity_csrf(),$token);
}
function campaign_context(mysqli $db,array $player,int $uid,string $guide,array $catalog): array {
    $explicit=isset($_POST['campaign_preview']);
    $test=$uid && ($_SESSION['campaign_test_user']??null)===$uid;
    $preview='';
    if ($explicit || $test) {
        $admin=$uid && auth_is_admin($db);
        if ($explicit && (!$admin || !campaign_csrf_ok() || !in_array($_POST['campaign_preview'],['opening','crossing','voice','test',...array_keys(campaign_guides())],true))) {
            http_response_code(403);
            exit('Vista previa no autorizada.');
        }
        if ($admin) $preview=$explicit ? $_POST['campaign_preview'] : 'test';
    }
    try {
        $settings=campaign_settings($db);
        $states=($uid && !$preview) ? campaign_states($db,$uid) : [];
    } catch(Throwable $e) {
        error_log('Campaign settings unavailable: '.$e->getMessage());
        $settings=campaign_defaults();
        $settings['flags']['opening']=$settings['flags']['tutorials']=false;
        $states=[];
    }
    $flags=$settings['flags'];
    $advanced=$player['currentLevel']>1 || count($player['progress'])>0;
    $opening=$preview ? in_array($preview,['opening','test','voice'],true)
        : ($uid && $flags['opening'] && campaign_pending($states,'opening',$advanced));
    if($explicit && in_array($_POST['narrator']??'', ['peregrino','peregrina'],true)){
        $guide=$_POST['narrator'];
        $settings['opening']['guide']=$settings['crossing']['guide']='auto';
    }
    $queue=campaign_guide_queue($catalog,$player,$settings,$states,$preview,$advanced,$guide);
    $cast=array_column(character_catalog(),null,'id');
    if($preview==='voice')$settings['opening']['guide']=$guide;
    foreach(['opening','crossing'] as $key) {
        $id=$settings[$key]['guide'];
        if ($id==='auto' || empty($cast[$id]['published'])) $id=$guide;
        $settings[$key]['actor']=['id'=>$id,'name'=>$cast[$id]['name'],'poster'=>$cast[$id]['assets']['still']];
    }
    if($opening){
        $settings['opening']['welcome']=$guide==='peregrina'?'¡Bienvenida!':'¡Bienvenido!';
        $official=array_column(campaign_defaults()['opening']['lines'],null,'id');
        if($preview==='voice'){
            $clip=$_POST['clip']??'';
            if(!is_string($clip)||!isset($official[$clip])){http_response_code(400);exit('Diálogo no válido.');}
            $settings['opening']['lines']=[$official[$clip]];
            $settings['opening']['button']='Volver al panel';
            $settings['flags']['voice']=true;
        }
        foreach($settings['opening']['lines'] as &$line){
            if($line['text']===$official[$line['id']]['text']){
                $line=campaign_narration($line,$settings['opening']['actor']['id']);
            }
        }
        unset($line);
    }
    $crossing=false;
    if($uid && !$preview && !$opening && $flags['crossing']){
        $play=$db->prepare("DELETE FROM player_admin_flags WHERE user_id=? AND kind='cinema' AND item='crossing'");
        $play->execute([$uid]);
        $crossing=$play->affected_rows===1;
    }
    $live=tour_live($db);
    if($preview!=='voice'&&isset($live['opening'])){
        if(!$preview&&!$live['opening']['active'])$opening=false;
        foreach($settings['opening']['lines'] as &$line)tour_overlay_line($line,$live['opening'],$settings['opening']['actor']['id']);
        unset($line);
    }
    foreach($queue as $i=>&$item){
        $edition=$live[$item['stateKey']]??null;
        if(!$edition)continue;
        if(!$preview&&!$edition['active'])unset($queue[$i]);
        else tour_overlay_line($item,$edition,$item['actor']['id']);
    }
    unset($item);
    $queue=array_values($queue);
    return ['settings'=>$settings,'states'=>$states,'opening'=>$opening,'playCrossing'=>$crossing,'guides'=>$queue,
        // Only an authenticated preview POST may redirect back to administration.
        // Session rehearsals inside the game stay playable but never save cues.
        'preview'=>$explicit?$preview:'','rehearsal'=>$test&&!$explicit&&!empty($admin),
        'token'=>($uid && !$preview)?identity_csrf():null];
}

// An event has one terminal state per generation. A stale tab cannot undo a reset,
// reopen a finished sequence or move the saved dialogue backwards.
function campaign_record(mysqli $db,int $uid,array $input): array {
    $cue=$input['cue']??'';
    $status=$input['status']??'';
    $step=$input['step']??0;
    $generation=$input['generation']??0;
    $cfg=campaign_settings($db);
    $context=is_string($cue)&&isset(tour_definitions()[$cue]);
    $tour=$context?(tour_live($db)[$cue]??tour_definitions()[$cue]):[];
    $limit=$context?count(array_filter($tour['steps'],fn($s)=>$s['active']??true)):($cue==='opening'?count($cfg['opening']['lines']):1);
    if ((!$context&&!in_array($cue,['opening',...array_keys(campaign_guides())],true)) ||
        ($context&&(!tour_active($cfg,$cue,$tour)||($status==='skipped'&&(!$cfg['flags']['skip']||!($tour['skip']??true))))) ||
        !in_array($status,['in_progress','completed','skipped'],true) ||
        !is_int($step) || $step<0 || $step>=$limit ||
        !is_int($generation) || $generation<0 ||
        ($cue==='opening' && $status==='skipped' && !$cfg['flags']['skip'])) {
        throw new InvalidArgumentException('Estado no válido.');
    }
    if (!$cfg['flags'][$cue==='opening'?'opening':'tutorials']) return [];
    if (!$context&&$cue!=='opening'&&!$cfg['guides'][$cue])return [];
    $db->begin_transaction();
    try {
        $db->prepare('INSERT IGNORE INTO campaign_onboarding(user_id,cue) VALUES(?,?)')->execute([$uid,$cue]);
        $put=$db->prepare("UPDATE campaign_onboarding SET status=?,step=GREATEST(step,?)
            WHERE user_id=? AND cue=? AND generation=? AND status IN ('not_started','in_progress')");
        $put->execute([$status,$step,$uid,$cue,$generation]);
        $record=campaign_states($db,$uid)[$cue];
        $db->commit();
        return $record;
    } catch(Throwable $e) {
        $db->rollback();
        throw $e;
    }
}
function campaign_reset(mysqli $db,int $uid,string $cue): void {
    if (!isset(tour_definitions()[$cue])&&!in_array($cue,['opening',...array_keys(campaign_guides())],true)) throw new InvalidArgumentException('Acción desconocida.');
    $db->prepare("INSERT INTO campaign_onboarding(user_id,cue,generation) VALUES(?,?,1)
        ON DUPLICATE KEY UPDATE status='not_started',step=0,generation=generation+1")->execute([$uid,$cue]);
}
function campaign_save_settings(mysqli $db,array $post): void {
    $cfg=campaign_defaults();
    foreach($cfg['flags'] as $key=>$value) $cfg['flags'][$key]=isset($post['flags'][$key]);
    foreach($cfg['mix'] as $key=>$value){
        $amount=filter_var($post['mix'][$key]??null,FILTER_VALIDATE_INT);
        if($amount===false||$amount<0||$amount>100)throw new InvalidArgumentException('El volumen debe estar entre 0 y 100.');
        $cfg['mix'][$key]=$amount;
    }
    $plain=static function($value,int $max):string {
        if (!is_string($value) || trim($value)==='' || mb_strlen(trim($value),'UTF-8')>$max)
            throw new InvalidArgumentException("Completa los textos sin superar el límite de cada campo ($max caracteres).");
        return trim($value);
    };
    $cast=array_column(array_filter(character_catalog(),fn($c)=>$c['published']),'id');
    foreach(['opening','crossing'] as $key){
        $guide=$post[$key]['guide']??'';
        if ($guide!=='auto' && !in_array($guide,$cast,true)) throw new InvalidArgumentException('Guía no disponible.');
        $cfg[$key]['guide']=$guide;
        foreach(['title'=>24,'subtitle'=>38,'button'=>30] as $field=>$limit)
            $cfg[$key][$field]=$plain($post[$key][$field]??null,$limit);
    }
    $cfg['opening']['eyebrow']=$plain($post['opening']['eyebrow']??null,32);
    $lines=$post['lines']??[];
    if (!is_array($lines) || count($lines)!==count($cfg['opening']['lines'])) throw new InvalidArgumentException('Revisa los diálogos.');
    $available=array_column($cfg['opening']['lines'],null,'id');
    foreach(array_values($lines) as $index=>$line){
        $id=$line['id']??'';
        if (!is_string($id)||!isset($available[$id])||!in_array($line['pose']??null,['welcome','look','think','cheer','hero'],true)) throw new InvalidArgumentException('Diálogo o gesto no válido.');
        $cfg['opening']['lines'][$index]=$available[$id];
        unset($available[$id]);
        $cfg['opening']['lines'][$index]['pose']=$line['pose'];
        $cfg['opening']['lines'][$index]['text']=$plain($line['text']??null,235);
    }
    foreach(['greeting','previewGreeting','message','previewMessage'] as $key)
        $cfg['crossing'][$key]=$plain($post['crossing'][$key]??null,str_ends_with(strtolower($key),'greeting')?32:54);
    $current=campaign_settings($db);
    $cfg['guides']=$current['guides'];
    $cfg['tutorialsForAll']=$current['tutorialsForAll']??false;
    campaign_publish($db,$cfg,(int)($post['revision']??0));
}
function campaign_publish(mysqli $db,array $cfg,int $revision): void {
    unset($cfg['revision']);
    $save=$db->prepare('UPDATE campaign_cinematics SET settings=?, revision=revision+1 WHERE id=1 AND revision=?');
    $save->execute([json_encode($cfg,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$revision]);
    if (!$save->affected_rows) throw new InvalidArgumentException('Otro administrador guardó cambios. Actualiza la página.');
}

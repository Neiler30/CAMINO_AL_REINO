<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
chdir(dirname(__DIR__));
require_once 'php/includes/campaign.php';
require_once 'php/includes/guide_audio.php';
function guide_expect(bool $ok,string $message):void{
    if(!$ok)throw new RuntimeException($message);
}
$context=tour_definitions();
$catalog=$context+tour_native(campaign_defaults());
guide_expect(count($context['home']['steps'])===11 && count($context['nivel']['steps'])===6,'Introducciones incompletas.');
$ids=[];$audios=0;
foreach($catalog as $key=>$t){
    guide_expect(strlen($key)<=48&&count($t['steps'])>0,$key);
    foreach($t['steps'] as $step){
        $id=$step['id'];
        guide_expect(!isset($ids[$id])&&preg_match('/^[a-z0-9_]+$/D',$id),$id);
        $ids[$id]=true;
        if(empty($t['native']))guide_expect(trim($step['target'])!=='',$id);
        foreach(TOUR_ACTORS as $actor){
            $v=tour_source($step,$actor);
            guide_expect(trim($v['text'])!=='',$actor.' '.$id);
            if(!isset($v['src']))continue;
            guide_expect(str_contains($v['src'],$actor)&&tour_duration($v['src'])>0,$v['src']);
            ++$audios;
            $copy=$step;$copy['voices'][$actor]['text'].=' cambio';
            guide_expect(!isset(tour_source($copy,$actor)['src']),'Voz obsoleta');
        }
    }
}
guide_expect(tour_duration('data/peregrino-guides.json')===0.0,'Aceptó texto como MP3');
guide_expect(tour_bytes('2M')===2097152&&tour_limit()<=10000000,'Límite de carga');
foreach(json_decode(file_get_contents('admin/media/guide-lab/scenes.json'),true) as $w=>$scenes){
    foreach(['home','nivel'] as $key)foreach($context[$key]['steps'] as $s){
        [$file,$box]=$scenes[$s['target']];
        guide_expect($box[2]>0&&$box[3]>0&&getimagesize('admin/media/guide-lab/'.$file)[0]===$w,'Falta captura de '.$s['id']);
    }
}
printf("OK · %d tutoriales · %d pasos · %d grabaciones originales · %d por producir\n",count($catalog),count($ids),$audios,count($ids)*2-$audios);

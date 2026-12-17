<?php
declare(strict_types=1);

// Una tirada adicional por apertura. Cada punto básico corresponde a un resultado de 10.000.
function wt_series(array $cfg):array{
 // La primera versión guardaba el lote y las piezas en dos registros.
 // Los borradores y las revisiones del estudio ya incluyen su distribución.
 if(($cfg['revision']??1)===1)foreach(range(0,4) as $i){
  $supply='supply'.$i;$jewel='jewel'.$i;
  if(!isset($cfg['editions'][$supply],$cfg['editions'][$jewel]))continue;
  $e=$cfg['editions'][$jewel];$base=$cfg['editions'][$supply];
  if(!isset($e['pool'])){
   $specials=array_keys($e['rewards']);
   $e['rewards']=$base['rewards'];
   $e['chance']=[1200,1600,2200,2800,3500][$i];
   foreach(['half'=>4,'hint'=>3,'heart'=>2,'shield'=>1] as $key=>$weight){
    $e['pool'][$key]=['qty'=>[1,2,4,7,15][$i],'weight'=>$weight,'rare'=>false];
   }
   foreach($specials as $key)$e['pool'][$key]=['qty'=>1,'weight'=>2,'rare'=>true];
   if($i>0)$e['pool']['perk'.($i-1)]=['qty'=>1,'weight'=>1,'rare'=>true];
  }
  $e['pool']+=$base['pool']??['xp'=>['qty'=>[15,25,40,70,100][$i],'weight'=>3,'rare'=>false]];
  $e['desc']='Cada llave entrega provisiones y un premio extra. Las piezas únicas solo se obtienen una vez.';
  $e['unique']=false;$e['limit']=0;$e['wait']=0;
  $cfg['editions'][$jewel]=$e;
  unset($cfg['editions'][$supply]);
 }
 foreach($cfg['editions'] as $id=>$e)$cfg['editions'][$id]+=['chance'=>0,'pool'=>[]];
 return $cfg;
}
function wt_unique(string $key):bool{
 return !in_array($key,[...GP_ITEMS,'xp','points','sabiduria'],true)&&!preg_match('/^elixir[0-3]$/D',$key);
}
function wt_odds(array $e,array $owned):array{
 $rows=$e['pool'];$sums=[0,0];$last=[];
 foreach($rows as $id=>&$r){
  $r['bp']=0;$r['owned']=wt_unique($id)&&isset($owned[$id]);
  if($r['owned'])continue;
  $g=(int)$r['rare'];$sums[$g]+=$r['weight'];$last[$g]=$id;
 }unset($r);
 if(!$sums[0])return $rows;
 $rare=$sums[1]?$e['chance']:0;
 $budgets=[10000-$rare,$rare];$remaining=$budgets;
 foreach($rows as $k=>&$r){
  if($r['owned'])continue;
  $g=(int)$r['rare'];
  $r['bp']=$last[$g]===$k?$remaining[$g]:intdiv($budgets[$g]*$r['weight'],$sums[$g]);
  $remaining[$g]-=$r['bp'];
 }unset($r);
 return $rows;
}
function wt_pick(array $odds,int $roll):string{
 foreach($odds as $k=>$r)if(($roll-=$r['bp'])<=0)return $k;
 throw new LogicException('Distribución incompleta.');
}
function wt_signature(array $e):string{
 return hash('sha256',st_json([$e['rewards'],$e['odds']]));
}

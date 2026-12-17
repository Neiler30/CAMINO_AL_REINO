<?php
declare(strict_types=1);

// A single set of defaults for the game, daily calendar, and administrative simulator.
function economy_fields():array{
 static $fields;
 if($fields)return $fields;
 $fields=[
  'xp_por_nivel_base'=>['campaign','XP por estrella',15],
  'sabiduria_nivel_completado'=>['campaign','Sabiduría por superar un nivel',10],
  'puntos_repeticion'=>['campaign','Puntos por mejorar a 3 ★ por primera vez',10],
  'xp_repeticion'=>['campaign','XP por mejorar a 3 ★ por primera vez',5],
  'bonus_racha_activo'=>['extra','Activar bonus de racha',1],
  'sabiduria_bonus_racha'=>['extra','Sabiduría cada 5 victorias perfectas consecutivas inéditas',5],
  'sab_desafio'=>['campaign','Sabiduría por desafío resuelto por primera vez',5],
  'sab_perfecto'=>['campaign','Sabiduría por las primeras 3 ★',2],
  'sab_libro'=>['campaign','Sabiduría por libro completo',20],
  'sab_oro'=>['campaign','Sabiduría por medallón de oro',30],
  'sala_tope'=>['extra','Máximo diario de Sabiduría en sala',20],
  'sabiduria_respuesta_correcta'=>['extra','Sabiduría por respuesta ganadora en sala',2],
  'semana_points'=>['week','Puntos extra',200],
  'semana_xp'=>['week','XP extra',50],
  'semana_sabiduria'=>['week','Sabiduría extra',5]
 ];
 foreach([1=>30,50,60,75,90,100] as $i=>$v)$fields["puntos_$i"]=['stars',str_replace('.',',',(string)($i/2)).' ★ · '.($i+4).' aciertos',$v];
 $days=['Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'];
 foreach([[30,5],[40,7],[50,10],[60,12],[75,15],[90,20],[150,30]] as $i=>[$p,$xp]){
  $n=$i+1;
  $fields["dia_{$n}_points"]=['daily',$days[$i].' · Puntos',$p];
  $fields["dia_{$n}_xp"]=['daily',$days[$i].' · XP',$xp];
 }
 return $fields;
}
function economy_defaults():array{return array_map(fn($f)=>$f[2],economy_fields());}
function economy_read(mysqli $db,bool $lock=false):array{
 $all=economy_defaults();$saved=[];
 foreach($db->query('SELECT clave,valor FROM config_economia ORDER BY clave'.($lock?' FOR UPDATE':'')) as $r){
  if(isset($all[$r['clave']]))$saved[$r['clave']]=(int)$r['valor'];
 }
 // Earlier installations shared one setting for the weekly and streak bonus.
 if(!isset($saved['semana_sabiduria'])&&isset($saved['sabiduria_bonus_racha']))$saved['semana_sabiduria']=$saved['sabiduria_bonus_racha'];
 return array_replace($all,$saved);
}
function economy_payout(array $cfg,float $stars,?float $previous,bool $differentStreakLevel=false):array{
 $half=(int)round(2*$stars);
 $perfect=$half===6&&$previous<3;$first=$half>0&&!$previous;
 $points=$first?$cfg["puntos_$half"]:($perfect?$cfg['puntos_repeticion']:0);
 $xp=$first?(int)($stars*$cfg['xp_por_nivel_base']):($perfect?$cfg['xp_repeticion']:0);
 $bonus=$first&&$perfect&&$differentStreakLevel&&$cfg['bonus_racha_activo']?$cfg['sabiduria_bonus_racha']:0;
 return ['points'=>$points,'xp'=>$xp,'sabiduria'=>($first?$cfg['sabiduria_nivel_completado']:0)+($perfect?$cfg['sab_perfecto']:0),'bonus'=>$bonus];
}

function economy_week(array $cfg):array{
 return ['points'=>$cfg['semana_points'],'xp'=>$cfg['semana_xp'],'sabiduria'=>max(0,$cfg['semana_sabiduria'])];
}
function economy_calendar(array $cfg):array{
 $days=[];
 for($n=1;$n<=7;$n++)$days[$n]=['points'=>$cfg["dia_{$n}_points"],'xp'=>$cfg["dia_{$n}_xp"]];
 return $days;
}

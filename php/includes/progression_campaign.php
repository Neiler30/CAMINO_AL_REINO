<?php
// Called after updating the personal best, under the same user and attempt lock.
function gp_campaign(mysqli $db,int $uid,int $level,float $stars,float $previous,array $rules,array $run,string $attempt):array{
 $earned=[];
 if(!$stars)return [];
 $first=$previous==0;
 $s=ach_state($db,$uid);
 $give=function(string $code,string $source,int $n)use(&$earned,$db,$uid,$attempt){
  if(!gp_mark($db,$uid,$code,$source,0,[],'campaign')||!$n)return;
  gp_change($db,$uid,'sabiduria',$n,$source,$code,null,$attempt);
  economia_log($db,$uid,'sabiduria',$n,$code);$earned[$source]=($earned[$source]??0)+$n;
 };
 if($first)$give("level-$level",'campaign',$rules['sabiduria_nivel_completado']);
 if($stars===3.0&&$previous<3){
  $give("perfect-$level",'perfect',$rules['sab_perfecto']);
  if($first&&$rules['bonus_racha_activo']&&($s['last_first_level']??0)===$level-1&&(($s['perfect_current']??0)+1)%5===0)
   $give("streak-$level",'streak',$rules['sabiduria_bonus_racha']);
 }
 $challenge=$run['wisdom_result'];
 if($challenge)foreach($challenge['parts']??[$challenge] as $part){
  if($part['correct']&&!isset($s['wisdom_solved'][$part['id']]))$give("challenge-$level-".substr(hash('sha256',(string)$part['id']),0,24),'challenge',$rules['sab_desafio']);
 }
 $book=intdiv($level-1,30)+1;
 $total=st_one($db,'SELECT COUNT(*) n,SUM(stars) stars FROM user_level_progress WHERE user_id=? AND stars>0 AND level_id BETWEEN ? AND ?',[$uid,$book*30-29,$book*30]);
 if((int)$total['n']===30&&$first)$give("book-$book",'book',$rules['sab_libro']);
 if((float)$total['stars']===90.0&&$previous<3)$give("gold-$book",'medallion',$rules['sab_oro']);
 return $earned;
}

<?php
// Fixtures live only in this admin's response. Never insert mock users into the DB.
function ranking_preview_players():array {
 $characters=array_values(array_filter(character_catalog(),fn($c)=>!empty($c['published'])));
 $names=['Alba del Olivar','Mateo Luz','Sara del Camino','Samuel Esperanza','Noemí del Valle','Lucas Peregrino','Ana de Betania','Elías del Monte','Lía del Jardín','Daniel del Río','Rebeca Amanecer','Josué Caminante','María de los Olivos','Benjamín Paz','Ester del Alba'];
 $scores=[112000,57500,27000,8750,6200,5000,4250,3100,2500,1850,1000,740,310,0,-150];$rows=[];
 foreach($names as $i=>$name)$rows[]=['id'=>-($i+1),'player_id'=>'','username'=>$name,'level'=>max(1,35-$i*2),'points'=>$scores[$i],'xp'=>max(0,$scores[$i]),'avatar'=>$characters[$i%max(1,count($characters))]['id']??'peregrino','is_admin'=>0,'preview'=>true];
 return $rows;
}

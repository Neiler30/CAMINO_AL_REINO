<?php
/** Read-only presentation of the existing engine's conditions. No independent unlock rules. */
function ach_number($n):string{return number_format((float)$n,fmod((float)$n,1.0)?1:0,',','.');}
function ach_requirement(array $c):string{
 if(isset($c['all'])||isset($c['any']))return implode(isset($c['all'])?' Además, ':' O bien, ',array_map('ach_requirement',$c['all']??$c['any']));
 $m=$c['metric']??'';$v=ach_number($c['value']??0);$books=array_column(ach_seed()['books'],null,'key');
 if(preg_match('/^book\.(.+)\.(levels|stars)$/',$m,$match))return $match[2]==='levels'?"Supera $v niveles de ".($books[$match[1]]['name']??'este libro').'.':"Reúne $v estrellas entre tus mejores resultados de ".($books[$match[1]]['name']??'este libro').'.';
 if(preg_match('/^group\.(.+)\.(completed|gold)$/',$m,$match))return "Completa los $v libros de esta colección".($match[2]==='gold'?' con 90 estrellas en cada uno.':', superando sus 30 niveles.');
 $disciplines=['hermeneutica'=>'hermenéutica','exegesis'=>'exégesis','sistematica'=>'teología sistemática','teologia_biblica'=>'teología bíblica','historia'=>'historia y contexto cultural','geografia'=>'geografía bíblica','idiomas'=>'idiomas bíblicos','intertextualidad'=>'intertextualidad','generos'=>'géneros literarios'];
 if(str_starts_with($m,'discipline.'))return "Acierta $v preguntas distintas de ".($disciplines[substr($m,11)]??'esta disciplina').'.';
 if(str_starts_with($m,'rank_'))return 'Alcanza el rango '.(array_column(gp_defaults()['ranks'],'name','key')[substr($m,5)]??'indicado').' por puntos.';
 return match($m){
 'experience_level'=>"Llega al nivel $v de experiencia acumulando XP.",
 'trades'=>'Intercambia Sabiduría por una ayuda.',
 'aid_types'=>'Consigue los cuatro tipos de ayuda por cualquier medio.',
 'levels'=>"Supera $v niveles diferentes de la campaña. Repetir un nivel no aumenta el total.",
 'login_best'=>"Entra a Camino al Reino durante $v días consecutivos.",
 'activity_total'=>"Completa al menos un nivel válido en $v días distintos. No tienen que ser consecutivos.",
 'activity_best'=>"Completa al menos un nivel válido cada día durante $v días consecutivos.",
 'perfect_best'=>"Supera $v niveles distintos y consecutivos de la campaña con tres estrellas en su primera finalización, siguiendo el orden del Camino.",
 'perfect_levels'=>"Consigue tres estrellas en $v niveles distintos. No necesitan ser consecutivos; cuentan también tus mejoras.",
 'stars'=>"Acumula $v estrellas en la campaña. Solo cuenta tu mejor resultado de cada nivel, incluidas las medias estrellas.",
 'points_earned'=>"Gana $v puntos en total durante tu aventura. Las penalizaciones no reducen este registro.",
 'wisdom_earned'=>"Gana $v de sabiduría durante tu aventura. No equivale a la cantidad de preguntas acertadas.",
 'account_level'=>"Alcanza el nivel de jugador $v. El nivel de campaña no cuenta para este objetivo.",
 'unique_correct'=>"Responde correctamente $v preguntas diferentes. Repetirlas no aumenta el contador.",
 'answer_best'=>"Acierta $v preguntas distintas consecutivas. Un error interrumpe la racha; puede continuar entre niveles y sesiones.",
 'improvements'=>"Mejora tu puntuación histórica en $v ocasiones. Solo cuenta aumentar tu mejor marca.",
 'recoveries'=>'Mejora un nivel desde media estrella hasta tres estrellas.',
 'clean_books'=>'Completa los 30 niveles de un libro sin repetir ninguno durante el recorrido inicial registrado.',
 'first_perfect_books'=>'Completa los 30 niveles de un libro con tres estrellas en cada primera finalización.',
 'gold_books'=>"Consigue $v medallones de oro: completa cada libro con 90 estrellas.",
 'book_recoveries'=>'Gana al menos '.ach_seed()['policy']['book_recovery_stars'].' estrellas adicionales respecto a la primera marca registrada de un libro ya completado.',
 'return_perfect'=>'Regresa tras '.ach_seed()['policy']['return_days'].' días sin completar un nivel y termina uno con tres estrellas.',
 'additional_characters'=>"Consigue $v personajes adicionales. Peregrino y Peregrina no cuentan para esta meta.",
 'character_collection_v2'=>'Reúne los '.count(ach_seed()['policy']['collection_characters']).' personajes publicados de la colección V2. Las futuras ampliaciones no cambian esta meta.',
 'titles'=>"Consigue $v títulos diferentes.",
 'frames'=>"Consigue $v marcos de perfil diferentes.",
 'showcase'=>'Equipa tu primer trofeo destacado en la vitrina de tu perfil.',
 'personalization_collection'=>'Completa una colección especial de personalización. El catálogo de estas colecciones está pendiente.',
 'friends'=>"Ten $v ".((int)($c['value']??0)===1?'amistad aceptada.':'amistades aceptadas.'),
 'clan'=>'Únete a un clan activo.',
 'clan-objectives'=>'Completa un objetivo de clan válido y verificado.',
 'multiplayer_games'=>'Completa una partida multijugador válida y verificada.',
 'multiplayer_wins'=>"Gana $v partidas multijugador válidas y verificadas.",
 'multiplayer_best'=>"Gana $v partidas multijugador consecutivas válidas y verificadas.",
 'all_disciplines'=>'Acierta 100 preguntas diferentes en cada una de las nueve disciplinas de conocimiento bíblico.',
 default=>'Meta pendiente de configuración. Consulta su descripción antes de jugar.'};
}
function ach_explanation(array $d,array $s,bool $earned):array{
 $p=ach_condition($d['conditions'],$s);$metric=$d['conditions']['metric']??'';$record=null;
 $streak=['login_best'=>'login_current','activity_best'=>'activity_current','perfect_best'=>'perfect_current','answer_best'=>'answer_current'];
 if(isset($streak[$metric])){$record=['current'=>(int)($s[$streak[$metric]]??0),'best'=>(int)($s[$metric]??0)];if(!$earned){$p['current']=$record['current'];$p['ratio']=min(1,$p['current']/max(1,$p['target']));}}
 $unit=match($metric){'login_best','activity_best','activity_total'=>'días','levels','perfect_levels'=>'niveles','perfect_best'=>'niveles perfectos consecutivos','stars'=>'estrellas','points_earned'=>'puntos','wisdom_earned'=>'de sabiduría','unique_correct','answer_best'=>'preguntas','additional_characters'=>'personajes','improvements'=>'mejoras','titles'=>'títulos','friends'=>'amistades',default=>$p['unit']?:'objetivos'};
 if(str_starts_with($metric,'book.'))$unit=str_ends_with($metric,'.stars')?'estrellas':'niveles';
 if(str_starts_with($metric,'group.'))$unit=str_ends_with($metric,'.gold')?'libros de oro':'libros';
 $p['unit']=$unit;$remaining=$earned?0:max(0,$p['target']-$p['current']);
 $route=match($d['category_id']){'social'=>'social.php','characters','personalization'=>'profile.php','multiplayer'=>null,'account'=>null,default=>'camino.php'};
 if(!$d['active'])$route=null;
 $steps=[];foreach($d['conditions']['all']??$d['conditions']['any']??[] as $condition){$child=$d;$child['conditions']=$condition;$step=ach_explanation($child,$s,$earned);$steps[]=['requirement'=>$step['requirement'],'progress'=>$step['progress'],'remaining_text'=>$step['remaining_text']];}
 return ['requirement'=>ach_requirement($d['conditions']),'progress'=>$p,'remaining'=>$remaining,'remaining_text'=>$earned?'¡Meta conseguida!':($p['unit']==='%'?'Completa los requisitos indicados.':'Te faltan '.ach_number($remaining).' '.$unit.'.'),'steps'=>$steps,'record'=>$record,'activity'=>$route?['href'=>$route,'label'=>match($route){'profile.php'=>'Ir a mi perfil','social.php'=>'Ir a Comunidad',default=>'Ir al Camino'}]:null];
}
function ach_mysteries(array $items):array{
 $out=[];foreach(['Colección perfecta'=>['stars-5940'],'Camino de oro'=>['collection-ot-gold','collection-nt-gold']] as $name=>$keys){$earned=array_values(array_filter($items,fn($a)=>in_array($a['key'],$keys,true)&&in_array($a['state'],['unlocked','claimed'])));if($earned){$a=$earned[0];$a['name']=$name;$a['category']='secret';$a['presentation_only']=true;$out[]=$a;}else $out[]=['id'=>null,'key'=>null,'name'=>'Un misterio por descubrir','description'=>'Una distinción especial se oculta en el Camino.','category'=>'secret','family'=>'secret','rarity'=>'legendary','asset'=>'imgs/mobile/icons/gift-v1.webp','state'=>'secret','progress'=>null,'conditions'=>null,'rewards'=>[],'active'=>true,'presentation_only'=>true];}return $out;
}

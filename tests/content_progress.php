<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
$_SERVER['REQUEST_METHOD']='GET';
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/content_progress.php';

function expect_content(bool $ok,string $message): void {
    if (!$ok) throw new RuntimeException($message);
}

$r=content_scan($conn);
$books=$r['books'];
$public=content_public_campaign($r);
expect_content($public['questions']===$public['levels']*CONTENT_SLOTS, 'Solo niveles completos en la ficha pública');
expect_content($public['levels']===array_sum(array_column($public['books'],'levels')), 'El desglose coincide con la ruta');
$gap=$r;
$gap['books'][1]['levels'][3]['live']=CONTENT_SLOTS-1;
$short=content_public_campaign($gap);
expect_content($short['levels']===33 && $short['questions']===330 && $short['challenges']===3, 'La ruta pública termina en el primer hueco');
expect_content(count($short['books'])===2 && $short['books'][1]['levels']===3, 'No anunciar libros fuera de la ruta jugable');
unset($gap);
$prefix=content_totals(array_slice($books,0,2));
expect_content($prefix['created']===600 && $prefix['valid']===600 && $prefix['live']===600,'Inventario del Pentateuco inicial');
expect_content($prefix['complete']===60 && $prefix['done']===2 && $prefix['active']===6 && $prefix['errors']===0,'Cobertura de Génesis y Éxodo');
expect_content($r['totals']['capacity']===19800 && $r['totals']['stars']===5940,'Capacidad');
expect_content($r['totals']['plannedLevels']===587 && $r['totals']['planned']===1239,'Distribución por libro');
expect_content(count(array_filter($books,fn($b)=>$b['testament']==='antiguo'))===39,'Testamentos');
expect_content(array_values(array_count_values(array_column($books,'collection'))) === [5,12,5,5,12,4,1,13,8,1],'Colecciones');
$checked=0;
foreach (array_slice($books,0,10) as $b) {
    $db=questions_get_book_by_slug($conn,$b['slug']);
    $entry=questions_book_catalog()[$b['order']-1];
    foreach ($b['levels'] as $l) {
        $checked++;
        $questions=questions_fetch_for_game_with_fallback($conn,$b['slug'],(int)$db['id'],$l['n'],10,$b['order']===1 && $l['n']>=3);
        wisdom_annotate($conn,$entry,$l['n'],$questions);
        expect_content($l['valid']===10 && $l['live']===10 && count($questions)===10,'Carga en nivel '.$l['global']);
        $active=count(array_filter($questions,fn($q)=>$q['is_wisdom_challenge']));
        expect_content($active===$l['active'] && $active===$l['planned'],'Desafíos en nivel '.$l['global']);
        if ($b['order']>=6) foreach ($questions as $q) {
            $special=$q['is_wisdom_challenge'];
            expect_content($special===empty($q['pista']), 'Pista de campaña en '.$l['global']);
            expect_content($q['difficulty']===($special?'advanced':'standard'),'Dificultad en '.$l['global']);
        }
    }
}
foreach ([[[],66],[['testament'=>'nuevo'],27],[['collection'=>'Pentateuco'],5],[['book'=>1],1],[['book'=>2,'level'=>10],1]] as [$scope,$count]) {
    [$ids,$n]=content_scope($books,$scope);
    expect_content(count($ids)===$count && $n===($scope['level']??0),'Selección de validación');
}

// Medir el aporte real de los primeros libros incluso si se amplía la campaña.
$three=content_totals(array_slice($books,0,3));
expect_content(round(100*$prefix['valid']/$r['totals']['capacity'],2)===3.03,'Porcentaje de dos libros');
expect_content($three['done']===3 && $three['complete']===90 && $three['valid']===900 && $three['active']===9,'Cobertura hasta Levítico');
expect_content(round(100*$three['valid']/$r['totals']['capacity'],2)===4.55,'Porcentaje hasta Levítico');
$four=content_totals(array_slice($books,0,4));
expect_content($four['done']===4 && $four['complete']===120 && $four['valid']===1200 && $four['active']===12,'Cobertura hasta Números');

$pentateuch=content_totals(array_slice($books,0,5));
expect_content($pentateuch['done']===5 && $pentateuch['complete']===150 && $pentateuch['valid']===1500 &&
    $pentateuch['live']===1500 && $pentateuch['active']===15 && $pentateuch['errors']===0,'Cierre del Pentateuco');
$deuteronomy=array_values(array_filter($books[4]['levels'],fn($l)=>$l['active']>0));
expect_content(array_column($deuteronomy,'global')===[130,140,150],'Desafíos de Deuteronomio');
$joshua=$books[5]['levels'];
expect_content(array_column(array_filter($joshua,fn($l)=>$l['active']>0),'global')===[156,162,168,174,180],'Desafíos de Josué');
expect_content(array_sum(array_column($joshua,'live'))===300 && !$books[5]['errors'],'Cierre de Josué');
$judges=$books[6]['levels'];
expect_content(array_column(array_filter($judges,fn($l)=>$l['active']>0),'global')===[186,192,198,204,210],'Desafíos de Jueces');
expect_content(array_sum(array_column($judges,'live'))===300 && !$books[6]['errors'],'Cierre de Jueces');
$throughJudges=content_totals(array_slice($books,0,7));
expect_content($throughJudges['done']===7 && $throughJudges['complete']===210 && $throughJudges['live']===2100 &&
    $throughJudges['active']===25 && $public['levels']>=210,'Ruta jugable hasta Jueces 21');
$ruth=$books[7]['levels'];
expect_content(array_column(array_filter($ruth,fn($l)=>$l['active']>0),'global')===[216,222,228,234,240],'Desafíos de Rut');
expect_content(array_sum(array_column($ruth,'live'))===300 && !$books[7]['errors'],'Cierre de Rut');
$throughRuth=content_totals(array_slice($books,0,8));
expect_content($throughRuth['done']===8 && $throughRuth['complete']===240 && $throughRuth['live']===2400 &&
    $throughRuth['active']===30 && $public['levels']>=240,'Ruta jugable hasta Rut 4');
$samuel=$books[8]['levels'];
expect_content(array_column(array_filter($samuel,fn($l)=>$l['active']>0),'global')===[246,252,258,264,270],
    'Desafíos de 1 Samuel completo');
expect_content(array_sum(array_column($samuel,'live'))===300 && !$books[8]['errors'] && $public['levels']>=270,
    'Ruta continua hasta 1 Samuel 31');
$throughSamuel=content_totals(array_slice($books,0,9));
expect_content($throughSamuel['done']===9 && $throughSamuel['complete']===270 && $throughSamuel['live']===2700 &&
    $throughSamuel['active']===35,'Ruta jugable hasta Gilboa');

$secondSamuel=$books[9]['levels'];
expect_content(array_column(array_filter($secondSamuel,fn($l)=>$l['active']>0),'global')===[276,282,288,294,300],
    'Desafíos de 2 Samuel completo');
expect_content(array_sum(array_column($secondSamuel,'live'))===300 && !$books[9]['errors'] && $public['levels']>=300,
    'Ruta continua hasta 2 Samuel 24');
$throughSecondSamuel=content_totals(array_slice($books,0,10));
expect_content($throughSecondSamuel['done']===10 && $throughSecondSamuel['complete']===300 &&
    $throughSecondSamuel['live']===3000 && $throughSecondSamuel['active']===40, 'Ruta hasta la era de Arauna');

$entry=questions_book_catalog()[0];
$notes=[];
$rows=content_read($entry,$notes)[0]['levels'][1]['questions'];
$rows[1]=$rows[0];
$rows[2]['opciones']=[];
$rows[3]['respuesta_correcta']='';
$rows[4]['difficulty']='?';
$rows[5]['level']=2;
$index=[];
$bad=content_scan_level($entry,1,$rows,[],0,$index,$notes);
expect_content($bad['errors']===5 && $bad['valid']===5 && $bad['status']==='error','Detección de registros inválidos');
expect_content(content_event($r,null,null)['added']===0,'La primera medición no inventa altas');
$copy=$r;
expect_content(content_event($copy,$r,null)===null,'Sin cambios no se repite el historial');
$event=content_event($copy,$r,['book'=>2,'level'=>10]);
expect_content($event['type']==='Validación' && $event['label']==='Éxodo · nivel 10','Historial acotado');
echo content_pack($r['totals']).PHP_EOL;
echo "OK · $checked niveles contrastados con el cargador real, planificación, filtros, validación e historial.".PHP_EOL;

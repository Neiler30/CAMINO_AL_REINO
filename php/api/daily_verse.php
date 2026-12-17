<?php
// daily_verse.php - Devuelve un versículo del día desde una lista local de 30
header('Content-Type: application/json; charset=utf-8');

$verses = [
    [
        'reference' => 'Salmo 119:105',
        'text' => 'Lámpara es a mis pies tu palabra, y lumbrera a mi camino.'
    ],
    [
        'reference' => 'Juan 3:16',
        'text' => 'Porque de tal manera amó Dios al mundo, que ha dado a su Hijo unigénito, para que todo aquel que en él cree no se pierda, mas tenga vida eterna.'
    ],
    [
        'reference' => 'Filipenses 4:13',
        'text' => 'Todo lo puedo en Cristo que me fortalece.'
    ],
    [
        'reference' => 'Proverbios 3:5-6',
        'text' => 'Fíate de Jehová de todo tu corazón, y no te apoyes en tu propia prudencia. Reconócelo en todos tus caminos, y él enderezará tus veredas.'
    ],
    [
        'reference' => 'Jeremías 29:11',
        'text' => 'Porque yo sé los pensamientos que tengo acerca de vosotros, dice Jehová, pensamientos de paz, y no de mal, para daros el fin que esperáis.'
    ],
    [
        'reference' => 'Isaías 41:10',
        'text' => 'No temas, porque yo estoy contigo; no desmayes, porque yo soy tu Dios que te esfuerzo; siempre te ayudaré, siempre te sustentaré con la diestra de mi justicia.'
    ],
    [
        'reference' => 'Salmo 23:1',
        'text' => 'Jehová es mi pastor; nada me faltará.'
    ],
    [
        'reference' => 'Mateo 11:28',
        'text' => 'Venid a mí todos los que estáis trabajados y cargados, y yo os haré descansar.'
    ],
    [
        'reference' => 'Romanos 8:28',
        'text' => 'Y sabemos que a los que aman a Dios, todas las cosas les ayudan a bien, esto es, a los que conforme a su propósito son llamados.'
    ],
    [
        'reference' => 'Salmo 46:1',
        'text' => 'Dios es nuestro amparo y fortaleza, nuestro pronto auxilio en las tribulaciones.'
    ],
    [
        'reference' => 'Salmo 121:1-2',
        'text' => 'Alzaré mis ojos a los montes; ¿De dónde vendrá mi socorro? Mi socorro viene de Jehová, que hizo los cielos y la tierra.'
    ],
    [
        'reference' => '1 Corintios 13:4-5',
        'text' => 'El amor es sufrido, es benigno; el amor no tiene envidia, el amor no es jactancioso, no se envanece; no hace nada indebido, no busca lo suyo.'
    ],
    [
        'reference' => 'Efesios 2:8-9',
        'text' => 'Porque por gracia sois salvos por medio de la fe; y esto no de vosotros, pues es don de Dios; no por obras, para que nadie se gloríe.'
    ],
    [
        'reference' => 'Josué 1:9',
        'text' => 'Mira que te mando que te esfuerces y seas valiente; no temas ni desmayes, porque Jehová tu Dios estará contigo en dondequiera que vayas.'
    ],
    [
        'reference' => 'Proverbios 16:3',
        'text' => 'Encomienda a Jehová tus obras, y tus pensamientos serán afirmados.'
    ],
    [
        'reference' => 'Salmo 37:5',
        'text' => 'Encomienda a Jehová tu camino, y confía en él; y él hará.'
    ],
    [
        'reference' => 'Romanos 12:2',
        'text' => 'No os conforméis a este siglo, sino transformaos por medio de la renovación de vuestro entendimiento.'
    ],
    [
        'reference' => 'Mateo 6:33',
        'text' => 'Mas buscad primeramente el reino de Dios y su justicia, y todas estas cosas os serán añadidas.'
    ],
    [
        'reference' => 'Salmo 34:8',
        'text' => 'Gustad, y ved que es bueno Jehová; dichoso el hombre que confía en él.'
    ],
    [
        'reference' => '1 Pedro 5:7',
        'text' => 'Echando toda vuestra ansiedad sobre él, porque él tiene cuidado de vosotros.'
    ],
    [
        'reference' => 'Isaías 40:31',
        'text' => 'Los que esperan a Jehová tendrán nuevas fuerzas; levantarán alas como las águilas; correrán, y no se cansarán; caminarán, y no se fatigarán.'
    ],
    [
        'reference' => 'Salmo 27:1',
        'text' => 'Jehová es mi luz y mi salvación; ¿de quién temeré?'
    ],
    [
        'reference' => 'Proverbios 18:10',
        'text' => 'Torre fuerte es el nombre de Jehová; a él correrá el justo, y será levantado.'
    ],
    [
        'reference' => 'Romanos 5:8',
        'text' => 'Mas Dios muestra su amor para con nosotros, en que siendo aún pecadores, Cristo murió por nosotros.'
    ],
    [
        'reference' => 'Juan 14:6',
        'text' => 'Jesús le dijo: Yo soy el camino, y la verdad, y la vida; nadie viene al Padre, sino por mí.'
    ],
    [
        'reference' => 'Salmo 91:2',
        'text' => 'Diré yo a Jehová: Esperanza mía, y castillo mío; mi Dios, en quien confiaré.'
    ],
    [
        'reference' => 'Hebreos 11:1',
        'text' => 'Es, pues, la fe la certeza de lo que se espera, la convicción de lo que no se ve.'
    ],
    [
        'reference' => 'Gálatas 2:20',
        'text' => 'Con Cristo estoy juntamente crucificado, y ya no vivo yo, mas vive Cristo en mí.'
    ],
    [
        'reference' => 'Salmo 51:10',
        'text' => 'Crea en mí, oh Dios, un corazón limpio; y renueva un espíritu recto dentro de mí.'
    ],
    [
        'reference' => '2 Corintios 5:17',
        'text' => 'De modo que si alguno está en Cristo, nueva criatura es; las cosas viejas pasaron; he aquí todas son hechas nuevas.'
    ],
    [
        'reference' => 'Salmo 100:4',
        'text' => 'Entrad por sus puertas con acción de gracias, por sus atrios con alabanza; alabadle, bendecid su nombre.'
    ],
];

$dayOfYear = (int)date('z'); // 0..365
$index = $dayOfYear % count($verses);
$v = $verses[$index];

echo json_encode([
    'text' => $v['text'],
    'reference' => $v['reference'],
    'index' => $index,
]);

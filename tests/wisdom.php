<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../php/includes/wisdom.php';

function check_wisdom(bool $ok, string $reason): void
{
    if (!$ok) throw new RuntimeException($reason);
}

$catalog = questions_book_catalog();
check_wisdom(count($catalog) === 66, 'Catálogo incompleto');
$book = $catalog[0];
$data = json_decode(file_get_contents(wisdom_path($book)), true, 512, JSON_THROW_ON_ERROR);
$audit = wisdom_audit($book, $data);
check_wisdom(!$audit['errors'], implode("\n", $audit['errors']));
check_wisdom(array_values($audit['special']) === [1,1,1], 'Génesis exige tres desafíos en tres niveles');
$levels = array_keys($audit['special']);
$first = $levels[0];
$legacy = $data;
$legacy['book'] = $catalog[1]['slug'];
foreach ($legacy['levels'] as &$block) {
    foreach ($block['questions'] as &$item) unset($item['is_wisdom_challenge'], $item['difficulty']);
    unset($item);
}
unset($block);
check_wisdom(wisdom_audit($catalog[1], $legacy) === ['errors'=>[], 'special'=>[]], 'Compatibilidad del JSON anterior');
$legacy['levels'][1]['questions'][0]['difficulty'] = 'expert';
check_wisdom(wisdom_audit($catalog[1], $legacy)['special'] === [], 'La dificultad no activa el rayo');
foreach ([0,1,2] as $i) $legacy['levels'][1]['questions'][$i]['is_wisdom_challenge'] = true;
check_wisdom((bool)wisdom_audit($catalog[1], $legacy)['errors'], 'Rechazar tres desafíos en un nivel');
$invalid = $data;
unset($invalid['levels'][$first]['questions'][0]['opciones']);
check_wisdom((bool)wisdom_audit($book, $invalid)['errors'], 'Detectar opciones ausentes');
$invalid = $data;
$invalid['levels'][$first]['questions'][0]['is_wisdom_challenge'] = 'true';
check_wisdom((bool)wisdom_audit($book, $invalid)['errors'], 'El indicador debe ser booleano');
$run = ['questions'=>[['respuesta_correcta'=>'A'],['is_wisdom_challenge'=>true,'wisdom_id'=>'genesis:ref','respuesta_correcta'=>'B']]];
$stats = [];
$late = ['questions'=>[...array_fill(0, 3, $run['questions'][0]), $run['questions'][1]]];
check_wisdom(!wisdom_result($late, ['C','C','C','B'])['attempted'], 'No dar crédito después de agotar las vidas');
wisdom_record($stats, $first, wisdom_result($run, ['A']));
check_wisdom(!$stats, 'No registrar el desafío sin alcanzar');
foreach ([1,2] as $i) wisdom_record($stats, $first, wisdom_result($run, ['A','B']));
check_wisdom($stats['wisdom_distinct'] === 1 && $stats['book.genesis.wisdom'] === 1 && $stats['wisdom_levels'] === 1, 'Repetición sin duplicar métricas únicas');
wisdom_record($stats, $first, wisdom_result($run, ['A','C']));
check_wisdom($stats['wisdom_attempts'] === 3 && $stats['wisdom_correct'] === 2 && $stats['wisdom_best_streak'] === 2 && $stats['wisdom_streak'] === 0, 'Intentos y rachas');
echo 'OK · 300 preguntas, 297 regulares y 3 desafíos. Niveles ' . implode(', ', $levels) . PHP_EOL;

$exodus = $catalog[1];
$exodusData = json_decode(file_get_contents(wisdom_path($exodus)), true, 512, JSON_THROW_ON_ERROR);
$exodusAudit = wisdom_audit($exodus, $exodusData);
check_wisdom(!$exodusAudit['errors'], implode("\n", $exodusAudit['errors']));
$seen = [];
for ($global = 31; $global <= 60; $global++) {
    [$entry, $local] = questions_map_global_level_to_book($global);
    check_wisdom($entry['slug'] === 'exodus' && $local === $global - 30, "Nivel $global fuera de Éxodo");
    $specialCount = $exodusAudit['special'][$local] ?? 0;
    $expected = in_array($global, [40, 50, 60], true) ? 1 : 0;
    check_wisdom($specialCount === $expected, "Desafíos incorrectos en el nivel $global");
    foreach ($exodusData['levels'][$local]['questions'] as $index => $item) {
        $reference = sprintf('EXO-%d-%02d', $local, $index + 1);
        check_wisdom($item['referencia'] === $reference, "Referencia inesperada para $reference");
        check_wisdom(!isset($seen[$item['pregunta']]), "Pregunta repetida en $reference");
        $seen[$item['pregunta']] = true;
        if ($item['is_wisdom_challenge'] ?? false) {
            check_wisdom(($item['difficulty'] ?? '') === 'advanced', "Falta la dificultad avanzada en $reference");
        }
    }
}
echo 'OK · Éxodo 31–60, 297 preguntas regulares y un desafío en cada nivel 40, 50 y 60.' . PHP_EOL;

$leviticus = $catalog[2];
$lev = json_decode(file_get_contents(wisdom_path($leviticus)), true, 512, JSON_THROW_ON_ERROR);
$batch = wisdom_audit($leviticus, $lev);
check_wisdom(!$batch['errors'], implode("\n", $batch['errors']));
check_wisdom($batch['special'] === [10=>1,20=>1,30=>1], 'Se esperaba un desafío en cada nivel 70, 80 y 90');
$seen = [];
for ($n = 1; $n <= 30; $n++) {
    $questions = $lev['levels'][$n]['questions'];
    check_wisdom(count($questions) === 10, "Nivel local $n incompleto");
    foreach ($questions as $i=>$item) {
        check_wisdom($item['referencia'] === sprintf('LEV-%d-%02d', $n, $i+1), 'ID de Levítico incorrecto');
        check_wisdom(!isset($seen[$item['pregunta']]), 'Pregunta repetida en '.$item['referencia']);
        $seen[$item['pregunta']] = true;
        check_wisdom(!empty($item['referencia_biblica']) && !empty($item['academic_discipline']), 'Falta contexto editorial');
        if (!empty($item['is_wisdom_challenge'])) check_wisdom($item['difficulty'] === 'advanced', 'Dificultad incorrecta en '.$item['referencia']);
    }
}
$draft = $lev;
for ($n = 16; $n <= 30; $n++) $draft['levels'][$n]['questions'] = [];
check_wisdom((bool)wisdom_audit($leviticus, $draft)['errors'], 'El libro publicado debe exigir los 30 niveles');
$draft['allow_trailing_empty_levels'] = true;
check_wisdom(wisdom_audit($leviticus, $draft)['special'] === [10=>1], 'Marca del primer bloque');
$draft['levels'][7]['questions'] = [];
check_wisdom((bool)wisdom_audit($leviticus, $draft)['errors'], 'Prohibir saltos de nivel');
$draft = $lev;
array_pop($draft['levels'][15]['questions']);
check_wisdom((bool)wisdom_audit($leviticus, $draft)['errors'], 'Rechazar nivel parcial');
echo "OK · Levítico 61–90, 297 regulares y un desafío avanzado en cada nivel 70, 80 y 90.\n";

$numbers = $catalog[3];
$num = json_decode(file_get_contents(wisdom_path($numbers)), true, 512, JSON_THROW_ON_ERROR);
$audit = wisdom_audit($numbers, $num);
check_wisdom(!$audit['errors'], implode("\n", $audit['errors']));
check_wisdom($audit['special'] === [10=>1,20=>1,30=>1], 'Distribución de desafíos en Números');
$seen = [];
for ($global = 91; $global <= 120; $global++) {
    [$entry, $local] = questions_map_global_level_to_book($global);
    check_wisdom($entry['slug'] === 'numbers' && $local === $global - 90, "Asignación incorrecta en $global");
    $items = $num['levels'][$local]['questions'];
    check_wisdom(count($items) === 10, "Nivel $global incompleto");
    check_wisdom(($audit['special'][$local] ?? 0) === (in_array($global, [100,110,120], true) ? 1 : 0), "Desafíos incorrectos en $global");
    foreach ($items as $i => $item) {
        $id = sprintf('NUM-%d-%02d', $local, $i + 1);
        check_wisdom($item['referencia'] === $id && !isset($seen[$item['pregunta']]), "ID incorrecto o pregunta repetida en $id");
        $seen[$item['pregunta']] = true;
        check_wisdom(str_starts_with($item['referencia_biblica'], 'Números ') && !empty($item['academic_discipline']), "Falta contexto en $id");
        if (!empty($item['is_wisdom_challenge'])) check_wisdom($item['difficulty'] === 'advanced', "Dificultad incorrecta en $id");
    }
}
$draft = $num;
$draft['levels'][30]['questions'] = [];
check_wisdom((bool)wisdom_audit($numbers, $draft)['errors'], 'Números publicado exige los 30 niveles completos');
$draft['allow_trailing_empty_levels'] = true;
check_wisdom(!wisdom_audit($numbers, $draft)['errors'], 'El modo borrador permite niveles vacíos al final');
$draft['levels'][9]['questions'] = [];
check_wisdom((bool)wisdom_audit($numbers, $draft)['errors'], 'Números no admite huecos intermedios');
$draft = $num;
array_pop($draft['levels'][30]['questions']);
check_wisdom((bool)wisdom_audit($numbers, $draft)['errors'], 'Números no admite niveles parciales');
echo "OK · Números 91–120, 297 regulares y un desafío avanzado en cada nivel 100, 110 y 120.\n";

$deuteronomy = $catalog[4];
$deu = json_decode(file_get_contents(wisdom_path($deuteronomy)), true, 512, JSON_THROW_ON_ERROR);
$audit = wisdom_audit($deuteronomy, $deu);
check_wisdom(!$audit['errors'], implode("\n", $audit['errors']));
$seen = [];
check_wisdom(empty($deu['allow_trailing_empty_levels']), 'Deuteronomio debe estar publicado completo');
for ($global = 121; $global <= 150; $global++) {
    [$entry, $local] = questions_map_global_level_to_book($global);
    check_wisdom($entry['slug'] === 'deuteronomy' && $local === $global - 120, "Asignación incorrecta en $global");
    $items = $deu['levels'][$local]['questions'];
    check_wisdom(count($items) === 10, "Nivel $global incompleto");
    check_wisdom(($audit['special'][$local] ?? 0) === (in_array($global, [130, 140, 150], true) ? 1 : 0), "Desafíos incorrectos en $global");
    foreach ($items as $i => $item) {
        $id = sprintf('DEU-%d-%02d', $local, $i + 1);
        check_wisdom($item['referencia'] === $id && !isset($seen[$item['pregunta']]), "ID incorrecto o pregunta repetida en $id");
        $seen[$item['pregunta']] = true;
        check_wisdom(str_starts_with($item['referencia_biblica'], 'Deuteronomio ') && !empty($item['academic_discipline']), "Falta contexto en $id");
        if (!empty($item['is_wisdom_challenge'])) check_wisdom($item['difficulty'] === 'advanced', "Dificultad incorrecta en $id");
    }
}
$draft = $deu;
for ($n = 16; $n <= 30; $n++) $draft['levels'][$n]['questions'] = [];
unset($draft['allow_trailing_empty_levels']);
check_wisdom((bool)wisdom_audit($deuteronomy, $draft)['errors'], 'La publicación parcial requiere autorización explícita');
$draft['allow_trailing_empty_levels'] = true;
$partial = wisdom_audit($deuteronomy, $draft);
check_wisdom(!$partial['errors'] && $partial['special'] === [10=>1], 'Debe publicarse únicamente el desafío del nivel 130');
$draft['levels'][9]['questions'] = [];
check_wisdom((bool)wisdom_audit($deuteronomy, $draft)['errors'], 'Deuteronomio no admite huecos intermedios');
$draft = $deu;
array_pop($draft['levels'][15]['questions']);
check_wisdom((bool)wisdom_audit($deuteronomy, $draft)['errors'], 'Deuteronomio no admite niveles parciales');
echo "OK · Deuteronomio 121–150, 297 regulares y un desafío avanzado en cada nivel 130, 140 y 150.\n";

$joshua = $catalog[5];
$jos = json_decode(file_get_contents(wisdom_path($joshua)), true, 512, JSON_THROW_ON_ERROR);
$audit = wisdom_audit($joshua, $jos);
check_wisdom(!$audit['errors'], implode("\n", $audit['errors']));
$published = count(array_filter($jos['levels'], fn($level) => !empty($level['questions'])));
check_wisdom(in_array($published, [15,30], true), 'Tanda de Josué incompleta');
check_wisdom($audit['special'] === array_filter(content_plan(6), fn($n) => $n <= $published, ARRAY_FILTER_USE_KEY), 'Plan de Josué');
$seen = [];
for ($n = 1; $n <= $published; $n++) {
    [$entry, $local] = questions_map_global_level_to_book(150 + $n);
    check_wisdom($entry['slug'] === 'joshua' && $local === $n, "Mapa de Josué $n");
    foreach ($jos['levels'][$n]['questions'] as $i => $q) {
        $id = sprintf('JOS-%d-%02d', $n, $i+1);
        check_wisdom($q['referencia'] === $id && !isset($seen[$q['pregunta']]), "Identidad de $id");
        $seen[$q['pregunta']] = true;
        check_wisdom(str_starts_with($q['referencia_biblica'], 'Josué ') && !empty($q['academic_discipline']), "Contexto de $id");
        $challenge = !empty($q['is_wisdom_challenge']);
        check_wisdom($challenge ? ($q['difficulty'] === 'advanced' && empty($q['pista'])) : !empty($q['pista']), "Ayudas de $id");
    }
}
$draft = $jos;
$draft['levels'][5]['questions'] = [];
check_wisdom((bool)wisdom_audit($joshua, $draft)['errors'], 'No se permiten huecos');
$draft = $jos;
array_pop($draft['levels'][15]['questions']);
check_wisdom((bool)wisdom_audit($joshua, $draft)['errors'], 'No se permite un nivel parcial');
$draft = $jos;
[$draft['levels'][5], $draft['levels'][6]] = [$draft['levels'][6], $draft['levels'][5]];
check_wisdom((bool)wisdom_audit($joshua, $draft)['errors'], 'Debe rechazarse el traslado de un desafío a otro nivel');
echo "OK · Josué, $published niveles con sus desafíos y pistas.\n";

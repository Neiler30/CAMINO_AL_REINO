<?php
declare(strict_types=1);

require_once __DIR__ . '/questions_repository.php';
require_once __DIR__ . '/content_plan.php';

const WISDOM_DIFFICULTIES = ['standard', 'intermediate', 'advanced', 'expert'];

function wisdom_goal(int $order): int
{
    return count(content_plan($order));
}

function wisdom_path(array $book): ?string
{
    foreach ($book['files'] as $file) {
        $path = __DIR__ . '/../api/questions/' . $book['testament'] . '/' . $file;
        if (is_file($path)) return $path;
    }
    return null;
}

// Publication is derived from the questions. Old catalogs are regular by default.
function wisdom_audit(array $book, array $data): array
{
    $errors = [];
    $special = [];
    $refs = [];
    $levels = $data['levels'] ?? null;
    $names = array_map(fn($file) => pathinfo($file, PATHINFO_FILENAME), $book['files']);
    if (!in_array($data['book'] ?? null, [...$names, $book['slug']], true)) {
        $errors[] = 'El libro del JSON no coincide con el seleccionado.';
    }
    if (!is_array($levels) || count($levels) !== 30) {
        $errors[] = 'El libro debe incluir 30 niveles.';
    }
    // An explicitly staged book may end with empty placeholders, never a gap
    // or a partly written level. All populated levels still pass the full audit.
    $historical = $book['order'] >= 6 && $book['order'] <= 17;
    $plan = $historical ? content_plan($book['order']) : [];
    $staged = ($historical || in_array($book['slug'], ['leviticus', 'numbers', 'deuteronomy'], true))
        && ($data['allow_trailing_empty_levels'] ?? false) === true;
    $endOfBatch = false;
    for ($n = 1; $n <= 30; $n++) {
        $items = $levels[$n]['questions'] ?? null;
        if ($staged && $n > 1 && $items === []) {
            $endOfBatch = true;
            continue;
        }
        if ($endOfBatch) {
            $errors[] = "Nivel $n: no puede haber niveles vacíos antes de uno publicado.";
        }
        if (!is_array($items) || !array_is_list($items) || count($items) !== 10) {
            $errors[] = "Nivel $n: se necesitan 10 preguntas.";
            continue;
        }
        $texts = [];
        foreach ($items as $index => $q) {
            $ref = $q['referencia'] ?? '';
            $options = $q['opciones'] ?? null;
            $text = $q['pregunta'] ?? null;
            $where = "Nivel $n, pregunta " . ($index + 1);
            if (!is_string($ref) || !trim($ref) || isset($refs[$ref])) {
                $errors[] = "$where: referencia ausente o repetida.";
                continue;
            }
            $refs[$ref] = true;
            if (!is_string($text) || !trim($text) || isset($texts[trim($text)]) ||
                !is_string($q['justificacion'] ?? null) || !trim($q['justificacion']) ||
                !is_array($options) || !array_is_list($options) || count($options) !== 4 ||
                count(array_filter($options, fn($o) => is_string($o) && trim($o) !== '')) !== 4 ||
                count(array_unique(array_map('trim', $options))) !== 4 ||
                !in_array($q['respuesta_correcta'] ?? null, $options, true)) {
                $errors[] = "$where: revisa enunciado, opciones, respuesta y explicación.";
                continue;
            }
            $texts[trim($text)] = true;
            if ((array_key_exists('difficulty', $q) && !in_array($q['difficulty'], WISDOM_DIFFICULTIES, true)) ||
                (array_key_exists('is_wisdom_challenge', $q) && !is_bool($q['is_wisdom_challenge']))) {
                $errors[] = "$where: atributos de dificultad inválidos.";
            }
            if (($q['is_wisdom_challenge'] ?? false) === true) {
                $special[$n] = ($special[$n] ?? 0) + 1;
                if ($special[$n] > (content_plan($book['order'])[$n]??1)) $errors[] = "Nivel $n: elige un solo desafío.";
            }
        }
        if ($historical && ($special[$n] ?? 0) !== ($plan[$n] ?? 0)) {
            $errors[] = "Nivel $n: el plan de Históricos requiere " . ($plan[$n] ?? 0) . " desafíos.";
        }
    }
    if ($book['slug'] === 'genesis' && count($special) !== 3) {
        $errors[] = 'Génesis requiere tres niveles con un desafío en cada uno.';
    }
    return ['errors' => $errors, 'special' => $special];
}

// Database IDs need not be consecutive or match JSON positions. Reject stale bindings.
function wisdom_alignment(mysqli $conn, string $slug, array $data, array $levels): array
{
    if (!$levels) return [];
    $query = $conn->prepare('SELECT q.level,q.question,q.correct_answer,q.wrong_answer1,q.wrong_answer2,q.wrong_answer3
        FROM questions q JOIN books b ON b.id=q.book_id WHERE b.slug=? AND q.level IN (' .
        implode(',', array_map('intval', $levels)) . ')');
    $query->execute([$slug]);
    $db = $counts = [];
    foreach ($query->get_result() as $row) {
        $counts[$row['level']] = ($counts[$row['level']] ?? 0) + 1;
        $db[$row['level']][trim($row['question'])] = $row;
    }
    $errors = [];
    foreach ($db as $n => $texts) {
        $ok = $counts[$n] === 10 && count($texts) === 10;
        foreach ($data['levels'][$n]['questions'] as $q) {
            $row = $texts[trim($q['pregunta'])] ?? null;
            if (!$row || trim($row['correct_answer']) !== trim($q['respuesta_correcta']) ||
                array_diff(array_map('trim', $q['opciones']), array_map('trim', [
                    $row['correct_answer'], $row['wrong_answer1'], $row['wrong_answer2'], $row['wrong_answer3']
                ]))) {
                $ok = false;
                break;
            }
        }
        if (!$ok) $errors[$n] = "Nivel $n: las preguntas de la base de datos difieren del JSON.";
    }
    return $errors;
}

function wisdom_publication(mysqli $conn, array $book, string $raw): array
{
    $data = json_decode($raw, true);
    if (!is_array($data)) return [];
    $audit = wisdom_audit($book, $data);
    if ($audit['errors']) return [];
    $special = $audit['special'];
    $issues = wisdom_alignment($conn, $book['slug'], $data, array_keys($special));
    if ($issues && $book['slug'] === 'genesis') return [];
    return ['levels' => $data['levels'], 'special' => array_diff_key($special, $issues)];
}

function wisdom_map(mysqli $conn, array &$catalog): void
{
    foreach (questions_book_catalog() as $index => $book) {
        $path = wisdom_path($book);
        if (!$path) continue;
        $raw = (string)file_get_contents($path);
        if (!str_contains($raw, '"is_wisdom_challenge"')) continue;
        $publication = wisdom_publication($conn, $book, $raw);
        foreach ($publication['special'] ?? [] as $n => $count) {
            $catalog['books'][$index]['wisdom'][$index * 30 + $n] = $count;
        }
    }
}

function wisdom_annotate(mysqli $conn, array $book, int $level, array &$questions): void
{
    $path = wisdom_path($book);
    $publication = $path ? wisdom_publication($conn, $book, (string)file_get_contents($path)) : [];
    $byText = [];
    foreach ($publication['levels'][$level]['questions'] ?? [] as $item) {
        $byText[trim($item['pregunta'])] = $item;
    }
    foreach ($questions as &$question) {
        $item = $byText[trim($question['pregunta'])] ?? [];
        // Curated hints only. A change to the question invalidates the text-keyed supplement.
        static $supplement;
        $supplement ??= require __DIR__.'/story_hints.php';
        $hint=$item['pista']??$item['hint']??$supplement[trim($question['pregunta'])]??null;
        if(is_string($hint)&&trim($hint)!==''&&mb_strlen($hint)<=320&&!str_contains(mb_strtolower($hint),mb_strtolower($question['respuesta_correcta']??''))) $question['pista']=trim($hint);
        if (!empty($item['academic_discipline'])) $question['academic_discipline']=mb_substr($item['academic_discipline'],0,40);
        $question['difficulty'] = $item['difficulty'] ?? 'standard';
        $question['is_wisdom_challenge'] = isset($publication['special'][$level]) && !empty($item['is_wisdom_challenge']);
        if ($question['is_wisdom_challenge']) {
            $question['wisdom_id'] = $book['slug'] . ':' . $item['referencia'];
        }
    }
}

// Based exclusively on the session snapshot and the answers verified by save_level_progress.
function wisdom_result(array $run, array $answers): ?array
{
    $parts=[];$mistakes = 0;
    foreach ($run['questions'] as $index => $q) {
        $answered = (isset($run['lives']) || $mistakes < 3) && array_key_exists($index, $answers);
        if (empty($q['is_wisdom_challenge'])) {
            if ($answered && $answers[$index] !== $q['respuesta_correcta']) $mistakes++;
            continue;
        }
        $parts[] = [
            'id' => $q['wisdom_id'], 'total' => 1, 'attempted' => (int)$answered,
            'correct' => (int)($answered && $answers[$index] === $q['respuesta_correcta'])
        ];
    }
    if(count($parts)<2)return $parts[0]??null;
    return ['parts'=>$parts,'total'=>count($parts),'attempted'=>array_sum(array_column($parts,'attempted')),'correct'=>array_sum(array_column($parts,'correct'))];
}

function wisdom_record(array &$stats, int $level, ?array $result): void
{
    if(isset($result['parts'])){foreach($result['parts'] as $part)wisdom_record($stats,$level,$part);return;}
    if (!$result || !$result['attempted']) return;
    $stats['wisdom_attempts'] = ($stats['wisdom_attempts'] ?? 0) + 1;
    if (!$result['correct']) {
        $stats['wisdom_streak'] = 0;
        return;
    }
    $stats['wisdom_correct'] = ($stats['wisdom_correct'] ?? 0) + 1;
    $stats['wisdom_streak'] = ($stats['wisdom_streak'] ?? 0) + 1;
    $stats['wisdom_best_streak'] = max($stats['wisdom_best_streak'] ?? 0, $stats['wisdom_streak']);
    $key = $result['id'];
    if (!isset($stats['wisdom_solved'][$key])) {
        $stats['wisdom_solved'][$key] = true;
        $stats['wisdom_distinct'] = count($stats['wisdom_solved']);
        $metric = 'book.' . explode(':', $key, 2)[0] . '.wisdom';
        $stats[$metric] = ($stats[$metric] ?? 0) + 1;
    }
    $stats['wisdom_levels_solved'][$level] = true;
    $stats['wisdom_levels'] = count($stats['wisdom_levels_solved']);
}

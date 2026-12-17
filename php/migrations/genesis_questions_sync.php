<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function syncGenesisQuestions(mysqli $conn, array $originals): void
{
    $catalog = json_decode(file_get_contents(__DIR__ . '/../api/questions/antiguo/genesis.json'), true, 512, JSON_THROW_ON_ERROR);
    $conn->begin_transaction();
    try {
        $select = $conn->prepare("SELECT q.id, q.level, q.question, q.correct_answer, q.wrong_answer1,
            q.wrong_answer2, q.wrong_answer3, q.justification
            FROM questions q JOIN books b ON q.book_id = b.id
            WHERE b.slug = 'genesis' AND q.level BETWEEN ? AND ?
            ORDER BY q.level, q.id FOR UPDATE");
        $first = min(array_keys($originals));
        $last = max(array_keys($originals));
        $select->bind_param('ii', $first, $last);
        $select->execute();
        $result = $select->get_result();
        $levels = [];
        foreach ($result as $row) {
            $levels[$row['level']][] = $row;
        }
        $update = $conn->prepare('UPDATE questions SET question=?, correct_answer=?, wrong_answer1=?,
            wrong_answer2=?, wrong_answer3=?, justification=? WHERE id=?');
        $changed = 0;
        // Los niveles sin filas en MySQL ya se sirven directamente desde el JSON.
        foreach ($levels as $level => $rows) {
            $current = [];
            foreach ($rows as $row) {
                $options = [$row['correct_answer'], $row['wrong_answer1'], $row['wrong_answer2'], $row['wrong_answer3']];
                sort($options, SORT_STRING);
                $current[] = [$row['question'], $row['correct_answer'], $options, $row['justification']];
            }
            $questions = $catalog['levels'][$level]['questions'];
            $target = [];
            foreach ($questions as $q) {
                $options = $q['opciones'];
                sort($options, SORT_STRING);
                if (count($options) !== 4 || count(array_unique($options)) !== 4 || !in_array($q['respuesta_correcta'], $options, true)) {
                    throw new RuntimeException('Opciones inválidas en ' . $q['referencia']);
                }
                $target[] = [$q['pregunta'], $q['respuesta_correcta'], $options, $q['justificacion']];
            }
            if ($current === $target) {
                continue;
            }
            if (count($target) !== 10 || hash('sha256', json_encode($current, JSON_THROW_ON_ERROR)) !== $originals[$level]) {
                throw new RuntimeException("El nivel $level difiere del catálogo original. Revisa las ediciones locales.");
            }
            foreach ($rows as $index => $row) {
                $q = $questions[$index];
                $wrong = array_values(array_diff($q['opciones'], [$q['respuesta_correcta']]));
                $update->bind_param('ssssssi', $q['pregunta'], $q['respuesta_correcta'], $wrong[0], $wrong[1],
                    $wrong[2], $q['justificacion'], $row['id']);
                $update->execute();
                $changed += $update->affected_rows;
            }
        }
        $conn->commit();
        echo "Preguntas actualizadas: $changed\n";
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}

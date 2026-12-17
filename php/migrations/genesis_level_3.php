<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['REQUEST_METHOD'] = 'GET';
require __DIR__ . '/../includes/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$previousTitles = [
    '¿Qué revela la ofrenda de Caín en Génesis 4:3-5 según el contexto narrativo?',
    '¿Qué significa que el pecado "está a la puerta" en Génesis 4:7?',
    '¿Cómo funciona la "marca de Caín" dentro de la teología de Génesis 4:15?',
    '¿Qué problema teológico plantea Génesis 4:17 sobre la esposa de Caín?',
    '¿Qué representa la línea genealógica de Set en contraste con la de Caín?',
    '¿Qué significa que Enoc "caminó con Dios" en Génesis 5:22-24?',
    '¿Qué implica que Enoc fuera "traspuesto" sin ver muerte en Génesis 5:24?',
    '¿Quiénes son los "hijos de Dios" en Génesis 6:1-4 según las principales interpretaciones?',
    '¿Qué indica que Dios se "arrepintió" de crear al hombre en Génesis 6:6?',
    '¿Por qué halló Noé gracia ante Dios según Génesis 6:8-9?',
];
$book = json_decode(file_get_contents(__DIR__ . '/../api/questions/antiguo/genesis.json'), true, 512, JSON_THROW_ON_ERROR);
$questions = $book['levels'][3]['questions'];
$conn->begin_transaction();
try {
    $rows = $conn->query("SELECT q.id, q.question FROM questions q JOIN books b ON b.id = q.book_id
        WHERE b.slug = 'genesis' AND q.level = 3 ORDER BY q.id FOR UPDATE")->fetch_all(MYSQLI_ASSOC);
    if (!$rows) {
        $conn->commit();
        echo "Este nivel ya se carga desde el JSON.\n";
        exit;
    }
    if (count($rows) !== count($previousTitles) || count($questions) !== count($previousTitles)) {
        throw new RuntimeException('El número de preguntas difiere del catálogo esperado.');
    }
    $update = $conn->prepare('UPDATE questions SET question=?, correct_answer=?, wrong_answer1=?,
        wrong_answer2=?, wrong_answer3=?, justification=? WHERE id=?');
    $changed = 0;
    foreach ($rows as $i => $row) {
        $q = $questions[$i];
        if ($row['question'] === $q['pregunta']) {
            continue;
        }
        if ($row['question'] !== $previousTitles[$i]) {
            throw new RuntimeException('La pregunta ' . $row['id'] . ' tiene una edición local o un orden distinto.');
        }
        $wrong = array_values(array_diff($q['opciones'], [$q['respuesta_correcta']]));
        if (count(array_unique($wrong)) !== 3 || count($q['opciones']) !== 4) {
            throw new RuntimeException('Revisa las opciones de ' . $q['referencia']);
        }
        $update->bind_param('ssssssi', $q['pregunta'], $q['respuesta_correcta'], $wrong[0], $wrong[1],
            $wrong[2], $q['justificacion'], $row['id']);
        $update->execute();
        $changed++;
    }
    $conn->commit();
    echo "Preguntas actualizadas: $changed\n";
} catch (Throwable $error) {
    $conn->rollback();
    throw $error;
}

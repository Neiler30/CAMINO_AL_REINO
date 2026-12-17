<?php
declare(strict_types=1);

/**
 * Catalogo oficial de libros para mapear niveles globales (30 por libro).
 */
function questions_book_catalog(): array
{
    return [
        // Antiguo Testamento
        ['slug' => 'genesis', 'name' => 'Genesis', 'testament' => 'antiguo', 'order' => 1, 'files' => ['genesis.json']],
        ['slug' => 'exodus', 'name' => 'Exodo', 'testament' => 'antiguo', 'order' => 2, 'files' => ['exodo.json', 'exodus.json']],
        ['slug' => 'leviticus', 'name' => 'Levitico', 'testament' => 'antiguo', 'order' => 3, 'files' => ['levitico.json', 'leviticus.json']],
        ['slug' => 'numbers', 'name' => 'Numeros', 'testament' => 'antiguo', 'order' => 4, 'files' => ['numeros.json', 'numbers.json']],
        ['slug' => 'deuteronomy', 'name' => 'Deuteronomio', 'testament' => 'antiguo', 'order' => 5, 'files' => ['deuteronomio.json', 'deuteronomy.json']],
        ['slug' => 'joshua', 'name' => 'Josue', 'testament' => 'antiguo', 'order' => 6, 'files' => ['josue.json', 'joshua.json']],
        ['slug' => 'judges', 'name' => 'Jueces', 'testament' => 'antiguo', 'order' => 7, 'files' => ['jueces.json', 'judges.json']],
        ['slug' => 'ruth', 'name' => 'Rut', 'testament' => 'antiguo', 'order' => 8, 'files' => ['rut.json', 'ruth.json']],
        ['slug' => '1_samuel', 'name' => '1 Samuel', 'testament' => 'antiguo', 'order' => 9, 'files' => ['1_samuel.json']],
        ['slug' => '2_samuel', 'name' => '2 Samuel', 'testament' => 'antiguo', 'order' => 10, 'files' => ['2_samuel.json']],
        ['slug' => '1_kings', 'name' => '1 Reyes', 'testament' => 'antiguo', 'order' => 11, 'files' => ['1_reyes.json']],
        ['slug' => '2_kings', 'name' => '2 Reyes', 'testament' => 'antiguo', 'order' => 12, 'files' => ['2_reyes.json']],
        ['slug' => '1_chronicles', 'name' => '1 Cronicas', 'testament' => 'antiguo', 'order' => 13, 'files' => ['1_cronicas.json']],
        ['slug' => '2_chronicles', 'name' => '2 Cronicas', 'testament' => 'antiguo', 'order' => 14, 'files' => ['2_cronicas.json']],
        ['slug' => 'ezra', 'name' => 'Esdras', 'testament' => 'antiguo', 'order' => 15, 'files' => ['esdras.json', 'ezra.json']],
        ['slug' => 'nehemiah', 'name' => 'Nehemias', 'testament' => 'antiguo', 'order' => 16, 'files' => ['nehemias.json', 'nehemiah.json']],
        ['slug' => 'esther', 'name' => 'Ester', 'testament' => 'antiguo', 'order' => 17, 'files' => ['ester.json', 'esther.json']],
        ['slug' => 'job', 'name' => 'Job', 'testament' => 'antiguo', 'order' => 18, 'files' => ['job.json']],
        ['slug' => 'psalms', 'name' => 'Salmos', 'testament' => 'antiguo', 'order' => 19, 'files' => ['salmos.json', 'psalms.json']],
        ['slug' => 'proverbs', 'name' => 'Proverbios', 'testament' => 'antiguo', 'order' => 20, 'files' => ['proverbios.json', 'proverbs.json']],
        ['slug' => 'ecclesiastes', 'name' => 'Eclesiastes', 'testament' => 'antiguo', 'order' => 21, 'files' => ['eclesiastes.json', 'ecclesiastes.json']],
        ['slug' => 'song_of_songs', 'name' => 'Cantares', 'testament' => 'antiguo', 'order' => 22, 'files' => ['cantares.json', 'song_of_songs.json']],
        ['slug' => 'isaiah', 'name' => 'Isaias', 'testament' => 'antiguo', 'order' => 23, 'files' => ['isaias.json', 'isaiah.json']],
        ['slug' => 'jeremiah', 'name' => 'Jeremias', 'testament' => 'antiguo', 'order' => 24, 'files' => ['jeremias.json', 'jeremiah.json']],
        ['slug' => 'lamentations', 'name' => 'Lamentaciones', 'testament' => 'antiguo', 'order' => 25, 'files' => ['lamentaciones.json', 'lamentations.json']],
        ['slug' => 'ezekiel', 'name' => 'Ezequiel', 'testament' => 'antiguo', 'order' => 26, 'files' => ['ezequiel.json', 'ezekiel.json']],
        ['slug' => 'daniel', 'name' => 'Daniel', 'testament' => 'antiguo', 'order' => 27, 'files' => ['daniel.json']],
        ['slug' => 'hosea', 'name' => 'Oseas', 'testament' => 'antiguo', 'order' => 28, 'files' => ['oseas.json', 'hosea.json']],
        ['slug' => 'joel', 'name' => 'Joel', 'testament' => 'antiguo', 'order' => 29, 'files' => ['joel.json']],
        ['slug' => 'amos', 'name' => 'Amos', 'testament' => 'antiguo', 'order' => 30, 'files' => ['amos.json']],
        ['slug' => 'obadiah', 'name' => 'Abdias', 'testament' => 'antiguo', 'order' => 31, 'files' => ['abdias.json', 'obadiah.json']],
        ['slug' => 'jonah', 'name' => 'Jonas', 'testament' => 'antiguo', 'order' => 32, 'files' => ['jonas.json', 'jonah.json']],
        ['slug' => 'micah', 'name' => 'Miqueas', 'testament' => 'antiguo', 'order' => 33, 'files' => ['miqueas.json', 'micah.json']],
        ['slug' => 'nahum', 'name' => 'Nahum', 'testament' => 'antiguo', 'order' => 34, 'files' => ['nahum.json']],
        ['slug' => 'habakkuk', 'name' => 'Habacuc', 'testament' => 'antiguo', 'order' => 35, 'files' => ['habacuc.json', 'habakkuk.json']],
        ['slug' => 'zephaniah', 'name' => 'Sofonias', 'testament' => 'antiguo', 'order' => 36, 'files' => ['sofonias.json', 'zephaniah.json']],
        ['slug' => 'haggai', 'name' => 'Hageo', 'testament' => 'antiguo', 'order' => 37, 'files' => ['hageo.json', 'haggai.json']],
        ['slug' => 'zechariah', 'name' => 'Zacarias', 'testament' => 'antiguo', 'order' => 38, 'files' => ['zacarias.json', 'zechariah.json']],
        ['slug' => 'malachi', 'name' => 'Malaquias', 'testament' => 'antiguo', 'order' => 39, 'files' => ['malaquias.json', 'malachi.json']],
        // Nuevo Testamento
        ['slug' => 'matthew', 'name' => 'Mateo', 'testament' => 'nuevo', 'order' => 40, 'files' => ['mateo.json', 'matthew.json']],
        ['slug' => 'mark', 'name' => 'Marcos', 'testament' => 'nuevo', 'order' => 41, 'files' => ['marcos.json', 'mark.json']],
        ['slug' => 'luke', 'name' => 'Lucas', 'testament' => 'nuevo', 'order' => 42, 'files' => ['lucas.json', 'luke.json']],
        ['slug' => 'john', 'name' => 'Juan', 'testament' => 'nuevo', 'order' => 43, 'files' => ['juan.json', 'john.json']],
        ['slug' => 'acts', 'name' => 'Hechos', 'testament' => 'nuevo', 'order' => 44, 'files' => ['hechos.json', 'acts.json']],
        ['slug' => 'romans', 'name' => 'Romanos', 'testament' => 'nuevo', 'order' => 45, 'files' => ['romanos.json', 'romans.json']],
        ['slug' => '1_corinthians', 'name' => '1 Corintios', 'testament' => 'nuevo', 'order' => 46, 'files' => ['1_corintios.json']],
        ['slug' => '2_corinthians', 'name' => '2 Corintios', 'testament' => 'nuevo', 'order' => 47, 'files' => ['2_corintios.json']],
        ['slug' => 'galatians', 'name' => 'Galatas', 'testament' => 'nuevo', 'order' => 48, 'files' => ['galatas.json']],
        ['slug' => 'ephesians', 'name' => 'Efesios', 'testament' => 'nuevo', 'order' => 49, 'files' => ['efesios.json']],
        ['slug' => 'philippians', 'name' => 'Filipenses', 'testament' => 'nuevo', 'order' => 50, 'files' => ['filipenses.json']],
        ['slug' => 'colossians', 'name' => 'Colosenses', 'testament' => 'nuevo', 'order' => 51, 'files' => ['colosenses.json']],
        ['slug' => '1_thessalonians', 'name' => '1 Tesalonicenses', 'testament' => 'nuevo', 'order' => 52, 'files' => ['1_tesalonicenses.json']],
        ['slug' => '2_thessalonians', 'name' => '2 Tesalonicenses', 'testament' => 'nuevo', 'order' => 53, 'files' => ['2_tesalonicenses.json']],
        ['slug' => '1_timothy', 'name' => '1 Timoteo', 'testament' => 'nuevo', 'order' => 54, 'files' => ['1_timoteo.json']],
        ['slug' => '2_timothy', 'name' => '2 Timoteo', 'testament' => 'nuevo', 'order' => 55, 'files' => ['2_timoteo.json']],
        ['slug' => 'titus', 'name' => 'Tito', 'testament' => 'nuevo', 'order' => 56, 'files' => ['tito.json']],
        ['slug' => 'philemon', 'name' => 'Filemon', 'testament' => 'nuevo', 'order' => 57, 'files' => ['filemon.json']],
        ['slug' => 'hebrews', 'name' => 'Hebreos', 'testament' => 'nuevo', 'order' => 58, 'files' => ['hebreos.json']],
        ['slug' => 'james', 'name' => 'Santiago', 'testament' => 'nuevo', 'order' => 59, 'files' => ['santiago.json']],
        ['slug' => '1_peter', 'name' => '1 Pedro', 'testament' => 'nuevo', 'order' => 60, 'files' => ['1_pedro.json']],
        ['slug' => '2_peter', 'name' => '2 Pedro', 'testament' => 'nuevo', 'order' => 61, 'files' => ['2_pedro.json']],
        ['slug' => '1_john', 'name' => '1 Juan', 'testament' => 'nuevo', 'order' => 62, 'files' => ['1_juan.json']],
        ['slug' => '2_john', 'name' => '2 Juan', 'testament' => 'nuevo', 'order' => 63, 'files' => ['2_juan.json']],
        ['slug' => '3_john', 'name' => '3 Juan', 'testament' => 'nuevo', 'order' => 64, 'files' => ['3_juan.json']],
        ['slug' => 'jude', 'name' => 'Judas', 'testament' => 'nuevo', 'order' => 65, 'files' => ['judas.json']],
        ['slug' => 'revelation', 'name' => 'Apocalipsis', 'testament' => 'nuevo', 'order' => 66, 'files' => ['apocalipsis.json', 'revelation.json']],
    ];
}

function questions_ensure_schema(mysqli $conn): void
{
    $conn->query("
        CREATE TABLE IF NOT EXISTS books (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            slug VARCHAR(120) NOT NULL UNIQUE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS questions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            book_id INT NOT NULL,
            level INT NOT NULL,
            question TEXT NOT NULL,
            correct_answer TEXT NOT NULL,
            wrong_answer1 TEXT NOT NULL,
            wrong_answer2 TEXT NOT NULL,
            wrong_answer3 TEXT NOT NULL,
            justification TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_question_unique (book_id, level, question(255)),
            INDEX idx_question_book_level (book_id, level),
            CONSTRAINT fk_questions_books FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Compatibilidad: si ya existia la tabla questions con otra estructura, agregar columnas faltantes.
    questions_ensure_column($conn, 'questions', 'book_id', "INT NOT NULL DEFAULT 1");
    questions_ensure_column($conn, 'questions', 'level', "INT NOT NULL DEFAULT 1");
    questions_ensure_column($conn, 'questions', 'question', "TEXT NOT NULL");
    questions_ensure_column($conn, 'questions', 'correct_answer', "TEXT NOT NULL");
    questions_ensure_column($conn, 'questions', 'wrong_answer1', "TEXT NOT NULL");
    questions_ensure_column($conn, 'questions', 'wrong_answer2', "TEXT NOT NULL");
    questions_ensure_column($conn, 'questions', 'wrong_answer3', "TEXT NOT NULL");
    questions_ensure_column($conn, 'questions', 'justification', "TEXT NULL");
    questions_ensure_column($conn, 'questions', 'created_at', "TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP");

    // Indices/FK seguros (si no existen).
    questions_ensure_index($conn, 'questions', 'idx_question_book_level', "CREATE INDEX idx_question_book_level ON questions (book_id, level)");
    questions_ensure_index($conn, 'questions', 'uq_question_unique', "ALTER TABLE questions ADD UNIQUE KEY uq_question_unique (book_id, level, question(255))");
    questions_ensure_foreign_key($conn, 'questions', 'fk_questions_books', "ALTER TABLE questions ADD CONSTRAINT fk_questions_books FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE");
}

function questions_ensure_column(mysqli $conn, string $table, string $column, string $definition): void
{
    $tableSafe = $conn->real_escape_string($table);
    $columnSafe = $conn->real_escape_string($column);
    $sql = "
        SELECT 1
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = '{$tableSafe}'
          AND COLUMN_NAME = '{$columnSafe}'
        LIMIT 1
    ";
    $exists = $conn->query($sql);
    if ($exists && $exists->num_rows > 0) {
        return;
    }

    $conn->query("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
}

function questions_ensure_index(mysqli $conn, string $table, string $indexName, string $createSql): void
{
    $tableSafe = $conn->real_escape_string($table);
    $indexSafe = $conn->real_escape_string($indexName);
    $sql = "
        SELECT 1
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = '{$tableSafe}'
          AND INDEX_NAME = '{$indexSafe}'
        LIMIT 1
    ";
    $exists = $conn->query($sql);
    if ($exists && $exists->num_rows > 0) {
        return;
    }
    $conn->query($createSql);
}

function questions_ensure_foreign_key(mysqli $conn, string $table, string $constraintName, string $createSql): void
{
    $tableSafe = $conn->real_escape_string($table);
    $constraintSafe = $conn->real_escape_string($constraintName);
    $sql = "
        SELECT 1
        FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = '{$tableSafe}'
          AND CONSTRAINT_NAME = '{$constraintSafe}'
          AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        LIMIT 1
    ";
    $exists = $conn->query($sql);
    if ($exists && $exists->num_rows > 0) {
        return;
    }
    $conn->query($createSql);
}

function questions_seed_books(mysqli $conn): void
{
    $stmt = $conn->prepare("INSERT INTO books (name, slug) VALUES (?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name)");
    if (!$stmt) {
        return;
    }

    foreach (questions_book_catalog() as $book) {
        $name = $book['name'];
        $slug = $book['slug'];
        $stmt->bind_param('ss', $name, $slug);
        $stmt->execute();
    }

    $stmt->close();
}

function questions_get_books(mysqli $conn): array
{
    $rows = [];
    $res = $conn->query("SELECT id, name, slug FROM books ORDER BY name ASC");
    if ($res) {
        $rows = $res->fetch_all(MYSQLI_ASSOC);
    }
    return $rows;
}

function questions_get_books_grouped_for_admin(mysqli $conn): array
{
    $booksInDb = questions_get_books($conn);
    $idsBySlug = [];
    foreach ($booksInDb as $book) {
        $idsBySlug[(string)$book['slug']] = (int)$book['id'];
    }

    $grouped = ['antiguo' => [], 'nuevo' => []];
    foreach (questions_book_catalog() as $book) {
        $slug = (string)$book['slug'];
        if (!isset($idsBySlug[$slug])) {
            continue;
        }
        $entry = $book;
        $entry['id'] = $idsBySlug[$slug];
        $grouped[(string)$book['testament']][] = $entry;
    }

    return $grouped;
}

function questions_get_book_by_slug(mysqli $conn, string $slug): ?array
{
    $stmt = $conn->prepare("SELECT id, name, slug FROM books WHERE slug = ? LIMIT 1");
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}

function questions_map_global_level_to_book(int $globalLevel): array
{
    $level = max(1, $globalLevel);
    $catalog = questions_book_catalog();
    $levelsPerBook = 30;
    $bookIndex = intdiv($level - 1, $levelsPerBook);
    $relativeLevel = (($level - 1) % $levelsPerBook) + 1;

    if (!isset($catalog[$bookIndex])) {
        $bookIndex = 0;
    }

    return [$catalog[$bookIndex], $relativeLevel];
}

function questions_fetch_for_game(mysqli $conn, int $bookId, int $level, int $limit = 10, bool $inBookOrder = false): array
{
    $orderBy = $inBookOrder ? 'id ASC' : 'RAND()';
    $sql = "
        SELECT id, question, correct_answer, wrong_answer1, wrong_answer2, wrong_answer3, justification
        FROM questions
        WHERE book_id = ? AND level = ?
        ORDER BY {$orderBy}
        LIMIT ?
    ";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return [];
    }

    $stmt->bind_param('iii', $bookId, $level, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    $questions = [];
    foreach ($rows as $row) {
        $correct = trim((string)$row['correct_answer']);
        $options = [
            trim((string)$row['wrong_answer1']),
            trim((string)$row['wrong_answer2']),
            trim((string)$row['wrong_answer3']),
            $correct,
        ];
        $options = array_values(array_filter($options, static fn($v) => $v !== ''));
        $options = array_values(array_unique($options));
        shuffle($options);

        if ($correct === '' || count($options) < 2) {
            continue;
        }

        $questions[] = [
            'referencia' => 'DB-' . (int)$row['id'],
            'pregunta' => (string)$row['question'],
            'opciones' => $options,
            'respuesta_correcta' => $correct,
            'justificacion' => (string)($row['justification'] ?? ''),
        ];
    }

    return $questions;
}

function questions_fetch_for_game_with_fallback(mysqli $conn, string $bookSlug, int $bookId, int $level, int $limit = 10, bool $inBookOrder = false): array
{
    $questions = questions_fetch_for_game($conn, $bookId, $level, $limit, $inBookOrder);
    if ($questions !== []) {
        return $questions;
    }

    return questions_load_from_json($bookSlug, $level, $limit);
}

function questions_load_from_json(string $bookSlug, int $level, int $limit = 10): array
{
    $catalog = questions_book_catalog();
    $bookEntry = null;
    foreach ($catalog as $book) {
        if ((string)$book['slug'] === $bookSlug) {
            $bookEntry = $book;
            break;
        }
    }
    if (!$bookEntry) {
        return [];
    }

    $dir = __DIR__ . '/../api/questions/' . $bookEntry['testament'];
    $data = [];
    foreach ((array)$bookEntry['files'] as $fileName) {
        $path = $dir . '/' . $fileName;
        if (!is_file($path)) {
            continue;
        }
        $json = file_get_contents($path);
        if ($json === false || trim($json) === '') {
            continue;
        }
        $decoded = json_decode($json, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $data = $decoded;
            break;
        }
    }
    if ($data === []) {
        return [];
    }

    $levelRows = [];
    if (isset($data['levels'][(string)$level]['questions']) && is_array($data['levels'][(string)$level]['questions'])) {
        $levelRows = $data['levels'][(string)$level]['questions'];
    } elseif (isset($data['levels'][$level]['questions']) && is_array($data['levels'][$level]['questions'])) {
        $levelRows = $data['levels'][$level]['questions'];
    } elseif (isset($data[(string)$level]) && is_array($data[(string)$level])) {
        $levelRows = $data[(string)$level];
    } elseif (isset($data[$level]) && is_array($data[$level])) {
        $levelRows = $data[$level];
    }

    $result = [];
    foreach ($levelRows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $question = trim((string)($row['pregunta'] ?? $row['question'] ?? ''));
        $correct = trim((string)($row['respuesta_correcta'] ?? $row['correct'] ?? ''));
        $options = $row['opciones'] ?? [];
        if (!is_array($options)) {
            $wrong = $row['wrong'] ?? [];
            $options = is_array($wrong) ? $wrong : [];
            if ($correct !== '') {
                $options[] = $correct;
            }
        }

        $options = array_map(static fn($v) => trim((string)$v), $options);
        $options = array_values(array_unique(array_filter($options, static fn($v) => $v !== '')));
        if ($correct !== '' && !in_array($correct, $options, true)) {
            $options[] = $correct;
        }

        if ($question === '' || $correct === '' || count($options) < 2) {
            continue;
        }
        shuffle($options);
        $result[] = [
            'referencia' => trim((string)($row['referencia'] ?? '')),
            'pregunta' => $question,
            'opciones' => $options,
            'respuesta_correcta' => $correct,
            'justificacion' => trim((string)($row['justificacion'] ?? $row['justification'] ?? '')),
        ];
    }

    if (count($result) > $limit) {
        $result = array_slice($result, 0, $limit);
    }
    return $result;
}
?>

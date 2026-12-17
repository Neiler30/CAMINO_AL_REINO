<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../php/includes/db.php';
require_once '../php/includes/auth.php';
require_once '../php/includes/questions_repository.php';
require_once '../php/includes/player_identity.php';
require_once '../php/includes/journey.php';
auth_require_admin($conn, '../index.php');

questions_ensure_schema($conn);
questions_seed_books($conn);

$errors = [];

function redirect_with_status(string $status): void
{
    global $conn;
    require_once __DIR__.'/../php/includes/content_progress.php';
    if ($status !== 'delete_error') content_changed($conn);
    header('Location: preguntas?status=' . urlencode($status));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string)($_POST['action'] ?? ''));

    if ($action === 'save_level_questions') {
        $bookId = (int)($_POST['book_id'] ?? 0);
        $level = (int)($_POST['level'] ?? 0);
        $questionsIn = $_POST['question'] ?? [];
        $correctIn = $_POST['correct_answer'] ?? [];
        $w1In = $_POST['wrong_answer1'] ?? [];
        $w2In = $_POST['wrong_answer2'] ?? [];
        $w3In = $_POST['wrong_answer3'] ?? [];
        $justIn = $_POST['justification'] ?? [];

        if ($bookId <= 0 || $level < 1 || $level > 30) {
            $errors[] = 'Selecciona libro y nivel valido (1-30).';
        }
        if (!is_array($questionsIn) || count($questionsIn) !== 10) {
            $errors[] = 'Este formulario requiere exactamente 10 preguntas.';
        }

        if ($errors === []) {
            $stmt = $conn->prepare("
                INSERT INTO questions (book_id, level, question, correct_answer, wrong_answer1, wrong_answer2, wrong_answer3, justification)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    correct_answer = VALUES(correct_answer),
                    wrong_answer1 = VALUES(wrong_answer1),
                    wrong_answer2 = VALUES(wrong_answer2),
                    wrong_answer3 = VALUES(wrong_answer3),
                    justification = VALUES(justification)
            ");

            $saved = 0;
            for ($i = 0; $i < 10; $i++) {
                $question = trim((string)($questionsIn[$i] ?? ''));
                $correct = trim((string)($correctIn[$i] ?? ''));
                $wrong1 = trim((string)($w1In[$i] ?? ''));
                $wrong2 = trim((string)($w2In[$i] ?? ''));
                $wrong3 = trim((string)($w3In[$i] ?? ''));
                $justification = trim((string)($justIn[$i] ?? ''));

                if ($question === '' || $correct === '' || $wrong1 === '' || $wrong2 === '' || $wrong3 === '') {
                    continue;
                }
                $answers = [$correct, $wrong1, $wrong2, $wrong3];
                if (count(array_unique($answers)) < 4) {
                    continue;
                }

                $stmt->bind_param('iissssss', $bookId, $level, $question, $correct, $wrong1, $wrong2, $wrong3, $justification);
                if ($stmt->execute()) {
                    $saved++;
                }
            }
            $stmt->close();
            redirect_with_status('saved_batch_' . $saved);
        }
    } elseif ($action === 'import_json') {
        $bookId = (int)($_POST['book_id'] ?? 0);
        $levelFromForm = (int)($_POST['level'] ?? 0);
        $importMode = trim((string)($_POST['import_mode'] ?? 'book')); // book | level
        $onlyLevel = (int)($_POST['only_level'] ?? 0);

        if ($bookId <= 0) {
            $errors[] = 'Debes seleccionar un libro para importar.';
        }

        if (!isset($_FILES['json_file']) || (int)$_FILES['json_file']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'No se pudo subir el archivo JSON.';
        }

        if ($errors === []) {
            $jsonContent = file_get_contents((string)$_FILES['json_file']['tmp_name']);
            $payload = json_decode((string)$jsonContent, true);

            if (!is_array($payload)) {
                $errors[] = 'El JSON no es valido.';
            } else {
                $inserted = 0;
                $updated = 0;

                $stmt = $conn->prepare("
                    INSERT INTO questions (book_id, level, question, correct_answer, wrong_answer1, wrong_answer2, wrong_answer3, justification)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        correct_answer = VALUES(correct_answer),
                        wrong_answer1 = VALUES(wrong_answer1),
                        wrong_answer2 = VALUES(wrong_answer2),
                        wrong_answer3 = VALUES(wrong_answer3),
                        justification = VALUES(justification)
                ");

                $rowsToImport = [];
                if (isset($payload['levels']) && is_array($payload['levels'])) {
                    foreach ($payload['levels'] as $lvl => $levelData) {
                        $levelNum = (int)$lvl;
                        if (isset($levelData['questions']) && is_array($levelData['questions'])) {
                            foreach ($levelData['questions'] as $q) {
                                if (is_array($q)) {
                                    $q['__level'] = $levelNum;
                                    $rowsToImport[] = $q;
                                }
                            }
                        }
                    }
                } else {
                    foreach ($payload as $q) {
                        if (is_array($q)) {
                            $rowsToImport[] = $q;
                        }
                    }
                }

                foreach ($rowsToImport as $row) {
                    $level = isset($row['level']) ? (int)$row['level'] : (int)($row['__level'] ?? $levelFromForm);
                    if ($importMode === 'level' && $onlyLevel >= 1 && $onlyLevel <= 30 && $level !== $onlyLevel) {
                        continue;
                    }
                    $question = trim((string)($row['question'] ?? $row['pregunta'] ?? ''));
                    $correct = trim((string)($row['correct'] ?? $row['respuesta_correcta'] ?? ''));
                    $justification = trim((string)($row['justification'] ?? $row['justificacion'] ?? ''));

                    $wrong = $row['wrong'] ?? null;
                    if (!is_array($wrong)) {
                        $options = $row['opciones'] ?? [];
                        if (!is_array($options)) {
                            $options = [];
                        }
                        $wrong = [];
                        foreach ($options as $opt) {
                            $optValue = trim((string)$opt);
                            if ($optValue !== '' && $optValue !== $correct) {
                                $wrong[] = $optValue;
                            }
                        }
                    }

                    if ($level < 1 || $level > 30 || $question === '' || $correct === '' || count($wrong) < 3) {
                        continue;
                    }
                    $wrong1 = trim((string)($wrong[0] ?? ''));
                    $wrong2 = trim((string)($wrong[1] ?? ''));
                    $wrong3 = trim((string)($wrong[2] ?? ''));
                    if ($wrong1 === '' || $wrong2 === '' || $wrong3 === '') {
                        continue;
                    }

                    $stmt->bind_param('iissssss', $bookId, $level, $question, $correct, $wrong1, $wrong2, $wrong3, $justification);
                    if (!$stmt->execute()) {
                        continue;
                    }
                    if ($stmt->affected_rows === 1) {
                        $inserted++;
                    } else {
                        $updated++;
                    }
                }
                $stmt->close();

                redirect_with_status('imported_' . $inserted . '_' . $updated);
            }
        }
    }
}

if (isset($_GET['delete_level'])) {
    $bookId = (int)($_GET['book_id'] ?? 0);
    $level = (int)($_GET['delete_level'] ?? 0);
    if ($bookId > 0 && $level > 0) {
        $stmt = $conn->prepare("DELETE FROM questions WHERE book_id = ? AND level = ?");
        $stmt->bind_param('ii', $bookId, $level);
        $ok = $stmt->execute();
        $stmt->close();
        redirect_with_status($ok ? 'deleted_level' : 'delete_error');
    }
}

$booksGrouped = questions_get_books_grouped_for_admin($conn);

$showLoaded = isset($_GET['loaded']) && $_GET['loaded'] === '1';
$loadedBookId = isset($_GET['loaded_book_id']) ? (int)$_GET['loaded_book_id'] : 0;
$loadedLevel = isset($_GET['loaded_level']) ? (int)$_GET['loaded_level'] : 0;
$loadedLimit = isset($_GET['loaded_limit']) ? (int)$_GET['loaded_limit'] : 200;
if ($loadedLimit < 50) $loadedLimit = 50;
if ($loadedLimit > 1000) $loadedLimit = 1000;

$loadedQuestions = [];
if ($showLoaded) {
    $where = [];
    $types = '';
    $params = [];

    if ($loadedBookId > 0) {
        $where[] = 'q.book_id = ?';
        $types .= 'i';
        $params[] = $loadedBookId;
    }
    if ($loadedLevel > 0) {
        $where[] = 'q.level = ?';
        $types .= 'i';
        $params[] = $loadedLevel;
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
    $sqlLoaded = "
        SELECT q.id, b.name AS book_name, q.level, q.question, q.correct_answer, q.wrong_answer1, q.wrong_answer2, q.wrong_answer3, q.justification, q.created_at
        FROM questions q
        JOIN books b ON b.id = q.book_id
        {$whereSql}
        ORDER BY q.created_at DESC, q.id DESC
        LIMIT {$loadedLimit}
    ";
    $stmtLoaded = $conn->prepare($sqlLoaded);
    if ($stmtLoaded) {
        if ($params !== []) {
            $stmtLoaded->bind_param($types, ...$params);
        }
        $stmtLoaded->execute();
        $res = $stmtLoaded->get_result();
        $loadedQuestions = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmtLoaded->close();
    }
}

$sql = "
    SELECT q.book_id, b.name AS book_name, q.level, COUNT(*) AS total_questions
    FROM questions q
    JOIN books b ON b.id = q.book_id
    GROUP BY q.book_id, b.name, q.level
    ORDER BY MIN(FIELD(b.slug,
        'genesis','exodus','leviticus','numbers','deuteronomy','joshua','judges','ruth',
        '1_samuel','2_samuel','1_kings','2_kings','1_chronicles','2_chronicles','ezra','nehemiah','esther','job',
        'psalms','proverbs','ecclesiastes','song_of_songs','isaiah','jeremiah','lamentations','ezekiel','daniel',
        'hosea','joel','amos','obadiah','jonah','micah','nahum','habakkuk','zephaniah','haggai','zechariah','malachi',
        'matthew','mark','luke','john','acts','romans','1_corinthians','2_corinthians','galatians','ephesians','philippians',
        'colossians','1_thessalonians','2_thessalonians','1_timothy','2_timothy','titus','philemon','hebrews','james',
        '1_peter','2_peter','1_john','2_john','3_john','jude','revelation'
    )), q.level ASC
";
$levels = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Preguntas — Administración</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
    :root {
        --game-blue: #5ba4e5;
        --game-gold: #FFD700;
        --game-dark: #0f172a;
        --sidebar-width: 260px;
        --bg-dark: #020617;
        --card-dark: #1e293b;
        --text-light: #f8fafc;
        --border-dark: #334155;
    }

    body {
        background: var(--bg-dark);
        color: var(--text-light);
        font-family: 'Segoe UI', sans-serif;
    }

    .wrapper {
        display: flex;
        min-height: 100vh;
    }

    #sidebar {
        min-width: var(--sidebar-width);
        max-width: var(--sidebar-width);
        background: var(--game-dark);
    }

    #sidebar .sidebar-header {
        padding: 25px 20px;
        background: rgba(0, 0, 0, 0.4);
        text-align: center;
    }

    #sidebar ul.components {
        padding: 20px 0;
    }

    #sidebar ul li {
        padding: 5px 20px;
    }

    #sidebar ul li a {
        color: rgba(255, 255, 255, 0.7);
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px;
        border-radius: 8px;
    }

    #sidebar ul li a img {
        width: 24px;
        height: 24px;
        object-fit: contain;
    }

    #sidebar ul li.active a {
        color: var(--game-gold);
        background: rgba(255, 255, 255, 0.05);
        border-left: 4px solid var(--game-gold);
        margin-left: -20px;
        padding-left: 16px;
        border-radius: 0 8px 8px 0;
    }

    #content {
        width: 100%;
    }

    .top-navbar {
        background: var(--card-dark);
        padding: 15px 30px;
        border-bottom: 1px solid var(--border-dark);
    }

    .main-container {
        padding: 24px;
    }

    .card {
        background: #0f172a;
        border: 1px solid var(--border-dark);
        border-radius: 12px;
    }

    .table {
        color: #fff;
    }

    .table td,
    .table th {
        background: #0f172a;
        border-color: var(--border-dark);
    }

    .form-control,
    .form-select {
        background: #020617;
        color: #fff;
        border: 1px solid #334155;
    }

    .form-label,
    h5,
    h2 {
        color: #fff !important;
    }

    .panel-title {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
        color: #5ba4e5;
    }

    .panel-title img {
        width: 32px;
        height: 32px;
        object-fit: contain;
    }

    .section-title {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 14px;
    }

    .section-title img {
        width: 24px;
        height: 24px;
        object-fit: contain;
    }

    .btn-game {
        border: none;
        font-weight: 700;
    }

    .btn-primary.btn-game {
        background: #4682B4;
    }

    .btn-success.btn-game {
        background: #2E8B57;
    }

    .level-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 215, 0, 0.12);
        border: 1px solid rgba(255, 215, 0, 0.35);
        border-radius: 999px;
        padding: 4px 10px;
        font-weight: 700;
        color: #FFD700;
    }

    .level-badge img {
        width: 16px;
        height: 16px;
        object-fit: contain;
    }

    .question-text {
        max-width: 680px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .wizard-shell {
        position: relative;
        overflow: hidden;
    }

    .wizard-step {
        display: none;
    }

    .wizard-step.active {
        display: block;
        animation: slideIn 220ms ease-out;
    }

    @keyframes slideIn {
        from {
            transform: translateX(18px);
            opacity: 0;
        }

        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    .wizard-nav {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .wizard-progress {
        font-weight: 800;
        color: #94a3b8;
    }

    .btn-outline-light {
        border-color: #334155;
        color: #e2e8f0;
    }

    .btn-outline-light:hover {
        background: rgba(255, 255, 255, 0.06);
        color: #fff;
    }
    </style>
    <link rel="stylesheet" href="css/admin-shell.css?v=2">
    <link rel="stylesheet" href="../css/wisdom.css?v=1">
    <link rel="stylesheet" href="css/wisdom-editor.css?v=1">
    <script defer src="../js/wisdom.js?v=1"></script>
    <script defer src="js/wisdom-editor.js?v=3"></script>
</head>

<body class="admin-app" data-admin-page="preguntas">
    <div class="wrapper">
        <?php include __DIR__.'/includes/navigation.php'; ?>

        <div id="content">
            <div class="top-navbar"><button type="button" class="admin-menu-toggle" aria-controls="sidebar"
                    aria-expanded="false" aria-label="Abrir menú"><span aria-hidden="true">☰</span></button>
                <h2 class="panel-title"><img src="../imgs/mobile/icons/bible-v1.webp" alt="">Gestión de Preguntas</h2>
            </div>
            <?php include __DIR__.'/includes/toolbar.php'; ?>
            <div class="main-container" id="admin-workspace" tabindex="-1">
                <?php if ($errors !== []): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $err): ?>
                    <div><?= htmlspecialchars($err) ?></div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <details id="wisdom-editor" class="card" data-token="<?= identity_csrf() ?>">
                    <summary><img width="31" height="36" alt="" src="../imgs/mobile/icons/wisdom-bolt-v1.svg"> Desafíos
                        de Sabiduría</summary>
                    <div class="wc-tools">
                        <label>Libro <select id="wc-book">
                                <?php foreach (journey_catalog()['books'] as $bookIndex => $entry): ?>
                                <option value="<?= htmlspecialchars($entry['key']) ?>"><?= $bookIndex + 1 ?> ·
                                    <?= htmlspecialchars($entry['name']) ?></option>
                                <?php endforeach; ?>
                            </select></label>
                        <button type="button" id="wc-check">Validar y recargar JSON</button>
                        <button type="button" id="wc-save" disabled>Publicar cambios</button>
                    </div>
                    <p id="wc-message" role="status"></p>
                    <p id="wc-summary"></p>
                    <div id="wc-levels" aria-label="Niveles del libro"></div>
                    <h3 id="wc-heading"></h3>
                    <div id="wc-list"></div>
                    <dialog id="wc-preview" aria-label="Vista previa del desafío">
                        <form method="dialog"><button>Cerrar</button></form>
                        <div id="wc-scene"></div>
                    </dialog>
                </details>
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card p-3">
                            <h5 class="section-title"><img src="../imgs/nivel.png" alt="">Crear nivel (10 preguntas)
                            </h5>
                            <form method="post">
                                <input type="hidden" name="action" value="save_level_questions">
                                <div class="mb-2">
                                    <label class="form-label">Libro</label>
                                    <select name="book_id" class="form-select" required>
                                        <option value="">Selecciona un libro</option>
                                        <optgroup label="Antiguo Testamento">
                                            <?php foreach ($booksGrouped['antiguo'] as $book): ?>
                                            <option value="<?= (int)$book['id'] ?>">
                                                <?= htmlspecialchars($book['name']) ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                        <optgroup label="Nuevo Testamento">
                                            <?php foreach ($booksGrouped['nuevo'] as $book): ?>
                                            <option value="<?= (int)$book['id'] ?>">
                                                <?= htmlspecialchars($book['name']) ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Nivel (1-30)</label>
                                    <input type="number" name="level" min="1" max="30" class="form-control" value="1"
                                        required>
                                </div>

                                <div class="card p-3 wizard-shell" style="background:#111827;border-color:#1f2937;">
                                    <div class="wizard-nav mb-2">
                                        <div class="wizard-progress" id="wizardProgress">1/10</div>
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-light"
                                                id="wizardPrev">Anterior</button>
                                            <button type="button" class="btn btn-sm btn-outline-light"
                                                id="wizardNext">Siguiente</button>
                                        </div>
                                    </div>

                                    <?php for ($i = 0; $i < 10; $i++): ?>
                                    <div class="wizard-step <?= $i === 0 ? 'active' : '' ?>" data-step="<?= $i ?>">
                                        <div class="small text-info mb-2">Pregunta <?= $i + 1 ?> de 10</div>
                                        <textarea name="question[]" class="form-control mb-2" rows="2"
                                            placeholder="Pregunta" required></textarea>
                                        <input type="text" name="correct_answer[]" class="form-control mb-2"
                                            placeholder="Respuesta correcta" required>
                                        <div class="row g-2">
                                            <div class="col-12"><input type="text" name="wrong_answer1[]"
                                                    class="form-control" placeholder="Respuesta incorrecta 1" required>
                                            </div>
                                            <div class="col-12"><input type="text" name="wrong_answer2[]"
                                                    class="form-control" placeholder="Respuesta incorrecta 2" required>
                                            </div>
                                            <div class="col-12"><input type="text" name="wrong_answer3[]"
                                                    class="form-control" placeholder="Respuesta incorrecta 3" required>
                                            </div>
                                        </div>
                                        <div class="mt-2">
                                            <textarea name="justification[]" class="form-control" rows="2"
                                                placeholder="Justificación"></textarea>
                                        </div>
                                    </div>
                                    <?php endfor; ?>
                                </div>

                                <div class="d-flex justify-content-end mt-3">
                                    <button class="btn btn-primary btn-game">Guardar nivel completo</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card p-3">
                            <h5 class="section-title"><img src="../imgs/mobile/icons/gift-v1.webp" alt="">Subir JSON
                            </h5>
                            <form method="post" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="import_json">
                                <div class="mb-2">
                                    <label class="form-label">Libro</label>
                                    <select name="book_id" class="form-select" required>
                                        <option value="">Selecciona un libro</option>
                                        <optgroup label="Antiguo Testamento">
                                            <?php foreach ($booksGrouped['antiguo'] as $book): ?>
                                            <option value="<?= (int)$book['id'] ?>">
                                                <?= htmlspecialchars($book['name']) ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                        <optgroup label="Nuevo Testamento">
                                            <?php foreach ($booksGrouped['nuevo'] as $book): ?>
                                            <option value="<?= (int)$book['id'] ?>">
                                                <?= htmlspecialchars($book['name']) ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Nivel por defecto (si falta en JSON)</label>
                                    <input type="number" name="level" min="1" max="30" class="form-control" value="1">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Modo de importación</label>
                                    <div class="d-flex gap-3">
                                        <label class="form-check-label">
                                            <input class="form-check-input me-1" type="radio" name="import_mode"
                                                value="book" checked>
                                            Libro completo
                                        </label>
                                        <label class="form-check-label">
                                            <input class="form-check-input me-1" type="radio" name="import_mode"
                                                value="level">
                                            Por nivel
                                        </label>
                                    </div>
                                </div>
                                <div class="mb-3" id="onlyLevelWrap" style="display:none;">
                                    <label class="form-label">Nivel a importar (1-30)</label>
                                    <input type="number" name="only_level" min="1" max="30" class="form-control"
                                        value="1">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Archivo JSON</label>
                                    <input type="file" name="json_file" accept=".json,application/json"
                                        class="form-control" required>
                                </div>
                                <button class="btn btn-success btn-game">Importar preguntas</button>
                            </form>
                            <small class="text-light d-block mt-3">Formato:
                                <code>[{"level":1,"question":"...","correct":"...","wrong":["A","B","C"],"justification":"..." }]</code></small>
                        </div>
                    </div>
                </div>

                <div class="card p-3 mt-4">
                    <h5 class="section-title"><img src="../imgs/mobile/icons/ranking-v1.webp" alt="">Listado de
                        preguntas</h5>
                    <div class="d-flex justify-content-end mb-2">
                        <a class="btn btn-sm btn-outline-light"
                            href="preguntas?loaded=<?= $showLoaded ? '0' : '1' ?>">Preguntas cargadas</a>
                    </div>

                    <?php if ($showLoaded): ?>
                    <div class="card p-3 mb-3" style="background:#111827;border-color:#1f2937;">
                        <form method="get" class="row g-2 align-items-end">
                            <input type="hidden" name="loaded" value="1">
                            <div class="col-md-5">
                                <label class="form-label">Libro</label>
                                <select name="loaded_book_id" class="form-select">
                                    <option value="0">Todos</option>
                                    <optgroup label="Antiguo Testamento">
                                        <?php foreach ($booksGrouped['antiguo'] as $book): ?>
                                        <option value="<?= (int)$book['id'] ?>"
                                            <?= $loadedBookId === (int)$book['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($book['name']) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                    <optgroup label="Nuevo Testamento">
                                        <?php foreach ($booksGrouped['nuevo'] as $book): ?>
                                        <option value="<?= (int)$book['id'] ?>"
                                            <?= $loadedBookId === (int)$book['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($book['name']) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Nivel</label>
                                <input type="number" name="loaded_level" min="0" max="30" class="form-control"
                                    value="<?= (int)$loadedLevel ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Límite</label>
                                <input type="number" name="loaded_limit" min="50" max="1000" class="form-control"
                                    value="<?= (int)$loadedLimit ?>">
                            </div>
                            <div class="col-md-3 d-grid">
                                <button class="btn btn-primary btn-game">Filtrar</button>
                            </div>
                        </form>
                    </div>

                    <div class="table-responsive mb-4"
                        style="border:1px solid #334155;border-radius:12px;overflow:hidden;">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Libro</th>
                                    <th>Nivel</th>
                                    <th>Pregunta</th>
                                    <th>Correcta</th>
                                    <th>Incorrectas</th>
                                    <th>Justificación</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($loadedQuestions as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['book_name']) ?></td>
                                    <td><?= (int)$row['level'] ?></td>
                                    <td><?= htmlspecialchars($row['question']) ?></td>
                                    <td><span
                                            class="badge bg-success"><?= htmlspecialchars($row['correct_answer']) ?></span>
                                    </td>
                                    <td>
                                        <div class="small text-light"><?= htmlspecialchars($row['wrong_answer1']) ?>
                                        </div>
                                        <div class="small text-light"><?= htmlspecialchars($row['wrong_answer2']) ?>
                                        </div>
                                        <div class="small text-light"><?= htmlspecialchars($row['wrong_answer3']) ?>
                                        </div>
                                    </td>
                                    <td class="small text-light"><?= htmlspecialchars((string)$row['justification']) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Libro</th>
                                    <th>Nivel</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($levels as $q): ?>
                                <tr>
                                    <td><?= htmlspecialchars($q['book_name']) ?></td>
                                    <td><span class="level-badge"><img src="../imgs/nivel.png" alt="">Nivel
                                            <?= (int)$q['level'] ?></span></td>
                                    <td class="question-text">
                                        <?php if ((int)$q['total_questions'] >= 10): ?>
                                        <span class="badge bg-success">Nivel completo 10/10</span>
                                        <?php else: ?>
                                        <span class="badge bg-warning text-dark">Incompleto
                                            <?= (int)$q['total_questions'] ?>/10</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button type="button" data-delete-level="<?= (int)$q['level'] ?>"
                                            data-book-id="<?= (int)$q['book_id'] ?>"
                                            class="btn btn-sm btn-danger btn-delete-question"><i
                                                class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Import mode toggle
    document.querySelectorAll('input[name="import_mode"]').forEach(function(el) {
        el.addEventListener('change', function() {
            const wrap = document.getElementById('onlyLevelWrap');
            if (!wrap) return;
            wrap.style.display = (this.value === 'level') ? 'block' : 'none';
        });
    });

    // Wizard behavior (10-step form)
    (function() {
        const steps = Array.from(document.querySelectorAll('.wizard-step'));
        if (!steps.length) return;
        let idx = 0;
        const progress = document.getElementById('wizardProgress');
        const prevBtn = document.getElementById('wizardPrev');
        const nextBtn = document.getElementById('wizardNext');

        function render() {
            steps.forEach((s, i) => s.classList.toggle('active', i === idx));
            if (progress) progress.textContent = `${idx + 1}/10`;
            if (prevBtn) prevBtn.disabled = idx === 0;
            if (nextBtn) nextBtn.disabled = idx === steps.length - 1;
        }
        if (prevBtn) prevBtn.addEventListener('click', () => {
            if (idx > 0) {
                idx--;
                render();
            }
        });
        if (nextBtn) nextBtn.addEventListener('click', () => {
            if (idx < steps.length - 1) {
                idx++;
                render();
            }
        });
        render();
    })();

    document.querySelectorAll('.btn-delete-question').forEach(function(button) {
        button.addEventListener('click', function() {
            const level = this.getAttribute('data-delete-level');
            const bookId = this.getAttribute('data-book-id');
            Swal.fire({
                title: '¿Eliminar nivel completo?',
                text: 'Se eliminarán todas las preguntas de este nivel.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'preguntas.php?delete_level=' + encodeURIComponent(
                        level) + '&book_id=' + encodeURIComponent(bookId);
                }
            });
        });
    });

    <?php $status = (string)($_GET['status'] ?? ''); ?>
    <?php if ($status !== ''): ?>
        (() => {
            let icon = 'success';
            let title = 'Proceso completado';
            let text = '';
            switch ('<?= htmlspecialchars($status, ENT_QUOTES) ?>') {
                case 'deleted_level':
                    text = 'Nivel eliminado correctamente.';
                    break;
                case 'save_error':
                case 'delete_error':
                    icon = 'error';
                    text = 'No se pudo completar la operación.';
                    break;
                default:
                    const st = '<?= htmlspecialchars($status, ENT_QUOTES) ?>';
                    if (st.startsWith('imported_')) {
                        const parts = st.split('_');
                        text = `Importación completada. Nuevas: ${parts[1] || 0}. Actualizadas: ${parts[2] || 0}.`;
                    } else if (st.startsWith('saved_batch_')) {
                        const parts = st.split('_');
                        text = `Nivel guardado. Preguntas registradas: ${parts[2] || 0}/10.`;
                    } else {
                        text = 'Operación terminada.';
                    }
                    break;
            }
            Swal.fire({
                icon,
                title,
                text,
                timer: 2300,
                showConfirmButton: false
            });
        })();
    <?php endif; ?>
    </script>
    <script src="js/admin-shell.js?v=2" defer></script>
    <script src="js/admin-phone-preview.js?v=2" defer></script>
</body>

</html>
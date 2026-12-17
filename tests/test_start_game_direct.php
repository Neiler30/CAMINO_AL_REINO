<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'php/includes/db.php';

$_SESSION['user_id'] = 1;
$user_id = 1;
$room_code = 'IS9VVW';

echo "Starting...\n";

$stmt = $conn->prepare('SELECT id, host_id, status, config FROM game_sessions WHERE room_code = ? LIMIT 1');
echo "Prepared statement\n";

$stmt->bind_param('s', $room_code);
$stmt->execute();
$result = $stmt->get_result();
echo "Executed, rows: " . $result->num_rows . "\n";

if ($result->num_rows === 0) {
    echo "Sala no encontrada\n";
    exit;
}

$row = $result->fetch_assoc();
$session_id = (int)$row['id'];
$host_id = (int)$row['host_id'];
$status = (string)$row['status'];
$config = json_decode((string)($row['config'] ?? '{}'), true);

echo "Session ID: $session_id, Host ID: $host_id, Status: $status\n";

$stmt->close();

if ($host_id !== $user_id) {
    echo "Solo el host puede iniciar\n";
    exit;
}

if ($status === 'in_game') {
    echo "Ya está en curso\n";
    exit;
}

if ($status === 'loading') {
    echo "Ya se está iniciando\n";
    exit;
}

echo "Loading questions...\n";

$level = isset($config['nivel']) ? (int)$config['nivel'] : 1;
$numQuestions = isset($config['num_preguntas']) ? (int)$config['num_preguntas'] : 10;

$questions = loadCombatQuestions($level, $numQuestions);
echo "Loaded " . count($questions) . " questions\n";

if (count($questions) === 0) {
    echo json_encode(['success' => false, 'message' => 'No hay preguntas disponibles']);
    exit;
}

function loadCombatQuestions(int $level, int $limit): array {
    $questionsDir = __DIR__ . '/php/api/questions';
    
    $bookCatalog = [
        ['key' => 'genesis', 'testament' => 'antiguo', 'files' => ['genesis.json']],
        ['key' => 'exodus', 'testament' => 'antiguo', 'files' => ['exodo.json', 'exodus.json']],
    ];
    
    $levelsPerBook = 30;
    $bookIndex = intdiv($level - 1, $levelsPerBook);
    if (!isset($bookCatalog[$bookIndex])) {
        $bookIndex = 0;
    }
    $relativeLevel = (($level - 1) % $levelsPerBook) + 1;
    
    $bookEntry = $bookCatalog[$bookIndex] ?? ['key' => 'genesis', 'testament' => 'antiguo', 'files' => ['genesis.json']];
    
    $bookData = loadBookData($questionsDir, $bookEntry);
    $levelQuestions = extractLevelQuestions($bookData, $relativeLevel);
    
    $result = [];
    foreach ($levelQuestions as $row) {
        $pregunta = trim((string)($row['pregunta'] ?? ''));
        $respuestaCorrecta = trim((string)($row['respuesta_correcta'] ?? ''));
        $opciones = $row['opciones'] ?? [];
        
        if ($pregunta === '' || $respuestaCorrecta === '') continue;
        if (!is_array($opciones) || count($opciones) < 2) continue;
        
        if (!in_array($respuestaCorrecta, $opciones, true)) {
            $opciones[] = $respuestaCorrecta;
        }
        
        $result[] = [
            'pregunta' => $pregunta,
            'opciones' => array_values(array_unique($opciones)),
            'respuesta_correcta' => $respuestaCorrecta,
            'justificacion' => trim((string)($row['justificacion'] ?? '')),
        ];
        
        if (count($result) >= $limit) break;
    }
    
    return $result;
}

function loadBookData(string $questionsDir, array $bookEntry): array {
    $fileCandidates = $bookEntry['files'] ?? [];
    if (!is_array($fileCandidates) || $fileCandidates === []) {
        return [];
    }
    
    $searchDirectories = [];
    $testamentFolder = trim((string)($bookEntry['testament'] ?? ''));
    if ($testamentFolder !== '') {
        $searchDirectories[] = $questionsDir . DIRECTORY_SEPARATOR . $testamentFolder;
    }
    $searchDirectories[] = $questionsDir;
    
    foreach ($fileCandidates as $fileName) {
        foreach ($searchDirectories as $directory) {
            $path = $directory . DIRECTORY_SEPARATOR . $fileName;
            if (!is_file($path)) continue;
            
            $json = file_get_contents($path);
            if ($json === false || trim($json) === '') continue;
            
            $data = json_decode($json, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
                return $data;
            }
        }
    }
    
    return [];
}

function extractLevelQuestions(array $bookData, int $relativeLevel): array {
    $levelData = null;
    
    if (isset($bookData['levels']) && is_array($bookData['levels'])) {
        $levels = $bookData['levels'];
        
        if (isset($levels[(string)$relativeLevel]) && is_array($levels[(string)$relativeLevel])) {
            $levelData = $levels[(string)$relativeLevel];
        } elseif (isset($levels[$relativeLevel]) && is_array($levels[$relativeLevel])) {
            $levelData = $levels[$relativeLevel];
        }
    } elseif (isset($bookData[(string)$relativeLevel]) && is_array($bookData[(string)$relativeLevel])) {
        $levelData = $bookData[(string)$relativeLevel];
    } elseif (isset($bookData[$relativeLevel]) && is_array($bookData[$relativeLevel])) {
        $levelData = $bookData[$relativeLevel];
    }
    
    if ($levelData === null) {
        return [];
    }
    
    if (isset($levelData['questions']) && is_array($levelData['questions'])) {
        return $levelData['questions'];
    }
    
    return $levelData;
}

$conn->close();
echo "Done\n";
?>

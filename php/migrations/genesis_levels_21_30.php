<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['REQUEST_METHOD'] = 'GET';
require __DIR__ . '/../includes/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Firmas del catálogo anterior para detectar ediciones locales antes de sincronizar.
$originals = [
    21 => 'deb23c7dc7a2455839b511f6d10c0cc230029f20c943cb30861dbbe9e532000a',
    22 => '7627ced650c614287574d3e6039d04411fe222684ccf4df5d9b2c9bbcb60a1ce',
    23 => '086ef925d410da7134c78fcb7130d6416859f290ec23fb3b52665b1ee50ebc31',
    24 => 'db1bf0f84eb32d110ff9fca35ab804d1fac33116008d51ec7adacf44bef6e9d0',
    25 => 'e6d8106e825048cc563142ca7b2ffab661b7517e1d00b81e2e7dd966cd91e3c7',
    26 => '846fb99f3407239937cfcd990f8697e56bc380e1e83734aab2379349c6b1a094',
    27 => 'f7e5971b584ca2db1d5ad55df6d8083a3ff62c3ad8e01bca35a5236312ebf886',
    28 => 'ca6e50c0f74ff7efec52022c1b0865f6de0d925ce61989fcd9b9eae6a68311bc',
    29 => '1accf79d75e6fce68367b100ae0dca5d234d79b87f24a311738cc67c4ac0c628',
    30 => '9565e21938dadb0e59923ab69f1f8b3fb4e1ae03534544b71c573212d9652a90',
];
require_once __DIR__ . '/genesis_questions_sync.php';
syncGenesisQuestions($conn, $originals);

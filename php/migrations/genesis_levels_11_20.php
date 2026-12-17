<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['REQUEST_METHOD'] = 'GET';
require __DIR__ . '/../includes/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Firmas del catálogo anterior, con las opciones ordenadas para ignorar su posición.
$originals = [
    11 => '868e5e4052dec646f42a2af066587567359a6daa274a4116e5bc8d6518329859',
    12 => 'ec471ed0da11b3d7241380fbcca661aa1a289e55ed52ca655441019f3c91b633',
    13 => '2d27d9f5eaebef5f3ec4413dd59d1a9ae0a12d88abff03d891c261e1cf4a6d0c',
    14 => '7c1023e8e6f6c2afe3dd3cc1c814f49ba6a4244150d3077c00e14b1fbcd75169',
    15 => '5a48b180e7a510f76d894226c5256b1eae0913ad22634521d01e4d19b4c42c6f',
    16 => 'f8c7d687977fb1b963ead32d7c4b35482f4d99c79eadff4dd444eae49d731a52',
    17 => '71fe8cc3d4515e0dfd2371a423bfd4c0e24d24a694d21e1f89667e1054e61984',
    18 => 'bb68f1dbe853621bf7914404e9e7462e2237f1bd8e000e7eba68ec2f0cdf049d',
    19 => '0e6edeed8690448453bd949f9cbe9adc15a72c672855c46cd763a03d1bd8bfc6',
    20 => '4bc6b3ae7479b6ea300e321cacd4401be6483103e35f6d5278223088389b191d',
];
require_once __DIR__ . '/genesis_questions_sync.php';
syncGenesisQuestions($conn, $originals);

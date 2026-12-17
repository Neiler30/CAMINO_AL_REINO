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
    4 => 'aa3064764fb8873ec0ee3abd48bbe6b3fd443516c4d92d24b944f76cf677e806',
    5 => '92a9e06d8e21aaa6a95b9c21ad31ba3b212a27b089b4fee63a3cd22da502eb1c',
    6 => '51ca2f91ef631c766e5d7f12da5fe2691f266e49682fb34ce688128c33d66fd6',
    7 => '6a9234c53c317e4250761ebe1a856f2df0394427d1837fad743eb7d6d6b3cdc8',
    8 => '4283e15901082632d398014a9fe17e16bdad47f166702faed45e7ba5c7190a58',
    9 => '6d8eba45b4765a316a85b2984eb42936363f6714c9e12fbad724704871a7e223',
    10 => 'c0d2d1b319eb194cf0e0f7745cbd70dd54d882e4225b75eca6c718f1ff76b6ae',
];
require_once __DIR__ . '/genesis_questions_sync.php';
syncGenesisQuestions($conn, $originals);

<?php
session_start();
require __DIR__ . '/../php/includes/db.php';
require __DIR__ . '/../php/includes/auth.php';
auth_require_admin($conn, '../index.php');
$csv = ($_GET['format'] ?? '') === 'csv';
$filename = $csv ? 'ACHIEVEMENTS_CATALOG_V2.csv' : 'ACHIEVEMENTS_CATALOG_V2.md';
$file = __DIR__ . '/../docs/' . $filename;
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . ($csv ? 'text/csv' : 'text/markdown') . '; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
readfile($file);

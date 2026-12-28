<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../includes/db.php';

require_once __DIR__.'/../includes/studio_schema.php';
studio_ensure_schema($conn);
echo "Tablas de operaciones disponibles.\n";

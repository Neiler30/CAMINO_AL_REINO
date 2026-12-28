<?php
declare(strict_types=1);
require __DIR__.'/includes/studio-guard.php';
require_once __DIR__.'/../php/includes/studio_schema.php';
studio_ensure_schema($conn);
$internal=true;
$command=true;
require __DIR__.'/../includes/studio-workspace.php';

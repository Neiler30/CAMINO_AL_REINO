<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/pulse_schema.php';
kp_install_schema($conn);
echo "Kingdom Pulse · esquema listo\n";

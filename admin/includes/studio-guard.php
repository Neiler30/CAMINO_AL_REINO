<?php
declare(strict_types=1);
define('CAR_NOTICE_POLL', true);
require_once __DIR__.'/../../php/includes/db.php';
require_once __DIR__.'/../../php/includes/auth.php';
require_once __DIR__.'/../../php/includes/player_identity.php';
header_remove('Access-Control-Allow-Origin');
auth_require_admin($conn);
$studioCsrf=identity_csrf();
session_write_close();

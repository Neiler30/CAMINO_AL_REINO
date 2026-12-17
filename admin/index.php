<?php
session_start();
require_once __DIR__ . '/../php/includes/db.php';
require_once __DIR__ . '/../php/includes/auth.php';
auth_require_admin($conn, '../index.php');
header('Location: dashboard');
exit;

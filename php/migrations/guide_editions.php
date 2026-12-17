<?php
if(PHP_SAPI!=='cli')exit;
$_SERVER['REQUEST_METHOD']='CLI';
require __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/campaign.php';
tour_install($conn);
echo "Guías V2 listas.\n";

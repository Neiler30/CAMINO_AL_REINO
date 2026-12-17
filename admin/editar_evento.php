<?php
// Conserva los enlaces antiguos. Las escrituras pasan por event-api.php.
require_once __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/auth.php';
auth_require_admin($conn,'../index.php');
if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit('Abre Eventos y revisa los cambios antes de guardar.');}
header('Location: eventos?id='.(int)($_GET['id']??0).'');
exit;

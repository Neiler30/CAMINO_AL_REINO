<?php
session_start();
header('Cache-Control: no-store, private');
$_SESSION=[];
session_destroy();
header('Location: ./', true, 303);
exit();
?>

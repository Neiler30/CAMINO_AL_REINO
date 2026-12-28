<?php
session_start();
header('Cache-Control: no-store, private');
// Device consent survives sign-out. Account switches and "forget device" revoke it.
$_SESSION=[];
session_destroy();
header('Location: ./', true, 303);
exit();
?>

<?php
require_once __DIR__.'/achievements.php';
function checkAndGrantRewards($conn,$userId){return ach_evaluate($conn,(int)$userId,true);}

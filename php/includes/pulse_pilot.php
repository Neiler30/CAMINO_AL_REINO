<?php
declare(strict_types=1);
// Shared hosting release gate. Keep separate from the database's internal primary key.
const KP_PILOT_ID='77337607';
function kp_pilot():bool {
    return PHP_SAPI!=='cli' && PHP_SAPI!=='cli-server' && !in_array($_SERVER['SERVER_ADDR']??'', ['127.0.0.1','::1'],true);
}
function kp_permitted(mysqli $db,int $uid):bool {
    if(!kp_pilot())return true;
    $q=$db->prepare('SELECT 1 FROM users WHERE id=? AND player_id=? AND is_admin=1 AND suspended=0');
    $q->execute([$uid,KP_PILOT_ID]);
    return (bool)$q->get_result()->fetch_row();
}

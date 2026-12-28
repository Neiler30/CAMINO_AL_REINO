<?php
declare(strict_types=1);

// Only the encrypted service payload is persisted in MySQL. A database dump alone cannot open it.
function kp_wrapping_key(string $salt): string {
    $secret=getenv('CAR_PULSE_MASTER');
    if(!$secret){
        $profile=__DIR__.'/db.local.php';
        $db=is_file($profile)?require $profile:[];
        $secret=getenv('CAR_DB_PASSWORD')?:($db['password']??'');
    }
    if(!is_string($secret)||strlen($secret)<10)throw new RuntimeException('credentials');
    return hash_hkdf('sha256',$secret,32,'Camino al Reino / Pulse / sender v1',$salt);
}
function kp_seal_sender(array $key):string {
    $salt=random_bytes(32);
    $nonce=random_bytes(12);
    $cipher=openssl_encrypt(json_encode($key,JSON_THROW_ON_ERROR),'aes-256-gcm',kp_wrapping_key($salt),OPENSSL_RAW_DATA,$nonce,$tag,PULSE_PROJECT);
    if($cipher===false)throw new RuntimeException('credentials');
    return base64_encode($salt.$nonce.$tag.$cipher);
}
function kp_unseal_sender(string $sealed):array {
    $raw=base64_decode($sealed,true);
    if(!$raw||strlen($raw)<61)throw new RuntimeException('credentials');
    $plain=openssl_decrypt(substr($raw,60),'aes-256-gcm',kp_wrapping_key(substr($raw,0,32)),OPENSSL_RAW_DATA,substr($raw,32,12),substr($raw,44,16),PULSE_PROJECT);
    if(!$plain)throw new RuntimeException('credentials');
    return json_decode($plain,true,8,JSON_THROW_ON_ERROR);
}
function kp_read_sender(mysqli $db):array {
    $row=$db->query('SELECT sealed FROM pulse_sender WHERE id=1')->fetch_assoc();
    return kp_unseal_sender($row['sealed']??'');
}

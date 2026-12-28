<?php
declare(strict_types=1);

// Only opaque, one-use challenges travel through the provider.
const PULSE_PROJECT = 'camino-al-reino-653e9';
require_once __DIR__.'/pulse_vault.php';
function kp_checked_sender(array $key):array {
    if (($key['project_id']??'') !== PULSE_PROJECT || ($key['client_email']??'') !== 'kingdom-pulse-fcm@'.PULSE_PROJECT.'.iam.gserviceaccount.com' || !is_string($key['private_key']??null))throw new RuntimeException('credentials');
    return array_intersect_key($key,array_flip(['project_id','client_email','private_key']));
}
function pulse_credentials(): array {
    global $conn;
    $local = getenv('LOCALAPPDATA');
    $file = getenv('CAR_FCM_CREDENTIALS') ?: ($local ? $local.'/CaminoAlReino/pulse/sender.json' : '');
    if(!$file && isset($conn))return kp_checked_sender(kp_read_sender($conn));
    $path = $file ? realpath($file) : false;
    if (!$path || !is_file($path) || !is_readable($path)) throw new RuntimeException('credentials');
    foreach ([dirname(__DIR__,2), $_SERVER['DOCUMENT_ROOT'] ?? ''] as $base) {
        if ($base && realpath($base) && str_starts_with(strtolower($path), strtolower(realpath($base).DIRECTORY_SEPARATOR))) throw new RuntimeException('credentials');
    }
    $key = json_decode(file_get_contents($path),true);
    return kp_checked_sender($key);
}
function pulse_post(string $url,string $body,array $headers):array {
    $ca='C:/xampp/apache/bin/curl-ca-bundle.crt';
    if (!function_exists('curl_init')) {
        $ssl=['verify_peer'=>true,'verify_peer_name'=>true];
        if(PHP_OS_FAMILY==='Windows'&&is_file($ca))$ssl['cafile']=$ca;
        $ctx=stream_context_create(['ssl'=>$ssl,'http'=>[
            'method'=>'POST','header'=>$headers,'content'=>$body,'timeout'=>15,
            'follow_location'=>0,'ignore_errors'=>true
        ]]);
        $raw=@file_get_contents($url,false,$ctx);
        if($raw===false)throw new RuntimeException('transport');
        $lines=function_exists('http_get_last_response_headers')?http_get_last_response_headers():$http_response_header;
        return [(int)explode(' ',$lines[0])[1],json_decode($raw,true)?:[]];
    }
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>$headers,CURLOPT_POSTFIELDS=>$body,CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
    if (PHP_OS_FAMILY==='Windows' && is_file($ca)) curl_setopt($ch,CURLOPT_CAINFO,$ca);
    $raw=curl_exec($ch);
    if ($raw===false) throw new RuntimeException('curl_'.curl_errno($ch));
    return [curl_getinfo($ch,CURLINFO_HTTP_CODE),json_decode($raw,true) ?: []];
}
function pulse_access():string {
    static $until=0,$access='';
    $now=time();
    if ($until>$now) return $access;
    $key=pulse_credentials();
    $url='https://oauth2.googleapis.com/token';
    $encode=fn($s)=>rtrim(strtr(base64_encode($s),'+/','-_'),'=');
    $jwt=$encode('{"alg":"RS256","typ":"JWT"}').'.'.$encode(json_encode(['iss'=>$key['client_email'],'scope'=>'https://www.googleapis.com/auth/firebase.messaging','aud'=>$url,'iat'=>$now,'exp'=>$now+3500]));
    if (!openssl_sign($jwt,$signature,$key['private_key'],OPENSSL_ALGO_SHA256)) throw new RuntimeException('signature');
    [$code,$data]=pulse_post($url,http_build_query(['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$jwt.'.'.$encode($signature)]),['Content-Type: application/x-www-form-urlencoded']);
    if ($code!==200 || empty($data['access_token'])) throw new RuntimeException('oauth_'.$code);
    $until=$now+min(3200,(int)$data['expires_in']-60);
    return $access=$data['access_token'];
}
function pulse_fcm(?string $token,string $ticket,string $priority='normal'):string {
    try {
        $target=$token===null ? ['topic'=>'pulse-validation'] : ['token'=>$token];
        $payload=['validate_only'=>$token===null,'message'=>$target+['data'=>['pulse'=>$ticket],'webpush'=>['headers'=>['TTL'=>'300','Urgency'=>$priority]]]];
        [$code,$res]=pulse_post('https://fcm.googleapis.com/v1/projects/'.PULSE_PROJECT.'/messages:send',json_encode($payload),['Authorization: Bearer '.pulse_access(),'Content-Type: application/json']);
        if ($code===200 && (!empty($res['name']) || $token===null)) return 'accepted';
        foreach ($res['error']['details']??[] as $reason) {
            if (in_array($reason['errorCode']??null,['UNREGISTERED','SENDER_ID_MISMATCH','INVALID_ARGUMENT','QUOTA_EXCEEDED'],true)) return $reason['errorCode'];
        }
        return 'http_'.$code;
    } catch (Throwable $e) {
        return preg_match('/^(credentials|signature|curl_\d+|oauth_\d+)$/D',$e->getMessage()) ? $e->getMessage() : 'transport';
    }
}

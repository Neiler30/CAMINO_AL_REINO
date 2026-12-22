<?php
declare(strict_types=1);
const THANKS_TITLE='Joven explorador';
const THANKS_KEY='title1';
const THANKS_EVENT='gracias2026';
const THANKS_END='2026-12-26 00:00:00';
function thanks_end():int{
 return (new DateTimeImmutable(THANKS_END,new DateTimeZone('America/Bogota')))->getTimestamp();
}
function thanks_reserved($name):bool{
 return is_string($name)&&mb_strtolower(trim(preg_replace('/\s+/u',' ',$name)))===mb_strtolower(THANKS_TITLE);
}
function thanks_guard($kind,$name):void{
 if($kind==='title'&&thanks_reserved($name))throw new DomainException('Este título está reservado al regalo del creador.');
}
function thanks_status(?int $start,int $now):string{
 if($now>=thanks_end())return 'closed';
 return $start&&$start<=$now?'active':'scheduled';
}
function thanks_start(mysqli $db):?int{
 try{$r=$db->query("SELECT started FROM gratitude_event WHERE id=1")->fetch_assoc();return isset($r['started'])?(int)$r['started']:null;}
 catch(mysqli_sql_exception $e){if($e->getCode()!==1146)throw $e;return null;}
}

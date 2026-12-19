<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../tools/prepare-release.php';
require_once __DIR__.'/../php/includes/release_notifications.php';

function verify_news(bool $ok, string $case): void {
    if (!$ok) throw new RuntimeException("Falló $case");
}
$history = car_releases();
verify_news(($history[1]['version'] ?? '') === '1.0.0' && $history[1]['type'] === 'launch', 'base histórica');
foreach ($history as $entry) {
    verify_news(is_file(__DIR__.'/../'.$entry['image']), 'ilustración del aviso');
    verify_news(!array_diff($entry['components'], array_keys(CAR_COMPONENTS)), 'secciones registradas');
}
$base = $history[1];
$roomsOnly = prepare_publication($base, [
    'books'=>array_map(fn($name,$levels)=>compact('name','levels'),array_keys($base['books']),$base['books']),
    'questions'=>$base['questions'], 'challenges'=>$base['challenges'],
], ['type'=>'minor','editorial'=>false,'areas'=>'rooms','title'=>'Sala','summary'=>'Preguntas','change'=>'Más preguntas']);
verify_news($roomsOnly['revision']===2 && $roomsOnly['components']===['rooms'], 'tanda de Sala sin cambios en campaña');
$books = $base['books'];
$books['Josué'] = 20;
$snapshot = static function(array $map): array {
    $list = [];
    foreach ($map as $name=>$levels) $list[] = compact('name','levels');
    return ['books'=>$list,'perBook'=>30,'questions'=>array_sum($map)*10,'challenges'=>18];
};
$content = prepare_publication($base,$snapshot($books),['type'=>'content']);
verify_news($content['version']==='1.0.0' && $content['revision']===2 && $content['id']===2, 'revisión independiente');
verify_news(str_contains($content['title'],'Nuevos niveles') && !str_contains($content['title'],'completo'), 'libro parcial');
$books['Josué'] = 30;
$complete = prepare_publication($content,$snapshot($books),['type'=>'content']);
verify_news($complete['title']==='¡Josué ya está completo!' && $complete['revision']===3, 'anuncio de libro');
$notes = ['areas'=>'pwa,docs','title'=>'Prueba','summary'=>'Ensayo','change'=>'Una mejora'];
verify_news(prepare_publication($complete,$snapshot($books),['type'=>'minor','guide'=>false]+$notes)['destination']==='guide'
    && !isset($complete['destination']), 'destino de la guía y avisos de campaña');
foreach (['patch'=>'1.0.1','minor'=>'1.1.0','major'=>'2.0.0'] as $type=>$version) {
    $build = prepare_publication($complete,$snapshot($books),['type'=>$type]+$notes);
    verify_news($build['version']===$version && $build['revision']===3, 'versión '.$type);
}
echo "OK · Historial, arte, versiones, tanda parcial y final de libro.\n";
if (!in_array('--database',$argv,true)) exit;

// An empty disposable database on loopback. No application credentials or real player rows.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli('127.0.0.1',getenv('CAR_TEST_USER') ?: 'root',getenv('CAR_TEST_PASSWORD') ?: '');
$db->set_charset('utf8mb4');
$schema = 'car_release_test_'.bin2hex(random_bytes(6));
$db->query("CREATE DATABASE `$schema` CHARACTER SET utf8mb4");
try {
    $db->select_db($schema);
    $db->query('CREATE TABLE users (id INT PRIMARY KEY) ENGINE=InnoDB');
    $db->query('INSERT INTO users VALUES (1),(2),(3)');
    $db->query('CREATE TABLE notifications (user_id INT, type VARCHAR(50), message TEXT,
        related_id INT, is_read TINYINT DEFAULT 0, FOREIGN KEY (user_id) REFERENCES users(id)) ENGINE=InnoDB');
    $count = static fn(string $table):int => (int)$db->query("SELECT COUNT(*) FROM $table")->fetch_row()[0];
    $entries = [1=>$base];
    release_dispatch($db,$entries);
    verify_news($count('notifications')===0,'sin reenvío histórico');
    $entries[] = $content;
    release_dispatch($db,$entries);
    release_dispatch($db,$entries);
    verify_news($count('notifications')===3 && $count('game_release_log')===1, 'sin duplicados');
    $db->query('UPDATE notifications SET is_read=1 WHERE user_id=1');
    verify_news(array_keys(release_pending($db,1,$entries))===[2], 'campana independiente');
    verify_news(!release_acknowledge($db,1,99),'id inexistente');
    verify_news(release_acknowledge($db,1,2) && release_acknowledge($db,1,2),'cierre idempotente');
    verify_news(!$db->query('SELECT is_read FROM notifications WHERE user_id=2')->fetch_row()[0],'otra cuenta');
    verify_news(!release_pending($db,1,$entries) && $count('game_release_seen')===1, 'cierre durante la visita');
    $db->query('INSERT INTO users VALUES (4)');
    verify_news(array_keys(release_pending($db,4,$entries))===[2] && $count('notifications')===3,'alta durante la vigencia');
    verify_news(release_acknowledge($db,4,2),'cierre de cuenta nueva');
    $entries[] = $complete;
    $db->query('RENAME TABLE notifications TO interrupted');
    try {
        release_dispatch($db,$entries);
        throw new RuntimeException('Se esperaba un fallo de entrega');
    } catch (mysqli_sql_exception $e) {
        verify_news($count('game_release_log')===1, 'reversión de entrega fallida');
    }
    $db->query('RENAME TABLE interrupted TO notifications');
    release_dispatch($db,$entries);
    verify_news($count('notifications')===7 && $count('game_release_log')===2,'reintento y nueva audiencia');
    verify_news(array_keys(release_pending($db,2,$entries))===[3,2], 'orden de avisos pendientes');
    verify_news(array_keys(release_pending($db,4,$entries))===[3], 'cuenta nueva');
    require_once __DIR__.'/../admin/includes/release_windows.php';
    $versions=static fn()=>array_map(static fn($w)=>$w['revision'],notice_rows($db,$entries));
    $batch=['operation'=>'all','versions'=>$versions()];
    notice_update($db,$entries,$batch);
    verify_news(array_keys(release_pending($db,1,$entries))===[3,1], 'lanzamiento activo sin repetir cierres');
    verify_news(release_acknowledge($db,1,1),'cierre del lanzamiento');
    $act=static function($op,$date='')use($db,$entries,$versions) {
        notice_update($db,$entries,['operation'=>$op,'release_id'=>3,'revision'=>$versions()[3],'until'=>$date]);
    };
    $act('pause');
    release_schema($db);
    verify_news(!release_pending($db,1,$entries),'pausa persistente');
    $act('resume');
    $act('schedule','2037-04-12T09:45');
    $end=(int)notice_rows($db,$entries)[3]['ends_at'];
    verify_news(gmdate('Y-m-d H:i',$end)==='2037-04-12 14:45','hora de Colombia');
    $act('extend');
    verify_news(notice_rows($db,$entries)[3]['ends_at']==$end+345600,'ampliación');
    foreach ([['schedule','2026-02-30T14:30'], ['schedule','2001-01-01T09:45'], ['all','']] as [$op,$date]){
        try {
            if($op==='all')notice_update($db,$entries,$batch);
            else $act($op,$date);
            throw new RuntimeException('Aceptó una fecha inválida o revisión antigua');
        } catch (InvalidArgumentException $ok) {}
    }
    $db->query('UPDATE game_release_windows SET ends_at=UNIX_TIMESTAMP() WHERE release_id=3');
    verify_news(!release_pending($db,1,$entries) && !release_acknowledge($db,1,3),'caducidad');
    $act('resume');
    verify_news(array_keys(release_pending($db,1,$entries))===[3] && $count('notifications')===7,'reactivación sin reenvíos');
    unset($_SESSION['release_closed']);
    verify_news(array_keys(release_pending($db,1,$entries))===[3,2,1],'nueva entrada vuelve a mostrar los avisos activos');
    $closed=$count('game_release_seen');
    verify_news(release_acknowledge($db,1,2) && array_keys(release_pending($db,1,$entries))===[3,1],'al volver del detalle');
    verify_news($count('game_release_seen')===$closed && $count('notifications')===7,'estadísticas únicas sin duplicar la campana');
    $act('pause');
    unset($_SESSION['release_closed']);
    verify_news(array_keys(release_pending($db,1,$entries))===[2,1],'pausados fuera de la siguiente entrada');
    $entries[4]=['id'=>4,'modal_id'=>3,'title'=>'Edición de Sala']+$complete;
    release_dispatch($db,$entries);
    release_dispatch($db,$entries);
    release_schema($db,$entries);
    $pending=release_pending($db,1,$entries);
    verify_news($count('game_release_windows')===3 && $count('notifications')===11,'actualización sin segundo modal y campana única');
    verify_news(array_keys($pending)===[3,2,1] && $pending[3]['id']===4,'misma ventana con el contenido nuevo');
    verify_news(release_acknowledge($db,1,3) && !release_acknowledge($db,1,4),'cierre conserva el identificador del modal');
    echo "OK · Ventanas, cuenta nueva, pausa, vencimiento, cierre, concurrencia y ampliación.\n";
    echo "OK · Envío, reintento, lectura, destinatarios y avisos pendientes en base aislada.\n";
} finally {
    $db->query("DROP DATABASE `$schema`");
}

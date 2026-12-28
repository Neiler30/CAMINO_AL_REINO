<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2).'/app/release.php';

// Never use a browser-provided hostname or a URL parameter to switch environments.
function release_delivery_enabled(): bool {
    $override = getenv('CAR_RELEASES_ENABLED');
    if ($override !== false) return $override === '1';
    return PHP_OS_FAMILY !== 'Windows' && !in_array(PHP_SAPI, ['cli','cli-server'], true)
        && !in_array($_SERVER['SERVER_ADDR'] ?? '', ['', '127.0.0.1', '::1'], true);
}

const RELEASE_WINDOW_SECONDS = 4 * 86400;

// Una revisión puede actualizar el contenido de una ventana anterior.
// La campana y la guía conservan cada publicación con su propio identificador.
function release_windows(array $history): array {
    $windows = [];
    foreach ($history as $id => $entry) {
        $key = $entry['modal_id'] ?? $id;
        if ($key !== $id && !isset($windows[$key])) {
            throw new InvalidArgumentException('El aviso que se quiere actualizar no existe.');
        }
        $windows[$key] = $entry;
    }
    return $windows;
}

function release_schema(mysqli $db, ?array $history = null): void {
    $db->query("CREATE TABLE IF NOT EXISTS game_release_log (
        release_id INT PRIMARY KEY, sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        recipients INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->query("CREATE TABLE IF NOT EXISTS game_release_seen (
        user_id INT NOT NULL, release_id INT NOT NULL, seen_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, release_id), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // The display window is independent from delivery to the notification inbox.
    $db->query("CREATE TABLE IF NOT EXISTS game_release_windows (
        release_id INT PRIMARY KEY, enabled TINYINT NOT NULL DEFAULT 1,
        ends_at BIGINT UNSIGNED NOT NULL, revision INT UNSIGNED NOT NULL DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $history ??= car_releases();
    $shared = array_diff_key($history, release_windows($history));
    $skip = $shared ? ' AND release_id NOT IN ('.implode(',', array_map('intval', array_keys($shared))).')' : '';
    $db->query("INSERT IGNORE INTO game_release_windows(release_id,ends_at)
        SELECT release_id, UNIX_TIMESTAMP(sent_at)+".RELEASE_WINDOW_SECONDS." FROM game_release_log WHERE release_id>1".$skip);
}

// One committed dispatch per immutable publication, even if two players sign in together.
function release_dispatch(mysqli $db, array $history): void {
    if (count($history) < 2) return;
    try {
        $last = (int)$db->query('SELECT MAX(release_id) FROM game_release_log')->fetch_row()[0];
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() !== 1146) throw $e;
        $last = 0;
    }
    if ($last >= array_key_last($history)) return;
    // Schema creation must finish before the first transaction starts.
    release_schema($db, $history);
    require_once __DIR__.'/pulse_notices.php';
    $push=(bool)$db->query("SHOW TABLES LIKE 'pulse_jobs'")->num_rows;
    foreach ($history as $id => $entry) {
        if ($id <= max(1, $last)) continue;
        $db->begin_transaction();
        try {
            $claim = $db->prepare('INSERT IGNORE INTO game_release_log (release_id) VALUES (?)');
            $claim->execute([$id]);
            if ($claim->affected_rows === 1) {
                if (isset($entry['modal_id'])) {
                    $db->prepare('UPDATE game_release_windows SET enabled=1, ends_at=GREATEST(ends_at,?), revision=revision+1 WHERE release_id=?')
                        ->execute([time()+RELEASE_WINDOW_SECONDS,$entry['modal_id']]);
                } else {
                    $db->prepare('INSERT IGNORE INTO game_release_windows(release_id,ends_at) VALUES(?,?)')
                        ->execute([$id,time()+RELEASE_WINDOW_SECONDS]);
                }
                $text = $entry['title'].' '.$entry['summary'];
                $send = $db->prepare("INSERT INTO notifications (user_id, type, message, related_id)
                    SELECT id, 'game_release', ?, ? FROM users");
                $send->execute([$text, $id]);
                if($push)kp_publish_notice($db,'release',(int)$id,$entry['title'],$entry['summary'],'documentacion#publicacion-'.$id);
                $db->prepare('UPDATE game_release_log SET recipients=? WHERE release_id=?')
                    ->execute([$send->affected_rows, $id]);
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }
}

function release_pending(mysqli $db, int $player, array $history): array {
    $windows = release_windows($history);
    // Receipts are lifetime statistics. Only dismissals on this visit suppress an active modal.
    $query = "SELECT release_id FROM game_release_windows
        WHERE enabled=1 AND ends_at>UNIX_TIMESTAMP() ORDER BY release_id DESC";
    try {
        $stmt = $db->prepare($query);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() !== 1146) throw $e;
        release_schema($db, $history);
        $stmt = $db->prepare($query);
    }
    $stmt->execute();
    $pending = [];
    foreach ($stmt->get_result() as $row) {
        $id = (int)$row['release_id'];
        if (isset($windows[$id]) && empty($_SESSION['release_closed'][$player][$id])) {
            $pending[$id] = $windows[$id];
        }
    }
    return $pending;
}

function release_acknowledge(mysqli $db, int $player, int $id): bool {
    // Closing a current modal never marks the bell as read.
    $stmt = $db->prepare("INSERT INTO game_release_seen (user_id, release_id)
        SELECT ?, release_id FROM game_release_windows
        WHERE enabled=1 AND ends_at>UNIX_TIMESTAMP() AND release_id=?
        ON DUPLICATE KEY UPDATE seen_at=game_release_seen.seen_at");
    $stmt->execute([$player, $id]);
    $check = $db->prepare('SELECT 1 FROM game_release_windows WHERE release_id=? AND enabled=1 AND ends_at>UNIX_TIMESTAMP()');
    $check->execute([$id]);
    if (!$check->get_result()->fetch_row()) return false;
    $_SESSION['release_closed'][$player][$id]=true;
    return true;
}

function release_sync(mysqli $db, ?int $player = null): array {
    $history = car_releases();
    if (count($history) < 2 || !release_delivery_enabled()) return [];
    try {
        release_dispatch($db, $history);
        // Keep deliveries separate from login, even on hosting without a cron service.
        if(PHP_SAPI!=='cli' && $db->query("SELECT 1 FROM pulse_jobs WHERE status='pending' AND reason LIKE 'notice-%' AND due<=UNIX_TIMESTAMP() LIMIT 1")->fetch_row()){
            register_shutdown_function(static function()use($db){
                if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
                if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();
                try{require_once __DIR__.'/pulse_notices.php';kp_drain_notices($db);}
                catch(Throwable $e){error_log('Pulse · cola de avisos '.$e->getCode());}
            });
        }
        if ($player !== null) return release_pending($db, $player, $history);
    } catch (Throwable $e) {
        // The game remains available. An uncommitted publication is retried on the next visit.
        error_log('No se pudieron sincronizar las novedades del Reino. Código '.$e->getCode());
    }
    return [];
}

<?php
declare(strict_types=1);
require_once __DIR__.'/../../php/includes/release_notifications.php';

function notice_time(int $timestamp): DateTimeImmutable {
    return (new DateTimeImmutable('@'.$timestamp))->setTimezone(new DateTimeZone('America/Bogota'));
}

function notice_deadline(string $value, int $now): int {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new DateTimeZone('America/Bogota'));
    if (!$date || $date->format('Y-m-d\TH:i') !== $value || $date->getTimestamp() <= $now) {
        throw new InvalidArgumentException('Elige una fecha y hora futuras de Colombia.');
    }
    return $date->getTimestamp();
}

function notice_rows(mysqli $db, array $history): array {
    $result = [];
    $sql = "SELECT w.*, l.recipients,
        (SELECT COUNT(*) FROM game_release_seen s WHERE s.release_id=w.release_id) AS closed
        FROM game_release_windows w LEFT JOIN game_release_log l ON w.release_id=l.release_id";
    foreach ($db->query($sql) as $row) $result[(int)$row['release_id']]=$row;
    foreach ($history as $id=>$entry) {
        $result[$id] ??= ['enabled'=>0,'ends_at'=>0,'revision'=>0,'closed'=>0,'recipients'=>0];
        if (isset($entry['modal_id'])) {
            $sent = $db->prepare('SELECT recipients FROM game_release_log WHERE release_id=?');
            $sent->execute([$entry['id']]);
            $result[$id]['recipients'] = (int)($sent->get_result()->fetch_row()[0] ?? 0);
        }
    }
    return array_intersect_key($result,$history);
}

function notice_update(mysqli $db, array $history, array $post): string {
    $id=(int)($post['release_id']??0);
    $op=$post['operation']??'';
    $bulk=$op==='all';
    if (!$history || (!$bulk && !isset($history[$id]))) throw new InvalidArgumentException('Publicación desconocida.');
    $now=time();
    $db->begin_transaction();
    try {
        $lock=$db->prepare('SELECT * FROM game_release_windows WHERE release_id=? FOR UPDATE');
        $save=$db->prepare("INSERT INTO game_release_windows(release_id,enabled,ends_at) VALUES(?,?,?)
            ON DUPLICATE KEY UPDATE enabled=VALUES(enabled), ends_at=VALUES(ends_at), revision=revision+1");
        foreach ($bulk ? array_keys($history) : [$id] as $key) {
            $lock->execute([$key]);
            $row=$lock->get_result()->fetch_assoc();
            $revision=$bulk ? ($post['versions'][$key]??-1) : ($post['revision']??-1);
            if ((int)$revision !== (int)($row['revision']??0)) throw new InvalidArgumentException('Los avisos cambiaron. Revisa las fechas e inténtalo de nuevo.');
            $end=(int)($row['ends_at']??0);
            $end=match($op) {
                'pause' => $end,
                'resume' => $end>$now ? $end : $now+RELEASE_WINDOW_SECONDS,
                'all' => max($end,$now+RELEASE_WINDOW_SECONDS),
                'extend' => max($now,$end)+RELEASE_WINDOW_SECONDS,
                'schedule' => notice_deadline((string)($post['until']??''),$now),
                default => throw new InvalidArgumentException('Acción desconocida.')
            };
            $save->execute([$key,(int)($op!=='pause'),$end]);
        }
        $db->commit();
        if ($bulk) return count($history).' avisos activos por al menos 4 días. Se mostrarán en cada entrada al juego.';
        return $op==='pause' ? "Aviso #$id pausado." : "Aviso #$id activo hasta el ".notice_time($end)->format('d/m/Y H:i').' de Colombia.';
    } catch(Throwable $e) {
        $db->rollback();
        throw $e;
    }
}


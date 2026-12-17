<?php
declare(strict_types=1);
require_once __DIR__.'/content_audit.php';

function content_schema(mysqli $conn): void {
    $conn->query("CREATE TABLE IF NOT EXISTS content_progress_cache (
        id TINYINT PRIMARY KEY, signature CHAR(64) NOT NULL, summary TEXT NOT NULL, payload LONGBLOB NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $conn->query("CREATE TABLE IF NOT EXISTS content_progress_history (
        id BIGINT AUTO_INCREMENT PRIMARY KEY, observed BIGINT NOT NULL, details TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function content_signature(mysqli $conn): string {
    clearstatcache();
    $stamp=[];
    foreach (questions_book_catalog() as $b) foreach ($b['files'] as $file) {
        $path=__DIR__.'/../api/questions/'.$b['testament'].'/'.$file;
        if (is_file($path)) $stamp[$path]=[filesize($path),filemtime($path)];
    }
    foreach (['content_plan','wisdom','content_audit','questions_repository','content_progress'] as $name)
        $stamp[$name]=filemtime(__DIR__."/$name.php");
    $stamp[]=$conn->query("SELECT TABLE_NAME,UPDATE_TIME,AUTO_INCREMENT FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('books','questions') ORDER BY TABLE_NAME")->fetch_all();
    return hash('sha256',serialize($stamp));
}

function content_pack(array $data): string {
    return json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
}

function content_scope(array $books,array $filter): array {
    $selected=[];
    foreach ($books as $b) {
        if (!empty($filter['book']) && $b['order']!==(int)$filter['book']) continue;
        if (!empty($filter['testament']) && $b['testament']!==$filter['testament']) continue;
        if (!empty($filter['collection']) && $b['collection']!==$filter['collection']) continue;
        $selected[]=$b['order'];
    }
    $n=(int)($filter['level']??0);
    if (!$selected || $n<0 || $n>CONTENT_LEVELS || ($n && count($selected)!==1)) throw new InvalidArgumentException('Selección no válida');
    $label=count($selected)===1?$books[$selected[0]-1]['name']:(!empty($filter['collection'])?$filter['collection']:
        (!empty($filter['testament'])?ucfirst($filter['testament']).' Testamento':'Campaña'));
    return [$selected,$n,$label.($n?" · nivel $n":'')];
}

function content_event(array &$r, ?array $old, ?array $scope): ?array {
    $changed=[];
    $newBooks=$newLevels=0;
    foreach ($r['books'] as $i=>&$b) {
        $prev=$old['books'][$i]??null;
        $different=$r['hashes'][$b['slug']]!==($old['hashes'][$b['slug']]??'');
        $b['observed']=$different && $old?$r['scanned']:($prev['observed']??null);
        if (!$old || !$different) continue;
        $changed[]=$b['name'];
        if ($b['complete']===CONTENT_LEVELS && !$b['errors'] && ($prev['complete']!==CONTENT_LEVELS || $prev['errors'])) $newBooks++;
        foreach ($b['levels'] as $j=>$l) {
            $p=$prev['levels'][$j];
            if ($l['valid']===CONTENT_SLOTS && !$l['errors'] && ($p['valid']!==CONTENT_SLOTS || $p['errors'])) $newLevels++;
        }
    }
    unset($b);
    $r['totals']['updated']=($changed || !$old)?$r['scanned']:$old['totals']['updated'];
    if (!$changed && $old && $scope===null) return null;
    [$selected,$level,$label]=content_scope($r['books'],$scope??[]);
    $counts=['error'=>0,'warning'=>0,'tip'=>0];
    foreach ($r['issues'] as $issue) if (in_array($issue['book'],$selected,true) && (!$level || !$issue['level'] || $issue['level']===$level)) $counts[$issue['severity']]++;
    $added=$old?count(array_diff($r['keys'],$old['keys'])):0;
    return compact('added','changed','newBooks','newLevels','counts','label')+[
        'type'=>!$old?'Inicio':($scope!==null?'Validación':'Cambio'),
        'valid'=>$r['totals']['valid'],'percent'=>$r['totals']['percent'],'time'=>$r['scanned']];
}

// The public page needs only the continuous playable route, never the audit or player data.
function content_public_campaign(array $report): array {
    $books = [];
    $levels = $challenges = 0;
    foreach ($report['books'] as $book) {
        $ready = 0;
        foreach ($book['levels'] as $level) {
            if ($level['errors'] || $level['valid'] !== CONTENT_SLOTS || $level['live'] !== CONTENT_SLOTS) break;
            $ready++;
            $challenges += $level['active'];
        }
        if ($ready) $books[] = ['name' => $book['name'], 'levels' => $ready];
        $levels += $ready;
        if ($ready < CONTENT_LEVELS) break;
    }
    return [
        'books' => $books, 'levels' => $levels, 'challenges' => $challenges,
        'questions' => $levels * CONTENT_SLOTS, 'slots' => CONTENT_SLOTS,
        'perBook' => CONTENT_LEVELS, 'bookCount' => $report['totals']['bookCount'],
        'capacity' => $report['totals']['capacity']
    ];
}

function content_publish_campaign(array $report): void {
    $file = __DIR__.'/../../data/public-campaign.json';
    $json = content_pack(content_public_campaign($report))."\n";
    if (is_file($file) && file_get_contents($file) === $json) return;
    // The report lock serializes writers. Keep the previous snapshot on read-only deployments.
    if (@file_put_contents($file.'.tmp', $json) !== strlen($json) || !@rename($file.'.tmp', $file)) {
        error_log('No se pudo actualizar la ficha pública de la campaña.');
    }
}

// Serialize writers. Never replace an existing good snapshot after a failed read.
function content_report(mysqli $conn,bool $detail=false,bool $force=false,?array $scope=null): array {
    $cached=null;
    $locked=false;
    $transaction=false;
    try {
        content_schema($conn);
        $fields=$detail?'signature,payload':'signature,summary';
        $current=$conn->query("SELECT $fields FROM content_progress_cache WHERE id=1")->fetch_assoc();
        if ($current) $cached=json_decode($detail?gzuncompress($current['payload']):$current['summary'],true,512,JSON_THROW_ON_ERROR);
        // Bound the lifetime even if the DB engine doesn't expose UPDATE_TIME.
        if (!$force && $cached && time()-$cached['scanned']<3600 && $current['signature']===content_signature($conn)) return $cached;
        $locked=(bool)$conn->query("SELECT GET_LOCK(CONCAT('content_scan_',DATABASE()),4)")->fetch_row()[0];
        if (!$locked) throw new RuntimeException('Escaneo en curso');
        $signature=content_signature($conn);
        $row=$conn->query("SELECT payload FROM content_progress_cache WHERE id=1")->fetch_assoc();
        $old=$row?json_decode(gzuncompress($row['payload']),true,512,JSON_THROW_ON_ERROR):null;
        $r=content_scan($conn);
        if ($signature!==content_signature($conn)) throw new RuntimeException('Contenido en edición');
        if ($old) foreach ($r['books'] as $i=>$b) {
            if ($old['books'][$i]['file'] && !$b['file'] && $old['books'][$i]['valid']) {
                $old['stale']='Falta el JSON de '.$b['name'].' o no se puede interpretar. Se conservan las últimas cifras hasta el próximo escaneo correcto.';
                $old['issues']=$r['issues'];
                return $detail?$old:array_intersect_key($old,array_flip(['totals','scanned','stale']));
            }
        }
        $event=content_event($r,$old,$scope);
        $summary=['totals'=>$r['totals'],'scanned'=>$r['scanned']];
        $conn->begin_transaction();
        $transaction=true;
        if ($event) $conn->prepare('INSERT INTO content_progress_history (observed,details) VALUES (?,?)')->execute([$r['scanned'],content_pack($event)]);
        $conn->prepare('INSERT INTO content_progress_cache (id,signature,summary,payload) VALUES (1,?,?,?)
            ON DUPLICATE KEY UPDATE signature=VALUES(signature),summary=VALUES(summary),payload=VALUES(payload)')
            ->execute([$signature,content_pack($summary),gzcompress(content_pack($r),4)]);
        $conn->commit();
        content_publish_campaign($r);
        return $detail?$r:$summary;
    } catch (Throwable $e) {
        if ($transaction) $conn->rollback();
        error_log('Contenido bíblico · '.$e->getMessage());
        return ['stale'=>'Actualización pendiente. Reintenta el escaneo para obtener cifras actuales.']+($cached??[]);
    } finally {
        if ($locked) $conn->query("SELECT RELEASE_LOCK(CONCAT('content_scan_',DATABASE()))");
    }
}

function content_changed(mysqli $conn): void {
    // Record imports even when several edits occur between visits.
    try {
        content_schema($conn);
        $conn->query("UPDATE content_progress_cache SET signature='' WHERE id=1");
        content_report($conn,false,true);
    } catch (Throwable $e) { error_log('Contenido pendiente · '.$e->getMessage()); }
}

function content_history(mysqli $conn): array {
    $events=[];
    foreach ($conn->query('SELECT details FROM content_progress_history ORDER BY id DESC') as $row)
        $events[]=json_decode($row['details'],true,512,JSON_THROW_ON_ERROR);
    return $events;
}

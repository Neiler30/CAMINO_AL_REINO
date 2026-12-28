<?php
declare(strict_types=1);

function studio_templates(): array {
    // Categoría, arte, destino y textos de ejemplo. Nunca se activan al seleccionarlos.
    return [
        ['Nuevo capítulo','dispatch-scribe-v1','camino','Una historia por descubrir','Sigue el relato bíblico desde tu último nivel. Lee cada explicación y descubre cómo se conectan los pasajes.'],
        ['Evento','events/genesis-garden-v1','eventos','¡El jardín te espera!','Consulta los eventos del Reino, descubre sus retos y revisa cuánto tiempo tienes para participar.'],
        ['Recompensas','vault/chamber','premios','Tus tesoros del Reino','Visita la Cámara de Tesoros y descubre qué puedes abrir con tus llaves.'],
        ['Guía de juego','dispatch-guides-v1','guide','Tu guía para el Camino','¿Tienes dudas sobre las estrellas o los desafíos de sabiduría? Los guías te acompañan paso a paso.'],
        ['Clanes','clans/camp-v1','clanes','Un camino en compañía','Encuentra un clan o reúne a tus amigos y funda el tuyo.'],
        ['Clasificación','ranking/hall-v1','ranking','El Salón de la Fama','Consulta tu posición y descubre cuántos puntos te separan del siguiente rango.'],
        ['Novedades','dispatch-book-v1','news','Lo nuevo del Reino','Consulta los cambios recientes y descubre qué ha llegado al juego.'],
        ['Mantenimiento','dispatch-dove-v1','close','Pausa de mantenimiento','Estamos preparando mejoras para el juego. Termina tu partida antes de la pausa y vuelve más tarde.']
    ];
}

function studio_date(string $value): ?string {
    if ($value==='') return null;
    $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,new DateTimeZone('America/Bogota'));
    if (!$date || $date->format('Y-m-d\TH:i')!==$value) throw new InvalidArgumentException('Revisa la fecha y la hora.');
    return $date->format('Y-m-d H:i:s');
}

function studio_art(string $path, ?array $upload): string {
    if (!$upload || $upload['error']===UPLOAD_ERR_NO_FILE) {
        if ($path!=='' && ($path!==modal_image($path) || strlen($path)>255)) {
            throw new InvalidArgumentException('Elige una portada o usa una URL de imagen válida de hasta 255 caracteres.');
        }
        return $path;
    }
    if ($upload['error']!==UPLOAD_ERR_OK || $upload['size']>1048576 || !is_uploaded_file($upload['tmp_name'])) {
        throw new InvalidArgumentException('No se recibió la portada. Elige otra imagen más ligera.');
    }
    $size=@getimagesize($upload['tmp_name']);
    if (!$size || $size[2]!==IMAGETYPE_WEBP || max($size[0],$size[1])>1440) {
        throw new InvalidArgumentException('La portada debe ser una imagen WebP optimizada.');
    }
    $dir='imgs/mobile/notices/';
    $root=dirname(__DIR__,2).'/';
    $path=$dir.hash_file('sha256',$upload['tmp_name']).'.webp';
    if (!is_dir($root.$dir) && !mkdir($root.$dir,0755,true) && !is_dir($root.$dir)) throw new RuntimeException('Directorio de portadas');
    if (!is_file($root.$path) && !move_uploaded_file($upload['tmp_name'],$root.$path)) throw new RuntimeException('Guardado de portada');
    return $path;
}

function studio_save(mysqli $db, array $data, ?array $upload, ?int &$savedId=null): string {
    $id=(int)($data['id']??0);
    $revision=(int)($data['revision']??0);
    $title=trim($data['titulo']??'');
    $message=trim($data['mensaje']??'');
    $category=trim($data['category']??'') ?: 'Aviso del Reino';
    $mode=$data['modo_envio']??'login';
    $dest=$data['destination']??'close';
    $enabled=(int)(($data['activo']??'')==='1');
    if (!$title || !$message || mb_strlen($title)>160 || mb_strlen($message)>3000 || mb_strlen($category)>40) {
        throw new InvalidArgumentException('Completa el título y el mensaje respetando sus límites.');
    }
    if (!in_array($mode,['login','once'],true) || !isset(modal_destinations()[$dest])) throw new InvalidArgumentException('Revisa el destino y la frecuencia.');
    $event=null;
    if ($dest==='evento') {
        $event=(int)($data['evento_id']??0);
        $q=$db->prepare('SELECT id FROM eventos WHERE id=?');
        $q->execute([$event]);
        if (!$q->get_result()->num_rows) throw new InvalidArgumentException('Selecciona un evento existente.');
    }
    $start=studio_date($data['scheduled_at']??'');
    $end=studio_date($data['expires_at']??'');
    if ($end && ($end<=($start??'') || ($enabled && $end<=modal_now()))) {
        throw new InvalidArgumentException('El cierre debe ser posterior al inicio y estar en el futuro para publicar.');
    }
    $image=studio_art(trim($data['imagen']??''),$upload);
    $fields='titulo=?,mensaje=?,category=?,imagen=?,destination=?,evento_id=?,activo=?,modo_envio=?,scheduled_at=?,expires_at=?';
    $args=[$title,$message,$category,$image,$dest,$event,$enabled,$mode,$start,$end];
    if ($id) {
        $stmt=$db->prepare("UPDATE modales_globales SET $fields,revision=revision+1 WHERE id=? AND revision=?");
        $args[]=$id;
        $args[]=$revision;
    } else {
        $stmt=$db->prepare("INSERT INTO modales_globales SET $fields");
    }
    $stmt->execute($args);
    studio_changed($stmt);
    $savedId=$id?: (int)$stmt->insert_id;
    if (!$enabled) return 'Aviso guardado sin publicar.';
    return $start>modal_now() ? 'Modal programado.' : 'Modal activo en Inicio.';
}

function studio_changed(mysqli_stmt $stmt): void {
    if ($stmt->affected_rows!==1) throw new InvalidArgumentException('Este aviso cambió desde que lo abriste. Recarga antes de continuar.');
}

function studio_action(mysqli $db, array $data): string {
    $id=(int)$data['id'];
    $version=(int)$data['revision'];
    $op=$data['action'];
    if ($op==='delete') {
        $db->begin_transaction();
        try {
            $q=$db->prepare('DELETE FROM modales_globales WHERE id=? AND revision=?');
            $q->execute([$id,$version]);
            studio_changed($q);
            $db->prepare('DELETE FROM global_modal_seen WHERE modal_id=?')->execute([$id]);
            $db->commit();
            return 'Modal eliminado.';
        } catch(Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }
    if (!in_array($op,['pause','enable'],true)) throw new InvalidArgumentException('Acción desconocida.');
    $enable=(int)($op==='enable');
    $q=$db->prepare('UPDATE modales_globales SET activo=?,revision=revision+1 WHERE id=? AND revision=? AND (?=0 OR expires_at IS NULL OR expires_at>?)');
    $q->execute([$enable,$id,$version,$enable,modal_now()]);
    studio_changed($q);
    return $enable?'Aviso habilitado según su vigencia.':'Aviso pausado.';
}

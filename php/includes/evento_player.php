<?php
require_once __DIR__ . '/event_rewards.php';

function event_player_escape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function event_player_view(array $event, string $prefix = '', ?int $now = null, array $items = []): array {
    $now = $now ?? time();
    $type = (string)($event['tipo'] ?? 'libro');
    if ($type === 'diario') $type = 'diarios';
    $config = evento_resolve_config($type, evento_decode_config($event['configuracion'] ?? '{}'));
    $payload = evento_build_banner_payload($event, ['asset_prefix' => $prefix . 'imgs/assets_events']);
    $start = (int)($event['event_start_ts'] ?? strtotime($event['fecha_inicio'] ?? ''));
    $end = (int)($event['event_end_ts'] ?? strtotime($event['fecha_fin'] ?? ''));
    $state = empty($event['activo']) ? 'paused' : ($end <= $now ? 'ended' : ($start > $now ? 'future' : 'live'));
    $themes = [
        'libro' => ['Historias de la Biblia', 'Cada historia, un nuevo descubrimiento.', 'bible', 'camino.php', 'Ir al Camino', 'imgs/mobile/kingdom-scene-v2.webp'],
        'racha' => ['Un paso cada día', 'Las grandes aventuras se construyen día a día.', 'heart', 'camino.php', 'Seguir mi camino', 'imgs/mobile/kingdom-scene-v2.webp'],
        'recompensas' => ['Tesoros del Reino', 'Descubre lo que te espera en esta celebración.', 'gift', 'rewards.php', 'Ver mis premios', 'imgs/mobile/clans/camp-v1.webp'],
        'conocimiento' => ['Desafío de sabiduría', 'Una oportunidad para recordar lo que has aprendido.', 'bible', 'camino.php', 'Ir al Camino', 'imgs/mobile/kingdom-scene-v2.webp'],
        'diarios' => ['Una aventura cada día', 'Siempre hay una nueva razón para volver.', 'events', 'camino.php', 'Ir al Camino', 'imgs/mobile/clans/camp-v1.webp'],
        'clanes' => ['Juntos en la aventura', 'Comparte el camino con tus compañeros de clan.', 'clan', 'clanes.php', 'Ir a mi clan', 'imgs/mobile/clans/camp-v1.webp'],
    ];
    $theme = $themes[$type] ?? $themes['libro'];
    $isGenesis = $type === 'libro' && preg_match('/g[eé]nesis|ed[eé]n|creaci[oó]n/iu', (string)$event['nombre']);
    $background = (string)($event['fondo'] ?? '');
    // Replace this legacy test illustration visually without changing the admin's stored settings.
    $genesisArt = $isGenesis && ($background === '' || $background === 'evento-bg-20260421-042306-6aea96b7');
    $art = $genesisArt ? $prefix . 'imgs/mobile/events/genesis-garden-v1.webp' : ($background !== '' ? $payload['background_url'] : $prefix . $theme[5]);
    $relativeArt = preg_replace('#^(\.\./)+#', '', $art);
    if (str_starts_with($relativeArt, 'imgs/')) $art = $prefix . $relativeArt;
    $artPath = realpath(__DIR__ . '/../../' . rawurldecode(preg_replace('#^(\.\./)+#', '', $art)));
    if (!$artPath || !is_file($artPath)) $art = $prefix . $theme[5];
    $character = '';
    if (!empty($event['personaje'])) {
        $candidate = $payload['character_url'];
        $candidatePath = realpath(__DIR__ . '/../../' . rawurldecode(preg_replace('#^(\.\./)+#', '', $candidate)));
        if ($candidatePath && is_file($candidatePath)) $character = $candidate;
    }
    $actor=(string)($event['personaje']??'');
    if(str_starts_with($actor,'cast:')){
        $sprite=ev_characters()[substr($actor,5)]??null;
        $character=$sprite?$prefix.$sprite['still']:'';
    }elseif(str_starts_with($actor,'art:')){
        $path='imgs/assets_events/'.substr($actor,4);
        $character=preg_match('~^imgs/assets_events/[a-z]+/[a-zA-Z0-9_-]+\\.(webp|png)$~D',$path)&&is_file(__DIR__.'/../../'.$path)?$prefix.$path:'';
    }
    $delivery=$config['delivery']??'info';
    $target=isset(EV_TARGETS[$config['target']??''])?$config['target']:$theme[3];
    $rewards = [];
    foreach (['bonus_xp'=>['Experiencia','imgs/xp-ui.webp'], 'puntos'=>['Puntos','imgs/puntos-ui.webp'], 'premio'=>['Sabiduría','imgs/sabiduria-ui.webp'], 'cofres'=>['Cofres','imgs/mobile/daily/chest-closed-v1.webp']] as $key=>$meta) {
        if ((float)($config[$key] ?? 0) > 0) $rewards[] = ['label'=>$meta[0], 'value'=>($key === 'bonus_xp' ? '×' : '') . evento_format_value($config[$key]), 'icon'=>$prefix . $meta[1]];
    }
    if($delivery!=='info'){
        $rewards=[];
        foreach(ev_bundle($config) as $k=>$v){
            if($k==='companion'){
                $c=ev_characters()[$v]??null;
                if($c)$rewards[]=['label'=>$c['name'],'value'=>'1','icon'=>$prefix.$c['portrait']];
            }else{
                [$name,$icon]=EV_WALLET[$k]??[$items[$k]['name']??$k,$items[$k]['icon']??'imgs/mobile/stories/'.$k.'-v1.webp'];
                $rewards[]=['label'=>$name,'value'=>$v,'icon'=>$prefix.$icon];
            }
        }
    }
    $facts = [];
    foreach (['tiempo'=>['Duración de lectura','min'], 'dias'=>['Racha propuesta','días'], 'preguntas'=>['Preguntas',''], 'misiones'=>['Misiones',''], 'meta'=>['Meta del clan','puntos']] as $key=>$meta) {
        if ($delivery==='info' && (float)($config[$key] ?? 0) > 0) $facts[] = ['label'=>$meta[0], 'value'=>evento_format_value($config[$key]) . ' ' . $meta[1]];
    }
    return [
        'id'=>(int)$event['id'], 'name'=>(string)$event['nombre'], 'type'=>$type,
        'state'=>$state, 'state_label'=>['live'=>'En curso','future'=>'Próximamente','ended'=>'Finalizado','paused'=>'En pausa'][$state],
        'start'=>$start, 'end'=>$end, 'now'=>$now, 'dates'=>[$event['fecha_inicio'],$event['fecha_fin']],
        'eyebrow'=>$config['eyebrow']??($isGenesis ? 'Donde todo comienza' : $theme[0]),
        'delivery'=>$delivery,'task'=>ev_task($config),'chests'=>(int)($config['cofres']??0),'rarity'=>$config['rareza']??'',
        'size'=>min(120,max(40,(int)($config['size']??100))),'position'=>min(85,max(15,(int)($config['position']??50))),
        'focus'=>min(100,max(0,(int)($config['focus']??48))),
        'description'=>$config['description']??($isGenesis ? 'Vuelve al principio. Descubre las historias del primer libro de la Biblia.' : $theme[1]),
        'art'=>$art, 'art_small'=>$genesisArt ? $prefix . 'imgs/mobile/events/genesis-garden-small-v1.webp' : null, 'character'=>$character,
        'icon'=>$prefix . 'imgs/mobile/icons/' . $theme[2] . '-v1.webp',
        'target'=>$prefix . $target, 'cta'=>$config['cta']??(isset($config['target'])?EV_TARGETS[$target]:$theme[4]), 'rewards'=>$rewards, 'facts'=>$facts,
        'detail'=>$prefix . 'eventos/evento_detalle.php?id=' . (int)$event['id'],
    ];
}

function event_player_reward_strip(array $view): void { ?>
    <ul class="event-prizes" aria-label="Premios anunciados">
    <?php foreach ($view['rewards'] as $reward): ?>
        <li><img src="<?= event_player_escape($reward['icon']) ?>" alt="" width="46" height="46"><span><strong><?= event_player_escape($reward['value']) ?></strong><small><?= event_player_escape($reward['label']) ?></small></span></li>
    <?php endforeach; ?>
    </ul>
<?php }

function event_player_card(array $view, bool $detail = false, bool $first = false): void { ?>
    <article class="event-adventure<?= $detail ? ' is-detail' : '' ?>" data-event-state="<?= $view['state'] ?>" data-start="<?= $view['start'] ?>" data-end="<?= $view['end'] ?>" data-now="<?= $view['now'] ?>">
        <div class="event-landscape" style="--ev-focus:<?=$view['focus']?>%;--ev-left:<?=$view['position']?>%;--ev-scale:<?=$view['size']/100?>">
            <img class="event-landscape-art" src="<?= event_player_escape($view['art']) ?>" <?php if ($view['art_small']): ?>srcset="<?= event_player_escape($view['art_small']) ?> 480w, <?= event_player_escape($view['art']) ?> 960w" sizes="(max-width:480px) calc(100vw - 32px), 448px"<?php endif; ?> alt="" width="960" height="640" <?= $first ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
            <?php if ($view['character']): ?><img class="event-character" src="<?= event_player_escape($view['character']) ?>" alt="" width="240" height="300" <?= $first ? '' : 'loading="lazy"' ?> decoding="async"><?php endif; ?>
            <div class="event-ribbons"><span class="event-live"><i aria-hidden="true"></i><span data-state-label><?= event_player_escape($view['state_label']) ?></span></span><span class="event-time" data-countdown><?= $view['state'] === 'future' ? 'Abre pronto' : ($view['state'] === 'live' ? 'Tiempo limitado' : event_player_escape($view['state_label'])) ?></span></div>
            <div class="event-world-title"><small><?= event_player_escape($view['eyebrow']) ?></small><<?= $detail ? 'h1' : 'h2' ?>><?= event_player_escape($view['name']) ?></<?= $detail ? 'h1' : 'h2' ?>></div>
        </div>
        <div class="event-adventure-body">
            <p class="event-description"><?= event_player_escape($view['description']) ?></p>
            <?php if ($view['rewards']): ?><div class="event-prize-heading"><span><?= $view['delivery']==='info'?'Premios anunciados':($view['chests']?'Contenido total · '.$view['chests'].' '.($view['chests']===1?'cofre':'cofres').($view['rarity']?' · '.event_player_escape($view['rarity']):''):'Premios del evento') ?></span><?php if ($detail): ?><button type="button" data-event-sheet="rewards" aria-label="Información sobre las recompensas">i</button><?php endif; ?></div><?php event_player_reward_strip($view); ?><?php endif; ?>
            <?php if ($view['delivery']!=='info'): ?><p class="event-reward-note"><?=event_player_escape($view['task'])?></p><?php endif; ?>
            <?php if (!$detail): ?><a data-gp-mark="event-<?= (int)$view['id'] ?>" class="event-primary" href="<?= event_player_escape($view['detail']) ?>"><span><?= $view['state'] === 'live' ? 'Explorar evento' : 'Ver lo que viene' ?></span><span aria-hidden="true">›</span></a><?php elseif ($view['delivery']==='info' && $view['rewards']): ?>
                <p class="event-reward-note">Evento informativo · Premios sin entrega activa</p>
            <?php endif; ?>
        </div>
    </article>
<?php }

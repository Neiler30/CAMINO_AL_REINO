<?php
session_start();
require __DIR__ . '/../php/includes/db.php';
require __DIR__ . '/../php/includes/auth.php';
require_once __DIR__ . '/../php/includes/achievements.php';
auth_require_admin($conn, '../index.php');
$error = '';
$catalog = character_catalog(true);
$tiers=character_rarities();
$testaments=['guia'=>'Guías','antiguo'=>'Antiguo Testamento','nuevo'=>'Nuevo Testamento'];
$goals=character_goals($conn,0);
$future=character_future_goals($conn,$catalog);
$grantable=array_filter($catalog,fn($c)=>$c['published']&&character_ready($c));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!identity_same_origin() || !hash_equals(identity_csrf(), $_POST['csrf'] ?? ''))
            throw new RuntimeException('Recarga la sesión.');
        if (($_POST['action'] ?? '') === 'grant') {
            $uid = identity_internal_id($conn, $_POST['player_id'] ?? '');
            $cid = $_POST['character_id'] ?? '';
            if (!$uid || !in_array($cid, array_column($grantable,'id'), true))
                throw new RuntimeException('Comprueba el ID de jugador y el personaje.');
            $q = $conn->prepare("INSERT IGNORE INTO user_characters(user_id,character_id,source) VALUES(?,?,'admin-event')");
            $q->bind_param('is', $uid, $cid);
            $q->execute();
            header('Location: characters?saved=1');
            exit;
        }
        $path = __DIR__ . '/../data/characters.json';
        $handle = fopen($path, 'c+');
        if (!$handle || !flock($handle, LOCK_EX))
            throw new RuntimeException('Catálogo ocupado.');
        $catalog = json_decode(stream_get_contents($handle), true, 512, JSON_THROW_ON_ERROR);
        $id = $_POST['id'] ?? '';
        if (!preg_match('/^[a-z][a-z0-9_-]{1,39}$/D', $id))
            throw new RuntimeException('ID inválido.');
        $index = array_search($id, array_column($catalog, 'id'), true);
        $new = $index === false;
        if (($new && ($_POST['original']??'')!=='') || (!$new && ($_POST['original']??'')!==$id))
            throw new RuntimeException('El identificador es permanente y único.');
        $c = $new ? ['id' => $id, 'period' => 4200, 'breath' => .004, 'times' => [2300, 550, 110, 700, 600, 350, 400, 1400]] : $catalog[$index];
        $c['rarity']=$_POST['rarity']??'';
        $c['testament']=$_POST['testament']??'';
        if(!isset($tiers[$c['rarity']],$testaments[$c['testament']]))throw new RuntimeException('Clasificación inválida.');
        $c['roles']??=['playable'];
        $c['voice']??=['status'=>'sin grabar'];
        $c['references']=array_values(array_filter(array_map('trim',explode(';',mb_substr($_POST['references']??'',0,600)))));
        if(!$c['references']&&$c['testament']!=='guia')throw new RuntimeException('Incluye referencias bíblicas.');
        foreach (['name','title','bio','category','personality','pack','story'] as $key) {
            $c[$key] = trim($_POST[$key] ?? '');
            if (!$c[$key] || mb_strlen($c[$key]) > ($key==='story'?1200:($key==='bio'?400:80)))
                throw new RuntimeException('Completa nombre, virtud y descripción.');
        }
        $c['order'] = max(0, (int) ($_POST['order'] ?? 0));
        foreach (['published', 'initial', 'special'] as $key)
            $c[$key] = isset($_POST[$key]);
        $fixed=isset($goals[$id])||in_array($c['requirement']['type']??'',['milestone','treasure'],true);
        if($fixed)$c['initial']=false;
        if(!$fixed){
        $type = $_POST['requirement_type'] ?? 'level';
        if (!in_array($type, ['level', 'stars', 'wisdom', 'reward', 'event']))
            throw new RuntimeException('Requisito inválido.');
        $c['requirement'] = ['type' => $type, 'value' => max(1, (int) ($_POST['requirement_value'] ?? 1)), 'label' => mb_substr(trim($_POST['requirement_label'] ?? ''), 0, 160)];
        }
        foreach(['still','portrait','idle'] as $key){
            $asset=trim($_POST[$key]??'');
            if($asset!==''&&!preg_match('~^imgs/mobile/[a-zA-Z0-9_/-]+\.(webp|png)$~D',$asset))
                throw new RuntimeException('Ruta de recurso inválida.');
            $c['assets'][$key]=$asset;
        }
        $c['assets']['thumbnail']=$c['assets']['portrait'];
        $issues=character_resources($c);
        if($issues&&($c['published']||$c['initial']||(!$new&&character_ready($catalog[$index]))))
            throw new RuntimeException(implode(' · ',$issues));
        if($c['initial']&&!$c['published'])throw new RuntimeException('Un personaje inicial debe estar publicado.');
        $c['production']=!$issues?'ready':(count($issues)===3?'pending':'production');
        if (!$new && $catalog[$index]['initial'] && !$c['initial']) {
            $q = $conn->prepare("INSERT IGNORE INTO user_characters(user_id,character_id,source) SELECT id,?,'initial-retained' FROM users");
            $q->bind_param('s', $id);
            $q->execute();
        }
        if ($new)
            $catalog[] = $c;
        else
            $catalog[$index] = $c;
        usort($catalog, fn($a, $b) => $a['order'] <=> $b['order']);
        $encoded = json_encode($catalog, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, $encoded);
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        header('Location: characters?saved=1');
        exit;
    } catch (Throwable $e) {
        if (isset($handle) && is_resource($handle)) {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
        $error = $e->getMessage();
    }
}
$blank = ['id' => '', 'name' => '', 'title' => '', 'bio' => '', 'order' => count($catalog), 'initial' => false, 'published' => false, 'special' => false, 'requirement' => ['type' => 'level', 'value' => 1, 'label' => ''], 'assets' => ['still' => '', 'portrait' => '', 'idle' => '']];
$blank+=['rarity'=>'common','testament'=>'antiguo','category'=>'','personality'=>'','pack'=>'','story'=>'','references'=>[]];
$counts=['Publicado'=>0,'En producción'=>0,'Pendiente'=>0,'Listo sin publicar'=>0];
$resources=[];$states=[];
foreach($catalog as $ch){
    $issues=character_resources($ch);$resources[$ch['id']]=$issues;
    $state=$issues?(count($issues)===3?'Pendiente':'En producción'):($ch['published']?'Publicado':'Listo sin publicar');
    $states[$ch['id']]=$state;$counts[$state]++;
}
$editing=$_GET['id']??null;
$filtered=array_filter($catalog,function($ch)use($states){
    foreach(['rarity','testament','pack','status'] as $k)
        if(!empty($_GET[$k])&&$_GET[$k]!==($k==='status'?$states[$ch['id']]:$ch[$k]))return false;
    return empty($_GET['q'])||mb_stripos($ch['name'],$_GET['q'])!==false;
});
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Personajes · Administración</title>
    <link rel="stylesheet" href="css/admin-shell.css?v=2">
    <link rel="stylesheet" href="css/admin-workspace.css?v=2">
    <link rel="stylesheet" href="css/design-studio.css?v=1">
    <link rel="stylesheet" href="../css/companions.css?v=2">
    <link rel="stylesheet" href="css/collection.css?v=1">
</head>

<body class="admin-app">
    <div class="wrapper"><?php include __DIR__ . '/includes/navigation.php'; ?>
        <div id="content">
            <nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-controls="sidebar"
                    aria-expanded="false" aria-label="Abrir menú">☰</button>
                <h1 class="page-title">Personajes</h1>
            </nav><?php include __DIR__ . '/includes/toolbar.php'; ?>
            <main id="admin-workspace" class="studio">
                <?php if($editing===null): ?><header class="studio-intro"><img src="../imgs/mobile/icons/profile-v1.webp" width="90" alt="">
                    <div><small>COMPAÑEROS DEL REINO</small>
                        <h1>Colección</h1>
                        <p><?= count($catalog) ?> registrados · <?= count($grantable) ?> disponibles para pruebas</p><a
                            href="design-studio#animation">Revisar animaciones en el estudio →</a>
                    </div>
                </header><?php endif; ?>
                <?php if ($error): ?>
                    <p role="alert"><?= admin_escape($error) ?></p><?php elseif (isset($_GET['saved'])): ?>
                    <p class="notice" role="status">Catálogo guardado. Los personajes adquiridos permanecen en las cuentas.
                    </p><?php endif; ?>
                <?php if($editing===null): ?><div class="cast-counts">
                    <?php foreach($counts as $label=>$n): ?><b><?= $label ?> · <?= $n ?></b><?php endforeach; ?>
                </div>
                <div class="cast-counts">
                    <?php foreach($tiers as $key=>$t): ?><a class="companion-tier" style="--edge:<?= $t['color'] ?>;--ink:<?= $t['ink'] ?>" href="?rarity=<?= $key ?>"><img class="tier-emblem" width="32" height="32" alt="" src="../<?= admin_escape($t['icon']) ?>"><?= $t['name'].' · '.count(array_filter($catalog,fn($ch)=>$ch['rarity']===$key)) ?></a><?php endforeach; ?>
                    <?php foreach($testaments as $k=>$title): ?><a href="?testament=<?= $k ?>"><?= $title.' · '.count(array_filter($catalog,fn($ch)=>$ch['testament']===$k)) ?></a><?php endforeach; ?>
                </div>
                <section class="cast-grant"><details>
                    <summary>Conceder un personaje</summary>
                    <p>Para premios de eventos y concesiones especiales. No cambia el personaje equipado ni las
                        estadísticas.</p>
                    <form method="post" class="studio-form"><input type="hidden" name="csrf"
                            value="<?= identity_csrf() ?>"><input type="hidden" name="action" value="grant"><label>ID
                            público del jugador<input name="player_id" pattern="[0-9]{8}" maxlength="8"
                                inputmode="numeric" required></label><label>Personaje<select
                                name="character_id"><?php foreach ($grantable as $item): ?>
                                    <option value="<?= admin_escape($item['id']) ?>"><?= admin_escape($item['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select></label><button type="submit">Añadir a su colección</button>
                    </form>
                </details></section>
                <form class="cast-filter">
                    <input name="q" placeholder="Nombre" aria-label="Nombre" value="<?= admin_escape($_GET['q']??'') ?>">
                    <?php foreach(['pack'=>['Pack',array_combine(array_column($catalog,'pack'),array_column($catalog,'pack'))],'rarity'=>['Rareza',array_map(fn($t)=>$t['name'],$tiers)],'testament'=>['Testamento',$testaments],'status'=>['Estado',array_combine(array_keys($counts),array_keys($counts))]] as $key=>[$title,$choices]): ?>
                    <select name="<?= $key ?>" aria-label="<?= $title ?>"><option value=""><?= $title ?></option>
                     <?php foreach($choices as $value=>$label): ?><option value="<?= admin_escape((string)$value) ?>" <?= ($_GET[$key]??'')===$value?'selected':'' ?>><?= admin_escape($label) ?></option><?php endforeach; ?>
                    </select><?php endforeach; ?>
                    <button>Filtrar</button><a href="?">Ver todos</a><a href="?id=">＋ Añadir</a>
                </form>
                <p><?= count($filtered) ?> fichas · Abre una para probar la animación y editar sus datos.</p>
                <div class="cast-list">
                <?php foreach($filtered as $ch):
                    $id=$ch['id'];$issues=$resources[$id];$tier=$tiers[$ch['rarity']];$goal=$goals[$id]??null; ?>
                    <a href="?id=<?= urlencode($id) ?>" style="--edge:<?= $tier['color'] ?>;--ink:<?= $tier['ink'] ?>">
                        <?php if(!isset($issues['portrait'])): ?><img loading="lazy" src="../<?= admin_escape($ch['assets']['portrait']) ?>" width="68" height="68" alt=""><?php endif; ?>
                        <span><small><?= admin_escape($ch['pack'].' · '.$states[$id]) ?></small>
                        <strong><?= admin_escape($ch['name']) ?></strong>
                        <b class="cast-tier"><img class="tier-emblem" width="24" height="24" alt="" src="../<?= admin_escape($tier['icon']) ?>"><?= $tier['name'] ?></b>
                        <small><?= isset($future[$id])?'Campaña pendiente · ':'' ?><?= admin_escape($goal?($goal['active']?'Logro · ':'Pendiente · ').$goal['name']:$ch['requirement']['label']) ?></small>
                        <small><?= $issues?admin_escape(implode(' · ',$issues)):'✓ Retrato, cuerpo e idle' ?><?= isset($ch['assets']['walk'])?' · Marcha':'' ?></small></span>
                    </a>
                <?php endforeach; ?>
                </div>
                <?php else: ?>
                <a href="characters">‹ Volver al catálogo</a>
                <section class="cast-editor">
                    <?php foreach (array_merge($catalog, [$blank]) as $c):
                    if($editing!==$c['id'])continue;
                    $goal=$goals[$editing]??null;$linked=$goal||$c['requirement']['type']==='milestone'; ?>
                        <h2><?= admin_escape($c['name']?:'Añadir personaje') ?></h2>
                        <?php if($editing&&character_ready($c)): ?>
                        <div id="cast-preview" data-id="<?= admin_escape($editing) ?>"><img width="160" height="220" src="../<?= admin_escape($c['assets']['still']) ?>" alt=""><canvas hidden></canvas></div>
                        <script type="module">
                        import {IdleStage} from '../js/characters/idle.js?v=3';
                        const box=document.querySelector('#cast-preview'), stage=new IdleStage(box,<?= json_encode(['poster'=>'../'.$c['assets']['still'],'atlas'=>'../'.$c['assets']['idle'],'motion'=>$c],JSON_HEX_TAG) ?>);
                        stage.select(box.dataset.id);stage.setActive(true);
                        </script>
                        <?php endif; ?>
                        <p><?= admin_escape(implode(' · ',$resources[$editing]??[])) ?></p>
                        <p>Voz · <?= admin_escape($c['voice']['status']??'sin grabar') ?>. Despublicar conserva los personajes adquiridos.</p>
                            <form method="post" class="studio-form"><input type="hidden" name="csrf"
                                    value="<?= identity_csrf() ?>">
                                    <input type="hidden" name="original" value="<?= admin_escape($editing) ?>">
                                    <?php foreach(['rarity'=>['Rareza',array_map(fn($t)=>$t['name'],$tiers)],'testament'=>['Testamento',$testaments]] as $key=>[$label,$choices]): ?>
                                    <label><?= $label ?><select name="<?= $key ?>"><?php foreach($choices as $k=>$v): ?><option value="<?= $k ?>" <?= $c[$key]===$k?'selected':'' ?>><?= $v ?></option><?php endforeach; ?></select></label><?php endforeach; ?>
                                    <?php foreach(['pack'=>'Pack','category'=>'Categoría','personality'=>'Personalidad artística'] as $key=>$label): ?><label><?= $label ?><input name="<?= $key ?>" required maxlength="80" value="<?= admin_escape($c[$key]) ?>"></label><?php endforeach; ?>
                                    <label class="wide">Biografía<textarea name="story" required maxlength="1200"><?= admin_escape($c['story']) ?></textarea></label>
                                    <label class="wide">Referencias bíblicas<input name="references" value="<?= admin_escape(implode('; ',$c['references'])) ?>"></label>
                                    <label>ID estable<input required name="id"
                                        value="<?= admin_escape($c['id']) ?>" <?= $c['id'] ? 'readonly' : '' ?>
                                        pattern="[a-z][a-z0-9_-]{1,39}"></label><label>Nombre<input required name="name"
                                        maxlength="80" value="<?= admin_escape($c['name']) ?>"></label><label>Virtud<input
                                        required name="title" maxlength="80"
                                        value="<?= admin_escape($c['title']) ?>"></label><label>Orden<input name="order"
                                        type="number" min="0" value="<?= $c['order'] ?>"></label><label
                                    class="wide">Historia breve<textarea required name="bio"
                                        maxlength="400"><?= admin_escape($c['bio']) ?></textarea></label>
                                <?php foreach (['initial' => 'Inicial', 'special' => 'Especial', 'published' => 'Publicado'] as $key => $label): ?><label><span><input
                                                type="checkbox" <?= $linked&&$key==="initial"?"disabled":"" ?> name="<?= $key ?>" <?= $c[$key] ? 'checked' : '' ?>>
                                            <?= $label ?></span></label><?php endforeach; ?>
                                <?php if($linked): ?>
                                <p class="wide"><?= admin_escape($goal?'Logro V2 · '.$goal['name'].' · '.$goal['description'].' '.($goal['pending_reason']??''):'Meta de colección V2 · '.$c['requirement']['label']) ?></p>
                                <?php else: ?>
                                <label>Tipo de requisito<select
                                        name="requirement_type"><?php foreach (['level' => 'Nivel alcanzado', 'stars' => 'Estrellas acumuladas', 'wisdom' => 'Sabiduría actual', 'reward' => 'Premio reclamado (ID)', 'event' => 'Evento · concesión manual'] as $key => $label): ?>
                                            <option value="<?= $key ?>" <?= $c['requirement']['type'] === $key ? 'selected' : '' ?>>
                                                <?= $label ?>
                                            </option><?php endforeach; ?>
                                    </select></label><label>Objetivo /
                                    ID<input type="number" min="1" name="requirement_value"
                                        value="<?= (int) $c['requirement']['value'] ?>"></label><label>Texto para el
                                    jugador<input name="requirement_label" required maxlength="160"
                                        value="<?= admin_escape($c['requirement']['label']) ?>"></label>
                                <?php endif; ?>
                                <?php foreach (['still' => 'Cuerpo completo / perfil', 'portrait' => 'Avatar / miniatura', 'idle' => 'Atlas idle 1280 × 880'] as $key => $label): ?><label
                                        class="wide"><?= $label ?><input name="<?= $key ?>"
                                            value="<?= admin_escape($c['assets'][$key]) ?>"
                                            placeholder="imgs/mobile/characters/personaje-<?= $key ?>-v1.webp"></label><?php endforeach; ?><button
                                    type="submit">Guardar personaje</button>
                            </form>
                        <?php endforeach; ?>
                </section><?php endif; ?>
            </main>
        </div>
    </div>
    <script src="js/admin-shell.js?v=2" defer></script>
</body>

</html>

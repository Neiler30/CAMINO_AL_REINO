<?php
declare(strict_types=1);
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/campaign.php';
require_once __DIR__.'/../php/includes/journey.php';
require_once __DIR__.'/../php/includes/wisdom.php';
require_once __DIR__.'/includes/sections.php';
auth_require_admin($conn,'../index.php');
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private, no-store');
$uid=(int)$_SESSION['user_id'];
$cfg=campaign_settings($conn);
$guides=campaign_guides();
$notice=$_SESSION['guide_notice']??'';
unset($_SESSION['guide_notice']);
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!campaign_csrf_ok()){http_response_code(403);exit('Sesión no válida.');}
    $action=$_POST['action']??'';
    if($action==='save'){
        $cfg['flags']['tutorials']=isset($_POST['enabled']);
        foreach(array_keys($cfg['guides']) as $key)$cfg['guides'][$key]=isset($_POST['guides'][$key]);
        try{
            campaign_publish($conn,$cfg,(int)($_POST['revision']??0));
            $_SESSION['guide_notice']='Ajustes publicados. Se aplicarán al volver a entrar en Camino.';
        }catch(InvalidArgumentException $e){$_SESSION['guide_notice']=$e->getMessage();}
    }elseif($action==='all'||(is_string($action)&&isset($guides[$action]))){
        $conn->begin_transaction();
        try{
            foreach($guides as $key=>$guide)if($action==='all'||$key===$action)campaign_reset($conn,$uid,$key);
            $conn->commit();
        }catch(Throwable $e){$conn->rollback();throw $e;}
        $_SESSION['guide_notice']='Reinicio guardado solo en tu cuenta. Se conservan los niveles, el progreso y la introducción.';
    }else{http_response_code(400);exit;}
    header('Location: guides',true,303);
    exit;
}
$states=campaign_states($conn,$uid);
$labels=['not_started'=>'Pendiente','in_progress'=>'En curso','completed'=>'Completado','skipped'=>'Omitido'];

$catalog=journey_catalog();
wisdom_map($conn,$catalog);
$special=campaign_first_wisdom($catalog);
$csrf='<input type="hidden" name="csrf" value="'.admin_escape(identity_csrf()).'">';
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Tutoriales y guía de Peregrino · Camino al Reino</title>
    <link rel="stylesheet" href="css/admin-shell.css?v=2">
    <link rel="stylesheet" href="css/admin-workspace.css?v=2">
    <link rel="stylesheet" href="css/cinematics.css?v=3">
    <script src="js/admin-shell.js?v=2" defer></script>
</head>

<body class="admin-app" data-admin-page="guides">
    <div class="wrapper">
        <?php include __DIR__.'/includes/navigation.php';?>
        <div id="content">
            <nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-controls="sidebar"
                    aria-expanded="false" aria-label="Abrir menú">☰</button>
                <h1 class="page-title">Tutoriales y guía de Peregrino</h1>
            </nav>
            <?php include __DIR__.'/includes/toolbar.php';?>
            <main id="admin-workspace" class="cinema-admin">
                <?php if($notice):?><p role="status"><?= admin_escape($notice) ?></p><?php endif;?>
                <section>
                    <h2>Acompañamiento en el Camino</h2>
                    <p>Estos ajustes afectan a todos los jugadores. La música y el volumen de voz se comparten con las
                        <a href="cinematics#cinema-settings">cinemáticas</a>.</p>
                    <form method="post"><?= $csrf ?>
                        <input type="hidden" name="revision" value="<?= $cfg['revision'] ?>">
                        <div class="cinema-flags">
                            <label><input type="checkbox" name="enabled"
                                    <?= $cfg['flags']['tutorials']?'checked':'' ?>>Tutoriales contextuales</label>
                            <label><input type="checkbox" name="guides[voice]"
                                    <?= $cfg['guides']['voice']?'checked':'' ?>>Voz del guía</label>
                            <?php foreach($guides as $key=>$g):?>
                            <label><input type="checkbox" name="guides[<?= $key ?>]"
                                    <?= $cfg['guides'][$key]?'checked':'' ?>><?= admin_escape($g['name']) ?></label>
                            <?php endforeach;?>
                        </div>
                        <p></p><button name="action" value="save">Guardar ajustes</button>
                    </form>
                </section>
                <section>
                    <h2>Probar en el mapa</h2>
                    <?php define("CAMPAIGN_ADMIN_PREVIEW",true);include __DIR__."/includes/campaign-narrator.php";?>
                    <p>Las vistas previas funcionan aunque el tutorial esté desactivado. Puedes probar el enfoque,
                        repetir el audio y cambiar el tamaño de la pantalla. Tocar el nivel o cerrar la guía te devuelve
                        aquí sin iniciar una partida.</p>
                    <div class="cinema-clips">
                        <?php foreach($guides as $key=>$g):
$clip=campaign_track($g['id'],$narrator);$file=$clip['src'];$available=campaign_audio_available($clip);
$g=campaign_narration($g,$narrator);
$level=$g['condition']==='first_entry'?1:$special;?>
                        <article>
                            <img src="../imgs/mobile/<?= $g['effect']==='wisdom'?'icons/wisdom-bolt-v1.svg':'world/level-book-v1.svg' ?>"
                                alt="" width="54" height="54">
                            <strong><?= admin_escape($g['name']) ?></strong>
                            <small><?= $level?'Nivel '.$level:'Sin desafío publicado' ?> ·
                                <?= $cfg['flags']['tutorials']&&$cfg['guides'][$key]?'Activo':'Desactivado' ?></small>
                            <form method="post" action="../camino">
                                <?= $csrf.$previewField ?>
                                <button name="campaign_preview" value="<?= $key ?>" <?= $level?'':'disabled' ?>>Probar
                                    guía y enfoque</button>
                            </form>
                            <small><?= admin_escape(basename($file)) ?> ·
                                <?= $available?number_format($clip['duration'],2,',','').' s':'Solo texto' ?></small>
                            <?php if($available):?><audio preload="metadata" controls
                                src="../<?= admin_escape($file) ?>"></audio><?php endif;?>
                            <details>
                                <summary>Ver narración</summary>
                                <p><?= admin_escape(implode(' ',$g['pages'])) ?></p>
                            </details>
                        </article>
                        <?php endforeach;?>
                    </div>
                </section>
                <section>
                    <h2>Mi cuenta</h2>
                    <p>El reinicio permite volver a ver la guía al llegar al nivel correspondiente. Para probar un nivel
                        bloqueado utiliza la vista previa.</p>
                    <form method="post" class="cinema-reset"
                        onsubmit="return confirm('¿Reiniciar los tutoriales seleccionados solo en tu cuenta?')">
                        <?= $csrf ?>
                        <?php foreach($guides as $key=>$g):?>
                        <button name="action" value="<?= $key ?>">Reiniciar · <?= admin_escape($g['name']) ?>
                            (<?= $labels[$states[$key]['status']??'not_started'] ?>)</button>
                        <?php endforeach;?>
                        <button name="action" value="all">Reiniciar todos mis tutoriales</button>
                    </form>
                </section>
            </main>
        </div>
    </div>
    <script>
    const clips = document.querySelectorAll('.cinema-clips audio');
    clips.forEach(clip => clip.onplay = () => clips.forEach(other => {
        if (other !== clip) other.pause();
    }));
    </script>
</body>

</html>
<?php
declare(strict_types=1);
require __DIR__.'/../php/includes/db.php';
require_once __DIR__.'/../php/includes/campaign.php';
require_once __DIR__.'/includes/sections.php';
auth_require_admin($conn,'../index.php');
header_remove('Access-Control-Allow-Origin');
header('Cache-Control: private, no-store');
$uid=(int)$_SESSION['user_id'];
$notice=$_SESSION['cinema_notice']??'';
unset($_SESSION['cinema_notice']);
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!campaign_csrf_ok()){http_response_code(403);exit('Sesión no válida.');}
    $action=$_POST['action']??'';
    try{
        switch($action){
            case 'save':
                campaign_save_settings($conn,$_POST);
                $notice='Cambios publicados. Se aplicarán al volver a entrar en Camino.';
                break;
            case 'opening':
            case 'first_level':
                campaign_reset($conn,$uid,$action);
                $notice='Reinicio guardado solo para tu cuenta.';
                break;
            case 'test':
                if(isset($_POST['enabled']))$_SESSION['campaign_test_user']=$uid;
                else unset($_SESSION['campaign_test_user']);
                $notice='Modo de pruebas actualizado para esta sesión.';
                break;
            default:throw new InvalidArgumentException('Acción no válida.');
        }
        $_SESSION['cinema_notice']=$notice;
        header('Location: cinematics'.($action==='save'?'':'#pruebas'),true,303);
        exit;
    }catch(InvalidArgumentException $e){$error=$e->getMessage();}
}
$cfg=campaign_settings($conn);

$official=array_column(campaign_defaults()['opening']['lines'],null,'id');
$testing=($_SESSION['campaign_test_user']??0)===$uid;
$states=campaign_states($conn,$uid);
$cast=array_filter(character_catalog(),fn($item)=>$item['published']);
$csrf='<input type="hidden" name="csrf" value="'.admin_escape(identity_csrf()).'">';
$labels=['not_started'=>'Sin iniciar','in_progress'=>'En curso','completed'=>'Completada','skipped'=>'Omitida'];
function cinema_field(string $label,string $name,string $value,int $limit):void{?>
<label><?= admin_escape($label) ?><input type="text" required name="<?= admin_escape($name) ?>"
        value="<?= admin_escape($value) ?>" maxlength="<?= $limit ?>"></label>
<?php } ?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Introducciones y cinemáticas · Camino al Reino</title>
    <link rel="stylesheet" href="css/admin-shell.css?v=2">
    <link rel="stylesheet" href="css/admin-workspace.css?v=2">
    <link rel="stylesheet" href="css/cinematics.css?v=3">
    <script src="js/admin-shell.js?v=2" defer></script>
</head>

<body class="admin-app" data-admin-page="cinematics">
    <div class="wrapper">
        <?php include __DIR__.'/includes/navigation.php';?>
        <div id="content">
            <nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-controls="sidebar"
                    aria-expanded="false" aria-label="Abrir menú">☰</button>
                <h1 class="page-title">Introducciones y cinemáticas</h1>
            </nav>
            <?php include __DIR__.'/includes/toolbar.php';?>
            <main id="admin-workspace" class="cinema-admin">
                <section id="pruebas">
                    <?php if($notice):?><p role="status"><?= admin_escape($notice) ?></p><?php endif;?>
                    <?php if($error):?><p role="alert"><?= admin_escape($error) ?></p><?php endif;?>
                    <h2>Probar escenas</h2>
                    <?php define("CAMPAIGN_ADMIN_PREVIEW",true);include __DIR__."/includes/campaign-narrator.php";?>
                    <p>Reproduce la versión publicada las veces que quieras, incluso si está desactivada. Al terminar
                        vuelves aquí sin guardar progreso ni iniciar partidas.</p>
                    <form class="cinema-scenes" method="post" action="../camino">
                        <?= $csrf.$previewField ?>
                        <?php foreach(['opening'=>['Antiguo Testamento','Génesis'],'crossing'=>['Nuevo Testamento','Mateo'],'first_level'=>['El primer paso','Nivel 1']] as $key=>[$name,$place]):?>
                        <button type="submit" name="campaign_preview"
                            value="<?= $key ?>"><small><?= $place ?></small><strong><?= $name ?></strong><span>▶
                                Previsualizar</span></button>
                        <?php endforeach;?>
                    </form>
                    <form method="post" class="cinema-test">
                        <?= $csrf ?>
                        <button name="action"
                            value="test"><?= $testing?'Desactivar pruebas':'Activar pruebas' ?></button>
                        <?php if(!$testing):?><input type="hidden" name="enabled" value="1"><?php endif;?>
                        <p><?= $testing?'Pruebas activas en esta sesión.':'Solo para esta sesión.' ?> Al entrar desde el
                            juego podrás repetir la introducción y la guía sin salir del Camino.
                            <?php if($testing):?><?= $previewField ?><button formaction="../camino"
                                name="campaign_preview" value="test">Probar aquí y volver al
                                panel</button><?php endif;?></p>
                    </form>
                    <details>
                        <summary>Reiniciar en mi cuenta</summary>
                        <p>El reinicio permite repetir la escena en el juego, sin borrar tus niveles. Desactiva el modo
                            de pruebas para registrar tu avance.</p>
                        <form method="post" class="cinema-reset"
                            onsubmit="return confirm('¿Reiniciar solo esta experiencia en tu cuenta?')">
                            <?= $csrf ?>
                            <?php foreach(['opening'=>'Introducción','first_level'=>'Pista inicial'] as $key=>$name):?>
                            <button name="action" value="<?= $key ?>"><?= $name ?> ·
                                <?= $labels[$states[$key]['status']??'not_started'] ?> ↺</button>
                            <?php endforeach;?>
                        </form>
                    </details>
                </section>
                <section id="voces">
                    <h2>Voz de <?= admin_escape($actors[$narrator]['name']) ?></h2>
                    <p>Escucha los originales o prueba un diálogo con su animación y los volúmenes publicados. Esta
                        prueba individual usa el guion oficial aunque la voz esté apagada en los ajustes generales.</p>
                    <div class="cinema-clips">
                        <?php foreach($cfg['opening']['lines'] as $i=>$line):
$id=$line['id'];$track=campaign_track($id,$narrator);
$valid=campaign_audio_available($track);
$match=in_array($cfg['opening']['guide'],['auto',$narrator],true)&&$line['text']===$official[$id]['text'];
?>
                        <article>
                            <strong><?= $i+1 ?> · <?= admin_escape(basename($track['src'])) ?></strong>
                            <small><?= $valid?($match?'Disponible':'Solo texto en el juego'):'Falta el audio' ?> ·
                                <span><?= isset($track['duration'])?number_format($track['duration'],2,',','').' s':'Génesis · lectura automática' ?></span></small>
                            <?php if($valid):?>
                            <audio preload="metadata" controls src="../<?= admin_escape($track['src']) ?>"></audio>
                            <form method="post" action="../camino">
                                <?= $csrf.$previewField ?><input type="hidden" name="clip"
                                    value="<?= admin_escape($id) ?>">
                                <button name="campaign_preview" value="voice">▶ Probar con animación</button>
                            </form>
                            <?php endif;?>
                        </article>
                        <?php endforeach;?>
                    </div>
                </section>
                <form method="post" id="cinema-settings">
                    <?= $csrf ?><input type="hidden" name="revision" value="<?= $cfg['revision'] ?>">
                    <section>
                        <h2>Ajustes del juego</h2>
                        <p>Estos cambios se aplican a todos los jugadores. El sonido también depende de la preferencia
                            de cada persona.</p>
                        <div class="cinema-flags">
                            <?php foreach(['opening'=>'Introducción al Antiguo Testamento','crossing'=>'Transición al Nuevo Testamento','tutorials'=>'Tutoriales contextuales','skip'=>'Permitir omitir la introducción','sound'=>'Efectos de sonido','voice'=>'Diálogos con voz'] as $key=>$label):?>
                            <label><input type="checkbox" name="flags[<?= $key ?>]"
                                    <?= $cfg['flags'][$key]?'checked':'' ?>><?= $label ?></label>
                            <?php endforeach;?>
                        </div>
                        <div class="cinema-fields">
                            <?php foreach(['voice'=>'Voz','music'=>'Música'] as $key=>$title):?>
                            <label><?= $title ?> · <output><?= $cfg['mix'][$key] ?> %</output>
                                <input type="range" min="0" max="100" name="mix[<?= $key ?>]"
                                    value="<?= $cfg['mix'][$key] ?>"
                                    oninput="this.previousElementSibling.value=this.value+' %'"></label>
                            <?php endforeach;?>
                        </div>
                    </section>
                    <section>
                        <h2>Guion de campaña</h2>
                        <?php foreach(['opening'=>'Antiguo Testamento','crossing'=>'Nuevo Testamento'] as $key=>$title):$scene=$cfg[$key];?>
                        <details>
                            <summary><?= $title ?></summary>
                            <div class="cinema-fields">
                                <?php
cinema_field('Título',$key.'[title]',$scene['title'],24);
cinema_field('Subtítulo',$key.'[subtitle]',$scene['subtitle'],38);
cinema_field('Botón final',$key.'[button]',$scene['button'],30); ?>
                                <label>Guía<select name="<?= $key ?>[guide]">
                                        <option value="auto">Peregrino o Peregrina según el perfil</option>
                                        <?php foreach($cast as $actor):?><option
                                            value="<?= admin_escape($actor['id']) ?>"
                                            <?= $scene['guide']===$actor['id']?'selected':'' ?>>
                                            <?= admin_escape($actor['name']) ?></option><?php endforeach;?>
                                    </select></label>
                                <?php if($key==='opening'):
cinema_field('Frase de entrada','opening[eyebrow]',$scene['eyebrow'],32);?>
                            </div>
                            <p>Mueve las intervenciones con las flechas. La opción automática adapta la narración
                                original al perfil. Editar el texto o elegir un personaje sin grabación activa el modo
                                lectura para ese diálogo.</p>
                            <ol class="cinema-lines">
                                <?php foreach($scene['lines'] as $i=>$line):?>
                                <li>
                                    <input type="hidden" name="lines[<?= $i ?>][id]"
                                        value="<?= admin_escape($line['id']) ?>">
                                    <textarea aria-label="Diálogo" rows="4" maxlength="235"
                                        name="lines[<?= $i ?>][text]"
                                        required><?= admin_escape($line['text']) ?></textarea>
                                    <div><select name="lines[<?= $i ?>][pose]"
                                            aria-label="Gesto"><?php foreach(['welcome'=>'Saludo','look'=>'Mirada','think'=>'Reflexión','cheer'=>'Alegría','hero'=>'Aventura'] as $pose=>$label):?>
                                            <option value="<?= $pose ?>" <?= $pose===$line['pose']?'selected':'' ?>>
                                                <?= $label ?></option><?php endforeach;?></select>
                                        <button type="button" data-move="up"
                                            aria-label="Subir diálogo">↑</button><button type="button" data-move="down"
                                            aria-label="Bajar diálogo">↓</button>
                                    </div>
                                    <button type="button"
                                        data-original="<?= admin_escape($official[$line['id']]['text']) ?>">Restaurar
                                        texto oficial</button>
                                </li>
                                <?php endforeach;?>
                            </ol>
                            <?php else:
foreach(['greeting'=>'Saludo al completar','message'=>'Mensaje al completar','previewGreeting'=>'Saludo al explorar','previewMessage'=>'Mensaje al explorar'] as $field=>$label)
    cinema_field($label,'crossing['.$field.']',$scene[$field],str_ends_with(strtolower($field),'greeting')?32:54);?>
        </div>
        <?php endif;?></details>
        <?php endforeach;?>
        <a href="guides">Tutoriales y guía de Peregrino →</a>
        </section>
        <footer><span>Versión <?= $cfg['revision'] ?></span><button type="submit" name="action" value="save">Guardar
                cambios</button></footer>
        </form>
        </main>
    </div>
    </div>
    <script>
    const clips = document.querySelectorAll('.cinema-clips audio');
    clips.forEach(clip => {
        clip.onplay = () => clips.forEach(other => {
            if (other !== clip) other.pause();
        });
        clip.onloadedmetadata = () => clip.closest('article').querySelector('span').textContent = clip.duration
            .toFixed(2).replace('.', ',') + ' s';
        clip.onerror = () => clip.closest('article').querySelector('small').textContent =
            'No se pudo reproducir este archivo.';
    });
    document.querySelectorAll('[data-original]').forEach(button => button.onclick = () => {
        button.closest('li').querySelector('textarea').value = button.dataset.original;
    });
    document.querySelectorAll('[data-move]').forEach(button => button.onclick = () => {
        const row = button.closest('li');
        if (button.dataset.move === 'up') row.previousElementSibling?.before(row);
        else row.nextElementSibling?.after(row);
        button.focus();
    });
    document.querySelector('#cinema-settings').addEventListener('invalid', event => {
        const block = event.target.closest('details');
        if (block) block.open = true;
    }, true);
    </script>
</body>

</html>
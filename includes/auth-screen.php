<?php $isRegister = $authScreen === 'register'; function auth_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); } ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php include __DIR__.'/pwa-head.php'; ?>
<title><?= $isRegister ? 'Crear cuenta' : 'Entrar' ?> · Camino al Reino</title>
<link rel="preload" as="image" href="imgs/auth/galilee-v1.webp">
<link rel="stylesheet" href="css/game-ui.css">
<link rel="stylesheet" href="css/auth.css?v=11">
</head>
<body class="auth-page <?= $isRegister ? 'is-register' : '' ?>">
<div class="world" aria-hidden="true"></div>
<?php include_once __DIR__.'/mobile-icons.php'; ?>
<header class="auth-settings-bar"><?php include __DIR__.'/game-settings-button.php'; ?></header>
<main class="auth-layout">
<section class="auth-card<?= !empty($returning) ? ' welcome-card' : '' ?>" aria-labelledby="formTitle">
<div class="card-emblem auth-logo"><img src="imgs/mobile/icons/home-logo-v1.webp" alt="Camino al Reino"></div>
<?php if (!empty($returning)): ?>
<div class="welcome-scene">
  <div class="welcome-hero" data-character="<?= auth_escape($hero['id']) ?>"
       data-atlas="<?= auth_escape($hero['assets']['idle']) ?>"
       data-motion="<?= auth_escape(json_encode(array_intersect_key($hero, array_flip(['period','breath','times'])))) ?>">
    <img src="<?= auth_escape($hero['assets']['still']) ?>" alt="<?= auth_escape($hero['name']) ?>" width="320" height="440">
    <canvas hidden aria-hidden="true"></canvas>
  </div>
  <div class="welcome-details">
    <h2 id="formTitle">¡Hola de nuevo!<strong><?= auth_escape($returning['username']) ?></strong></h2>
    <span><img src="imgs/mobile/icons/path-v1.webp" alt="" width="32" height="32">Nivel <?= max(1,(int)$returning['level']) ?></span>
  </div>
</div>
<script type="module" src="js/characters/welcome.js?v=1"></script>
<?php if ($errors): ?><div class="notice" role="alert"><?= auth_escape($errors[0]) ?></div><?php endif ?>
<div class="welcome-actions">
<?php $actions=['resume'=>'Entrar','switch_account'=>'Usar otra cuenta','create_account'=>'Crear cuenta'];
$actionIcons=['switch_account'=>'profile','create_account'=>'path'];
if(device_hash()!==null)$actions['forget_device']='Olvidar este dispositivo';
foreach ($actions as $action=>$label): ?>
<form method="post" class="welcome-<?= $action ?>">
<input type="hidden" name="csrf_token" value="<?= auth_escape(identity_csrf()) ?>">
<input type="hidden" name="<?= $action ?>" value="1">
<?php if ($adminReturn): ?><input type="hidden" name="next" value="admin"><?php endif ?>
<button type="submit" class="<?= $action==='resume'?'primary':'welcome-button' ?>">
<?php if(isset($actionIcons[$action])): ?><img src="imgs/mobile/icons/<?= $actionIcons[$action] ?>-v1.webp" width="36" height="36" alt=""><?php endif ?>
<?= $label ?><?php if ($action==='resume'): ?><svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20"><path d="M5 4Q5 1 8 3L21 11Q23 12 21 13L8 21Q5 23 5 20Z" fill="currentColor"/></svg><?php endif ?></button></form>
<?php endforeach ?>
</div>
<p class="submit-status" role="status" id="submitStatus"></p>
<?php else: ?>
<nav class="auth-tabs" aria-label="Acceso"><a href="entrar" <?= !$isRegister ? 'aria-current="page"' : '' ?>>Iniciar sesión</a><a href="registro" <?= $isRegister ? 'aria-current="page"' : '' ?>>Crear cuenta</a></nav>
<h1 class="auth-visually-hidden" id="formTitle"><?= $isRegister?'Crear cuenta':'Iniciar sesión' ?></h1>
<?php if ($errors): ?><div class="notice" role="alert" tabindex="-1"><?php foreach ($errors as $error): ?><p><?= auth_escape($error) ?></p><?php endforeach ?></div><?php endif ?>
<form method="post" id="authForm">
<input type="hidden" name="csrf_token" value="<?= auth_escape($_SESSION['auth_csrf']) ?>">
<?php if (!$isRegister && !empty($adminReturn)): ?><input type="hidden" name="next" value="admin"><?php endif ?>
<?php if ($isRegister): ?><div class="steps" aria-label="Progreso del registro"><span class="active" id="stepLabel1">1 · Tu perfil</span><span id="stepLabel2">2 · Tu acceso</span></div><div id="profileStep"><?php endif ?>
<?php if ($isRegister): ?><div class="field"><label for="username">Nombre de jugador</label><input id="username" name="username" autocomplete="nickname" autocapitalize="words" spellcheck="false" placeholder="¿Cómo te llamaremos?" value="<?= auth_escape($username ?? '') ?>" minlength="2" maxlength="50" required><small>Puede repetirse. Tu ID de jugador será único.</small></div><?php else: ?><div class="field"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="tu@correo.com" value="<?= auth_escape($user_val) ?>" maxlength="100" required></div><?php endif ?>
<?php if ($isRegister): ?>
<div class="field"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" autocomplete="email" placeholder="tu@correo.com" maxlength="100" value="<?= auth_escape($email ?? '') ?>" required></div>
<fieldset class="avatar-picker"><legend>Elige tu personaje inicial</legend><?php foreach (['masculino'=>['peregrino','Peregrino'], 'femenino'=>['peregrina','Peregrina']] as $value=>$avatar): ?><label><input type="radio" name="sexo" value="<?= $value ?>" <?= ($sexo ?? 'masculino') === $value ? 'checked' : '' ?>><span><img src="imgs/mobile/characters/<?= $avatar[0] ?>-portrait-v1.webp" alt=""><?= $avatar[1] ?><b aria-hidden="true">✓</b></span></label><?php endforeach ?></fieldset>
<button type="button" class="primary next-step" id="nextStep">Continuar <span>→</span></button></div><div id="accessStep">
<?php endif ?>
<div class="field"><label for="password">Contraseña</label><div class="password-wrap"><input id="password" name="password" type="password" autocomplete="<?= $isRegister ? 'new-password' : 'current-password' ?>" placeholder="<?= $isRegister ? 'Al menos 6 caracteres' : 'Escribe tu contraseña' ?>" <?= $isRegister ? 'minlength="6"' : '' ?> required><button type="button" class="reveal" data-for="password" aria-label="Mostrar contraseña" aria-pressed="false">Ver</button></div></div>
<?php if ($isRegister): ?><div class="field"><label for="password_confirm">Repite tu contraseña</label><div class="password-wrap"><input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" placeholder="Una vez más, para confirmar" minlength="6" required><button type="button" class="reveal" data-for="password_confirm" aria-label="Mostrar confirmación" aria-pressed="false">Ver</button></div><small id="passwordHint" aria-live="polite">Usa al menos 6 caracteres.</small></div><button type="submit" class="primary">Crear mi cuenta <span>→</span></button><button type="button" class="text-button previous-step" id="previousStep">‹ Volver a mi perfil</button></div>
<?php else: ?><label class="remember"><input type="checkbox" name="remember" value="1"> Guardar sesión en este dispositivo (30 días)</label><button type="submit" class="primary">Entrar al Reino <span>→</span></button><?php endif ?>
<p class="submit-status" role="status" id="submitStatus"></p>
</form>
<?php if ($isRegister): ?><p class="card-foot"><a href="entrar">Volver al inicio de sesión</a></p><?php endif ?>
<?php endif ?>
<?php if (!$isRegister): ?><div class="card-foot auth-links <?= !empty($returning)?'welcome-info':'' ?>">
  <a href="info">Sobre el juego</a>
  <a class="auth-get-app" href="descarga"><svg width="17" height="17" aria-hidden="true" viewBox="0 0 24 24"><path fill="currentColor" d="M9 2h6v8h4l-7 7-7-7h4zM2 15h3v4h14v-4h3v5q0 2-2 2H4q-2 0-2-2z"/></svg>Instalar juego</a>
</div><?php endif ?>
</section>
<?php require_once __DIR__.'/../app/studio.php'; studio_credit('auth'); ?>
</main>
<?php $authSettingsOnly=true; include __DIR__.'/game-settings-panel.php'; ?>
<script src="js/audio.js?v=17"></script><script src="js/game-hud.js?v=21" defer></script><script src="js/auth-ui.js?v=8"></script>
</body></html>

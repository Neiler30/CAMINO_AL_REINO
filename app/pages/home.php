<?php
session_start();

// Incluir conexiÃ³n a base de datos
include_once 'php/includes/db.php';
require_once 'includes/modales.php';
require_once 'php/includes/user_badge.php';

// Verificar si el usuario estÃ¡ logueado
if (!isset($_SESSION['user_id'])) {
    header('Location: ./');
    exit();
}
require_once 'php/includes/release_notifications.php';
require_once 'php/includes/player_identity.php';
$dispatches = release_sync($conn, (int)$_SESSION['user_id']);
modales_ensure_schema($conn);
$modalGlobalActivo = modales_get_activo_para_sesion($conn, (int)$_SESSION['user_id']);

// Obtener informaciÃ³n del usuario
$userId = $_SESSION['user_id'];
$hasSabiduriaCol = false;
$sabColCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'sabiduria'");
if ($sabColCheck && $sabColCheck->num_rows > 0) {
    $hasSabiduriaCol = true;
}
$userSelectSql = $hasSabiduriaCol
    ? "SELECT username, level, xp, points, sabiduria, avatar FROM users WHERE id = ?"
    : "SELECT username, level, xp, points, 0 AS sabiduria, avatar FROM users WHERE id = ?";
$stmt = $conn->prepare($userSelectSql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$userName = 'Peregrino';
$userLevel = 1;
$userXP = 0;
$userPoints = 0;
$userSabiduria = 0;
$userAvatar = 'peregrino';

if ($result->num_rows > 0) {
    $userData = $result->fetch_assoc();
    $userName = (string)($userData['username'] ?? 'Peregrino');
    $userLevel = $userData['level'] ?? 1;
    $userXP = $userData['xp'] ?? 0;
    $userPoints = $userData['points'] ?? 0;
    $userSabiduria = $userData['sabiduria'] ?? 0;
    $userAvatar = $userData['avatar'] ?? 'peregrino';
}
$stmt->close();
$isAdminUser = user_badge_is_admin($conn, (int)$userId);
$displayUserName = user_badge_render_name($userName, $isAdminUser, ['glow' => true]);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Camino al Reino - Home</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/game-ui.css">
    <link rel="stylesheet" href="css/social.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script src="js/audio.js?v=11"></script>
    <style>
        /* Notificaciones Toast */
        .notification-toast {
            position: fixed;
            top: 80px;
            right: 20px;
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 10000;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideInRight 0.3s ease-out;
            max-width: 300px;
            border-left: 5px solid #667eea;
            font-family: sans-serif;
        }
        .notification-toast.info { border-left-color: #667eea; }
        .notification-toast.success { border-left-color: #4CAF50; }
        .notification-toast.error { border-left-color: #ef4444; }
        
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes fadeOut {
            to { opacity: 0; }
        }

        /* MODAL MENSAJE DEL REINO (ADMIN) */
        .admin-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.85);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 5000;
            backdrop-filter: blur(8px);
        }
        .admin-modal {
            width: 90%;
            max-width: 400px;
            background: #ffffff;
            border-radius: 28px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            border: 4px solid #4682B4;
            animation: modalSlideIn 0.3s ease-out;
        }
        .admin-modal-header {
            font-family: 'Fredoka One', sans-serif;
            color: #4682B4;
            font-size: 1.5em;
            margin-bottom: 15px;
            text-transform: uppercase;
        }
        .admin-modal-body {
            color: #334155;
            margin-bottom: 25px;
            font-size: 1.1em;
            line-height: 1.5;
            font-weight:500;
     }
    
        /* MODAL MENSAJE DEL REINO (ADMIN) */
        .admin-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.85);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 5000;
            backdrop-filter: blur(8px);
        }
        .admin-modal {
            width: 90%;
            max-width: 500px;
            background: #ffffff;
            border-radius: 28px;
            padding: 0;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            animation: modalSlideIn 0.3s ease-out;
            position: relative;
        }
        .admin-modal-header {
            padding: 20px 20px 10px;
            font-family: 'Fredoka One', sans-serif;
            color: #4682B4;
            font-size: 1.5em;
            text-transform: uppercase;
        }
        .admin-modal-body {
            padding: 0 30px 25px;
            color: #334155;
            font-size: 1.1em;
            line-height: 1.5;
            font-weight: 500;
        }
        .admin-banner-style {
            padding: 30px;
            color: white !important;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
            border-radius: 28px;
        }
        .admin-modal--image {
            background: transparent !important;
            box-shadow: none !important;
        }
        .admin-modal--image #adminMsgImg {
            border-radius: 12px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }
        #modalGlobalContent:hover {
            transform: translateY(-2px) scale(1.01);
        }
        /* Home: jerarquía de app, progreso agrupado y accesos dentro del flujo. */
        .home-scene { justify-content: flex-start; padding: 10px 16px 18px; }
        .home-hub { width: 100%; max-width: 420px; margin: auto; display: grid; gap: 12px; }
        .home-stats { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 8px; padding: 10px; border: 1px solid rgba(255,255,255,.8); border-radius: 19px; background: rgba(255,250,242,.94); box-shadow: 0 10px 26px rgba(65,45,25,.14); backdrop-filter: blur(9px); }
        .home-stat { min-width: 0; min-height: 66px; display: flex; align-items: center; justify-content: center; gap: 7px; padding: 7px; border-radius: 13px; background: linear-gradient(145deg,#fff,#f8eddd); }
        .home-stat-icon { flex: 0 0 29px; width: 29px; height: 29px; display: grid; place-items: center; border-radius: 9px; color: #fff; font-size: 13px; }
        .xp-icon { background: linear-gradient(145deg,#edbd39,#d89120); }.points-icon{background:linear-gradient(145deg,#6ca6cd,#4682B4)}.wisdom-icon{background:linear-gradient(145deg,#c9853d,#8B4513)}
        .home-stat-copy { min-width: 0; display: grid; grid-template-columns: auto auto; align-items: baseline; column-gap: 3px; }
        .home-stat-copy small { grid-column: 1 / -1; color: #80654a; font-size: 8px; line-height: 1.1; font-weight: 800; letter-spacing: .045em; white-space: nowrap; }
        .home-stat-copy .stat-value { padding: 0; background: transparent; color: #563718; font: 800 16px/1.2 'Fredoka One',sans-serif; text-shadow: none; }
        .home-stat-copy em { color: #8a7967; font-size: 9px; font-style: normal; }
        .home-section-heading { display: flex; align-items: center; gap: 9px; color: #fff8eb; font: 700 10px 'Fredoka One',sans-serif; letter-spacing: .1em; text-shadow: 0 1px 4px rgba(49,31,17,.65); }
        .home-section-heading i { flex: 1; height: 1px; background: rgba(255,248,235,.55); }
        .home-mode-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 11px; }
        .home-mode-card { min-width: 0; position: relative; overflow: hidden; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 174px; padding: 8px 8px 12px; border: 1px solid rgba(255,255,255,.8); border-radius: 20px; background: linear-gradient(155deg,rgba(255,250,242,.96),rgba(248,229,199,.92)); box-shadow: 0 12px 25px rgba(47,35,22,.18),inset 0 1px rgba(255,255,255,.9); transition: transform .2s ease,box-shadow .2s ease; }
        .home-mode-card:hover { transform: translateY(-3px); box-shadow: 0 16px 30px rgba(47,35,22,.25); }
        .mode-art { width: 112px; height: 112px; display: grid; place-items: center; }
        .mode-art img { display: block; width: 100%; height: 100%; object-fit: contain; }
        .mode-copy { display: grid; gap: 2px; text-align: center; color: #523719; }
        .mode-copy strong { font: 800 15px 'Fredoka One',sans-serif; text-transform: uppercase; }
        .mode-copy small { font-size: 9px; color: #796958; }
        .mode-arrow { display: none; }
        .home-quick-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 8px; }
        .quick-action { min-width: 0; min-height: 47px; display: flex; align-items: center; gap: 8px; padding: 7px 9px; border: 1px solid rgba(255,255,255,.74); border-radius: 13px; background: rgba(255,250,242,.91); color: #563b20; text-align: left; font: 700 11px 'DM Sans',sans-serif; box-shadow: 0 5px 14px rgba(58,39,20,.12); cursor: pointer; transition: transform .16s,background .16s; }
        .quick-action:hover { transform: translateY(-2px); background: #fff; }
        .quick-icon { flex: 0 0 30px; width: 30px; height: 30px; display: grid; place-items: center; border-radius: 9px; color: white; font-size: 13px; }
        .event-icon{background:#4682B4}.reward-icon{background:#D9A323;color:#74420f}.clan-icon{background:#8B4513}.bible-icon{background:#CD853F}
        .quick-chevron { margin-left: auto; color: #bd9860; font-size: 9px; }
        #floating-calendar.available { filter: none; }
        #floating-calendar.available .quick-icon { box-shadow: 0 0 0 3px rgba(255,215,0,.55),0 0 15px rgba(255,215,0,.55); }
        #btn-eventos,#floating-calendar,#floating-clan,#floating-bible { position: static; width: auto; height: auto; margin: 0; padding: 7px 9px; border: 1px solid rgba(255,255,255,.74); border-radius: 13px; background: rgba(255,250,242,.91); box-shadow: 0 5px 14px rgba(58,39,20,.12); color: #563b20; filter: none; animation: none; }
        .home-hub .stat-value { font-size: 16px; }
        @media(max-width:380px) { .home-scene{padding:8px 12px 14px}.home-hub{gap:9px}.home-stats{gap:5px;padding:7px}.home-stat{min-height:58px;padding:5px 3px;gap:5px}.home-stat-icon{width:25px;height:25px;flex-basis:25px;font-size:11px}.home-stat-copy small{font-size:7px}.home-stat-copy .stat-value{font-size:14px}.home-mode-card{min-height:153px;padding:6px}.mode-art{width:98px;height:98px}.mode-copy strong{font-size:13px}.quick-action{font-size:10px;min-height:43px;padding:6px}.quick-icon{width:27px;height:27px;flex-basis:27px} }
        @media(max-height:680px) { .home-hub{gap:7px}.home-mode-card{min-height:136px}.mode-art{width:88px;height:88px}.home-quick-grid{gap:6px}.quick-action{min-height:40px}.home-stats{padding:6px}.home-stat{min-height:52px} }
        .menu-bottom .menu-symbol { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 11px; color: #9b5b20; font-size: 21px; text-shadow: none; }
        .menu-bottom .active .menu-symbol { color: #4682B4; }
        .hud-right .hud-symbol { color: white; font-size: 19px; width: 28px; text-align: center; }
        .home-mode-card:focus-visible,.quick-action:focus-visible,.menu-item:focus-visible { outline: 3px solid #FFD700; outline-offset: 2px; }
        @media(prefers-reduced-motion:reduce) { .home-mode-card,.quick-action { transition: none; } }
        /* Acabado de aventura: papel, madera, ilustración y movimiento contenido. */
        .home-scene { padding-top: 7px; }
        .home-hub { max-width: 410px; gap: 9px; }
        .home-stats { position: relative; overflow: hidden; padding: 9px 7px; border: 2px solid #d9a84b; border-radius: 16px 22px 16px 22px; background: linear-gradient(115deg,rgba(102,59,25,.9),rgba(139,69,19,.87)); box-shadow: 0 5px 0 rgba(76,43,19,.5),0 10px 22px rgba(48,29,15,.25),inset 0 1px rgba(255,237,190,.35); backdrop-filter: blur(4px); }
        .home-stats::after { content:'✦'; position:absolute; right:9px; top:2px; color:rgba(255,222,129,.7); font-size:12px; }
        .home-stat { min-height:54px; justify-content:center; gap:5px; padding:3px 2px; border-right:1px dashed rgba(255,230,170,.35); border-radius:0; background:transparent; }
        .home-stat:last-child { border-right:0; }
        .home-stat-icon { width:27px;height:27px;flex-basis:27px;border:1px solid rgba(255,245,210,.65);border-radius:50%;box-shadow:0 2px 5px rgba(0,0,0,.2);animation:home-icon-bob 2.6s ease-in-out infinite; }
        .home-stat:nth-child(2) .home-stat-icon { animation-delay:.35s; }.home-stat:nth-child(3) .home-stat-icon { animation-delay:.7s; }
        .home-stat-copy small { color:#ffe6a1;font-size:7px;letter-spacing:.08em; }
        .home-stat-copy .stat-value { color:#fff8e7;font-size:17px;text-shadow:0 1px 2px rgba(0,0,0,.2); }
        .home-stat-copy em { color:#f7d99a;font-size:8px; }
        .home-section-heading { color:#fff6db;font-size:11px;letter-spacing:.07em; }
        .home-section-heading i { height:2px;background:linear-gradient(90deg,rgba(255,225,160,.72),transparent); }
        .home-mode-grid { gap:10px; }
        .home-mode-card { min-height:194px;padding:7px 5px 10px;border:2px solid #9a5522;border-radius:23px 18px 23px 18px;background:linear-gradient(155deg,rgba(255,246,221,.88),rgba(224,171,97,.76));box-shadow:0 5px 0 #774018,0 12px 20px rgba(44,28,15,.25),inset 0 2px rgba(255,255,255,.8); }
        .home-mode-card::before { content:'';position:absolute;inset:5px;border:1px solid rgba(255,255,255,.55);border-radius:17px 13px 17px 13px;pointer-events:none; }
        .home-mode-card:hover { transform:translateY(-4px) rotate(-1deg);box-shadow:0 8px 0 #774018,0 17px 25px rgba(44,28,15,.3); }
        .mode-art { position:relative;width:145px;height:145px;filter:drop-shadow(0 5px 2px rgba(74,43,16,.25)); }
        .mode-art img { animation:home-art-float 3.2s ease-in-out infinite; }
        .room-card .mode-art img { animation-delay:.55s; }
        .mode-copy { position:relative;z-index:1;margin-top:-4px;padding:5px 9px 4px;border:1px solid rgba(255,243,212,.8);border-radius:12px;background:linear-gradient(135deg,#4682B4,#356b98);color:#fff;box-shadow:0 3px 0 #244c6d;text-shadow:0 1px 2px rgba(25,47,66,.5); }
        .mode-copy strong { font-size:12px;letter-spacing:.04em; }.mode-copy small { color:#fff0cf;font-size:8px; }
        .home-quick-grid { gap:7px; }
        .quick-action { min-height:42px;padding:5px 8px;border:1px solid rgba(255,232,181,.85);border-radius:14px 10px 14px 10px;background:linear-gradient(135deg,rgba(255,245,220,.93),rgba(235,207,163,.94));color:#68411f;font-family:'Fredoka One',sans-serif;font-size:10px;box-shadow:0 3px 0 rgba(125,72,29,.65),0 7px 12px rgba(44,28,15,.15); }
        .quick-action:hover { transform:translateY(-2px) rotate(-.5deg);background:#fff3d7; }
        .quick-icon { border:1px solid rgba(255,242,213,.75);border-radius:50%;box-shadow:0 2px 4px rgba(54,34,15,.2); }
        .quick-chevron { color:#9a632e; }
        @keyframes home-art-float { 0%,100%{transform:translateY(0) rotate(-1deg)}50%{transform:translateY(-5px) rotate(1deg)} }
        @keyframes home-icon-bob { 0%,100%{transform:translateY(0)}50%{transform:translateY(-2px)} }
        @media(max-width:380px) { .home-mode-card{min-height:170px}.mode-art{width:126px;height:126px}.home-stats{padding:7px 4px}.home-stat{gap:3px}.home-stat-copy .stat-value{font-size:15px}.quick-action{font-size:9px} }
        @media(prefers-reduced-motion:reduce) { .home-stat-icon,.mode-art img { animation:none; } }
        body.home-page { height:100dvh; min-height:0; overflow:hidden; overscroll-behavior:none; }
        .home-page .game-container { height:100dvh; min-height:0; padding-top:58px; padding-bottom:calc(68px + env(safe-area-inset-bottom)); }
        .home-page .central-scene.home-scene { min-height:0; overflow:hidden; justify-content:center; padding:6px 14px 10px; }
        .home-scene::before { content:''; position:absolute; inset:0; z-index:0; pointer-events:none; background:radial-gradient(ellipse at 50% 46%,rgba(255,221,151,.2),transparent 66%); }
        .home-hub { position:relative; z-index:1; width:100%; height:100%; max-width:410px; margin:0 auto; display:grid; grid-template-rows:auto 18px minmax(0,1fr); gap:4px; align-content:stretch; }
        .home-stats { align-self:start; display:flex; justify-content:space-around; gap:0; padding:5px 9px; border:1px solid rgba(255,224,157,.78); border-radius:22px; background:linear-gradient(100deg,rgba(95,51,22,.66),rgba(139,69,19,.63)); box-shadow:0 4px 10px rgba(40,24,12,.15),inset 0 1px rgba(255,247,217,.35); backdrop-filter:blur(3px); }
        .home-stats::after { right:13px; top:-3px; }
        .home-stat { min-height:40px; flex:1; background:none; border-right:1px solid rgba(255,231,178,.3); }
        .home-stat:last-child { border-right:0; }
        .home-stat-icon { width:23px;height:23px;flex-basis:23px;font-size:11px; }
        .home-stat-art { width:34px;height:34px;flex:0 0 34px;object-fit:contain;filter:drop-shadow(0 3px 2px rgba(35,20,8,.35));animation:home-icon-bob 2.6s ease-in-out infinite; }
        .home-stat:nth-child(2) .home-stat-art { animation-delay:.35s; }.home-stat:nth-child(3) .home-stat-art { animation-delay:.7s; }
        .home-stat-copy small { font-size:7px; }.home-stat-copy .stat-value{font-size:15px}.home-stat-copy em{font-size:7px}
        .home-section-heading { justify-content:center; gap:8px; font-size:11px; color:#fff4d4; }
        .home-section-heading i { flex:0 1 34px; background:rgba(255,233,184,.65); }
        .home-mode-grid { min-height:0;height:100%;align-items:center;gap:3px;padding:0 58px; }
        .home-mode-card { min-height:0; height:min(100%,220px); overflow:visible; padding:0; border:0; border-radius:0; background:transparent; box-shadow:none; animation:home-mode-enter .55s cubic-bezier(.2,.8,.2,1) both; }
        .home-mode-card::before { display:none; }
        .room-card { animation-delay:.12s; }
        .home-mode-card:hover { transform:translateY(-3px) scale(1.035) rotate(-1deg); box-shadow:none; }
        .mode-art { width:min(100%,188px); height:auto; aspect-ratio:1; filter:drop-shadow(0 9px 6px rgba(40,25,13,.42)); }
        .mode-art img { animation:home-art-float 2.8s ease-in-out infinite; }
        .room-card .mode-art img { animation-delay:.6s; }
        .mode-copy,.mode-arrow { display:none; }
        .home-page .quick-heading { display:none; }
        .home-page .home-quick-grid { position:absolute;z-index:5;top:57%;left:0;right:0;height:0;padding:0;display:block;pointer-events:none; }
        .home-page .quick-action,#btn-eventos,#floating-calendar,#floating-clan,#floating-bible { position:absolute;z-index:1;display:grid;place-items:center;width:74px;height:74px;min-width:0;min-height:0;margin:0;padding:0;border:0;border-radius:0;background:transparent;box-shadow:none;pointer-events:auto;filter:none;animation:none; }
        #btn-eventos { left:0;top:-38px; } #floating-calendar { left:0;top:42px; } #floating-clan { right:0;top:-38px; } #floating-bible { right:0;top:42px; }
        .quick-art { display:block;width:72px;height:72px;object-fit:contain;filter:drop-shadow(0 5px 3px rgba(42,25,12,.42));transform-origin:center bottom;animation:home-art-float 3s ease-in-out infinite; }
        #floating-calendar .quick-art { animation-delay:.25s; } #floating-clan .quick-art { animation-delay:.5s; } #floating-bible .quick-art { animation-delay:.75s; }
        .quick-action:hover .quick-art { transform:translateY(-4px) scale(1.08) rotate(-2deg); }
        .quick-icon { width:23px;height:23px;flex-basis:23px;font-size:11px; }
        .quick-chevron { display:none; }
        #floating-calendar.available .quick-art { filter:drop-shadow(0 0 8px rgba(255,215,0,.95)) drop-shadow(0 5px 3px rgba(42,25,12,.35)); }
        .hud-image-symbol { display:block;width:30px;height:30px;object-fit:contain;filter:drop-shadow(0 2px 1px rgba(44,27,13,.28)); }
        .home-page .menu-bottom { height:auto!important;min-height:calc(58px + env(safe-area-inset-bottom));padding:4px 5px env(safe-area-inset-bottom)!important;background:linear-gradient(180deg,rgba(255,248,231,.97),#efd8b5); }
        .home-page .menu-bottom .menu-item { flex:1 1 0!important;min-width:0;padding:2px 1px; }
        .home-page .menu-bottom .menu-item img.menu-art { width:auto;height:43px!important;max-width:54px;object-fit:contain;filter:drop-shadow(0 2px 1px rgba(51,31,13,.3)); }
        .menu-bottom .menu-symbol { width:29px;height:29px;font-size:19px; }
        @keyframes home-mode-enter { from{opacity:0;transform:translateY(13px) scale(.94)}to{opacity:1;transform:translateY(0) scale(1)} }
        @media(max-width:380px) { .home-page .central-scene.home-scene{padding-left:8px;padding-right:8px}.home-hub{gap:3px}.home-mode-grid{padding:0 52px}.mode-art{width:min(100%,166px)}.home-stat{gap:3px}.home-stat-art{width:29px;height:29px;flex-basis:29px}.home-stat-copy .stat-value{font-size:14px}.home-page .quick-action,#btn-eventos,#floating-calendar,#floating-clan,#floating-bible{width:62px;height:62px}.quick-art{width:60px;height:60px} }
        @media(max-height:680px) { .home-page .game-container{padding-top:54px;padding-bottom:calc(62px + env(safe-area-inset-bottom))}.home-hub{grid-template-rows:auto 15px minmax(0,1fr)}.home-mode-grid{padding:0 54px}.mode-art{width:min(100%,150px)}.home-stat{min-height:34px}.home-page .quick-action,#btn-eventos,#floating-calendar,#floating-clan,#floating-bible{width:58px;height:58px}.quick-art{width:56px;height:56px}.home-page .menu-bottom .menu-item img.menu-art{height:36px!important} }
        @media(prefers-reduced-motion:reduce) { .home-mode-card,.mode-art img,.home-stat-art,.quick-art { animation:none; } }
        /* HUD y paneles rápidos: lectura clara, con el lenguaje ilustrado del juego. */
        .home-page .hud-top { display:grid;grid-template-columns:minmax(0,1fr) 48px auto;align-items:center;gap:8px;padding:5px 12px!important;background:linear-gradient(180deg,#4d8fbe,#3977a8)!important;border-bottom:3px solid #285d84;box-shadow:0 4px 0 rgba(72,43,18,.24),0 7px 16px rgba(36,30,22,.2)!important; }
        .home-page .hud-left,.home-page .hud-right,.home-page .hud-center { min-width:0; }
        .home-page .hud-center { display:flex;justify-content:center;align-items:center; }
        .hud-brand-art { width:44px;height:38px;object-fit:contain;filter:drop-shadow(0 2px 1px rgba(60,35,14,.28)); }
        .home-hud-actions { display:flex;align-items:center;gap:8px!important; }
        .hud-quick-button,.notification-bell { position:relative;display:grid;place-items:center;width:36px;height:40px;padding:0;border:0;border-radius:0;background:transparent;color:#fff;box-shadow:none;cursor:pointer; }
        .notification-bell i { font-size:21px;color:#fff4d0;text-shadow:0 2px 3px rgba(35,54,65,.48); }
        .hud-quick-button .hud-image-symbol { width:37px;height:37px;filter:drop-shadow(0 2px 2px rgba(35,54,65,.42)); }
        .hud-quick-button:hover,.notification-bell:hover { transform:translateY(-2px) scale(1.08); }
        .notification-badge { top:-4px!important;right:-4px!important;border:2px solid #3977a8;box-shadow:0 2px 5px rgba(45,24,10,.35); }
        .home-page .hud-left .hud-item img { width:42px!important;height:42px!important;object-fit:cover;border:2px solid #ffe49b!important;box-shadow:0 2px 6px rgba(44,25,11,.35); }
        .home-page .hud-left .hud-item div div:first-child { max-width:110px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
        .home-page .home-mode-grid { position:relative;isolation:isolate; }
        .home-page .home-mode-grid::before { content:'';position:absolute;inset:9% -8%;z-index:-1;border-radius:50%;background:radial-gradient(ellipse,rgba(255,220,145,.34),rgba(141,86,40,.08) 52%,transparent 72%);pointer-events:none; }
        .home-page .adventure-card .mode-art img { animation:home-art-float 2.7s ease-in-out infinite; }
        .home-page .room-card .mode-art img { animation:home-art-float 3.1s ease-in-out -.8s infinite; }
        .home-page .home-quick-grid { padding:0; }
        .home-page .quick-action:hover { transform:scale(1.1) rotate(-2deg); }
        .home-page .quick-art { transition:transform .22s cubic-bezier(.2,.8,.2,1),filter .22s; }
        .home-page .quick-action:active .quick-art { transform:translateY(2px) scale(.94); }
        .home-page .home-panel-overlay { position:fixed;inset:0;z-index:8000;display:flex;align-items:flex-end;justify-content:center;padding:12px;background:rgba(27,26,23,.48);backdrop-filter:blur(5px);opacity:0;visibility:hidden;pointer-events:none;transition:opacity .18s ease,visibility .18s ease; }
        .home-page .home-panel-overlay.is-open { opacity:1;visibility:visible;pointer-events:auto; }
        .home-page .home-panel { position:relative;width:min(100%,430px);max-height:min(78dvh,650px);overflow:auto;padding:25px 20px max(20px,env(safe-area-inset-bottom));border:3px solid #8b4c1e;border-radius:27px 27px 18px 18px;background:linear-gradient(160deg,#fffaf0,#f2dfc1);box-shadow:0 9px 0 rgba(86,48,22,.6),0 24px 50px rgba(0,0,0,.35);transform:translateY(28px);transition:transform .22s cubic-bezier(.2,.8,.2,1); }
        .home-page .home-panel-overlay.is-open .home-panel { transform:translateY(0); }
        .home-page .home-panel::before { content:'';position:absolute;left:calc(50% - 22px);top:8px;width:44px;height:5px;border-radius:9px;background:#c8a678; }
        .home-panel-close { position:absolute;top:18px;right:16px;width:35px;height:35px;border:0;border-radius:50%;background:#4682B4;color:white;font:700 24px/1 Arial,sans-serif;box-shadow:0 3px 0 #285d84;cursor:pointer; }
        .home-panel-kicker { margin:3px 44px 4px 0;color:#a66a2b;font:800 9px 'DM Sans',sans-serif;letter-spacing:.16em; }
        .home-panel h2 { margin:0 42px 20px 0;color:#533519;font:800 24px 'Fredoka One',sans-serif; }
        .home-setting-row { display:flex;align-items:center;gap:12px;margin:9px 0;padding:12px;border:1px solid #e4cba4;border-radius:16px;background:rgba(255,255,255,.72);box-shadow:0 3px 0 rgba(134,87,42,.11); }
        .home-setting-art { display:grid;place-items:center;flex:0 0 40px;width:40px;height:40px;border-radius:13px;background:linear-gradient(145deg,#75b5dc,#4682B4);color:#fff;font-size:17px;box-shadow:0 3px 0 #32658c; }
        .home-setting-row>span:nth-child(2) { display:grid;gap:3px;flex:1;color:#57391d; }.home-setting-row strong { font:700 13px 'DM Sans',sans-serif; }.home-setting-row small { color:#8b755b;font:500 11px 'DM Sans',sans-serif; }
        .home-toggle { flex:0 0 48px;width:48px;height:28px;padding:3px;border:0;border-radius:20px;background:#b6a58c;cursor:pointer;transition:background .18s; }.home-toggle i { display:block;width:22px;height:22px;border-radius:50%;background:white;box-shadow:0 1px 4px #624b34;transition:transform .18s; }.home-toggle.active { background:#4682B4; }.home-toggle.active i { transform:translateX(20px); }
        .home-setting-note { display:flex;align-items:center;gap:10px;margin:14px 2px;color:#79664f;font:500 11px/1.4 'DM Sans',sans-serif; }.home-setting-note i { color:#4682B4;font-size:17px; }
        .home-logout-button { display:flex;align-items:center;justify-content:center;gap:8px;width:100%;margin-top:17px;padding:9px;border:1px solid #e1c7a2;border-radius:14px;background:rgba(255,255,255,.65);color:#80512b;font:700 12px 'DM Sans',sans-serif;cursor:pointer; }.home-logout-button img { width:28px;height:28px;object-fit:contain; }
        .notifications-panel { padding-bottom:max(16px,env(safe-area-inset-bottom)); }.home-notification-list { max-height:55dvh;overflow:auto;overscroll-behavior:contain; }.home-notification-list .notification-empty { padding:38px 14px;text-align:center;color:#947d60;font:600 13px 'DM Sans',sans-serif; }
        body.home-panel-open { overflow:hidden; }
        @media(max-width:380px) { .home-page .hud-top { grid-template-columns:minmax(0,1fr) 38px auto;gap:4px;padding-right:8px!important;padding-left:8px!important; }.hud-brand-art{width:36px;height:34px}.hud-quick-button,.notification-bell{width:36px;height:36px}.home-page .home-panel{padding-left:16px;padding-right:16px} }
        /* Mantén los dos modos justo bajo el encabezado y deja los accesos en los laterales bajos. */
        .home-page .home-hub { grid-template-rows:auto 20px minmax(0,1fr)!important; }
        .home-page .home-mode-grid { align-self:start!important; height:auto!important; min-height:0!important; width:100%; box-sizing:border-box; grid-template-columns:repeat(2,minmax(0,1fr)); align-items:center!important; gap:0!important; margin:clamp(54px,9vh,70px) 0 0!important; padding:0 8px!important; transform:none!important; }
        .home-page .home-mode-card { height:auto!important; min-height:0!important; max-height:none!important; }
        .home-page .mode-art { width:min(100%,158px)!important; height:auto!important; aspect-ratio:1; }
        .home-page .home-quick-grid { top:70%!important; }
        .home-page .quick-action,#btn-eventos,#floating-calendar,#floating-clan,#floating-bible { width:82px!important; height:82px!important; }
        .home-page .quick-art { width:78px!important; height:78px!important; object-fit:contain; }
        @media(max-width:380px) { .home-page .home-mode-grid { padding:0 4px!important; margin-top:clamp(46px,8vh,60px)!important; }.home-page .mode-art { width:min(100%,142px)!important; }.home-page .quick-action,#btn-eventos,#floating-calendar,#floating-clan,#floating-bible { width:72px!important;height:72px!important; }.home-page .quick-art{width:70px!important;height:70px!important} }
        @media(max-height:680px) { .home-page .home-mode-grid { margin-top:clamp(56px,9vh,68px)!important; }.home-page .home-quick-grid { top:72%!important; } }
    </style>
<link rel="stylesheet" href="css/kingdom-mobile.css?v=9">
<?php include dirname(__DIR__, 2).'/includes/pwa-head.php'; ?>
<link rel="stylesheet" href="css/realm-cartoon.css?v=14">
<link rel="stylesheet" href="css/daily-rewards.css?v=1">
<link rel="stylesheet" href="css/daily-word.css?v=1">
<script src="js/daily-word.js?v=1" defer></script>
<?php if ($dispatches): ?><link rel="stylesheet" href="css/release-dialog.css?v=2"><?php endif ?>
</head>
<body class="kingdom-page kingdom-home home-page game-shared-page">
    <div class="game-container">
        <?php $gameHudActive = 'home'; $showInstallLink = true; include dirname(__DIR__, 2) . '/includes/game_hud.php'; ?>
        <!-- VIDEO DE FONDO -->
        

        <!-- HUD SUPERIOR -->
        <div class="hud-top">
            <div class="hud-left">
                <div class="hud-item" style="font-size: 1em;">
                    <div style="display: flex; align-items: center; color: white;">
                            <img loading="lazy" decoding="async" src="imgs/mobile/characters/<?php echo $userAvatar; ?>-portrait-v1.webp" alt="Avatar" width="40" height="40" fetchpriority="high" style="width: 40px; height: 40px; border-radius: 50%; margin-right: 10px; border: 2px solid white;" onerror="this.src='imgs/personajes/perfil_peregrino.png'">
                        <div style="text-align: left;">
                            <div style="font-weight: bold; font-size: 1.3em;"><?php echo $displayUserName; ?></div>
                            <div style="font-size: 0.9em; color: #FFD700;">Nivel <?php echo $userLevel; ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hud-center"><img loading="lazy" decoding="async" src="imgs/icono-ui.webp" alt="Camino al Reino" class="hud-brand-art"></div>

            <div class="hud-right home-hud-actions">
                <!-- NOTIFICACIONES -->
                <div class="hud-item notification-container" id="notifContainer">
                    <button class="notification-bell" type="button" onclick="toggleNotifications()" aria-label="Abrir notificaciones">
                        <i class="fas fa-bell" aria-hidden="true"></i>
                        <span class="notification-badge" id="notifBadge">0</span>
                    </button>
                </div>
                <button class="hud-quick-button" type="button" onclick="openSettings()" aria-label="Abrir ajustes">
                    <img loading="lazy" decoding="async" src="imgs/hud_ajustes-ui.webp" alt="" class="hud-image-symbol">
                </button>
            </div>
        </div>

        <!-- ZONA CENTRAL -->
        <div class="central-scene home-scene">
            <main class="kingdom-home" aria-label="Inicio del juego">
                <section class="kingdom-wallet" aria-label="Tu progreso">
                    <div class="wallet-resource" data-wallet="xp"><img loading="lazy" decoding="async" src="imgs/xp-ui.webp" alt=""><span><small>Experiencia</small><strong><span data-wallet-value="xp" data-value="<?= (int)$userXP ?>"><?= number_format((int)$userXP) ?></span> <em>XP</em></strong></span></div>
                    <div class="wallet-resource" data-wallet="points"><img loading="lazy" decoding="async" src="imgs/puntos-ui.webp" alt=""><span><small>Puntos</small><strong><span data-wallet-value="points" data-value="<?= (int)$userPoints ?>"><?= number_format((int)$userPoints) ?></span></strong></span></div>
                    <div class="wallet-resource" data-wallet="sabiduria"><img loading="lazy" decoding="async" src="imgs/sabiduria-ui.webp" alt=""><span><small>Sabiduría</small><strong><span data-wallet-value="sabiduria" data-value="<?= (int)$userSabiduria ?>"><?= number_format((int)$userSabiduria) ?></span></strong></span></div>
                </section>
                <h1 class="realm-heading">Elige tu recorrido</h1>
                <section class="realm-modes" aria-label="Modos de juego">
                    <a class="realm-mode realm-adventure" href="camino" aria-label="Aventura: explorar los libros de la Biblia"><span class="realm-mode-landscape"></span><img src="imgs/mobile/adventure-v2.webp" alt="" width="480" height="480" fetchpriority="high"><span class="realm-mode-label"><strong>AVENTURA</strong><small>Explora las Escrituras</small></span></a>
                    <a class="realm-mode realm-room" href="jugar?modo=sala" aria-label="Sala: jugar con amigos"><span class="realm-mode-landscape"></span><img src="imgs/mobile/room-v2.webp" alt="" width="480" height="480" fetchpriority="high"><span class="realm-mode-label"><strong>SALA</strong><small>Comparte el desafío</small></span></a>
                </section>
                <section class="kingdom-shortcuts" aria-label="Accesos rápidos">
                    <button id="btn-eventos" type="button" onclick="showEvents()"><img class="realm-shortcut-art" src="imgs/mobile/icons/events-v1.webp" width="96" height="96" alt=""><strong>Eventos</strong><small>Nuevos desafíos</small></button>
                    <button id="floating-calendar" type="button" onclick="showDailyRewards()"><img class="realm-shortcut-art" src="imgs/mobile/icons/gift-v1.webp" width="96" height="96" alt=""><strong>Recompensas</strong><small>Tu regalo diario</small></button>
                    <a id="floating-clan" href="clanes"><img class="realm-shortcut-art" src="imgs/mobile/icons/clan-v1.webp" width="96" height="96" alt=""><strong>Mi clan</strong><small>Crece en equipo</small></a>
                    <button id="floating-bible" type="button" aria-haspopup="dialog" onclick="showVerse()"><img class="realm-shortcut-art" src="imgs/mobile/icons/bible-v1.webp" width="96" height="96" alt=""><strong>La Palabra</strong><small>Versículo del día</small></button>
                </section>
                
            </main>
        </div>

      <nav class="menu-bottom" aria-label="Navegación del juego">
            <a class="menu-item" href="camino" aria-label="Camino">
                <img loading="lazy" decoding="async" class="menu-art" src="imgs/hud_camino-ui.webp" alt="Camino">
            </a>
            <a class="menu-item" href="perfil" aria-label="Perfil">
                <img loading="lazy" decoding="async" class="menu-art" src="imgs/hud_perfil-ui.webp" alt="Perfil">
            </a>

            <!-- HOME -->
            <a class="menu-item active" href="inicio" aria-label="Inicio" aria-current="page">
                <img loading="lazy" decoding="async" class="menu-art" src="imgs/icono-ui.webp" alt="Inicio">
            </a>

            <a class="menu-item" href="ranking" aria-label="Ranking">
                <img loading="lazy" decoding="async" class="menu-art" src="imgs/hud_ranking-ui.webp" alt="Ranking">
            </a>
           
            <a class="menu-item" href="premios" aria-label="Premios">
                <img loading="lazy" decoding="async" class="menu-art" src="imgs/hud_premios-ui.webp" alt="Premios">
            </a>
        </nav>
    </div>
    <div id="quickSettingsOverlay" class="home-panel-overlay" onclick="if(event.target===this) closeSettings()" aria-hidden="true">
        <section class="home-panel settings-panel" role="dialog" aria-modal="true" aria-labelledby="quickSettingsTitle">
            <button type="button" class="home-panel-close" onclick="closeSettings()" aria-label="Cerrar ajustes">×</button>
            <div class="home-panel-kicker">TU EXPERIENCIA</div>
            <h2 id="quickSettingsTitle">Ajustes del juego</h2>
            <div class="home-setting-row"><span class="home-setting-art"><i class="fas fa-music"></i></span><span><strong>Música</strong><small id="musicStatus">Activada</small></span><button type="button" class="home-toggle" id="musicToggle" onclick="toggleMusic()" aria-label="Activar o desactivar música"><i></i></button></div>
            <div class="home-setting-row"><span class="home-setting-art"><i class="fas fa-volume-high"></i></span><span><strong>Efectos de sonido</strong><small id="soundStatus">Activados</small></span><button type="button" class="home-toggle" id="soundToggle" onclick="toggleSound()" aria-label="Activar o desactivar sonidos"><i></i></button></div>
            <div class="home-setting-note"><i class="fas fa-cloud"></i><span>Tu avance se guarda automáticamente en tu cuenta.</span></div>
            <?php include dirname(__DIR__, 2).'/includes/developer-credit.php'; ?>
            <button type="button" class="home-logout-button" onclick="logout()"><img loading="lazy" decoding="async" src="imgs/hud_salir-ui.webp" alt=""> Cerrar sesión</button>
        </section>
    </div>
    <div id="modalGlobalOverlay" style="position:fixed;inset:0;background:rgba(0,0,0,.78);display:none;align-items:center;justify-content:center;z-index:6000;">
        <div id="modalGlobalContent" style="position:relative;width:min(92vw,560px);background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 20px 45px rgba(0,0,0,.45);cursor:pointer;transition:transform .18s ease;">
            <button id="modalGlobalClose" type="button" style="position:absolute;top:10px;right:10px;background:#ef4444;color:#fff;border:none;border-radius:999px;width:32px;height:32px;font-weight:700;cursor:pointer;">&times;</button>
            <?php if (!empty($modalGlobalActivo['imagen'])): ?>
                <img loading="lazy" decoding="async" src="<?= htmlspecialchars($modalGlobalActivo['imagen']) ?>" alt="<?= htmlspecialchars($modalGlobalActivo['titulo']) ?>" loading="lazy" style="width:100%;max-height:260px;object-fit:cover;">
            <?php endif; ?>
            <div style="padding:18px;">
                <h3 style="margin:0 0 8px;color:#0f172a;"><?= htmlspecialchars($modalGlobalActivo['titulo'] ?? 'Información') ?></h3>
                <p style="margin:0;color:#334155;line-height:1.45;"><?= nl2br(htmlspecialchars($modalGlobalActivo['mensaje'] ?? '')) ?></p>
                <?php if (!empty($modalGlobalActivo['evento_id'])): ?>
                    <a href="eventos/detalle?id=<?= (int)$modalGlobalActivo['evento_id'] ?>" onclick="event.stopPropagation()" style="display:block;margin-top:12px;border-radius:16px;padding:12px;background:linear-gradient(#ffe984,#ffb124);box-shadow:0 4px #ac5c0e;color:#683400;font-weight:900;text-decoration:none;">Ver detalle</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <style>
        .hud-top { background: #4682B4 !important; backdrop-filter: none !important; box-shadow: 0 2px 10px rgba(0,0,0,0.2); }
        <?= user_badge_render_styles() ?>
    </style>

    <!-- Icono flotante: Calendario de Recompensas Diarias -->
    <style>
        #floating-calendar.available .quick-icon { box-shadow: 0 0 0 3px rgba(255,215,0,.55), 0 0 18px rgba(255,215,0,.6); }
        @keyframes calendarPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

    </style>

    <?php include dirname(__DIR__, 2) . '/includes/daily-rewards.php'; ?>

    <!-- Modal de Notificaciones (Estilo Recompensas) -->
    <div id="notificationsOverlay" class="home-panel-overlay notifications-panel-overlay" onclick="if(event.target===this) toggleNotifications();" aria-hidden="true">
        <section class="home-panel notifications-panel" role="dialog" aria-modal="true" aria-labelledby="notificationsTitle">
            <button type="button" class="home-panel-close" onclick="toggleNotifications()" aria-label="Cerrar notificaciones">×</button>
            <div class="home-panel-kicker">AVISOS DEL REINO</div>
            <h2 id="notificationsTitle">Notificaciones</h2>
            <div id="notifList" class="home-notification-list"><div class="notification-empty">Tus mensajes del reino aparecerán aquí.</div></div>
        </section>
    </div>

    <!-- MODAL DE MENSAJE DEL ADMINISTRADOR -->
    <div id="adminMessageOverlay" class="admin-modal-overlay" onclick="if(event.target.id==='adminMessageOverlay') closeAdminAlert()">
        <div class="admin-modal" id="adminModalMain">
            <!-- Botón X para cerrar -->
            <button onclick="closeAdminAlert()" style="position: absolute; top: -10px; right: -10px; background: #ef4444; color: white; border: 2px solid white; border-radius: 50%; width: 32px; height: 32px; cursor: pointer; z-index: 100; font-weight: bold; font-size: 18px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 8px rgba(0,0,0,0.3);">&times;</button>
            
            <div id="adminModalContent">
                <img loading="lazy" decoding="async" src="imgs/icono.png" alt="Logo" style="width: 80px; height: auto; margin: 25px auto 10px; display: block; filter: drop-shadow(0 4px 8px rgba(0,0,0,0.1));">
                <div class="admin-modal-header" id="adminMsgHeader">MENSAJE DEL REINO</div>
                <div class="admin-modal-body" id="adminMsgBody"></div>
            </div>
            <img loading="lazy" decoding="async" id="adminMsgImg" src="" style="width: 100%; display: none; margin: 0; vertical-align: middle;">
            <div class="admin-modal-footer" id="adminMsgFooter" style="padding: 20px; background: rgba(0,0,0,0.03);">
                <button class="btn btn-primary" style="max-width: 100%; margin: 0;" onclick="closeAdminAlert()">¡ENTENDIDO!</button>
            </div>
        </div>
    </div>

    <script src="js/loader.js"></script>
    <script>
        window.MODAL_GLOBAL_ACTIVO = <?= json_encode($modalGlobalActivo ? [
            'id' => (int)$modalGlobalActivo['id'],
            'titulo' => $modalGlobalActivo['titulo'],
            'mensaje' => $modalGlobalActivo['mensaje'],
            'imagen' => $modalGlobalActivo['imagen'],
            'evento_id' => $modalGlobalActivo['evento_id'] !== null ? (int)$modalGlobalActivo['evento_id'] : null
        ] : null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    </script>
    <script src="js/modales.js"></script>
    <?php if ($dispatches) {
        $dispatchCsrf = identity_csrf();
        include dirname(__DIR__, 2).'/includes/release-dialog.php';
    } ?>
    <script>
        function goHome() {
            showLoader();
            window.location.href = 'inicio';
        }

        function openSettings() {
            const overlay = document.getElementById('quickSettingsOverlay');
            const musicOn = localStorage.getItem('musicEnabled') !== 'false';
            const soundOn = localStorage.getItem('soundEnabled') !== 'false';
            updateHomeSetting('music', musicOn);
            updateHomeSetting('sound', soundOn);
            overlay.classList.add('is-open');
            overlay.setAttribute('aria-hidden', 'false');
            document.body.classList.add('home-panel-open');
        }

        function closeSettings() {
            const overlay = document.getElementById('quickSettingsOverlay');
            if (!overlay) return;
            overlay.classList.remove('is-open');
            overlay.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('home-panel-open');
        }

        function updateHomeSetting(name, enabled) {
            const toggle = document.getElementById(name + 'Toggle');
            const status = document.getElementById(name + 'Status');
            if (!toggle || !status) return;
            toggle.classList.toggle('active', enabled);
            toggle.setAttribute('aria-pressed', enabled ? 'true' : 'false');
            status.textContent = name === 'music' ? (enabled ? 'Activada' : 'Desactivada') : (enabled ? 'Activados' : 'Desactivados');
        }

        function toggleMusic() {
            const enabled = localStorage.getItem('musicEnabled') === 'false';
            localStorage.setItem('musicEnabled', String(enabled));
            if (window.audio && typeof audio.updateMusicState === 'function') audio.updateMusicState(enabled);
            updateHomeSetting('music', enabled);
        }

        function toggleSound() {
            const enabled = localStorage.getItem('soundEnabled') === 'false';
            localStorage.setItem('soundEnabled', String(enabled));
            if (window.audio && typeof audio.updateSoundState === 'function') audio.updateSoundState(enabled);
            updateHomeSetting('sound', enabled);
        }

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                closeSettings();
                if (isNotifOpen) toggleNotifications();
            }
        });

        function logout() { gameHudLogout(); }

        // Eventos
        function showEvents() {
            if (typeof showLoader === 'function') showLoader();
            window.location.href = 'eventos';
        }

        // Avisos del Reino. Las recompensas diarias viven en js/daily-rewards.js.
        const adminAlertQueue = [];
        let isNotifOpen = false;
        let isInitialLoad = true; // Flag para detectar la entrada al juego
        let currentAdminAlertEventId = null;

        function goToLinkedAdminEvent() {
            if (currentAdminAlertEventId && currentAdminAlertEventId > 0) {
                window.location.href = `eventos/detalle?id=${encodeURIComponent(currentAdminAlertEventId)}`;
                return true;
            }
            return false;
        }

        function parseAdminPayload(rawMessage) {
            try {
                return JSON.parse(rawMessage);
            } catch (e) {
                return null;
            }
        }

        function shouldQueueAdminAlert(notification, initialCycle) {
            if (!notification || notification.type !== 'admin_alert') return false;
            const payload = parseAdminPayload(notification.message);
            const loginOnly = !!(payload && payload.on_login);
            if (loginOnly) return initialCycle;
            return true;
        }

        function showNotification(message, type = 'info') {
            const container = document.getElementById('toast-container') || createToastContainer();
            const notif = document.createElement('div');
            notif.className = `notification-toast ${type}`;
            
            let icon = 'fa-info-circle';
            if (type === 'success') icon = 'fa-check-circle';
            if (type === 'error') icon = 'fa-exclamation-circle';
            
            notif.innerHTML = `
                <i class="fas ${icon}" style="font-size: 1.2em;"></i>
                <div style="font-weight: 500; color: #333;">${message}</div>
            `;
            
            container.appendChild(notif);
            
            setTimeout(() => {
                notif.style.animation = 'fadeOut 0.5s forwards';
                setTimeout(() => notif.remove(), 500);
            }, 4000);
        }

        function createToastContainer() {
            const div = document.createElement('div');
            div.id = 'toast-container';
            div.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 10000; display: flex; flex-direction: column; gap: 10px; pointer-events: none;';
            document.body.appendChild(div);
            return div;
        }

        function toggleNotifications() {
            const overlay = document.getElementById('notificationsOverlay');
            isNotifOpen = !isNotifOpen;
            overlay.classList.toggle('is-open', isNotifOpen);
            overlay.setAttribute('aria-hidden', isNotifOpen ? 'false' : 'true');
            document.body.classList.toggle('home-panel-open', isNotifOpen);
            
            if (isNotifOpen) {
                loadNotifications();
            }
        }

        let lastKnownNotificationId = 0;

        async function checkUnreadNotifications() {
            try {
                const response = await fetch('php/api/get_notifications.php');
                const result = await response.json();
                
                if (result.success) {
                    // result.data es el array de notificaciones
                    const notifications = Array.isArray(result.data) ? result.data : [];
                    // El contador del badge ignora los avisos de administrador (modales)
                    const unread = notifications.filter(n => n.is_read == 0 && n.type !== 'admin_alert').length;
                    const badge = document.getElementById('notifBadge');
                    
                    if (unread > 0) {
                        badge.textContent = unread;
                        badge.style.display = 'flex';
                    } else {
                        badge.style.display = 'none';
                    }

                    // Detectar nuevas notificaciones en tiempo real
                    if (notifications.length > 0) {
                        // Obtener el ID mÃ¡s alto (mÃ¡s reciente)
                        const maxId = Math.max(...notifications.map(n => parseInt(n.id)));
                        
                        if (lastKnownNotificationId === 0) {
                            // Primera carga: mostrar comunicados pendientes (especialmente los de login).
                            const unreadAdminAlerts = notifications.filter(n => n.is_read == 0 && n.type === 'admin_alert');
                            unreadAdminAlerts.reverse().forEach(n => {
                                if (shouldQueueAdminAlert(n, true)) {
                                    adminAlertQueue.push(n);
                                }
                            });
                            lastKnownNotificationId = maxId;
                        } else if (maxId > lastKnownNotificationId) {
                            // Hay nuevas notificaciones
                            const newNotifs = notifications.filter(n => parseInt(n.id) > lastKnownNotificationId);
                            
                            newNotifs.forEach(n => {
                                if (n.type === 'admin_alert') {
                                    if (shouldQueueAdminAlert(n, false)) adminAlertQueue.push(n);
                                } else {
                                    showNotification(n.message, 'info');
                                }
                            });
                            lastKnownNotificationId = maxId;
                        }

                        if (adminAlertQueue.length > 0 && document.getElementById('adminMessageOverlay').style.display !== 'flex') {
                            showNextAdminAlert();
                        }
                    }
                    isInitialLoad = false; // Desactivar tras el primer chequeo exitoso
                }
            } catch (e) {
                console.error("Error verificando notificaciones:", e);
            }
        }

        function showNextAdminAlert() {
            if (!adminAlertQueue.length || document.querySelector('.dispatch[open]')) return;
            const n = adminAlertQueue.shift();
            
            const bodyEl = document.getElementById('adminMsgBody');
            const headEl = document.getElementById('adminMsgHeader');
            const imgEl = document.getElementById('adminMsgImg');
            const contentBox = document.getElementById('adminModalContent');
            const footerEl = document.getElementById('adminMsgFooter');
            const modalMain = document.getElementById('adminModalMain');
            currentAdminAlertEventId = null;
            
            modalMain.classList.remove('admin-modal--image');
            footerEl.style.display = 'block';
            contentBox.style.display = 'block';
            
            try {
                const data = JSON.parse(n.message);
                // Aceptar distintas variantes por compatibilidad de payload.
                const linkedId = Number(data?.evento_id ?? data?.event_id ?? 0);
                currentAdminAlertEventId = linkedId > 0 ? linkedId : null;
                if (data.mode === 'image') {
                    contentBox.style.display = 'none';
                    footerEl.style.display = 'none';
                    imgEl.src = data.url;
                    imgEl.style.display = 'block';
                    modalMain.classList.add('admin-modal--image');
                } else {
                    imgEl.style.display = 'none';
                    contentBox.className = 'admin-banner-style';
                    contentBox.style.background = `linear-gradient(135deg, ${data.gStart}, ${data.gEnd})`;
                    headEl.textContent = data.title;
                    headEl.style.color = 'white';
                    bodyEl.textContent = data.body;
                    bodyEl.style.color = 'rgba(255,255,255,0.9)';
                }
                contentBox.style.cursor = currentAdminAlertEventId ? 'pointer' : 'default';
                imgEl.style.cursor = currentAdminAlertEventId ? 'pointer' : 'default';
            } catch(e) {
                imgEl.style.display = 'none';
                contentBox.className = '';
                contentBox.style.background = 'white';
                headEl.style.color = '#4682B4';
                bodyEl.textContent = n.message;
                contentBox.style.cursor = 'default';
                imgEl.style.cursor = 'default';
            }
            document.getElementById('adminMessageOverlay').style.display = 'flex';
            
            // Marcar como leída inmediatamente al mostrarla
            fetch('php/api/mark_notification_read.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ notification_id: n.id })
            });
        }

        document.getElementById('adminModalContent').addEventListener('click', function() {
            goToLinkedAdminEvent();
        });
        document.getElementById('adminMsgImg').addEventListener('click', function() {
            goToLinkedAdminEvent();
        });

        function closeAdminAlert() {
            document.getElementById('adminMessageOverlay').style.display = 'none';
            if (adminAlertQueue.length > 0) {
                setTimeout(showNextAdminAlert, 300);
            }
        }

        async function loadNotifications() {
            const list = document.getElementById('notifList');
            list.innerHTML = '<div style="text-align:center; padding:20px; color:#666;">Cargando...</div>';
            
            try {
                const response = await fetch('php/api/get_notifications.php');
                const result = await response.json();
                
                if (result.success) {
                    const notifications = Array.isArray(result.data) ? result.data : [];
                    // Filtrar para que los comunicados reales (modales admin_alert) no salgan en la lista
                    const listNotifs = notifications.filter(n => n.type !== 'admin_alert');

                    if (listNotifs.length > 0) {
                        list.innerHTML = listNotifs.map(n => {
                            let actions = '';
                            let imageHtml = '';
                            
                            // LÃ³gica de imagen (Avatar o Escudo)
                            if (n.extra && n.extra.image) {
                                if (n.extra.image_type === 'shield') {
                                    imageHtml = `<div style="width: 50px; height: 50px; margin-right: 15px; flex-shrink: 0; display:flex; align-items:center; justify-content:center;"><img loading="lazy" decoding="async" src="${n.extra.image}" style="width: 100%; height: 100%; object-fit: contain; filter: drop-shadow(0 2px 3px rgba(0,0,0,0.3));"></div>`;
                                } else {
                                    imageHtml = `<div style="width: 50px; height: 50px; margin-right: 15px; flex-shrink: 0; border-radius: 50%; overflow: hidden; border: 2px solid #4682B4; box-shadow: 0 2px 5px rgba(0,0,0,0.2);"><img loading="lazy" decoding="async" src="${n.extra.image}" style="width: 100%; height: 100%; object-fit: cover;"></div>`;
                                }
                            } else {
                                // Icono por defecto si no hay imagen
                                imageHtml = `<div style="width: 50px; height: 50px; margin-right: 15px; flex-shrink: 0; border-radius: 50%; background: #eee; display: flex; align-items: center; justify-content: center; color: #888;"><i class="fas fa-bell"></i></div>`;
                            }

                            // Verificar estado real de la solicitud
                            const rawStatus = n.extra ? n.extra.status : 'pendiente';
                            const status = rawStatus ? rawStatus.toLowerCase() : 'pendiente';
                            const isPending = (status === 'pendiente' || status === 'pending');
                            const isAccepted = (status === 'aceptada' || status === 'accepted' || status === 'aceptado');
                            const isRejected = (status === 'rechazada' || status === 'rejected' || status === 'rechazado' || status === 'expirada');

                            if (!isPending) {
                                // YA RESPONDIDA: Mostrar estado con check/cruz
                                const statusText = isAccepted ? 'Aceptado' : 'Rechazado';
                                const statusColor = isAccepted ? '#4CAF50' : '#f44336';
                                const statusIcon = isAccepted ? 'fa-check-circle' : 'fa-times-circle';
                                actions = `
                                    <div style="color: ${statusColor}; font-weight: bold; margin-top: 8px; display: flex; align-items: center; gap: 6px; font-size: 0.9em;">
                                        <i class="fas ${statusIcon}"></i> ${statusText}
                                    </div>
                                `;
                            } else if (n.type === 'friend_request') {
                                // Botones Amistad
                                actions = `
                                    <div style="display:flex; gap:10px; margin-top:10px;">
                                        <button onclick="event.stopPropagation(); respondRequest(${n.related_id}, 'aceptar', 'friend', ${n.id})" style="flex:1; padding:8px; background:#4CAF50; color:white; border:none; border-radius:8px; cursor:pointer; font-weight:bold;">Aceptar</button>
                                        <button onclick="event.stopPropagation(); respondRequest(${n.related_id}, 'rechazar', 'friend', ${n.id})" style="flex:1; padding:8px; background:#f44336; color:white; border:none; border-radius:8px; cursor:pointer; font-weight:bold;">Rechazar</button>
                                    </div>
                                `;
                            } else if (n.type === 'group_invite') {
                                // Botones Grupo
                                actions = `
                                    <div style="display:flex; gap:10px; margin-top:10px;">
                                        <button onclick="event.stopPropagation(); respondRequest(${n.related_id}, 'aceptar', 'group_invite', ${n.id})" style="flex:1; padding:8px; background:#4CAF50; color:white; border:none; border-radius:8px; cursor:pointer; font-weight:bold;">Unirse</button>
                                        <button onclick="event.stopPropagation(); respondRequest(${n.related_id}, 'rechazar', 'group_invite', ${n.id})" style="flex:1; padding:8px; background:#f44336; color:white; border:none; border-radius:8px; cursor:pointer; font-weight:bold;">Rechazar</button>
                                    </div>
                                `;
                            } else if (n.type === 'room_invite' && n.is_read == 0) {
                                // Botones Invitacion a Sala
                                const roomCode = (n.extra && n.extra.room_code) ? n.extra.room_code : '';
                                if (roomCode) {
                                    actions = `
                                        <div style="display:flex; gap:10px; margin-top:10px;">
                                            <button onclick="event.stopPropagation(); respondRequest(${n.related_id}, 'aceptar', 'room_invite', ${n.id}, '${roomCode}')" style="flex:1; padding:8px; background:#4CAF50; color:white; border:none; border-radius:8px; cursor:pointer; font-weight:bold;">Unirse</button>
                                            <button onclick="event.stopPropagation(); respondRequest(${n.related_id}, 'rechazar', 'room_invite', ${n.id}, '${roomCode}')" style="flex:1; padding:8px; background:#f44336; color:white; border:none; border-radius:8px; cursor:pointer; font-weight:bold;">Rechazar</button>
                                        </div>
                                    `;
                                } else {
                                    actions = `
                                        <div style="color:#f44336; font-weight:bold; margin-top:8px; font-size:0.9em;">
                                            Invitacion no disponible
                                        </div>
                                    `;
                                }
                            } else if (n.type === 'join_request') {
                                // Botones Solicitud Ingreso
                                actions = `
                                    <div style="display:flex; gap:10px; margin-top:10px;">
                                        <button onclick="event.stopPropagation(); respondRequest(${n.related_id}, 'accept', 'join_request', ${n.id})" style="flex:1; padding:8px; background:#4CAF50; color:white; border:none; border-radius:8px; cursor:pointer; font-weight:bold;">Aceptar</button>
                                        <button onclick="event.stopPropagation(); respondRequest(${n.related_id}, 'reject', 'join_request', ${n.id})" style="flex:1; padding:8px; background:#f44336; color:white; border:none; border-radius:8px; cursor:pointer; font-weight:bold;">Rechazar</button>
                                    </div>
                                `;
                            }

                            return `
                            <div id="notif-item-${n.id}" class="notification-item ${n.is_read == 0 ? 'unread' : ''}" style="padding:15px; border-bottom:1px solid #eee; background:${n.is_read == 0 ? '#e8f4fd' : 'transparent'}; border-radius:8px; margin-bottom:5px; display: flex; align-items: flex-start; cursor: pointer;" onclick="markNotificationRead(${n.id}, this)">
                                ${imageHtml}
                                <div style="flex: 1;">
                                    <div style="font-size:1em; color:#333; font-weight:${n.is_read == 0 ? 'bold' : 'normal'}">${n.message}</div>
                                    <div style="font-size: 0.8em; color: #888; margin-top: 4px;">${new Date(n.created_at).toLocaleDateString()}</div>
                                    ${actions}
                                </div>
                            </div>
                        `}).join('');
                    } else {
                        list.innerHTML = '<div style="text-align:center; padding:20px; color:#666;">No tienes notificaciones</div>';
                    }
                } else {
                    list.innerHTML = '<div style="text-align:center; padding:20px; color:red;">Error al cargar</div>';
                }
            } catch (error) {
                console.error(error);
                list.innerHTML = '<div style="text-align:center; padding:20px; color:red;">Error de conexiÃ³n</div>';
            }
        }

        async function markNotificationRead(id, element) {
            // Si ya estÃ¡ leÃ­da, no hacer nada
            if (!element.classList.contains('unread')) return;
            
            try {
                // Actualizar UI inmediatamente
                element.classList.remove('unread');
                element.style.background = 'transparent';
                const msgDiv = element.querySelector('div[style*="font-weight:bold"]');
                if (msgDiv) msgDiv.style.fontWeight = 'normal';
                
                // Actualizar contador
                const badge = document.getElementById('notifBadge');
                if (badge) {
                    let count = parseInt(badge.textContent) || 0;
                    if (count > 0) {
                        count--;
                        badge.textContent = count;
                        if (count === 0) badge.style.display = 'none';
                    }
                }

                // Llamada al servidor en segundo plano
                await fetch('php/api/mark_notification_read.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ notification_id: id })
                });
            } catch (e) {
                console.error('Error marking read:', e);
            }
        }

        async function respondRequest(id, action, type, notificationId, roomCode = '') {
            let url = '';
            let body = {};
            let result = null;
            const isAccept = (action === 'aceptar' || action === 'accept');

            try {
                if (type === 'friend') {
                    url = 'php/api/respond_friend_request.php';
                    body = { request_id: id, action: action };
                } else if (type === 'group_invite') {
                    url = 'php/api/respond_group_invitation.php';
                    body = { invitation_id: id, action: action };
                } else if (type === 'join_request') {
                    url = 'php/api/respond_join_request.php';
                    body = { request_id: id, action: action };
                } else if (type === 'room_invite') {
                    if (!isAccept) {
                        result = { success: true, message: 'Invitacion rechazada' };
                    } else {
                        if (!roomCode || roomCode.length !== 6) {
                            GameDialog.alert('La invitacion ya no esta disponible');
                            return;
                        }
                        const joinResponse = await fetch('php/api/join_room.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({ room_code: roomCode })
                        });
                        result = await joinResponse.json();
                    }
                }

                if (type !== 'room_invite') {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify(body)
                    });

                    // Obtener texto primero para depurar si no es JSON valido
                    const text = await response.text();
                    try {
                        result = JSON.parse(text);
                    } catch (e) {
                        console.error('Respuesta del servidor no es JSON:', text);
                        GameDialog.alert('Error del servidor: ' + text.substring(0, 150) + '...');
                        return;
                    }
                }
                
                if (result.success) {
                    // Actualizar UI visualmente sin recargar
                    const item = document.getElementById(`notif-item-${notificationId}`);
                    if (item) {
                        // Quitar botones y poner mensaje de estado
                        const actionDiv = item.querySelector('div[style*="display:flex"]');
                        if (actionDiv) {
                            actionDiv.innerHTML = `
                                <div style="color: ${isAccept ? '#4CAF50' : '#f44336'}; font-weight: bold; margin-top: 10px; display: flex; align-items: center; gap: 5px;">
                                    <i class="fas ${isAccept ? 'fa-check-circle' : 'fa-times-circle'}"></i>
                                    ${isAccept ? 'Aceptado' : 'Rechazado'}
                                </div>
                            `;
                        }
                        // Marcar visualmente como leida
                        item.style.background = 'transparent';
                        const msgDiv = item.querySelector('div[style*="font-weight:bold"]');
                        if (msgDiv) msgDiv.style.fontWeight = 'normal';
                    }

                    // Marcar notificacion como leida
                    await fetch('php/api/mark_notification_read.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({ notification_id: notificationId })
                    });
                    checkUnreadNotifications();

                    if (type === 'room_invite' && isAccept) {
                        window.location.href = 'jugar?modo=sala&room=' + encodeURIComponent(roomCode);
                    }
                } else {
                    GameDialog.alert('Error: ' + result.message);
                }
            } catch (e) {
                console.error(e);
                GameDialog.alert('Error de conexion');
            }
        }

        // Cerrar dropdown al hacer click fuera
        // Ya manejado por el onclick del overlay

        // Iniciar chequeo
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(checkUnreadNotifications, 300); // Casi instantáneo al entrar
            setInterval(() => { if (!document.hidden) checkUnreadNotifications(); }, 20000);
        });

    </script>
    <script src="js/social.js?v=2"></script>
</body>
</html>

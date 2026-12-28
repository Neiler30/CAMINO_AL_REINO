<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../php/includes/db.php';
require_once '../php/includes/auth.php';
require_once '../php/includes/player_identity.php';
auth_require_admin($conn, '../index.php');
$activePage = 'usuarios';
identity_csrf();
if ($_SERVER['REQUEST_METHOD']==='POST' && (!identity_same_origin() || !hash_equals(identity_csrf(),(string)($_POST['csrf_token']??'')))) { http_response_code(403);exit('Tu sesión expiró. Recarga el panel.'); }

require_once __DIR__.'/../php/includes/player_center.php';
$avatarOptions=array_column(array_filter(character_catalog(),fn($c)=>$c['initial']&&$c['published']),'id');
// Lógica para crear usuario
if (isset($_POST['action']) && $_POST['action'] === 'create_user') {
    $username = identity_name((string)($_POST['username'] ?? ''));
    $email = identity_email((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $sexo = trim($_POST['sexo'] ?? 'masculino');
    $avatar = trim($_POST['avatar'] ?? 'peregrino');
    if(!in_array($avatar,$avatarOptions,true))exit('Selecciona un personaje inicial.');
    if ($username === '' || $email === '' || $password === '') {
        header("Location: usuarios?error=create_required");
        exit;
    }

    if (strlen($password) < 6) {
        header("Location: usuarios?error=create_password_short");
        exit;
    }

    if (identity_name_error($username) || !identity_email_valid($email) || strlen($password)>72) { header('Location: usuarios?error=create_invalid');exit; }
    $stmt = $conn->prepare("SELECT id FROM users WHERE email_login = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $exists = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($exists) {
        header("Location: usuarios?error=create_exists");
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $conn->begin_transaction();
        $created=identity_create_user($conn,$username,$email,$passwordHash,$sexo,$avatar,inTransaction:true);
        $test=isset($_POST['is_test']);
        if($test)pc_write($conn,$created['id'],'is_test',1);
        ach_q($conn,"INSERT INTO player_admin_log(operation_id,user_id,actor_id,action,reason,outcome,changes) VALUES(?,?,?,'create','Alta administrativa','aplicado',?)",[bin2hex(random_bytes(16)),$created['id'],$_SESSION['user_id'],st_json([['Cuenta',null,$test?'Prueba':'Jugador']])]);
        $conn->commit();$ok=true;
    }
    catch(IdentityEmailExists $e) { $conn->rollback(); header('Location: usuarios?error=create_exists');exit; }
    catch(Throwable $e) { $conn->rollback();error_log('Admin create user: '.$e->getMessage());$ok=false; }

    header("Location: usuarios?status=" . ($ok ? "created" : "create_failed"));
    exit;
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Jugadores · Administración</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka+One&display=swap" rel="stylesheet">
    <style>
    :root {
        --game-blue: #5ba4e5;
        --game-gold: #FFD700;
        --game-dark: #0f172a;
        --sidebar-width: 260px;
        --bg-dark: #020617;
        --card-dark: #1e293b;
        --text-light: #f8fafc;
        --border-dark: #334155;
    }

    body {
        background: var(--bg-dark);
        color: var(--text-light);
        font-family: 'Segoe UI', sans-serif;
    }

    .wrapper {
        display: flex;
        align-items: stretch;
        min-height: 100vh;
    }

    #sidebar {
        min-width: var(--sidebar-width);
        max-width: var(--sidebar-width);
        background: var(--game-dark);
        color: #fff;
    }

    #sidebar .sidebar-header {
        padding: 25px 20px;
        background: rgba(0, 0, 0, 0.4);
        text-align: center;
    }

    #sidebar .sidebar-header h3 {
        font-family: 'Fredoka One', sans-serif;
        color: var(--game-gold);
        font-size: 1.1rem;
        margin-top: 10px;
    }

    #sidebar ul.components {
        padding: 20px 0;
    }

    #sidebar ul li {
        padding: 10px 20px;
    }

    #sidebar ul li a {
        color: rgba(255, 255, 255, 0.7);
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    #sidebar ul li a img {
        width: 24px;
    }

    #sidebar ul li.active a {
        color: var(--game-gold);
        background: rgba(255, 255, 255, 0.05);
        border-left: 4px solid var(--game-gold);
    }

    #content {
        width: 100%;
    }

    .top-navbar {
        background: var(--card-dark);
        padding: 15px 30px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid var(--border-dark);
    }

    .page-title {
        color: var(--game-blue);
        font-family: 'Fredoka One', sans-serif;
        margin: 0;
        font-size: 1.5rem;
    }

    .main-container {
        padding: 30px;
    }

    .card {
        border: none;
        border-radius: 12px;
        background: #0f172a;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
    }

    .table {
        background-color: #0f172a !important;
        color: #ffffff !important;
    }

    .table thead th {
        background: #0f172a;
        color: #ffffff;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 1px;
        border: none;
    }

    .table tbody td {
        border-bottom: 1px solid var(--border-dark);
        background-color: #0f172a;
    }

    .table-hover tbody tr:hover {
        background-color: rgba(255, 255, 255, 0.02);
        color: white;
    }

    .lvl-badge {
        background: var(--game-blue);
        color: white;
        padding: 2px 8px;
        border-radius: 10px;
        font-size: 0.8rem;
        font-weight: bold;
    }

    .user-name-cell {
        color: #ffffff !important;
        font-size: 1rem;
    }

    .table .text-muted {
        color: #ffffff !important;
        opacity: 0.8;
    }

    .extra-small {
        font-size: 0.72rem;
    }

    .btn-game {
        background-color: #38bdf8;
        color: #fff;
        border: none;
        font-weight: 700;
        transition: all 0.2s ease;
    }

    .btn-game:hover {
        background-color: #0ea5e9;
        color: #fff;
    }

    .admin-banner-style {
        padding: 20px;
        color: white !important;
        text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
        text-align: center;
    }

    .Fredoka-One {
        font-family: 'Fredoka One', sans-serif;
    }

    .blink {
        animation: blinker 1.5s linear infinite;
    }

    @keyframes blinker {
        50% {
            opacity: 0.4;
        }
    }

    /* Custom Admin Modal */
    .custom-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 2000;
        backdrop-filter: blur(4px);
    }

    .custom-modal {
        background: #111c2c;
        padding: 40px;
        border-radius: 32px;
        width: 95%;
        max-width: 1100px;
        color: #ffffff;
        box-shadow: 0 30px 70px rgba(0, 0, 0, 0.7);
        border: 2px solid var(--game-blue);
    }

    .custom-modal .form-control {
        background: #020617;
        border: 1px solid #263449;
        color: white;
        border-radius: 14px;
        padding: 12px 16px;
        transition: 0.3s;
    }

    .custom-modal .form-control:focus {
        border-color: var(--game-blue);
        box-shadow: 0 0 15px rgba(91, 164, 229, 0.2);
        background: #020617;
    }

    .custom-modal .btn-light {
        background: #334155;
        color: white;
        border: none;
    }

    .custom-modal-header {
        font-family: 'Fredoka One', sans-serif;
        color: var(--game-blue);
        font-size: 1.5rem;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 12px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .modal-section-title {
        font-size: 0.7rem;
        font-weight: 800;
        color: var(--game-blue);
        text-transform: uppercase;
        letter-spacing: 1.5px;
        margin-bottom: 10px;
        opacity: 0.8;
    }

    .custom-modal label {
        color: #ffffff !important;
    }

    .custom-modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 20px;
    }

    .custom-modal .form-check-input:checked {
        background-color: var(--game-blue);
        border-color: var(--game-blue);
    }

    .nav-pills .nav-link {
        color: #94a3b8;
        font-weight: bold;
        border-radius: 12px;
        font-size: 0.75rem;
    }

    .nav-pills .nav-link.active {
        background-color: var(--game-blue);
        color: white;
    }

    .toast-notification {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 10px 14px;
        border-radius: 12px;
        color: white;
        z-index: 5000;
        font-weight: 700;
        box-shadow: 0 12px 25px rgba(0, 0, 0, 0.35);
        animation: slideUp 0.3s ease-out;
        display: flex;
        align-items: center;
        gap: 10px;
        max-width: 360px;
    }

    .toast-notification img {
        width: 28px;
        height: 28px;
        border-radius: 8px;
    }

    .confirm-modal {
        max-width: 520px !important;
        text-align: center;
    }

    .confirm-actions {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-top: 14px;
    }

    .avatar-picker {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(84px, 1fr));
        gap: 10px;
        margin-top: 8px;
    }

    .avatar-option {
        background: #020617;
        border: 1px solid #334155;
        border-radius: 10px;
        color: #fff;
        padding: 8px;
        text-align: center;
        cursor: pointer;
        font-size: .72rem;
    }

    .avatar-option img {
        width: 34px;
        height: 34px;
        border-radius: 999px;
        border: 1px solid #475569;
        margin-bottom: 4px;
    }

    .avatar-option.active {
        border-color: #38bdf8;
        box-shadow: 0 0 0 2px rgba(56, 189, 248, .25);
    }

    .upload-hint {
        font-size: .72rem;
        color: #94a3b8;
        margin-top: 6px;
    }

    .upload-thumb {
        position: relative;
        width: 68px;
        height: 68px;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #334155;
        background: #0b1220;
    }

    .upload-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .upload-thumb button {
        position: absolute;
        top: 3px;
        right: 3px;
        width: 20px;
        height: 20px;
        border: none;
        border-radius: 999px;
        background: rgba(239, 68, 68, 0.95);
        color: #fff;
        font-size: 12px;
        line-height: 1;
        cursor: pointer;
    }

    .scheduled-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 14px;
    }

    .scheduled-card {
        background: #0b1220;
        border: 1px solid #334155;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35);
    }

    .scheduled-preview {
        height: 120px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #1e293b, #0f172a);
        color: #fff;
        font-weight: 700;
        font-size: 0.85rem;
    }

    .scheduled-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .scheduled-content {
        padding: 12px;
        color: #fff;
    }

    .scheduled-meta {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        font-size: 0.75rem;
        color: #cbd5e1;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: .8px;
    }

    .scheduled-date {
        color: #93c5fd;
        font-weight: 700;
        margin-bottom: 4px;
        font-size: 0.9rem;
    }

    .scheduled-countdown {
        color: #f8fafc;
        font-size: .82rem;
        margin-bottom: 8px;
    }

    .scheduled-title {
        color: #fff;
        font-size: 0.9rem;
        line-height: 1.35;
        min-height: 40px;
    }

    .scheduled-empty {
        background: #0b1220;
        border: 1px dashed #334155;
        border-radius: 12px;
        padding: 20px;
        color: #cbd5e1;
        text-align: center;
    }

    @keyframes slideUp {
        from {
            transform: translateY(100px);
            opacity: 0;
        }

        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
    </style>
    <?php require __DIR__.'/includes/theme.php'; ?>
<link rel="stylesheet" href="css/player-center.css?v=1"></head>

<body class="admin-app" data-admin-page="usuarios">
    <div class="wrapper">
        <?php include __DIR__.'/includes/navigation.php'; ?>

        <div id="content">
            <nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-controls="sidebar"
                    aria-expanded="false" aria-label="Abrir menú"><span aria-hidden="true">☰</span></button>
                <h1 class="page-title">Centro de jugadores</h1>
                <div class="d-flex gap-2">

                    <button class="btn btn-outline-light btn-sm rounded-pill px-3 shadow-sm"
                        onclick="openScheduledMessagesModal()">
                        <i class="fas fa-clock me-2"></i> Programados
                    </button>
                </div>
            </nav>
            <?php include __DIR__.'/includes/toolbar.php'; ?>

            <?php include __DIR__.'/includes/player-list.php'; ?>
        </div>
    </div>
    <!-- MODAL PARA ENVIAR ALERTA -->
    <div id="adminAlertModal" class="custom-modal-overlay">
        <div class="custom-modal">
            <div class="custom-modal-header">
                <i class="fas fa-paper-plane"></i> COMUNICADO REAL
            </div>
            <div class="custom-modal-body">
                <div class="row g-4">
                    <!-- COLUMNA IZQUIERDA: CONFIGURACIÓN -->
                    <div class="col-md-6 border-end border-secondary-subtle pe-md-4">
                        <div class="mb-3">
                            <div class="modal-section-title">Destinatario</div>
                            <div id="targetUserDisplay"
                                class="p-2 bg-dark rounded-3 border border-secondary small mb-2 text-white-50">Para:
                                Seleccionado</div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="sendToAllCheck">
                                <label class="form-check-label small" for="sendToAllCheck">Enviar a todos los
                                    jugadores</label>
                            </div>
                        </div>

                        <!-- MODO NOTIFICACIÓN SIMPLE -->
                        <div id="simpleNotificationGroup" style="display: none;">
                            <div class="modal-section-title">Mensaje de Notificación</div>
                            <textarea id="simpleMessageInput" class="form-control" rows="5"
                                placeholder="Escribe el mensaje corto que aparecerá en la campana de notificaciones..."></textarea>
                        </div>

                        <!-- MODO BANNER DISEÑADOR -->
                        <div id="bannerDesignerGroup">
                            <ul class="nav nav-pills nav-justified mb-3 bg-dark p-1 rounded-4 border border-secondary"
                                id="alertTabs" role="tablist">
                                <li class="nav-item">
                                    <button class="nav-link active" id="text-tab" data-bs-toggle="pill"
                                        data-bs-target="#tabText" type="button">Diseñar Banner</button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link" id="image-tab" data-bs-toggle="pill"
                                        data-bs-target="#tabImage" type="button">Cargar Imagen</button>
                                </li>
                            </ul>

                            <div class="tab-content" id="alertTabsContent">
                                <!-- TAB TEXTO / BANNER -->
                                <div class="tab-pane fade show active" id="tabText" role="tabpanel">
                                    <div class="mb-2">
                                        <label class="extra-small text-white-50">Título del Aviso</label>
                                        <input type="text" id="adminTitleInput"
                                            class="form-control form-control-sm mb-2 alert-input"
                                            placeholder="Ej: ¡Aviso Importante!">
                                        <label class="extra-small text-white-50">Cuerpo del Mensaje</label>
                                        <textarea id="adminMessageInput" class="form-control alert-input" rows="3"
                                            placeholder="Escribe el mensaje oficial aquí..."></textarea>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-6">
                                            <label class="extra-small text-white-50">Color Inicio</label>
                                            <input type="color" id="alertGradientStart"
                                                class="form-control form-control-color w-100 bg-transparent border-secondary alert-input"
                                                value="#4682B4">
                                        </div>
                                        <div class="col-6">
                                            <label class="extra-small text-white-50">Color Fin</label>
                                            <input type="color" id="alertGradientEnd"
                                                class="form-control form-control-color w-100 bg-transparent border-secondary alert-input"
                                                value="#0f172a">
                                        </div>
                                    </div>
                                </div>
                                <!-- TAB IMAGEN CARGADA -->
                                <div class="tab-pane fade" id="tabImage" role="tabpanel">
                                    <div class="mb-3">
                                        <label class="extra-small text-white-50">Galería de Imágenes (Añade una o
                                            varias)</label>
                                        <div class="d-grid gap-2">
                                            <input type="file" id="adminImageFile" class="d-none" accept="image/*"
                                                multiple onchange="handleImageFile(this)">
                                            <button type="button" id="addImageBtn" class="btn btn-game btn-sm"
                                                onclick="document.getElementById('adminImageFile').click()">
                                                <i class="fas fa-plus-circle me-2"></i> Añadir Imagen
                                            </button>
                                        </div>
                                        <div class="upload-hint" id="uploadHint">Puedes agregar varias; cada imagen se
                                            enviará como modal separado.</div>
                                        <div id="imageThumbnails" class="d-flex flex-wrap gap-2 mt-3"></div>

                                        <div class="mt-3">
                                            <label class="extra-small text-white-50">O usar URL externa:</label>
                                            <input type="text" id="adminImageURL"
                                                class="form-control form-control-sm alert-input"
                                                placeholder="https://ejemplo.com/foto.jpg">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3 mt-3 border-top border-secondary pt-3">
                            <div class="modal-section-title">Programación (Opcional)</div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="scheduleCheck"
                                    onchange="document.getElementById('scheduleContainer').style.display = this.checked ? 'block' : 'none'">
                                <label class="form-check-label small" for="scheduleCheck">Programar envío para
                                    después</label>
                            </div>
                            <div id="scheduleContainer" style="display:none;">
                                <input type="datetime-local" id="scheduledTime"
                                    class="form-control form-control-sm bg-dark border-secondary text-white">
                            </div>
                        </div>

                        <div class="mb-1 mt-3 border-top border-secondary pt-2">
                            <div class="modal-section-title">Opciones de Visualización</div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="showAsBannerCheck" checked
                                    onchange="toggleAlertMode()">
                                <label class="form-check-label small" for="showAsBannerCheck">
                                    Mostrar como Banner (Modal Bloqueante)<br>
                                    <span class="extra-small opacity-50">Llegará como un comunicado a pantalla
                                        completa.</span>
                                </label>
                            </div>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="loginExclusiveCheck">
                                <label class="form-check-label small" for="loginExclusiveCheck">
                                    Auto-mostrar al entrar al juego (Login)<br>
                                    <span class="extra-small opacity-50">El modal saltará enseguida cuando el jugador
                                        inicie sesión.</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- COLUMNA DERECHA: VISTA PREVIA -->
                    <div class="col-md-6 d-flex flex-column justify-content-center" id="previewColumn">
                        <div class="modal-section-title text-center mb-2"><i class="fas fa-eye me-1"></i> Vista Previa
                            en Vivo</div>
                        <div id="alertPreviewHost"
                            class="rounded-4 overflow-hidden border border-secondary shadow-sm bg-dark d-flex align-items-center justify-content-center"
                            style="min-height: 350px; background-image: radial-gradient(circle, #1e293b 1px, transparent 1px); background-size: 20px 20px;">
                            <div id="textPreviewBox" class="admin-banner-style w-100" style="display: none;">
                                <h4 id="liveTitle" class="Fredoka-One mb-2"></h4>
                                <p id="liveBody" class="mb-0 opacity-75" style="font-size: 1.1rem;"></p>
                            </div>
                            <img id="imgPreviewBox" src=""
                                style="width: 100%; display: none; object-fit: contain; max-height: 350px; border-radius: 12px;">
                            <div id="previewPlaceholder" class="text-white-50 small text-center px-4">
                                <i class="fas fa-magic fa-2x mb-3 d-block"></i>
                                Completa los campos a la izquierda para previsualizar tu comunicado aquí.
                            </div>
                        </div>
                        <p class="extra-small text-center text-muted mt-3">
                            <i class="fas fa-info-circle me-1"></i> Así es como lo verá el jugador en su pantalla
                            principal.
                        </p>
                    </div>
                </div>
            </div>
            <div class="custom-modal-footer">
                <button class="btn btn-light btn-sm" onclick="closeAdminModal()">Cancelar</button>
                <button class="btn btn-primary btn-sm px-4" id="confirmSendBtn">
                    <i class="fas fa-paper-plane me-1"></i> Enviar Mensaje
                </button>
            </div>
        </div>
    </div>

    <div id="createUserModal" class="custom-modal-overlay">
        <div class="custom-modal">
            <div class="custom-modal-header">
                <i class="fas fa-user-plus"></i> CREAR USUARIO
            </div>
            <form method="POST" onsubmit="return submitCreateUserForm(event)">
                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars(identity_csrf(),ENT_QUOTES,'UTF-8') ?>">
                <input type="hidden" name="action" value="create_user">
                <input type="hidden" name="avatar" id="create_avatar" value="peregrino">
                <div class="custom-modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="extra-small text-muted d-block mb-1">Usuario</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="extra-small text-muted d-block mb-1">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="extra-small text-muted d-block mb-1">Contraseña</label>
                            <input type="password" name="password" class="form-control" minlength="6" required>
                        </div>
                        <div class="col-md-6">
                            <label class="extra-small text-muted d-block mb-1">Sexo</label>
                            <select name="sexo" class="form-control">
                                <option value="masculino">Masculino</option>
                                <option value="femenino">Femenino</option>
                            </select>
                        </div>
                        <label><input name="is_test" type="checkbox"> Cuenta de prueba · fuera de clasificaciones</label>
                    </div>
                    <div class="mt-4">
                        <div class="modal-section-title">Personaje</div>
                        <div class="avatar-picker" id="createAvatarPicker">
                            <?php foreach ($avatarOptions as $av): ?>
                            <button type="button" class="avatar-option" data-avatar="<?= htmlspecialchars($av) ?>"
                                onclick="selectAvatar('create', '<?= htmlspecialchars($av) ?>')">
                                <img src="../<?= htmlspecialchars(character_asset($av,"portrait")) ?>"
                                    alt="<?= htmlspecialchars($av) ?>"
                                    onerror="this.src='../imgs/mobile/characters/peregrino-portrait-v1.webp'">
                                <div><?= htmlspecialchars($av) ?></div>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="custom-modal-footer">
                    <button type="button" class="btn btn-light btn-sm"
                        onclick="closeCreateUserModal()">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Crear Usuario</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL DE INFORMACIÓN (PARA ERRORES) -->
    <div id="infoModal" class="custom-modal-overlay">
        <div class="custom-modal text-center">
            <div class="custom-modal-header justify-content-center" id="infoModalHeader" style="color: #e74c3c;"></div>
            <div class="custom-modal-body" id="infoModalBody"></div>
            <div class="custom-modal-footer justify-content-center">
                <button class="btn btn-secondary btn-sm"
                    onclick="document.getElementById('infoModal').style.display='none'">Entendido</button>
            </div>
        </div>
    </div>

    <div id="scheduledMessagesModal" class="custom-modal-overlay">
        <div class="custom-modal" style="max-width: 1000px;">
            <div class="custom-modal-header">
                <i class="fas fa-calendar-alt"></i> COMUNICADOS PROGRAMADOS
            </div>
            <div class="custom-modal-body">
                <div id="scheduledMessagesList" class="table-responsive"></div>
            </div>
            <div class="custom-modal-footer">
                <button class="btn btn-light btn-sm" onclick="closeScheduledMessagesModal()">Cerrar</button>
            </div>
        </div>
    </div>

    <div id="confirmActionModal" class="custom-modal-overlay">
        <div class="custom-modal confirm-modal">
            <div class="custom-modal-header justify-content-center">
                <img src="../imgs/icono.png" alt="Logo" style="width: 36px; height: 36px;"> Confirmar acción
            </div>
            <div id="confirmActionText" class="custom-modal-body text-white-50"></div>
            <div class="confirm-actions">
                <button class="btn btn-light btn-sm px-3" onclick="closeConfirmActionModal()">Cancelar</button>
                <button id="confirmActionOk" class="btn btn-danger btn-sm px-4">Confirmar</button>
            </div>
        </div>
    </div>

    <script>
    let currentTargetId = null;
    let uploadedImages = [];

    function closeAdminModal() {
        document.getElementById('adminAlertModal').style.display = 'none';
        document.getElementById('adminMessageInput').value = '';
        uploadedImages = [];
        renderUploadedThumbnails();
    }

    function showInfoModal(title, message) {
        document.getElementById('infoModalHeader').textContent = title;
        document.getElementById('infoModalBody').textContent = message;
        document.getElementById('infoModal').style.display = 'flex';
    }

    function showToast(msg, success = true) {
        const toast = document.createElement('div');
        toast.className = 'toast-notification';
        toast.style.background = success ? '#2ecc71' : '#e74c3c';
        toast.innerHTML = `<img src="../imgs/icono.png" alt="logo"><div>${msg}</div>`;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transition = '0.5s';
            setTimeout(() => toast.remove(), 500);
        }, 3000);
    }

    function openCreateUserModal() {
        document.getElementById('createUserModal').style.display = 'flex';
        selectAvatar('create', 'peregrino');
    }

    function closeCreateUserModal() {
        document.getElementById('createUserModal').style.display = 'none';
    }

    function selectAvatar(prefix, avatar) {
        const hiddenInput = document.getElementById(prefix + '_avatar');
        if (hiddenInput) hiddenInput.value = avatar;
        const picker = document.getElementById(prefix + 'AvatarPicker');
        if (!picker) return;
        picker.querySelectorAll('.avatar-option').forEach(el => {
            el.classList.toggle('active', el.dataset.avatar === avatar);
        });
    }

    function openConfirmActionModal(message, onConfirm, danger = true) {
        const modal = document.getElementById('confirmActionModal');
        const text = document.getElementById('confirmActionText');
        const okBtn = document.getElementById('confirmActionOk');
        text.textContent = message;
        okBtn.className = danger ? 'btn btn-danger btn-sm px-4' : 'btn btn-primary btn-sm px-4';
        okBtn.onclick = () => {
            closeConfirmActionModal();
            if (typeof onConfirm === 'function') onConfirm();
        };
        modal.style.display = 'flex';
    }

    function closeConfirmActionModal() {
        document.getElementById('confirmActionModal').style.display = 'none';
    }

    function submitCreateUserForm(event) {
        event.preventDefault();
        const form = event.target;
        openConfirmActionModal('¿Crear este nuevo usuario?', () => form.submit(), false);
        return false;
    }

    function formatCountdown(targetDateRaw) {
        const target = new Date(targetDateRaw.replace(' ', 'T'));
        const now = new Date();
        const diff = target - now;
        if (isNaN(target.getTime())) return 'Fecha inválida';
        if (diff <= 0) return 'Se ejecuta ahora';
        const totalSeconds = Math.floor(diff / 1000);
        const days = Math.floor(totalSeconds / 86400);
        const hours = Math.floor((totalSeconds % 86400) / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;
        if (days > 0) return `Faltan ${days}d ${hours}h ${minutes}m ${seconds}s`;
        return `Faltan ${hours}h ${minutes}m ${seconds}s`;
    }

    function startScheduledCountdowns() {
        const nodes = document.querySelectorAll('[data-countdown-target]');
        if (nodes.length === 0) return;
        const update = () => {
            nodes.forEach(node => {
                node.textContent = formatCountdown(node.dataset.countdownTarget || '');
            });
        };
        update();
        if (window._scheduledCountdownTimer) clearInterval(window._scheduledCountdownTimer);
        window._scheduledCountdownTimer = setInterval(update, 1000);
    }

    function closeScheduledMessagesModal() {
        document.getElementById('scheduledMessagesModal').style.display = 'none';
    }

    async function openScheduledMessagesModal() {
        const modal = document.getElementById('scheduledMessagesModal');
        const list = document.getElementById('scheduledMessagesList');
        modal.style.display = 'flex';
        list.innerHTML = '<div class="text-center py-4 text-white-50">Cargando comunicados programados...</div>';

        try {
            const response = await fetch('../php/api/admin_list_scheduled_notifications.php');
            const result = await response.json();

            if (!result.success) {
                list.innerHTML =
                    `<div class="alert alert-danger mb-0">${result.message || 'No se pudieron cargar los comunicados.'}</div>`;
                return;
            }

            const rows = Array.isArray(result.data) ? result.data : [];
            if (rows.length === 0) {
                list.innerHTML =
                    '<div class="scheduled-empty">No tienes modales o comunicados programados pendientes.</div>';
                return;
            }

            const cards = rows.map(row => {
                const preview = row.preview || 'Comunicado programado';
                const isImage = row.preview_mode === 'image' && row.preview_image;
                const previewHtml = isImage ?
                    `<img src="${row.preview_image}" alt="Vista previa del modal" onerror="this.parentElement.innerHTML='<span>Imagen no disponible</span>'">` :
                    `<span>${row.type}</span>`;

                return `
                        <article class="scheduled-card">
                            <div class="scheduled-preview">${previewHtml}</div>
                            <div class="scheduled-content">
                                <div class="scheduled-meta">
                                    <span>Destino: TODOS</span>
                                    <span>#${row.id}</span>
                                </div>
                                <div class="scheduled-date"><i class="fas fa-clock me-1"></i>${row.scheduled_at}</div>
                                <div class="scheduled-countdown" data-countdown-target="${row.scheduled_at}"></div>
                                <div class="scheduled-title">${preview}</div>
                            </div>
                        </article>
                    `;
            }).join('');

            list.innerHTML = `<div class="scheduled-grid">${cards}</div>`;
            startScheduledCountdowns();
        } catch (e) {
            list.innerHTML = '<div class="alert alert-danger mb-0">Error de conexión al cargar programados.</div>';
        }
    }

    function openGlobalAlert() {
        currentTargetId = 'all';
        document.getElementById('targetUserDisplay').textContent = `Para: TODOS LOS JUGADORES`;
        document.getElementById('sendToAllCheck').checked = true;

        // Forzar modo banner por defecto
        document.getElementById('showAsBannerCheck').checked = true;
        toggleAlertMode();

        document.getElementById('adminAlertModal').style.display = 'flex';
    }

    function sendAdminAlert(userId, username, isOnline) {
        if (!isOnline) {
            showInfoModal("Jugador Inactivo",
                `El jugador ${username} no está en línea. Inténtalo de nuevo cuando el indicador esté en verde.`);
            return;
        }
        currentTargetId = userId;
        document.getElementById('sendToAllCheck').checked = false;
        document.getElementById('targetUserDisplay').textContent = `Para: ${username}`;

        // Forzar modo banner por defecto
        document.getElementById('showAsBannerCheck').checked = true;
        toggleAlertMode();

        document.getElementById('adminAlertModal').style.display = 'flex';
    }

    function toggleAlertMode() {
        const isBanner = document.getElementById('showAsBannerCheck').checked;
        const simpleGroup = document.getElementById('simpleNotificationGroup');
        const designerGroup = document.getElementById('bannerDesignerGroup');
        const previewCol = document.getElementById('previewColumn');

        simpleGroup.style.display = isBanner ? 'none' : 'block';
        designerGroup.style.display = isBanner ? 'block' : 'none';
        previewCol.style.visibility = isBanner ? 'visible' : 'hidden';
    }

    document.getElementById('sendToAllCheck').onchange = function() {
        if (this.checked) {
            document.getElementById('targetUserDisplay').textContent = `Para: TODOS LOS JUGADORES`;
        } else {
            document.getElementById('targetUserDisplay').textContent = `Para: Usuario seleccionado`;
        }
    };

    function updateAlertPreview() {
        const activeTab = document.querySelector('#alertTabs .active')?.id;
        const placeholder = document.getElementById('previewPlaceholder');
        const textBox = document.getElementById('textPreviewBox');
        const imgBox = document.getElementById('imgPreviewBox');

        if (activeTab === 'text-tab') {
            const title = document.getElementById('adminTitleInput').value.trim();
            const body = document.getElementById('adminMessageInput').value.trim();
            const gStart = document.getElementById('alertGradientStart').value;
            const gEnd = document.getElementById('alertGradientEnd').value;

            imgBox.style.display = 'none';
            if (title || body) {
                placeholder.style.display = 'none';
                textBox.style.display = 'block';
                textBox.style.background = `linear-gradient(135deg, ${gStart}, ${gEnd})`;
                document.getElementById('liveTitle').textContent = title || 'TÍTULO';
                document.getElementById('liveBody').textContent = body || 'Cuerpo del mensaje...';
            } else {
                placeholder.style.display = 'block';
                textBox.style.display = 'none';
            }
        } else {
            textBox.style.display = 'none';
            const urlInput = document.getElementById('adminImageURL').value.trim();
            if (imgBox.src && imgBox.src.startsWith('data:')) {
                placeholder.style.display = 'none';
                imgBox.style.display = 'block';
            } else if (urlInput) {
                imgBox.src = urlInput;
                placeholder.style.display = 'none';
                imgBox.style.display = 'block';
            } else {
                placeholder.style.display = 'block';
                imgBox.style.display = 'none';
            }
        }
    }

    // Función para comprimir imágenes antes de enviar
    async function compressImage(base64Str, maxWidth = 1200, quality = 0.7) {
        return new Promise((resolve) => {
            const img = new Image();
            img.src = base64Str;
            img.onload = () => {
                const canvas = document.createElement('canvas');
                let width = img.width;
                let height = img.height;
                if (width > height) {
                    if (width > maxWidth) {
                        height *= maxWidth / width;
                        width = maxWidth;
                    }
                } else {
                    if (height > maxWidth) {
                        width *= maxWidth / height;
                        height = maxWidth;
                    }
                }
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, width, height);
                resolve(canvas.toDataURL('image/jpeg', quality));
            };
        });
    }

    function renderUploadedThumbnails() {
        const host = document.getElementById('imageThumbnails');
        const addBtn = document.getElementById('addImageBtn');
        const hint = document.getElementById('uploadHint');
        if (!host) return;

        if (uploadedImages.length === 0) {
            host.innerHTML = '';
            if (addBtn) addBtn.innerHTML = '<i class="fas fa-plus-circle me-2"></i> Añadir Imagen';
            if (hint) hint.textContent = 'Puedes agregar varias; cada imagen se enviará como modal separado.';
            return;
        }

        host.innerHTML = uploadedImages.map((img, index) => `
                <div class="upload-thumb">
                    <img src="${img}" alt="Imagen ${index + 1}">
                    <button type="button" title="Quitar" onclick="removeUploadedImage(${index})">&times;</button>
                </div>
            `).join('');

        if (addBtn) addBtn.innerHTML = '<i class="fas fa-plus-circle me-2"></i> Subir otra imagen';
        if (hint) hint.textContent = `${uploadedImages.length} imagen(es) cargada(s). Puedes seguir agregando más.`;
    }

    function removeUploadedImage(index) {
        if (index < 0 || index >= uploadedImages.length) return;
        uploadedImages.splice(index, 1);
        renderUploadedThumbnails();
        if (uploadedImages.length > 0) {
            document.getElementById('imgPreviewBox').src = uploadedImages[0];
            updateAlertPreview();
        } else {
            document.getElementById('imgPreviewBox').src = '';
            updateAlertPreview();
        }
    }

    async function handleImageFile(input) {
        if (input.files && input.files.length > 0) {
            const filesArray = Array.from(input.files);
            for (const file of filesArray) {
                const base64 = await new Promise(r => {
                    const reader = new FileReader();
                    reader.onload = e => r(e.target.result);
                    reader.readAsDataURL(file);
                });
                // Comprimir antes de guardar en la cola
                const compressed = await compressImage(base64);
                uploadedImages.push(compressed);
            }
            renderUploadedThumbnails();
            if (uploadedImages.length > 0) {
                document.getElementById('imgPreviewBox').src = uploadedImages[0];
                updateAlertPreview();
            }
            input.value = '';
        }
    }

    // Sincronización en tiempo real
    document.querySelectorAll('.alert-input').forEach(el => {
        el.addEventListener('input', updateAlertPreview);
    });
    document.querySelectorAll('#alertTabs .nav-link').forEach(tab => {
        tab.addEventListener('shown.bs.tab', updateAlertPreview);
    });

    document.getElementById('confirmSendBtn').onclick = async function() {
        const activeTab = document.querySelector('#alertTabs .active')?.id;
        const sendToAll = document.getElementById('sendToAllCheck').checked;
        const isBanner = document.getElementById('showAsBannerCheck').checked;
        const isLoginOnly = document.getElementById('loginExclusiveCheck').checked;
        const scheduleEnabled = document.getElementById('scheduleCheck').checked;
        const scheduledTimeRaw = document.getElementById('scheduledTime').value;
        let scheduledAt = null;

        if (scheduleEnabled) {
            if (!scheduledTimeRaw) {
                showToast('⚠️ Debes seleccionar fecha y hora de programación', false);
                return;
            }
            // datetime-local devuelve formato YYYY-MM-DDTHH:mm; lo normalizamos para backend/SQL.
            scheduledAt = scheduledTimeRaw.replace('T', ' ') + ':00';
        }

        const confirmBtn = this;
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';

        let messagesToSend = [];
        if (activeTab === 'text-tab') {
            const body = document.getElementById('adminMessageInput').value.trim();
            if (!body) {
                showToast('⚠️ Escribe el mensaje del banner', false);
                resetButton(confirmBtn);
                return;
            }
            messagesToSend.push({
                mode: 'text',
                title: document.getElementById('adminTitleInput').value.trim() || 'MENSAJE DEL REINO',
                body: body,
                gStart: document.getElementById('alertGradientStart').value,
                gEnd: document.getElementById('alertGradientEnd').value,
                on_login: isLoginOnly
            });
        } else {
            const urlInput = document.getElementById('adminImageURL').value.trim();
            if (uploadedImages.length > 0) {
                uploadedImages.forEach(imgBase64 => {
                    messagesToSend.push({
                        mode: 'image',
                        url: imgBase64,
                        on_login: isLoginOnly
                    });
                });
            } else if (urlInput) {
                messagesToSend.push({
                    mode: 'image',
                    url: urlInput,
                    on_login: isLoginOnly
                });
            } else {
                showToast('⚠️ Selecciona una foto o escribe una URL', false);
                resetButton(confirmBtn);
                return;
            }
        }

        try {
            let successCount = 0;
            for (const msgData of messagesToSend) {
                const response = await fetch('../php/api/admin_send_notification.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json', 'X-CSRF-Token': <?=json_encode(identity_csrf())?>
                    },
                    body: JSON.stringify({
                        user_id: sendToAll ? 'all' : currentTargetId,
                        message: JSON.stringify(msgData),
                        type: isBanner ? 'admin_alert' : 'info',
                        scheduled_at: scheduledAt
                    })
                });

                const result = await response.json();
                try {
                    if (result.success) {
                        successCount++;
                    } else {
                        showToast('❌ ' + result.message, false);
                        console.error('Error del servidor:', result.message);
                    }
                } catch (e) {
                    console.error('Error al procesar respuesta:', e);
                    showToast('❌ El servidor no respondió correctamente.', false);
                }
            }

            closeAdminModal();
            if (successCount > 0) {
                showToast(`✅ ${successCount} comunicado(s) enviado(s) correctamente`);
                uploadedImages = [];
                document.getElementById('adminImageFile').value = '';
                renderUploadedThumbnails();
            } else {
                showToast('❌ No se pudo enviar el mensaje', false);
            }
        } catch (e) {
            console.error(e);
            showToast('❌ Error de conexión', false);
        } finally {
            resetButton(confirmBtn);
        }
    };

    function resetButton(btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i> Enviar Mensaje';
    }

    (() => {
        const params = new URLSearchParams(window.location.search);
        const status = params.get('status');
        const error = params.get('error');

        if (status === 'deleted') showToast('Usuario eliminado correctamente', true);
        if (status === 'updated') showToast('Usuario actualizado correctamente', true);
        if (status === 'created') showToast('Usuario creado correctamente', true);
        if (status === 'create_failed') showToast('No se pudo crear el usuario', false);

        if (error === 'create_required') showToast('Completa usuario, email y contraseña', false);
        if (error === 'create_password_short') showToast('La contraseña debe tener al menos 6 caracteres', false);
        if (error === 'create_exists') showToast('El correo ya tiene una cuenta', false);
        if (error === 'create_invalid') showToast('Revisa el nombre, correo y contraseña', false);
    })();
    </script>
    <script src="js/admin-shell.js?v=2" defer></script>
    <script src="js/admin-phone-preview.js?v=2" defer></script>
<script src="../js/pulse-dispatch.js?v=1" data-key="<?=identity_csrf()?>" defer></script>
</body>

</html>

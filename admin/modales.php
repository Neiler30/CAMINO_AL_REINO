<?php
session_start();
require_once '../php/includes/db.php';
require_once '../php/includes/auth.php';
require_once '../php/includes/player_identity.php';
require_once '../includes/modales.php';

auth_require_admin($conn, '../index.php');

modales_ensure_schema($conn);
require_once __DIR__.'/includes/release_windows.php';
$csrf=identity_csrf();
if ($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($csrf,(string)($_SERVER['HTTP_X_CSRF_TOKEN']??$_POST['csrf']??''))) {
    http_response_code(403);
    exit('Recarga el panel para renovar la sesión.');
}
$releases=car_releases();
release_schema($conn);
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='release_window') {
    try {
        $_SESSION['notice_flash']=notice_update($conn,$releases,$_POST);
    } catch (InvalidArgumentException $e) {
        $_SESSION['notice_flash']=$e->getMessage();
    } catch (Throwable $e) {
        error_log('Error de vigencia de avisos '.$e->getCode());
        $_SESSION['notice_flash']='No se pudo guardar. Revisa la vigencia y vuelve a intentarlo.';
    }
    header('Location: modales#publicaciones',true,303);
    exit;
}

// Endpoint JSON para guardar modal desde el diseñador integrado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (is_array($data) && ($data['action'] ?? '') === 'crear_modal_desde_designer') {
        $titulo = trim((string)($data['titulo'] ?? ''));
        $mensaje = trim((string)($data['mensaje'] ?? ''));
        $imagen = trim((string)($data['imagen'] ?? ''));
        $activo = !empty($data['activo']) ? 1 : 0;
        $eventoId = isset($data['evento_id']) && $data['evento_id'] !== '' ? (int)$data['evento_id'] : null;
        $modoEnvio = trim((string)($data['modo_envio'] ?? 'login'));
        $allowedModes = ['login', 'once', 'scheduled_once'];
        if (!in_array($modoEnvio, $allowedModes, true)) {
            $modoEnvio = 'login';
        }
        $scheduledAt = null;
        if (!empty($data['scheduled_at'])) {
            $scheduledAt = str_replace('T', ' ', trim((string)$data['scheduled_at']));
            if (preg_match('/^\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}$/', $scheduledAt)) {
                $scheduledAt .= ':00';
            }
            $dt = DateTime::createFromFormat('Y-m-d H:i:s', $scheduledAt);
            if (!$dt || $dt->format('Y-m-d H:i:s') !== $scheduledAt) {
                $scheduledAt = null;
            }
        }

        if ($titulo === '' || $mensaje === '') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Título y mensaje son obligatorios']);
            exit;
        }

        if ($eventoId !== null) {
            $stmtVal = $conn->prepare("SELECT id FROM eventos WHERE id = ? LIMIT 1");
            $stmtVal->bind_param("i", $eventoId);
            $stmtVal->execute();
            $exists = $stmtVal->get_result()->fetch_assoc();
            $stmtVal->close();
            if (!$exists) $eventoId = null;
        }

        $stmt = $conn->prepare("INSERT INTO modales_globales (titulo, mensaje, imagen, evento_id, activo, modo_envio, scheduled_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssiiss", $titulo, $mensaje, $imagen, $eventoId, $activo, $modoEnvio, $scheduledAt);
        $ok = $stmt->execute();
        $stmt->close();

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => (bool)$ok, 'message' => $ok ? 'Modal guardado' : 'No se pudo guardar']);
        exit;
    }
}

if (isset($_POST['delete'])) {
    $id = (int)$_POST['delete'];
    $stmt = $conn->prepare("DELETE FROM modales_globales WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header('Location: modales#manuales');
    exit();
}

if (isset($_POST['toggle'])) {
    $id = (int)$_POST['toggle'];
    $stmt = $conn->prepare("UPDATE modales_globales SET activo = NOT activo WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header('Location: modales#manuales');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'crear_modal') {
    $titulo = trim($_POST['titulo'] ?? '');
    $mensaje = trim($_POST['mensaje'] ?? '');
    $imagen = trim($_POST['imagen'] ?? '');
    $eventoId = isset($_POST['evento_id']) && $_POST['evento_id'] !== '' ? (int)$_POST['evento_id'] : null;
    $activo = isset($_POST['activo']) ? 1 : 0;
    $modoEnvio = trim((string)($_POST['modo_envio'] ?? 'login'));
    $scheduledAt = trim((string)($_POST['scheduled_at'] ?? ''));
    if (!in_array($modoEnvio, ['login', 'once', 'scheduled_once'], true)) {
        $modoEnvio = 'login';
    }
    if ($scheduledAt !== '') {
        $scheduledAt = str_replace('T', ' ', $scheduledAt);
        if (preg_match('/^\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}$/', $scheduledAt)) {
            $scheduledAt .= ':00';
        }
    } else {
        $scheduledAt = null;
    }

    if ($titulo !== '' && $mensaje !== '') {
        if ($eventoId !== null) {
            $stmtVal = $conn->prepare("SELECT id FROM eventos WHERE id = ? LIMIT 1");
            $stmtVal->bind_param("i", $eventoId);
            $stmtVal->execute();
            $exists = $stmtVal->get_result()->fetch_assoc();
            $stmtVal->close();
            if (!$exists) $eventoId = null;
        }

        $stmt = $conn->prepare("INSERT INTO modales_globales (titulo, mensaje, imagen, evento_id, activo, modo_envio, scheduled_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssiiss", $titulo, $mensaje, $imagen, $eventoId, $activo, $modoEnvio, $scheduledAt);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: modales#manuales');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'editar_modal') {
    $id = (int)($_POST['id'] ?? 0);
    $titulo = trim($_POST['titulo'] ?? '');
    $mensaje = trim($_POST['mensaje'] ?? '');
    $imagen = trim($_POST['imagen'] ?? '');
    $eventoId = isset($_POST['evento_id']) && $_POST['evento_id'] !== '' ? (int)$_POST['evento_id'] : null;
    $activo = isset($_POST['activo']) ? 1 : 0;
    $modoEnvio = trim((string)($_POST['modo_envio'] ?? 'login'));
    $scheduledAt = trim((string)($_POST['scheduled_at'] ?? ''));
    if (!in_array($modoEnvio, ['login', 'once', 'scheduled_once'], true)) {
        $modoEnvio = 'login';
    }
    if ($scheduledAt !== '') {
        $scheduledAt = str_replace('T', ' ', $scheduledAt);
        if (preg_match('/^\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}$/', $scheduledAt)) {
            $scheduledAt .= ':00';
        }
    } else {
        $scheduledAt = null;
    }

    if ($id > 0 && $titulo !== '' && $mensaje !== '') {
        $stmt = $conn->prepare("UPDATE modales_globales SET titulo = ?, mensaje = ?, imagen = ?, evento_id = ?, activo = ?, modo_envio = ?, scheduled_at = ? WHERE id = ? LIMIT 1");
        $stmt->bind_param("sssiissi", $titulo, $mensaje, $imagen, $eventoId, $activo, $modoEnvio, $scheduledAt, $id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: modales#manuales');
    exit();
}

$eventos = [];
$resE = $conn->query("SELECT id, nombre FROM eventos ORDER BY nombre ASC");
if ($resE) $eventos = $resE->fetch_all(MYSQLI_ASSOC);

$usuarios = [];
$resU = $conn->query("SELECT id, username FROM users ORDER BY username ASC LIMIT 500");
if ($resU) $usuarios = $resU->fetch_all(MYSQLI_ASSOC);

$modales = [];
$res = $conn->query("
    SELECT m.id, m.titulo, m.mensaje, m.imagen, m.evento_id, m.activo, m.modo_envio, m.scheduled_at, m.created_at, e.nombre AS evento_nombre
    FROM modales_globales m
    LEFT JOIN eventos e ON e.id = m.evento_id
    ORDER BY m.id DESC
");
if ($res) $modales = $res->fetch_all(MYSQLI_ASSOC);

$editModal = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($modales as $m) {
        if ((int)$m['id'] === $editId) {
            $editModal = $m;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Avisos y mensajes · Administración</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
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
        min-height: 100vh;
    }

    #sidebar {
        min-width: var(--sidebar-width);
        max-width: var(--sidebar-width);
        background: var(--game-dark);
    }

    #sidebar .sidebar-header {
        padding: 25px 20px;
        background: rgba(0, 0, 0, 0.4);
        text-align: center;
    }

    #sidebar ul.components {
        padding: 20px 0;
    }

    #sidebar ul li {
        padding: 5px 20px;
    }

    #sidebar ul li a {
        color: rgba(255, 255, 255, 0.7);
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px;
        border-radius: 8px;
    }

    #sidebar ul li a img {
        width: 24px;
        height: 24px;
        object-fit: contain;
    }

    #sidebar ul li a:hover,
    #sidebar ul li.active a {
        color: var(--game-gold);
        background: rgba(255, 255, 255, 0.05);
    }

    #content {
        width: 100%;
    }

    .top-navbar {
        background: var(--card-dark);
        padding: 15px 30px;
        border-bottom: 1px solid var(--border-dark);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .main-container {
        padding: 24px;
    }

    .cardx {
        background: #111c2c;
        border: 1px solid #334155;
        border-radius: 14px;
        padding: 18px;
    }

    .table {
        color: #e2e8f0;
        --bs-table-bg: #0b1220;
        --bs-table-striped-bg: #111a2b;
        --bs-table-hover-bg: #17233a;
        --bs-table-border-color: #2d3f58;
        --bs-table-color: #e2e8f0;
    }

    .table thead th {
        color: #cbd5e1;
        background: #101a2d;
        border-bottom: 1px solid #2d3f58;
    }

    .preview-thumb {
        width: 72px;
        height: 44px;
        border-radius: 8px;
        object-fit: cover;
        border: 1px solid #334155;
        background: #0f172a
    }

    .badge-mode {
        background: #1d4ed8
    }

    .badge-schedule {
        background: #7c3aed
    }

    .form-control,
    .form-select {
        background: #0f172a;
        border: 1px solid #334155;
        color: #fff;
    }

    .custom-modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, .65);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 3000;
        backdrop-filter: blur(4px);
    }

    .custom-modal {
        background: #111c2c;
        border: 2px solid var(--game-blue);
        border-radius: 24px;
        width: 95%;
        max-width: 1080px;
        padding: 28px;
        color: #fff;
    }

    .modal-section-title {
        font-size: .72rem;
        color: #5ba4e5;
        text-transform: uppercase;
        letter-spacing: 1.2px;
        margin-bottom: 8px;
        font-weight: 700;
    }

    .toast-notification {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 10px 14px;
        border-radius: 12px;
        color: #fff;
        z-index: 5000;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 10px;
        max-width: 360px
    }

    .toast-notification img {
        width: 28px;
        height: 28px;
        border-radius: 8px
    }

    .upload-thumb {
        position: relative;
        width: 68px;
        height: 68px;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #334155;
        background: #0b1220
    }

    .upload-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover
    }

    .upload-thumb button {
        position: absolute;
        top: 3px;
        right: 3px;
        width: 20px;
        height: 20px;
        border: none;
        border-radius: 999px;
        background: rgba(239, 68, 68, .95);
        color: #fff;
        font-size: 12px;
        cursor: pointer
    }

    .upload-hint {
        font-size: .72rem;
        color: #94a3b8;
        margin-top: 6px
    }

    .scheduled-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 14px
    }

    .scheduled-card {
        background: #0b1220;
        border: 1px solid #334155;
        border-radius: 16px;
        overflow: hidden
    }

    .scheduled-preview {
        height: 120px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #1e293b, #0f172a);
        color: #fff;
        font-weight: 700
    }

    .scheduled-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover
    }

    .scheduled-content {
        padding: 12px;
        color: #fff
    }

    .scheduled-meta {
        display: flex;
        justify-content: space-between;
        font-size: .75rem;
        color: #cbd5e1;
        margin-bottom: 8px
    }

    .scheduled-date {
        color: #93c5fd;
        font-weight: 700;
        margin-bottom: 4px
    }

    .scheduled-countdown {
        font-size: .82rem;
        margin-bottom: 8px
    }
    </style>
    <link rel="stylesheet" href="css/admin-shell.css?v=2">
    <link rel="stylesheet" href="../css/release-dialog.css?v=2">
    <link rel="stylesheet" href="css/release-board.css?v=1">
</head>

<body class="admin-app" data-admin-page="modales">
    <div class="wrapper">
        <?php include __DIR__.'/includes/navigation.php'; ?>
        <div id="content">
            <nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-controls="sidebar"
                    aria-expanded="false" aria-label="Abrir menú"><span aria-hidden="true">☰</span></button>
                <h1 class="h4 mb-0">Avisos y mensajes</h1>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-light btn-sm rounded-pill px-3"
                        onclick="openScheduledMessagesModal()"><i class="fas fa-clock me-2"></i>Programados</button>
                    <button class="btn btn-primary btn-sm rounded-pill px-4" onclick="openGlobalAlert()"><i
                            class="fas fa-bullhorn me-2"></i>Nuevo comunicado</button>
                </div>
            </nav>
            <?php include __DIR__.'/includes/toolbar.php'; ?>
            <div class="main-container" id="admin-workspace" tabindex="-1">
                <?php require __DIR__.'/includes/release_board.php'; ?>
                <div class="cardx mb-3" id="manuales">
                    <h5 class="mb-1">Avisos manuales y eventos</h5>
                    <small class="text-secondary">Aquí aparecen los comunicados que guardes como modal global.</small>
                </div>
                <?php if ($editModal): ?>
                <div class="cardx mb-3">
                    <h6 class="mb-3">Editar modal #<?= (int)$editModal['id'] ?></h6>
                    <form method="post" class="row g-2">
                        <input type="hidden" name="csrf" value="<?= $csrf ?>">
                        <input type="hidden" name="action" value="editar_modal">
                        <input type="hidden" name="id" value="<?= (int)$editModal['id'] ?>">
                        <div class="col-md-4"><input required class="form-control" name="titulo"
                                value="<?= htmlspecialchars($editModal['titulo']) ?>" placeholder="Título"></div>
                        <div class="col-md-4"><input class="form-control" name="imagen"
                                value="<?= htmlspecialchars($editModal['imagen'] ?? '') ?>" placeholder="URL imagen">
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="evento_id">
                                <option value="">Sin evento</option>
                                <?php foreach ($eventos as $e): ?>
                                <option value="<?= (int)$e['id'] ?>"
                                    <?= ((int)$editModal['evento_id'] === (int)$e['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($e['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12"><textarea required class="form-control" rows="3" name="mensaje"
                                placeholder="Mensaje"><?= htmlspecialchars($editModal['mensaje']) ?></textarea></div>
                        <div class="col-md-4">
                            <select class="form-select" name="modo_envio">
                                <option value="login"
                                    <?= (($editModal['modo_envio'] ?? 'login') === 'login') ? 'selected' : '' ?>>Cada
                                    login</option>
                                <option value="once"
                                    <?= (($editModal['modo_envio'] ?? '') === 'once') ? 'selected' : '' ?>>Una sola vez
                                    por sesión</option>
                                <option value="scheduled_once"
                                    <?= (($editModal['modo_envio'] ?? '') === 'scheduled_once') ? 'selected' : '' ?>>Una
                                    sola vez programado</option>
                            </select>
                        </div>
                        <div class="col-md-4"><input class="form-control" type="datetime-local" name="scheduled_at"
                                value="<?= !empty($editModal['scheduled_at']) ? date('Y-m-d\TH:i', strtotime((string)$editModal['scheduled_at'])) : '' ?>">
                        </div>
                        <div class="col-md-4 d-flex align-items-center">
                            <label class="form-check-label me-3"><input class="form-check-input me-2" type="checkbox"
                                    name="activo" <?= (int)$editModal['activo'] === 1 ? 'checked' : '' ?>>Activo</label>
                            <button class="btn btn-primary btn-sm me-2" type="submit">Guardar</button>
                            <a class="btn btn-outline-light btn-sm" href="modales">Cancelar</a>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
                <div class="cardx">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Vista previa</th>
                                    <th>Título</th>
                                    <th>Evento conectado</th>
                                    <th>Modo envío</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($modales as $m): ?>
                                <tr>
                                    <td>#<?= (int)$m['id'] ?></td>
                                    <td>
                                        <?php if (!empty($m['imagen'])): ?>
                                        <img class="preview-thumb" src="<?= htmlspecialchars($m['imagen']) ?>"
                                            alt="preview">
                                        <?php else: ?>
                                        <div
                                            class="preview-thumb d-flex align-items-center justify-content-center text-white-50 small">
                                            Sin imagen</div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($m['titulo']) ?></td>
                                    <td><?= $m['evento_id'] ? htmlspecialchars($m['evento_nombre'] ?? ('Evento #' . $m['evento_id'])) : 'Sin evento' ?>
                                    </td>
                                    <td>
                                        <?php
                                $modo = (string)($m['modo_envio'] ?? 'login');
                                if ($modo === 'scheduled_once') {
                                    echo '<span class="badge badge-schedule">Una sola vez programado</span>';
                                    if (!empty($m['scheduled_at'])) {
                                        echo '<div class="small text-white-50 mt-1">' . htmlspecialchars((string)$m['scheduled_at']) . '</div>';
                                    }
                                } elseif ($modo === 'once') {
                                    echo '<span class="badge badge-mode">Una sola vez por sesión</span>';
                                } else {
                                    echo '<span class="badge badge-mode">Cada login</span>';
                                }
                            ?>
                                    </td>
                                    <td><span
                                            class="badge <?= (int)$m['activo'] === 1 ? 'bg-success' : 'bg-secondary' ?>"><?= (int)$m['activo'] === 1 ? 'Activo' : 'Inactivo' ?></span>
                                    </td>
                                    <td class="d-flex gap-1 flex-wrap">
                                        <a class="btn btn-sm btn-outline-info"
                                            href="?edit=<?= (int)$m['id'] ?>#manuales">Editar</a>
                                        <form method="post">
                                            <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                            <button class="btn btn-sm btn-outline-danger" name="delete" value="<?= (int)$m['id'] ?>"
                                                onclick="return confirm('¿Eliminar este modal?')">Eliminar</button>
                                            <button class="btn btn-sm btn-outline-light" name="toggle" value="<?= (int)$m['id'] ?>"><?= (int)$m['activo'] === 1 ? 'Desactivar' : 'Activar' ?></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="adminAlertModal" class="custom-modal-overlay">
        <div class="custom-modal">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0"><i class="fas fa-paper-plane me-2"></i>Diseñador de mensaje global</h4>
                <button class="btn btn-sm btn-outline-light" onclick="closeAdminModal()">Cerrar</button>
            </div>
            <div class="row g-4">
                <div class="col-md-6 border-end border-secondary-subtle pe-md-4">
                    <div class="mb-3">
                        <div class="modal-section-title">Destinatario</div>
                        <div id="targetUserDisplay"
                            class="p-2 bg-dark rounded-3 border border-secondary small mb-2 text-white-50">Para: TODOS
                            LOS JUGADORES</div>
                        <select id="targetUserSelect" class="form-select form-select-sm mb-2">
                            <option value="all">Todos los jugadores</option>
                            <?php foreach ($usuarios as $u): ?>
                            <option value="<?= (int)$u['id'] ?>"><?= htmlspecialchars($u['username']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <div class="modal-section-title">Conectar a evento</div>
                        <select id="connectEventSelect" class="form-select form-select-sm">
                            <option value="">Sin conexión</option>
                            <?php foreach ($eventos as $e): ?>
                            <option value="<?= (int)$e['id'] ?>"><?= htmlspecialchars($e['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="saveAsActiveModalCheck" checked>
                            <label class="form-check-label small" for="saveAsActiveModalCheck">Guardar también como
                                modal global activo</label>
                        </div>
                    </div>
                    <div id="bannerDesignerGroup">
                        <ul class="nav nav-pills nav-justified mb-3 bg-dark p-1 rounded-4 border border-secondary"
                            id="alertTabs" role="tablist">
                            <li class="nav-item"><button class="nav-link active" id="text-tab" data-bs-toggle="pill"
                                    data-bs-target="#tabText" type="button">Diseñar Banner</button></li>
                            <li class="nav-item"><button class="nav-link" id="image-tab" data-bs-toggle="pill"
                                    data-bs-target="#tabImage" type="button">Cargar Imagen</button></li>
                        </ul>
                        <div class="tab-content" id="alertTabsContent">
                            <div class="tab-pane fade show active" id="tabText">
                                <label class="extra-small text-white-50">Título</label>
                                <input type="text" id="adminTitleInput"
                                    class="form-control form-control-sm mb-2 alert-input"
                                    placeholder="Ej: Aviso importante">
                                <label class="extra-small text-white-50">Mensaje</label>
                                <textarea id="adminMessageInput" class="form-control alert-input" rows="3"
                                    placeholder="Mensaje oficial..."></textarea>
                                <div class="row g-2 mt-1">
                                    <div class="col-6"><input type="color" id="alertGradientStart"
                                            class="form-control form-control-color w-100 bg-transparent border-secondary alert-input"
                                            value="#4682B4"></div>
                                    <div class="col-6"><input type="color" id="alertGradientEnd"
                                            class="form-control form-control-color w-100 bg-transparent border-secondary alert-input"
                                            value="#0f172a"></div>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="tabImage">
                                <input type="file" id="adminImageFile" class="d-none" accept="image/*" multiple
                                    onchange="handleImageFile(this)">
                                <button type="button" id="addImageBtn" class="btn btn-primary btn-sm w-100"
                                    onclick="document.getElementById('adminImageFile').click()"><i
                                        class="fas fa-plus-circle me-2"></i>Añadir Imagen</button>
                                <div class="upload-hint" id="uploadHint">Puedes agregar varias; cada imagen se enviará
                                    como modal separado.</div>
                                <div id="imageThumbnails" class="d-flex flex-wrap gap-2 mt-3"></div>
                                <label class="extra-small text-white-50 mt-3">O URL externa</label>
                                <input type="text" id="adminImageURL" class="form-control form-control-sm alert-input"
                                    placeholder="https://ejemplo.com/foto.jpg">
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 border-top border-secondary pt-3">
                        <div class="modal-section-title">Programación</div>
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
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" id="loginExclusiveCheck">
                            <label class="form-check-label small" for="loginExclusiveCheck">Auto-mostrar al entrar al
                                juego (Login)</label>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 d-flex flex-column justify-content-center">
                    <div class="modal-section-title text-center mb-2"><i class="fas fa-eye me-1"></i>Vista previa</div>
                    <div id="alertPreviewHost"
                        class="rounded-4 overflow-hidden border border-secondary shadow-sm bg-dark d-flex align-items-center justify-content-center"
                        style="min-height: 350px; background-image: radial-gradient(circle, #1e293b 1px, transparent 1px); background-size: 20px 20px;">
                        <div id="textPreviewBox" class="w-100 p-4" style="display:none">
                            <h4 id="liveTitle" class="mb-2"></h4>
                            <p id="liveBody" class="mb-0 opacity-75"></p>
                        </div>
                        <img id="imgPreviewBox" src=""
                            style="width:100%;display:none;object-fit:contain;max-height:350px;border-radius:12px;">
                        <div id="previewPlaceholder" class="text-white-50 small text-center px-4"><i
                                class="fas fa-magic fa-2x mb-3 d-block"></i>Completa los campos para previsualizar.
                        </div>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-3">
                <button class="btn btn-light btn-sm" onclick="closeAdminModal()">Cancelar</button>
                <button class="btn btn-primary btn-sm px-4" id="confirmSendBtn"><i
                        class="fas fa-paper-plane me-1"></i>Enviar Mensaje</button>
            </div>
        </div>
    </div>

    <div id="scheduledMessagesModal" class="custom-modal-overlay">
        <div class="custom-modal" style="max-width: 1000px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Comunicados programados</h4>
                <button class="btn btn-sm btn-outline-light" onclick="closeScheduledMessagesModal()">Cerrar</button>
            </div>
            <div id="scheduledMessagesList" class="table-responsive"></div>
        </div>
    </div>

    <script>
    let currentTargetId = 'all';
    let uploadedImages = [];
    document.getElementById('targetUserSelect').addEventListener('change', function() {
        currentTargetId = this.value;
        document.getElementById('targetUserDisplay').textContent = this.value === 'all' ?
            'Para: TODOS LOS JUGADORES' : `Para: ${this.options[this.selectedIndex].text}`;
    });

    function showToast(msg, success = true) {
        const t = document.createElement('div');
        t.className = 'toast-notification';
        t.style.background = success ? '#2ecc71' : '#e74c3c';
        t.innerHTML = `<img src="../imgs/icono.png"><div>${msg}</div>`;
        document.body.appendChild(t);
        setTimeout(() => {
            t.style.opacity = '0';
            t.style.transition = '0.5s';
            setTimeout(() => t.remove(), 500)
        }, 3000)
    }

    function openGlobalAlert() {
        document.getElementById('adminAlertModal').style.display = 'flex';
    }

    function closeAdminModal() {
        document.getElementById('adminAlertModal').style.display = 'none';
        uploadedImages = [];
        renderUploadedThumbnails();
    }

    function updateAlertPreview() {
        const tab = document.querySelector('#alertTabs .active')?.id;
        const ph = document.getElementById('previewPlaceholder');
        const txt = document.getElementById('textPreviewBox');
        const img = document.getElementById('imgPreviewBox');
        if (tab === 'text-tab') {
            const title = document.getElementById('adminTitleInput').value.trim();
            const body = document.getElementById('adminMessageInput').value.trim();
            const s = document.getElementById('alertGradientStart').value;
            const e = document.getElementById('alertGradientEnd').value;
            img.style.display = 'none';
            if (title || body) {
                ph.style.display = 'none';
                txt.style.display = 'block';
                txt.style.background = `linear-gradient(135deg,${s},${e})`;
                document.getElementById('liveTitle').textContent = title || 'TÍTULO';
                document.getElementById('liveBody').textContent = body || 'Cuerpo...';
            } else {
                ph.style.display = 'block';
                txt.style.display = 'none';
            }
        } else {
            txt.style.display = 'none';
            const url = document.getElementById('adminImageURL').value.trim();
            if (img.src && img.src.startsWith('data:')) {
                ph.style.display = 'none';
                img.style.display = 'block';
            } else if (url) {
                img.src = url;
                ph.style.display = 'none';
                img.style.display = 'block';
            } else {
                ph.style.display = 'block';
                img.style.display = 'none';
            }
        }
    }
    async function compressImage(base64, maxWidth = 1200, quality = 0.7) {
        return new Promise((resolve) => {
            const img = new Image();
            img.src = base64;
            img.onload = () => {
                const c = document.createElement('canvas');
                let w = img.width,
                    h = img.height;
                if (w > h && w > maxWidth) {
                    h *= maxWidth / w;
                    w = maxWidth
                } else if (h > maxWidth) {
                    w *= maxWidth / h;
                    h = maxWidth
                }
                c.width = w;
                c.height = h;
                c.getContext('2d').drawImage(img, 0, 0, w, h);
                resolve(c.toDataURL('image/jpeg', quality));
            };
        });
    }

    function renderUploadedThumbnails() {
        const host = document.getElementById('imageThumbnails');
        const addBtn = document.getElementById('addImageBtn');
        const hint = document.getElementById('uploadHint');
        if (uploadedImages.length === 0) {
            host.innerHTML = '';
            addBtn.innerHTML = '<i class="fas fa-plus-circle me-2"></i>Añadir Imagen';
            hint.textContent = 'Puedes agregar varias; cada imagen se enviará como modal separado.';
            return;
        }
        host.innerHTML = uploadedImages.map((img, i) =>
            `<div class="upload-thumb"><img src="${img}"><button type="button" onclick="removeUploadedImage(${i})">&times;</button></div>`
            ).join('');
        addBtn.innerHTML = '<i class="fas fa-plus-circle me-2"></i>Subir otra imagen';
        hint.textContent = `${uploadedImages.length} imagen(es) cargada(s).`;
    }

    function removeUploadedImage(i) {
        uploadedImages.splice(i, 1);
        renderUploadedThumbnails();
        if (uploadedImages.length > 0) {
            document.getElementById('imgPreviewBox').src = uploadedImages[0]
        }
        updateAlertPreview();
    }
    async function handleImageFile(input) {
        if (input.files && input.files.length) {
            for (const f of Array.from(input.files)) {
                const b64 = await new Promise(r => {
                    const rd = new FileReader();
                    rd.onload = e => r(e.target.result);
                    rd.readAsDataURL(f)
                });
                uploadedImages.push(await compressImage(b64));
            }
            renderUploadedThumbnails();
            if (uploadedImages.length > 0) {
                document.getElementById('imgPreviewBox').src = uploadedImages[0];
                updateAlertPreview();
            }
            input.value = '';
        }
    }
    document.querySelectorAll('.alert-input').forEach(el => el.addEventListener('input', updateAlertPreview));
    document.querySelectorAll('#alertTabs .nav-link').forEach(tab => tab.addEventListener('shown.bs.tab',
        updateAlertPreview));
    document.getElementById('confirmSendBtn').onclick = async function() {
        const activeTab = document.querySelector('#alertTabs .active')?.id;
        const isLoginOnly = document.getElementById('loginExclusiveCheck').checked;
        const scheduleEnabled = document.getElementById('scheduleCheck').checked;
        const scheduledTimeRaw = document.getElementById('scheduledTime').value;
        const eventIdValue = document.getElementById('connectEventSelect').value;
        const parsedEventId = eventIdValue ? parseInt(eventIdValue, 10) : null;
        const saveActiveModal = document.getElementById('saveAsActiveModalCheck').checked;
        let scheduledAt = null;
        if (scheduleEnabled) {
            if (!scheduledTimeRaw) {
                showToast('⚠️ Debes seleccionar fecha y hora de programación', false);
                return;
            }
            scheduledAt = scheduledTimeRaw.replace('T', ' ') + ':00';
        }

        const btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';

        let messages = [];
        if (activeTab === 'text-tab') {
            const body = document.getElementById('adminMessageInput').value.trim();
            if (!body) {
                showToast('⚠️ Escribe el mensaje del banner', false);
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Enviar Mensaje';
                return;
            }
            messages.push({
                mode: 'text',
                title: document.getElementById('adminTitleInput').value.trim() || 'MENSAJE DEL REINO',
                body,
                gStart: document.getElementById('alertGradientStart').value,
                gEnd: document.getElementById('alertGradientEnd').value,
                on_login: isLoginOnly,
                evento_id: parsedEventId
            });
        } else {
            const url = document.getElementById('adminImageURL').value.trim();
            if (uploadedImages.length > 0) {
                uploadedImages.forEach(i => messages.push({
                    mode: 'image',
                    url: i,
                    on_login: isLoginOnly,
                    evento_id: parsedEventId
                }));
            } else if (url) {
                messages.push({
                    mode: 'image',
                    url,
                    on_login: isLoginOnly,
                    evento_id: parsedEventId
                });
            } else {
                showToast('⚠️ Selecciona una foto o escribe una URL', false);
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Enviar Mensaje';
                return;
            }
        }

        try {
            let ok = 0;
            for (const msg of messages) {
                const r = await fetch('../php/api/admin_send_notification.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json','X-CSRF-Token': <?=json_encode(identity_csrf())?>
                    },
                    body: JSON.stringify({
                        user_id: currentTargetId,
                        message: JSON.stringify(msg),
                        type: 'admin_alert',
                        scheduled_at: scheduledAt
                    })
                });
                const j = await r.json();
                if (j.success) ok++;
                else showToast('❌ ' + j.message, false);
            }

            if (ok > 0) {
                if (saveActiveModal) {
                    const first = messages[0];
                    const modalTitle = (first.mode === 'text' ? (first.title || 'MENSAJE DEL REINO') :
                        'Comunicado con imagen');
                    const modalMessage = (first.mode === 'text' ? (first.body || '') :
                        'Toca para abrir el comunicado');
                    const modalImage = (first.mode === 'image' ? (first.url || '') : '');
                    const modalMode = scheduleEnabled ? 'scheduled_once' : (isLoginOnly ? 'login' : 'once');
                    const saveResp = await fetch('modales.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json','X-CSRF-Token': <?=json_encode($csrf)?>
                        },
                        body: JSON.stringify({
                            action: 'crear_modal_desde_designer',
                            titulo: modalTitle,
                            mensaje: modalMessage,
                            imagen: modalImage,
                            evento_id: parsedEventId,
                            activo: 1,
                            modo_envio: modalMode,
                            scheduled_at: scheduledAt
                        })
                    });
                    const saveJson = await saveResp.json();
                    if (!saveJson.success) {
                        showToast('⚠️ Comunicado enviado, pero no se guardó como modal global', false);
                    }
                }
                showToast(`✅ ${ok} comunicado(s) enviado(s) correctamente`);
                closeAdminModal();
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast('❌ No se pudo enviar el mensaje', false);
            }
        } catch (e) {
            showToast('❌ Error de conexión', false);
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Enviar Mensaje';
        }
    };

    function formatCountdown(raw) {
        const t = new Date(raw.replace(' ', 'T'));
        const d = t - new Date();
        if (isNaN(t.getTime())) return 'Fecha inválida';
        if (d <= 0) return 'Se ejecuta ahora';
        const s = Math.floor(d / 1000),
            dd = Math.floor(s / 86400),
            hh = Math.floor((s % 86400) / 3600),
            mm = Math.floor((s % 3600) / 60),
            ss = s % 60;
        return dd > 0 ? `Faltan ${dd}d ${hh}h ${mm}m ${ss}s` : `Faltan ${hh}h ${mm}m ${ss}s`;
    }

    function startScheduledCountdowns() {
        const nodes = document.querySelectorAll('[data-countdown-target]');
        if (!nodes.length) return;
        const up = () => nodes.forEach(n => n.textContent = formatCountdown(n.dataset.countdownTarget || ''));
        up();
        if (window._scheduledCountdownTimer) clearInterval(window._scheduledCountdownTimer);
        window._scheduledCountdownTimer = setInterval(up, 1000);
    }

    function openScheduledMessagesModal() {
        const m = document.getElementById('scheduledMessagesModal');
        const list = document.getElementById('scheduledMessagesList');
        m.style.display = 'flex';
        list.innerHTML = '<div class="text-center py-4 text-white-50">Cargando comunicados programados...</div>';
        fetch('../php/api/admin_list_scheduled_notifications.php').then(r => r.json()).then(result => {
            if (!result.success) {
                list.innerHTML =
                    `<div class="alert alert-danger mb-0">${result.message||'No se pudieron cargar los comunicados.'}</div>`;
                return;
            }
            const rows = Array.isArray(result.data) ? result.data : [];
            if (rows.length === 0) {
                list.innerHTML =
                    '<div class="alert alert-secondary mb-0">No tienes comunicados programados pendientes.</div>';
                return;
            }
            const cards = rows.map(row => {
                const preview = row.preview || 'Comunicado programado';
                const isImage = row.preview_mode === 'image' && row.preview_image;
                const ph = isImage ?
                    `<img src="${row.preview_image}" onerror="this.parentElement.innerHTML='<span>Imagen no disponible</span>'">` :
                    `<span>${row.type}</span>`;
                return `<article class="scheduled-card"><div class="scheduled-preview">${ph}</div><div class="scheduled-content"><div class="scheduled-meta"><span>Destino: TODOS</span><span>#${row.id}</span></div><div class="scheduled-date"><i class="fas fa-clock me-1"></i>${row.scheduled_at}</div><div class="scheduled-countdown" data-countdown-target="${row.scheduled_at}"></div><div>${preview}</div></div></article>`
            }).join('');
            list.innerHTML = `<div class="scheduled-grid">${cards}</div>`;
            startScheduledCountdowns();
        }).catch(() => {
            list.innerHTML =
                '<div class="alert alert-danger mb-0">Error de conexión al cargar programados.</div>';
        });
    }

    function closeScheduledMessagesModal() {
        document.getElementById('scheduledMessagesModal').style.display = 'none';
    }
    </script>
    <script src="js/admin-shell.js?v=3" defer></script>
    <script src="js/admin-phone-preview.js?v=2" defer></script>
</body>

</html>
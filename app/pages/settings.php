<?php
session_start();

// Determinar página de retorno
$returnPage = $_GET['from'] ?? 'home';
if ($returnPage === 'index') {
    $returnPage = './';
} elseif ($returnPage === 'profile') {
    $returnPage = 'perfil';
} elseif ($returnPage === 'ranking') {
    $returnPage = 'ranking';
} elseif ($returnPage === 'rewards') {
    $returnPage = 'premios';
} else {
    $returnPage = 'inicio';
}

// Incluir conexión a base de datos
include_once 'php/includes/db.php';

// Verificar si el usuario está logueado (excepto si viene de index)
if (!isset($_SESSION['user_id']) && $returnPage !== './') {
    header('Location: ./');
    exit();
}

// Obtener información del usuario
$userId = (int)($_SESSION['user_id'] ?? 0);
$stmt = $conn->prepare("SELECT username, level FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$userName = 'Peregrino';
$userLevel = 1;

if ($result->num_rows > 0) {
    $userData = $result->fetch_assoc();
    $userName = htmlspecialchars($userData['username']);
    $userLevel = $userData['level'] ?? 1;
}
$stmt->close();

// Obtener configuración del usuario (si existe)
$musicOn = true;
$soundOn = true;
$language = 'es';
$difficulty = 'normal';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Ajustes - Camino al Reino</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/game-ui.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="imgs/icono.jpg" type="image/jpeg">
    <script src="js/audio.js?v=17"></script>
    <style>
        .settings-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .settings-container {
            background: white;
            border-radius: 20px;
            width: 90%;
            max-width: 420px;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 10px 40px rgba(0,0,0,0.4);
            position: relative;
            padding: 30px 20px;
        }

        .settings-header {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
        }

        .settings-title {
            font-family: 'Fredoka One', sans-serif;
            color: #4682B4;
            font-size: 2em;
            margin: 0;
        }

        .close-btn {
            position: absolute;
            top: -15px;
            right: -15px;
            background: #E74C3C;
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 1.5em;
            cursor: pointer;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            transition: all 0.3s ease;
        }

        .close-btn:hover {
            background: #C0392B;
            transform: scale(1.1);
        }

        .settings-item {
            display: flex;
            align-items: center;
            padding: 15px;
            margin-bottom: 10px;
            background: #f8f9fa;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .settings-item:hover {
            background: #e9ecef;
        }

        .settings-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #4682B4 0%, #36648B 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8em;
            margin-right: 15px;
            box-shadow: 0 4px 8px rgba(70, 130, 180, 0.3);
            flex-shrink: 0;
        }

        .settings-content {
            flex: 1;
        }

        .settings-label {
            font-family: 'Fredoka One', sans-serif;
            color: #4682B4;
            font-size: 1.1em;
            font-weight: bold;
            margin: 0;
        }

        .settings-value {
            color: #666;
            font-size: 0.95em;
            margin: 3px 0 0 0;
        }

        .settings-toggle {
            width: 50px;
            height: 30px;
            background: #ccc;
            border-radius: 15px;
            position: relative;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
        }

        .settings-toggle.active {
            background: #27AE60;
        }

        .toggle-circle {
            position: absolute;
            width: 26px;
            height: 26px;
            background: white;
            border-radius: 50%;
            top: 2px;
            left: 2px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .settings-toggle.active .toggle-circle {
            left: 22px;
        }

        .settings-select {
            padding: 8px 12px;
            border: 2px solid #4682B4;
            border-radius: 8px;
            font-size: 0.95em;
            color: #4682B4;
            font-weight: bold;
            cursor: pointer;
            background: white;
            transition: all 0.3s ease;
        }

        .settings-select:hover {
            background: #f0f4ff;
        }

        .divider {
            height: 2px;
            background: linear-gradient(90deg, transparent, #4682B4, transparent);
            margin: 20px 0;
        }

        .settings-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #e0e0e0;
        }

        .footer-text {
            color: #999;
            font-size: 0.9em;
            margin: 5px 0;
        }

        .version {
            color: #bbb;
            font-size: 0.85em;
        }
    </style>
<link rel="stylesheet" href="css/kingdom-mobile.css?v=9">
<meta name="theme-color" content="#153d53">
<link rel="stylesheet" href="css/realm-cartoon.css?v=14">
</head>
<body class="kingdom-page kingdom-settings game-shared-page standalone-settings-page">
    <?php $gameHudActive = 'home'; include dirname(__DIR__, 2) . '/includes/game_hud.php'; ?>
    <div class="settings-modal">
        <div class="settings-container">
            <!-- HEADER CON BOTÓN CERRAR -->
            <div class="settings-header">
                <h1 class="settings-title"><i class="fas fa-cog"></i> Ajustes</h1>
                <button class="close-btn" onclick="closeSettings()">✕</button>
            </div>

            <!-- MÚSICA -->
            <div class="settings-item">
                <div class="settings-icon">
                    <i class="fas fa-music"></i>
                </div>
                <div class="settings-content">
                    <p class="settings-label">Música</p>
                    <p class="settings-value" id="musicStatus">Activada</p>
                </div>
                <button class="settings-toggle active" id="musicToggle" onclick="toggleMusic()">
                    <div class="toggle-circle"></div>
                </button>
                <div class="realm-mix-row"><input type="range" min="0" max="100" data-mix="music" aria-label="Volumen de música"><output aria-hidden="true"></output></div>
            </div>

            <!-- EFECTOS DE SONIDO -->
            <div class="settings-item">
                <div class="settings-icon">
                    <i class="fas fa-volume-up"></i>
                </div>
                <div class="settings-content">
                    <p class="settings-label">Efectos de Sonido</p>
                    <p class="settings-value" id="soundStatus">Activados</p>
                </div>
                <button class="settings-toggle active" id="soundToggle" onclick="toggleSound()">
                    <div class="toggle-circle"></div>
                </button>
                <div class="realm-mix-row"><input type="range" min="0" max="100" data-mix="sound" aria-label="Volumen de efectos"><output aria-hidden="true"></output></div>
            </div>

            <div class="divider"></div>


            <?php include dirname(__DIR__,2).'/includes/audio-mixer.php'; include dirname(__DIR__,2).'/includes/pulse.php'; ?>
            <!-- IDIOMA -->
            <div class="settings-item">
                <div class="settings-icon">
                    <i class="fas fa-globe"></i>
                </div>
                <div class="settings-content">
                    <p class="settings-label">Idioma</p>
                    <p class="settings-value">Español</p>
                </div>
                <select class="settings-select" id="languageSelect" onchange="changeLanguage()">
                    <option value="es" selected>Español</option>
                    <option value="en">English</option>
                    <option value="pt">Português</option>
                </select>
            </div>

            <div class="divider"></div>

            <!-- GUARDADO EN NUBE -->
            <div class="settings-item">
                <div class="settings-icon">
                    <i class="fas fa-cloud"></i>
                </div>
                <div class="settings-content">
                    <p class="settings-label">Guardado en Nube</p>
                    <p class="settings-value">Tu progreso se guarda automáticamente</p>
                </div>
                <button class="settings-toggle active" disabled>
                    <div class="toggle-circle"></div>
                </button>
            </div>

            <div class="divider"></div>

        
            <!-- ACERCA DE -->
            <div class="settings-item">
                <div class="settings-icon">
                    <i class="fas fa-info-circle"></i>
                </div>
                <div class="settings-content">
                    <p class="settings-label">Acerca de</p>
                    <p class="settings-value">Camino al Reino v<?= CAR_VERSION ?></p>
                </div>
            </div>

            <!-- PIE DE PÁGINA -->
            <?php if ($gameHudIsAdmin): ?>
            <a class="game-admin-entry" href="admin/"><img src="imgs/mobile/icons/ranking-v1.webp" alt="" width="40" height="40"><span><strong>Panel de administración</strong><small>Gestionar el juego</small></span><span aria-hidden="true">›</span></a>
            <?php endif; ?>
            <div class="settings-footer">
                <p class="footer-text">Camino al Reino</p>
                <p class="footer-text">Aprende la Biblia jugando</p>
                <?php include dirname(__DIR__, 2).'/includes/developer-credit.php'; ?>
            </div>
        </div>
    </div>

    <script>
        // Cargar estado de música y sonidos al abrir
        window.addEventListener('load', function() {
            const musicEnabled = localStorage.getItem('musicEnabled') !== 'false'; // true por defecto
            const soundEnabled = localStorage.getItem('soundEnabled') !== 'false'; // true por defecto
            
            const musicToggle = document.getElementById('musicToggle');
            const soundToggle = document.getElementById('soundToggle');
            const musicStatus = document.getElementById('musicStatus');
            const soundStatus = document.getElementById('soundStatus');
            
            if (musicEnabled) {
                musicToggle.classList.add('active');
                musicStatus.textContent = 'Activada';
            } else {
                musicToggle.classList.remove('active');
                musicStatus.textContent = 'Desactivada';
            }
            
            if (soundEnabled) {
                soundToggle.classList.add('active');
                soundStatus.textContent = 'Activados';
            } else {
                soundToggle.classList.remove('active');
                soundStatus.textContent = 'Desactivados';
            }
        });

        function closeSettings() {
            const returnPage = '<?php echo $returnPage; ?>';
            window.location.href = returnPage;
        }

        function toggleMusic() {
            const toggle = document.getElementById('musicToggle');
            const status = document.getElementById('musicStatus');
            const isActive = !toggle.classList.contains('active');
            
            toggle.classList.toggle('active');
            status.textContent = isActive ? 'Activada' : 'Desactivada';
            
            // Guardar estado en localStorage
            localStorage.setItem('musicEnabled', isActive);
            
            // Actualizar estado de la música
            audio.updateMusicState(isActive);
        }

        function toggleSound() {
            const toggle = document.getElementById('soundToggle');
            const status = document.getElementById('soundStatus');
            const isActive = !toggle.classList.contains('active');
            
            toggle.classList.toggle('active');
            status.textContent = isActive ? 'Activados' : 'Desactivados';
            
            // Guardar estado en localStorage
            localStorage.setItem('soundEnabled', isActive);
            
            // Actualizar estado del sonido
            audio.updateSoundState(isActive);
        }

        function changeDifficulty() {
            const select = document.getElementById('difficultySelect');
            const difficulty = select.value;
            console.log('Dificultad cambiada a:', difficulty);
        }

        function changeLanguage() {
            const select = document.getElementById('languageSelect');
            const language = select.value;
            console.log('Idioma cambiado a:', language);
        }
    </script>
</body>
</html>

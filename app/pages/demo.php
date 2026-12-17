<?php
session_start();

// Simulamos datos de demo
$userLevel = 1;
$userPoints = 0;
$currentStage = "Génesis – El Principio";
$stageDescription = "Comienza tu camino espiritual...";
$isDemoMode = true;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Camino al Reino - Demo</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/game-ui.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="imgs/icono.jpg" type="image/jpeg">
</head>
<body class="game-shared-page">
    <div class="game-container demo-mode">
        <?php $gameHudActive = 'camino'; include dirname(__DIR__, 2) . '/includes/game_hud.php'; ?>
        <!-- VIDEO DE FONDO -->
        <video class="video-background" autoplay muted loop>
            <source src="imgs/peregrino.mp4" type="video/mp4">
        </video>

        <!-- HUD SUPERIOR -->
        <div class="hud-top">
            <div class="hud-left">
                <div class="hud-item" onclick="goHome()" style="cursor: pointer;">
                    <img src="imgs/icono.png" alt="Inicio" style="height: 28px; width: auto; display: block;">
                </div>
            </div>

            <div class="hud-center">
            </div>

            <div class="hud-right" style="display: flex; gap: 15px;">
                <div class="hud-item" onclick="openSettings()" style="cursor: pointer;">
                    <img src="imgs/hud_ajustes.png" alt="Ajustes" style="height: 28px; width: auto; display: block;">
                </div>
            </div>
        </div>

        <!-- ZONA CENTRAL -->
        <div class="central-scene">
            <h2 class="stage-name"><?php echo $currentStage; ?></h2>
            <p class="stage-description"><?php echo $stageDescription; ?></p>

            <!-- Senda Visual (mapa de libros bíblicos) -->
            <div class="biblical-path" style="margin-top: 40px; margin-bottom: 40px;">
                <div style="display: flex; gap: 20px; flex-wrap: wrap; justify-content: center;">
                    <div style="text-align: center; opacity: 1;">
                        <div style="font-size: 3em; margin-bottom: 10px;"><i class="fas fa-book" style="color: #8B4513;"></i></div>
                        <div style="font-weight: bold; color: #8B4513;">Génesis</div>
                        <div style="font-size: 0.9em; color: #666;">El Principio</div>
                    </div>
                    <div style="align-self: center; color: #CD853F; font-size: 1.5em;"><i class="fas fa-arrow-right"></i></div>
                    <div style="text-align: center; opacity: 0.5;">
                        <div style="font-size: 3em; margin-bottom: 10px;"><i class="fas fa-book" style="color: #8B4513;"></i></div>
                        <div style="font-weight: bold; color: #8B4513;">Éxodo</div>
                        <div style="font-size: 0.9em; color: #666;">El Desierto</div>
                    </div>
                    <div style="align-self: center; color: #CD853F; font-size: 1.5em;"><i class="fas fa-arrow-right"></i></div>
                    <div style="text-align: center; opacity: 0.4;">
                        <div style="font-size: 3em; margin-bottom: 10px;"><i class="fas fa-book" style="color: #8B4513;"></i></div>
                        <div style="font-weight: bold; color: #8B4513;">Reyes</div>
                        <div style="font-size: 0.9em; color: #666;">El Reino</div>
                    </div>
                </div>
            </div>

            <!-- BOTONES DE ACCIÓN (DEMO) -->
            <div style="display: flex; flex-direction: column; gap: 12px; width: 90%; max-width: 320px; margin: 0 auto;">
                <button class="btn btn-secondary" onclick="location.href='registro'" style="width: 100%; font-size: 0.9em; padding: 12px;">
                    <i class="fas fa-star"></i> REGISTRARSE
                </button>
                <button class="btn btn-primary" onclick="location.href='entrar'" style="width: 100%; font-size: 0.9em; padding: 12px;">
                    <i class="fas fa-sign-in-alt"></i> INICIAR SESIÓN
                </button>
            </div>
        </div>

        <!-- MENÚ INFERIOR (SUBWAY-STYLE) -->
        <div class="menu-bottom">
            <div class="menu-item" onclick="goToCamino()">
                <img src="imgs/hud_camino.png" alt="Camino" style="height: 65px; width: auto;">
            </div>
            <div class="menu-item" onclick="goToProfile()">
                <img src="imgs/hud_perfil.png" alt="Perfil" style="height: 65px; width: auto;">
            </div>
            <div class="menu-item" onclick="goToRewards()">
                <img src="imgs/hud_premios.png" alt="Premios" style="height: 65px; width: auto;">
            </div>
        </div>

        <!-- EXTRAS FLOTANTES -->
        <div class="floating-extras">
            <div class="floating-btn" onclick="showDailyChallenge()">
                <div><i class="fas fa-bullseye" style="font-size: 1.5em; color: #8B4513;"></i></div>
                <div class="floating-btn-notification">1</div>
            </div>
            <div class="floating-btn" onclick="showEvents()">
                <div><i class="fas fa-fire" style="font-size: 1.5em; color: #FF6B6B;"></i></div>
            </div>
        </div>

        <!-- MENSAJE DEMO -->
        <div class="demo-overlay">
            <i class="fas fa-lock"></i> Modo Demo - Regístrate para continuar tu camino
        </div>
    </div>

    <script src="js/main.js"></script>
    <script>
        function goHome() {
            window.location.href = './';
        }

        function goToCamino() {
            alert('📖 Camino - Modo Demo\n\nRegístrate para acceder a los niveles completos');
        }

        function goToProfile() {
            alert('👤 Perfil - Modo Demo\n\nRegístrate para crear tu perfil');
        }

        function goToRewards() {
            // Ir a la página de premios
            window.location.href = 'jugar?modo=demo&section=rewards';
        }

        function showDailyChallenge() {
            alert('🎯 Reto del Día\n\n"Ley del Espíritu" - Reza el Salmo 23\n\nRegístrate para completar retos');
        }

        function showEvents() {
            alert('🎉 Eventos\n\n"Semana de Génesis"\nDisfruta del evento especial de este mes\n\nRegístrate para participar');
        }

        function openSettings() {
            window.location.href = 'ajustes?from=index';
        }

        function openRanking() {
            alert('🏆 Ranking Global\n\nRegístrate para ver el ranking y competir');
        }
    </script>
</body>
</html>

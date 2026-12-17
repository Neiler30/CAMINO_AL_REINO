<?php
session_start();
require_once '../php/includes/db.php';
require_once '../php/includes/auth.php';

auth_require_admin($conn, '../index.php');

$activePage = 'recompensas';

require_once __DIR__.'/../php/includes/daily_rewards.php';
$clock=daily_reward_clock();
$todayColumn=daily_reward_days()[$clock['day']-1];
$week=$clock['week'];
$stmt=$conn->prepare("SELECT COUNT(*) FROM daily_rewards WHERE user_id IN (SELECT id FROM users WHERE is_test=0) AND week_start=? AND $todayColumn=1");
$stmt->bind_param('s',$week);$stmt->execute();
$stats=['logins_today'=>(int)$stmt->get_result()->fetch_row()[0], 'total_bonuses'=>(int)$conn->query('SELECT COUNT(*) FROM daily_rewards WHERE user_id IN (SELECT id FROM users WHERE is_test=0) AND bonus_claimed=1')->fetch_row()[0]];
$stmt->close();

// Read the same catalog used by the claim service.
$dayNames=['Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'];
$weeklyRewards=[];
foreach(daily_reward_catalog($conn) as $day=>$reward)$weeklyRewards[]=array_merge($reward,['day'=>$dayNames[$day-1]]);
$weeklyBonus=economy_week(economy_read($conn));
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Recompensas Diarias — Administración</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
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
        text-transform: uppercase;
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
        transition: 0.3s;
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

    #sidebar ul li.active a {
        border-left: 4px solid var(--game-gold);
        border-radius: 0 8px 8px 0;
        margin-left: -20px;
        padding-left: 16px;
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

    .reward-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
        gap: 20px;
    }

    .day-card {
        background: var(--card-dark);
        border-radius: 15px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        border: 1px solid var(--border-dark);
        transition: 0.3s;
    }

    .day-card:hover {
        transform: translateY(-5px);
        border-color: var(--game-blue);
    }

    .day-card img {
        width: 70px;
        height: 70px;
        object-fit: contain;
        margin-bottom: 15px;
    }

    .day-name {
        font-family: 'Fredoka One', sans-serif;
        color: white;
        font-size: 1.1rem;
        margin-bottom: 10px;
    }

    .reward-val {
        font-weight: bold;
        color: var(--game-blue);
        font-size: 0.9rem;
    }

    .bonus-box {
        background: rgba(255, 215, 0, 0.05);
        border: 3px dashed var(--game-gold);
        border-radius: 15px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 20px;
        margin-top: 30px;
    }

    .card {
        background: var(--card-dark);
        border: 1px solid var(--border-dark);
    }

    .text-muted {
        color: #94a3b8 !important;
    }
    </style>
    <link rel="stylesheet" href="css/admin-shell.css?v=2">
</head>

<body class="admin-app" data-admin-page="recompensas">
    <div class="wrapper">
        <?php include __DIR__.'/includes/navigation.php'; ?>

        <div id="content">
            <nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-controls="sidebar"
                    aria-expanded="false" aria-label="Abrir menú"><span aria-hidden="true">☰</span></button>
                <h1 class="page-title">Configuración de Recompensas</h1>
                <div class="stats-mini">
                    <span class="badge bg-success">Hoy: <?= $stats['logins_today'] ?> regalos recogidos</span>
                </div>
            </nav>
            <?php include __DIR__.'/includes/toolbar.php'; ?>

            <div class="main-container" id="admin-workspace" tabindex="-1">
                <h4 class="mb-4" style="font-family: 'Fredoka One', sans-serif;">Calendario Semanal</h4>
                <div class="reward-grid">
                    <?php foreach ($weeklyRewards as $reward): ?>
                    <div class="day-card">
                        <img src="../imgs/mobile/daily/chest-closed-v1.webp" alt="<?= $reward['day'] ?>"
                            onerror="this.src='../imgs/mobile/icons/gift-v1.webp'">
                        <div class="day-name"><?= $reward['day'] ?></div>
                        <div class="reward-val">
                            <i class="fas fa-coins text-warning"></i> <?= $reward['points'] ?> pts<br>
                            <i class="fas fa-bolt text-info"></i> <?= $reward['xp'] ?> XP
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="bonus-box">
                    <img src="../imgs/mobile/daily/chest-open-v1.webp" alt="">
                    <div>
                        <h5 class="m-0" style="font-family: 'Fredoka One', sans-serif;">Bonus por Semana Completa</h5>
                        <p class="text-muted m-0">Se otorga automáticamente al reclamar el Domingo habiendo cumplido los
                            6 días previos.</p>
                        <div class="mt-2 fw-bold text-success">
                            +<?= $weeklyBonus['points'] ?> puntos · +<?= $weeklyBonus['xp'] ?> XP · +<?= $weeklyBonus['sabiduria'] ?> sabiduría
                        </div>
                    </div>
                    <div class="ms-auto text-end">
                        <small class="text-muted d-block">Bonos entregados</small>
                        <span class="h4 fw-bold"><?= number_format($stats['total_bonuses']) ?></span>
                    </div>
                </div>

                <div class="mt-5 card">
                    <div class="card-body">
                        <h5 style="font-family: 'Fredoka One', sans-serif;"><i
                                class="fas fa-info-circle me-2"></i>Reglas del calendario</h5>
                        <p class="small text-muted mb-0">
                            Este calendario muestra los regalos reales que reciben los jugadores. La semana comienza el
                            lunes y el bonus requiere recoger los siete regalos. Puedes ajustar el calendario y el bonus
                            en <a href="economia">Economía</a>.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="js/admin-shell.js?v=2" defer></script>
    <script src="js/admin-phone-preview.js?v=2" defer></script>
</body>

</html>
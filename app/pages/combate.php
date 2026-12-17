<?php
require_once dirname(__DIR__, 2).'/php/includes/player_identity.php';
session_start();
include_once 'php/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ./');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$userName = 'Jugador';
$userAvatar = 'peregrino';
$userLevel = 1;

$stmt = $conn->prepare('SELECT username, avatar, level FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($result && $result->num_rows > 0) {
    $rowUser = $result->fetch_assoc();
    $userName  = (string)($rowUser['username'] ?? $userName);
    $userAvatar = $rowUser['avatar'] ?? 'peregrino';
    $userLevel  = (int)($rowUser['level'] ?? 1);
}
$stmt->close();

$roomParam = isset($_GET['room']) ? strtoupper(trim((string)$_GET['room'])) : '';

/* ── helpers ── */
$findActiveRoomForUser = function (mysqli $conn, int $userId): ?string {
    $stmt = $conn->prepare("
        SELECT gs.room_code
        FROM game_sessions gs
        LEFT JOIN game_session_players gsp
            ON gs.id = gsp.session_id AND gsp.user_id = ?
        WHERE gs.status IN ('waiting','complete','loading','in_game')
          AND (gsp.user_id IS NOT NULL OR gs.host_id = ?)
        ORDER BY gs.id DESC
        LIMIT 1
    ");
    $stmt->bind_param('ii', $userId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $room = ($result && $result->num_rows > 0)
        ? (string)$result->fetch_assoc()['room_code']
        : null;
    $stmt->close();
    return $room;
};

$buildRoomData = function (mysqli $conn, int $userId, string $roomCode): array {
    $stmt = $conn->prepare('SELECT id, host_id, status, config FROM game_sessions WHERE room_code = ? LIMIT 1');
    $stmt->bind_param('s', $roomCode);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result || $result->num_rows === 0) { $stmt->close(); return ['success' => false]; }

    $row = $result->fetch_assoc();
    $stmt->close();

    $sessionId = (int)$row['id'];
    $hostId    = (int)$row['host_id'];

    $stmt = $conn->prepare('SELECT id FROM game_session_players WHERE session_id = ? AND user_id = ? LIMIT 1');
    $stmt->bind_param('ii', $sessionId, $userId);
    $stmt->execute();
    $isMember = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$isMember && $hostId === $userId) {
        $stmt = $conn->prepare("
            INSERT INTO game_session_players (session_id, user_id, ready)
            SELECT ?, ?, 1 FROM DUAL
            WHERE NOT EXISTS (
                SELECT 1 FROM game_session_players WHERE session_id = ? AND user_id = ?
            )
        ");
        $stmt->bind_param('iiii', $sessionId, $userId, $sessionId, $userId);
        $stmt->execute();
        $stmt->close();
        $isMember = true;
    }

    if (!$isMember) return ['success' => false];

    $_SESSION['room_id'] = $sessionId;

    $stmt = $conn->prepare("
        SELECT u.player_id, u.username, u.avatar, gsp.ready, gsp.user_id
        FROM game_session_players gsp
        JOIN users u ON gsp.user_id = u.id
        WHERE gsp.session_id = ?
        ORDER BY (gsp.user_id = ?) DESC, gsp.joined_at, gsp.id
    ");
    $stmt->bind_param('ii', $sessionId, $hostId);
    $stmt->execute();
    $playersResult = $stmt->get_result();
    $players = [];
    while ($player = $playersResult->fetch_assoc()) {
        $players[] = [
            'name'    => (string)$player['username'],
            'avatar'  => ($player['avatar'] ?? 'peregrino'),
            'ready'   => (bool)$player['ready'],
            'player_id' => $player['player_id'],
        ];
    }
    $stmt->close();

    $config = json_decode((string)($row['config'] ?? '{}'), true);
    if (!is_array($config)) $config = [];

    return [
        'success' => true,
        'room'    => [
            'code'    => $roomCode,
            'status'  => (string)$row['status'],
            'players' => $players,
            'is_host' => ($hostId === $userId),
            'config'  => $config,
        ],
    ];
};

$currentRoom = $roomParam !== '' ? $roomParam : ($findActiveRoomForUser($conn, $userId) ?? '');
if ($currentRoom === '') {
    header('Location: jugar?modo=sala');
    exit;
}

$roomData = $buildRoomData($conn, $userId, $currentRoom);
if (($roomData['success'] ?? false) !== true) {
    $fallback = $findActiveRoomForUser($conn, $userId);
    if ($fallback !== null && $fallback !== '') {
        header('Location: combate?room=' . urlencode($fallback));
        exit;
    }
    header('Location: jugar?modo=sala');
    exit;
}

$initialServerTimeMs = (int)round(microtime(true) * 1000);
$isHost = (bool)$roomData['room']['is_host'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Combate Multijugador - Camino al Reino</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/game-ui.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="imgs/icono.jpg" type="image/jpeg">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Fredoka+One&display=swap');

        .hud-top {
            background: #4682B4 !important;
            backdrop-filter: none !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        .combat-layout {
            margin-top: 0;
            padding: 5px 15px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            width: 100%;
            max-width: 600px;
            align-self: center;
        }

        .battle-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.95);
            padding: 10px 14px;
            border-radius: 20px;
            border: 3px solid #FFD700;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        .combat-roster {
            width: 100%;
            display: grid;
            gap: 12px;
        }

        .combat-roster.two-player {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .combat-roster.multi-player {
            grid-template-columns: repeat(auto-fit, minmax(105px, 1fr));
        }

        .combatant {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            min-width: 0;
            padding: 8px 6px;
            border-radius: 16px;
            background: linear-gradient(180deg, rgba(255,255,255,0.95), rgba(240,244,248,0.95));
            border: 2px solid rgba(70,130,180,0.18);
            position: relative;
        }

        .combat-roster.two-player .combatant {
            flex: 1 1 0;
            max-width: calc(50% - 42px);
            background: transparent;
            border: none;
            padding: 0;
        }

        .combat-avatar {
            width: 60px; height: 60px;
            border-radius: 50%; border: 3px solid #4682B4;
            background: #fff; object-fit: cover;
        }

        .combat-name {
            font-family: 'Fredoka One', sans-serif;
            font-size: 0.9em; margin: 5px 0; color: #333;
        }

        .combat-stats { font-weight: bold; color: #E74C3C; font-size: 1.1em; }

        .vs-divider {
            font-family: 'Fredoka One', sans-serif;
            font-size: 1.5em; color: #FFD700; text-shadow: 2px 2px #000;
            flex-shrink: 0;
        }

        .roster-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Fredoka One', sans-serif;
            font-size: 1em;
            color: #fff;
            background: linear-gradient(135deg, #4682B4, #355c7d);
            border-radius: 14px;
            padding: 10px 12px;
            min-height: 100%;
            text-align: center;
            box-shadow: inset 0 -3px 0 rgba(0,0,0,0.12);
        }

        .battle-panel.multi-player .combat-avatar {
            width: 48px;
            height: 48px;
        }

        .battle-panel.multi-player .combat-name {
            font-size: 0.78em;
            text-align: center;
            margin: 2px 0;
            width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .battle-panel.multi-player .combat-stats {
            font-size: 0.92em;
        }

        .timer-wrapper {
            width: 100%; height: 12px; background: #ddd;
            border-radius: 10px; overflow: hidden; border: 2px solid #fff;
        }

        .timer-bar {
            height: 100%; width: 100%; background: #2ecc71;
            transition: width 1s linear, background-color 0.3s;
        }

        .question-card {
            background: white; padding: 12px 20px;
            border-radius: 25px; text-align: center;
            box-shadow: 0 6px 0 #d1d9e6; border: 2px solid #4682B4;
        }

        .question-text {
            font-family: 'Fredoka One', sans-serif;
            font-size: 1.4em; color: #2c3e50; margin: 0;
        }

        .answers-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }

        .answer-btn {
            background: #fdfdfd; border: none; border-bottom: 5px solid #bdc3c7;
            padding: 20px 10px; border-radius: 15px;
            font-family: 'Fredoka One', sans-serif; font-size: 1em;
            cursor: pointer; transition: all 0.1s; color: #4682B4;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .answer-btn:active:not(:disabled) { transform: translateY(3px); border-bottom-width: 2px; }
        .answer-btn:hover:not(:disabled)  { background: #f0f4f8; }
        .answer-btn.correct {
            background: #2ecc71 !important; border-bottom-color: #27ae60 !important;
            color: white !important; animation: correct-pulse 0.5s;
        }
        .answer-btn.wrong {
            background: #e74c3c !important; border-bottom-color: #c0392b !important;
            color: white !important; animation: shake 0.4s;
        }

            /* Animacion de respuesta: badge con avatar, nombre y puntos */
            .answer-animation {
                position: fixed; left: 50%; top: 50%; transform: translate(-50%, -50%) scale(0.92);
                background: linear-gradient(145deg, rgba(20, 28, 45, 0.96), rgba(44, 62, 80, 0.94));
                color: #fff; padding: 18px 24px; border-radius: 22px;
                display: flex; align-items: center; gap: 16px; z-index: 10500; opacity: 0; transition: transform 0.35s, opacity 0.35s;
                border: 2px solid rgba(255,255,255,0.25);
                box-shadow: 0 20px 60px rgba(0,0,0,0.45);
                width: min(92vw, 520px);
                backdrop-filter: blur(8px);
            }
            .answer-animation.correct { border-color: rgba(46, 204, 113, 0.95); }
            .answer-animation.wrong { border-color: rgba(231, 76, 60, 0.95); }
            .answer-animation.visible { opacity: 1; transform: translate(-50%, -50%) scale(1); }
            .answer-animation img { width: 64px; height:64px; border-radius:50%; border:3px solid #fff; flex-shrink: 0; }
            .answer-animation .meta { display:flex; flex-direction:column; gap: 3px; flex: 1; min-width: 0; }
            .answer-animation .meta .who { font-weight:700; font-size:1.2em; }
            .answer-animation .meta .sel { font-size:1em; color:#ffe082; line-height: 1.3; }
            .answer-animation .meta .detail { font-size:0.88em; color:rgba(255,255,255,0.88); line-height: 1.25; }
            .answer-animation .points { font-family:'Fredoka One',sans-serif; font-size:1.9em; color:#ffd66b; margin-left:8px; text-shadow:0 2px 6px rgba(0,0,0,0.6); flex-shrink: 0; }

            @media (max-width: 480px) {
                .answer-animation { padding: 16px 18px; gap: 12px; width: min(94vw, 420px); }
                .answer-animation img { width: 54px; height: 54px; }
                .answer-animation .meta .who { font-size: 1.05em; }
                .answer-animation .meta .sel { font-size: 0.95em; }
                .answer-animation .meta .detail { font-size: 0.82em; }
                .answer-animation .points { font-size: 1.55em; }
            }

            /* Punto popup sobre el score */
            .points-pop {
                position: absolute; transform: translateY(-8px); font-weight:700; color:#ffd66b; text-shadow:0 2px 6px rgba(0,0,0,0.6);
                animation: popUp 900ms ease forwards; pointer-events: none;
            }
            @keyframes popUp { 0% { opacity:0; transform: translateY(0) scale(0.6);} 40% { opacity:1; transform: translateY(-24px) scale(1.05);} 100% { opacity:0; transform: translateY(-48px) scale(1);} }

        @keyframes correct-pulse { 0%{transform:scale(1)} 50%{transform:scale(1.05)} 100%{transform:scale(1)} }
        @keyframes shake { 0%,100%{transform:translateX(0)} 25%{transform:translateX(-10px)} 75%{transform:translateX(10px)} }

        .combat-footer { display: flex; justify-content: space-between; align-items: center; padding: 10px; }
        .powers-bar    { display: flex; gap: 10px; }

        .power-btn {
            width: 45px; height: 45px; border-radius: 12px;
            background: #f39c12; border: none; color: white;
            font-size: 1.2em; cursor: pointer; box-shadow: 0 4px 0 #d35400;
        }

        #feedbackToast {
            position: fixed; top: 50%; left: 50%;
            transform: translate(-50%, -50%) scale(0);
            padding: 20px 40px; border-radius: 50px;
            font-family: 'Fredoka One', sans-serif; font-size: 2em;
            color: white; z-index: 10000; pointer-events: none;
            transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        #feedbackToast.show { transform: translate(-50%, -50%) scale(1); }

        .overlay-full {
            position: fixed; inset: 0; background: rgba(0,0,0,0.9);
            display: flex; justify-content: center; align-items: center; z-index: 9999;
        }

        .overlay-card {
            background: white; border-radius: 25px; padding: 30px;
            max-width: 400px; width: 90%; text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.5); border: 5px solid #FFD700;
        }
        .overlay-card h2 { color: #4682B4; font-family: 'Fredoka One', sans-serif; }

        .countdown-big { font-size: 5em; font-family: 'Fredoka One', sans-serif; color: #FFD700; }

        @media (max-width: 480px) { .question-text { font-size: 1.2em; } }
    </style>
<link rel="stylesheet" href="css/kingdom-mobile.css?v=9">
<meta name="theme-color" content="#153d53">
<link rel="stylesheet" href="css/realm-cartoon.css?v=13">
<link rel="stylesheet" href="css/combat-mobile.css?v=1">
</head>
<body class="kingdom-page kingdom-combat game-shared-page">
<div class="game-container">
    <?php $gameHudActive = 'home'; include dirname(__DIR__, 2) . '/includes/game_hud.php'; ?>

    <!-- HUD -->
    <div class="hud-top">
        <div class="hud-left">
            <div class="hud-item" style="font-size:1em;">
                <div style="display:flex;align-items:center;color:white;">
                    <img loading="lazy" decoding="async" src="imgs/mobile/characters/<?php echo htmlspecialchars($userAvatar); ?>-portrait-v1.webp"
                         alt="Avatar"
                         style="width:40px;height:40px;border-radius:50%;margin-right:10px;border:2px solid white;"
                         onerror="this.src='imgs/mobile/characters/peregrino-portrait-v1.webp'">
                    <div style="text-align:left;">
                        <div style="font-weight:bold;font-size:1.3em;"><?php echo htmlspecialchars($userName); ?></div>
                        <div style="font-size:0.9em;color:#FFD700;">Nivel <?php echo $userLevel; ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="hud-center"></div>
        <div class="hud-right" style="display:flex;gap:15px;">
            <div class="hud-item" onclick="location.href='inicio'" style="cursor:pointer;">
                <img loading="lazy" decoding="async" src="imgs/icono.png" alt="Inicio" style="height:28px;width:auto;display:block;">
            </div>
            <div class="hud-item" onclick="location.href='ajustes'" style="cursor:pointer;">
                <img loading="lazy" decoding="async" src="imgs/hud_ajustes.png" alt="Ajustes" style="height:28px;width:auto;display:block;">
            </div>
            <?php if ($isHost): ?>
                <div class="hud-item" id="closeRoomBtn" style="cursor:pointer;">
                    <img loading="lazy" decoding="async" src="imgs/hud_salir.png" alt="Cerrar sala" style="height:28px;">
                </div>
            <?php else: ?>
                <div class="hud-item" id="exitBtn" style="cursor:pointer;">
                    <img loading="lazy" decoding="async" src="imgs/hud_salir.png" alt="Salir" style="height:28px;">
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- COMBAT LAYOUT -->
    <main class="combat-layout">
        <section class="battle-panel">
            <div id="playersRoster" class="combat-roster two-player">
                <div class="combatant">
                    <img loading="lazy" decoding="async" src="imgs/mobile/characters/peregrino-portrait-v1.webp" class="combat-avatar" alt="">
                    <span class="combat-name">Cargando...</span>
                    <div class="combat-stats">0 pts</div>
                </div>
                <div class="vs-divider">VS</div>
                <div class="combatant">
                    <img loading="lazy" decoding="async" src="imgs/mobile/characters/peregrino-portrait-v1.webp" class="combat-avatar" alt="">
                    <span class="combat-name">Esperando...</span>
                    <div class="combat-stats">0 pts</div>
                </div>
            </div>
        </section>

        <div class="timer-wrapper"><div class="timer-bar" id="timerBar"></div></div>

        <section class="question-card">
            <p class="question-text" id="qText">¡Prepárate!</p>
        </section>

        <div class="answers-grid" id="answers">
            <button class="answer-btn" disabled>A</button>
            <button class="answer-btn" disabled>B</button>
            <button class="answer-btn" disabled>C</button>
            <button class="answer-btn" disabled>D</button>
        </div>

        <footer class="combat-footer">
            <div class="powers-bar">
                <button class="power-btn" id="hintBtn" title="Pista"><img src="imgs/mobile/icons/bible-v1.webp" alt="Pista"></button>
                <button class="power-btn" id="halfBtn" title="50/50"
                        style="background:#3498db;box-shadow:0 4px 0 #2980b9;">½</button>
            </div>
            <div class="match-info" style="text-align:right;">
                <div id="roundText" style="font-family:'Fredoka One';color:white;">RONDA 1/10</div>
                <div id="statusText" style="font-size:0.8em;color:#ddd;">Sincronizando...</div>
            </div>
        </footer>
    </main>
</div>

<div id="feedbackToast"></div>

<div id="loadingOverlay" class="overlay-full">
    <div class="overlay-card">
        <h2 id="loadingTitle">¡Iniciando Combate!</h2>
        <div class="countdown-big" id="loadingCount">5</div>
        <div class="room-countdown-team" aria-hidden="true"><?php foreach (array_slice($roomData['room']['players'],0,4) as $companion): $artId = preg_match('/^[a-z][a-z0-9_-]{1,39}$/D',$companion['avatar']) ? $companion['avatar'] : 'peregrino'; ?><img src="imgs/mobile/characters/<?= $artId ?>-still-v1.webp" alt=""><?php endforeach; ?></div>
        <p id="loadingSub">Prepárate para la batalla...</p>
    </div>
</div>

<div id="resultOverlay" class="overlay-full" style="display:none;">
    <div class="overlay-card">
        <h2>¡Fin del Combate!</h2>
        <p id="resultText" style="font-size:1.2em;margin:20px 0;"></p>
        <button id="resultBtn" class="btn btn-primary" style="width:100%;">Volver a la Sala</button>
    </div>
</div>

<script>
/* ── PHP data ── */
const currentRoomCode     = <?php echo json_encode($roomData['room']['code']); ?>;
const currentUserName     = <?php echo json_encode($userName); ?>;
const initialServerTimeMs = <?php echo json_encode($initialServerTimeMs); ?>;
const currentUserId       = <?php echo json_encode(identity_public_id($conn,$userId)); ?>;

/*
 * FIX 1: referencia local del momento de carga (ms epoch).
 * Reemplaza performance.timing.navigationStart, que está deprecated
 * y puede ser undefined en browsers modernos.
 */
const pageLoadTimeMs = Date.now();

/* ── State ── */
let pollInterval     = null;  // FIX 3: único intervalo de polling en todo el script
let combatState      = null;  // FIX 2: se asigna en processCombatState() para que useHint/useHalf funcionen
let localHasAnswered = false;
let isHost           = false;
let roomConfig       = {};
let lastStateHash    = '';
let prevPlayerAnswered = {}; // map user_id -> has_answered to detect transitions
let activeQuestionKey = '';
let renderedQuestionKey = '';
let latestAnswerEvent = null;
let currentAnswerAnimation = null;

/* ── DOM refs ── */
const el = {
    qText:          document.getElementById('qText'),
    answers:        document.getElementById('answers'),
    timerBar:       document.getElementById('timerBar'),
    roundText:      document.getElementById('roundText'),
    statusText:     document.getElementById('statusText'),
    toast:          document.getElementById('feedbackToast'),
    loadingOverlay: document.getElementById('loadingOverlay'),
    loadingTitle:   document.getElementById('loadingTitle'),
    loadingSub:     document.getElementById('loadingSub'),
    loadingCount:   document.getElementById('loadingCount'),
    resultOverlay:  document.getElementById('resultOverlay'),
    resultText:     document.getElementById('resultText'),
};

/* ── Toast ── */
function showToast(text, color = '#2ecc71') {
    el.toast.textContent = text;
    el.toast.style.background = color;
    el.toast.classList.add('show');
    setTimeout(() => el.toast.classList.remove('show'), 1500);
}

/* Utility: escape HTML to avoid injection in generated markup */
function escapeHtml(v) {
    return String(v || '')
        .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
        .replace(/"/g,'&quot;').replace(/'/g,'&#039;');
}

/* ── Render players ── */
function renderPlayers(players) {
    if (!Array.isArray(players)) return;
    const roster = document.getElementById('playersRoster');
    const panel = document.querySelector('.battle-panel');
    if (!roster || !panel) return;

    const safePlayers = players.slice();
    const twoPlayers = safePlayers.length <= 2;

    panel.classList.toggle('multi-player', !twoPlayers);
    roster.className = 'combat-roster ' + (twoPlayers ? 'two-player' : 'multi-player');
    roster.innerHTML = '';

    safePlayers.forEach((p, i) => {
        const card = document.createElement('div');
        card.className = 'combatant';
        card.dataset.userId = String(p.player_id || '');
        card.dataset.playerName = String(p.name || '');
        card.innerHTML = `
            <img loading="lazy" decoding="async" src="imgs/mobile/characters/${encodeURIComponent(p.avatar || 'peregrino')}-portrait-v1.webp"
                 class="combat-avatar"
                 alt="${escapeHtml(p.name || ('Jugador ' + (i + 1)))}"
                 onerror="this.src='imgs/mobile/characters/peregrino-portrait-v1.webp'">
            <span class="combat-name">${escapeHtml(p.name || ('Jugador ' + (i + 1)))}</span>
            <small class="player-public-id">ID ${p.player_id}</small><div class="combat-stats">${Number(p.score || 0)} pts</div>
        `;
        roster.appendChild(card);

        if (twoPlayers && i === 0) {
            const divider = document.createElement('div');
            divider.className = 'vs-divider';
            divider.textContent = 'VS';
            roster.appendChild(divider);
        }
    });

    if (!twoPlayers && safePlayers.length > 2) {
        const badge = document.createElement('div');
        badge.className = 'roster-badge';
        badge.textContent = 'Todos vs Todos';
        roster.insertBefore(badge, roster.children[1] || null);
    }
}

/* ── FIX 1: getCountdownInfo usando Date.now() en vez de navigationStart ── */
function getCountdownInfo(room) {
    if (!room || !room.countdown) return null;
    const cd = room.countdown;
    if (!cd.active) return null;
    if (Number.isFinite(Number(cd.remaining_ms))) {
        return Math.ceil(Math.max(0, Number(cd.remaining_ms)) / 1000);
    }

    // Offset estimado entre reloj del servidor y Date.now() local al cargar la página
    const serverClientOffsetMs = initialServerTimeMs - pageLoadTimeMs;
    const elapsed   = Date.now() - (cd.started_at_ms - serverClientOffsetMs);
    const remaining = Math.max(0, cd.duration_ms - elapsed);
    return Math.ceil(remaining / 1000);
}

/* ── Show/hide loading overlay ── */
function setLoadingState(show, title, subtitle, count) {
    if (show) {
        el.loadingOverlay.style.display = 'flex';
        if (title    !== undefined) el.loadingTitle.textContent = title;
        if (subtitle !== undefined) el.loadingSub.textContent   = subtitle;
        if (count    !== undefined) el.loadingCount.textContent = count;
    } else {
        el.loadingOverlay.style.display = 'none';
    }
}

/* ── FIX 1: updateTimerBar usando Date.now() en vez de navigationStart ── */
function getCombatRemainingMs(combat) {
    if (!combat || !combat.question_start_time_ms) return null;
    const serverClientOffsetMs = initialServerTimeMs - pageLoadTimeMs;
    const questionStartLocal   = combat.question_start_time_ms - serverClientOffsetMs;
    const elapsed              = Date.now() - questionStartLocal;
    const limit                = combat.question_time_limit_ms || 20000;
    return Math.max(0, limit - elapsed);
}

function updateTimerBar(combat) {
    const remaining = getCombatRemainingMs(combat);
    if (!Number.isFinite(remaining)) return;
    const limit = combat.question_time_limit_ms || 20000;
    const pct                  = (remaining / limit) * 100;

    el.timerBar.style.width = pct + '%';
    if      (pct < 30) el.timerBar.style.background = '#e74c3c';
    else if (pct < 60) el.timerBar.style.background = '#f1c40f';
    else               el.timerBar.style.background = '#2ecc71';
}

/* ── Process combat state ── */
function getQuestionKey(question) {
    if (!question) return '';
    return String(question.index) + '|' + String(question.question || '');
}

function buildAnswerEvent(player, questionIndex) {
    const correct = player.last_correct === true;
    return {
        questionIndex,
        player_id: String(player.player_id || ''),
        name: player.name || 'Jugador',
        avatar: player.avatar || 'peregrino',
        answerText: player.last_answer_text || '',
        correct,
        points: correct ? 10 : 0,
    };
}

function getRoundEvent(players, combat, question) {
    const currentQuestionIndex = question ? question.index : Number(combat.current_question_index || 0);
    if (latestAnswerEvent && latestAnswerEvent.questionIndex === currentQuestionIndex) {
        return latestAnswerEvent;
    }

    if (combat.winner_player_id) {
        const winner = players.find(p => String(p.player_id) === String(combat.winner_player_id));
        if (winner) return buildAnswerEvent(winner, currentQuestionIndex);
    }

    const answeredPlayer = players.find(p => p.has_answered && p.last_correct !== null);
    return answeredPlayer ? buildAnswerEvent(answeredPlayer, currentQuestionIndex) : null;
}

function processCombatState(data) {
    if (!data || !data.success) return false;

    const room    = data.room    || {};
    const combat  = data.combat  || {};
    const players = data.players || [];

    isHost     = !!room.is_host;
    roomConfig = room.config || {};

    // FIX 2: actualizar combatState en cada poll para que useHint/useHalf y los avisos tengan datos frescos
    combatState = combat || {};

    const stateHash = JSON.stringify({
        roomStatus: room.status,
        qIndex    : combat.current_question_index,
        locked    : !!combat.answers_locked,
        winner    : combat.winner_player_id || 0,
        answers   : players.map(p => p.has_answered),
        scores    : players.map(p => p.score),
    });

    if (stateHash === lastStateHash) {
        if (room.status === 'loading') {
            const countdownSec = getCountdownInfo(room);
            if (countdownSec !== null && countdownSec > 0) {
                setLoadingState(true, 'Combate en breve!', 'Preparate para la batalla...', countdownSec);
            } else {
                setLoadingState(true, 'Iniciando...', 'El combate esta por comenzar...', 'Ya!');
            }
        }
        updateTimerBar(combat);
        return true;
    }
    lastStateHash = stateHash;

    if (room.status === 'waiting') {
        setLoadingState(true, 'Esperando oponentes', 'El combate comenzará pronto...', '...');
        el.statusText.textContent = 'Esperando jugadores...';
        return true;
    }

    if (room.status === 'loading') {
        const countdownSec = getCountdownInfo(room);
        if (countdownSec !== null && countdownSec > 0) {
            setLoadingState(true, '¡Combate en breve!', 'Prepárate para la batalla...', countdownSec);
        } else {
            setLoadingState(true, 'Iniciando...', 'El combate está por comenzar...', '¡Ya!');
        }
        return true;
    }

    if (room.status === 'complete') {
        setLoadingState(false);
        showEndScreen(players);
        return true;
    }

    if (room.status === 'in_game') {
        setLoadingState(false);
        renderPlayers(players);

        if (!combat.question) {
            activeQuestionKey = '';
            renderedQuestionKey = '';
            latestAnswerEvent = null;
            prevPlayerAnswered = {};
            el.qText.textContent      = 'Cargando pregunta...';
            el.statusText.textContent = 'Sincronizando...';
            return true;
        }

        const questionKey = getQuestionKey(combat.question);
        if (questionKey !== activeQuestionKey) {
            activeQuestionKey = questionKey;
            renderedQuestionKey = '';
            latestAnswerEvent = null;
            prevPlayerAnswered = {};
        }

        const newAnswerEvents = [];
        players.forEach((p) => {
            const uid = String(p.player_id || '');
            const prev = !!prevPlayerAnswered[uid];
            const now = !!p.has_answered;
            if (!prev && now) {
                latestAnswerEvent = buildAnswerEvent(p, combat.question.index);
                newAnswerEvents.push(p);
            }
            prevPlayerAnswered[uid] = now;
        });
        renderQuestion(combat.question, combat, players);
        newAnswerEvents.forEach(showAnswerAnimation);

        // Detectar respuestas nuevas y mostrar animacion a ambos jugadores
        players.forEach((p) => {
            const uid = p.player_id;
            const prev = !!prevPlayerAnswered[uid];
            const now = !!p.has_answered;
            if (!prev && now) {
                // nuevo: alguien respondió ahora
                showAnswerAnimation(p);
            }
            prevPlayerAnswered[uid] = now;
        });
        return true;
    }

    return false;
}

/* ── Render question ── */
function renderQuestion(question, combat, players) {
    el.roundText.textContent = 'RONDA ' + (question.index + 1) + '/' + (combat.total_questions || 10);

    const me         = players.find(p => p.player_id === currentUserId) || null;
    const winner     = combat.winner_player_id
        ? players.find(p => String(p.player_id) === String(combat.winner_player_id))
        : null;
    const roundEvent = getRoundEvent(players, combat, question);
    localHasAnswered = me ? me.has_answered : false;

    el.qText.textContent = question.question;
    if (renderedQuestionKey !== getQuestionKey(question)) {
        renderedQuestionKey = getQuestionKey(question);
        renderAnswerButtons(question.options);
    }

    if (localHasAnswered || combat.answers_locked) {
        if (localHasAnswered && me && me.last_correct === true) {
            el.statusText.textContent = 'Respondiste bien y ganaste 10 puntos. Esperando la siguiente pregunta...';
        } else if (winner) {
            el.statusText.textContent = winner.player_id === currentUserId
                ? 'Respondiste bien y ganaste 10 puntos. Esperando la siguiente pregunta...'
                : winner.name + ' respondio bien y gano 10 puntos. Esperando la siguiente pregunta...';
        } else if (localHasAnswered && me && me.last_correct === false) {
            el.statusText.textContent = 'Respondiste mal. Esperando si alguien logra acertar...';
        } else {
            el.statusText.textContent = 'Tiempo agotado';
        }
        disableAllButtons();
        updateTimerBar(combat);
        return;
    }

    el.statusText.textContent = '¡Responde ahora!';
    if (roundEvent && !roundEvent.correct && roundEvent.player_id !== currentUserId) {
        el.statusText.textContent = roundEvent.name + ' respondio mal. Aun tienes oportunidad de ganar.';
    }
    updateTimerBar(combat);
}

/* ── Render answer buttons ── */
function renderAnswerButtons(options) {
    const opts = Array.isArray(options) ? options.slice() : Object.values(options);
    for (let i = opts.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [opts[i], opts[j]] = [opts[j], opts[i]];
    }
    el.answers.innerHTML = '';
    opts.forEach(opt => {
        const btn       = document.createElement('button');
        btn.className   = 'answer-btn';
        btn.textContent = opt;
        btn.onclick     = () => submitAnswer(opt);
        el.answers.appendChild(btn);
    });
}

/* Mostrar animacion cuando un jugador responde (visible a ambos) */
function showAnswerAnimation(player) {
    try {
        if (currentAnswerAnimation) {
            currentAnswerAnimation.remove();
            currentAnswerAnimation = null;
        }

        const avatar = player.avatar ? ('imgs/mobile/characters/' + encodeURIComponent(player.avatar) + '-portrait-v1.webp') : 'imgs/mobile/characters/peregrino-portrait-v1.webp';
        const name = player.name || 'Jugador';
        const text = player.last_answer_text || '';
        const isCorrect = player.last_correct === true;
        const pointsText = isCorrect ? '+10' : '0';
        const resultText = isCorrect
            ? 'respondio bien y gano 10 puntos'
            : 'respondio mal. Aun hay oportunidad de ganar';
        const answerDetail = text ? ('Respuesta: ' + text) : '';

        const anim = document.createElement('div');
        anim.className = 'answer-animation ' + (isCorrect ? 'correct' : 'wrong');
        anim.innerHTML = `<img loading="lazy" decoding="async" src="${avatar}" onerror="this.src='imgs/mobile/characters/peregrino-portrait-v1.webp'"/><div class=\"meta\"><div class=\"who\">${escapeHtml(name)}</div><div class=\"sel\">${escapeHtml(resultText)}</div><div class=\"detail\">${escapeHtml(answerDetail)}</div></div><div class=\"points\">${pointsText}</div>`;
        document.body.appendChild(anim);
        currentAnswerAnimation = anim;

        const remainingMs = getCombatRemainingMs(combatState);
        const hideWhenThreeSecondsLeftMs = Number.isFinite(remainingMs)
            ? Math.max(1800, remainingMs - 3000)
            : 3800;

        // force reflow then show
        void anim.offsetWidth;
        anim.classList.add('visible');
        setTimeout(() => {
            anim.classList.remove('visible');
            setTimeout(() => {
                if (currentAnswerAnimation === anim) currentAnswerAnimation = null;
                anim.remove();
            }, 450);
        }, hideWhenThreeSecondsLeftMs);

        // marcar la opción seleccionada en pantalla
        if (text) {
            document.querySelectorAll('#answers .answer-btn').forEach(btn => {
                if (btn.textContent && btn.textContent.trim() === text.trim()) {
                    btn.classList.add(player.last_correct ? 'correct' : 'wrong');
                }
            });
        }

        // animar el score del jugador en la cabecera de combate
        const playerCard = document.querySelector(`.combatant[data-user-id="${String(player.player_id || '')}"]`);

        if (playerCard) {
            const statsEl = playerCard.querySelector('.combat-stats');
            if (statsEl && isCorrect) {
                const pop = document.createElement('div');
                pop.className = 'points-pop';
                pop.style.left = (statsEl.getBoundingClientRect().left + (statsEl.offsetWidth / 2)) + 'px';
                pop.style.top  = (statsEl.getBoundingClientRect().top - 8) + 'px';
                pop.textContent = pointsText;
                document.body.appendChild(pop);
                setTimeout(() => pop.remove(), 1200);
            }
        }
    } catch (e) { console.error('showAnswerAnimation error', e); }
}

/* ── Disable all answer buttons ── */
function disableAllButtons() {
    document.querySelectorAll('#answers .answer-btn').forEach(btn => { btn.disabled = true; });
}

/* ── Submit answer ── */
function submitAnswer(answer) {
    if (localHasAnswered) return;
    localHasAnswered = true;
    disableAllButtons();

    fetch('/juego/php/api/submit_answer.php', {
        method : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body   : JSON.stringify({ room_code: currentRoomCode, answer }),
    })
    .then(r => r.json())
    .then(data => {
        if (data && data.success) {
            showToast(data.correct ? '+10' : 'Incorrecto', data.correct ? '#2ecc71' : '#e74c3c');
            el.statusText.textContent = data.correct
                ? 'Respondiste bien y ganaste 10 puntos.'
                : 'Respuesta enviada. Esperando si alguien logra acertar...';
            fetchCombatState();
        } else {
            showToast(data.message || 'Error', '#e74c3c');
            const rivalWon = String(data && data.message ? data.message : '').toLowerCase().includes('rival ya respondio correctamente');
            localHasAnswered = rivalWon;
            if (!rivalWon) {
                document.querySelectorAll('#answers .answer-btn').forEach(btn => btn.disabled = false);
            }
            fetchCombatState();
        }
    })
    .catch(err => {
        console.error('Error submitting answer:', err);
        localHasAnswered = false;
        document.querySelectorAll('#answers .answer-btn').forEach(btn => btn.disabled = false);
        fetchCombatState();
    });
}
/* ── Fetch combat state — único punto de entrada al servidor ── */
function fetchCombatState() {
    fetch('/juego/php/api/get_combat_state.php?room_code=' + encodeURIComponent(currentRoomCode))
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                const msg = String(data.message || '').toLowerCase();
                if (msg.includes('acceso') || msg.includes('sala no encontrada')) redirectToLobby();
                return;
            }
            processCombatState(data);
        })
        .catch(() => { el.statusText.textContent = 'Reconectando...'; });
}

/* ── Show end screen ── */
function showEndScreen(players) {
    // FIX 3: detener el único pollInterval
    if (pollInterval) { clearInterval(pollInterval); pollInterval = null; }

    if (!Array.isArray(players) || players.length === 0) {
        el.resultText.textContent = 'El combate ha terminado.';
    } else {
        players.sort((a, b) => (b.score || 0) - (a.score || 0));
        const maxScore = players[0].score || 0;
        const winners  = players.filter(p => (p.score || 0) === maxScore);
        let msg;
        if (winners.length === players.length)  msg = '¡Empate!';
        else if (winners.length > 1)            msg = '¡Empate entre: ' + winners.map(w => w.name).join(', ') + '! (' + maxScore + ' pts)';
        else                                    msg = '¡' + winners[0].name + ' gana con ' + maxScore + ' pts!';
        el.resultText.textContent = msg;
    }

    el.resultOverlay.style.display = 'flex';
}

/* ── Redirect to lobby ── */
function redirectToLobby() {
    if (pollInterval) { clearInterval(pollInterval); pollInterval = null; }
    window.location.href = 'jugar?modo=sala';
}

/* ── Post room action ── */
function postRoomAction(endpoint) {
    return fetch(endpoint, {
        method : 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body   : 'room_code=' + encodeURIComponent(currentRoomCode),
    }).then(r => r.json());
}

/* ── Leave or close room ── */
let leavingRoom = false;
async function leaveOrClose(destination) {
    if(leavingRoom)return;
    const target=typeof destination==='string'?destination:'jugar?modo=sala';
    const accepted=await GameDialog.confirm({title:isHost?'¿Cerrar el desafío?':'¿Salir del desafío?',message:isHost?'La sala se cerrará para todos los compañeros.':'Dejarás esta partida y tu lugar en el equipo.',confirmText:isHost?'Cerrar sala':'Salir',cancelText:'Seguir jugando',danger:true});
    if(!accepted)return;
    leavingRoom=true;
    try{
        const result=await postRoomAction(isHost?'php/api/close_room.php':'php/api/leave_room.php');
        if(!result?.success)throw new Error(result?.message||'No se pudo salir de la sala.');
        if(pollInterval){clearInterval(pollInterval);pollInterval=null;}
        window.location.href=target;
    }catch(error){GameDialog.alert(error.message||'No pudimos conectar. Inténtalo de nuevo.');leavingRoom=false;}
}
window.requestGameNavigation=url=>leaveOrClose(url);

/* ── FIX 2: useHint y useHalf ahora leen combatState que sí se actualiza ── */
function useHint() {
    if (!combatState || !combatState.question) {
        GameDialog.alert('No hay pista disponible en este momento.', 'Una pequeña ayuda');
        return;
    }
    const hint = combatState.question.justification || combatState.question.justificacion || '';
    GameDialog.alert(hint || 'No hay pista para esta pregunta.', 'Una pequeña ayuda');
}

function useHalf() {
    if (!combatState || !combatState.question || localHasAnswered) return;
    const correct = String(
        combatState.question.correct_answer ||
        combatState.question.respuesta_correcta || ''
    );
    const buttons = Array.from(document.querySelectorAll('#answers .answer-btn'))
                         .filter(b => b.textContent !== correct && !b.disabled);
    for (let i = buttons.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [buttons[i], buttons[j]] = [buttons[j], buttons[i]];
    }
    buttons.slice(0, Math.min(2, buttons.length)).forEach(btn => {
        btn.disabled = true; btn.style.opacity = '0.4';
    });
}

/* ── Init ── */
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('hintBtn')?.addEventListener('click', useHint);
    document.getElementById('halfBtn')?.addEventListener('click', useHalf);
    document.getElementById('exitBtn')?.addEventListener('click', leaveOrClose);
    document.getElementById('closeRoomBtn')?.addEventListener('click', leaveOrClose);
    document.getElementById('resultBtn')?.addEventListener('click', () => {
        window.location.href = 'jugar?modo=sala&room=' + encodeURIComponent(currentRoomCode);
    });

    fetchCombatState();
    if (!pollInterval) {
        pollInterval = setInterval(fetchCombatState, 1000);
    }
});

window.addEventListener('beforeunload', () => {
    if (pollInterval) clearInterval(pollInterval);
});
</script>
</body>
</html>

<?php
require_once dirname(__DIR__, 2).'/php/includes/player_identity.php';
session_start();

// Incluir conexion a base de datos
include_once 'php/includes/db.php';
require_once 'php/includes/user_badge.php';
require_once __DIR__.'/../../php/includes/room_questions.php';

// Verificar si el usuario esta logueado
if (!isset($_SESSION['user_id'])) {
    header('Location: ./');
    exit();
}

// Determinar el modo de juego
$modo = $_GET['modo'] ?? 'sala';
$section = $_GET['section'] ?? '';
$isDemoMode = (($_GET['modo'] ?? '') === 'demo');
$roomParam = $_GET['room'] ?? null;
$currentRoom = null;
$roomData = null;

// Obtener informacion del usuario
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT username, level, xp, points, avatar FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$userName = 'Peregrino';
$userLevel = 1;
$userXP = 0;
$userPoints = 0;
$userAvatar = 'peregrino';

if ($result->num_rows > 0) {
    $userData = $result->fetch_assoc();
    $userName = (string)($userData['username'] ?? 'Peregrino');
    $userLevel = $userData['level'] ?? 1;
    $userXP = $userData['xp'] ?? 0;
    $userPoints = $userData['points'] ?? 0;
    $userAvatar = $userData['avatar'] ?? 'peregrino';
}
$stmt->close();
$isAdminUser = user_badge_is_admin($conn, (int)$userId);
$displayUserName = user_badge_render_name($userName, $isAdminUser, ['glow' => true]);

if ($modo === 'sala') {
    $roomParam = $roomParam !== null ? strtoupper(trim((string)$roomParam)) : null;

    $findActiveRoomForUser = function (mysqli $conn, int $userId): ?string {
        $stmt = $conn->prepare("
            SELECT gs.room_code
            FROM game_sessions gs
            LEFT JOIN game_session_players gsp
                ON gs.id = gsp.session_id
               AND gsp.user_id = ?
            WHERE gs.status IN ('waiting', 'complete', 'loading', 'in_game')
              AND (gsp.user_id IS NOT NULL OR gs.host_id = ?)
            ORDER BY gs.id DESC
            LIMIT 1
        ");
        $stmt->bind_param("ii", $userId, $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $roomCode = $result->num_rows > 0 ? (string)$result->fetch_assoc()['room_code'] : null;
        $stmt->close();
        return $roomCode;
    };

    $joinRoomForUser = function (mysqli $conn, int $userId, string $roomCode) use ($findActiveRoomForUser): array {
        if (!preg_match('/^[A-Z0-9]{6}$/', $roomCode)) {
            return ['success' => false, 'message' => 'Codigo de sala invalido'];
        }

        $activeRoom = $findActiveRoomForUser($conn, $userId);
        if ($activeRoom !== null && $activeRoom !== $roomCode) {
            return ['success' => false, 'message' => 'Ya tienes una sala activa'];
        }

        $stmt = $conn->prepare("SELECT id, host_id, status, config FROM game_sessions WHERE room_code = ? LIMIT 1");
        $stmt->bind_param("s", $roomCode);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $stmt->close();
            return ['success' => false, 'message' => 'Sala no encontrada'];
        }

        $room = $result->fetch_assoc();
        $stmt->close();

        $sessionId = (int)$room['id'];
        $hostId = (int)$room['host_id'];
        $status = (string)$room['status'];
        $config = json_decode((string)($room['config'] ?? '{}'), true);
        if (!is_array($config)) {
            $config = [];
        }
        $maxPlayers = max(1, (int)($config['max_jugadores'] ?? 4));

        $stmt = $conn->prepare("SELECT id FROM game_session_players WHERE session_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $sessionId, $userId);
        $stmt->execute();
        $alreadyInRoom = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        if ($alreadyInRoom) {
            $_SESSION['room_id'] = $sessionId;
            return ['success' => true];
        }

        if ($hostId === $userId) {
            $stmt = $conn->prepare("
                INSERT INTO game_session_players (session_id, user_id, ready)
                SELECT ?, ?, 1
                FROM DUAL
                WHERE NOT EXISTS (
                    SELECT 1 FROM game_session_players WHERE session_id = ? AND user_id = ?
                )
            ");
            $stmt->bind_param("iiii", $sessionId, $userId, $sessionId, $userId);
            $stmt->execute();
            $stmt->close();

            $_SESSION['room_id'] = $sessionId;
            return ['success' => true];
        }

        if ($status !== 'waiting') {
            return ['success' => false, 'message' => 'Sala no disponible'];
        }

        $stmt = $conn->prepare("SELECT COUNT(*) AS player_count FROM game_session_players WHERE session_id = ?");
        $stmt->bind_param("i", $sessionId);
        $stmt->execute();
        $playerCount = (int)$stmt->get_result()->fetch_assoc()['player_count'];
        $stmt->close();

        if ($playerCount >= $maxPlayers) {
            return ['success' => false, 'message' => 'Sala llena'];
        }

        $stmt = $conn->prepare("INSERT INTO game_session_players (session_id, user_id, ready) VALUES (?, ?, 1)");
        $stmt->bind_param("ii", $sessionId, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) {
            return ['success' => false, 'message' => 'Error al unirse a la sala'];
        }

        if (($playerCount + 1) >= $maxPlayers) {
            $stmt = $conn->prepare("UPDATE game_sessions SET status = 'complete' WHERE id = ?");
            $stmt->bind_param("i", $sessionId);
            $stmt->execute();
            $stmt->close();
        }

        $_SESSION['room_id'] = $sessionId;
        return ['success' => true];
    };

    // FIX: incluir user_id en el listado de jugadores para poder expulsar por id (seguridad)
    $buildRoomDataForUser = function (mysqli $conn, int $userId, string $roomCode): array {
        $stmt = $conn->prepare("SELECT id, host_id, status, config FROM game_sessions WHERE room_code = ? LIMIT 1");
        $stmt->bind_param("s", $roomCode);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $stmt->close();
            return ['success' => false, 'message' => 'Sala no encontrada'];
        }
        $room = $result->fetch_assoc();
        $stmt->close();

        $sessionId = (int)$room['id'];
        $hostId = (int)$room['host_id'];

        $stmt = $conn->prepare("SELECT id FROM game_session_players WHERE session_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $sessionId, $userId);
        $stmt->execute();
        $isMember = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        if (!$isMember) {
            if ($hostId === $userId) {
                $stmt = $conn->prepare("
                    INSERT INTO game_session_players (session_id, user_id, ready)
                    SELECT ?, ?, 1
                    FROM DUAL
                    WHERE NOT EXISTS (
                        SELECT 1 FROM game_session_players WHERE session_id = ? AND user_id = ?
                    )
                ");
                $stmt->bind_param("iiii", $sessionId, $userId, $sessionId, $userId);
                $stmt->execute();
                $stmt->close();
            } else {
                return ['success' => false, 'message' => 'No tienes acceso a esta sala'];
            }
        }

        $stmt = $conn->prepare("
            SELECT u.id AS user_id, u.player_id, u.username, u.avatar, gsp.ready
            FROM game_session_players gsp
            JOIN users u ON gsp.user_id = u.id
            WHERE gsp.session_id = ?
            ORDER BY (gsp.user_id = ?) DESC, gsp.joined_at, gsp.id
        ");
        $stmt->bind_param("ii", $sessionId, $hostId);
        $stmt->execute();
        $playersResult = $stmt->get_result();
        $players = [];
        $hostName = '';
        while ($player = $playersResult->fetch_assoc()) {
            if ((int)$player['user_id'] === $hostId && $hostName === '') {
                $hostName = (string)$player['username'];
            }
            $players[] = [
                'player_id' => $player['player_id'],
                'name'    => (string)$player['username'],
                'avatar'  => (string)($player['avatar'] ?? 'peregrino'),
                'ready'   => (bool)$player['ready'],
            ];
        }
        $stmt->close();

        $config = json_decode((string)($room['config'] ?? '{}'), true);
        if (!is_array($config)) {
            $config = [];
        }

        return [
            'success' => true,
            'room' => [
                'code'      => $roomCode,
                'status'    => (string)$room['status'],
                'host'      => $hostName,
                'players'   => $players,
                'is_host'   => ($hostId === $userId),
                'config'    => $config,
            ],
        ];
    };

    if (!$roomParam) {
        $currentRoom = $findActiveRoomForUser($conn, $userId);
    } else {
        $activeRoom = $findActiveRoomForUser($conn, $userId);
        if ($activeRoom !== null && $activeRoom !== $roomParam) {
            header('Location: jugar?modo=sala&room=' . urlencode($activeRoom));
            exit;
        }

        $joinResult = $joinRoomForUser($conn, $userId, $roomParam);
        if (($joinResult['success'] ?? false) !== true) {
            $fallbackRoom = $findActiveRoomForUser($conn, $userId);
            if ($fallbackRoom !== null) {
                header('Location: jugar?modo=sala&room=' . urlencode($fallbackRoom));
                exit;
            }
            header('Location: jugar?modo=sala&error=' . urlencode((string)($joinResult['message'] ?? 'No fue posible unirse a la sala')));
            exit;
        }
        $currentRoom = $roomParam;
    }

    if ($currentRoom) {
        $roomData = $buildRoomDataForUser($conn, $userId, $currentRoom);
        if (($roomData['success'] ?? false) !== true) {
            $error = urlencode((string)($roomData['message'] ?? 'La sala ya no es valida o ha expirado.'));
            header("Location: jugar?modo=sala&error={$error}");
            exit;
        }
    }
}

$levelParam = isset($_GET['level']) ? (int) $_GET['level'] : 1;

function getAdventureBookNameByLevel(int $level): string
{
    $books = [
        'Génesis', 'Éxodo', 'Levítico', 'Números', 'Deuteronomio', 'Josué', 'Jueces', 'Rut',
        '1 Samuel', '2 Samuel', '1 Reyes', '2 Reyes', '1 Crónicas', '2 Crónicas', 'Esdras', 'Nehemías',
        'Ester', 'Job', 'Salmos', 'Proverbios', 'Eclesiastés', 'Cantares', 'Isaías', 'Jeremías',
        'Lamentaciones', 'Ezequiel', 'Daniel', 'Oseas', 'Joel', 'Amós', 'Abdías', 'Jonás',
        'Miqueas', 'Nahúm', 'Habacuc', 'Sofonías', 'Hageo', 'Zacarías', 'Malaquías',
        'Mateo', 'Marcos', 'Lucas', 'Juan', 'Hechos', 'Romanos', '1 Corintios', '2 Corintios',
        'Galatas', 'Efesios', 'Filipenses', 'Colosenses', '1 Tesalonicenses', '2 Tesalonicenses',
        '1 Timoteo', '2 Timoteo', 'Tito', 'Filemon', 'Hebreos', 'Santiago', '1 Pedro', '2 Pedro',
        '1 Juan', '2 Juan', '3 Juan', 'Judas', 'Apocalipsis',
    ];

    $index = max(0, intdiv(max(1, $level) - 1, 30));
    return $books[$index] ?? 'Génesis';
}

$adventureBookName = getAdventureBookNameByLevel($levelParam);

// FIX: variables PHP seguras para usar en JS (evita fatal error si $roomData es null)
$jsRoomCode    = isset($roomData['room']['code'])    ? htmlspecialchars($roomData['room']['code'])    : '';
$jsMaxPlayers  = isset($roomData['room']['config']['max_jugadores']) ? (int)$roomData['room']['config']['max_jugadores'] : 2;
$jsIsHost      = isset($roomData['room']['is_host']) ? ($roomData['room']['is_host'] ? 'true' : 'false') : 'false';
$jsPlayerNames = isset($roomData['room']['players'])
    ? json_encode(array_map(fn($p) => $p['name'], $roomData['room']['players']))
    : '[]';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <title>Juego - Camino al Reino</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/game-ui.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="imgs/icono.jpg" type="image/jpeg">
    <script src="js/audio.js?v=11"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Fredoka+One&display=swap');

        .hud-top {
            background: #4682B4 !important;
            backdrop-filter: none !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }
        <?= user_badge_render_styles() ?>

        .sala-mode { padding-top: 0; }
        .sala-scene { padding-top: 100 0px; }

        .config-modal-overlay {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .config-modal {
            background: white;
            padding: 20px;
            border-radius: 10px;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }

        .config-modal h2 { margin-top: 0; color: #4682B4; font-family: 'Fredoka One', sans-serif; text-align: center; }

        .preset-container {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }

        .preset-btn {
            background: #f0f4f8;
            border: 2px solid #d1d9e6;
            border-radius: 12px;
            padding: 12px 8px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
            font-family: 'Fredoka One', sans-serif;
            font-size: 0.85em;
            color: #4682B4;
        }

        .preset-btn:hover { background: #e1e8f0; transform: translateY(-2px); }
        .preset-btn i { font-size: 1.4em; }
        .preset-btn.active { border-color: #4682B4; background: #e1f0ff; }

        .config-group { margin-bottom: 15px; }

        .config-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #8B4513;
        }

        .config-group select,
        .config-group input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        /* Modo sala responsive */
        .sala-entry-wrap {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
            width: min(92%, 520px);
            margin: 0 auto;
            padding: 12px;
            background: rgba(0,0,0,0.35);
            border-radius: 16px;
            box-sizing: border-box;
        }

        .sala-entry-card {
            background: rgba(255,255,255,0.9);
            padding: 18px;
            border-radius: 14px;
            box-shadow: 0 6px 16px rgba(0,0,0,0.25);
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }

        .sala-join-row {
            display: flex;
            gap: 8px;
            width: 100%;
            min-width: 0;
            align-items: stretch;
        }

        .sala-join-row input {
            flex: 1 1 auto;
            min-width: 0;
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #CD853F;
            border-radius: 8px;
            font-weight: bold;
            box-sizing: border-box;
        }

        .sala-join-row .btn { flex: 0 0 auto; white-space: nowrap; }

        @media (max-width: 480px) {
            .sala-entry-wrap { width: 94%; padding: 10px; gap: 12px; }
            .sala-entry-card { padding: 14px; }
            .sala-join-row { flex-direction: column; }
            .sala-join-row .btn { width: 100%; }
        }

        /* LOBBY STYLES */
        .lobby-container { padding: 20px; max-width: 400px; margin: 0 auto; }
        .lobby-header { text-align: center; margin-bottom: 20px; }

        .host-top-actions {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 12px;
        }

        .host-icon-btn {
            border: none;
            background: transparent;
            padding: 0;
            width: 46px;
            height: 46px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.15s ease;
        }

        .host-icon-btn:hover { transform: translateY(-1px); }
        .host-icon-btn img { width: 40px; height: auto; display: block; }

        .sala-info {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }

        .players-list { margin-bottom: 20px; }

        .players-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .player-card {
            display: flex;
            align-items: center;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #f9f9f9;
        }

        .player-card.host { background: #e8f5e8; border-color: #2E8B57; }
        .player-card.ready { border-color: #28a745; }
        .player-card.not-ready { border-color: #ffc107; }

        .player-avatar { font-size: 1.5em; margin-right: 10px; }
        .player-name { flex: 1; font-weight: bold; }
        .player-status { font-size: 0.8em; color: #666; }

        .kick-btn {
            color: #E74C3C;
            cursor: pointer;
            margin-left: 10px;
            font-size: 1.2em;
        }

        .config-panel {
            position: fixed;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.4);
            z-index: 2000;
            width: 90%;
            max-width: 450px;
            border: 4px solid #4682B4;
            max-height: 90vh;
            overflow-y: auto;
        }

        .config-panel h3 {
            color: #4682B4;
            font-family: 'Fredoka One', sans-serif;
            text-align: center;
            margin-top: 0;
            font-size: 1.6em;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .config-overlay-bg {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 1999;
        }

        .config-row { margin-bottom: 10px; }

        .config-row label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #8B4513;
            font-family: 'Fredoka One', sans-serif;
            font-size: 0.95em;
        }

        .config-row select,
        .config-row input {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 1em;
            transition: border-color 0.3s;
            background: #f9f9f9;
        }

        .lobby-actions {
            display: flex;
            flex-direction: row;
            gap: 10px;
            justify-content: center;
        }

        @media (max-width: 480px) {
            .host-top-actions { gap: 10px; }
        }

        .invite-friends-panel { max-width: 520px; }

        .invite-friends-list {
            max-height: 52vh;
            overflow-y: auto;
            padding-right: 4px;
        }

        .invite-friend-item {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f7f9fc;
            border: 1px solid #e3e7ee;
            border-radius: 12px;
            padding: 10px 12px;
            margin-bottom: 10px;
        }

        .invite-friend-avatar {
            width: 42px; height: 42px;
            border-radius: 50%;
            border: 2px solid #4682B4;
            object-fit: cover;
            background: #fff;
            flex-shrink: 0;
        }

        .invite-friend-meta { flex: 1; min-width: 0; }

        .invite-friend-name {
            font-weight: bold;
            color: #2f3b52;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .invite-friend-sub { font-size: 0.85em; color: #2E8B57; font-weight: bold; }

        .invite-plus-btn {
            width: 36px; height: 36px;
            border-radius: 50%;
            border: none;
            background: #2E8B57;
            color: #fff;
            font-size: 1.4em;
            line-height: 1;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .invite-plus-btn[disabled] { opacity: 0.6; cursor: default; }

        .game-start-overlay {
            position: fixed;
            inset: 0;
            background: radial-gradient(circle at top, rgba(46,139,87,0.24), rgba(8,12,25,0.95));
            backdrop-filter: blur(4px);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 5100;
            padding: 18px;
        }

        .game-start-content {
            width: min(680px, 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            color: #f7f8fa;
            padding: 30px 24px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.12);
            background: linear-gradient(145deg, rgba(18,34,58,0.92), rgba(25,47,77,0.92));
            box-shadow: 0 24px 60px rgba(0,0,0,0.5);
        }

        .game-start-kicker {
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.2em;
            font-size: 0.82rem;
            color: rgba(255,255,255,0.72);
        }

        .game-start-content h1 {
            margin: 8px 0 2px;
            font-family: 'Fredoka One', sans-serif;
            font-size: clamp(1.7rem, 4.4vw, 2.4rem);
            color: #f7f8fa;
        }

        #countdown {
            font-size: clamp(3.6rem, 9.5vw, 5.4rem);
            font-weight: 700;
            margin: 12px 0 18px;
            color: #ffd66b;
            text-shadow: 0 0 24px rgba(255,214,107,0.5);
            line-height: 1;
        }

        .game-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 12px;
            margin-top: 18px;
        }

        .game-summary-item {
            border-radius: 12px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.08);
            padding: 12px;
        }

        .game-summary-item span {
            display: block;
            font-size: 0.72rem;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: rgba(255,255,255,0.65);
            margin-bottom: 4px;
        }

        .game-summary-item strong { display: block; font-size: 0.98rem; color: #fff; line-height: 1.25; }

        .loading-status { margin-top: 15px; color: #98f0b6; font-weight: 600; letter-spacing: 0.04em; }

        .combat-screen {
            position: fixed;
            inset: 0;
            display: none;
            justify-content: center;
            align-items: flex-start;
            overflow-y: auto;
            z-index: 5200;
            padding: 16px;
            background: radial-gradient(circle at top, #1d2f52 0%, #10182b 45%, #070c16 100%);
        }

        .combat-shell { width: min(1120px, 100%); margin: 0 auto; display: grid; gap: 18px; }

        .combat-header {
            text-align: center;
            padding: 18px;
            border-radius: 16px;
            background: linear-gradient(120deg, rgba(255,255,255,0.09), rgba(255,255,255,0.02));
            border: 1px solid rgba(255,255,255,0.12);
        }

        .combat-header h2 {
            margin: 0;
            color: #fff;
            font-family: 'Fredoka One', sans-serif;
            font-size: clamp(1.4rem, 3.2vw, 2rem);
        }

        .combat-header p { margin: 6px 0 0; color: rgba(255,255,255,0.75); font-size: 0.95rem; }

        .combat-versus-row {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            gap: 16px;
            align-items: stretch;
        }

        .combat-player-card {
            border-radius: 16px;
            padding: 16px;
            border: 1px solid rgba(255,255,255,0.14);
            background: rgba(255,255,255,0.06);
            text-align: center;
        }

        .combat-player-left  { box-shadow: inset 0 0 0 1px rgba(255,205,111,0.2); }
        .combat-player-right { box-shadow: inset 0 0 0 1px rgba(124,198,255,0.2); }

        .combat-player-avatar {
            width: 84px; height: 84px;
            margin: 0 auto 10px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            font-weight: 700;
            font-size: 1.65rem;
            color: #fff;
        }

        .combat-player-left  .combat-player-avatar { background: radial-gradient(circle at 30% 25%, #ffd66b, #cf8f33); }
        .combat-player-right .combat-player-avatar { background: radial-gradient(circle at 30% 25%, #9ed8ff, #3b79bf); }

        .combat-player-role { margin: 0; color: rgba(255,255,255,0.7); text-transform: uppercase; font-size: 0.76rem; }
        .combat-player-name { margin: 6px 0 4px; color: #fff; font-size: 1.22rem; font-weight: 700; word-break: break-word; }
        .combat-player-score { margin: 0; font-size: 1.1rem; font-weight: 700; color: #ffd66b; }
        .combat-player-right .combat-player-score { color: #95d7ff; }
        .combat-player-status { margin-top: 6px; color: rgba(255,255,255,0.7); font-size: 0.9rem; }

        .combat-vs {
            display: grid;
            place-items: center;
            min-width: 96px;
            border-radius: 16px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.15);
            color: #fff;
            text-align: center;
            padding: 10px 12px;
        }

        .combat-vs strong { display: block; font-size: 2rem; line-height: 1; color: #ffb96d; }
        .combat-vs span { margin-top: 8px; font-size: 0.85rem; color: rgba(255,255,255,0.78); }

        .combat-question-panel {
            border-radius: 16px;
            border: 1px solid rgba(255,255,255,0.14);
            background: rgba(255,255,255,0.94);
            padding: 20px;
        }

        .combat-question-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 12px;
            font-size: 0.95rem;
        }

        #questionRef { color: #7b5d2b; font-weight: 700; }
        .combat-question-count { color: #2f3b52; font-weight: 600; }

        #questionText {
            margin: 0 0 16px;
            font-size: 1.1rem;
            line-height: 1.5;
            color: #172436;
            font-weight: 700;
            text-align: center;
        }

        #optionsContainer {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .combat-option-btn {
            border: none;
            border-radius: 10px;
            padding: 12px;
            background: #2f5a8f;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.12s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .combat-option-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 10px 20px rgba(47,90,143,0.35);
            background: #3b6da8;
        }

        .combat-option-btn:disabled { cursor: default; opacity: 0.92; }
        .combat-option-btn.correct { background: #2f9758; box-shadow: 0 8px 18px rgba(47,151,88,0.3); }
        .combat-option-btn.wrong   { background: #c44747; box-shadow: 0 8px 18px rgba(196,71,71,0.3); }

        @media (max-width: 900px) {
            .combat-versus-row { grid-template-columns: 1fr; }
            .combat-vs { min-height: 80px; }
        }

        @media (max-width: 700px) {
            #optionsContainer { grid-template-columns: 1fr; }
        }

        .notification {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            color: white;
            min-width: 250px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            opacity: 1;
            transition: opacity 0.3s ease-in-out;
            text-align: center;
        }

        .notification.success { background-color: #2E8B57; }
        .notification.error   { background-color: #E74C3C; }

        .dev-overlay {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.85);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 10000;
        }

        .dev-modal {
            background: white;
            padding: 30px;
            border-radius: 20px;
            text-align: center;
            max-width: 90%;
            width: 400px;
            box-shadow: 0 0 30px rgba(0,0,0,0.5);
            border: 4px solid #4682B4;
            animation: popIn 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        @keyframes popIn {
            from { transform: scale(0.8); opacity: 0; }
            to   { transform: scale(1);   opacity: 1; }
        }

        .dev-modal h2 { color: #E74C3C; font-family: 'Fredoka One', sans-serif; margin-top: 0; font-size: 1.8em; text-transform: uppercase; }
        .dev-modal p  { font-size: 1.1em; color: #555; margin: 20px 0; line-height: 1.5; }
        .dev-modal .btn { width: 100%; margin-bottom: 10px; }
    </style>
<link rel="stylesheet" href="css/kingdom-mobile.css?v=9">
<meta name="theme-color" content="#153d53">
<link rel="stylesheet" href="css/realm-cartoon.css?v=14">
<?php if ($section === 'game' && $modo === 'aventura'): ?><link rel="stylesheet" href="css/adventure-mobile.css?v=1"><meta name="story-token" content="<?= identity_csrf() ?>"><link rel="stylesheet" href="css/stories.css?v=4"><script defer src="js/stories.js?v=7"></script><link rel="stylesheet" href="css/wisdom.css?v=1"><script defer src="js/wisdom.js?v=1"></script><?php endif; ?>
<link rel="stylesheet" href="css/room-mobile.css?v=1">
<script src="js/room-presentation.js?v=6" defer></script>
<link rel="stylesheet" href="css/character-select.css?v=4"><link rel="stylesheet" href="css/victory-results.css?v=5"><script>window.victoryReady=import("./js/victory-results.js?v=8");</script>
<?php if ($section === 'game' && $modo === 'aventura'): ?><link rel="stylesheet" href="css/level-entry.css?v=1"><?php endif; ?>
</head>

<body class="kingdom-page kingdom-play game-shared-page<?= $section === 'game' && $modo === 'aventura' ? ' kingdom-adventure' : '' ?>">
<?php if ($section === 'game' && $modo === 'aventura'): ?><script src="js/level-entry.js?v=1"></script><?php endif; ?>
    <div class="game-container <?php echo $modo === 'sala' ? 'sala-mode' : ''; ?> <?php echo $isDemoMode ? 'demo-mode' : ''; ?>">
        <?php $gameHudActive = $modo === 'sala' ? 'home' : 'camino'; include dirname(__DIR__, 2) . '/includes/game_hud.php'; ?>

        <?php if ($modo === 'sala'): ?>
            
        <?php endif; ?>

        <!-- HUD SUPERIOR -->
        <div class="hud-top">
            <div class="hud-left">
                <div class="hud-item" style="font-size: 1em;">
                    <div style="display: flex; align-items: center; color: white;">
                        <img loading="lazy" decoding="async" src="imgs/mobile/characters/<?php echo $userAvatar; ?>-portrait-v1.webp" alt="Avatar"
                            style="width: 40px; height: 40px; border-radius: 50%; margin-right: 10px; border: 2px solid white;"
                            onerror="this.src='imgs/personajes/perfil_peregrino.png'">
                        <div style="text-align: left;">
                            <div style="font-weight: bold; font-size: 1.3em;"><?php echo $displayUserName; ?></div>
                            <div style="font-size: 0.9em; color: #FFD700;">Nivel <?php echo $userLevel; ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="hud-center"></div>
            <div class="hud-right" style="display: flex; gap: 15px;">
                <div class="hud-item" onclick="goHome()" style="cursor: pointer;">
                    <img loading="lazy" decoding="async" src="imgs/icono.png" alt="Inicio" style="height: 28px; width: auto; display: block;">
                </div>
                <div class="hud-item" onclick="openSettings()" style="cursor: pointer;">
                    <img loading="lazy" decoding="async" src="imgs/hud_ajustes.png" alt="Ajustes" style="height: 28px; width: auto; display: block;">
                </div>
                <div class="hud-item" onclick="logout()" style="cursor: pointer;">
                    <img loading="lazy" decoding="async" src="imgs/hud_salir.png" alt="Salir" style="height: 28px; width: auto; display: block;">
                </div>
            </div>
        </div>

        <!-- ZONA CENTRAL -->
        <div class="central-scene <?php echo $modo === 'sala' ? 'sala-scene' : ''; ?>">

            <?php if ($modo === 'sala'): ?>

                <?php if ($section !== 'game' && $currentRoom && $roomData): ?>
                    <!-- LOBBY DE SALA -->
                    <?php include dirname(__DIR__, 2) . '/includes/room-lobby.php'; ?>

                    <!-- PANTALLA CUENTA REGRESIVA -->
                    <div id="gameStartScreen" class="game-start-overlay" style="display: none;">
                        <div class="game-start-content">
                            <p class="game-start-kicker">Sala activa</p>
                            <h1>El combate comienza en</h1>
                            <div id="countdown">5</div>
                            <div class="game-summary-grid">
                                <div class="game-summary-item">
                                    <span>Testamento</span>
                                    <strong><?php echo htmlspecialchars($roomData['room']['config']['testament'] ?? 'Completo'); ?></strong>
                                </div>
                                <div class="game-summary-item">
                                    <span>Enfoque</span>
                                    <strong><?php echo htmlspecialchars($roomData['room']['config']['enfoque'] ?? 'mixto'); ?></strong>
                                </div>
                                <div class="game-summary-item">
                                    <span>Dificultad</span>
                                    <strong><?php echo htmlspecialchars($roomData['room']['config']['dificultad'] ?? 'media'); ?></strong>
                                </div>
                                <div class="game-summary-item">
                                    <span>Tiempo por pregunta</span>
                                    <strong><?php echo (int)($roomData['room']['config']['tiempo_por_pregunta'] ?? 30); ?> s</strong>
                                </div>
                                <div class="game-summary-item">
                                    <span>Jugadores</span>
                                    <strong><?php echo count($roomData['room']['players']); ?></strong>
                                </div>
                            </div>
                            <div id="countdownStatus" class="loading-status">Sincronizando sala y cargando preguntas...</div>
                        </div>
                    </div>

                    <!-- PANTALLA DE COMBATE -->
                    <div id="combatScreen" class="combat-screen" style="display: none;">
                        <div class="combat-shell">
                            <header class="combat-header">
                                <h2>Combate Biblico Multijugador</h2>
                                <p>Host y miembros comparten la misma cuenta regresiva y el mismo inicio.</p>
                            </header>
                            <section class="combat-versus-row">
                                <article id="player1Container" class="combat-player-card combat-player-left">
                                    <div id="player1Badge" class="combat-player-avatar">P1</div>
                                    <p class="combat-player-role">Lado izquierdo</p>
                                    <p id="player1Name" class="combat-player-name">Jugador 1</p>
                                    <p id="player1Score" class="combat-player-score">0 pts</p>
                                    <p id="player1Status" class="combat-player-status">Listo para responder</p>
                                </article>
                                <div class="combat-vs">
                                    <strong>VS</strong>
                                    <span>Pregunta <span id="questionNumber">1</span>/<span id="totalQuestions">0</span></span>
                                </div>
                                <article id="player2Container" class="combat-player-card combat-player-right">
                                    <div id="player2Badge" class="combat-player-avatar">P2</div>
                                    <p class="combat-player-role">Lado derecho</p>
                                    <p id="player2Name" class="combat-player-name">Jugador 2</p>
                                    <p id="player2Score" class="combat-player-score">0 pts</p>
                                    <p id="player2Status" class="combat-player-status">Listo para responder</p>
                                </article>
                            </section>
                            <section class="combat-question-panel">
                                <div class="combat-question-meta">
                                    <span id="questionRef">Referencia</span>
                                    <span class="combat-question-count">Responde antes que tu rival</span>
                                </div>
                                <p id="questionText">Preparando preguntas para esta sala...</p>
                                <div id="optionsContainer"></div>
                            </section>
                        </div>
                    </div>

                <?php elseif ($section === 'game' && $currentRoom && $roomData): ?>
                    <!-- PANTALLA DE JUEGO DE PRUEBA -->
                    <div class="game-screen" style="padding: 20px; text-align: center; color: white;">
                        <h2>Esta es la sala: <?php echo htmlspecialchars($roomData['room']['code']); ?></h2>
                        <h3>Jugadores conectados:</h3>
                        <div class="players-list" style="max-width: 400px; margin: 0 auto; background: rgba(255,255,255,0.1); border-radius: 10px; padding: 15px;">
                            <?php foreach ($roomData['room']['players'] as $player): ?>
                                <div class="player-card" style="display: flex; align-items: center; padding: 10px; margin-bottom: 5px; border: 1px solid #ddd; border-radius: 8px; background: rgba(255,255,255,0.8); color: black;">
                                    <div class="player-name" style="flex: 1; font-weight: bold;"><?php echo htmlspecialchars($player['name']); ?></div>
                                    <div class="player-status"><?php echo $player['ready'] ? 'Listo' : 'No listo'; ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($roomData['room']['is_host']): ?>
                            <div style="margin-top: 20px;">
                                <button class="btn btn-tertiary" onclick="closeRoom()">Cerrar Sala</button>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php else: ?>
                    <?php include dirname(__DIR__, 2) . '/includes/room-entry.php'; ?>
                <?php endif; ?>

            <?php else: ?>
                <!-- MODO AVENTURA -->
                <?php if ($section === 'game'): ?>
                    <style>
                        .adventure-shell {
                            display: flex;
                            justify-content: center;
                            width: 100%;
                        }

                        .adventure-layout {
                            width: 95%;
                            max-width: 600px;
                            display: flex;
                            flex-direction: column;
                            gap: 8px;
                        }

                        .adventure-layout,
                        .adventure-layout p,
                        .adventure-layout div,
                        .adventure-layout span,
                        .adventure-layout button,
                        .adventure-layout h4 {
                            font-family: 'Fredoka One', sans-serif;
                        }

                        .adventure-surface {
                            background: white;
                            border: 2px solid #4682B4;
                            border-radius: 25px;
                            box-shadow: 0 6px 0 #d1d9e6;
                        }

                        .adventure-loading {
                            text-align: center;
                            padding: 42px 24px;
                        }

                        .adventure-question-area {
                            display: none;
                            flex-direction: column;
                            gap: 8px;
                        }

                        .adventure-battle-panel {
                            display: flex;
                            flex-direction: column;
                            align-items: stretch;
                            justify-content: space-between;
                            background: rgba(255,255,255,0.95);
                            padding: 8px 15px;
                            border-radius: 20px;
                            border: 3px solid #FFD700;
                            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
                        }

                        .adventure-panel-title {
                            font-family: 'Fredoka One', sans-serif;
                            font-size: 1.16em;
                            color: #4682B4;
                            text-align: center;
                            margin: 2px 0 10px;
                            text-transform: uppercase;
                            letter-spacing: 0.04em;
                            text-shadow: 1px 1px 0 rgba(255,255,255,0.8);
                        }

                        .adventure-roster {
                            width: 100%;
                            display: grid;
                            grid-template-columns: repeat(3, minmax(0, 1fr));
                            gap: 10px;
                            align-items: stretch;
                        }

                        .adventure-slot {
                            display: flex;
                            flex-direction: column;
                            align-items: center;
                            justify-content: center;
                            text-align: center;
                            min-width: 0;
                        }

                        .adventure-slot-icon {
                            width: 60px;
                            height: 60px;
                            border-radius: 50%;
                            border: 3px solid #4682B4;
                            background: #fff;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            color: #4682B4;
                            font-size: 1.5em;
                            box-sizing: border-box;
                        }

                        .adventure-slot-label {
                            font-family: 'Fredoka One', sans-serif;
                            font-size: 0.88em;
                            margin: 5px 0 3px;
                            color: #333;
                            line-height: 1.15;
                        }

                        .adventure-slot-value {
                            font-family: 'Fredoka One', sans-serif;
                            font-weight: bold;
                            color: #E74C3C;
                            font-size: 1.05em;
                            line-height: 1.15;
                        }

                        .adventure-slot-sub {
                            font-family: 'Fredoka One', sans-serif;
                            margin-top: 2px;
                            font-size: 0.74em;
                            color: #666;
                            line-height: 1.2;
                            max-width: 100%;
                            word-break: break-word;
                        }

                        .adventure-book-value {
                            font-family: 'Fredoka One', sans-serif;
                            font-size: 1.02em;
                            color: #4682B4;
                            text-transform: uppercase;
                            letter-spacing: 0.04em;
                        }

                        .adventure-lives {
                            display: flex;
                            justify-content: center;
                            gap: 3px;
                            min-height: 1.2em;
                        }

                        .adventure-question-card {
                            padding: 12px 20px;
                            text-align: center;
                        }

                        .adventure-question-text {
                            font-family: 'Fredoka One', sans-serif;
                            font-size: 1.4em;
                            color: #2c3e50;
                            margin: 0;
                        }

                        .adventure-answers-grid {
                            display: grid;
                            grid-template-columns: 1fr 1fr;
                            gap: 15px;
                        }

                        .adventure-answer-btn {
                            background: #fdfdfd;
                            border: none;
                            border-bottom: 5px solid #bdc3c7;
                            padding: 20px 10px;
                            border-radius: 15px;
                            font-family: 'Fredoka One', sans-serif;
                            font-size: 1em;
                            cursor: pointer;
                            transition: all 0.1s;
                            color: #4682B4;
                            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
                            text-align: center;
                        }

                        .adventure-answer-btn:hover:not(:disabled) { background: #f0f4f8; }
                        .adventure-answer-btn:active:not(:disabled) { transform: translateY(3px); border-bottom-width: 2px; }
                        .adventure-answer-btn.correct {
                            background: #2ecc71;
                            border-bottom-color: #27ae60;
                            color: white;
                        }
                        .adventure-answer-btn.wrong {
                            background: #e74c3c;
                            border-bottom-color: #c0392b;
                            color: white;
                        }

                        .adventure-feedback {
                            display: none;
                            position: fixed;
                            inset: 0;
                            z-index: 1005;
                            background: rgba(0,0,0,0.48);
                            align-items: center;
                            justify-content: center;
                            padding: 20px;
                        }

                        .adventure-feedback-card {
                            background: #f8f9fa;
                            border-left: 6px solid #4682B4;
                            border-radius: 20px;
                            padding: 20px;
                            width: min(92vw, 460px);
                            box-shadow: 0 16px 40px rgba(0,0,0,0.28);
                            border: 3px solid #FFD700;
                        }

                        .adventure-feedback-title {
                            margin: 0 0 10px 0;
                            font-family: 'Fredoka One', sans-serif;
                        }

                        .adventure-feedback-text {
                            font-family: 'Fredoka One', sans-serif;
                            margin: 0;
                            color: #555;
                            line-height: 1.45;
                            text-align: center;
                        }

                        .adventure-next-btn {
                            margin-top: 15px;
                            width: 100%;
                            border: none;
                            border-radius: 14px;
                            background: linear-gradient(135deg, #4682B4, #35628f);
                            color: white;
                            padding: 14px 16px;
                            font-family: 'Fredoka One', sans-serif;
                            font-size: 1em;
                            cursor: pointer;
                            box-shadow: 0 5px 0 #274766;
                        }

                        @media (max-width: 640px) {
                            .adventure-battle-panel {
                                padding: 8px 12px;
                            }

                            .adventure-roster {
                                gap: 6px;
                            }

                            .adventure-slot-icon {
                                width: 50px;
                                height: 50px;
                                font-size: 1.2em;
                            }

                            .adventure-slot-label {
                                font-size: 0.76em;
                            }

                            .adventure-slot-value {
                                font-size: 0.95em;
                            }

                            .adventure-slot-sub {
                                font-size: 0.68em;
                            }

                            .adventure-question-text {
                                font-size: 1.2em;
                            }

                            .adventure-feedback-card {
                                width: min(94vw, 400px);
                                padding: 18px;
                            }
                        }
                    </style>

                    <div class="adventure-shell">
                    <div id="game-container-dynamic" class="adventure-layout">

                        <div id="loading-spinner" class="adventure-surface adventure-loading">
                            <img src="imgs/mobile/icons/bible-v1.webp" width="72" height="72" alt="">
                            <p style="margin-top: 15px; color: #666;">Cargando preguntas...</p>
                        </div>

                        <div id="question-area" class="adventure-question-area">
                            <div class="adventure-surface">
                                <div class="adventure-battle-panel">
                                    <div id="adventure-panel-title" class="adventure-panel-title"><?php echo htmlspecialchars($adventureBookName); ?></div>
                                    <div class="adventure-roster">
                                        <div class="adventure-slot">
                                            <div class="adventure-slot-icon"><img src="imgs/mobile/icons/heart-v1.webp" width="45" height="42" alt=""></div>
                                            <div class="adventure-slot-label">Vidas</div>
                                            <div id="lives-container" class="adventure-slot-value adventure-lives"></div>
                                        </div>
                                        <div class="adventure-slot">
                                            <div class="adventure-slot-icon"><img src="imgs/mobile/icons/path-v1.webp" width="45" height="42" alt=""></div>
                                            <div id="progress-text" class="adventure-slot-label">1 / 10</div>
                                            <div id="q-reference" class="adventure-slot-sub">Cargando referencia...</div>
                                        </div>
                                        <div class="adventure-slot">
                                            <div class="adventure-slot-icon"><img src="imgs/mobile/icons/bible-v1.webp" width="45" height="42" alt=""></div>
                                            <div class="adventure-slot-label">Libro</div>
                                            <div id="book-label" class="adventure-slot-value adventure-book-value">Cargando...</div>
                                            <div class="adventure-slot-sub">Nivel <?php echo $levelParam; ?></div>
                                        </div>
                                    </div>
                                    <progress id="adventure-question-progress" class="adventure-progress" max="10" value="0" aria-label="Preguntas respondidas"></progress>
                                </div>
                            </div>

                            <div class="adventure-surface adventure-question-card">
                                <p id="q-text" class="adventure-question-text" aria-live="polite"></p>
                            </div>

                            <div id="options-container" class="adventure-answers-grid"></div>
                            <div id="st-bar" class="st-bar" hidden></div>

                            <div id="feedback-area" class="adventure-surface adventure-feedback">
                                <div id="feedback-card" class="adventure-feedback-card" role="dialog" aria-modal="true" aria-labelledby="feedback-title" aria-describedby="feedback-text">
                                    <h4 id="feedback-title" class="adventure-feedback-title"></h4>
                                    <p id="feedback-text" class="adventure-feedback-text"></p>
                                    <button id="next-btn" class="adventure-next-btn">
                                        Siguiente Pregunta <i class="fas fa-arrow-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div id="level-complete" style="display: none; text-align: center; padding: 20px;">
                            <div id="stars-display" style="font-size: 3em; color: #ddd; margin-bottom: 15px;">
                                <i class="fas fa-star"></i> <i class="fas fa-star"></i> <i class="fas fa-star"></i>
                            </div>
                            <h2 id="result-title" style="font-family: 'Fredoka One', sans-serif; color: #2E8B57;">Nivel Completado!</h2>
                            <p id="result-msg" style="font-size: 1.2em;">Calculando resultados...</p>
                            <div style="margin-top: 30px;">
                                <button id="return-to-journey" class="btn btn-primary" onclick="location.href='camino'">Volver al Camino</button>
                            </div>
                        </div>

                        <!-- Modal Game Over -->
                        <div id="game-over-modal"
                            style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.8); z-index: 1000; flex-direction: column; justify-content: center; align-items: center;">
                            <div style="background: white; padding: 30px; border-radius: 15px; text-align: center; max-width: 400px; margin: 20px;">
                                <h2 style="color: #D32F2F; font-size: 2em; margin-bottom: 10px;">Sin Vidas</h2>
                                <p id="game-over-message" style="font-size: 1.1em; color: #666; margin: 20px 0;">
                                    Te quedaste sin vidas. Intentalo de nuevo.
                                </p>
                                <div style="margin-top: 30px; display: flex; gap: 10px;">
                                    <button class="btn btn-primary" onclick="retryLevel()" style="flex: 1;">Reintentar Nivel</button>
                                    <button class="btn btn-secondary" onclick="backToMap()" style="flex: 1;">Volver al Mapa</button>
                                </div>
                            </div>
                        </div>

                        <!-- Modal Ajustes -->
                        <div id="game-settings-modal"
                            style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); z-index: 1002; flex-direction: column; justify-content: center; align-items: center;">
                            <div style="background: white; padding: 30px; border-radius: 20px; text-align: center; max-width: 400px; margin: 20px; box-shadow: 0 8px 32px rgba(0,0,0,0.3); border: 4px solid #4682B4;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                                    <h2 style="color: #4682B4; font-family: 'Fredoka One', sans-serif; margin: 0; font-size: 1.6em;">Ajustes</h2>
                                    <button onclick="closeSettingsModal()" style="background: #E74C3C; color: white; border: none; border-radius: 50%; width: 35px; height: 35px; font-size: 1.2em; cursor: pointer; font-weight: bold;">X</button>
                                </div>
                                <div style="background: #f8f9fa; padding: 15px; border-radius: 12px; margin-bottom: 15px; text-align: left;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                        <div>
                                            <p style="margin: 0; color: #4682B4; font-weight: bold; font-size: 1.1em;">Musica</p>
                                            <p style="margin: 3px 0 0 0; color: #666; font-size: 0.9em;" id="game-music-status">Activada</p>
                                        </div>
                                        <button class="settings-toggle active" id="gameMusicToggle" onclick="toggleGameMusic()"
                                            style="width: 50px; height: 30px; background: #27AE60; border-radius: 15px; position: relative; cursor: pointer; transition: all 0.3s ease; border: none;">
                                            <div class="toggle-circle" style="position: absolute; width: 26px; height: 26px; background: white; border-radius: 50%; top: 2px; left: 22px; transition: all 0.3s ease; box-shadow: 0 2px 4px rgba(0,0,0,0.2);"></div>
                                        </button>
                                    </div>
                                    <hr style="margin: 15px 0; border: none; border-top: 1px solid #ddd;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <p style="margin: 0; color: #4682B4; font-weight: bold; font-size: 1.1em;">Efectos de sonido</p>
                                            <p style="margin: 3px 0 0 0; color: #666; font-size: 0.9em;" id="game-sound-status">Activados</p>
                                        </div>
                                        <button class="settings-toggle active" id="gameSoundToggle" onclick="toggleGameSound()"
                                            style="width: 50px; height: 30px; background: #27AE60; border-radius: 15px; position: relative; cursor: pointer; transition: all 0.3s ease; border: none;">
                                            <div class="toggle-circle" style="position: absolute; width: 26px; height: 26px; background: white; border-radius: 50%; top: 2px; left: 22px; transition: all 0.3s ease; box-shadow: 0 2px 4px rgba(0,0,0,0.2);"></div>
                                        </button>
                                    </div>
                                </div>
                                <button onclick="closeSettingsModal()" style="background: #4682B4; color: white; border: none; padding: 12px 20px; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 1em; width: 100%;">
                                    Cerrar Ajustes
                                </button>
                            </div>
                        </div>
                    </div>
                    </div>

                    <script>
                        document.addEventListener('DOMContentLoaded', async function () {
                            const level = <?php echo $levelParam; ?>;
                            const ANSWER_FEEDBACK_DELAY_MS = 850;
                            let questions = [], wisdom, aids;
                            let currentQIndex = 0;
                            let score = 0;
                            let attemptId=null,finishing=false;const review=[],submittedAnswers=[];
                            const victoryContext={level,avatar:<?php echo json_encode($userAvatar); ?>,poster:<?php echo json_encode(character_asset($userAvatar)); ?>,book:<?php echo json_encode($adventureBookName,JSON_UNESCAPED_UNICODE); ?>,review};

                            const loading      = document.getElementById('loading-spinner');
                            const gameArea     = document.getElementById('question-area');
                            const completeArea = document.getElementById('level-complete');
                            const qRef         = document.getElementById('q-reference');
                            const qText        = document.getElementById('q-text');
                            const optionsCont  = document.getElementById('options-container');
                            const feedbackArea  = document.getElementById('feedback-area');
                            const feedbackCard   = document.getElementById('feedback-card');
                            const feedbackTitle = document.getElementById('feedback-title');
                            const feedbackText  = document.getElementById('feedback-text');
                            const nextBtn       = document.getElementById('next-btn');
                            const progressText  = document.getElementById('progress-text');
                            const bookLabel     = document.getElementById('book-label');

                            const lastAttempt=history.state?.storyRun;
                            const resume=performance.getEntriesByType('navigation')[0]?.type==='reload'?lastAttempt:null;
                            if(level===1&&!resume)await window.CaminoGuide?.first();
                            Stories.api({level,mode:'aventura',resume},'php/api/get_level_questions.php')
                                .then(async opened => {
                                    if(opened.block){location.replace('camino?descanso='+level);return;}
                                    if(opened.index>0)GameDialog.toast('Partida recuperada · '+opened.index+' respuestas guardadas');
                                    questions=opened.questions;attemptId=opened.attempt;
                                    if(attemptId)history.replaceState({...history.state,storyRun:attemptId},'');
                                    loading.style.display = 'none';
                                    if (questions.length > 0) {
                                        gameArea.style.display = 'flex';
                                        wisdom = window.WisdomChallenge?.mount(gameArea, questions);
                                        initializeLevelTracking(<?php echo $levelParam; ?>, questions.length);
                                        trackedRun=attemptId;
                                        aids=Stories.battle(level,opened,n=>{lives=n;updateLivesDisplay();});
                                        lives=opened.lives;updateLivesDisplay();
                                        for(const [i,r] of opened.review.entries()){
                                            const right=r.correct===r.selected;
                                            wisdom?.mark(i,right);submittedAnswers.push(r.selected);
                                            if(right){score++;correctAnswers++;}else review.push({question:questions[i].pregunta,correct:r.correct,explanation:r.explanation});
                                        }
                                        currentQIndex=opened.index;
                                        updateLevelProgress(currentQIndex,correctAnswers);
                                        if(opened.ended){finishLevel(!lives);return;}
                                        if(!currentQIndex&&opened.guide){window.dispatchEvent(new Event('adventure-ready'));await Stories.guide(opened.guide);}
                                        loadQuestion(currentQIndex);
                                        audio.playMusic('nivel_genesis');
                                    } else {
                                        gameArea.innerHTML = '<div class="adventure-surface adventure-loading"><img src="imgs/mobile/icons/bible-v1.webp" width="72" height="72" alt=""><h2>Un nuevo capítulo te espera</h2><p>Este nivel todavía no tiene preguntas disponibles.</p><a class="journey-play" href="camino">Volver al Camino</a></div>';
                                        gameArea.style.display = 'block';
                                    }
                                })
                                .catch(() => {
                                    if(resume)history.replaceState({...history.state,storyRun:null},'');
                                    loading.innerHTML = '<img src="imgs/mobile/icons/path-v1.webp" width="72" height="72" alt=""><h2>No pudimos cargar el nivel</h2><p>Revisa tu conexión y vuelve a intentarlo.</p><button class="adventure-next-btn" type="button" onclick="location.reload()">Reintentar</button><a class="adventure-return-link" href="camino">Volver al Camino</a>';
                                })
                                .finally(() => window.dispatchEvent(new Event('adventure-ready')));

                            function loadQuestion(index) {
                                const q = questions[index];
                                const reference = q.referencia || '';
                                const bookName = <?php echo json_encode($adventureBookName, JSON_HEX_TAG | JSON_HEX_AMP); ?>;
                                qRef.textContent = reference && !/^DB-\d+$/.test(reference) ? reference : 'Paso a paso';
                                if (bookLabel) bookLabel.textContent = bookName;
                                qText.textContent = q.pregunta;
                                progressText.textContent = `${index + 1} / ${questions.length}`;
                                const questionProgress = document.getElementById('adventure-question-progress');
                                questionProgress.max = questions.length;
                                questionProgress.value = index;

                                optionsCont.innerHTML = '';
                                feedbackArea.style.display = 'none';
                                if (feedbackCard) feedbackCard.style.borderLeftColor = '#4682B4';

                                q.opciones.forEach(opt => {
                                    const btn = document.createElement('button');
                                    btn.className = 'adventure-answer-btn';
                                    btn.textContent = opt;
                                    btn.onclick = () => checkAnswer(opt, btn);
                                    optionsCont.appendChild(btn);
                                });
                                if (wisdom) gameArea.scrollIntoView({block:'start', behavior:'instant'});
                                wisdom?.show(index);
                                aids.render(index);
                            }

                            async function checkAnswer(selected, btnElement) {
                                if (finishing || btnElement.disabled || optionsCont.inert) return;
                                const allBtns = optionsCont.querySelectorAll('button');
                                allBtns.forEach(b => b.disabled = true);

                                let verdict;
                                try{verdict=await aids.answer(currentQIndex,selected);}
                                catch(e){
                                    Stories.errorNotice(e.message,()=>{btnElement.disabled=false;checkAnswer(selected,btnElement);});
                                    return;
                                }
                                const {correct,explanation:justification}=verdict;
                                submittedAnswers[currentQIndex]=selected;
                                const isCorrect = selected === correct;
                                wisdom?.mark(currentQIndex, isCorrect);

                                if (isCorrect) {
                                    btnElement.classList.add('correct');
                                    feedbackTitle.textContent = "Correcto!";
                                    feedbackTitle.style.color = '#2E8B57';
                                    if (feedbackCard) feedbackCard.style.borderLeftColor = '#2E8B57';
                                    score++;
                                    correctAnswers++;
                                    audio.playSound('bien');
                                } else {
                                    review.push({question:questions[currentQIndex].pregunta||qText.textContent,correct,explanation:justification});
                                    btnElement.classList.add('wrong');
                                    feedbackTitle.textContent = verdict.absorbed?'El escudo protegió tu vida':'Incorrecto';
                                    feedbackTitle.style.color = '#E74C3C';
                                    if (feedbackCard) feedbackCard.style.borderLeftColor = '#E74C3C';

                                    allBtns.forEach(b => {
                                        if (b.textContent === correct) {
                                            b.classList.add('correct');
                                            b.style.opacity = '0.8';
                                        }
                                    });

                                    audio.playSound('error');


                                    if (lives <= 0) {
                                        gameOver = true;
                                        nextBtn.disabled = true;
                                        nextBtn.textContent = 'Guardando partida…';
                                        setTimeout(() => {
                                            feedbackText.textContent = justification;
                                            feedbackArea.style.display = 'flex';
                                        }, ANSWER_FEEDBACK_DELAY_MS);
                                        finishLevel(true);
                                        return;
                                    }
                                }

                                setTimeout(() => {
                                    feedbackText.textContent = justification;
                                    feedbackArea.style.display = 'flex';
                                    updateLevelProgress(currentQIndex + 1, correctAnswers);
                                }, ANSWER_FEEDBACK_DELAY_MS);
                            }

                            nextBtn.onclick = () => {
                                if (finishing) return;
                                currentQIndex++;
                                if (currentQIndex < questions.length) {
                                    loadQuestion(currentQIndex);
                                } else {
                                    finishLevel();
                                }
                            };

                            async function finishLevel(lost = false) {
                                if (finishing) return;
                                finishing = true;
                                completeLevelTracking();
                                audio.stopMusic();
                                const feedbackDone = lost
                                    ? new Promise(resolve => setTimeout(resolve, ANSWER_FEEDBACK_DELAY_MS + 2000))
                                    : Promise.resolve();
                                async function saveResult() {
                                    const request = fetch('php/api/save_level_progress.php', {
                                        method:'POST', headers:{'Content-Type':'application/json','X-CSRF-Token':Stories.csrf()}, keepalive:lost,
                                        body:JSON.stringify({level,correct_answers:score,attempt_id:attemptId,answers:submittedAnswers,lost}),
                                        signal:AbortSignal.timeout(15000)
                                    }).catch(() => null);
                                    const view = await window.victoryReady;
                                    await feedbackDone;
                                    gameArea.style.display = 'none';
                                    view.showResult({status:'pending'},victoryContext);
                                    try {
                                        const res = await request;
                                        if (!res?.ok) throw new Error('save');
                                        const data = await res.json();
                                        if (!data.success) throw new Error('save');
                                        history.replaceState({...history.state,storyRun:null},'');
                                        if (data.lost || lost) data.status = 'lives';
                                        if(data.new_level_unlocked){try{sessionStorage.setItem('camino.saga.advance',JSON.stringify({userId:<?php echo json_encode(identity_public_id($conn,(int)$userId)); ?>,from:level,to:Number(data.new_max_level),at:Date.now()}));}catch{}}
                                        view.showResult(data,victoryContext);
                                    }catch{view.showResult({status:'error'},{...victoryContext,retry:saveResult});}
                                }
                                await saveResult();
                            }
                        });
                    </script>

                <?php elseif ($section === 'rewards'): ?>
                    <?php include __DIR__.'/rewards.php'; ?>
                <?php endif; ?>

            <?php endif; ?>
        </div>

        <!-- MENU INFERIOR -->
        <div class="menu-bottom" style="justify-content: space-around; opacity: 1; pointer-events: auto; height: auto; padding: 15px 0;">
            <?php if ($modo === 'sala'): ?>
                <div class="menu-item" onclick="navigateToCamino()" style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 8px; cursor: pointer;">
                    <img loading="lazy" decoding="async" src="imgs/hud_camino.png" alt="Camino" style="height: 65px; width: auto;"><span>CAMINO</span>
                </div>
                <div class="menu-item" onclick="navigateToProfile()" style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 8px; cursor: pointer;">
                    <img loading="lazy" decoding="async" src="imgs/hud_perfil.png" alt="Perfil" style="height: 65px; width: auto;"><span>PERFIL</span>
                </div>
                <div class="menu-item" onclick="navigateToHome()" style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 8px; cursor: pointer;">
                    <img loading="lazy" decoding="async" src="imgs/icono.png" alt="Sala" style="height: 60px; width: auto;"><span>SALA</span>
                </div>
                <div class="menu-item" onclick="navigateToRanking()" style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 8px; cursor: pointer;">
                    <img loading="lazy" decoding="async" src="imgs/hud_ranking.png" alt="Ranking" style="height: 65px; width: auto;"><span>RANKING</span>
                </div>
                <div class="menu-item" onclick="navigateToRewards()" style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 8px; cursor: pointer;">
                    <img loading="lazy" decoding="async" src="imgs/hud_premios.png" alt="Premios" style="height: 65px; width: auto;"><span>PREMIOS</span>
                </div>
            <?php else: ?>
                <div class="menu-item active" onclick="navigateToCamino()" style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 8px; cursor: pointer;">
                    <img loading="lazy" decoding="async" src="imgs/hud_camino.png" alt="Camino" style="height: 65px; width: auto;"><span>CAMINO</span>
                </div>
                <div class="menu-item" onclick="navigateToProfile()" style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 8px; cursor: pointer;">
                    <img loading="lazy" decoding="async" src="imgs/hud_perfil.png" alt="Perfil" style="height: 65px; width: auto;"><span>PERFIL</span>
                </div>
                <div class="menu-item" onclick="navigateToRanking()" style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 8px; cursor: pointer;">
                    <img loading="lazy" decoding="async" src="imgs/hud_ranking.png" alt="Ranking" style="height: 65px; width: auto;"><span>RANKING</span>
                </div>
                <div class="menu-item" onclick="navigateToRewards()" style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 8px; cursor: pointer;">
                    <img loading="lazy" decoding="async" src="imgs/hud_premios.png" alt="Premios" style="height: 65px; width: auto;"><span>PREMIOS</span>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($isDemoMode): ?>
            <div class="demo-overlay">Modo Demo - Registrate para responder y ganar puntos</div>
        <?php endif; ?>

        <!-- MODAL CONFIGURACION / CREAR SALA -->
        <dialog id="configModal" class="room-config-sheet" aria-labelledby="room-config-title">
            <div class="config-modal">
                <span class="room-sheet-handle" aria-hidden="true"></span><h2 id="room-config-title">Prepara el desafío</h2>

                <p style="text-align:center; color:#666; font-size:0.9em; margin-bottom:10px;">Elige cómo quieren jugar</p>
                <div class="preset-container">
                    <button class="preset-btn" type="button" onclick="applyPreset('quick')"><img src="imgs/xp.png" alt="">Rápida</button>
                    <button class="preset-btn" type="button" onclick="applyPreset('duel')"><img src="imgs/mobile/icons/duel-v1.svg" alt="">Duelo</button>
                    <button class="preset-btn" type="button" onclick="applyPreset('study')"><img src="imgs/mobile/icons/bible-v1.webp" alt="">Estudio</button>
                    <button class="preset-btn" type="button" onclick="applyPreset('coop')"><img src="imgs/mobile/icons/clan-v1.webp" alt="">Equipo</button>
                </div>

                <form id="configForm">
                    <div class="config-group">
                        <label><i class="fas fa-trophy"></i> Modo de Juego</label>
                        <select name="modo" id="modoSelect">
                            <option value="puntuacion">Puntuación (Clásico)</option>
                            <option value="duelo">Duelo (1 vs 1)</option>
                            <option value="eliminacion">Eliminación (Vidas)</option>
                            <option value="rapido">Rápido (Reflejos)</option>
                            <option value="cooperativo">Cooperativo</option>
                        </select>
                    </div>
                    <div class="config-group">
                        <label><i class="fas fa-book"></i> Temática bíblica</label>
                        <select name="tematica">
                            <option value="completa">Toda la Biblia</option>
                            <option value="antiguo">Antiguo Testamento</option>
                            <option value="nuevo">Nuevo Testamento</option>
                            
                        </select>
                    </div>
                    <div class="config-group">
                        <label><i class="fas fa-brain"></i> Tipo de Preguntas</label>
                        <select name="tipo_preguntas">
                            <option value="mixto">Mixto</option>
                            <option value="historia">Historia bíblica</option>
                            <option value="personajes">Personajes</option>
                            <option value="versiculos">Versículos</option>
                            <option value="doctrina">Doctrina bíblica</option>
                        </select>
                    </div>
                    <p id="roomBankSize" data-topics="<?=ROOM_TOPICS_PER_TESTAMENT?>" data-categories="<?=count(ROOM_CATEGORIES)?>" class="room-sheet-intro" aria-live="polite"></p><div id="dynamicFields"></div>
                    <div class="config-group">
                        <label><i class="fas fa-signal"></i> Dificultad preferida</label>
                        <select name="dificultad">
                            <option value="facil">Fácil</option>
                            <option value="media" selected>Media</option>
                            <option value="dificil">Difícil</option>
                        </select>
                    </div>
                    <div class="config-group" style="background:#f9f9f9; padding:10px; border-radius:10px;">
                        <label><i class="fas fa-plus-circle"></i> Opciones Extra</label>
                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:5px;">
                            <label style="font-weight:normal; font-size:0.85em;"><input type="checkbox" name="activar_poderes"> Poderes</label>
                            <label style="font-weight:normal; font-size:0.85em;"><input type="checkbox" name="bonus_velocidad"> Velocidad +5</label>
                            <label style="font-weight:normal; font-size:0.85em;"><input type="checkbox" name="sistema_vidas"> Usar Vidas</label>
                        </div>
                    </div>
                    <p id="roomConfigFeedback" class="room-config-feedback" role="status"></p><div class="config-group room-config-actions" style="display: flex; gap: 10px; margin-top: 20px;">
                        <button type="button" class="btn btn-secondary" onclick="cerrarConfig()" style="flex:1;">Cancelar</button>
                        <button type="submit" class="btn btn-primary" style="flex:2;" id="roomConfigSubmit">Crear sala</button>
                    </div>
                </form>
            </div>
        </dialog>
    </div><!-- /.game-container -->

    <div id="notification-container" style="position: fixed; top: 80px; right: 20px; z-index: 9999; width: 300px;"></div>

    <script>
        // =====================================================================
        // VARIABLES GLOBALES (con null checks desde PHP)
        // FIX: variables PHP seguras, sin acceso a $roomData cuando es null
        // =====================================================================
        let currentRoomCode  = '<?php echo $jsRoomCode; ?>';
        const maxPlayers       = <?php echo $jsMaxPlayers; ?>;
        const currentUserName  = <?php echo json_encode($userName); ?>;
        const isHost           = <?php echo $jsIsHost; ?>;
        let roomPlayerNames    = <?php echo $jsPlayerNames; ?>;

        let isEditing = false;
        let roomStatusPollInterval = null;
        let countdownInterval = null;
        let countdownTargetClientMs = 0;
        let countdownClockOffsetMs = 0;
        let fallbackLoadingStarted = false;
        let combatRedirectInProgress = false;
        let localPlayerSide = 'left';

        // =====================================================================
        // NOTIFICACIONES
        // =====================================================================
        function showNotification(message, isError = false) {
            GameDialog.toast(message, isError);
        }

        // =====================================================================
        // MODAL DE CONFIGURACION / CREAR SALA
        // =====================================================================
        function crearSala(preset = null) {
            isEditing = false;
            document.getElementById('configForm').reset();
            if (preset) applyPreset(preset); else { showModeOptions(); document.querySelectorAll('.preset-btn').forEach(b=>b.classList.remove('is-selected')); }
            document.getElementById('roomConfigSubmit').textContent = isEditing ? 'Guardar ajustes' : 'Crear sala';
            document.getElementById('roomConfigFeedback').textContent = '';
            document.getElementById('configModal').showModal();
        }

        function configurarSala() {
            isEditing = true;
            document.getElementById('configForm').reset();
            loadCurrentConfig();
            document.getElementById('roomConfigSubmit').textContent = isEditing ? 'Guardar ajustes' : 'Crear sala';
            document.getElementById('roomConfigFeedback').textContent = '';
            document.getElementById('configModal').showModal();
        }

        function cerrarConfig() {
            document.getElementById('configModal').close();
        }

        function loadCurrentConfig() {
            const cfg = window.RoomPresentation?.config();
            if (!cfg) return;
            const form = document.getElementById('configForm');
            form.modo.value = cfg.mode || cfg.modo || 'puntuacion';
            form.tematica.value = cfg.tematica || cfg.testament || 'completa';
            form.tipo_preguntas.value = cfg.tipo_preguntas || cfg.enfoque || 'mixto';
            form.dificultad.value = cfg.dificultad || 'media';
            form.activar_poderes.checked = !!cfg.activar_poderes;
            form.bonus_velocidad.checked = !!cfg.bonus_velocidad;
            form.sistema_vidas.checked = !!cfg.sistema_vidas;
            document.querySelectorAll('.preset-btn').forEach(b=>{b.classList.remove('is-selected');b.setAttribute('aria-pressed','false');});
            showModeOptions(cfg);
        }

        function applyPreset(preset) {
            const f = document.getElementById('configForm');
            document.querySelectorAll('.preset-btn').forEach(b=>{const active=b.getAttribute('onclick').includes("'"+preset+"'");b.classList.toggle('is-selected',active);b.setAttribute('aria-pressed',String(active));});
            if (preset === 'quick') {
                f.modo.value = 'rapido';      f.dificultad.value = 'media';
                showModeOptions({ num_preguntas: 8, tiempo_por_pregunta: 8 });
            } else if (preset === 'duel') {
                f.modo.value = 'duelo';       f.dificultad.value = 'media';
                showModeOptions({ num_rondas: 5, tiempo_por_pregunta: 20 });
            } else if (preset === 'study') {
                f.modo.value = 'puntuacion';  f.dificultad.value = 'facil';
                showModeOptions({ num_preguntas: 20, tiempo_por_pregunta: 45 });
            } else if (preset === 'coop') {
                f.modo.value = 'cooperativo'; f.dificultad.value = 'media';
                showModeOptions({ num_preguntas: 20, objetivo_aciertos: 15, tiempo_por_pregunta: 30 });
            }
        }

        function showModeOptions(defaults = {}) {
            const mode = document.getElementById('modoSelect').value;
            const container = document.getElementById('dynamicFields');
            const t = (name, label, val, min = 1, max = 100) => `
                <div class="config-group">
                    <label for="config-${name}">${label}</label>
                    <input type="number" id="config-${name}" name="${name}" value="${defaults[name] !== undefined ? defaults[name] : val}" min="${min}" max="${max}">
                </div>`;
            let html = '';
            if (mode === 'duelo') {
                html += t('num_rondas','Número de Rondas',5) + t('tiempo_por_pregunta','Segundos por Pregunta',20) + t('vida_inicial','Vidas si las activas',1);
            } else if (mode === 'eliminacion') {
                html += t('num_vidas','Vidas totales',3) + t('max_jugadores','Máximo de Jugadores',4,2,10) + t('tiempo_por_pregunta','Segundos por Pregunta',25);
            } else if (mode === 'puntuacion') {
                html += t('num_preguntas','Total de Preguntas',10) + t('tiempo_por_pregunta','Segundos por Pregunta',30) + t('max_jugadores','Máximo de Jugadores',4,2,10);
            } else if (mode === 'rapido') {
                html += t('num_preguntas','Total de Preguntas',10) + t('tiempo_por_pregunta','Segundos (¡muy rápido!)',10);
            } else if (mode === 'cooperativo') {
                html += t('num_preguntas','Total de Preguntas',20) + t('objetivo_aciertos','Objetivo de Aciertos',15) + t('tiempo_por_pregunta','Segundos por Pregunta',30);
            }
            container.innerHTML = html;
            container.querySelector('[name=tiempo_por_pregunta]').min=5;
            window.RoomPresentation?.describeBank();
        }

        // FIX: UN SOLO listener para el formulario de configuracion/creacion
        document.getElementById('configForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const button = document.getElementById('roomConfigSubmit');
            if (button.disabled) return;
            const editing = isEditing && currentRoomCode;
            const feedback = document.getElementById('roomConfigFeedback');
            const formData = new FormData(this);
            if (editing) formData.append('room_code', currentRoomCode);
            button.disabled = true; button.textContent = 'Preparando…'; feedback.textContent = '';
            try {
                const response = await fetch('php/api/' + (editing ? 'update_room_config.php' : 'create_room.php'), {method:'POST',body:formData,signal:AbortSignal.timeout(15000)});
                const data = await response.json();
                if (!response.ok || !data.success) throw new Error(data.message || 'No se pudo preparar la sala.');
                if (editing) { cerrarConfig(); showNotification('Reglas actualizadas'); pollRoomStatus(); }
                else window.location.href = 'jugar?modo=sala&room=' + encodeURIComponent(data.room_code);
            } catch(error) { feedback.textContent = error.name === 'TimeoutError' ? 'La conexión está tardando. Inténtalo de nuevo.' : (error.message || 'No pudimos conectar. Inténtalo de nuevo.'); }
            finally { button.disabled = false; button.textContent = editing ? 'Guardar ajustes' : 'Crear sala'; }
        });

        // Inicializar modo en cambio de select
        document.addEventListener('DOMContentLoaded', function () {
            const modoSelect = document.getElementById('modoSelect');
            if (modoSelect) {
                modoSelect.addEventListener('change', () => showModeOptions());
                showModeOptions();
            }
        });

        // =====================================================================
        // SALA: UNIRSE / SALIR / CERRAR
        // =====================================================================
        function unirseSala() {
            const input = document.getElementById('codigoSala');
            const err   = document.getElementById('errorSala');
            if (!input || !err) return;
            const code = (input.value || '').trim().toUpperCase();
            if (!/^[A-Z0-9]{6}$/.test(code)) {
                err.style.display = 'block';
                return;
            }
            err.style.display = 'none';
            window.location.href = 'jugar?modo=sala&room=' + encodeURIComponent(code);
        }

        async function leaveRoom() {
            if (!await GameDialog.confirm({title:'¿Salir de la sala?',message:'Dejarás tu lugar en este equipo. Puedes volver con el código mientras haya espacio.',confirmText:'Salir de la sala',cancelText:'Quedarme',danger:true})) return;
            fetch('php/api/leave_room.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'room_code=' + encodeURIComponent(currentRoomCode)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message);
                    setTimeout(() => window.location.href = 'jugar?modo=sala', 1000);
                } else {
                    showNotification(data.message, true);
                }
            })
            .catch(() => showNotification('Error de conexion', true));
        }

        async function closeRoom() {
            if (!await GameDialog.confirm({title:'¿Cerrar la sala?',message:'La partida terminará para todo el equipo y este código dejará de estar disponible.',confirmText:'Cerrar sala',cancelText:'Seguir aquí',danger:true})) return;
            fetch('php/api/close_room.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'room_code=' + encodeURIComponent(currentRoomCode)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message);
                    setTimeout(() => window.location.href = 'jugar?modo=sala', 1000);
                } else {
                    showNotification(data.message, true);
                }
            })
            .catch(() => showNotification('Error de conexion', true));
        }

        // =====================================================================
        // INVITAR AMIGOS
        // =====================================================================
        function openInviteFriendsModal() {
            const modal=document.getElementById('inviteFriendsModal');
            if(!modal)return;
            if(!modal.open)modal.showModal();
            loadOnlineFriendsForInvite();
        }
        function closeInviteFriendsModal() { document.getElementById('inviteFriendsModal')?.close(); }

        function escapeHtml(v) {
            return String(v || '')
                .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
                .replace(/"/g,'&quot;').replace(/'/g,'&#039;');
        }

        function loadOnlineFriendsForInvite() {
            const list = document.getElementById('inviteFriendsList');
            if (!list) return;
            list.innerHTML = '<div style="text-align:center;color:#666;padding:20px;">Cargando amigos online...</div>';
            fetch('php/api/get_friends.php?type=aceptada')
                .then(r => r.json())
                .then(data => {
                    if (!data.success) {
                        list.innerHTML = '<div style="text-align:center;color:#c0392b;padding:20px;">No se pudieron cargar tus amigos.</div>';
                        return;
                    }
                    const allFriends    = data?.data?.friends || [];
                    const onlineFriends = allFriends.filter(f => !!f.is_online);
                    if (!onlineFriends.length) {
                        list.innerHTML = '<div style="text-align:center;color:#666;padding:20px;">No tienes amigos online ahora mismo.</div>';
                        return;
                    }
                    list.innerHTML = onlineFriends.map(friend => {
                        const avatar = `imgs/mobile/characters/${/^[a-z][a-z0-9_-]{1,39}$/.test(friend.avatar)?friend.avatar:'peregrino'}-portrait-v1.webp`;
                        const username = escapeHtml(friend.username || 'Amigo');
                        return `
                            <div class="invite-friend-item">
                                <img loading="lazy" decoding="async" class="invite-friend-avatar" src="${avatar}" alt="${username}"
                                     onerror="this.src='imgs/personajes/perfil_peregrino.png'">
                                <div class="invite-friend-meta">
                                    <div class="invite-friend-name">${username}</div>
                                    <div class="invite-friend-sub">ID ${friend.player_id} · Online</div>
                                </div>
                                <button class="invite-plus-btn"
                                    data-user-id="${friend.player_id}"
                                    data-username="${encodeURIComponent(friend.username || 'Amigo')}"
                                    onclick="inviteFriendToRoom(this)">+</button>
                            </div>`;
                    }).join('');
                })
                .catch(() => {
                    list.innerHTML = '<div style="text-align:center;color:#c0392b;padding:20px;">Error de conexion.</div>';
                });
        }

        function inviteFriendToRoom(button) {
            const friendId   = String((button.dataset || {}).userId || '');
            const friendName = decodeURIComponent((button.dataset || {}).username || 'Amigo');
            if (!friendId || !currentRoomCode) return;
            button.disabled = true;
            fetch('php/api/invite_to_room.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ room_code: currentRoomCode, target_player_id: friendId })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    button.textContent = '✓';
                    showNotification(data.message || ('Invitacion enviada a ' + friendName));
                } else {
                    button.disabled = false;
                    showNotification(data.message || 'No se pudo enviar la invitacion', true);
                }
            })
            .catch(() => { button.disabled = false; showNotification('Error de conexion', true); });
        }

        // =====================================================================
        // INICIAR JUEGO
        // =====================================================================
        function startGame() {
            const startBtn = document.getElementById('startBtn');
            if(startBtn?.dataset.starting)return;
            if (startBtn) {startBtn.disabled = true;startBtn.dataset.starting='true';}
            fetch('php/api/start_game.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ room_code: currentRoomCode })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message || 'Entrando al combate...');
                    goToCombatPage();
                } else {
                    if (startBtn) {startBtn.disabled = false;delete startBtn.dataset.starting;}
                    showNotification(data.message || 'No se pudo iniciar el juego', true);
                }
            })
            .catch(err => {
                console.error('Error en startGame:', err);
                if (startBtn) {startBtn.disabled = false;delete startBtn.dataset.starting;}
                showNotification('Error de comunicacion con el servidor.', true);
            });
        }

        function goToCombatPage() {
            if (!currentRoomCode || combatRedirectInProgress) return;
            combatRedirectInProgress = true;
            window.location.href = 'combate?room=' + encodeURIComponent(currentRoomCode);
        }

        // =====================================================================
        // CUENTA REGRESIVA
        // =====================================================================
        function openCountdownOverlay() {
            const el = document.getElementById('gameStartScreen');
            if (el) el.style.display = 'flex';
        }

        function closeCountdownOverlay() {
            const el = document.getElementById('gameStartScreen');
            if (el) el.style.display = 'none';
        }

        function stopCountdownTicker() {
            if (countdownInterval) { clearInterval(countdownInterval); countdownInterval = null; }
            countdownTargetClientMs = 0;
        }

        function setCountdownStatus(text) {
            const statusEl = document.getElementById('countdownStatus');
            if (statusEl) statusEl.textContent = text;
        }

        function renderCountdownTick() {
            const el = document.getElementById('countdown');
            if (!el || !countdownTargetClientMs) return;
            const remainingMs = countdownTargetClientMs - Date.now();
            el.textContent = String(Math.max(0, Math.ceil(remainingMs / 1000)));
            if (remainingMs <= 0) {
                stopCountdownTicker();
                setCountdownStatus('Esperando confirmacion del servidor...');
                pollRoomStatus();
            }
        }

        function syncCountdown(countdown, serverTimeMs) {
            if (!countdown || !countdown.end_at_ms) return;
            const parsedServerTime = Number(serverTimeMs);
            const serverNow = Number.isFinite(parsedServerTime) ? parsedServerTime : Date.now();
            countdownClockOffsetMs  = serverNow - Date.now();
            countdownTargetClientMs = Number(countdown.end_at_ms) - countdownClockOffsetMs;
            openCountdownOverlay();
            setCountdownStatus('Sincronizando sala y cargando preguntas...');
            renderCountdownTick();
            if (!countdownInterval) countdownInterval = setInterval(renderCountdownTick, 120);
        }

        function ensureFallbackLoadingCountdown(serverTimeMs) {
            if (fallbackLoadingStarted) return;
            fallbackLoadingStarted = true;
            const serverNow = Number.isFinite(Number(serverTimeMs)) ? Number(serverTimeMs) : Date.now();
            syncCountdown({ end_at_ms: serverNow + 5000 }, serverNow);
        }

        // =====================================================================
        // POLLING DE SALA
        // FIX: intervalo cambiado de 400ms a 2000ms para no sobrecargar el servidor
        // =====================================================================
        function pollRoomStatus() {
            if (!currentRoomCode || document.hidden) return;
            fetch('php/api/validate_room.php?room_code=' + encodeURIComponent(currentRoomCode))
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.room) {
                        window.RoomPresentation?.update(data.room);
                        syncRoomPlayers(data.room.players || []);
                        if (typeof updatePlayerList === 'function') updatePlayerList(data.room.players || []);
                        if (typeof updateStatus    === 'function') updateStatus(data.room.status);

                        const status    = data.room.status;
                        if (status === 'loading') {
                            fallbackLoadingStarted = false;
                            stopCountdownTicker();
                            closeCountdownOverlay();
                            goToCombatPage();
                            return;
                        }

                        if (status === 'in_game') {
                            fallbackLoadingStarted = false;
                            stopCountdownTicker();
                            closeCountdownOverlay();
                            // Forzar redirección para todos los jugadores usando el código de sala
                            const targetRoom = (data.room && data.room.code) ? data.room.code : currentRoomCode;
                            if (targetRoom) {
                                showNotification('Redirigiendo a combate...', false);
                                // usar replace para evitar historial adicional
                                window.location.replace('combate?room=' + encodeURIComponent(targetRoom));
                            } else {
                                console.warn('game: no room code to redirect to combate');
                            }
                            return;
                        }

                        // Estado normal: waiting / complete
                        fallbackLoadingStarted = false;
                        stopCountdownTicker();
                        closeCountdownOverlay();
                    } else {
                        const msg = String((data && data.message) ? data.message : '').toLowerCase();
                        if (msg.includes('no tienes acceso') || msg.includes('sala no encontrada')) {
                            window.location.href = 'jugar?modo=sala';
                        }
                    }
                })
                .catch(err => console.error('Error en polling:', err));
        }

        document.addEventListener('DOMContentLoaded', function () {
            // Si no tenemos el codigo de sala desde PHP, intentar leer de la URL
            if (!currentRoomCode) {
                try {
                    const qp = new URLSearchParams(window.location.search).get('room');
                    if (qp) currentRoomCode = String(qp).toUpperCase();
                } catch (e) { /* ignore */ }
            }
            if (currentRoomCode) {
                // FIX: intervalo 2000ms en vez de 400ms
                roomStatusPollInterval = setInterval(pollRoomStatus, 2000);
                pollRoomStatus(); // llamada inmediata inicial
            } else {
                console.warn('game: no room code available for polling');
            }
        });

        window.addEventListener('beforeunload', function () {
            if (roomStatusPollInterval) clearInterval(roomStatusPollInterval);
            stopCountdownTicker();
        });

        // =====================================================================
        // JUGADORES EN EL LOBBY
        // =====================================================================
        function playerBadgeText(name, fallback) {
            const safe = String(name || '').trim();
            if (!safe) return fallback;
            const words = safe.split(/\s+/).filter(Boolean);
            return words.length >= 2
                ? (words[0][0] + words[1][0]).toUpperCase()
                : safe.slice(0, 2).toUpperCase();
        }

        function syncRoomPlayers(players) {
            if (!Array.isArray(players)) return;
            roomPlayerNames = players.map(p => (p && typeof p === 'object' ? p.name : p)).filter(Boolean);
            hydrateCombatPlayers();
        }

        function hydrateCombatPlayers() {
            const leftName  = roomPlayerNames[0] || currentUserName || 'Jugador 1';
            const rightName = roomPlayerNames[1] || 'Jugador 2';

            const p1Name  = document.getElementById('player1Name');
            const p2Name  = document.getElementById('player2Name');
            const p1Badge = document.getElementById('player1Badge');
            const p2Badge = document.getElementById('player2Badge');
            const p1Score = document.getElementById('player1Score');
            const p2Score = document.getElementById('player2Score');

            if (p1Name)  p1Name.textContent  = leftName;
            if (p2Name)  p2Name.textContent  = rightName;
            if (p1Badge) p1Badge.textContent  = playerBadgeText(leftName, 'P1');
            if (p2Badge) p2Badge.textContent  = playerBadgeText(rightName, 'P2');
            if (p1Score && !p1Score.textContent.trim()) p1Score.textContent = '0 pts';
            if (p2Score && !p2Score.textContent.trim()) p2Score.textContent = '0 pts';

            localPlayerSide = isHost ? 'left' : 'right';
        }

        // =====================================================================
        // PANTALLA DE COMBATE EMBEBIDA (para host)
        // =====================================================================
        let combatPollInterval = null;

        function openCombatScreen() {
            const el = document.getElementById('combatScreen');
            if (!el) return;
            el.style.display = 'flex';
            // Asegurarse de que los nombres y scores están actualizados
            hydrateCombatPlayers();
            startCombatPoll();
        }

        function closeCombatScreen() {
            const el = document.getElementById('combatScreen');
            if (!el) return;
            el.style.display = 'none';
            stopCombatPoll();
        }

        function startCombatPoll() {
            if (!currentRoomCode) return;
            if (combatPollInterval) return;
            fetchCombatState();
            combatPollInterval = setInterval(fetchCombatState, 1000);
        }

        function stopCombatPoll() {
            if (combatPollInterval) { clearInterval(combatPollInterval); combatPollInterval = null; }
        }

        function fetchCombatState() {
            if (!currentRoomCode) return;
            fetch('php/api/get_combat_state.php?room_code=' + encodeURIComponent(currentRoomCode))
                .then(r => r.json())
                .then(data => {
                    if (!data || !data.success) return;
                    // actualizar jugadores y estado
                    if (Array.isArray(data.players)) syncRoomPlayers(data.players);
                    const combat = data.combat || {};
                    const q = combat.question || null;
                    const questionNumberEl = document.getElementById('questionNumber');
                    const totalQuestionsEl = document.getElementById('totalQuestions');
                    const questionTextEl = document.getElementById('questionText');
                    const optionsContainer = document.getElementById('optionsContainer');

                    if (typeof combat.current_question_index === 'number') {
                        if (questionNumberEl) questionNumberEl.textContent = String(Math.max(1, combat.current_question_index + (q ? 1 : 0)));
                    }
                    if (typeof combat.total_questions === 'number') {
                        if (totalQuestionsEl) totalQuestionsEl.textContent = String(combat.total_questions);
                    }

                    if (q) {
                        if (questionTextEl) questionTextEl.textContent = String(q.question || '');
                        if (optionsContainer) {
                            optionsContainer.innerHTML = '';
                            (q.options || []).forEach(function (opt, i) {
                                const btn = document.createElement('button');
                                btn.className = 'combat-option-btn';
                                btn.textContent = String(opt);
                                btn.disabled = false;
                                btn.onclick = function () {
                                    submitAnswer(opt, q.index, data.room.config.match_id);
                                };
                                optionsContainer.appendChild(btn);
                            });
                        }
                    } else {
                        if (questionTextEl) questionTextEl.textContent = 'Esperando pregunta...';
                        if (optionsContainer) optionsContainer.innerHTML = '';
                    }
                })
                .catch(err => console.error('Error fetching combat state:', err));
        }

        function submitAnswer(answer, index, match_id) {
            if (!currentRoomCode) return;
            // Bloquear respuestas hasta recibir confirmacion
            const buttons = document.querySelectorAll('#optionsContainer .combat-option-btn');
            buttons.forEach(b => b.disabled = true);
            fetch('php/api/submit_answer.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ room_code: currentRoomCode, answer, index, match_id })
            }).then(r => r.json()).then(data => {
                // refrescar estado inmediatamente
                fetchCombatState();
            }).catch(() => {
                buttons.forEach(b => b.disabled = false);
                showNotification('Error al enviar respuesta', true);
            });
        }

        // FIX: updatePlayerList corregida - condicion de inicio basada solo en cantidad (>= 2)
        // no en que todos esten "ready", consistente con la logica PHP
        <?php if ($currentRoom): ?>
        function updatePlayerList(players) { window.RoomPresentation?.players(players); }

        function updateStatus(status) {
            const statusEl = document.querySelector('.status-text');
            if (!statusEl) return;
            const labels = { waiting: 'Esperando', complete: 'Completa', loading: 'Iniciando', in_game: 'En Juego' };
            const colors = {
                waiting:  { bg: '#fff3cd', text: '#856404' },
                complete: { bg: '#d4edda', text: '#155724' },
                loading:  { bg: '#fff0c2', text: '#7a5a00' },
                in_game:  { bg: '#cce5ff', text: '#004085' },
            };
            statusEl.textContent = status === 'waiting' ? 'Esperando al equipo' : (labels[status] || 'En juego');
            if (colors[status]) {
                statusEl.style.background = colors[status].bg;
                statusEl.style.color      = colors[status].text;
            }
        }
        <?php endif; ?>

        // =====================================================================
        // EXPULSAR JUGADOR
        // FIX: ahora recibe user_id (numero) ademas del nombre
        // =====================================================================
        async function expulsarJugador(userId, nombre) {
            if (!await GameDialog.confirm({title:'¿Quitar a este compañero?',message:nombre + ' saldrá de esta sala.',confirmText:'Quitar del equipo',cancelText:'Cancelar',danger:true})) return;
            fetch('php/api/kick_player.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ room_code: currentRoomCode, player_id: userId, player_name: nombre })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message);
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(data.message, true);
                }
            })
            .catch(() => showNotification('Error de comunicacion con el servidor.', true));
        }

        function copiarCodigo(codigo) {
            navigator.clipboard.writeText(codigo)
                .then(() => showNotification('Codigo copiado'))
                .catch(() => {
                    const ta = document.createElement('textarea');
                    ta.value = codigo;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                    showNotification('Codigo copiado');
                });
        }

        // =====================================================================
        // SISTEMA DE VIDAS (modo aventura)
        // =====================================================================
        let lives = 3;
        let correctAnswers = 0; // FIX: declarada aqui en scope global para que checkAnswer la encuentre
        let gameOver = false;

        function updateLivesDisplay() {
            const container = document.getElementById('lives-container');
            if (!container) return;
            container.innerHTML = '';
            container.setAttribute('aria-label', `${lives} de 3 vidas`);
            for (let i = 0; i < 3; i++) {
                const heart = document.createElement('img');
                heart.src = 'imgs/mobile/icons/heart-v1.webp';
                heart.alt = '';
                heart.width = 19;
                heart.height = 19;
                heart.style.objectFit = 'contain';
                heart.style.filter  = i < lives ? 'grayscale(0)' : 'grayscale(1)';
                heart.style.opacity = i < lives ? '1' : '0.6';
                container.appendChild(heart);
            }
        }

        function retryLevel() {
            audio.stopMusic();
            location.reload();
        }

        // FIX: backToMap redirige a camino (no a jugar?modo=sala)
        function backToMap() {
            audio.stopMusic();
            window.location.href = 'camino';
        }

        document.addEventListener('DOMContentLoaded', function () {
            updateLivesDisplay();
            setupAbandonmentDetection();
        });

        // =====================================================================
        // SISTEMA DE PENALIZACION POR ABANDONAR
        // =====================================================================
        let levelInProgress   = false;
        let currentLevelId    = null;
        let currentQuestionIndex   = 0;
        let totalQuestionsInLevel  = 10;
        let correctAnswersInLevel  = 0;

        let trackedRun = null;
        function setupAbandonmentDetection() {
            window.addEventListener('beforeunload', function (e) {
                if (levelInProgress && !gameOver) { e.preventDefault(); e.returnValue = ''; return ''; }
            });
            window.addEventListener('popstate', function (e) {
                if (levelInProgress && !gameOver) { e.preventDefault(); showAbandonmentWarning(); history.pushState({...history.state,storyRun:trackedRun}, null, window.location.href); }
            });
            history.pushState(history.state, null, window.location.href);
        }

        function initializeLevelTracking(levelId, totalQuestions) {
            currentLevelId = levelId;
            totalQuestionsInLevel = totalQuestions;
            correctAnswersInLevel = 0;
            currentQuestionIndex  = 0;
            levelInProgress = true;
        }

        function updateLevelProgress(qIdx, correctCount) {
            currentQuestionIndex  = qIdx;
            correctAnswersInLevel = correctCount;
        }

        function completeLevelTracking() {
            levelInProgress = false;
            currentLevelId  = null;
        }


        let abandonmentPromptOpen = false;
        async function showAbandonmentWarning() {
            if(abandonmentPromptOpen||!trackedRun)return;
            abandonmentPromptOpen=true;
            const send=async(action,quote='')=>{
                const response=await fetch('php/api/abandon_level.php',{
                    method:'POST',headers:{'X-CSRF-Token':Stories.csrf()},
                    body:new URLSearchParams({action,quote,attempt_id:trackedRun,level_id:currentLevelId})
                });
                const data=await response.json();
                if(!data.success)throw Error(data.message);
                return data;
            };
            try {
                const q=await send('quote');
                if(!q.already){
                    const ok=await GameDialog.confirm({title:q.title,message:q.message,discipline:q,confirmText:'Abandonar',cancelText:'Seguir jugando',danger:true});
                    if(!ok)return;
                    await send('confirm',q.quote);
                }
                completeLevelTracking();audio.stopMusic();
                window.location.href=window.nextNavigationUrl||'camino';
            }catch(error){
                GameDialog.alert(error instanceof TypeError?'Revisa tu conexión y vuelve a abrir el nivel para retomar el intento.':error.message);
            }finally{abandonmentPromptOpen=false;window.nextNavigationUrl=null;}
        }

        function closeAbandonmentModal() {
            const modal = document.getElementById('abandonment-modal');
            if (modal) modal.style.display = 'none';
            window.nextNavigationUrl = null;
        }

        // =====================================================================
        // NAVEGACION
        // =====================================================================
        function navigateTo(url) {
            if (levelInProgress && !gameOver) {
                window.nextNavigationUrl = url;
                showAbandonmentWarning();
            } else {
                window.location.href = url;
            }
        }

        window.requestGameNavigation = navigateTo;

        function navigateToCamino()  { navigateTo('camino');   }
        function navigateToProfile() { navigateTo('perfil');  }
        function navigateToHome()    { navigateTo('inicio');      }
        function navigateToRanking() { navigateTo('ranking');   }
        function navigateToRewards() { navigateTo('premios');   }

        // FIX: una sola funcion goHome, con deteccion de abandono, redirige a inicio
        function goHome() {
            if (levelInProgress && !gameOver) {
                showAbandonmentWarning();
            } else {
                window.location.href = 'inicio';
            }
        }

        function logout() {
            if (levelInProgress && !gameOver) {
                showAbandonmentWarning();
            } else {
                gameHudLogout();
            }
        }

        // =====================================================================
        // AJUSTES DE AUDIO
        // =====================================================================
        function openSettings() {
            const modal = document.getElementById('game-settings-modal');
            if (!modal) return;
            modal.style.display = 'flex';
            const musicOn = audio.isMusicEnabled;
            const soundOn = audio.isSoundEnabled;

            const musicToggle = document.getElementById('gameMusicToggle');
            const soundToggle = document.getElementById('gameSoundToggle');
            const musicStatus = document.getElementById('game-music-status');
            const soundStatus = document.getElementById('game-sound-status');

            if (musicToggle) {
                musicToggle.style.background = musicOn ? '#27AE60' : '#ccc';
                musicToggle.querySelector('.toggle-circle').style.left = musicOn ? '22px' : '2px';
            }
            if (soundToggle) {
                soundToggle.style.background = soundOn ? '#27AE60' : '#ccc';
                soundToggle.querySelector('.toggle-circle').style.left = soundOn ? '22px' : '2px';
            }
            if (musicStatus) musicStatus.textContent = musicOn ? 'Activada'  : 'Desactivada';
            if (soundStatus) soundStatus.textContent = soundOn ? 'Activados' : 'Desactivados';
        }

        function closeSettingsModal() {
            const modal = document.getElementById('game-settings-modal');
            if (modal) modal.style.display = 'none';
        }

        function toggleGameMusic() {
            const isActive     = !audio.isMusicEnabled;
            const musicToggle  = document.getElementById('gameMusicToggle');
            const musicStatus  = document.getElementById('game-music-status');
            if (musicToggle) {
                musicToggle.style.background = isActive ? '#27AE60' : '#ccc';
                musicToggle.querySelector('.toggle-circle').style.left = isActive ? '22px' : '2px';
            }
            if (musicStatus) musicStatus.textContent = isActive ? 'Activada' : 'Desactivada';
            localStorage.setItem('musicEnabled', isActive);
            audio.updateMusicState(isActive);
        }

        function toggleGameSound() {
            const isActive    = !audio.isSoundEnabled;
            const soundToggle = document.getElementById('gameSoundToggle');
            const soundStatus = document.getElementById('game-sound-status');
            if (soundToggle) {
                soundToggle.style.background = isActive ? '#27AE60' : '#ccc';
                soundToggle.querySelector('.toggle-circle').style.left = isActive ? '22px' : '2px';
            }
            if (soundStatus) soundStatus.textContent = isActive ? 'Activados' : 'Desactivados';
            localStorage.setItem('soundEnabled', isActive);
            audio.updateSoundState(isActive);
        }
    </script>
</body>
</html>




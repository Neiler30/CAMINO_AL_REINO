<?php
session_start();
header('Content-Type: application/json');

require_once '../includes/db.php';

$response = ['status' => 'error', 'message' => 'No se pudo obtener el estado de la sala.'];

if (!isset($_SESSION['user_id']) || !isset($_SESSION['room_id'])) {
    $response['message'] = 'Usuario no autenticado o no está en una sala.';
    echo json_encode($response);
    exit();
}

$roomId = $_SESSION['room_id'];
$userId = $_SESSION['user_id'];

try {
    // Get room info
    $stmt = $conn->prepare("SELECT room_code, status, host_id FROM game_sessions WHERE id = ?");
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param("i", $roomId);
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }
    $result = $stmt->get_result();
    $room = $result->fetch_assoc();
    $stmt->close();

    if ($room) {
        // Get players
        $stmt = $conn->prepare("SELECT u.player_id, u.username, gsp.user_id FROM game_session_players gsp JOIN users u ON gsp.user_id = u.id WHERE gsp.session_id = ? ORDER BY gsp.id");
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param("i", $roomId);
        if (!$stmt->execute()) {
            throw new Exception('Execute failed: ' . $stmt->error);
        }
        $result = $stmt->get_result();
        $players = [];
        while ($row = $result->fetch_assoc()) {
            $players[] = $row;
        }
        $stmt->close();

        $hostName = '';
        $player2Name = null;
        $isHost = false;
        foreach ($players as $player) {
            if ($player['user_id'] == $room['host_id']) {
                $hostName = $player['username'];
                if ($player['user_id'] == $userId) {
                    $isHost = true;
                }
            } elseif ($player['user_id'] != $userId) {
                $player2Name = $player['username'];
            }
        }

        $response = [
            'room' => [
                'code' => $room['room_code'],
                'status' => $room['status'],
                'host' => $hostName,
                'player2' => $player2Name,
                'is_host' => $isHost,
                'players' => array_map(static fn($player)=>['player_id'=>$player['player_id'],'name'=>$player['username']],$players)
            ]
        ];
    } else {
        $response['message'] = 'La sala ya no existe.';
        // Unset session variable if room is gone
        unset($_SESSION['room_id']);
    }
} catch (Exception $e) {
    $response['message'] = 'Error de base de datos: ' . $e->getMessage();
}

echo json_encode($response);

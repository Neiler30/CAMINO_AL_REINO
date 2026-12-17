<?php
session_start();
require_once 'php/includes/db.php';

// Test: Simular la respuesta del validate_room.php
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    // Buscar una sala activa del usuario
    $stmt = $conn->prepare("
        SELECT gs.id, gs.room_code, gs.status, gs.host_id
        FROM game_sessions gs
        JOIN game_session_players gsp ON gs.id = gsp.session_id
        WHERE gsp.user_id = ? AND gs.status IN ('waiting', 'loading', 'in_game')
        ORDER BY gs.id DESC LIMIT 1
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $room = $result->fetch_assoc();
        echo "<h2>Sala encontrada:</h2>";
        echo "<pre>";
        echo "Room Code: " . $room['room_code'] . "\n";
        echo "Status: " . $room['status'] . "\n";
        echo "Host ID: " . $room['host_id'] . "\n";
        echo "Current User ID: " . $user_id . "\n";
        echo "</pre>";
        
        // Test: Actualizar el status a 'loading' si es el host
        if ($room['host_id'] == $user_id && $room['status'] == 'waiting') {
            echo "<h3>Intentando cambiar status a 'loading'...</h3>";
            $stmt2 = $conn->prepare("UPDATE game_sessions SET status = 'loading' WHERE id = ?");
            $stmt2->bind_param("i", $room['id']);
            if ($stmt2->execute()) {
                echo "<p style='color: green;'>✓ Status actualizado a 'loading'</p>";
            } else {
                echo "<p style='color: red;'>✗ Error al actualizar status</p>";
            }
            $stmt2->close();
        }
        
        // Test: Verificar el status actual
        echo "<h3>Verificando status actual...</h3>";
        $stmt3 = $conn->prepare("SELECT status FROM game_sessions WHERE id = ?");
        $stmt3->bind_param("i", $room['id']);
        $stmt3->execute();
        $result3 = $stmt3->get_result();
        $current = $result3->fetch_assoc();
        echo "<p>Status actual: <strong>" . $current['status'] . "</strong></p>";
        $stmt3->close();
    } else {
        echo "<p>No se encontró sala activa para el usuario</p>";
    }
} else {
    echo "<p>Usuario no autenticado</p>";
}
?>

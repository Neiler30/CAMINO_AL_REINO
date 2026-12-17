<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/php/includes/db.php';
require_once __DIR__ . '/php/includes/social_helpers.php';

$conn->begin_transaction();

try {
    // Create a dummy user
    $test_username = 'test_user_' . uniqid();
    $test_email = $test_username . '@example.com';
    $test_password = 'password';
    
    $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $test_username, $test_email, $test_password);
    $stmt->execute();
    $test_user_id = $stmt->insert_id;
    $stmt->close();
    
    echo "Created test user with ID: $test_user_id\n";

    // Mock session for testing
    $_SESSION['user_id'] = $test_user_id;
    $_SESSION['user_logged_in'] = true;
    
    $test_type = 'test_notification';
    $test_message = 'This is a test notification.';
    $test_related_id = 123;
    
    echo "Attempting to create a notification...\n";
    
    create_notification($conn, $test_user_id, $test_type, $test_message, $test_related_id);
    
    echo "Notification creation function called. Checking the database...\n";
    
    $sql = "SELECT * FROM notifications WHERE user_id = ? AND type = ? ORDER BY created_at DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $test_user_id, $test_type);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $notification = $result->fetch_assoc();
        echo "Notification successfully created and retrieved from the database:\n";
        print_r($notification);
    } else {
        echo "Failed to find the test notification in the database.\n";
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    echo "An error occurred: " . $e->getMessage() . "\n";
} finally {
    $conn->rollback();
    echo "Transaction rolled back. Test user and notification removed.\n";
    $conn->close();
}
?>
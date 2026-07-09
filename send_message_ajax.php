<?php
session_start();
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$receiver_id = isset($_POST['receiver_id']) ? intval($_POST['receiver_id']) : 0;
$message = isset($_POST['message']) ? mysqli_real_escape_string($conn, trim($_POST['message'])) : '';

if ($receiver_id > 0 && !empty($message)) {
    $query = "INSERT INTO messages (sender_id, receiver_id, message) VALUES ('$user_id', '$receiver_id', '$message')";
    
    if (mysqli_query($conn, $query)) {
        $message_id = mysqli_insert_id($conn);
        
        // Update or create conversation
        $conv_query = "INSERT INTO conversations (user1_id, user2_id, last_message_id) 
                       VALUES (LEAST('$user_id', '$receiver_id'), GREATEST('$user_id', '$receiver_id'), '$message_id')
                       ON DUPLICATE KEY UPDATE last_message_id = '$message_id', updated_at = CURRENT_TIMESTAMP";
        mysqli_query($conn, $conv_query);
        
        echo json_encode(['success' => true, 'message_id' => $message_id]);
    } else {
        echo json_encode(['error' => 'Database error: ' . mysqli_error($conn)]);
    }
} else {
    echo json_encode(['error' => 'Invalid data']);
}
?>
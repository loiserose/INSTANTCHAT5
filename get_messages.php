<?php
session_start();
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$selected_user_id = isset($_GET['user']) ? intval($_GET['user']) : 0;
$last_id = isset($_GET['last_id']) ? intval($_GET['last_id']) : 0;

if ($selected_user_id == 0) {
    echo json_encode(['messages' => []]);
    exit();
}

// Get new messages
$query = "SELECT m.*, u.username, u.avatar, u.full_name 
          FROM messages m 
          JOIN users u ON m.sender_id = u.id 
          WHERE ((sender_id = '$user_id' AND receiver_id = '$selected_user_id')
             OR (sender_id = '$selected_user_id' AND receiver_id = '$user_id'))
             AND m.id > '$last_id'
          ORDER BY m.created_at ASC";

$result = mysqli_query($conn, $query);
$messages = [];

while ($row = mysqli_fetch_assoc($result)) {
    $messages[] = [
        'id' => $row['id'],
        'sender_id' => $row['sender_id'],
        'message' => $row['message'],
        'username' => $row['username'],
        'full_name' => $row['full_name'],
        'avatar' => $row['avatar'],
        'created_at' => $row['created_at'],
        'is_read' => $row['is_read']
    ];
}

// Mark messages as read
if (!empty($messages)) {
    mysqli_query($conn, "UPDATE messages SET is_read = TRUE 
                         WHERE sender_id = '$selected_user_id' AND receiver_id = '$user_id' AND is_read = FALSE");
}

echo json_encode(['messages' => $messages]);
?>
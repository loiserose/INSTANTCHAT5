<?php
session_start();
include 'config.php';

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    // Update user status to offline
    mysqli_query($conn, "UPDATE users SET status = 'offline' WHERE id = '$user_id'");
}

// Destroy session
session_destroy();

// Redirect to login
header('Location: login.php');
exit();
?>
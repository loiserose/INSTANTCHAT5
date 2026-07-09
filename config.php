<?php
// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'chat_app_db';

// Create connection
$conn = mysqli_connect($host, $username, $password);

// Check connection
if (!$conn) {
    die(json_encode(['error' => 'Connection failed: ' . mysqli_connect_error()]));
}

// Create database if it doesn't exist
mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS $database");

// Select database
mysqli_select_db($conn, $database);

// Create tables if they don't exist
$tables = "
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE,
    full_name VARCHAR(100),
    avatar VARCHAR(255),
    status ENUM('online', 'offline', 'away') DEFAULT 'offline',
    last_active TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT,
    receiver_id INT,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS message_attachments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    message_id INT,
    file_name VARCHAR(255),
    file_path VARCHAR(255),
    file_type VARCHAR(50),
    file_size INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS conversations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user1_id INT,
    user2_id INT,
    last_message_id INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_conversation (user1_id, user2_id),
    FOREIGN KEY (user1_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (user2_id) REFERENCES users(id) ON DELETE CASCADE
);
";

if (mysqli_multi_query($conn, $tables)) {
    do {
        // Consume results
    } while (mysqli_next_result($conn));
}

// Check if sample data exists
$check = mysqli_query($conn, "SELECT COUNT(*) as count FROM users");
if ($check) {
    $row = mysqli_fetch_assoc($check);
    if ($row['count'] == 0) {
        $sample_data = "
        INSERT INTO users (username, password, email, full_name, avatar, status) VALUES
        ('alice', MD5('alice123'), 'alice@chat.com', 'Alice Johnson', 'https://api.dicebear.com/7.x/avataaars/svg?seed=Alice', 'online'),
        ('bob', MD5('bob123'), 'bob@chat.com', 'Bob Smith', 'https://api.dicebear.com/7.x/avataaars/svg?seed=Bob', 'online'),
        ('charlie', MD5('charlie123'), 'charlie@chat.com', 'Charlie Brown', 'https://api.dicebear.com/7.x/avataaars/svg?seed=Charlie', 'offline'),
        ('diana', MD5('diana123'), 'diana@chat.com', 'Diana Prince', 'https://api.dicebear.com/7.x/avataaars/svg?seed=Diana', 'online'),
        ('emma', MD5('emma123'), 'emma@chat.com', 'Emma Wilson', 'https://api.dicebear.com/7.x/avataaars/svg?seed=Emma', 'away'),
        ('frank', MD5('frank123'), 'frank@chat.com', 'Frank Miller', 'https://api.dicebear.com/7.x/avataaars/svg?seed=Frank', 'online');
        
        INSERT INTO messages (sender_id, receiver_id, message, is_read) VALUES
        (1, 2, 'Hey Bob! How are you doing?', TRUE),
        (2, 1, 'Hi Alice! I\'m great, thanks for asking!', TRUE),
        (1, 3, 'Hello Charlie, are you free for a chat?', FALSE),
        (4, 1, 'Alice, are we still meeting tomorrow?', TRUE),
        (1, 4, 'Yes Diana, looking forward to it!', TRUE);
        ";
        mysqli_multi_query($conn, $sample_data);
    }
}

// Set timezone
date_default_timezone_set('Africa/Nairobi');

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
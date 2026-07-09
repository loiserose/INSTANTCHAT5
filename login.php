<?php
session_start();
include 'config.php';

// If already logged in, redirect to chat
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5($_POST['password']);
    
    $query = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        
        // Set all session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = isset($user['full_name']) && !empty($user['full_name']) ? $user['full_name'] : $user['username'];
        $_SESSION['avatar'] = isset($user['avatar']) && !empty($user['avatar']) ? $user['avatar'] : "https://api.dicebear.com/7.x/avataaars/svg?seed=" . urlencode($user['username']);
        
        // Update user status to online
        mysqli_query($conn, "UPDATE users SET status = 'online', last_active = NOW() WHERE id = '{$user['id']}'");
        
        header('Location: index.php');
        exit();
    } else {
        $error = 'Invalid username or password!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Real-time Chat</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1>💬 ChatApp</h1>
                <p>Real-time messaging made simple</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required placeholder="Enter your username">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Enter your password">
                </div>
                <button type="submit" class="btn-primary">Login</button>
            </form>
            
            <div class="login-footer">
                <p>Demo Accounts:</p>
                <div class="demo-accounts">
                    <span>alice / alice123</span>
                    <span>bob / bob123</span>
                    <span>diana / diana123</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
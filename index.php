<?php
session_start();
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$full_name = $_SESSION['full_name'];
$avatar = $_SESSION['avatar'] ?? "https://api.dicebear.com/7.x/avataaars/svg?seed=$username";

// Update user status to online
mysqli_query($conn, "UPDATE users SET status = 'online', last_active = NOW() WHERE id = '$user_id'");

// Get selected user for chat
$selected_user_id = isset($_GET['user']) ? intval($_GET['user']) : 0;
$selected_user = null;

if ($selected_user_id > 0) {
    $query = "SELECT * FROM users WHERE id = '$selected_user_id'";
    $result = mysqli_query($conn, $query);
    $selected_user = mysqli_fetch_assoc($result);
    
    // Mark messages as read
    mysqli_query($conn, "UPDATE messages SET is_read = TRUE 
                         WHERE sender_id = '$selected_user_id' AND receiver_id = '$user_id'");
}

// Get all users (except current)
$users_query = "SELECT * FROM users WHERE id != '$user_id' ORDER BY status DESC, username ASC";
$users_result = mysqli_query($conn, $users_query);

// Get unread counts
$unread_query = "SELECT sender_id, COUNT(*) as count FROM messages 
                 WHERE receiver_id = '$user_id' AND is_read = FALSE 
                 GROUP BY sender_id";
$unread_result = mysqli_query($conn, $unread_query);
$unread_counts = [];
while ($row = mysqli_fetch_assoc($unread_result)) {
    $unread_counts[$row['sender_id']] = $row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ChatApp - Real-time Chat</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="chat-app">
        <!-- Sidebar -->
        <div class="sidebar">
            <!-- User Profile -->
            <div class="user-profile">
                <img src="<?php echo $avatar; ?>" alt="<?php echo $username; ?>" class="profile-avatar">
                <div class="profile-info">
                    <h3><?php echo htmlspecialchars($full_name); ?></h3>
                    <span class="username">@<?php echo htmlspecialchars($username); ?></span>
                </div>
                <div class="profile-actions">
                    <button class="icon-btn" id="settingsBtn" title="Settings">
                        <i class="fas fa-cog"></i>
                    </button>
                    <a href="logout.php" class="icon-btn" title="Logout">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>

            <!-- Search -->
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" id="searchUser" placeholder="Search conversations...">
            </div>

            <!-- User List -->
            <div class="user-list" id="userList">
                <?php 
                $has_users = false;
                while ($user = mysqli_fetch_assoc($users_result)): 
                    $has_users = true;
                    $is_online = $user['status'] === 'online';
                    $unread = isset($unread_counts[$user['id']]) ? $unread_counts[$user['id']] : 0;
                    $is_active = ($selected_user_id == $user['id']);
                ?>
                    <div class="user-item <?php echo $is_active ? 'active' : ''; ?>" 
                         data-user-id="<?php echo $user['id']; ?>"
                         onclick="selectUser(<?php echo $user['id']; ?>)">
                        <div class="user-avatar">
                            <img src="<?php echo $user['avatar'] ?: 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . $user['username']; ?>" 
                                 alt="<?php echo $user['username']; ?>">
                            <span class="status-dot <?php echo $user['status']; ?>"></span>
                        </div>
                        <div class="user-info">
                            <div class="user-name">
                                <?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?>
                                <?php if ($unread > 0): ?>
                                    <span class="unread-badge"><?php echo $unread; ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="user-status">
                                <?php echo $is_online ? 'Online' : ucfirst($user['status']); ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
                
                <?php if (!$has_users): ?>
                    <div class="no-users">
                        <p>No other users found</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Chat Area -->
        <div class="chat-area">
            <?php if ($selected_user): ?>
                <!-- Chat Header -->
                <div class="chat-header">
                    <div class="chat-user-info">
                        <img src="<?php echo $selected_user['avatar'] ?: 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . $selected_user['username']; ?>" 
                             alt="<?php echo $selected_user['username']; ?>">
                        <div>
                            <h4><?php echo htmlspecialchars($selected_user['full_name'] ?: $selected_user['username']); ?></h4>
                            <span class="user-status-text <?php echo $selected_user['status']; ?>">
                                <?php echo $selected_user['status'] === 'online' ? '● Online' : ucfirst($selected_user['status']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="chat-actions">
                        <button class="icon-btn" title="Voice call"><i class="fas fa-phone"></i></button>
                        <button class="icon-btn" title="Video call"><i class="fas fa-video"></i></button>
                    </div>
                </div>

                <!-- Messages -->
                <div class="messages-container" id="messagesContainer">
                    <?php
                    $messages_query = "SELECT m.*, u.username, u.avatar, u.full_name 
                                       FROM messages m 
                                       JOIN users u ON m.sender_id = u.id 
                                       WHERE (sender_id = '$user_id' AND receiver_id = '$selected_user_id')
                                          OR (sender_id = '$selected_user_id' AND receiver_id = '$user_id')
                                       ORDER BY m.created_at ASC";
                    $messages_result = mysqli_query($conn, $messages_query);
                    
                    $last_date = '';
                    while ($message = mysqli_fetch_assoc($messages_result)):
                        $is_own = $message['sender_id'] == $user_id;
                        $message_date = date('Y-m-d', strtotime($message['created_at']));
                        $display_date = date('l, F j', strtotime($message['created_at']));
                        
                        // Show date separator
                        if ($last_date != $message_date) {
                            $last_date = $message_date;
                            ?>
                            <div class="date-separator">
                                <span><?php echo $display_date; ?></span>
                            </div>
                            <?php
                        }
                        ?>
                        <div class="message <?php echo $is_own ? 'sent' : 'received'; ?>">
                            <?php if (!$is_own): ?>
                                <img src="<?php echo $message['avatar'] ?: 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . $message['username']; ?>" 
                                     alt="<?php echo $message['username']; ?>" class="message-avatar">
                            <?php endif; ?>
                            <div class="message-content">
                                <div class="message-text"><?php echo nl2br(htmlspecialchars($message['message'])); ?></div>
                                <div class="message-time">
                                    <?php echo date('H:i', strtotime($message['created_at'])); ?>
                                    <?php if ($is_own && $message['is_read']): ?>
                                        <span class="read-status"><i class="fas fa-check-double"></i></span>
                                    <?php elseif ($is_own): ?>
                                        <span class="read-status"><i class="fas fa-check"></i></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <!-- Message Input -->
                <div class="message-input-container">
                    <div class="message-input-wrapper">
                        <button class="icon-btn" id="emojiBtn" title="Emoji">
                            <i class="fas fa-smile"></i>
                        </button>
                        <button class="icon-btn" id="attachBtn" title="Attach file">
                            <i class="fas fa-paperclip"></i>
                        </button>
                        <form id="messageForm" method="POST" style="flex: 1; display: flex; gap: 10px;">
                            <input type="hidden" name="receiver_id" value="<?php echo $selected_user_id; ?>">
                            <input type="text" name="message" id="messageInput" 
                                   placeholder="Type a message..." required autocomplete="off">
                            <button type="submit" id="sendBtn">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </form>
                        <input type="file" id="fileInput" style="display: none;" multiple>
                    </div>
                </div>

            <?php else: ?>
                <!-- No chat selected -->
                <div class="no-chat-selected">
                    <div class="no-chat-content">
                        <i class="fas fa-comments"></i>
                        <h2>Welcome to ChatApp!</h2>
                        <p>Select a user from the sidebar to start chatting</p>
                        <div class="quick-tips">
                            <span><i class="fas fa-circle"></i> Real-time messaging</span>
                            <span><i class="fas fa-circle"></i> Online status indicators</span>
                            <span><i class="fas fa-circle"></i> Read receipts</span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // JavaScript for real-time functionality
        const currentUserId = <?php echo $user_id; ?>;
        const selectedUserId = <?php echo $selected_user_id; ?>;
        let lastMessageId = 0;

        // Select user function
        function selectUser(userId) {
            window.location.href = `?user=${userId}`;
        }

        // Load new messages
        function loadMessages() {
            if (!selectedUserId) return;
            
            fetch(`get_messages.php?user=${selectedUserId}&last_id=${lastMessageId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.messages && data.messages.length > 0) {
                        const container = document.getElementById('messagesContainer');
                        data.messages.forEach(message => {
                            appendMessage(message);
                            lastMessageId = Math.max(lastMessageId, message.id);
                        });
                        scrollToBottom();
                    }
                })
                .catch(error => console.error('Error loading messages:', error));
        }

        // Append message to chat
        function appendMessage(message) {
            const container = document.getElementById('messagesContainer');
            const isOwn = message.sender_id == currentUserId;
            
            // Check if we need a date separator
            const messageDate = new Date(message.created_at);
            const dateStr = messageDate.toLocaleDateString('en-US', { 
                weekday: 'long', 
                month: 'long', 
                day: 'numeric' 
            });
            
            const lastMessage = container.lastElementChild;
            let lastDate = '';
            if (lastMessage && lastMessage.classList.contains('date-separator')) {
                lastDate = lastMessage.textContent.trim();
            }
            
            if (lastDate !== dateStr) {
                const separator = document.createElement('div');
                separator.className = 'date-separator';
                separator.innerHTML = `<span>${dateStr}</span>`;
                container.appendChild(separator);
            }
            
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${isOwn ? 'sent' : 'received'}`;
            messageDiv.dataset.messageId = message.id;
            
            const avatar = message.avatar || `https://api.dicebear.com/7.x/avataaars/svg?seed=${message.username}`;
            const time = new Date(message.created_at).toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit' 
            });
            
            messageDiv.innerHTML = `
                ${!isOwn ? `<img src="${avatar}" alt="${message.username}" class="message-avatar">` : ''}
                <div class="message-content">
                    <div class="message-text">${message.message.replace(/\n/g, '<br>')}</div>
                    <div class="message-time">
                        ${time}
                        ${isOwn ? `<span class="read-status"><i class="fas fa-check"></i></span>` : ''}
                    </div>
                </div>
            `;
            
            container.appendChild(messageDiv);
        }

        // Scroll to bottom
        function scrollToBottom() {
            const container = document.getElementById('messagesContainer');
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        }

        // Send message via AJAX
        document.addEventListener('DOMContentLoaded', function() {
            const messageForm = document.getElementById('messageForm');
            if (messageForm) {
                messageForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(this);
                    const messageInput = document.getElementById('messageInput');
                    
                    if (!messageInput.value.trim()) return;
                    
                    fetch('send_message_ajax.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            messageInput.value = '';
                            loadMessages();
                        }
                    })
                    .catch(error => console.error('Error sending message:', error));
                });
            }

            // Load messages and set up auto-refresh
            if (selectedUserId) {
                loadMessages();
                setInterval(loadMessages, 2000);
            }

            // Search functionality
            const searchInput = document.getElementById('searchUser');
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    const userItems = document.querySelectorAll('.user-item');
                    userItems.forEach(item => {
                        const name = item.querySelector('.user-name')?.textContent?.toLowerCase() || '';
                        if (name.includes(searchTerm)) {
                            item.style.display = 'flex';
                        } else {
                            item.style.display = 'none';
                        }
                    });
                });
            }

            // Enter key to send
            const messageInput = document.getElementById('messageInput');
            if (messageInput) {
                messageInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        document.getElementById('sendBtn')?.click();
                    }
                });
            }
        });

        // Handle file attachments
        document.getElementById('attachBtn')?.addEventListener('click', function() {
            document.getElementById('fileInput')?.click();
        });

        document.getElementById('fileInput')?.addEventListener('change', function(e) {
            const files = this.files;
            if (files.length > 0) {
                // Handle file upload
                console.log('Files selected:', files);
                // You can implement file upload here
            }
        });

        // Handle emoji button
        document.getElementById('emojiBtn')?.addEventListener('click', function() {
            // You can implement emoji picker here
            const messageInput = document.getElementById('messageInput');
            if (messageInput) {
                messageInput.value += '😊 ';
                messageInput.focus();
            }
        });
    </script>
</body>
</html>
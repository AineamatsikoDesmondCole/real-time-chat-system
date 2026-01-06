<?php
require_once 'config.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Load previous messages and ALL users from database
require_once 'db_connect.php';
$db = new Database();
$conn = $db->getConnection();

try {
    // Get ALL users from database
    $stmt = $conn->prepare("
        SELECT id, username, created_at 
        FROM users 
        ORDER BY username ASC
    ");
    $stmt->execute();
    $allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $allUsers = [];
}

try {
    // Get messages
    $stmt = $conn->prepare("
        SELECT m.*, u.username 
        FROM messages m 
        JOIN users u ON m.user_id = u.id 
        ORDER BY m.created_at DESC 
        LIMIT 50
    ");
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $messages = array_reverse($messages); // Show oldest first
} catch (Exception $e) {
    $messages = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #f0f2f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .chat-container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            height: 95vh;
            margin-top: 10px;
        }
        .chat-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 25px;
            border-radius: 10px 10px 0 0;
        }
        .messages-container {
            height: calc(95vh - 180px);
            overflow-y: auto;
            padding: 20px;
            background: #f8f9fa;
        }
        .message {
            margin-bottom: 15px;
            padding: 12px 18px;
            border-radius: 18px;
            max-width: 70%;
            word-wrap: break-word;
            position: relative;
        }
        .message-sent {
            background: linear-gradient(135deg, #0084ff, #0099ff);
            color: white;
            margin-left: auto;
            border-bottom-right-radius: 4px;
        }
        .message-received {
            background: white;
            color: #333;
            margin-right: auto;
            border-bottom-left-radius: 4px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }
        .message-username {
            font-weight: bold;
            font-size: 0.9em;
            margin-bottom: 5px;
        }
        .message-time {
            font-size: 0.75em;
            opacity: 0.8;
            text-align: right;
            margin-top: 5px;
        }
        
        /* Online Users Sidebar Styles */
        .online-users {
            background: #f8f9fa;
            border-right: 1px solid #e9ecef;
            padding: 20px;
            height: 100%;
        }
        .user-item {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 8px;
            background: white;
            border: 1px solid #f1f1f1;
            transition: all 0.2s;
            cursor: pointer;
        }
        .user-item:hover {
            background: #f0f7ff;
            border-color: #cce5ff;
            transform: translateX(2px);
        }
        .user-avatar {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5em;
        }
        .user-status {
            font-size: 0.85em;
        }
        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }
        .status-dot.online {
            background: #28a745;
            box-shadow: 0 0 0 2px rgba(40, 167, 69, 0.2);
            animation: pulse 2s infinite;
        }
        .status-dot.offline {
            background: #6c757d;
            box-shadow: 0 0 0 2px rgba(108, 117, 125, 0.2);
        }
        .status-text.online {
            color: #28a745;
            font-weight: 500;
        }
        .status-text.offline {
            color: #6c757d;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        #userSearch {
            border-radius: 20px;
            padding: 8px 15px;
            font-size: 0.9em;
            border: 1px solid #dee2e6;
        }
        #userSearch:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
        .input-container {
            padding: 20px;
            border-top: 1px solid #e9ecef;
            background: white;
            border-radius: 0 0 10px 10px;
        }
        .welcome-screen {
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 40px;
        }
        .welcome-icon {
            font-size: 80px;
            color: #6c757d;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <!-- Main Chat Container -->
    <div class="chat-container">
        <!-- Header -->
        <div class="chat-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <i class="fas fa-comments fa-lg me-3"></i>
                <h4 class="mb-0"><?php echo SITE_NAME; ?></h4>
            </div>
            <div class="d-flex align-items-center">
                <span class="me-3">
                    <i class="fas fa-user-circle me-1"></i>
                    <strong><?php echo htmlspecialchars($username); ?></strong>
                </span>
                <a href="logout.php" class="btn btn-light btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
        
        <div class="row g-0" style="height: calc(95vh - 70px);">
            <!-- Online Users Sidebar -->
            <div class="col-md-3 online-users">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="mb-0">
                        <i class="fas fa-users me-2"></i>All Users
                    </h5>
                    <div>
                        <span class="badge bg-primary" id="totalUsersCount"><?php echo count($allUsers); ?></span>
                        <span class="badge bg-success ms-1" id="onlineCount">0 online</span>
                    </div>
                </div>
                
                <div class="mb-3">
                    <input type="text" 
                           class="form-control form-control-sm" 
                           id="userSearch" 
                           placeholder="Search users...">
                </div>
                
                <div id="onlineUsersList" style="max-height: calc(95vh - 200px); overflow-y: auto;">
                    <?php foreach ($allUsers as $user): ?>
                        <div class="user-item" 
                             data-user-id="<?php echo $user['id']; ?>"
                             data-username="<?php echo htmlspecialchars($user['username']); ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar me-2">
                                        <i class="fas fa-user-circle text-muted"></i>
                                    </div>
                                    <div>
                                        <strong class="user-name"><?php echo htmlspecialchars($user['username']); ?></strong>
                                        <?php if ($user['id'] == $user_id): ?>
                                            <span class="badge bg-info ms-2">You</span>
                                        <?php endif; ?>
                                        <div class="user-status text-muted small" id="status-<?php echo $user['id']; ?>">
                                            <span class="status-text">(Offline)</span>
                                            <span class="last-seen ms-2">
                                                Joined: <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="user-status-indicator">
                                    <span class="status-dot offline" id="dot-<?php echo $user['id']; ?>"></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (empty($allUsers)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-user-slash fa-2x mb-3"></i>
                        <p>No users in the system yet</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Main Chat Area -->
            <div class="col-md-9 d-flex flex-column">
                <!-- Messages Container -->
                <div class="messages-container" id="messagesContainer">
                    <?php if (empty($messages)): ?>
                        <div class="welcome-screen">
                            <div class="welcome-icon">
                                <i class="fas fa-comment-slash"></i>
                            </div>
                            <h3 class="text-muted mb-3">Welcome to the Chat!</h3>
                            <p class="text-muted">No messages yet. Start the conversation!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="message <?php echo $msg['user_id'] == $user_id ? 'message-sent' : 'message-received'; ?>">
                                <div class="message-username">
                                    <?php echo htmlspecialchars($msg['username']); ?>
                                    <?php if ($msg['user_id'] == $user_id): ?>
                                        <span class="badge bg-light text-dark ms-2">You</span>
                                    <?php endif; ?>
                                </div>
                                <div class="message-text">
                                    <?php echo htmlspecialchars($msg['message']); ?>
                                </div>
                                <div class="message-time">
                                    <?php echo date('h:i A', strtotime($msg['created_at'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Message Input -->
                <div class="input-container">
                    <div class="input-group">
                        <input type="text" 
                               id="messageInput" 
                               class="form-control" 
                               placeholder="Type your message here..."
                               aria-label="Message input"
                               autocomplete="off">
                        <button class="btn btn-primary" type="button" id="sendButton">
                            <i class="fas fa-paper-plane"></i> Send
                        </button>
                    </div>
                    <small class="text-muted mt-2 d-block">
                        Press <kbd>Enter</kbd> to send, <kbd>Shift+Enter</kbd> for new line
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://cdn.socket.io/4.5.0/socket.io.min.js"></script>
    
    <script>
        // User data from PHP
        const currentUser = {
            id: <?php echo json_encode($user_id); ?>,
            username: <?php echo json_encode($username); ?>
        };
        
        // All users from PHP
        const allUsers = <?php echo json_encode($allUsers); ?>;
        
        // Socket.IO connection
        const socket = io('<?php echo SOCKET_URL; ?>', {
            reconnection: true,
            reconnectionAttempts: 5,
            reconnectionDelay: 1000
        });
        
        // Track online users
        let onlineUsers = [];
        
        // DOM Elements
        const messageInput = document.getElementById('messageInput');
        const sendButton = document.getElementById('sendButton');
        const messagesContainer = document.getElementById('messagesContainer');
        const onlineUsersList = document.getElementById('onlineUsersList');
        const onlineCount = document.getElementById('onlineCount');
        const totalUsersCount = document.getElementById('totalUsersCount');
        const userSearch = document.getElementById('userSearch');
        
        // Join chat when connected
        socket.on('connect', function() {
            console.log('✅ Connected to chat server');
            socket.emit('join', currentUser);
            
            // Mark current user as online
            updateUserStatus(currentUser.id, true);
        });
        
        // Update online users list from server
        socket.on('update_users', function(connectedUsers) {
            onlineUsers = connectedUsers;
            
            // Reset all users to offline first
            allUsers.forEach(user => {
                const isOnline = connectedUsers.some(onlineUser => onlineUser.userId == user.id);
                updateUserStatus(user.id, isOnline);
            });
            
            // Update online count
            const onlineUserIds = connectedUsers.map(u => u.userId);
            const actualOnlineCount = allUsers.filter(user => onlineUserIds.includes(user.id)).length;
            onlineCount.textContent = actualOnlineCount + ' online';
            
            console.log('📊 Online users:', connectedUsers.map(u => u.username));
        });
        
        // Update individual user status
        function updateUserStatus(userId, isOnline) {
            const dotElement = document.getElementById(`dot-${userId}`);
            const statusElement = document.getElementById(`status-${userId}`);
            
            if (dotElement && statusElement) {
                const statusText = statusElement.querySelector('.status-text');
                const lastSeen = statusElement.querySelector('.last-seen');
                
                if (isOnline) {
                    // User is online
                    dotElement.className = 'status-dot online';
                    if (statusText) {
                        statusText.className = 'status-text online';
                        statusText.textContent = '(Online)';
                    }
                    if (lastSeen) {
                        lastSeen.textContent = 'Active now';
                        lastSeen.className = 'last-seen text-success';
                    }
                } else {
                    // User is offline
                    dotElement.className = 'status-dot offline';
                    if (statusText) {
                        statusText.className = 'status-text offline';
                        if (userId == currentUser.id) {
                            statusText.textContent = '(Online)'; // You're always "online" to yourself
                        } else {
                            statusText.textContent = '(Offline)';
                        }
                    }
                    if (lastSeen && userId != currentUser.id) {
                        lastSeen.textContent = 'Last seen recently';
                        lastSeen.className = 'last-seen text-muted';
                    }
                }
            }
        }
        
        // User search functionality
        userSearch.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const userItems = document.querySelectorAll('.user-item');
            
            userItems.forEach(item => {
                const userName = item.querySelector('.user-name').textContent.toLowerCase();
                if (userName.includes(searchTerm)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        });
        
        // Send message function
        function sendMessage() {
            const message = messageInput.value.trim();
            if (message) {
                const messageData = {
                    userId: currentUser.id,
                    username: currentUser.username,
                    message: message
                };
                
                socket.emit('send_message', messageData);
                messageInput.value = '';
                messageInput.focus();
            }
        }
        
        // Event listeners for sending messages
        sendButton.addEventListener('click', sendMessage);
        messageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
        
        // Receive new message
        socket.on('receive_message', function(data) {
            addMessageToUI(data, data.userId == currentUser.id);
            scrollToBottom();
        });
        
        // Add message to UI
        function addMessageToUI(data, isSent) {
            const welcomeScreen = messagesContainer.querySelector('.welcome-screen');
            if (welcomeScreen) welcomeScreen.remove();
            
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${isSent ? 'message-sent' : 'message-received'}`;
            
            const time = new Date().toLocaleTimeString([], { 
                hour: '2-digit', 
                minute: '2-digit' 
            });
            
            messageDiv.innerHTML = `
                <div class="message-username">
                    ${escapeHtml(data.username)}
                    ${isSent ? '<span class="badge bg-light text-dark ms-2">You</span>' : ''}
                </div>
                <div class="message-text">${escapeHtml(data.message)}</div>
                <div class="message-time">${time}</div>
            `;
            
            messagesContainer.appendChild(messageDiv);
        }
        
        // Helper functions
        function scrollToBottom() {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Initial setup
        totalUsersCount.textContent = allUsers.length;
        updateUserStatus(currentUser.id, true); // Mark yourself as online
        
        // Initial scroll
        scrollToBottom();
        
        // Connection status handlers
        socket.on('disconnect', () => {
            console.log('⚠️ Disconnected from chat server');
            updateUserStatus(currentUser.id, false);
        });
        
        socket.on('connect_error', (error) => {
            console.error('❌ Connection error:', error);
        });
        
        // User status change notification
        socket.on('user_status', function(data) {
            console.log(`👤 ${data.username} is now ${data.status}`);
            updateUserStatus(data.userId, data.status === 'online');
        });
    </script>
</body>
</html>
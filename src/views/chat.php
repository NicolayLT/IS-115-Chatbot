<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - AI Chatbot</title>
    <link rel="stylesheet" href="assets/css/stylesheet.css">
</head>
<body>
    <div class="chat-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <h3>Chat Sessions</h3>
            
            <form method="POST" style="margin-bottom: 15px;">
                <button type="submit" name="new_session" class="new-chat-btn">+ New Chat</button>
            </form>
            
            <ul class="session-list">
                <?php foreach ($userSessions as $session): ?>
                    <li class="session-item <?= (isset($_SESSION['current_session_id']) && $_SESSION['current_session_id'] == $session['id']) ? 'active' : '' ?>">
                        <a href="?page=chat&load_session=<?= $session['id'] ?>" style="color: inherit; text-decoration: none; display: block;">
                            <?= htmlspecialchars($session['title']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            
            <a href="?logout" class="logout-link">Logout</a>
        </div>

        <!-- Main Chat Area -->
        <div class="main-content">
            <div class="chat-header">
                <h2>AI Chatbot</h2>
                <p>Welcome, <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?>!</p>
            </div>
            
            <div class="chat-messages">
                <?php 
                $chatHistory = $chatController->getChatHistory();
                if (empty($chatHistory)): 
                ?>
                    <div class="empty-state">
                        <h3>No messages yet</h3>
                        <p>Start a conversation by typing a message below</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($chatHistory as $msg): ?>
                        <div class="message <?= htmlspecialchars($msg['role']) ?>">
                            <strong><?= $msg['role'] === 'user' ? 'You' : 'AI' ?>:</strong>
                            <?= nl2br(htmlspecialchars($msg['message'])) ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="chat-input-form">
                <form method="POST">
                    <textarea 
                        name="message" 
                        class="chat-input" 
                        placeholder="Type your message here..." 
                        rows="3"
                        required
                    ></textarea>
                    
                    <div class="button-group">
                        <button type="submit">Send Message</button>
                        <button type="submit" name="clear" class="clear-btn" 
                                onclick="return confirm('Clear current chat?')">
                            Clear Chat
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
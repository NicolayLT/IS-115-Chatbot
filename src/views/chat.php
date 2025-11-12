
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Music bot</title>
    <link rel="stylesheet" href="../../public/assets/css/stylesheet.slim.css">
</head>

<body>
    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <!-- Sidebar Header -->
            <div class="sidebar-header">
                <h2>Chats</h2>
            </div>
            
            <!-- New Chat Button -->
            <div style="padding: 0 var(--space-8);">
                <form method="POST">
                    <button type="submit" name="new_session" class="new-chat-btn">+ New Chat</button>
                </form>
            </div>

            <!-- Chat Sessions List -->
            <div class="chat-list">
                <?php if (!empty($sessions)): ?>
                    <?php foreach ($sessions as $session): ?>
                        <div class="chat-item <?php echo ($session['id'] == $currentSessionId) ? 'active' : ''; ?>">
                            <a href="?session_id=<?php echo $session['id']; ?>">
                                <?php echo htmlspecialchars($session['title']); ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-chats">No previous chats</p>
                <?php endif; ?>
            </div>

            <!-- User Profile (at bottom of sidebar) -->
            <div class="user-profile">
                <div class="user-icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </div>
                <div class="user-info">
                    <span class="username"><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></span>
                    <a href="logout.php" class="logout-link">Logout</a>
                </div>
            </div>
        </aside>

        <!-- Main Chat Area -->
        <main class="chat-area">
            <!-- Header -->
            <header class="chat-header">
                <h1>Music bot</h1>
                <div class="theme-toggle">
                    <button id="toggle-theme">Switch to Dark Mode</button>
                </div>
            </header>

            <!-- Messages Container -->
            <div class="messages-container">
                <?php if (!empty($messages)): ?>
                    <?php foreach ($messages as $msg): ?>
                        <div class="message <?php echo $msg['role']; ?>">
                            <div class="message-content">
                                <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                            </div>
                            <div class="message-time">
                                <?php echo date('H:i', strtotime($msg['created_at'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Start a conversation!</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Input Area -->
            <div class="input-area">
                <form method="POST">
                    <div class="input-container">
                        <textarea 
                            name="message" 
                            placeholder="Ask anything..." 
                            required
                            rows="1"
                        ></textarea>
                        <div class="button-group">
                            <button type="submit" name="clear" class="clear-btn" 
                                    onclick="return confirm('Clear current chat?')">
                                Clear
                            </button>
                            <button type="submit" class="send-btn">Send</button>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="../../public/assets/js/main.js"></script>
</body>
</html>
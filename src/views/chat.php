<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Music bot</title>
    <link rel="stylesheet" href="assets/css/stylesheet.slim.css">
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Chats</h2>
            </div>
            
            <div style="padding: 0 var(--space-8);">
                <form method="POST">
                    <button type="submit" name="new_session" class="new-chat-btn">+ New Chat</button>
                </form>
            </div>
            
            <nav class="chat-list">
                <?php foreach ($userSessions as $session): ?>
                    <a href="?page=chat&load_session=<?= $session['id'] ?>" 
                       class="chat-item <?= (isset($_SESSION['current_session_id']) && $_SESSION['current_session_id'] == $session['id']) ? 'active' : '' ?>">
                        <?= htmlspecialchars($session['title']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            
            <div class="sidebar-footer">
                <div class="user-info">
                    <p class="username"><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></p>
                    <a href="?logout" class="logout-link">Logout</a>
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
                <div class="user-icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </div>
            </header>

            <!-- Messages -->
            <div class="messages">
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
                        <div class="message-group <?= $msg['role'] === 'user' ? 'user-message' : 'ai-message' ?>">
                            <div class="message-label"><?= $msg['role'] === 'user' ? 'You' : 'AI' ?></div>
                            <div class="message-bubble">
                                <?= nl2br(htmlspecialchars($msg['message'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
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

    <script src="assets/js/main.js"></script>
    <script>
        (function(){
            const toggleButton = document.getElementById('toggle-theme');
            const body = document.body;
            // Initialize theme based on local storage
            const currentTheme = localStorage.getItem('theme') || 'light-mode';
            body.classList.remove('light-mode','dark-mode');
            body.classList.add(currentTheme);
            toggleButton.textContent = currentTheme === 'dark-mode' ? 'Switch to Light Mode' : 'Switch to Dark Mode';

            toggleButton.addEventListener('click', () => {
                const isDark = body.classList.contains('dark-mode');
                const next = isDark ? 'light-mode' : 'dark-mode';
                body.classList.remove('light-mode','dark-mode');
                body.classList.add(next);
                toggleButton.textContent = next === 'dark-mode' ? 'Switch to Light Mode' : 'Switch to Dark Mode';
                localStorage.setItem('theme', next);
            });
        })();
    </script>
</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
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
            <nav class="chat-list">
                <a href="#" class="chat-item active">Chat 1</a>
            </nav>
            <div class="sidebar-footer">
                <div class="user-info">
                    <p class="username"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                    <a href="?logout=1" class="logout-link">Logout</a>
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
            <div id="chatbox" class="messages">
                <?php if (empty($_SESSION['chat'])): ?>
                    <div class="empty-state">
                        <p>Start a conversation...</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($_SESSION['chat'] as $msg): ?>
                        <?php if ($msg['role'] === 'user'): ?>
                            <div class="message-group user-message">
                                <div class="message-label">You</div>
                                <div class="message-bubble">
                                    <?php echo nl2br(htmlspecialchars($msg['text'])); ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="message-group ai-message">
                                <div class="message-label">Ai</div>
                                <div class="message-bubble">
                                    <?php echo nl2br(htmlspecialchars($msg['text'])); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Input Area -->
            <div class="input-area">
                <form method="post" class="chat-form" id="chatForm">
                    <div class="input-container">
                        <input 
                            type="text" 
                            name="user" 
                            id="messageInput"
                            placeholder="Ask anything..." 
                            required 
                            autocomplete="off"
                        />
                        <button type="button" class="clear-btn" name="clear" value="1" onclick="if(confirm('Clear chat?')) this.form.submit();">x</button>
                        <button type="submit" class="send-btn" style="display:none;">Send</button>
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
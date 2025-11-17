
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Music bot</title>
    <link rel="stylesheet" href="assets/css/stylesheet.slim.css">
</head>

<body>
<?php require_once __DIR__ . '/../../config/responseFormat.php'; ?>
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
                        <div class="chat-item <?php echo ($session['id'] == $currentSessionId) ? 'active' : ''; ?>" 
                             onclick="<?php echo ($session['id'] != $currentSessionId) ? "window.location.href='?session_id={$session['id']}'" : ''; ?>">
                            <span class="chat-title" 
                                  data-session-id="<?php echo $session['id']; ?>" 
                                  <?php if ($session['id'] == $currentSessionId): ?>
                                  ondblclick="editTitle(this); event.stopPropagation();" 
                                  title="Double-click to edit"
                                  <?php endif; ?>>
                                <?php echo htmlspecialchars($session['title']); ?>
                            </span>
                            <form method="POST" style="display:inline;" onclick="event.stopPropagation();">
                                <button type="submit" name="delete_session" value="<?php echo $session['id']; ?>" class="delete-chat-btn" onclick="return confirm('Delete this chat?')" title="Delete chat">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" 
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trash2-icon lucide-trash-2">
                                        <path d="M10 11v6"/><path d="M14 11v6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M3 6h18"/>
                                        <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                    </svg>
                                </button>
                            </form>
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
                    <a href="index.php?logout=true" class="logout-link">Logout</a>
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
                                <?php 
                                    if ($msg['role'] === 'assistant') {
                                        echo formatAIMessage($msg['message']);
                                    } else {
                                        echo nl2br(htmlspecialchars($msg['message']));
                                    }
                                ?>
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
                <form method="POST" onsubmit="return true;">
                    <div class="input-container">
                        <textarea 
                            name="message" 
                            placeholder="Ask anything..." 
                            required
                            rows="1"
                            onkeydown="if(event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); this.form.submit(); }"
                        ></textarea>
                        <div class="button-group">
                            <button type="submit" class="send-btn">Send</button>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
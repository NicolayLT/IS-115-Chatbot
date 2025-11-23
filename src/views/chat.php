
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
            <div class="user-profile" onclick="openUserSettings()" style="cursor: pointer;">
                <div class="user-icon">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </div>
                <div class="user-info">
                    <span class="username"><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></span>
                    <a href="index.php?logout=true" class="logout-link" onclick="event.stopPropagation();">Logout</a>
                </div>
            </div>
        </aside>

        <!-- User Settings Modal -->
        <div id="userSettingsModal" class="modal">
            <div class="modal-content">
                <!-- Left Sidebar Navigation -->
                <div class="modal-sidebar">
                    <a href="#section-profile" class="modal-nav-item active" onclick="scrollToSection('profile')">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        Profile
                    </a>
                    <a href="#section-account" class="modal-nav-item" onclick="scrollToSection('account')">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="3"></circle>
                            <path d="M12 1v6m0 6v6m6-12-6 6m-6 0 6 6m6-6-6-6m-6 0 6 6"></path>
                        </svg>
                        Account
                    </a>
                    <a href="#section-preferences" class="modal-nav-item" onclick="scrollToSection('preferences')">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        Preferences
                    </a>
                </div>

                <!-- Main Content Area -->
                <div class="modal-main">
                    <div class="modal-header">
                        <h2>User Settings</h2>
                        <button class="modal-close" onclick="closeUserSettings()">&times;</button>
                    </div>
                    
                    <div class="modal-body">
                        <!-- Profile Section -->
                        <div id="section-profile">
                            <h3>Profile Information</h3>
                            <p><strong>Username:</strong> <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['email'] ?? 'No email found'); ?></p>
                        </div>

                        <!-- Account Section -->
                        <div id="section-account">
                            <h3>Account Settings</h3>
                            <div class="form-group">
                                <label>Username</label>
                                <input type="text" placeholder="Username">
                            </div>
                            <div class="form-group form-group-spaced">
                                <label>Change password</label>
                                <button class="btn change-password-btn" type="button">Change Password</button>
                            </div>
                        </div>

                        <!-- Preferences Section -->
                        <div id="section-preferences">
                            <h3>Preferences</h3>
                            <div class="form-group">
                                <label>Language</label>
                                <select class="modal-select">
                                    <option>English</option>
                                    <option>Norwegian</option>
                                </select>
                            </div>
                            <div class="form-group form-group-spaced">
                                <label>Theme</label>
                                <select class="modal-select">
                                    <option>Light</option>
                                    <option>Dark</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button class="btn btn-primary">Save Changes</button>
                        <button class="btn" onclick="closeUserSettings()">Cancel</button>
                    </div>
                </div>
            </div>
        </div>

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
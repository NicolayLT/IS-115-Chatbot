<?php
// Main chat interface view
require_once __DIR__ . '/../../config/lang.php'; loadLanguage();
require_once __DIR__ . '/../../src/controllers/AuthController.php';
$authController = new AuthController();
$authController->requireLogin(); 
?>
<!DOCTYPE html>
<html lang="<?php echo getHtmlLang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php _e('app_name'); ?></title>
    <link rel="stylesheet" href="assets/css/stylesheet.slim.css">
</head>

<body class="<?php echo ($_SESSION['theme_preference'] ?? 'light') === 'dark' ? 'dark-mode' : 'light-mode'; ?>"
    <?php if (isset($_SESSION['password_change_errors']) || isset($_SESSION['password_change_success'])): ?>
    data-open-password-modal="true"
    <?php endif; ?>>
<?php require_once __DIR__ . '/../../config/responseFormat.php'; ?>
    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <!-- Sidebar Header -->
            <div class="sidebar-header">
                <h2><?php _e('chats'); ?></h2>
            </div>
            
            <!-- New Chat Button -->
            <div style="padding: 0 var(--space-8);">
                <form method="POST">
                    <button type="submit" name="new_session" class="new-chat-btn"><?php _e('new_chat'); ?></button>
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
                                  title="<?php _e('double_click_edit'); ?>"
                                  <?php endif; ?>>
                                <?php echo htmlspecialchars($session['title']); ?>
                            </span>
                            <form method="POST" style="display:inline;" onclick="event.stopPropagation();">
                                <button type="submit" name="delete_session" value="<?php echo $session['id']; ?>" class="delete-chat-btn" onclick="return confirm('<?php _e('delete_chat_confirm'); ?>')" title="<?php _e('delete_chat_confirm'); ?>">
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
                    <p class="no-chats"><?php _e('no_previous_chats'); ?></p>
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
                    <a href="index.php?logout=true" class="logout-link" onclick="event.stopPropagation();"><?php _e('logout'); ?></a>
                </div>
            </div>
        </aside>

        <!-- User Settings Modal -->
        <div id="userSettingsModal" class="modal">
            <div class="modal-content">

                <!-- Main Content Area -->
                <div class="modal-main">
                    <div class="modal-header">
                        <h2><?php _e('user_settings'); ?></h2>
                        <button class="modal-close" onclick="closeUserSettings()">&times;</button>
                    </div>
                    
                    <div class="modal-body">
                        <!-- Profile Section -->
                        <div id="section-profile">
                            <h3><?php _e('profile_information'); ?></h3>
                            <p><strong><?php _e('username'); ?>:</strong> <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></p>
                            <p><strong><?php _e('email'); ?>:</strong> <?php echo htmlspecialchars($_SESSION['email'] ?? __('no_email_found')); ?></p>
                            <div class="form-group form-group-spaced">
                                <label><?php _e('change_password'); ?></label>
                                <button class="btn change-password-btn" type="button" onclick="togglePasswordChange()"><?php _e('change_password'); ?></button>
                            </div>
                            
                            <!-- Password Change Form-->
                            <div id="password-change-form" style="display: none;">
                                <?php if (isset($_SESSION['password_change_success'])): ?>
                                    <div style="background: rgba(34, 197, 94, 0.1); border: 1px solid rgba(34, 197, 94, 0.3); padding: var(--space-12); border-radius: var(--radius-base); margin-bottom: var(--space-16); color: #16a34a;">
                                        <?php 
                                            echo htmlspecialchars($_SESSION['password_change_success']); 
                                            unset($_SESSION['password_change_success']);
                                        ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (isset($_SESSION['password_change_errors']) && !empty($_SESSION['password_change_errors'])): ?>
                                    <div class="error-messages" style="margin-bottom: var(--space-16);">
                                        <?php 
                                            foreach ($_SESSION['password_change_errors'] as $error) {
                                                echo '<p style="margin: 4px 0;">' . htmlspecialchars($error) . '</p>';
                                            }
                                            unset($_SESSION['password_change_errors']);
                                        ?>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST">
                                    <div class="form-group form-group-spaced">
                                        <label for="current-password"><?php _e('current_password'); ?></label>
                                        <input type="password" id="current-password" name="current_password" class="modal-input" required>
                                    </div>
                                    <div class="form-group form-group-spaced">
                                        <label for="new-password"><?php _e('new_password'); ?></label>
                                        <input type="password" id="new-password" name="new_password" class="modal-input" required>
                                    </div>
                                    <div class="form-group form-group-spaced">
                                        <label for="confirm-password"><?php _e('confirm_password'); ?></label>
                                        <input type="password" id="confirm-password" name="confirm_password" class="modal-input" required>
                                    </div>
                                    <div class="form-group form-group-spaced">
                                        <button type="submit" name="change_password" class="btn btn-primary"><?php _e('update_password'); ?></button>
                                        <button type="button" class="btn" onclick="togglePasswordChange()"><?php _e('cancel'); ?></button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Preferences Section -->
                        <div id="section-preferences">
                            <h3><?php _e('preferences'); ?></h3>
                            <div class="form-group">
                                <label for="language_pref"><?php _e('language'); ?></label>
                                <select id="language_pref" class="modal-select">
                                    <option value="ENG" <?php echo ($_SESSION['language_preference'] ?? 'ENG') === 'ENG' ? 'selected' : ''; ?>><?php _e('english'); ?></option>
                                    <option value="NO" <?php echo ($_SESSION['language_preference'] ?? 'ENG') === 'NO' ? 'selected' : ''; ?>><?php _e('norwegian'); ?></option>
                                </select>
                            </div>
                            <div class="form-group form-group-spaced">
                                <label for="theme_pref"><?php _e('theme'); ?></label>
                                <select id="theme_pref" class="modal-select">
                                    <option value="light" <?php echo ($_SESSION['theme_preference'] ?? 'light') === 'light' ? 'selected' : ''; ?>><?php _e('light'); ?></option>
                                    <option value="dark" <?php echo ($_SESSION['theme_preference'] ?? 'light') === 'dark' ? 'selected' : ''; ?>><?php _e('dark'); ?></option>
                                </select>
                            </div>
                        </div>

                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <!-- Admin Section (only visible to admins) -->
                        <div id="section-admin">
                            <h3><?php _e('administration'); ?></h3>
                            <div class="form-group form-group-spaced">
                                <a href="index.php?page=admin" class="btn btn-admin"><?php _e('open_admin_panel'); ?></a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="modal-footer">
                        <button class="btn btn-primary" onclick="savePreferences()"><?php _e('save_changes'); ?></button>
                        <button class="btn" onclick="closeUserSettings()"><?php _e('cancel'); ?></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Chat Area -->
        <main class="chat-area">
            <!-- Access Error Message -->
            <?php if (isset($_SESSION['access_error'])): ?>
                <div class="access-error-banner">
                    <?php 
                        echo htmlspecialchars($_SESSION['access_error']); 
                        unset($_SESSION['access_error']);
                    ?>
                </div>
            <?php endif; ?>

            <!-- Header -->
            <header class="chat-header">
                <h1><?php _e('app_name'); ?></h1>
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
                        <p><?php _e('start_conversation'); ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Input Area -->
            <div class="input-area">
                <form method="POST" action="#" id="chat-form">
                    <div class="input-container">
                        <textarea 
                            name="message" 
                            placeholder="<?php _e('ask_anything'); ?>" 
                            required
                            rows="1"
                        ></textarea>
                        <div class="button-group">
                            <button type="submit" class="send-btn"><?php _e('send'); ?></button>
                        </div>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        // Translations for JavaScript
        window.i18n = {
            preferences_saved: '<?php echo addslashes(__('preferences_saved')); ?>',
            change_password: '<?php echo addslashes(__('change_password')); ?>',
            hide_password: '<?php echo addslashes(__('hide_password')); ?>',
            double_click_edit: '<?php echo addslashes(__('double_click_edit')); ?>'
        };
    </script>
    <script src="assets/js/main.js"></script>
</body>
</html>
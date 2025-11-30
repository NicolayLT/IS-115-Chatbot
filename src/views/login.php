<!-- Login page view -->
<?php require_once __DIR__ . '/../../config/lang.php'; loadLanguage(); ?>
<!DOCTYPE html>
<html lang="<?php echo getHtmlLang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php _e('login'); ?> - <?php _e('app_name'); ?></title>
    <link rel="stylesheet" href="assets/css/stylesheet.slim.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-box">
            <h1><?php _e('app_name'); ?></h1>
            <h2><?php _e('login_title'); ?></h2>

            <?php if (!empty($errors)): ?>
                <div class="error-messages">
                    <?php foreach ($errors as $error): ?>
                        <p class="error"><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="" class="auth-form">
                <div class="form-group">
                    <label for="username"><?php _e('username_or_email'); ?></label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="<?php _e('username_or_email_placeholder'); ?>"
                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                        required 
                        autofocus
                    >
                </div>
                
                <div class="form-group">
                    <label for="password"><?php _e('password'); ?></label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="<?php _e('password_placeholder'); ?>"
                        required
                    >
                </div>
                
                <button type="submit" name="login" class="btn btn-primary"><?php _e('login_button'); ?></button>
            </form>

            <p class="auth-switch">
                <?php _e('forgot_password'); ?> <a href="?page=forgot_password"><?php _e('click_here'); ?></a>
            </p>
            
            <p class="auth-switch">
                <?php _e('no_account'); ?> <a href="?page=register"><?php _e('register_here'); ?></a>
            </p>
        </div>
    </div>
    <script src="assets/js/theme.js"></script>
</body>
</html>

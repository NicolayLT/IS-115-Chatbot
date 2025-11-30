<!-- Reset Password page view -->
<?php require_once __DIR__ . '/../../config/lang.php'; loadLanguage(); ?>
<!DOCTYPE html>
<html lang="<?php echo getHtmlLang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php _e('reset_password'); ?> - <?php _e('app_name'); ?></title>
    <link rel="stylesheet" href="assets/css/stylesheet.slim.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-box">
            <h1><?php _e('app_name'); ?></h1>
            <h2><?php _e('reset_password'); ?></h2>

            <?php if (!empty($errors)): ?>
                <div class="error-messages">
                    <?php foreach ($errors as $error): ?>
                        <p class="error"><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="success-message">
                    <p><?php echo htmlspecialchars($success); ?></p>
                    <p><a href="?page=login"><?php _e('back_to_login'); ?></a></p>
                </div>
            <?php else: ?>
                <?php if ($validToken): ?>
                <form method="post" action="" class="auth-form">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <div class="form-group">
                        <label for="new_password"><?php _e('new_password'); ?></label>
                        <input 
                            type="password" 
                            id="new_password" 
                            name="new_password" 
                            placeholder="<?php _e('new_password_placeholder'); ?>"
                            required 
                            autofocus
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password"><?php _e('confirm_password'); ?></label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            placeholder="<?php _e('confirm_password_placeholder'); ?>"
                            required
                        >
                    </div>
                    
                    <button type="submit" name="reset_password" class="btn btn-primary"><?php _e('reset_password_button'); ?></button>
                </form>
                <p class="auth-switch">
                    <a href="?page=login"><?php _e('back_to_login'); ?></a>
                </p>
                <?php else: ?>
                <p class="auth-switch">
                    <a href="?page=forgot_password"><?php _e('request_new_link'); ?></a>
                </p>
                <p class="auth-switch">
                    <a href="?page=login"><?php _e('back_to_login'); ?></a>
                </p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

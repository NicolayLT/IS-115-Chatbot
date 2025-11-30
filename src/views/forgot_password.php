<!-- Forgot Password page view -->
<?php require_once __DIR__ . '/../../config/lang.php'; loadLanguage(); ?>
<!DOCTYPE html>
<html lang="<?php echo getHtmlLang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php _e('forgot_password'); ?> - <?php _e('app_name'); ?></title>
    <link rel="stylesheet" href="assets/css/stylesheet.slim.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-box">
            <h1><?php _e('app_name'); ?></h1>
            <h2><?php _e('forgot_password'); ?></h2>
            
            <p class="auth-description"><?php _e('forgot_password_description'); ?></p>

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
                </div>
            <?php endif; ?>

            <form method="post" action="" class="auth-form">
                <div class="form-group">
                    <label for="email"><?php _e('email'); ?></label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        placeholder="<?php _e('email_placeholder'); ?>"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                        required 
                        autofocus
                    >
                </div>
                
                <button type="submit" name="forgot_password" class="btn btn-primary"><?php _e('send_reset_link'); ?></button>
            </form>
            
            <p class="auth-switch">
                <a href="?page=login"><?php _e('back_to_login'); ?></a>
            </p>
        </div>
    </div>
</body>
</html>

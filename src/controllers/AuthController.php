<?php
// Handles user authentication: login, registration, logout, and password management

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../../config/dbConnection.php';

 // Include PHPMailer
 require_once __DIR__ . '/../../lib/PHPMailer-master/src/PHPMailer.php';
 require_once __DIR__ . '/../../lib/PHPMailer-master/src/SMTP.php';
 require_once __DIR__ . '/../../lib/PHPMailer-master/src/Exception.php';

 use PHPMailer\PHPMailer\PHPMailer;
 use PHPMailer\PHPMailer\SMTP;
 use PHPMailer\PHPMailer\Exception;

 class AuthController {

    private $userModel;
    private $errors = [];

    public function __construct() {
        $this->userModel = new User();
    }

    // Register a new user with validated data
    public function register($data) {
        $this->errors = [];

        if (!$this->validateRegistrationData($data)) {
            return false;
        }

        // Create the user 
        $userId = $this->userModel->create(
            $data['username'],
            $data['email'],
            $data['password']
        );

        if ($userId === false) {
            $this->errors[] = 'Username or email already exists.';
            return false;
        }

        $user = $this->userModel->findById($userId);
        $this->createSession($user);

        return true;
    }

    // Authenticate user with username/email and password
    public function login($identifier, $password) {
        $this->errors = [];

        // Try username first, then email
        $user = $this->userModel->findByUsername($identifier);

        if (!$user) {
            $user = $this->userModel->findByEmail($identifier);
        }

        if (!$user) {
            $this->errors[] = 'Invalid username/email or password.';
            return false;
        }

        if (!$this->userModel->verifyPassword($password, $user['password'])) {
            $this->errors[] = 'Invalid username/email or password.';
            return false;
        }

        $this->createSession($user);

        return true;
    }

    // Destroy session and log out user
    public function logout() {
        $_SESSION = [];

        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }

        session_destroy();
    }

    // Check if user is currently logged in
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['username']);
    }

    // Get current user data from database
    public function getCurrentUser() {
        
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return $this->userModel->findById($_SESSION['user_id']);
    }

    // Store user data in session after successful auth
    private function createSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'] ?? 'user';
        $_SESSION['language_preference'] = $user['language_preference'] ?? 'ENG';
        $_SESSION['theme_preference'] = $user['theme_preference'] ?? 'light';
        $_SESSION['logged_in'] = true;

        if (!isset($_SESSION['chat'])) {
            $_SESSION['chat'] = [];
        }
    }

    // Check if current user is an admin
    public function isAdmin() {
        return $this->isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }

    //Require login - redirects if not logged in
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            $_SESSION['access_error'] = 'You must be logged in to access this page.';
            header('Location: /../../public/index.php');
            exit;
        }
    }
    // Require admin access - redirects if not admin
    public function requireAdmin() {
        if (!$this->isAdmin()) {
            $_SESSION['access_error'] = 'Access denied. You do not have permission to view the admin panel.';
            header('Location: /../../public/index.php');
            exit;
        }
    }

    // Validate all registration form fields
    private function validateRegistrationData($data) {
        // Username validation
        if (empty($data['username'])) {
            $this->errors[] = 'Username is required.';
        } elseif (strlen($data['username']) < 3) {
            $this->errors[] = 'Username must be at least 3 character.';
        } elseif (strlen($data['username']) > 50) {
            $this->errors[] = 'Username must be at most 50 character.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
            $this->errors[] = 'Username can only contain letters, numbers, and underscores.';
        } elseif ($this->userModel->usernameExists($data['username'])) {
            $this->errors[] = 'Username already exists.';
        }

        // Validate email
        if (empty($data['email'])) {
            $this->errors[] = 'Email is required.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = 'Invalid email format.';
        } elseif ($this->userModel->emailExists($data['email'])) {
            $this->errors[] = 'Email already exists.';
        }

        // Validate password
        if (empty($data['password'])) {
            $this->errors[] = 'Password is required.';
        } elseif (strlen($data['password']) < 6) {
            $this->errors[] = 'Password must be at least 6 characters.';
        } elseif (!preg_match('/[A-Z]/', $data['password'])) {
            $this->errors[] = 'Password must contain at least one uppercase letter.';
        } elseif (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $data['password'])) {
            $this->errors[] = 'Password must contain at least one special character.';
        }

        // Confirm password
        if (empty($data['confirm_password'])) {
            $this->errors[] = 'Please confirm your password.';
        } elseif ($data['password'] !== $data['confirm_password']) {
            $this->errors[] = 'Passwords do not match.';
        }

        return empty($this->errors);

    }

    public function getErrors() {
        return $this->errors;
    }

    // Validate password meets requirements: min 6 chars, uppercase, special char, and matches confirmation
    private function validatePassword($password, $confirmPassword) {
        if ($password !== $confirmPassword) {
            $this->errors[] = 'Passwords do not match.';
            return false;
        }

        if (strlen($password) < 6) {
            $this->errors[] = 'Password must be at least 6 characters.';
            return false;
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $this->errors[] = 'Password must contain at least one uppercase letter.';
            return false;
        }
        
        if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $this->errors[] = 'Password must contain at least one special character.';
            return false;
        }

        return true;
    }

    public function changePassword($userId, $currentPassword, $newPassword, $confirmPassword) {
        $this->errors = [];

        $user = $this->userModel->findById($userId);
        if (!$user) {
            $this->errors[] = 'User not found.';
            return false;
        }

        if (!$this->userModel->verifyPassword($currentPassword, $user['password'])) {
            $this->errors[] = 'Current password is incorrect.';
            return false;
        }

        if (!$this->validatePassword($newPassword, $confirmPassword)) {
            return false;
        }

        return $this->userModel->updatePassword($userId, $newPassword);
    }

    /**
     * Request password reset - sends email with reset link
     */
    public function requestPasswordReset($email) {
        $this->errors = [];
        
        // Validate email
        if (empty($email)) {
            $this->errors[] = 'Email is required.';
            return false;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = 'Invalid email format.';
            return false;
        }
        
        // Check if email exists
        $user = $this->userModel->findByEmail($email);
        if (!$user) {
            // Don't reveal if email exists - security best practice
            // But still return true to show "check your email" message
            return true;
        }
        
        // Generate secure token
        $mailConfig = require __DIR__ . '/../../config/mail.php';
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + $mailConfig['reset_token_expiry']);
        
        // Store token in database
        $pdo = getDB();
        
        // Delete any existing tokens for this email
        $stmt = $pdo->prepare("DELETE FROM password_resets_token WHERE email = ?");
        $stmt->execute([$email]);
        
        // Insert new token
        $stmt = $pdo->prepare("INSERT INTO password_resets_token (email, token, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$email, $token, $expiresAt]);
        
        // Send email
        return $this->sendPasswordResetEmail($email, $user['username'], $token);
    }
    
    /**
     * Send password reset email using PHPMailer
     */
    private function sendPasswordResetEmail($email, $username, $token) {
        $mailConfig = require __DIR__ . '/../../config/mail.php';
        
        $mail = new PHPMailer(true);
        
        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host = $mailConfig['smtp_host'];
            $mail->SMTPAuth = $mailConfig['smtp_auth'];
            $mail->Username = $mailConfig['smtp_username'];
            $mail->Password = $mailConfig['smtp_password'];
            $mail->SMTPSecure = $mailConfig['smtp_secure'];
            $mail->Port = $mailConfig['smtp_port'];
            
            // Recipients
            $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
            $mail->addAddress($email, $username);
            
            // Content
            $resetLink = $mailConfig['site_url'] . '/index.php?page=reset_password&token=' . $token;
            
            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Request - ' . $mailConfig['from_name'];
            $mail->Body = $this->getPasswordResetEmailTemplate($username, $resetLink);
            $mail->AltBody = "Hi $username,\n\nYou requested a password reset. Click this link to reset your password:\n$resetLink\n\nThis link expires in 1 hour.\n\nIf you didn't request this, ignore this email.";
            
            $mail->send();
            return true;
            
        } catch (Exception $e) {
            $this->errors[] = 'Failed to send email. Please try again later.';
            // Log the error for debugging (don't show to user)
            error_log('PHPMailer Error: ' . $mail->ErrorInfo);
            return false;
        }
    }
    
    /**
     * Get HTML email template for password reset
     */
    private function getPasswordResetEmailTemplate($username, $resetLink) {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #21808d; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
                .button { display: inline-block; background: #21808d; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Password Reset</h1>
                </div>
                <div class="content">
                    <p>Hi <strong>' . htmlspecialchars($username) . '</strong>,</p>
                    <p>You requested a password reset for your account. Click the button below to set a new password:</p>
                    <p style="text-align: center;">
                        <a href="' . htmlspecialchars($resetLink) . '" class="button" style="color: white;">Reset Password</a>
                    </p>
                    <p>Or copy and paste this link into your browser:</p>
                    <p style="word-break: break-all; background: #eee; padding: 10px; border-radius: 4px;">' . htmlspecialchars($resetLink) . '</p>
                    <p><strong>This link will expire in 1 hour.</strong></p>
                    <p>If you didn\'t request this password reset, you can safely ignore this email.</p>
                </div>
                <div class="footer">
                    <p>This is an automated message. Please do not reply.</p>
                </div>
            </div>
        </body>
        </html>';
    }
    
    /**
     * Validate password reset token
     */
    public function validateResetToken($token) {
        if (empty($token)) {
            return false;
        }
        
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT * FROM password_resets_token 
            WHERE token = ? AND expires_at > NOW() AND used = 0
        ");
        $stmt->execute([$token]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Reset password using token
     */
    public function resetPassword($token, $newPassword, $confirmPassword) {
        $this->errors = [];
        
        // Validate token
        $resetRequest = $this->validateResetToken($token);
        if (!$resetRequest) {
            $this->errors[] = 'Invalid or expired reset link. Please request a new one.';
            return false;
        }
        
        // Validate password using shared method
        if (!$this->validatePassword($newPassword, $confirmPassword)) {
            return false;
        }
        
        // Get user by email
        $user = $this->userModel->findByEmail($resetRequest['email']);
        if (!$user) {
            $this->errors[] = 'User not found.';
            return false;
        }
        
        // Update password
        if (!$this->userModel->updatePassword($user['id'], $newPassword)) {
            $this->errors[] = 'Failed to update password. Please try again.';
            return false;
        }
        
        // Mark token as used
        $pdo = getDB();
        $stmt = $pdo->prepare("UPDATE password_resets_token SET used = 1 WHERE token = ?");
        $stmt->execute([$token]);
        
        return true;
    }

 }

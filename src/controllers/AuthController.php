<?php
// Handles user authentication: login, registration, logout, and password management

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../../config/dbConnection.php';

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

    // Update user password after verifying current password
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

        if ($newPassword !== $confirmPassword) {
            $this->errors[] = 'New password and confirmation do not match.';
            return false;
        }

        if (strlen($newPassword) < 6) {
            $this->errors[] = 'New password must be at least 6 characters.';
            return false;
        } elseif (!preg_match('/[A-Z]/', $newPassword)) {
            $this->errors[] = 'New password must contain at least one uppercase letter.';
            return false;
        } elseif (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $newPassword)) {
            $this->errors[] = 'New password must contain at least one special character.';
            return false;
        }

        return $this->userModel->updatePassword($userId, $newPassword);
    }

 }

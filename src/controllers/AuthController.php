<!-- Active: 1758380779550@@127.0.0.1@3306@chatbot_db -->
<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../models/User.php';

class AuthController
{
    private $userModel;
    private $errors = [];
    
    public function __construct()
    {
        $this->userModel = new User();
    }
    
    /**
     * Register a new user
     * @param array $data
     * @return bool
     */
    public function register($data)
    {
        $this->errors = [];
        
        // Validate input
        if (!$this->validateRegistration($data)) {
            return false;
        }
        
        // Create user
        $userId = $this->userModel->create(
            $data['username'],
            $data['email'],
            $data['password']
        );
        
        if ($userId === false) {
            $this->errors[] = "Username or email already exists.";
            return false;
        }
        
        // Auto-login after registration
        $user = $this->userModel->findById($userId);
        $this->createSession($user);
        
        return true;
    }
    
    /**
     * Login user
     * @param string $identifier Username or email
     * @param string $password
     * @return bool
     */
    public function login($identifier, $password)
    {
        $this->errors = [];
        
        // Find user by username or email
        $user = $this->userModel->findByUsername($identifier);
        
        // If not found by username, try email
        if (!$user) {
            $user = $this->userModel->findByEmail($identifier);
        }
        
        if (!$user) {
            $this->errors[] = "Invalid username or password.";
            return false;
        }
        
        // Verify password
        if (!$this->userModel->verifyPassword($password, $user['password'])) {
            $this->errors[] = "Invalid username or password.";
            return false;
        }
        
        // Update last login
        $this->userModel->updateLastLogin($user['id']);
        
        // Create session
        $this->createSession($user);
        
        return true;
    }
    
    /**
     * Logout user
     */
    public function logout()
    {
        // Clear session
        $_SESSION = [];
        
        // Destroy session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        // Destroy session
        session_destroy();
    }
    
    /**
     * Check if user is logged in
     * @return bool
     */
    public function isLoggedIn()
    {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    /**
     * Get current user
     * @return array|null
     */
    public function getCurrentUser()
    {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return $this->userModel->findById($_SESSION['user_id']);
    }
    
    /**
     * Create user session
     * @param array $user
     */
    private function createSession($user)
    {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['logged_in'] = true;
        
        // Initialize chat if not exists
        if (!isset($_SESSION['chat'])) {
            $_SESSION['chat'] = [];
        }
    }
    
    /**
     * Validate registration data
     * @param array $data
     * @return bool
     */
    private function validateRegistration($data)
    {
        // Username validation
        if (empty($data['username'])) {
            $this->errors[] = "Username is required.";
        } elseif (strlen($data['username']) < 3) {
            $this->errors[] = "Username must be at least 3 characters.";
        } elseif (strlen($data['username']) > 50) {
            $this->errors[] = "Username must be less than 50 characters.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
            $this->errors[] = "Username can only contain letters, numbers, and underscores.";
        }
        
        // Email validation
        if (empty($data['email'])) {
            $this->errors[] = "Email is required.";
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = "Invalid email format.";
        }
        
        // Password validation
        if (empty($data['password'])) {
            $this->errors[] = "Password is required.";
        } elseif (strlen($data['password']) < 6) {
            $this->errors[] = "Password must be at least 6 characters.";
        }
        
        // Confirm password
        if (empty($data['confirm_password'])) {
            $this->errors[] = "Please confirm your password.";
        } elseif ($data['password'] !== $data['confirm_password']) {
            $this->errors[] = "Passwords do not match.";
        }
        
        return empty($this->errors);
    }
    
    /**
     * Get validation errors
     * @return array
     */
    public function getErrors()
    {
        return $this->errors;
    }
}

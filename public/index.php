<?php
// Main entry point - handles routing, authentication, and page rendering

session_start();

require_once __DIR__ . '/../src/controllers/AuthController.php';
require_once __DIR__ . '/../src/controllers/ChatController.php';
require_once __DIR__ . '/../src/controllers/AIController.php';
require_once __DIR__ . '/../src/models/User.php';
require_once __DIR__ . '/../src/models/ChatSession.php';
require_once __DIR__ . '/../config/dbConnection.php';

// Initialize controllers
$authController = new AuthController();
$chatController = new ChatController();
$aiController = new AIController();

$errors = [];

// Handle logout request
if (isset($_GET['logout'])) {
    $authController->logout();
    header('Location: index.php?page=login');
    exit;
}

// Determine which page to display
$page = isset($_GET['page']) ? $_GET['page'] : 'login';

// Handle registration form submission
if ($page === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    if ($authController->register($_POST)) {
        header('Location: index.php?page=login');
        exit;
    } else {
        $errors = $authController->getErrors();
    }
}

// Handle login form submission
if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if ($authController->login($_POST['username'], $_POST['password'])) {
        header('location: index.php?page=chat');
        exit;
    } else {
        $errors = $authController->getErrors();
    }
}

// Redirect unauthenticated users to login/register
if ($page === 'forgot_password') {
    $success = '';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forgot_password'])) {
        $email = trim($_POST['email'] ?? '');
        
        if ($authController->requestPasswordReset($email)) {
            $success = 'If an account with that email exists, a password reset link has been sent.';
        } else {
            $errors = $authController->getErrors();
        }
    }
    
    require_once __DIR__ . '/../src/views/forgot_password.php';
    exit;
}

// Handle reset password page
if ($page === 'reset_password') {
    $token = $_GET['token'] ?? '';
    $validToken = $authController->validateResetToken($token);
    $success = '';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
        $token = $_POST['token'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if ($authController->resetPassword($token, $newPassword, $confirmPassword)) {
            $success = 'Your password has been reset successfully!';
            $validToken = false; // Hide the form
        } else {
            $errors = $authController->getErrors();
            $validToken = $authController->validateResetToken($token); // Re-check
        }
    }
    
    require_once __DIR__ . '/../src/views/reset_password.php';
    exit;
}

// Check if user is logged in
if (!$authController->isLoggedIn()) {
    if ($page === 'register') {
        require_once __DIR__ . '/../src/views/register.php';
    } else {
        require_once __DIR__ . '/../src/views/login.php';
    }
    exit;
}

// Handle admin page access
if ($page === 'admin') {
    // Double-check admin status
    $authController->requireAdmin();
    
    // Initialize models
    $userModel = new User();
    $chatSessionModel = new ChatSession();
    
    // Pagination settings
    $usersPerPage = 50;
    $currentPage = isset($_GET['p']) ? max(1, intval($_GET['p'])) : 1;
    $offset = ($currentPage - 1) * $usersPerPage;
    
    // Get admin panel data using models
    try {
        // Get admin user info
        $adminUser = $userModel->getAdmin();
        
        // Get total count for pagination (regular users only)
        $totalRegularUsers = $userModel->getTotalUsers();
        $totalPages = ceil($totalRegularUsers / $usersPerPage);
        
        // Get regular users with message counts (paginated)
        $users = $userModel->getRegularUsersWithMessageCount($usersPerPage, $offset);
        
        // Get statistics
        $totalUsers = $userModel->getTotalUsers();
        $totalSessions = $chatSessionModel->getTotalSessions();
        $totalMessages = $chatSessionModel->getTotalMessages();
        
    } catch (PDOException $e) {
        $users = [];
        $adminError = "Could not fetch data: " . $e->getMessage();
    }
    
    require_once __DIR__ . '/../src/views/admin.php';
    exit;
}

if (!isset($_SESSION['chat'])) {
    $_SESSION['chat'] = [];
}

// Handle session switching
if (isset($_GET['session_id'])) {
    $chatController->switchToSession($_GET['session_id']);
    header('Location: index.php');
    exit;
}

// Handle new session
if (isset($_POST['new_session'])) {
    $newSessionId = $chatController->createNewSession();
    $_SESSION['chat'] = [];
    $_SESSION['current_session_id'] = $newSessionId;
    header('Location: index.php');
    exit;
}

// Handle delete session
if (isset($_POST['delete_session'])) {
    $sessionIdToDelete = $_POST['delete_session'];
    $chatController->deleteSession($sessionIdToDelete);
    
    // If we deleted the current session, clear it and create a new one
    if (isset($_SESSION['current_session_id']) && $_SESSION['current_session_id'] == $sessionIdToDelete) {
        $_SESSION['chat'] = [];
        $_SESSION['current_session_id'] = $chatController->createNewSession();
    }
    
    header('Location: index.php');
    exit;
}

// Handle update title
if (isset($_POST['update_title']) && isset($_POST['update_title_session_id'])) {
    $sessionId = $_POST['update_title_session_id'];
    $newTitle = trim($_POST['update_title']);
    
    if (!empty($newTitle)) {
        $chatController->updateSessionTitle($sessionId, $newTitle);
    }
    
    header('Location: index.php');
    exit;
}

// Handle password change
if (isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if ($authController->changePassword($_SESSION['user_id'], $currentPassword, $newPassword, $confirmPassword)) {
        // Password changed successfully
        $_SESSION['password_change_success'] = 'Password updated successfully!';
    } else {
        // Store errors in session
        $_SESSION['password_change_errors'] = $authController->getErrors();
    }
    
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle user message
    if (isset($_POST['message'])) {
        $userMessage = trim($_POST['message']);

        if (!empty($userMessage)) {
            // Create a session if id doesnt exist
            if (!isset($_SESSION['current_session_id'])) {
                $_SESSION['current_session_id'] = $chatController->createNewSession();
            }

            $chatController->addMessage('user', $userMessage);
            
            $aiResponse = $aiController->getResponse($userMessage, $_SESSION['chat']);
            $chatController->addMessage('assistant', $aiResponse);
            
            $chatController->saveCurrentChat($_SESSION['current_session_id']);
            
            header('Location: index.php');
            exit;
        }
    }
}

// Get current session ID
$currentSessionId = $_SESSION['current_session_id'] ?? null;

// Create initial session if none exists
if (!$currentSessionId && $authController->isLoggedIn()) {
    $currentSessionId = $chatController->createNewSession();
    $_SESSION['current_session_id'] = $currentSessionId;
}

// Get user's sessions for sidebar
$sessions = $chatController->getUserSessions();

// Get current session messages
$messages = $chatController->getChatHistory();

// Get session info
$sessionInfo = null;
if ($currentSessionId) {
    foreach ($sessions as $session) {
        if ($session['id'] == $currentSessionId) {
            $sessionInfo = $session;
            break;
        }
    }
}

// Include the chat view
require_once __DIR__ . '/../src/views/chat.php';
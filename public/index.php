<?php
session_start();

// Include controllers
require_once __DIR__ . '/../src/controllers/AuthController.php';
require_once __DIR__ . '/../src/controllers/ChatController.php';

// Initialize AuthController
$authController = new AuthController();

// Initialize errors array
$errors = [];

// Handle logout
if (isset($_GET['logout'])) {
    $authController->logout();
    header('Location: index.php?page=login');
    exit;
}

// Determine which page to show
$page = isset($_GET['page']) ? $_GET['page'] : 'login';

// Handle registration
if ($page === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    if ($authController->register($_POST)) {
        exit;
    } else {
        $errors = $authController->getErrors();
    }
}

// Handle login
if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if ($authController->login($_POST['username'], $_POST['password'])) {
        exit;
    } else {
        $errors = $authController->getErrors();
    }
}

// Check if user is logged in
if (!$authController->isLoggedIn()) {
    // Show login or register page
    if ($page === 'register') {
        require_once __DIR__ . '/../src/views/register.php';
    } else {
        require_once __DIR__ . '/../src/views/login.php';
    }
    exit;
}

// User is logged in - handle chat functionality
$chatController = new ChatController();

// Initialize chat history if not exists
if (!isset($_SESSION['chat'])) {
    $_SESSION['chat'] = [];
}

// Handle session switching
if (isset($_GET['load_session'])) {
    $chatController->switchToSession($_GET['load_session']);
    header('Location: index.php?page=chat');
    exit;
}

// Handle new session creation
if (isset($_POST['new_session'])) {
    $newSessionId = $chatController->createNewSession();
    $_SESSION['chat'] = [];
    $_SESSION['current_session_id'] = $newSessionId;
    header('Location: index.php?page=chat');
    exit;
}

// Handle POST requests for chat
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['clear'])) {
        $chatController->clearChat();
        if (isset($_SESSION['current_session_id'])) {
            unset($_SESSION['current_session_id']);
        }
    }
    
    if (isset($_POST['message'])) {
        $userMessage = trim($_POST['message']);
        
        if (!empty($userMessage)) {
            // Create session if none exists
            if (!isset($_SESSION['current_session_id'])) {
                $_SESSION['current_session_id'] = $chatController->createNewSession();
            }
            
            // Add user message
            $chatController->addMessage('user', $userMessage);
            
            // Generate AI response (your existing placeholder)
            $aiResponse = "This is a placeholder AI response to: " . $userMessage;
            $chatController->addMessage('assistant', $aiResponse);
            
            // Save to database
            $chatController->saveCurrentChat($_SESSION['current_session_id']);
        }
    }
}

// Get user's sessions for sidebar
$userSessions = $chatController->getUserSessions();

// Include the chat view
require_once __DIR__ . '/../src/views/chat.php';

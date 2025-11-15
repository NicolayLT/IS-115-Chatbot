<?php

session_start();

require_once __DIR__ . '/../src/controllers/AuthController.php';
require_once __DIR__ . '/../src/controllers/ChatController.php';
require_once __DIR__ . '/../src/controllers/AIController.php';

// Initialize AuthController and error array
$authController = new AuthController();

$errors = [];

// Handle logout
if (isset($_GET['logout'])) {
    $authController->logout();
    header('Location: index.php?page=login');
    exit;
}

// Determine which page to show
$page = isset($_GET['page']) ? $_GET['page'] : 'login';

// Handles registration
if ($page === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    if ($authController->register($_POST)) {
        header('Location: index.php?page=login');
        exit;
    } else {
        $errors = $authController->getErrors();
    }
}

// Handles login
if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if ($authController->login($_POST['username'], $_POST['password'])) {
        exit;
    } else {
        $errors = $authController->getErrors();
    }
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

$chatController = new ChatController();
$aiController = new AIController();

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
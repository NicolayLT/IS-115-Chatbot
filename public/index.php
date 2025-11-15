<?php 

session_start();

require_once __DIR__ . '/../src/controllers/AuthController.php';
require_once __DIR__ . '/../src/controllers/ChatController.php';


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
        header('Location: index.php?page=chat');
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

if (!isset($_SESSION['chat'])) {
    $_SESSION['chat'] = [];
}

if (isset($_GET['load_session'])) {
    $chatController->switchToSession($_GET['load_session']);
    header('Location: index.php?page=chat');
    exit;
}

// Handle new session
if (isset($_POST['new_session'])) {
    $newSessionId = $chatController->createNewSession();
    $_SESSION['chat'] = [];
    $_SESSION['current_session_id'] = $newSessionId;
    header('Location: index.php?page=chat');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Clear chat handling can come here

    // Handle user message
    if (isset($_POST['message'])) {
        $userMessage = trim($_POST['message']);

        if (!empty($userMessage)) {
            // Create a session if id doesnt exist
            if (!isset($_SESSION['current_session_id'])) {
                $_SESSION['current_session_id'] = $chatController->createNewSession();
            }

            $chatController->addMessage('user', $userMessage);
            $aiResponse = "AI placeholder response: " . $userMessage; // Replace with actual AI response logic
            $chatController->addMessage('assistant', $aiResponse);

        }
    }
}

// Get user's sessions for sidebar
$sessions = $chatController->getUserSessions();

// Get current session messages
$currentSessionId = $_SESSION['current_session_id'] ?? null;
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
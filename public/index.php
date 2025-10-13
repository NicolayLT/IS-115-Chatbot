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
        header('Location: index.php');
        exit;
    } else {
        $errors = $authController->getErrors();
    }
}

// Handle login
if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if ($authController->login($_POST['username'], $_POST['password'])) {
        header('Location: index.php');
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
// Initialize chat history if not exists
if (!isset($_SESSION['chat'])) {
    $_SESSION['chat'] = [];
}

// Handle POST requests for chat
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chatController = new ChatController();
    
    if (isset($_POST['clear'])) {
        $chatController->clearChat();
    } elseif (isset($_POST['user']) && !empty(trim($_POST['user']))) {
        $chatController->handleMessage($_POST['user']);
    }
    
    // Redirect to prevent form resubmission
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Include the chat view
require_once __DIR__ . '/../src/views/chat.php';

<?php
    session_start();
    // Initialize chat history if not exists
if (!isset($_SESSION['chat'])) {
    $_SESSION['chat'] = [];
}

// Include the chat controller
require_once __DIR__ . '/../src/controllers/ChatController.php';

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new chatController();
    
    if (isset($_POST['clear'])) {
        $controller->clearChat();
    } elseif (isset($_POST['user']) && !empty(trim($_POST['user']))) {
        $controller->handleMessage($_POST['user']);
    }
    
    // Redirect to prevent form resubmission
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Include the chat view
require_once __DIR__ . '/../src/views/chat.php';

    
?>
<?php
// AJAX endpoint for sending chat messages and receiving AI responses

// Start output buffering to catch any unwanted output
ob_start();

session_start();

require_once __DIR__ . '/../src/controllers/AuthController.php';
require_once __DIR__ . '/../src/controllers/ChatController.php';
require_once __DIR__ . '/../src/controllers/AIController.php';

// Clear any unwanted output
ob_clean();

// Set JSON header
header('Content-Type: application/json');

// Check if user is logged in
$authController = new AuthController();
if (!$authController->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

// Check if it's a POST request with message
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['message'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$userMessage = trim($_POST['message']);

if (empty($userMessage)) {
    http_response_code(400);
    echo json_encode(['error' => 'Message cannot be empty']);
    exit;
}

try {
    $chatController = new ChatController();
    $aiController = new AIController();
    
    // Create a session if it doesn't exist
    if (!isset($_SESSION['current_session_id'])) {
        $_SESSION['current_session_id'] = $chatController->createNewSession();
    }
    
    $currentSessionId = $_SESSION['current_session_id'];
    $chatHistory = $_SESSION['chat'] ?? [];
    
    // Add user message to session
    if (!isset($_SESSION['chat'])) {
        $_SESSION['chat'] = [];
    }
    $_SESSION['chat'][] = ['role' => 'user', 'message' => $userMessage];
    
    // Close session to release lock and allow other requests
    session_write_close();
    
    // Get AI response (this is the slow part)
    $aiResponse = $aiController->getResponse($userMessage, $chatHistory);
    
    $metadata = $aiController->getLastResponseMetadata();
    
    // Re-open session to save AI response
    session_start();
    $_SESSION['chat'][] = ['role' => 'assistant', 'message' => $aiResponse];
    
    // Save to database
    $chatController->saveCurrentChat($currentSessionId);
    
    // Format the response
    $formattedResponse = formatAIResponse($aiResponse);
    
    // Clear any buffered output
    ob_clean();
    
    // Return response
    echo json_encode([
        'success' => true,
        'response' => $aiResponse,
        'formatted_response' => $formattedResponse,
        'metadata' => $metadata
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    
    // Flush and end output buffering
    ob_end_flush();
    exit;
    
} catch (Exception $e) {
    error_log("AJAX Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    // Clear any buffered output
    ob_clean();
    
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'An error occurred processing your message']);
    
    // Flush and end output buffering
    ob_end_flush();
    exit;
}

// Format AI response with markdown parsing
function formatAIResponse($message) {
    require_once __DIR__ . '/../config/responseFormat.php';
    return formatAIMessage($message);
}

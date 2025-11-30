<?php
// Manages chat sessions and message storage for users

require_once __DIR__ . '/../../config/dbConnection.php';
require_once __DIR__ . '/../../config/lang.php';
require_once __DIR__ . '/../models/ChatSession.php';

class ChatController {
    private $chatSession;

    public function __construct() {
        $this->chatSession = new ChatSession();
    }

    // Get chat history from current session or memory
    public function getChatHistory() {
        if (isset($_SESSION['current_session_id']) && $_SESSION['current_session_id']) {
            $messages = $this->chatSession->getMessagesBySession($_SESSION['current_session_id']);
            $_SESSION['chat'] = $messages;
            return $messages;
        }
        return $_SESSION['chat'] ?? [];
    }
    
    // Add a message to the session chat array
    public function addMessage($role, $message) {
        if (!isset($_SESSION['chat'])) {
            $_SESSION['chat'] = [];
        }
        $_SESSION['chat'][] = ['role' => $role, 'message' => $message];
    }
        
    // Get all chat sessions for current user
    public function getUserSessions() {
        if (!isset($_SESSION['user_id'])) {
            return [];
        }
        return $this->chatSession->getUserSessions($_SESSION['user_id']);
    }
    
    // Create a new chat session for current user
    public function createNewSession() {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        
        // Ensure language is loaded for translation
        if (empty($GLOBALS['translations'])) {
            loadLanguage();
        }
        
        return $this->chatSession->createSession($_SESSION['user_id'], __('def_chat_title'));
    }
    
    // Load all messages from a specific session
    public function loadSessionMessages($sessionId) {
        return $this->chatSession->getMessagesBySession($sessionId);
    }
    
    // Persist current session messages to database
    public function saveCurrentChat($sessionId) {
        if (!isset($_SESSION['chat']) || empty($_SESSION['chat'])) {
            return;
        }
        
        // Get existing message count to avoid duplicates
        $existingCount = $this->chatSession->getMessageCount($sessionId);
        
        // Only save new messages
        $messages = array_slice($_SESSION['chat'], $existingCount);
        
        foreach ($messages as $msg) {
            $this->chatSession->addMessage($sessionId, $msg['role'], $msg['message']);
        }
        
        // Auto-generate title from first message if still default
        $session = $this->chatSession->getSessionById($sessionId);
        
        if ($session && ($session['title'] === 'New Chat' || $session['title'] === 'Ny Chat') && !empty($_SESSION['chat'])) {
            $firstMsg = $_SESSION['chat'][0]['message'];
            $title = substr($firstMsg, 0, 50) . (strlen($firstMsg) > 50 ? '...' : '');
            $this->chatSession->updateTitle($sessionId, $title);
        }
    }
    
    // Switch to a different chat session
    public function switchToSession($sessionId) {
        $_SESSION['chat'] = [];
        $_SESSION['current_session_id'] = $sessionId;
        
        $messages = $this->loadSessionMessages($sessionId);
        foreach ($messages as $msg) {
            $this->addMessage($msg['role'], $msg['message']);
        }
    }
    
    // Delete a chat session and its messages
    public function deleteSession($sessionId) {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        // Verify the session belongs to the current user
        $session = $this->chatSession->getSessionById($sessionId);
        if (!$session || $session['user_id'] != $_SESSION['user_id']) {
            return false;
        }
        
        return $this->chatSession->deleteSession($sessionId);
    }
    
    // Rename a chat session
    public function updateSessionTitle($sessionId, $newTitle) {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        // Verify the session belongs to the current user
        $session = $this->chatSession->getSessionById($sessionId);
        if (!$session || $session['user_id'] != $_SESSION['user_id']) {
            return false;
        }
        
        return $this->chatSession->updateTitle($sessionId, $newTitle);
    }
}
<!-- ChatController.php -->

<?php
 require_once __DIR__ . '/../../config/dbConnection.php';
 require_once __DIR__ . '/../../config/lang.php';

 class ChatController {
    private $pdo;

    public function __construct() {
        $this->pdo = getDB();
    }

     public function getChatHistory() {
        if (isset($_SESSION['current_session_id']) && $_SESSION['current_session_id']) {
        $messages = $this->loadSessionMessages($_SESSION['current_session_id']);
        $_SESSION['chat'] = $messages;
        return $messages;
    }
    
    return $_SESSION['chat'] ?? [];
    }
    
    public function addMessage($role, $message) {
        if (!isset($_SESSION['chat'])) {
            $_SESSION['chat'] = [];
        }
        $_SESSION['chat'][] = ['role' => $role, 'message' => $message];
    }
        
    //Get all chat sessions for current user
    public function getUserSessions() {
        if (!isset($_SESSION['user_id'])) {
            return [];
        }
        
        $stmt = $this->pdo->prepare("
            SELECT cs.*, 
                   (SELECT message FROM chat_messages 
                    WHERE session_id = cs.id AND role = 'user'
                    ORDER BY created_at ASC LIMIT 1) as preview
            FROM chat_sessions cs 
            WHERE cs.user_id = ? 
            ORDER BY cs.updated_at DESC
        ");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
/**
     * Create new chat session
     */
    public function createNewSession() {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        
        // Ensure language is loaded for translation
        if (empty($GLOBALS['translations'])) {
            loadLanguage();
        }
        
        $stmt = $this->pdo->prepare("INSERT INTO chat_sessions (user_id, title) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], __('def_chat_title')]);
        return $this->pdo->lastInsertId();
    }
    
    /**
     * Load messages from a session
     */
    public function loadSessionMessages($sessionId) {
        $stmt = $this->pdo->prepare("
            SELECT role, message, created_at 
            FROM chat_messages 
            WHERE session_id = ? 
            ORDER BY created_at ASC
        ");
        $stmt->execute([$sessionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Save current chat to database
     */
    public function saveCurrentChat($sessionId) {
        if (!isset($_SESSION['chat']) || empty($_SESSION['chat'])) {
            return;
        }
        
        // Get existing message count to avoid duplicates
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM chat_messages WHERE session_id = ?");
        $stmt->execute([$sessionId]);
        $existingCount = $stmt->fetchColumn();
        
        // Only save new messages
        $messages = array_slice($_SESSION['chat'], $existingCount);
        
        $insertStmt = $this->pdo->prepare("
            INSERT INTO chat_messages (session_id, role, message) VALUES (?, ?, ?)
        ");
        
        foreach ($messages as $msg) {
            $insertStmt->execute([$sessionId, $msg['role'], $msg['message']]);
        }
        
        // Update session timestamp and title
        $this->pdo->prepare("UPDATE chat_sessions SET updated_at = NOW() WHERE id = ?")
                  ->execute([$sessionId]);
        
        // Auto-generate title from first message if still "New Chat"
        $sessionInfo = $this->pdo->prepare("SELECT title FROM chat_sessions WHERE id = ?");
        $sessionInfo->execute([$sessionId]);
        $session = $sessionInfo->fetch(PDO::FETCH_ASSOC);
        
        if ($session && $session['title'] === 'New Chat' && !empty($_SESSION['chat'])) {
            $firstMsg = $_SESSION['chat'][0]['message'];
            $title = substr($firstMsg, 0, 50) . (strlen($firstMsg) > 50 ? '...' : '');
            $this->pdo->prepare("UPDATE chat_sessions SET title = ? WHERE id = ?")
                      ->execute([$title, $sessionId]);
        }
    }
    
    /**
     * Switch to a different session
     */
    public function switchToSession($sessionId) {
        $_SESSION['chat'] = [];
        $_SESSION['current_session_id'] = $sessionId;
        
        $messages = $this->loadSessionMessages($sessionId);
        foreach ($messages as $msg) {
            $this->addMessage($msg['role'], $msg['message']);
        }
    }
    
    /**
     * Delete a chat session and all its messages
     */
    public function deleteSession($sessionId) {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        // Verify the session belongs to the current user
        $stmt = $this->pdo->prepare("SELECT user_id FROM chat_sessions WHERE id = ?");
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$session || $session['user_id'] != $_SESSION['user_id']) {
            return false;
        }
        
        // Delete the session (messages will be deleted by CASCADE)
        $stmt = $this->pdo->prepare("DELETE FROM chat_sessions WHERE id = ?");
        return $stmt->execute([$sessionId]);
    }
    
    /**
     * Update a chat session title
     */
    public function updateSessionTitle($sessionId, $newTitle) {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        // Verify the session belongs to the current user
        $stmt = $this->pdo->prepare("SELECT user_id FROM chat_sessions WHERE id = ?");
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$session || $session['user_id'] != $_SESSION['user_id']) {
            return false;
        }
        
        // Update the title
        $stmt = $this->pdo->prepare("UPDATE chat_sessions SET title = ? WHERE id = ?");
        return $stmt->execute([$newTitle, $sessionId]);
    }
}
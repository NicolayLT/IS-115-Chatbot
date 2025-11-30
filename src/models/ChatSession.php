<?php
// Handles chat session and message database operations

class ChatSession {
    private $db;

    public function __construct() {
        $this->db = getDB();
    }

    // Create a new chat session for a user
    public function createSession($userID, $title = "New Chat") {
        $stmt = $this->db->prepare("INSERT INTO chat_sessions (user_id, title) VALUES (?, ?)");
        $stmt->execute([$userID, $title]);
        return $this->db->lastInsertId();
    }

    // Add a message to a chat session
    public function addMessage($sessionId, $role, $message) {
        $stmt = $this->db->prepare("
        INSERT INTO chat_messages (session_id, role, message)
        VALUES (?, ?, ?)");
        $stmt->execute([$sessionId, $role, $message]);

        // Update the session's updated_at timestamp
        $this->db->prepare("
        UPDATE chat_sessions SET updated_at = NOW() WHERE id = ?")
            ->execute([$sessionId]);

        return $this->db->lastInsertId();
    }

    // Get all chat sessions for a user with message preview
    public function getUserSessions($userID) {
        $stmt = $this->db->prepare("
        SELECT cs.*,
            (SELECT message FROM chat_messages
            WHERE session_id = cs.id AND role = 'user'
            ORDER BY created_at ASC LIMIT 1) as preview
        FROM chat_sessions cs 
        WHERE cs.user_id = ?
        ORDER BY cs.updated_at DESC 
        ");
        $stmt->execute([$userID]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get a specific chat session by ID
    public function getSessionById($sessionId) {
        $stmt = $this->db->prepare("SELECT * FROM chat_sessions WHERE id = ?");
        $stmt->execute([$sessionId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get all messages for a chat session
    public function getMessagesBySession($sessionId) {
        $stmt = $this->db->prepare("
        SELECT role, message, created_at 
        FROM chat_messages 
        WHERE session_id = ?
        ORDER BY created_at ASC");
        $stmt->execute([$sessionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Delete a chat session and its messages
    public function deleteSession($sessionID) {
        $stmt = $this->db->prepare("
        DELETE FROM chat_sessions WHERE id = ?");
        return $stmt->execute([$sessionID]);
    }

    // Update the title of a chat session
    public function updateTitle($sessionId, $newTitle) {
        $stmt = $this->db->prepare("
        UPDATE chat_sessions SET title = ? WHERE id = ?");
        return $stmt->execute([$newTitle, $sessionId]);
    }

    // Get total message count for a session
    public function getMessageCount($sessionId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM chat_messages WHERE session_id = ?");
        $stmt->execute([$sessionId]);
        return (int) $stmt->fetchColumn();
    }

    // Get total number of chat sessions (excluding admin)
    public function getTotalSessions() {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM chat_sessions WHERE user_id != 1");
        return $stmt->fetch()['total'];
    }

    // Get total number of user messages
    public function getTotalMessages() {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM chat_messages WHERE role = 'user'");
        return $stmt->fetch()['total'];
    }
}
?>
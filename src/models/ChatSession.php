<?php 

class ChatSession {
    private $db;

    public function __construct() {
        $this->db = getDB();
    }

    // ? in SQL queries are placeholders for prepared statements to prevent SQL injection
    /**
     * Creates a new chat session for a user with a default title.
     * @param int $userID
     * @param string $title (default "New Chat" generates new title after chat)
     * @return int The ID of the newly created chat session.
     */
    public function createSession($userID, $title = "New Chat") {
        $stmt = $this->db->prepare("
        INSERT INTO chat_sessions (user_id, title) 
        VALUES (:user_id, :title)");
        $stmt->execute([$userID, $title]);
        return $this->db->lastInsertId();

    }

    /**
     * Adds a message to a specific chat session.
     * @param int $sessionId
     * @param string $role ('user' or 'assistant')
     * @param string $message
     * @return int The ID of the newly added message.
     */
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

    /**
     * Retrieves all chat sessions for a specific user.
     * Adds a preview column for the last user message.
     * @param int $userID
     * @return array An array of chat sessions with their details and last user message preview.
     */
    public function getUserSessions($userID) {
        $stmt = $this->db->prepare("
        SELECT cs.*
            (SELECT message FROM chat_messages
            WHERE session_id = cs.id and role = 'user'
            ORDER BY created_at DESC LIMIT 1) as preview
        FROM chat_sessions cs 
        WHERE cs.user_id = ?
        ORDER BY cs.updated_at DESC 
        ");
        $stmt->execute([$userID]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retrieves a specific chat session by its ID.
     * @param int $sessionId
     * @return array|null The chat session details or null if not found.
     */
    public function getSessionByID($sessionId) {
        $stmt = $this->db->prepare("
        SELECT * FROM chat_sessions WHERE id = ?");
        $stmt->execute([$sessionId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Retrieves all messages for a specific chat session.
     * @param int $sessionId
     * @return array An array of messages with their roles and timestamps.
     */
    public function getMessagesBySession($sessionId) {
        $stmt = $this->db->prepare("
        SELECT role, message, created_at 
        FROM chat_messages 
        WHERE session_id = ?
        ORDER BY created_at ASC");
        $stmt->execute([$sessionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Deletes a chat session by its ID.
     * @param int $sessionID
     * @return bool True on success, false on failure.
     */
    public function deleteSession($sessionID) {
        $stmt = $this->db->prepare("
        DELETE FROM chat_sessions WHERE id = ?");
        return $stmt->execute([$sessionID]);
    }

    /**
     * Updates the title of a chat session.
     * @param int $sessionId
     * @param string $newTitle
     * @return bool True on success, false on failure.
     */
    public function updateTitle($sessionId, $newTitle) {
        $stmt = $this->db->prepare("
        UPDATE chat_sessions SET title = ? WHERE id = ?");
        return $stmt->execute([$newTitle, $sessionId]);
    }

    /**
     * Selects the first user message in a session
     * Auto-generates a 30 character title for a chat session based on the first user message.
     * @param int $sessionId
     */
    public function autoGenerateTitle($sessionId) {
        $stmt = $this->db->prepare("
        SELECT message FROM chat_messages
        WHERE session_id = ? AND role = 'user'
        ORDER BY created_at ASC LIMIT 1");
        $stmt->execute([$sessionId]);
        $firstMessage = $stmt->fetchColumn();

        // Generate a title based on the first user message
        if ($firstMessage) {
            $generatedTitle = "Chat with user: " . substr($firstMessage, 0, 30) . "...";
            $this->updateTitle($sessionId, $generatedTitle);
        }
    }
    /**
     * Gets the total number of chat sessions.
     * @return int Total number of chat sessions.
     */
    public function getTotalSessions() {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM chat_sessions");
        return $stmt->fetch()['total'];
    }

    /**
     * Gets the total number of chat messages.
     * @return int Total number of chat messages.
     */
    public function getTotalMessages() {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM chat_messages");
        return $stmt->fetch()['total'];
    }

    /**
     * Possible further methods:
     * verifySessionOwnership($sessionId, $userId)
     * clearSessionMessages($sessionId)
     */
}
?>
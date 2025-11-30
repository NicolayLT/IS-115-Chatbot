<?php 

class ChatSession {
    private $db;

    public function __construct() {
        $this->db = getDB();
    }

    /**
     * Creates a new chat session for a user.
     * @param int $userID
     * @param string $title
     * @return int The ID of the newly created chat session.
     */
    public function createSession($userID, $title = "New Chat") {
        $stmt = $this->db->prepare("INSERT INTO chat_sessions (user_id, title) VALUES (?, ?)");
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
     * Adds a preview column for the first user message.
     * @param int $userID
     * @return array An array of chat sessions with their details and first user message preview.
     */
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

    /**
     * Retrieves a specific chat session by its ID.
     * @param int $sessionId
     * @return array|null The chat session details or null if not found.
     */
    public function getSessionById($sessionId) {
        $stmt = $this->db->prepare("SELECT * FROM chat_sessions WHERE id = ?");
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
     * Gets the count of messages in a session.
     * @param int $sessionId
     * @return int Message count.
     */
    public function getMessageCount($sessionId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM chat_messages WHERE session_id = ?");
        $stmt->execute([$sessionId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Gets the total number of chat sessions.
     * @return int Total number of chat sessions.
     */
    public function getTotalSessions() {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM chat_sessions WHERE user_id != 1");
        return $stmt->fetch()['total'];
    }

    /**
     * Gets the total number of chat messages.
     * @return int Total number of chat messages.
     */
    public function getTotalMessages() {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM chat_messages WHERE role = 'user'");
        return $stmt->fetch()['total'];
    }
}
?>
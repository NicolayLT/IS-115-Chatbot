<?php
// User model
class User {
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

/**
 * Create a new user account
 * 
 * @param string $username
 * @param string $email
 * @param string $password (plain text - will be hashed)
 * @return int|false User ID on success, false on failure
 */
    public function create($username, $email, $password)
    {
        try {

            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $this->db->prepare("INSERT INTO users (username, email, password) VALUES (:username, :email, :password)");

            $result = $stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':password' => $hashedPassword
            ]);

            if ($result) {
                return $this->db->lastInsertId();
            }
            
            return false;

        } catch (PDOException $e) {
            // Log the error for debugging
            error_log("User creation failed: " . $e->getMessage());
            
            if ($e->getCode() == 23000) {
                return false; // Duplicate entry
            }
            
            // Re-throw other exceptions
            throw $e;
        }
    }
    
    /**
     * Find user by ID
     * @param int $id
     * @return array|false
     */
    public function findById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Find user by username
     * @param string $username
     * @return array|false
     */
    public function findByUsername($username)
    {
        $stmt = $this->db->prepare("SELECT * FROM users where username = :username");
        $stmt->execute([':username' => $username]);

        return $stmt->fetch();
    }


    /**
     * Find user by email
     * @param string $email
     * @return array|false
     */
    public function findByEmail($email)
    {
        $stmt = $this->db->prepare("SELECT * FROM users where email = :email");
        $stmt->execute([':email' => $email]);

        return $stmt->fetch();
    }


    // Legge til findById metode hvis det trengs


    /**
     * Verify password against stored hash
     * 
     * @param string $password (plain text)
     * @param string $hash (stored hash)
     * @return bool
     */
    public function verifyPassword($password, $hash)
    {
        return password_verify($password, $hash);
    }
    
    /**
     * Check if username exists
     * @param string $username
     * @return bool
     */
    public function usernameExists($username)
    {
        return $this->findByUsername($username) !== false;
    }
    
    /**
     * Check if email exists
     * @param string $email
     * @return bool
     */
    public function emailExists($email)
    {
        return $this->findByEmail($email) !== false;

    }

    /**
     * Update last login timestamp
     * 
     * @param int $userId
     * @return bool
     */
    public function updateLastLogin($userId)
    {
        $stmt = $this->db->prepare("UPDATE users set updated_at = NOW() where id = :id");
        return $stmt->execute([':id' => $userId]);
    }

    public function updatePassword($userId, $newPassword)
    {
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare("UPDATE users SET password = :password WHERE id = :id");
        return $stmt->execute([
            ':password' => $hashedPassword,
            ':id' => $userId
        ]);
    }

    /**
     * Update user preferences
     * @param int $userId
     * @param string $language ('NO' or 'ENG')
     * @param string $theme ('light' or 'dark')
     * @return bool
     */
    public function updatePreferences($userId, $language, $theme)
    {
        $stmt = $this->db->prepare("UPDATE users SET language_preference = :language, theme_preference = :theme WHERE id = :id");
        return $stmt->execute([
            ':language' => $language,
            ':theme' => $theme,
            ':id' => $userId
        ]);
    }

    /**
     * Get all users with optional role filter and pagination
     * @param string $roleFilter 'all', 'admin', or 'user'
     * @param int $limit Number of users per page
     * @param int $offset Starting position
     * @return array
     */
    public function getAllUsers($roleFilter = 'all', $limit = 50, $offset = 0)
    {
        $whereClause = '';
        $params = [];
        
        if ($roleFilter === 'admin' || $roleFilter === 'user') {
            $whereClause = 'WHERE role = :role';
            $params[':role'] = $roleFilter;
        }
        
        $query = "SELECT id, username, email, role, created_at, updated_at FROM users $whereClause ORDER BY id ASC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    /**
     * Get total number of users
     * @return int
     */
    public function getTotalUsers()
    {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
        return (int) $stmt->fetch()['total'];
    }

    /**
     * Get the admin user
     * @return array|false
     */
    public function getAdmin()
    {
        $stmt = $this->db->prepare("SELECT id, username, email, created_at, updated_at FROM users WHERE role = 'admin'");
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Get regular users with their message count, with pagination
     * @param int $limit Number of users per page
     * @param int $offset Starting position
     * @return array
     */
    public function getRegularUsersWithMessageCount($limit = 50, $offset = 0)
    {
        $query = "
            SELECT u.id, u.username, u.email, u.created_at, u.updated_at,
                   COALESCE((
                       SELECT COUNT(*) FROM chat_messages cm
                       JOIN chat_sessions cs ON cm.session_id = cs.id
                       WHERE cs.user_id = u.id AND cm.role = 'user'
                   ), 0) as message_count
            FROM users u
            WHERE u.role = 'user'
            ORDER BY u.id ASC
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
}
?>
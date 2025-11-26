<!-- user model -->
<?php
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
}
?>
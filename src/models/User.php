<?php

class User
{
    private $db;
    
    public function __construct()
    {
        $this->db = getDB();
    }
    
    /**
     * Create a new user
     * @param string $username
     * @param string $email
     * @param string $password
     * @return bool|int Returns user ID on success, false on failure
     */
    public function create($username, $email, $password)
    {
        try {
            // Hash the password
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            
            $sql = "INSERT INTO users (username, email, password) VALUES (:username, :email, :password)";
            $stmt = $this->db->prepare($sql);
            
            $stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':password' => $hashedPassword
            ]);
            
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            // Check for duplicate entry
            if ($e->getCode() == 23000) {
                return false; // Duplicate username or email
            }
            throw $e;
        }
    }
    
    /**
     * Find user by username
     * @param string $username
     * @return array|false
     */
    public function findByUsername($username)
    {
        $sql = "SELECT * FROM users WHERE username = :username LIMIT 1";
        $stmt = $this->db->prepare($sql);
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
        $sql = "SELECT * FROM users WHERE email = :email LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => $email]);
        
        return $stmt->fetch();
    }
    
    /**
     * Find user by ID
     * @param int $id
     * @return array|false
     */
    public function findById($id)
    {
        $sql = "SELECT * FROM users WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        return $stmt->fetch();
    }
    
    /**
     * Verify password
     * @param string $password
     * @param string $hash
     * @return bool
     */
    public function verifyPassword($password, $hash)
    {
        return password_verify($password, $hash);
    }
    
    /**
     * Update last login time
     * @param int $userId
     * @return bool
     */
    public function updateLastLogin($userId)
    {
        $sql = "UPDATE users SET updated_at = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute([':id' => $userId]);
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
}

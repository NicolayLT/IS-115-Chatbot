<?php
/**
 * Database Configuration
 * Update these settings to match your phpMyAdmin database
 */

// Database credentials
define('DB_HOST', 'localhost');      // Usually 'localhost' for XAMPP/WAMP
define('DB_NAME', 'chatbot_db');     // Replace with your database name
define('DB_USER', 'root');           // Default phpMyAdmin username
define('DB_PASS', '');               // Default phpMyAdmin password (usually empty)
define('DB_CHARSET', 'utf8mb4');

/**
 * Get database connection using PDO
 * @return PDO
 */
function getDB() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    
    return $pdo;
}

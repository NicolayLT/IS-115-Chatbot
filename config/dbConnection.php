<?php
// Configures database host, user, password, db name and characterset for PDO (php data object) connection
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'chatbot_db');
define('DB_CHARSET', 'utf8mb4');

/**
 * Establishes a database connection with PDO and returns an instance of the PDO object.
 *
 * ATTR_ERRMODE: Tells PDO to throw exceptions on errors.
 * ATTR_DEFAULT_FETCH_MODE: Sets the default fetch mode so queries return associative arrays.
 * ATTR_EMULATE_PREPARES: Disables PDO's emulated prepared statements, uses MYSQL native statements instead.
 * 
 * Catches any connection errors and terminates the script with an error message.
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
        } catch (PDOException $error) {
            die("Database connection failed " . $error->getMessage());
        }

    }
    return $pdo;
}
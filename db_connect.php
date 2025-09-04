<?php
/**
 * Database Connection File
 * This file establishes a PDO connection to the MySQL database
 * Phase 0E: Database Connection Test
 */

// Include configuration file
require_once 'config.php';

/**
 * Function to establish database connection using PDO
 * @return PDO|null Returns PDO object on success, null on failure
 */
function getDBConnection() {
    try {
        // Create DSN (Data Source Name)
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        
        // PDO options
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];
        
        // Create PDO instance
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        
        return $pdo;
        
    } catch (PDOException $e) {
        // Log error in development mode
        if (isDevelopment()) {
            error_log("Database Connection Error: " . $e->getMessage());
            echo "Database Connection Error: " . $e->getMessage();
        } else {
            echo "A database error occurred. Please try again later.";
        }
        return null;
    }
}

/**
 * Function to check if database exists
 * @return bool Returns true if database exists, false otherwise
 */
function databaseExists() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ];
        
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        
        // Check if database exists
        $stmt = $pdo->prepare("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?");
        $stmt->execute([DB_NAME]);
        
        return $stmt->rowCount() > 0;
        
    } catch (PDOException $e) {
        if (isDevelopment()) {
            error_log("Database Check Error: " . $e->getMessage());
        }
        return false;
    }
}

/**
 * Function to create database if it doesn't exist
 * @return bool Returns true on success, false on failure
 */
function createDatabase() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ];
        
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        
        // Create database
        $sql = "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` 
                CHARACTER SET utf8mb4 
                COLLATE utf8mb4_unicode_ci";
        
        $pdo->exec($sql);
        
        return true;
        
    } catch (PDOException $e) {
        if (isDevelopment()) {
            error_log("Database Creation Error: " . $e->getMessage());
            echo "Database Creation Error: " . $e->getMessage();
        }
        return false;
    }
}

/**
 * Function to test database connection
 * @return array Returns array with connection status and message
 */
function testConnection() {
    $result = [
        'success' => false,
        'message' => '',
        'details' => []
    ];
    
    // First check if database exists
    if (!databaseExists()) {
        $result['details'][] = "Database '" . DB_NAME . "' does not exist. Attempting to create...";
        
        if (createDatabase()) {
            $result['details'][] = "Database '" . DB_NAME . "' created successfully.";
        } else {
            $result['message'] = "Failed to create database.";
            return $result;
        }
    } else {
        $result['details'][] = "Database '" . DB_NAME . "' exists.";
    }
    
    // Test connection
    $pdo = getDBConnection();
    
    if ($pdo !== null) {
        $result['success'] = true;
        $result['message'] = "Database connection successful!";
        
        // Get MySQL version
        $version = $pdo->query('SELECT VERSION()')->fetchColumn();
        $result['details'][] = "MySQL Version: " . $version;
        
        // Check character set
        $charset = $pdo->query("SELECT @@character_set_database")->fetchColumn();
        $result['details'][] = "Database Character Set: " . $charset;
        
        // Check collation
        $collation = $pdo->query("SELECT @@collation_database")->fetchColumn();
        $result['details'][] = "Database Collation: " . $collation;
        
    } else {
        $result['message'] = "Failed to connect to database.";
    }
    
    return $result;
}

/**
 * Function to execute SQL file
 * @param string $filepath Path to SQL file
 * @return array Returns array with execution status and message
 */
function executeSQLFile($filepath) {
    $result = [
        'success' => false,
        'message' => '',
        'details' => []
    ];
    
    if (!file_exists($filepath)) {
        $result['message'] = "SQL file not found: " . $filepath;
        return $result;
    }
    
    $pdo = getDBConnection();
    
    if ($pdo === null) {
        $result['message'] = "Failed to connect to database.";
        return $result;
    }
    
    try {
        // Read SQL file
        $sql = file_get_contents($filepath);
        
        // Remove comments and split into individual statements
        $sql = preg_replace('/^--.*$/m', '', $sql);
        $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);
        
        // Split by semicolon but not within strings
        $statements = preg_split('/;(?=(?:[^\'"]|\'[^\']*\'|"[^"]*")*$)/', $sql);
        
        $executed = 0;
        $errors = 0;
        
        foreach ($statements as $statement) {
            $statement = trim($statement);
            
            if (!empty($statement)) {
                try {
                    $pdo->exec($statement);
                    $executed++;
                } catch (PDOException $e) {
                    $errors++;
                    $result['details'][] = "Error executing statement: " . $e->getMessage();
                }
            }
        }
        
        if ($errors === 0) {
            $result['success'] = true;
            $result['message'] = "SQL file executed successfully. $executed statements executed.";
        } else {
            $result['success'] = false;
            $result['message'] = "SQL file executed with $errors errors. $executed statements executed successfully.";
        }
        
    } catch (Exception $e) {
        $result['message'] = "Error executing SQL file: " . $e->getMessage();
    }
    
    return $result;
}

/**
 * Function to check if tables exist
 * @param array $tables Array of table names to check
 * @return array Returns array with table existence status
 */
function checkTables($tables = ['grades', 'users', 'subjects']) {
    $result = [
        'all_exist' => true,
        'tables' => []
    ];
    
    $pdo = getDBConnection();
    
    if ($pdo === null) {
        $result['all_exist'] = false;
        $result['error'] = "Failed to connect to database.";
        return $result;
    }
    
    try {
        foreach ($tables as $table) {
            // Use query instead of prepare for SHOW TABLES LIKE
            $stmt = $pdo->query("SHOW TABLES LIKE '" . $table . "'");
            
            $exists = $stmt !== false && $stmt->rowCount() > 0;
            $result['tables'][$table] = $exists;
            
            if (!$exists) {
                $result['all_exist'] = false;
            }
        }
    } catch (PDOException $e) {
        $result['all_exist'] = false;
        $result['error'] = "Error checking tables: " . $e->getMessage();
    }
    
    return $result;
}

// Global PDO instance (optional, for convenience)
$db = null;

// Create global $pdo variable for immediate use
$pdo = getDBConnection();

// Ensure $pdo is always defined (even if null)
if (!isset($pdo)) {
    $pdo = null;
}

/**
 * Function to get global database instance
 * @return PDO|null Returns global PDO instance
 */
function getDB() {
    global $db;
    
    if ($db === null) {
        $db = getDBConnection();
    }
    
    return $db;
}

?>
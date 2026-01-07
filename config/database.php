<?php
class Database {
    private static $connection = null;
    
    public static function getConnection() {
        if (self::$connection === null) {
            try {
                $host = getenv('DB_HOST') ?: 'localhost';
                $dbname = getenv('DB_NAME') ?: 'aiart';
                $username = getenv('DB_USER') ?: 'root';
                $password = getenv('DB_PASS') ?: '';
                
                self::$connection = new PDO(
                    "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                    $username,
                    $password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
                
            } catch (PDOException $e) {
                error_log('Database connection failed: ' . $e->getMessage());
                
                if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
                    die('Database connection error: ' . $e->getMessage());
                } else {
                    die('System maintenance in progress. Please try again later.');
                }
            }
        }
        return self::$connection;
    }
    
    /**
     * Test database connection
     */
    public static function testConnection() {
        try {
            $conn = self::getConnection();
            $stmt = $conn->query("SELECT 1 as test");
            $result = $stmt->fetch();
            return $result['test'] == 1;
        } catch (Exception $e) {
            return false;
        }
    }
    
    public static function getStats() {
        $conn = self::getConnection();
        
        $stats = [];        
        $tables = ['user_sessions', 'page_events', 'art_interactions', 'generated_arts'];
        foreach ($tables as $table) {
            try {
                $stmt = $conn->query("SELECT COUNT(*) as count FROM $table");
                $stats[$table] = $stmt->fetch()['count'];
            } catch (Exception $e) {
                $stats[$table] = 'Error';
            }
        }
        
        return $stats;
    }
}

/**
 * Helper function for quick database access
 */
function db() {
    return Database::getConnection();
}

// Test connection on include (for debugging)
if (defined('DB_TEST_ON_LOAD') && DB_TEST_ON_LOAD === true) {
    if (!Database::testConnection()) {
        die('Database connection test failed. Check your credentials in config/database.php');
    }
}



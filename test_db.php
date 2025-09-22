<?php
declare(strict_types=1);

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Load config
$config = require __DIR__ . '/config/config.php';

// Test database connection
try {
    $pdo = new PDO(
        $config['dsn'],
        $config['user'],
        $config['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    
    echo "✅ Successfully connected to the database.\n";
    
    // Check if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Users table exists.\n";
        
        // Count users
        $count = $pdo->query("SELECT COUNT(*) as count FROM users")->fetch()['count'];
        echo "ℹ️ Found $count users in the database.\n";
    } else {
        echo "❌ Users table does not exist.\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
    echo "DSN: " . $config['dsn'] . "\n";
    echo "User: " . $config['user'] . "\n";
}

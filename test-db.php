<?php
// Test database connection
try {
    require_once __DIR__ . '/lib/db.php';
     = db();
    echo "Database connection successful!\n";
    echo "Database version: " . ->getAttribute(PDO::ATTR_SERVER_VERSION) . "\n";
    
    // Test query
     = ->query("SELECT 1+1 AS result");
     = ->fetch(PDO::FETCH_ASSOC);
    echo "Test query result: " . ['result'] . "\n";
    
} catch (PDOException ) {
    echo "Database connection failed: " . ->getMessage() . "\n";
    echo "Error code: " . ->getCode() . "\n";
    echo "Error info: " . print_r(->errorInfo ?? [], true) . "\n";
}

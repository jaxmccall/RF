<?php

// List of API directories to process
$apiDirs = [
    'api/user',
    'api/admin',
    'api/auth',
    'api/public'
];

// Process each PHP file in the API directories
foreach ($apiDirs as $dir) {
    $files = glob(__DIR__ . "/$dir/*.php");
    
    foreach ($files as $file) {
        $content = file_get_contents($file);
        
        // Remove CSRF related lines
        $content = str_replace("require_once __DIR__ . '/../../lib/csrf_origin.php';", '', $content);
        $content = str_replace("ensure_same_site_origin_or_419();", '', $content);
        
        // Remove duplicate bootstrap includes
        $content = preg_replace("/require_once __DIR__ \\. '\\/\\.\\.\\/\\.\\.\\/lib\\/bootstrap\\.php';\s+require_once __DIR__ \\. '\\/\\.\\.\\/\\.\\.\\/lib\\/bootstrap\\.php';/", 
                               "require_once __DIR__ . '/../../lib/bootstrap.php';", $content);
        
        file_put_contents($file, $content);
        echo "Processed: $file\n";
    }
}

echo "CSRF checks have been removed from all API endpoints.\n";

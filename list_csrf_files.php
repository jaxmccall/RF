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
        
        if (strpos($content, 'csrf_origin.php') !== false || 
            strpos($content, 'ensure_same_site_origin_or_419') !== false) {
            echo "Needs update: $file\n";
        }
    }
}

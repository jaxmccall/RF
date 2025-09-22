<?php
/**
 * Front Controller for RevoFunds API
 * 
 * This file handles all incoming requests and routes them to the appropriate handlers.
 */

declare(strict_types=1);

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', '0'); // Don't show errors to users
ini_set('log_errors', '1');

// Define application constants
define('APP_ROOT', __DIR__);
define('APP_ENV', getenv('APP_ENV') ?: 'production');

// Set timezone
date_default_timezone_set('UTC');

// Custom error handler
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    // Log the error
    error_log(sprintf(
        '[%s] Error %s: %s in %s on line %d',
        date('Y-m-d H:i:s'),
        $errno,
        $errstr,
        $errfile,
        $errline
    ));
    
    // Don't execute PHP internal error handler
    return true;
});

// Handle exceptions
set_exception_handler(function(Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    
    $response = [
        'error' => 'Internal Server Error',
        'message' => APP_ENV === 'development' ? $e->getMessage() : 'An error occurred',
        'code' => $e->getCode() ?: 500,
    ];
    
    if (APP_ENV === 'development') {
        $response['file'] = $e->getFile();
        $response['line'] = $e->getLine();
        $response['trace'] = $e->getTraceAsString();
    }
    
    echo json_encode($response);
    exit;
});

// Load environment variables
if (file_exists(APP_ROOT . '/.env')) {
    $env = parse_ini_file(APP_ROOT . '/.env');
    foreach ($env as $key => $value) {
        putenv("$key=$value");
        $_ENV[$key] = $value;
    }
}

// Get the request path and method
$request_uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$request_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Remove base path if running in a subdirectory
$base_path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
if ($base_path !== '/') {
    $request_uri = preg_replace('#^' . preg_quote($base_path, '#') . '#', '', $request_uri);
}

// Remove leading/trailing slashes and normalize path
$request_uri = '/' . trim($request_uri, '/');

// Define API routes
$routes = [
    // Auth routes
    'POST /api/auth/login' => 'api/auth/login.php',
    'POST /api/auth/register' => 'api/auth/register.php',
    'POST /api/auth/logout' => 'api/auth/logout.php',
    'GET /api/auth/me' => 'api/auth/me.php',
    
    // User routes
    'GET /api/users' => 'api/users/index.php',
    'POST /api/users' => 'api/users/create.php',
    'GET /api/users/{id}' => 'api/users/show.php',
    'PUT /api/users/{id}' => 'api/users/update.php',
    'DELETE /api/users/{id}' => 'api/users/delete.php',
    
    // Add more routes here...
];

// Find matching route
$matched = false;
$route_found = false;

foreach ($routes as $route => $file) {
    list($method, $path) = explode(' ', $route . ' ');
    $path = rtrim($path);
    
    // Check if method matches
    if ($method !== $request_method) {
        continue;
    }
    
    // Convert route pattern to regex
    $pattern = '#^' . preg_replace('/\{([^\/]+)\}/', '(?P<$1>[^\/]+)', $path) . '$#';
    
    // Check if route matches
    if (preg_match($pattern, $request_uri, $matches)) {
        $route_found = true;
        $file_path = APP_ROOT . '/' . $file;
        
        if (file_exists($file_path)) {
            // Extract route parameters
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            
            // Include the route handler
            require $file_path;
            $matched = true;
            break;
        }
    }
}

// Handle OPTIONS requests for CORS preflight
if ($request_method === 'OPTIONS') {
    header('HTTP/1.1 204 No Content');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Max-Age: 86400'); // 24 hours
    exit;
}

// Handle 404 Not Found
if (!$matched) {
    if ($route_found) {
        // Route exists but method not allowed
        header('HTTP/1.1 405 Method Not Allowed');
        header('Allow: ' . implode(', ', array_unique(array_map(
            function($r) { return explode(' ', $r)[0]; },
            array_keys($routes)
        ))));
    } else {
        // Route not found
        header('HTTP/1.1 404 Not Found');
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'error' => $route_found ? 'Method Not Allowed' : 'Not Found',
        'message' => $route_found 
            ? 'The requested method is not allowed for this resource' 
            : 'The requested resource was not found',
        'code' => $route_found ? 405 : 404,
        'path' => $request_uri,
        'method' => $request_method
    ]);
    exit;
}
}

// If no route matched, try to serve the file directly
if (!$matched) {
    $file_path = APP_ROOT . '/' . $request_uri;
    
    // If it's a directory, look for index.html/index.php
    if (is_dir($file_path)) {
        if (file_exists($file_path . '/index.html')) {
            readfile($file_path . '/index.html');
            exit;
        } elseif (file_exists($file_path . '/index.php')) {
            require $file_path . '/index.php';
            exit;
        }
    }
    // If it's a file, serve it
    elseif (file_exists($file_path)) {
        $mime_types = [
            'txt' => 'text/plain',
            'html' => 'text/html',
            'css' => 'text/css',
            'js' => 'application/javascript',
            'json' => 'application/json',
            'xml' => 'application/xml',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'eot' => 'application/vnd.ms-fontobject',
        ];
        
        $ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
        if (isset($mime_types[$ext])) {
            header('Content-Type: ' . $mime_types[$ext]);
        }
        
        readfile($file_path);
        exit;
    }
    // Otherwise, return a 404 response
    else {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode([
            'ok' => false,
            'error' => 'Not Found',
            'code' => 404,
            'path' => $request_uri
        ]);
        exit;
    }
}

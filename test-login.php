<?php
declare(strict_types=1);

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Test login credentials
$testData = [
    'email' => 'adminericiksls@revofunds.local',
    'password' => 'your-password-here',  // Replace with actual password
    'remember' => true
];

// Initialize cURL
$ch = curl_init('http://localhost/000/api/auth/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($testData));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept: application/json'
]);

// Execute the request
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

// Output the result
echo "HTTP Status: $httpCode\n";
echo "Response: \n";
print_r(json_decode($response, true));

// Check for errors
if (curl_errno($ch)) {
    echo 'cURL Error: ' . curl_error($ch);
}

curl_close($ch);

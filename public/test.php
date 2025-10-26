<?php
require_once '../vendor/autoload.php';

use App\AuthManager;

$authManager = new AuthManager();

// Test registration
$result = $authManager->register('Test User', 'test@example.com', 'password123');

if ($result['success']) {
    echo "Registration successful!<br>";
    echo "User ID: " . $result['user']['id'] . "<br>";
    echo "User Name: " . $result['user']['name'] . "<br>";
    echo "User Email: " . $result['user']['email'] . "<br>";
} else {
    echo "Registration failed: " . $result['message'];
}
<?php
// Copy this file to config.php and fill in your own values.
// Never upload config.php to GitHub.

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'university_hall_db');

// Hall & System Details
define('HALL_NAME', 'OPOKU WARE II HALL');
define('INSTITUTION_NAME', 'USTED');
define('HALL_CAMPUS', 'USTED-KUMASI');
define('HALL_LOGO_URL', 'assets/logo.jpg');
define('HALL_MOTTO', 'Service and Excellence');
define('ADMIN_PASSCODE', 'YOUR_ADMIN_PASSCODE');

// Hubtel Mode: 'log' (local file log), 'sandbox' (Hubtel sandbox), or 'live' (Hubtel production)
define('HUBTEL_MODE', 'sandbox');

// Hubtel API Credentials (Basic Auth: API ID + API Key / Secret Key)
define('HUBTEL_API_ID', 'YOUR_HUBTEL_API_ID');
define('HUBTEL_API_KEY', 'YOUR_HUBTEL_API_KEY');

// Hubtel Collection Account & URLs
define('HUBTEL_COLLECTION_ACCOUNT', 'YOUR_COLLECTION_ACCOUNT_NUMBER');
define('HUBTEL_CALLBACK_URL', 'https://your-public-tunnel-url/hubtel_callback.php');
define('HUBTEL_RETURN_URL', 'http://localhost/hall_booking_system/payment_callback.php');

// Hubtel SMS Sender ID (up to 11 characters)
define('HUBTEL_SMS_SENDER_ID', 'OWIIHALL');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

function get_db(): mysqli {
    global $conn;
    if (!($conn instanceof mysqli) || $conn->connect_errno) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conn->set_charset("utf8mb4");
    }
    return $conn;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
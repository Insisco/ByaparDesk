<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration for LOCALHOST (XAMPP/WAMP)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');              // ✅ Default XAMPP username
define('DB_PASS', '');                  // ✅ Default XAMPP password (empty)
define('DB_NAME', 'shopkeeper_db');        // ✅ Your database name

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error . 
        "<br><br>Please check:<br>" .
        "1. XAMPP/WAMP is running<br>" .
        "2. MySQL service is started<br>" .
        "3. Database '" . DB_NAME . "' exists in phpMyAdmin<br>" .
        "4. Username: " . DB_USER);
}

// Set charset
$conn->set_charset("utf8mb4");

// Helper function - Require login
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        // Get the correct base path
        $currentPath = $_SERVER['SCRIPT_NAME'];
        $baseUrl = '';
        
        // If we're in a subdirectory (like /pages/), go up one level
        if (strpos($currentPath, '/pages/') !== false) {
            $baseUrl = '../';
        }
        
        header("Location: " . $baseUrl . "index.php");
        exit();
    }
}

// Helper function - Format currency
function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

// Helper function - Get shop name
function getShopName() {
    return isset($_SESSION['shop_name']) ? $_SESSION['shop_name'] : 'Shop';
}

// Set timezone
date_default_timezone_set('Asia/Kathmandu');
?>
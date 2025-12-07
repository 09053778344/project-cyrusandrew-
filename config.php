<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting settings
error_reporting(E_ALL);

// Set error display based on environment
if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_ADDR'] === '127.0.0.1') {
    // Development environment
    ini_set('display_errors', 1);
} else {
    // Production environment
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/error_log.txt');
}

// Initialize customer email in session if not set
if (!isset($_SESSION['customer_email'])) {
    $_SESSION['customer_email'] = 'unset';
}



?>
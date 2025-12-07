<?php


// Include config first to handle session properly
include('config.php');

// Clear all session variables
$_SESSION = array();

// If you're using session cookies, delete the session cookie as well
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finally, destroy the session
session_destroy();

// Clear any browser cache for the back button issue
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Redirect to login page
header("Location: login.php");
exit();

// session_start();

// session_destroy();

// echo "<script>window.open('login.php','_self')</script>";

// include('config.php');

?>

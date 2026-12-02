<?php
session_start();

// Destroy all session data
session_destroy();

// Also clear session cookie if it exists
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Redirect to login page
header("Location: login.php");
exit();
?>
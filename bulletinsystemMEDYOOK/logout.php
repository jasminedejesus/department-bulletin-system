<?php
// Start the session to access current session data
session_start();

// Destroy all session data
$_SESSION = array();

// If session cookie is used, clear it
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 42000, '/');
}

// Destroy the session
session_destroy();

// Redirect to the index page
header("Location: index.php");
exit();
?>
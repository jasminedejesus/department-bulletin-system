<?php
session_start();
require_once("connections.php");

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Get the last reset time from the request
$data = json_decode(file_get_contents('php://input'), true);
$lastReset = isset($data['lastReset']) ? $data['lastReset'] : null;

if ($lastReset) {
    // Update the last_login time in the session to the reset time
    $_SESSION['last_login'] = date('Y-m-d H:i:s', strtotime($lastReset));
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid reset time']);
}
?> 
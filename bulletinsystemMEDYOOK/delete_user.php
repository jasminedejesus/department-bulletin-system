<?php
session_start();
require_once("connections.php");

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

// Check if user_id is provided
if (!isset($data['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'User ID is required']);
    exit();
}

$connections = getDBConnection();

// Sanitize input
$user_id = mysqli_real_escape_string($connections, $data['user_id']);

// Don't allow deleting your own account
if ($user_id == $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'error' => 'Cannot delete your own account']);
    exit();
}

// Delete user
$query = "DELETE FROM users_tbl WHERE user_id = '$user_id'";

if (mysqli_query($connections, $query)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => mysqli_error($connections)]);
}

mysqli_close($connections);
?> 
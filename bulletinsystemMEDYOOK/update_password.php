<?php
session_start();
require_once("connections.php");

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

$connections = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get form data
$current_password = trim($_POST['current_password']);
$new_password = trim($_POST['new_password']);
$confirm_password = trim($_POST['confirm_password']);

// Validate inputs
if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
    echo json_encode(['success' => false, 'error' => 'All fields are required']);
    exit();
}

if ($new_password !== $confirm_password) {
    echo json_encode(['success' => false, 'error' => 'New passwords do not match']);
    exit();
}

// Verify current password
$verify_query = "SELECT password FROM users_tbl WHERE user_id = ?";
$stmt = mysqli_prepare($connections, $verify_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if ($current_password !== $user['password']) {
    echo json_encode(['success' => false, 'error' => 'Current password is incorrect']);
    exit();
}

// Update password
$update_query = "UPDATE users_tbl SET password = ? WHERE user_id = ?";
$stmt = mysqli_prepare($connections, $update_query);
mysqli_stmt_bind_param($stmt, "si", $new_password, $user_id);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to update password']);
}

mysqli_close($connections); 
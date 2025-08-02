Can't create, edit, or upload … If your storage is full for 2+ years, your files may be deleted from Drive and Gmail.
<?php
session_start();
require_once("connections.php");

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

$connections = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get form data
$full_name = trim($_POST['full_name']);
$email = trim($_POST['email']);
$new_password = trim($_POST['new_password']);

// Validate inputs
if (empty($full_name) || empty($email)) {
    echo json_encode(['success' => false, 'error' => 'Name and email are required']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => 'Invalid email format']);
    exit();
}

// Check if email already exists (excluding current user)
$email_check_query = "SELECT user_id FROM users_tbl WHERE email = ? AND user_id != ?";
$stmt = mysqli_prepare($connections, $email_check_query);
mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {
    echo json_encode(['success' => false, 'error' => 'Email already exists']);
    exit();
}

// Start transaction
mysqli_begin_transaction($connections);

try {
    // Update basic info
    $update_query = "UPDATE users_tbl SET full_name = ?, email = ? WHERE user_id = ?";
    $stmt = mysqli_prepare($connections, $update_query);
    mysqli_stmt_bind_param($stmt, "ssi", $full_name, $email, $user_id);
    mysqli_stmt_execute($stmt);

    // Update password if provided
    if (!empty($new_password)) {
        $password_query = "UPDATE users_tbl SET password = ? WHERE user_id = ?";
        $stmt = mysqli_prepare($connections, $password_query);
        mysqli_stmt_bind_param($stmt, "si", $new_password, $user_id);
        mysqli_stmt_execute($stmt);
    }

    // Commit transaction
    mysqli_commit($connections);
    
    // Update session data
    $_SESSION['full_name'] = $full_name;
    $_SESSION['email'] = $email;

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    // Rollback on error
    mysqli_rollback($connections);
    echo json_encode(['success' => false, 'error' => 'Failed to update profile: ' . $e->getMessage()]);
}

mysqli_close($connections);
?> 

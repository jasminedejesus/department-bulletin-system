Can't create, edit, or upload … If your storage is full for 2+ years, your files may be deleted from Drive and Gmail.
<?php
session_start();
require_once("connections.php");

// Set header for JSON response
header('Content-Type: application/json');

// Check if user is logged in and is a professor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'professor') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$connections = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get form data
$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$new_password = trim($_POST['new_password'] ?? ''); // Optional

// Validate required fields
if (empty($full_name) || empty($email)) {
    echo json_encode(['success' => false, 'error' => 'Name and email are required']);
    exit();
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => 'Invalid email format']);
    exit();
}

// Check if email is already used by another user
$email_check_query = "SELECT user_id FROM users_tbl WHERE email = ? AND user_id != ?";
$check_stmt = $connections->prepare($email_check_query);
$check_stmt->bind_param("si", $email, $user_id);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(['success' => false, 'error' => 'Email already exists']);
    exit();
}

// Begin transaction
mysqli_begin_transaction($connections);

try {
    // Update name and email
    $update_query = "UPDATE users_tbl SET full_name = ?, email = ? WHERE user_id = ?";
    $update_stmt = $connections->prepare($update_query);
    $update_stmt->bind_param("ssi", $full_name, $email, $user_id);
    $update_stmt->execute();

    // Update password if provided
    if (!empty($new_password)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $password_query = "UPDATE users_tbl SET password = ? WHERE user_id = ?";
        $password_stmt = $connections->prepare($password_query);
        $password_stmt->bind_param("si", $hashed_password, $user_id);
        $password_stmt->execute();
        $password_stmt->close();
    }

    // Commit changes
    mysqli_commit($connections);

    // Update session
    $_SESSION['full_name'] = $full_name;
    $_SESSION['email'] = $email;

    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);

} catch (Exception $e) {
    mysqli_rollback($connections);
    echo json_encode(['success' => false, 'error' => 'Update failed: ' . $e->getMessage()]);
} finally {
    if (isset($check_stmt)) $check_stmt->close();
    if (isset($update_stmt)) $update_stmt->close();
    mysqli_close($connections);
}
?>
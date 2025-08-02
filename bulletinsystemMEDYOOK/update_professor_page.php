<?php
require_once("connections.php");
session_start();

// Set header for JSON response
header('Content-Type: application/json');

// Check if user is logged in and is a professor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'professor') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$connections = getDBConnection();

try {
    // Get form data
    $user_id = $_SESSION['user_id'];
    $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : null;
    $email = isset($_POST['email']) ? trim($_POST['email']) : null;

    // Validate required fields
    if (!$full_name || !$email) {
        throw new Exception('Required fields must be filled');
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }

    // Check if email exists for other users
    $check_query = "SELECT user_id FROM users_tbl WHERE email = ? AND user_id != ?";
    $check_stmt = $connections->prepare($check_query);
    $check_stmt->bind_param("si", $email, $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        throw new Exception('Email already exists for another user');
    }

    // Update user profile
    $update_query = "UPDATE users_tbl SET full_name = ?, email = ? WHERE user_id = ?";
    $update_stmt = $connections->prepare($update_query);
    $update_stmt->bind_param("ssi", $full_name, $email, $user_id);
    
    if ($update_stmt->execute()) {
        // Update session variables
        $_SESSION['full_name'] = $full_name;
        $_SESSION['email'] = $email;
        
        echo json_encode(['success' => true]);
    } else {
        throw new Exception('Error updating profile');
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} finally {
    if (isset($check_stmt)) $check_stmt->close();
    if (isset($update_stmt)) $update_stmt->close();
    if (isset($connections)) mysqli_close($connections);
}
?> 
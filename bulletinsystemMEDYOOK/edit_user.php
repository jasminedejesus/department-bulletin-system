<?php
require_once("connections.php");
session_start();

// Set header for JSON response
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$connections = getDBConnection();

try {
    // Get form data
    $user_id = isset($_POST['user_id']) ? $_POST['user_id'] : null;
    $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : null;
    $email = isset($_POST['email']) ? trim($_POST['email']) : null;
    $password = isset($_POST['password']) && $_POST['password'] !== '' ? $_POST['password'] : null;
    $role = isset($_POST['role']) ? trim($_POST['role']) : null;
    $department_id = isset($_POST['department_id']) && $_POST['department_id'] !== '' ? $_POST['department_id'] : null;

    // Validate required fields
    if (!$user_id || !$full_name || !$email || !$role) {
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

    // Build update query based on whether password is being updated
    if ($password) {
        $query = "UPDATE users_tbl SET full_name = ?, email = ?, password = ?, role = ?, department_id = ? WHERE user_id = ?";
        $stmt = $connections->prepare($query);
        $stmt->bind_param("ssssii", $full_name, $email, $password, $role, $department_id, $user_id);
    } else {
        $query = "UPDATE users_tbl SET full_name = ?, email = ?, role = ?, department_id = ? WHERE user_id = ?";
        $stmt = $connections->prepare($query);
        $stmt->bind_param("sssii", $full_name, $email, $role, $department_id, $user_id);
    }

    if ($stmt->execute()) {
        // Fetch updated user data including department name
        $select_query = "SELECT u.*, d.department_name 
                        FROM users_tbl u 
                        LEFT JOIN departments_tbl d ON u.department_id = d.department_id 
                        WHERE u.user_id = ?";
        $select_stmt = $connections->prepare($select_query);
        $select_stmt->bind_param("i", $user_id);
        $select_stmt->execute();
        $updated_user = $select_stmt->get_result()->fetch_assoc();
        
        // Remove password from response
        unset($updated_user['password']);

        echo json_encode([
            'success' => true,
            'message' => 'User updated successfully',
            'user' => $updated_user
        ]);
    } else {
        throw new Exception("Error updating user: " . $stmt->error);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($check_stmt)) $check_stmt->close();
    if (isset($select_stmt)) $select_stmt->close();
    $connections->close();
}
?> 
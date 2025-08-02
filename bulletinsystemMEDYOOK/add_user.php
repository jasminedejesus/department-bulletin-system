<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log everything for debugging
$log_file = "user_add_log.txt";
file_put_contents($log_file, "Request received at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
file_put_contents($log_file, "POST data: " . print_r($_POST, true) . "\n", FILE_APPEND);

require_once("connections.php");
session_start();

// Set header for JSON response
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    error_log("Unauthorized access attempt in add_user.php - User ID: " . ($_SESSION['user_id'] ?? 'Not set') . ", Role: " . ($_SESSION['role'] ?? 'Not set'));
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$connections = getDBConnection();

try {
    // Get form data
    $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : null;
    $email = isset($_POST['email']) ? trim($_POST['email']) : null;
    $password = isset($_POST['password']) ? $_POST['password'] : null;
    $role = isset($_POST['role']) ? trim($_POST['role']) : null;
    $department_id = isset($_POST['department_id']) && $_POST['department_id'] !== '' ? $_POST['department_id'] : null;

    // Validate required fields
    if (!$full_name || !$email || !$password || !$role) {
        throw new Exception('All required fields must be filled');
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }

    // Check if email already exists
    $check_query = "SELECT user_id FROM users_tbl WHERE email = ?";
    $check_stmt = $connections->prepare($check_query);
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        throw new Exception('Email already exists');
    }

    // Prepare insert query
    $query = "INSERT INTO users_tbl (full_name, email, password, role, department_id) VALUES (?, ?, ?, ?, ?)";
    $stmt = $connections->prepare($query);
    $stmt->bind_param("ssssi", $full_name, $email, $password, $role, $department_id);

    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;
        echo json_encode([
            'success' => true,
            'message' => 'User added successfully',
            'user' => [
                'user_id' => $user_id,
                'full_name' => $full_name,
                'email' => $email,
                'role' => $role,
                'department_id' => $department_id
            ]
        ]);
    } else {
        throw new Exception("Error adding user: " . $stmt->error);
    }

} catch (Exception $e) {
    // Log error
    file_put_contents($log_file, "Error: " . $e->getMessage() . "\n", FILE_APPEND);
    
    // Return error response
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($check_stmt)) $check_stmt->close();
    $connections->close();
    file_put_contents($log_file, "Request completed\n\n", FILE_APPEND);
}
?>
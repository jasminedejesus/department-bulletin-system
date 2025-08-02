<?php
require_once("connections.php");
session_start();

// Set header for JSON response
header('Content-Type: application/json');

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log the request
error_log("get_users.php called at " . date('Y-m-d H:i:s'));

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    error_log("Unauthorized access: user_id=" . ($_SESSION['user_id'] ?? 'not set') . ", role=" . ($_SESSION['role'] ?? 'not set'));
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

try {
    $connections = getDBConnection();
    
    // Join with departments table to get department names
    $query = "SELECT u.*, d.department_name 
              FROM users_tbl u 
              LEFT JOIN departments_tbl d ON u.department_id = d.department_id 
              ORDER BY u.date_created DESC";
              
    $result = $connections->query($query);
    
    if (!$result) {
        throw new Exception("Error fetching users: " . $connections->error);
    }
    
    $users = [];
    while ($row = $result->fetch_assoc()) {
        // Don't include password in the response
        unset($row['password']);
        $users[] = $row;
    }
    
    echo json_encode($users);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
} finally {
    $connections->close();
}
?> 
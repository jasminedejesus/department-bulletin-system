<?php
require_once("connections.php");
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

// Check if department_id is provided
if (!isset($data['department_id'])) {
    echo json_encode(['success' => false, 'error' => 'Department ID is required']);
    exit();
}

$connections = getDBConnection();

// Sanitize input
$department_id = mysqli_real_escape_string($connections, $data['department_id']);

// Check if department has associated users
$check_query = "SELECT COUNT(*) as user_count FROM users_tbl WHERE department_id = '$department_id'";
$check_result = mysqli_query($connections, $check_query);
$row = mysqli_fetch_assoc($check_result);

if ($row['user_count'] > 0) {
    echo json_encode(['success' => false, 'error' => 'Cannot delete department with associated users']);
    exit();
}

// Delete department
$query = "DELETE FROM departments_tbl WHERE department_id = '$department_id'";

if (mysqli_query($connections, $query)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => mysqli_error($connections)]);
}

mysqli_close($connections);
?> 
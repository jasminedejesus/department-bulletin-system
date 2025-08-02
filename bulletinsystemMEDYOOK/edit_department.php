<?php
require_once("connections.php");
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

// Check if all required fields are present
if (!isset($_POST['department_id']) || !isset($_POST['department_name']) || !isset($_POST['description'])) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit();
}

$connections = getDBConnection();

// Sanitize inputs
$department_id = mysqli_real_escape_string($connections, $_POST['department_id']);
$department_name = mysqli_real_escape_string($connections, $_POST['department_name']);
$description = mysqli_real_escape_string($connections, $_POST['description']);

// Check if department name already exists for other departments
$check_query = "SELECT department_name FROM departments_tbl 
                WHERE department_name = '$department_name' 
                AND department_id != '$department_id'";
$check_result = mysqli_query($connections, $check_query);

if (mysqli_num_rows($check_result) > 0) {
    echo json_encode(['success' => false, 'error' => 'Department name already exists']);
    exit();
}

// Update department
$query = "UPDATE departments_tbl SET 
            department_name = '$department_name',
            description = '$description'
          WHERE department_id = '$department_id'";

if (mysqli_query($connections, $query)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => mysqli_error($connections)]);
}

mysqli_close($connections);
?> 
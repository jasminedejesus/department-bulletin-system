<?php
require_once("connections.php");
session_start();

// Set JSON header first to ensure proper content type
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

try {
    // Check if all required fields are present
    if (!isset($_POST['department_name']) || !isset($_POST['description'])) {
        throw new Exception('Missing required fields');
    }

    $connections = getDBConnection();

    // Sanitize inputs
    $department_name = mysqli_real_escape_string($connections, $_POST['department_name']);
    $description = mysqli_real_escape_string($connections, $_POST['description']);

    // Check if department name already exists
    $check_query = "SELECT department_name FROM departments_tbl WHERE department_name = '$department_name'";
    $check_result = mysqli_query($connections, $check_query);

    if (!$check_result) {
        throw new Exception('Database error: ' . mysqli_error($connections));
    }

    if (mysqli_num_rows($check_result) > 0) {
        throw new Exception('Department name already exists');
    }

    // Insert new department
    $query = "INSERT INTO departments_tbl (department_name, description) 
              VALUES ('$department_name', '$description')";

    if (!mysqli_query($connections, $query)) {
        throw new Exception('Error inserting department: ' . mysqli_error($connections));
    }

    echo json_encode([
        'success' => true,
        'department_id' => mysqli_insert_id($connections)
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} finally {
    if (isset($connections)) {
        mysqli_close($connections);
    }
}
?> 
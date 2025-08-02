<?php
require_once("connections.php");
session_start();

// Set JSON header first to ensure proper content type
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

try {
    $connections = getDBConnection();

    // Get all departments
    $query = "SELECT 
                department_id,
                department_name,
                description
              FROM departments_tbl 
              ORDER BY department_name ASC";

    $result = mysqli_query($connections, $query);

    if (!$result) {
        throw new Exception('Database error: ' . mysqli_error($connections));
    }

    $departments = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $departments[] = [
            'department_id' => $row['department_id'],
            'department_name' => htmlspecialchars($row['department_name']),
            'description' => htmlspecialchars($row['description'])
        ];
    }

    // Return JSON response
    echo json_encode($departments);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
} finally {
    if (isset($connections)) {
        mysqli_close($connections);
    }
}
?> 
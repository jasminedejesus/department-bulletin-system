<?php
// Buffer all output
ob_start();

// Disable error reporting for production
error_reporting(0);
ini_set('display_errors', 0);

try {
    require_once("connections.php");
    
    // Set JSON header
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
    
    session_start();
    
    // Get department ID from URL parameter
    $department_id = isset($_GET['department_id']) ? intval($_GET['department_id']) : 0;
    
    if (!$department_id) {
        throw new Exception('Invalid department ID');
    }
    
    $connections = getDBConnection();
    if (!$connections) {
        throw new Exception('Database connection failed');
    }
    
    // Set charset
    mysqli_set_charset($connections, 'utf8mb4');
    
    // Get tags
    $query = "SELECT tag_id, tag_name FROM tags_tbl WHERE department_id = ?";
    $stmt = mysqli_prepare($connections, $query);
    
    if (!$stmt) {
        throw new Exception('Failed to prepare statement');
    }
    
    mysqli_stmt_bind_param($stmt, "i", $department_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to execute query');
    }
    
    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        throw new Exception('Failed to get results');
    }
    
    $tags = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $tags[] = [
            'tag_id' => intval($row['tag_id']),
            'tag_name' => $row['tag_name']
        ];
    }
    
    // Clear any output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Output JSON
    echo json_encode($tags);
    
} catch (Exception $e) {
    // Clear any output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Set headers again in case they were cleared
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
    
} finally {
    if (isset($stmt)) {
        mysqli_stmt_close($stmt);
    }
    if (isset($connections) && $connections) {
        mysqli_close($connections);
    }
    
    // End output buffering if still active
    while (ob_get_level()) {
        ob_end_clean();
    }
    exit();
}
?> 
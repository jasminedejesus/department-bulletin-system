<?php
// Buffer all output
ob_start();

// Disable error reporting for production
error_reporting(0);
ini_set('display_errors', 0);

// Set JSON header first
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

require_once("connections.php");
session_start();

// Check if user is logged in and is a professor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'professor') {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

try {
    $connections = getDBConnection();
    if (!$connections) {
        throw new Exception('Failed to connect to database');
    }

    $user_id = $_SESSION['user_id'];
    
    // Get status filter from URL parameter
    $status_filter = isset($_GET['status']) ? $_GET['status'] : 'active';

    // Base query to get bulletins with user and department info
    $query = "
        SELECT 
            b.bulletin_id,
            b.title,
            b.description,
            b.department_id,
            b.image_path,
            b.expiration_date,
            b.status,
            b.date_posted,
            b.date_updated,
            b.tag,
            b.user_id,
            u.full_name as posted_by,
            u.role as poster_role,
            d.department_name
        FROM bulletins_tbl b
        LEFT JOIN users_tbl u ON b.user_id = u.user_id
        LEFT JOIN departments_tbl d ON b.department_id = d.department_id
        WHERE (b.user_id = ? OR u.role = 'admin')
    ";

    // Add status filter
    if ($status_filter === 'active') {
        $query .= " AND (b.status = 'active' AND b.expiration_date >= CURDATE())";
    } else if ($status_filter === 'archived') {
        $query .= " AND (b.status = 'archived' OR b.expiration_date < CURDATE())";
    }

    // Order by role (admin posts first) and then by date posted
    $query .= " ORDER BY FIELD(u.role, 'admin') DESC, b.date_posted DESC";

    $stmt = mysqli_prepare($connections, $query);
    if (!$stmt) {
        throw new Exception('Failed to prepare statement');
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to execute query');
    }

    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        throw new Exception('Failed to get result');
    }

    $bulletins = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Convert dates to proper format
        $row['date_posted'] = date('Y-m-d H:i:s', strtotime($row['date_posted']));
        $row['date_updated'] = $row['date_updated'] ? date('Y-m-d H:i:s', strtotime($row['date_updated'])) : null;
        $row['expiration_date'] = date('Y-m-d', strtotime($row['expiration_date']));
        
        // Ensure tag is never null
        $row['tag'] = $row['tag'] ?: '';
        
        $bulletins[] = $row;
    }

    // Clear any output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }

    // Output JSON
    echo json_encode($bulletins);

} catch (Exception $e) {
    // Clear any output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    echo json_encode(['error' => $e->getMessage()]);
} finally {
    if (isset($stmt)) {
        mysqli_stmt_close($stmt);
    }
    if (isset($connections)) {
        mysqli_close($connections);
    }
}
?> 
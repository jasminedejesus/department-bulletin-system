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

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    throw new Exception('User not logged in');
}

// Get user role and department
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

try {
    $connections = getDBConnection();
    
    // Base query
    $query = "SELECT b.*, 
              IFNULL(u.full_name, 'Unknown User') as poster_name,
              IFNULL(u.role, 'unknown') as poster_role, 
              IFNULL(u.profile_picture, 'img/default-avatar.png') as profile_picture,
              d.department_name 
              FROM bulletins_tbl b 
              LEFT JOIN users_tbl u ON b.user_id = u.user_id 
              LEFT JOIN departments_tbl d ON b.department_id = d.department_id";

    // Get status filter from URL parameter
    $status_filter = isset($_GET['status']) ? $_GET['status'] : 'active';

    // Add conditions based on role and status
    if ($role === 'admin' || $role === 'professor') {
        // Add status filter conditions
        if ($status_filter === 'active') {
            $query .= " WHERE (b.status = 'active' AND (b.expiration_date >= CURDATE() OR b.expiration_date IS NULL))";
        } else if ($status_filter === 'archived') {
            $query .= " WHERE (b.status = 'archived' OR b.expiration_date < CURDATE())";
        }
        
        $query .= " ORDER BY b.date_posted DESC";
        $stmt = mysqli_prepare($connections, $query);
    } else {
        // Students see only their department's active bulletins
        $dept_query = "SELECT department_id FROM users_tbl WHERE user_id = ?";
        $dept_stmt = mysqli_prepare($connections, $dept_query);
        mysqli_stmt_bind_param($dept_stmt, "i", $user_id);
        mysqli_stmt_execute($dept_stmt);
        $student_dept = mysqli_fetch_assoc(mysqli_stmt_get_result($dept_stmt));
        mysqli_stmt_close($dept_stmt);

        if (!$student_dept) {
            throw new Exception('Department not found');
        }

        // For students, only show active bulletins
        $query .= " WHERE b.department_id = ? AND b.status = 'active' AND (b.expiration_date >= CURDATE() OR b.expiration_date IS NULL) ORDER BY b.date_posted DESC";
        $stmt = mysqli_prepare($connections, $query);
        mysqli_stmt_bind_param($stmt, "i", $student_dept['department_id']);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $bulletins = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Format dates
        $row['date_posted'] = date('Y-m-d H:i:s', strtotime($row['date_posted']));
        if ($row['date_updated']) {
            $row['date_updated'] = date('Y-m-d H:i:s', strtotime($row['date_updated']));
        }
        
        // Determine effective status based on expiration date
        if ($row['expiration_date'] === null) {
            $row['status'] = 'active';
        } else {
            $exp_date = new DateTime($row['expiration_date']);
            $today = new DateTime();
            if ($exp_date < $today) {
                $row['status'] = 'archived';
            }
        }
        
        // Students can't edit posts
        $row['can_edit'] = false;
        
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
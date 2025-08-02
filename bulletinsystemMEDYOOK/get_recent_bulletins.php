<?php
session_start();
require_once 'connections.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get status parameter (default to 'active')
$status = isset($_GET['status']) ? $_GET['status'] : 'active';

// Prepare the query based on status
$query = "SELECT b.*, u.full_name as posted_by, d.department_name, u.role as poster_role
          FROM bulletins_tbl b
          LEFT JOIN users_tbl u ON b.user_id = u.user_id
          LEFT JOIN departments_tbl d ON b.department_id = d.department_id
          WHERE 1=1";

if ($status === 'active') {
    $query .= " AND b.status = 'active' AND (b.expiration_date >= CURDATE() OR b.expiration_date IS NULL)";
} elseif ($status === 'expired') {
    $query .= " AND b.status = 'active' AND b.expiration_date < CURDATE()";
} elseif ($status === 'archived') {
    $query .= " AND b.status = 'archived'";
}

$query .= " ORDER BY b.date_posted DESC LIMIT 10";

$result = mysqli_query($connections, $query);

if (!$result) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . mysqli_error($connections)]);
    exit;
}

$bulletins = [];
while ($row = mysqli_fetch_assoc($result)) {
    // Format the date
    $row['date_posted'] = date('M d, Y', strtotime($row['date_posted']));
    
    // Format expiration date if it exists
    if ($row['expiration_date']) {
        $row['expiration_date'] = date('M d, Y', strtotime($row['expiration_date']));
    }
    
    $bulletins[] = $row;
}

// Return the bulletins as JSON
header('Content-Type: application/json');
echo json_encode(['bulletins' => $bulletins]);
?> 
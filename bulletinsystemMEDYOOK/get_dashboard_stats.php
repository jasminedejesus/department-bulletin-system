<?php
require_once("connections.php");

$connections = getDBConnection();
$response = array();

try {
    // Get total users count
    $users_query = "SELECT COUNT(*) as total_users FROM users_tbl";
    $users_result = mysqli_query($connections, $users_query);
    $users_data = mysqli_fetch_assoc($users_result);
    $response['total_users'] = $users_data['total_users'];

    // Get total departments count
    $departments_query = "SELECT COUNT(*) as total_departments FROM departments_tbl";
    $departments_result = mysqli_query($connections, $departments_query);
    $departments_data = mysqli_fetch_assoc($departments_result);
    $response['total_departments'] = $departments_data['total_departments'];

    // Get active bulletins count
    $active_bulletins_query = "SELECT COUNT(*) as active_bulletins FROM bulletins_tbl WHERE status = 'active' AND expiration_date >= CURDATE()";
    $active_bulletins_result = mysqli_query($connections, $active_bulletins_query);
    $active_bulletins_data = mysqli_fetch_assoc($active_bulletins_result);
    $response['active_bulletins'] = $active_bulletins_data['active_bulletins'];

    // Get archived bulletins count
    $archived_bulletins_query = "SELECT COUNT(*) as archived_bulletins FROM bulletins_tbl WHERE status = 'archived' OR expiration_date < CURDATE()";
    $archived_bulletins_result = mysqli_query($connections, $archived_bulletins_query);
    $archived_bulletins_data = mysqli_fetch_assoc($archived_bulletins_result);
    $response['archived_bulletins'] = $archived_bulletins_data['archived_bulletins'];

    // Get user counts by role
    $roles_query = "SELECT role, COUNT(*) as count FROM users_tbl GROUP BY role";
    $roles_result = mysqli_query($connections, $roles_query);
    $roles_data = array();
    while ($row = mysqli_fetch_assoc($roles_result)) {
        $roles_data[$row['role']] = $row['count'];
    }
    $response['users_by_role'] = $roles_data;

    // Success response
    $response['success'] = true;

} catch (Exception $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
?> 
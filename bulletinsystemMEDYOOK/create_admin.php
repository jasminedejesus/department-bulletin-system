<?php
require_once("connections.php");

$connections = getDBConnection();

if (!$connections) {
    die("Connection failed: " . mysqli_connect_error());
}

// Admin user details
$full_name = "System Administrator";
$email = "admin@cvsu.edu.ph";
$password = "admin123"; // This is the secret code
$role = "admin";

// Check if admin already exists
$check_query = "SELECT user_id FROM users_tbl WHERE role = 'admin' AND email = ?";
$check_stmt = mysqli_prepare($connections, $check_query);
mysqli_stmt_bind_param($check_stmt, "s", $email);
mysqli_stmt_execute($check_stmt);
mysqli_stmt_store_result($check_stmt);

if (mysqli_stmt_num_rows($check_stmt) > 0) {
    echo "Admin user already exists!";
} else {
    // Insert admin user
    $insert_query = "INSERT INTO users_tbl (full_name, email, password, role) VALUES (?, ?, ?, ?)";
    $insert_stmt = mysqli_prepare($connections, $insert_query);
    mysqli_stmt_bind_param($insert_stmt, "ssss", $full_name, $email, $password, $role);
    
    if (mysqli_stmt_execute($insert_stmt)) {
        echo "Admin user created successfully!";
    } else {
        echo "Error creating admin user: " . mysqli_error($connections);
    }
    mysqli_stmt_close($insert_stmt);
}

mysqli_stmt_close($check_stmt);
mysqli_close($connections);
?> 
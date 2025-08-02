<?php
require_once("connections.php");

$connections = getDBConnection();

// Create departments table if it doesn't exist
$query = "CREATE TABLE IF NOT EXISTS departments_tbl (
    department_id INT(11) NOT NULL AUTO_INCREMENT,
    department_name VARCHAR(255) NOT NULL,
    description VARCHAR(255) NOT NULL,
    PRIMARY KEY (department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

if (mysqli_query($connections, $query)) {
    echo "Departments table created successfully or already exists.";
} else {
    echo "Error creating departments table: " . mysqli_error($connections);
}

mysqli_close($connections);
?> 
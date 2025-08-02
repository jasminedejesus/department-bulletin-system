<?php
require_once("connections.php");

$conn = getDBConnection();

// Check if table exists
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'bulletins_tbl'");
if (mysqli_num_rows($table_check) == 0) {
    die("Error: bulletins_tbl does not exist in the database");
}

// Get table structure
$structure = mysqli_query($conn, "DESCRIBE bulletins_tbl");
if (!$structure) {
    die("Error getting table structure: " . mysqli_error($conn));
}

echo "Table structure for bulletins_tbl:\n\n";
while ($row = mysqli_fetch_assoc($structure)) {
    echo "Field: {$row['Field']}\n";
    echo "Type: {$row['Type']}\n";
    echo "Null: {$row['Null']}\n";
    echo "Key: {$row['Key']}\n";
    echo "Default: {$row['Default']}\n";
    echo "Extra: {$row['Extra']}\n\n";
}

// Check for sample data
$data_check = mysqli_query($conn, "SELECT COUNT(*) as count FROM bulletins_tbl");
if (!$data_check) {
    die("Error checking data: " . mysqli_error($conn));
}

$count = mysqli_fetch_assoc($data_check)['count'];
echo "Number of records in bulletins_tbl: $count\n";
?> 
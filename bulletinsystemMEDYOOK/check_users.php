<?php
header('Content-Type: text/plain');
require_once("connections.php");

$conn = getDBConnection();

// Get a sample bulletin post
$query = "SELECT * FROM bulletins_tbl LIMIT 1";
$result = mysqli_query($conn, $query);
$bulletin = mysqli_fetch_assoc($result);

echo "Sample Bulletin:\n";
print_r($bulletin);

if ($bulletin) {
    // Get the user who posted this bulletin
    $user_query = "SELECT * FROM users_tbl WHERE user_id = " . $bulletin['user_id'];
    $user_result = mysqli_query($conn, $user_query);
    $user = mysqli_fetch_assoc($user_result);
    
    echo "\n\nPoster Info:\n";
    print_r($user);
}

mysqli_close($conn);
?> 
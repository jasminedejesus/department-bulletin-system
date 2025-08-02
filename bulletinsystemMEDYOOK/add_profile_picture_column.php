<?php
require_once("connections.php");

$connections = getDBConnection();

try {
    // Add profile_picture column if it doesn't exist
    $query = "ALTER TABLE users_tbl ADD COLUMN IF NOT EXISTS profile_picture VARCHAR(255) DEFAULT NULL";
    
    if (mysqli_query($connections, $query)) {
        echo "Profile picture column added successfully";
    } else {
        throw new Exception("Error adding profile picture column: " . mysqli_error($connections));
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
} finally {
    mysqli_close($connections);
}
?> 
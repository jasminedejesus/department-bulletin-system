<?php
require_once("connections.php");

$connections = getDBConnection();

$sql = "ALTER TABLE bulletins_tbl ADD COLUMN IF NOT EXISTS is_pinned BOOLEAN DEFAULT FALSE";

if ($connections->query($sql) === TRUE) {
    echo "Column 'is_pinned' added successfully";
} else {
    echo "Error adding column: " . $connections->error;
}

$connections->close();
?> 
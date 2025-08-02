<?php
require_once("connections.php");

$connections = getDBConnection();

$sql = "SHOW COLUMNS FROM bulletins_tbl LIKE 'is_pinned'";
$result = $connections->query($sql);

if ($result->num_rows > 0) {
    echo "Column 'is_pinned' exists in the table";
} else {
    echo "Column 'is_pinned' does not exist in the table";
}

$connections->close();
?> 
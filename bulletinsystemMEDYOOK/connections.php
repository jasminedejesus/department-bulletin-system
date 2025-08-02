<?php
// Disable error reporting and ensure no output
error_reporting(0);
ini_set('display_errors', 0);

function getDBConnection()
{
    try {
        $conn = @mysqli_connect("localhost", "root", "", "deptbulletin_db");
        if (!$conn) {
            error_log("Database connection failed: " . mysqli_connect_error());
            return false;
        }
        return $conn;
    } catch (Exception $e) {
        error_log("Exception in getDBConnection: " . $e->getMessage());
        return false;
    }
}

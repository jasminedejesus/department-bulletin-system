<?php
require_once("connections.php");
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Get the database connection
$connections = getDBConnection();

// Get the bulletin ID from the POST request
$data = json_decode(file_get_contents('php://input'), true);
$bulletin_id = isset($data['bulletin_id']) ? $data['bulletin_id'] : null;

if (!$bulletin_id) {
    echo json_encode(['success' => false, 'error' => 'No bulletin ID provided']);
    exit;
}

try {
    // Delete the bulletin from bulletins_tbl
    $delete_query = "DELETE FROM bulletins_tbl WHERE bulletin_id = ?";
    $stmt = $connections->prepare($delete_query);
    $stmt->bind_param("i", $bulletin_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Bulletin deleted successfully']);
    } else {
        throw new Exception("Error deleting bulletin: " . $stmt->error);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$stmt->close();
$connections->close();
?> 
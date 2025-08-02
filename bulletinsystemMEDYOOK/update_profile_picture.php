<?php
session_start();
require_once("connections.php");

// Set header for JSON response
header('Content-Type: application/json');

// Check if user is logged in and has a valid role
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'student', 'professor'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

$connections = getDBConnection();
$user_id = $_SESSION['user_id'];

try {
    // Check if file was uploaded
    if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No file uploaded or upload error occurred');
    }

    // Create uploads directory if it doesn't exist
    $upload_dir = 'uploads/profile_pictures/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // Validate file type
    $file_extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

    if (!in_array($file_extension, $allowed_extensions)) {
        throw new Exception('Invalid file type. Only JPG, JPEG, PNG, and GIF files are allowed.');
    }

    // Generate unique filename
    $file_name = 'profile_' . $user_id . '_' . uniqid() . '.' . $file_extension;
    $upload_path = $upload_dir . $file_name;

    // Get current profile picture if exists
    $current_pic_query = "SELECT profile_picture FROM users_tbl WHERE user_id = ?";
    $stmt = mysqli_prepare($connections, $current_pic_query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $current_pic = mysqli_fetch_assoc($result)['profile_picture'];

    // Delete old profile picture if exists
    if ($current_pic && file_exists($current_pic)) {
        unlink($current_pic);
    }

    // Move uploaded file
    if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
        throw new Exception('Failed to upload file');
    }

    // Update database with new profile picture path
    $update_query = "UPDATE users_tbl SET profile_picture = ? WHERE user_id = ?";
    $stmt = mysqli_prepare($connections, $update_query);
    mysqli_stmt_bind_param($stmt, "si", $upload_path, $user_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        // If database update fails, delete the uploaded file
        unlink($upload_path);
        throw new Exception('Failed to update profile picture in database');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Profile picture updated successfully',
        'profile_picture' => $upload_path
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} finally {
    if (isset($stmt)) {
        mysqli_stmt_close($stmt);
    }
    mysqli_close($connections);
}
?> 
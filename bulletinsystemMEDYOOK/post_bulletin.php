<?php
require_once("connections.php");
require_once("save_bulletin_tags.php");
session_start();

// Check if user is logged in and has appropriate role
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'professor')) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$connections = getDBConnection();

// Get form data
$title = $_POST['title'];
$description = $_POST['description'];
$department_id = $_POST['department'];
$tags = $_POST['tags'] ?? '';
$user_id = $_SESSION['user_id'];

// Convert expiration date from dd/mm/yyyy to MySQL format (yyyy-mm-dd)
$expiration_date = $_POST['expiration_date'];
if (strpos($expiration_date, '/') !== false) {
    $date_parts = explode('/', $expiration_date);
    if (count($date_parts) === 3) {
        $expiration_date = $date_parts[2] . '-' . $date_parts[1] . '-' . $date_parts[0];
    }
}

// Determine status based on expiration date
$today = date('Y-m-d');
$status = $expiration_date > $today ? 'active' : 'archived';

// Handle image upload if present
$image_path = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = 'uploads/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

    if (!in_array($file_extension, $allowed_extensions)) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid file type. Only JPG, JPEG, PNG, and GIF files are allowed.']);
        exit();
    }

    $file_name = uniqid() . '.' . $file_extension;
    $upload_path = $upload_dir . $file_name;

    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
        $image_path = $upload_path;
    } else {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Failed to upload image.']);
        exit();
    }
}

// Insert bulletin
$query = "INSERT INTO bulletins_tbl (title, description, department_id, user_id, image_path, expiration_date, status, tag) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($connections, $query);

if (!$stmt) {
    error_log("Post Bulletin Error - Failed to prepare insert statement: " . mysqli_error($connections));
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Failed to create bulletin']);
    exit();
}

mysqli_stmt_bind_param($stmt, "ssiissss", $title, $description, $department_id, $user_id, $image_path, $expiration_date, $status, $tags);

if (!mysqli_stmt_execute($stmt)) {
    error_log("Post Bulletin Error - Failed to execute insert: " . mysqli_stmt_error($stmt));
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Failed to post bulletin']);
    mysqli_stmt_close($stmt);
    mysqli_close($connections);
    exit();
}

$bulletin_id = mysqli_insert_id($connections);

// Save tags
try {
    saveBulletinTags($bulletin_id, $tags, $connections);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Bulletin posted successfully']);
} catch (Exception $e) {
    error_log("Post Bulletin Error - Failed to save tags: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Bulletin posted but tags may not have been saved']);
}

mysqli_stmt_close($stmt);
mysqli_close($connections);
?> 
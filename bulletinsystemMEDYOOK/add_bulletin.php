<?php
require_once("connections.php");
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// Get the database connection
$connections = getDBConnection();

try {
    // Get form data
    $department_id = isset($_POST['department_id']) ? $_POST['department_id'] : null;
    $title = isset($_POST['title']) ? $_POST['title'] : null;
    $description = isset($_POST['description']) ? $_POST['description'] : null;
    $expiration_date = isset($_POST['expiration_date']) ? $_POST['expiration_date'] : null;
    $tags = isset($_POST['tags']) ? $_POST['tags'] : '';
    $user_id = $_SESSION['user_id'];

    // Validate required fields
    if (!$department_id || !$title || !$description || !$expiration_date) {
        throw new Exception('All required fields must be filled');
    }

    // Convert expiration date to MySQL format if needed
    if (strpos($expiration_date, '/') !== false) {
        $date_parts = explode('/', $expiration_date);
        if (count($date_parts) === 3) {
            $expiration_date = $date_parts[2] . '-' . $date_parts[1] . '-' . $date_parts[0];
        }
    }

    // Determine status based on expiration date
    $today = date('Y-m-d');
    $status = $expiration_date > $today ? 'active' : 'archived';

    // Handle image upload
    $image_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($file_extension, $allowed_extensions)) {
            throw new Exception('Invalid file type. Only JPG, JPEG, PNG, and GIF files are allowed.');
        }

        $file_name = uniqid() . '.' . $file_extension;
        $upload_path = $upload_dir . $file_name;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
            throw new Exception('Failed to upload image.');
        }
        $image_path = $upload_path;
    }

    // Insert bulletin into database
    $query = "INSERT INTO bulletins_tbl (user_id, department_id, title, description, tag, image_path, expiration_date, status, date_posted) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";

    $stmt = $connections->prepare($query);
    $stmt->bind_param("iissssss", $user_id, $department_id, $title, $description, $tags, $image_path, $expiration_date, $status);

    if (!$stmt->execute()) {
        throw new Exception('Failed to add bulletin: ' . $stmt->error);
    }

    $bulletin_id = $stmt->insert_id;
    echo json_encode([
        'success' => true,
        'message' => 'Bulletin added successfully',
        'bulletin_id' => $bulletin_id
    ]);

} catch (Exception $e) {
    // If there was an error and we uploaded an image, delete it
    if (isset($image_path) && file_exists($image_path)) {
        unlink($image_path);
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    $connections->close();
}
?> 
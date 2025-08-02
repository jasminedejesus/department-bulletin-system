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

try {
    $connections = getDBConnection();
    if (!$connections) {
        throw new Exception('Database connection failed');
    }

    // Get form data
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $department_id = $_POST['department_id'] ?? '';
    $tags = $_POST['tags'] ?? '';
    $user_id = $_SESSION['user_id'];

    // Validate required fields
    if (empty($title) || empty($description) || empty($department_id)) {
        throw new Exception('Please fill in all required fields');
    }

    // Handle optional expiration date
    $expiration_date = !empty($_POST['expiration_date']) ? $_POST['expiration_date'] : null;
    if ($expiration_date && strpos($expiration_date, '/') !== false) {
        $date_parts = explode('/', $expiration_date);
        if (count($date_parts) === 3) {
            $expiration_date = $date_parts[2] . '-' . $date_parts[1] . '-' . $date_parts[0];
        }
    }

    // Determine status based on expiration date
    $today = date('Y-m-d');
    $status = 'active'; // Default to active
    if ($expiration_date) {
        $status = $expiration_date > $today ? 'active' : 'archived';
    }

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
            throw new Exception('Invalid file type. Only JPG, JPEG, PNG, and GIF files are allowed.');
        }

        $file_name = uniqid() . '.' . $file_extension;
        $upload_path = $upload_dir . $file_name;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
            throw new Exception('Failed to upload image.');
        }
        $image_path = $upload_path;
    }

    // Insert bulletin
    $query = "INSERT INTO bulletins_tbl (title, description, department_id, user_id, image_path, expiration_date, status, tag) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($connections, $query);

    if (!$stmt) {
        throw new Exception('Failed to prepare insert statement: ' . mysqli_error($connections));
    }

    mysqli_stmt_bind_param($stmt, "ssiissss", $title, $description, $department_id, $user_id, $image_path, $expiration_date, $status, $tags);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to execute insert: ' . mysqli_stmt_error($stmt));
    }

    $bulletin_id = mysqli_insert_id($connections);

    // Save tags
    try {
        saveBulletinTags($bulletin_id, $tags, $connections);
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Bulletin posted successfully']);
    } catch (Exception $e) {
        error_log('Error saving tags: ' . $e->getMessage());
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Bulletin posted but tags may not have been saved']);
    }

} catch (Exception $e) {
    error_log('Error in post_bulletin_new.php: ' . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
} finally {
    if (isset($stmt)) {
        mysqli_stmt_close($stmt);
    }
    if (isset($connections)) {
        mysqli_close($connections);
    }
}
?>
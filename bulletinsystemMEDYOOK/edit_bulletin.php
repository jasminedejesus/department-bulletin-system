<?php
// Start session first
session_start();

// Set JSON header
header('Content-Type: application/json');

require_once("connections.php");

// Check if user is logged in and has appropriate role
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'professor'])) {
    die(json_encode(['success' => false, 'error' => 'Unauthorized']));
}

try {
    $connections = getDBConnection();
    if (!$connections) {
        throw new Exception('Database connection failed');
    }

    // Get form data
    $bulletin_id = $_POST['bulletin_id'] ?? '';
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $department_id = $_POST['department_id'] ?? '';
    $tags = $_POST['tags'] ?? '';
    $status = $_POST['status'] ?? 'active';
    $user_id = $_SESSION['user_id'];

    // Validate required fields
    if (empty($bulletin_id) || empty($title) || empty($description) || empty($department_id)) {
        throw new Exception('Please fill in all required fields');
    }

    // If user is a professor, validate they can only edit their own bulletins and maintain their department
    if ($_SESSION['role'] === 'professor') {
        // Check if the bulletin belongs to the professor and get their department
        $check_query = "SELECT b.user_id, u.department_id 
                       FROM bulletins_tbl b 
                       JOIN users_tbl u ON b.user_id = u.user_id 
                       WHERE b.bulletin_id = ?";
        $check_stmt = $connections->prepare($check_query);
        $check_stmt->bind_param("i", $bulletin_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $bulletin_data = $result->fetch_assoc();
        $check_stmt->close();

        if (!$bulletin_data) {
            throw new Exception('Bulletin not found');
        }

        if ($bulletin_data['user_id'] != $user_id) {
            throw new Exception('You can only edit your own bulletins');
        }

        // Get professor's department
        $dept_query = "SELECT department_id FROM users_tbl WHERE user_id = ?";
        $dept_stmt = $connections->prepare($dept_query);
        $dept_stmt->bind_param("i", $user_id);
        $dept_stmt->execute();
        $dept_result = $dept_stmt->get_result();
        $prof_dept = $dept_result->fetch_assoc();
        $dept_stmt->close();

        if ($department_id != $prof_dept['department_id']) {
            throw new Exception('You cannot change the department of your bulletins');
        }
    }

    // Validate that the department exists
    $dept_check_query = "SELECT department_id FROM departments_tbl WHERE department_id = ?";
    $dept_check_stmt = $connections->prepare($dept_check_query);
    $dept_check_stmt->bind_param("i", $department_id);
    $dept_check_stmt->execute();
    $dept_result = $dept_check_stmt->get_result();
    $dept_check_stmt->close();

    if ($dept_result->num_rows === 0) {
        throw new Exception('Invalid department selected');
    }

    // Convert expiration date from dd/mm/yyyy to MySQL format (yyyy-mm-dd)
    $expiration_date = $_POST['expiration_date'];
    if (strpos($expiration_date, '/') !== false) {
        $date_parts = explode('/', $expiration_date);
        if (count($date_parts) === 3) {
            $expiration_date = $date_parts[2] . '-' . $date_parts[1] . '-' . $date_parts[0];
        }
    }

    // Handle image upload if present
    $image_path = null;
    $current_image = $_POST['current_image'] ?? '';
    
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

        // Delete old image if exists
        if (!empty($current_image) && file_exists($current_image)) {
            unlink($current_image);
        }

        $image_path = $upload_path;
    }

    // Prepare the update query
    $query = "UPDATE bulletins_tbl SET 
              title = ?, 
              description = ?, 
              department_id = ?, 
              expiration_date = ?, 
              status = ?, 
              tag = ?";

    // Add image update if new image was uploaded
    if ($image_path !== null) {
        $query .= ", image_path = ?";
    }

    $query .= ", date_updated = NOW() WHERE bulletin_id = ?";

    $stmt = mysqli_prepare($connections, $query);
    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . mysqli_error($connections));
    }

    // Bind parameters
    if ($image_path !== null) {
        mysqli_stmt_bind_param($stmt, "sssssssi", 
            $title, 
            $description, 
            $department_id, 
            $expiration_date, 
            $status, 
            $tags, 
            $image_path, 
            $bulletin_id
        );
    } else {
        mysqli_stmt_bind_param($stmt, "ssssssi", 
            $title, 
            $description, 
            $department_id, 
            $expiration_date, 
            $status, 
            $tags, 
            $bulletin_id
        );
    }

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to update bulletin: ' . mysqli_stmt_error($stmt));
    }

    // Check if any rows were affected
    if (mysqli_stmt_affected_rows($stmt) === 0) {
        throw new Exception('No changes were made or bulletin not found');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Bulletin updated successfully',
        'bulletin_id' => $bulletin_id
    ]);

} catch (Exception $e) {
    error_log('Error in edit_bulletin.php: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} finally {
    // Clean up
    if (isset($stmt)) {
        mysqli_stmt_close($stmt);
    }
    if (isset($connections)) {
        mysqli_close($connections);
    }
}
?> 
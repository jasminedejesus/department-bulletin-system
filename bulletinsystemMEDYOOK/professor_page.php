<?php
session_start();
require_once("connections.php");

// Check if user is logged in and is a professor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'professor') {
    header("Location: login.php");
    exit();
}

$connections = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get professor details including department
$query = "SELECT u.*, d.department_name, d.department_id 
          FROM users_tbl u 
          LEFT JOIN departments_tbl d ON u.department_id = d.department_id 
          WHERE u.user_id = ?";
$stmt = mysqli_prepare($connections, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$professor_data = mysqli_fetch_assoc($result);

// Get active section from URL parameter, default to bulletins
$active_section = isset($_GET['section']) ? $_GET['section'] : 'bulletins';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Professor Dashboard | CvSU Bulletin Board</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --sidebar-width: 250px;
            --header-height: 60px;
            --primary-green: #3b5736;
            --dark-green: #253c21;
            --light-gray: #f8f9fa;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #edeeeb;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Header Styles */
        .main-header {
            position: fixed;
            top: 0;
            right: 0;
            left: 0;
            height: var(--header-height);
            background: white;
            padding: 0 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 1030;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .main-header.sidebar-active {
            left: var(--sidebar-width);
        }

        .header-group {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header-logo {
            height: 40px;
            width: auto;
            transition: all 0.3s ease;
        }

        .back-btn {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: none;
            color: #666;
            font-size: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            color: var(--primary-green);
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            left: -250px;
            top: 0;
            bottom: 0;
            width: var(--sidebar-width);
            background-color: var(--dark-green);
            padding: 1rem;
            z-index: 1040;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            color: white;
            display: flex;
            flex-direction: column;
        }

        .sidebar.active {
            left: 0;
        }

        .sidebar-header {
            margin-bottom: 2rem;
        }

        .sidebar-content {
            flex: 1;
        }

        .sidebar-footer {
            padding: 1rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 10px 20px;
            margin: 5px 0;
            border-radius: 5px;
            transition: all 0.3s;
        }

        .nav-link:hover,
        .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }

        .nav-link i {
            margin-right: 10px;
        }

        .logout-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 10px 20px;
            border-radius: 5px;
            transition: all 0.3s;
            text-decoration: none;
            display: flex;
            align-items: center;
        }

        .logout-link:hover {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }

        .logout-link i {
            margin-right: 10px;
        }

        /* Main Content Styles */
        .main-content {
            margin-left: 0;
            padding: 2rem;
            padding-top: calc(var(--header-height) + 2rem);
            transition: all 0.3s ease;
        }

        .main-content.sidebar-active {
            margin-left: var(--sidebar-width);
        }

        /* Menu Toggle Button */
        .sidebar-toggle {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: none;
            color: #666;
            font-size: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 1050;
        }

        .sidebar-toggle:hover {
            color: var(--primary-green);
        }

        .sidebar-toggle.active {
            color: var(--primary-green);
        }

        .welcome-message {
            margin: 1rem 0;
            color: var(--dark-green);
            font-size: 1.2rem;
            font-weight: 500;
        }

        .admin-content-layout {
            max-width: 600px;
            margin: 0 auto;
            padding: 0;
        }

        .post-bulletin-form {
            background: white;
            padding: 1.20rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            width: 100%;
            margin: 0 auto;
        }

        .form-title {
            font-size: 1.1rem;
            color: var(--dark-green);
            border-bottom: 1px solid #eee;
            padding-bottom: 0.5rem;
        }

        .alert {
            font-size: 0.85rem;
            padding: 0.5rem 1rem;
        }

        .form-label {
            font-size: 0.85rem;
            margin-bottom: 0.25rem;
        }

        .form-control, .form-select {
            font-size: 0.85rem;
            padding: 0.375rem 0.75rem;
        }

        .form-control-sm, .form-select-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
        }

        .bulletin-card {
            background: white;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .bulletin-img {
            max-width: 100%;
            width: auto;
            height: auto;
            object-fit: contain;
            margin-bottom: 1rem;
        }

        .bulletin-body {
            padding: 0.75rem;
        }

        .content-section {
            display: none;
        }

        .content-section.active {
            display: block;
        }

        .recent-bulletins {
            width: 100%;
            max-width: 584px;
            margin: 0 auto;
        }

        /* Profile Section Styles */
        .profile-section {
            max-width: 800px;
            margin: 0 auto;
        }

        .profile-header {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .profile-info {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .profile-avatar {
            width: 150px;
            height: 150px;
            background-color: var(--primary-green);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
        }

        .profile-details {
            flex: 1;
        }

        .profile-name {
            font-size: 2rem;
            font-weight: 600;
            color: var(--dark-green);
            margin-bottom: 0.5rem;
        }

        .profile-role {
            font-size: 1.1rem;
            color: #666;
            margin-bottom: 0.5rem;
        }

        .profile-department {
            font-size: 1rem;
            color: #666;
            margin-bottom: 1rem;
        }

        .profile-stats {
            display: flex;
            gap: 2rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #eee;
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark-green);
        }

        .stat-label {
            font-size: 0.9rem;
            color: #666;
        }

        .profile-actions {
            margin-top: 1rem;
        }

        .profile-actions .btn {
            margin-right: 0.5rem;
        }

        /* Additional styles for bulletin items */
        .my-bulletins-section {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .bulletin-item {
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }

        .bulletin-image {
            width: 100%;
            max-height: 300px;
            object-fit: cover;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }

        /* Poster name styles */
        .poster-name {
            font-size: 0.8rem;
            color: #666;
            margin-bottom: 0.25rem;
        }

        .poster-fullname {
            color: #000;
            font-weight: 500;
        }

        .poster-role {
            font-size: 0.7rem;
            padding: 0.15rem 0.5rem;
            border-radius: 12px;
            font-weight: 500;
            display: inline-block;
            background-color: #e9ecef;
            color: #6c757d;
        }

        .role-admin {
            background-color: #e9ecef;
            color: #6c757d;
        }

        .role-professor {
            background-color: #e9ecef;
            color: #6c757d;
        }

        .post-time {
            color: #6c757d;
            font-size: 0.75rem;
            white-space: nowrap;
        }

        .post-meta {
            font-size: 0.8rem;
            color: #666;
            margin-top: 0.25rem;
        }

        .post-meta .d-flex {
            gap: 0.75rem;
        }

        .department-name {
            display: inline-flex;
            align-items: center;
            font-weight: 500;
            color: #495057;
        }

        .bulletin-tags {
            display: inline-flex;
            gap: 0.5rem;
            margin: 0;
        }

        .bulletin-tag {
            font-size: 0.8rem;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            background-color: #e9ecef;
            color: #495057;
            white-space: nowrap;
        }

        /* Department-specific tag colors */
        .tag-DIT, .tag-IT {
            background-color: #e3f2fd;
            color: #1565c0;
        }

        .tag-DAS {
            background-color: #ffebee;
            color: #c62828;
        }

        .tag-DOM {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .tag-TED {
            background-color: #e3f2fd;
            color: #1565c0;
        }

        .tag-CS {
            background-color: #f3e5f5;
            color: #6a1b9a;
        }

        .bulletin-item.archived {
            opacity: 0.8;
        }

        .bulletin-item.archived::before {
            content: 'Archived';
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(108, 117, 125, 0.9);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 500;
        }

        /* Multi-select Styles */
        select[multiple] {
            padding: 0.25rem !important;
            border: 1px solid #ced4da;
            border-radius: 4px;
            background-color: #fff;
            min-height: 120px !important;
        }

        select[multiple]:disabled {
            background-color: #e9ecef;
            cursor: not-allowed;
        }

        select[multiple] option {
            padding: 0.5rem;
            margin: 2px 0;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s;
        }

        select[multiple] option:checked {
            background-color: rgba(59, 87, 54, 0.1) !important;
            color: var(--primary-green) !important;
            font-weight: 500;
        }

        select[multiple] option:hover {
            background-color: rgba(59, 87, 54, 0.05);
        }

        .selected-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.375rem;
            min-height: 24px;
        }

        .tag-badge {
            background-color: rgba(59, 87, 54, 0.1);
            color: var(--primary-green);
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            margin: 0.25rem;
        }

        .selected-tags {
            min-height: 38px;
            padding: 0.25rem;
            border: 1px solid #ced4da;
            border-radius: 0.25rem;
            display: flex;
            flex-wrap: wrap;
            gap: 0.25rem;
            background-color: #fff;
        }

        .selected-tags:empty {
            display: none;
        }

        .tag-badge .remove-tag {
            cursor: pointer;
            margin-left: 0.5rem;
            font-size: 1.2rem;
            line-height: 0.8;
        }

        .tag-badge .remove-tag {
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.2s;
            font-size: 1rem;
            line-height: 1;
            margin-left: 0.25rem;
        }

        .tag-badge .remove-tag:hover {
            opacity: 1;
        }

        /* Tag Select Styles */
        .dropdown-tags {
            position: relative;
        }

        .dropdown-tags .form-select {
            padding-right: 35px;
            cursor: pointer;
            text-align: left;
            background-image: none;
            min-height: 31px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .dropdown-tags .form-select.has-selected {
            background-color: #fff;
            border-color: #ced4da;
            padding: 0.25rem 0.5rem;
            height: auto;
            min-height: 31px;
            display: flex;
            flex-wrap: wrap;
            gap: 0.25rem;
            align-items: center;
        }

        .dropdown-tags .selected-tag {
            background-color: rgba(59, 87, 54, 0.1);
            color: var(--primary-green);
            padding: 0.125rem 0.375rem;
            border-radius: 3px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            white-space: nowrap;
        }

        .dropdown-tags .form-select:disabled {
            background-color: #e9ecef;
            cursor: not-allowed;
        }

        .dropdown-tags .bi-chevron-down {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            transition: transform 0.2s;
            pointer-events: none;
            font-size: 0.875rem;
            color: #6c757d;
        }

        .dropdown-tags .form-select[aria-expanded="true"] + .bi-chevron-down {
            transform: translateY(-50%) rotate(180deg);
        }

        .dropdown-tags .dropdown-menu {
            width: 100%;
            max-height: 240px;
            overflow-y: auto;
            padding: 0.5rem;
            margin-top: 0.25rem;
            border: 1px solid rgba(0,0,0,.15);
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }

        .dropdown-tags .form-check {
            padding: 0.5rem 0.75rem;
            margin: 0;
            cursor: pointer;
            border-radius: 4px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
        }

        .dropdown-tags .form-check:hover {
            background-color: rgba(59, 87, 54, 0.08);
        }

        .dropdown-tags .form-check-input {
            margin: 0;
            margin-right: 0.75rem;
            position: relative;
            flex-shrink: 0;
        }

        .dropdown-tags .form-check-label {
            font-size: 0.875rem;
            color: #444;
            user-select: none;
            margin-left: 0;
        }

        .dropdown-tags .form-check-input:checked + .form-check-label {
            color: var(--primary-green);
            font-weight: 500;
        }

        .description-container {
            position: relative;
        }

        /* Add styles for admin posts */
        .bulletin-item.admin-post {
            border-left: 4px solid #dc3545;
        }
        .bulletin-item.admin-post .bulletin-title {
            color: #dc3545;
        }
        .role-admin {
            background-color: #dc3545;
            color: white;
        }

        /* Add these styles for profile picture */
        .profile-picture-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto 1rem;
        }

        .profile-picture {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-green);
        }

        .profile-picture-placeholder {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background-color: var(--primary-green);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
            border: 3px solid var(--primary-green);
        }

        .profile-picture-upload {
            position: absolute;
            bottom: 0;
            right: 0;
            background: var(--primary-green);
            color: white;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .profile-picture-upload:hover {
            background: var(--dark-green);
        }

        .profile-picture-upload input {
            display: none;
        }

        #profilePictureError {
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 0.5rem;
            text-align: center;
        }

        /* Password toggle styles */
        .password-field-container {
            position: relative;
        }
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6c757d;
            z-index: 10;
            padding: 5px;
        }
        .password-toggle:hover {
            color: #495057;
        }
        .password-field-container input {
            padding-right: 35px;
        }

        /* Add styles for profile picture in bulletins */
        .bulletin-profile-pic {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 0.5rem;
        }

        /* Update bulletin title styles */
        .bulletin-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: #000;
            margin: 0.75rem 0;
            line-height: 1.3;
        }

        .bulletin-description {
            color: #333;
            margin-bottom: 1rem;
            line-height: 1.5;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>
    <!-- Main Header -->
    <header class="main-header">
        <div class="header-group">
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <img src="img/cvsulogo.jpg" alt="CvSU Logo" class="header-logo">
        </div>
    </header>

    <!-- Sidebar -->
    <div class="sidebar <?php 
        // Add department-specific class based on department
        if (isset($professor_data['department_name'])) {
            $dept = strtoupper($professor_data['department_name']);
            switch($dept) {
                case 'DIT':
                    echo 'dit';
                    break;
                case 'DAS':
                    echo 'das';
                    break;
                case 'DOM':
                    echo 'dom';
                    break;
                case 'TED':
                    echo 'ted';
                    break;
            }
        }
    ?>">
        <div class="sidebar-header">
            <h5 class="px-3">Professor Portal</h5>
        </div>
        <div class="sidebar-content">
            <nav class="nav flex-column">
                <a class="nav-link <?php echo $active_section === 'dashboard' ? 'active' : ''; ?>" href="?section=dashboard">
                    <i class="bi bi-newspaper"></i> News and Events
                </a>
                <a class="nav-link <?php echo $active_section === 'profile' ? 'active' : ''; ?>" href="?section=profile">
                    <i class="bi bi-person-circle"></i> My Profile
                </a>
            </nav>
        </div>
        <div class="sidebar-footer">
            <a class="logout-link" href="logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <?php if ($active_section === 'dashboard'): ?>
        <div class="welcome-message">
            Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!
        </div>
        <div class="admin-content-layout">
            <div class="post-bulletin-form">
                <h5 class="form-title mb-3">Post New Bulletin</h5>
                
                <div class="alert alert-success py-2 mb-3" id="successAlert" style="display:none">
                    <i class="bi bi-check-circle-fill me-2"></i>Posted successfully!
                </div>
                <div class="alert alert-danger py-2 mb-3" id="errorAlert" style="display:none"></div>
                
                <form id="bulletinForm" action="post_bulletin_new.php" method="post" enctype="multipart/form-data">
                    <!-- Department and Tags row -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="department_id" class="form-label">Department</label>
                            <select class="form-select" id="department_id" name="department_id" required>
                                <option value="">Select Department</option>
                                    <?php
                                    $dept_query = "SELECT department_id, department_name FROM departments_tbl";
                                $dept_result = mysqli_query($connections, $dept_query);
                                    while ($row = mysqli_fetch_assoc($dept_result)) {
                                        echo "<option value='{$row['department_id']}'>{$row['department_name']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <!-- Tags -->
                            <div class="col">
                                <label class="form-label small fw-bold mb-0">Tags</label>
                                <div class="dropdown-tags">
                                    <div class="form-select form-select-sm d-flex align-items-center flex-wrap" id="tagDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="min-height: 31px; cursor: pointer;">
                                        <div id="selectedTagsPreview" class="d-flex flex-wrap gap-1" style="flex: 1; min-height: 20px;">
                                        <span class="text-muted" id="tagPlaceholder">Select Tags</span>
                                        </div>
                                        <i class="bi bi-chevron-down ms-auto"></i>
                                    </div>
                                    <div class="dropdown-menu p-2 w-100" id="tagDropdownMenu" style="max-height: 200px; overflow-y: auto;">
                                        <div id="tagCheckboxes" class="d-flex flex-column gap-1">
                                            <!-- Tags will be populated here -->
                                        </div>
                                    </div>
                                    <input type="hidden" name="tags" id="selectedTagsInput">
                            </div>
                        </div>
                    </div>

                    <!-- Title -->
                    <div class="mb-0 mt-1">
                        <label class="form-label small fw-bold mb-0">Title</label>
                        <input type="text" class="form-control form-control-sm" name="title" required>
                    </div>

                    <!-- Description -->
                    <div class="mb-0 mt-1">
                        <label class="form-label small fw-bold mb-0">Description</label>
                        <textarea class="form-control form-control-sm" name="description" rows="3" required></textarea>
                    </div>

                    <!-- Image Upload (Optional) -->
                    <div class="mb-0 mt-1">
                        <label class="form-label small fw-bold mb-0">Image (Optional)</label>
                        <input type="file" class="form-control form-control-sm" name="image" accept="image/*">
                        <div class="mt-1">
                            <img id="imagePreview" src="#" class="img-thumbnail d-none" style="max-height:150px">
                        </div>
                    </div>

                    <!-- Expiration Date -->
                    <div class="mb-0 mt-1">
                        <label class="form-label small fw-bold mb-0">Expiration Date (Optional)</label>
                        <input type="date" class="form-control form-control-sm" name="expiration_date" min="<?php echo date('Y-m-d'); ?>">
                        <small class="text-muted">Leave empty if you want the bulletin to stay active indefinitely</small>
                    </div>

                    <!-- Form Actions -->
                    <div class="d-flex justify-content-end gap-2 mt-2">
                        <button type="reset" class="btn btn-sm btn-outline-secondary">Reset</button>
                        <button type="submit" class="btn btn-sm btn-success">
                            <i class="bi bi-send"></i> Post
                        </button>
                    </div>
                </form>
        </div>

        <!-- Recent Bulletins -->
        <div class="recent-bulletins">
                <h5 class="mb-3">Recent Bulletins</h5>
                                <?php
                // Get recent bulletins
                $bulletins_query = "SELECT b.*, u.full_name as posted_by, d.department_name, u.role as poster_role, u.profile_picture, b.tag
                                  FROM bulletins_tbl b
                                  LEFT JOIN users_tbl u ON b.user_id = u.user_id
                                  LEFT JOIN departments_tbl d ON b.department_id = d.department_id
                                  WHERE b.status = 'active'
                                  AND b.expiration_date >= CURDATE()
                                  ORDER BY b.date_posted DESC
                                  LIMIT 10";
                $bulletins_result = mysqli_query($connections, $bulletins_query);

                if (mysqli_num_rows($bulletins_result) > 0) {
                    while ($bulletin = mysqli_fetch_assoc($bulletins_result)) {
                        ?>
                        <div class="bulletin-item mb-3">
                            <?php if (!empty($bulletin['image_path'])): ?>
                                <img src="<?php echo htmlspecialchars($bulletin['image_path']); ?>" alt="Bulletin Image" class="bulletin-img" style="max-width: 100%; width: auto; height: auto; object-fit: contain;">
                            <?php endif; ?>
                            <div class="bulletin-body">
                                <div class="poster-info">
                                    <div class="poster-name d-flex justify-content-between align-items-center w-100">
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if ($bulletin['poster_role'] === 'professor' && !empty($bulletin['profile_picture'])): ?>
                                                <img src="<?php echo htmlspecialchars($bulletin['profile_picture']); ?>" alt="Profile Picture" class="bulletin-profile-pic">
                                            <?php else: ?>
                                                <i class="bi bi-person-circle"></i>
                                            <?php endif; ?>
                                            <span class="poster-fullname"><?php echo htmlspecialchars($bulletin['posted_by']); ?></span>
                                            <span class="poster-role role-<?php echo strtolower($bulletin['poster_role']); ?>">
                                                <?php echo ucfirst($bulletin['poster_role']); ?>
                                            </span>
                            </div>
                                        <span class="post-time"><?php 
                                            $date = new DateTime($bulletin['date_posted']);
                                            $now = new DateTime();
                                            $diff = $now->diff($date);
                                            
                                            if ($diff->days === 0) {
                                                if ($diff->h === 0) {
                                                    if ($diff->i === 0) {
                                                        echo 'Just now';
                                                    } else {
                                                        echo $diff->i . 'm ago';
                                                    }
                                                } else {
                                                    echo $diff->h . 'h ago';
                                                }
                                            } else if ($diff->days < 7) {
                                                echo $diff->days . 'd ago';
                                            } else {
                                                echo $date->format('M d, Y');
                                            }
                                        ?></span>
                            </div>
                                    <div class="post-meta">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="department-name">
                                                <?php echo htmlspecialchars($bulletin['department_name']); ?>
                                            </span>
                                            <?php if (!empty($bulletin['tag'])): ?>
                                                <div class="bulletin-tags d-inline-flex">
                                                    <?php foreach (explode(',', $bulletin['tag']) as $tag): ?>
                                                        <span class="bulletin-tag tag-<?php echo strtoupper(trim($tag)); ?>">
                                                            <?php echo htmlspecialchars(trim($tag)); ?>
                                                        </span>
                                                    <?php endforeach; ?>
                        </div>
                                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                                <h5 class="bulletin-title mb-2"><?php echo htmlspecialchars($bulletin['title']); ?></h5>
                                <p class="bulletin-description"><?php echo nl2br(htmlspecialchars($bulletin['description'])); ?></p>
            </div>
                    </div>
                    <?php
                    }
                } else {
                    echo '<div class="alert alert-info">No active bulletins found.</div>';
                }
                ?>
            </div>
        </div>
                                    <?php endif; ?>

        <?php if ($active_section === 'profile'): ?>
        <div class="container py-4">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title mb-4">My Profile</h5>
                            <div class="profile-picture-container">
                                <?php if (!empty($professor_data['profile_picture']) && file_exists($professor_data['profile_picture'])): ?>
                                    <img src="<?php echo htmlspecialchars($professor_data['profile_picture']); ?>" alt="Profile Picture" class="profile-picture">
                                <?php else: ?>
                                    <div class="profile-picture-placeholder">
                                        <i class="bi bi-person"></i>
                                    </div>
                                    <?php endif; ?>
                                <label class="profile-picture-upload" title="Change Profile Picture">
                                    <i class="bi bi-camera"></i>
                                    <input type="file" id="profilePictureInput" accept="image/*">
                                </label>
                                </div>
                            <div id="profilePictureError"></div>
                            
                            <div class="profile-info mt-4">
                                <table class="table table-borderless" style="width: auto; margin: 0 auto;">
                                    <tr>
                                        <td style="width: 120px; padding-right: 20px;">
                                            <label class="form-label fw-bold">Full Name</label>
                                        </td>
                                        <td style="width: 200px;">
                                            <p class="mb-0"><?php echo htmlspecialchars($professor_data['full_name']); ?></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding-right: 20px;">
                                            <label class="form-label fw-bold">Email</label>
                                        </td>
                                        <td>
                                            <p class="mb-0"><?php echo htmlspecialchars($professor_data['email']); ?></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="2" class="text-center pt-3">
                                            <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                                                <i class="bi bi-key"></i> Change Password
                                    </button>
                                        </td>
                                    </tr>
                                </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Change Password Modal -->
        <div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                        <h5 class="modal-title" id="changePasswordModalLabel">Change Password</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                            <form id="changePasswordForm">
                        <div class="modal-body">
                                <div class="mb-3">
                                <label for="currentPassword" class="form-label">Current Password</label>
                                <div class="password-field-container">
                                    <input type="password" class="form-control" id="currentPassword" name="current_password" required>
                                    <span class="password-toggle" onclick="togglePasswordVisibility(this)">
                                        <i class="bi bi-eye-slash-fill"></i>
                                    </span>
                                </div>
                                </div>
                                <div class="mb-3">
                                <label for="newPassword" class="form-label">New Password</label>
                                <div class="password-field-container">
                                    <input type="password" class="form-control" id="newPassword" name="new_password" required>
                                    <span class="password-toggle" onclick="togglePasswordVisibility(this)">
                                        <i class="bi bi-eye-slash-fill"></i>
                                    </span>
                                </div>
                                </div>
                                <div class="mb-3">
                                <label for="confirmPassword" class="form-label">Confirm New Password</label>
                                <div class="password-field-container">
                                    <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required>
                                    <span class="password-toggle" onclick="togglePasswordVisibility(this)">
                                        <i class="bi bi-eye-slash-fill"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-success">Change Password</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

        <!-- Confirmation Modal -->
        <div class="modal fade" id="confirmPasswordChangeModal" tabindex="-1" aria-labelledby="confirmPasswordChangeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="confirmPasswordChangeModalLabel">Confirm Password Change</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
                    <div class="modal-body">
                        Are you sure you want to change your password?
        </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-success" id="confirmPasswordChange">Yes, Change Password</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Result Modal -->
        <div class="modal fade" id="passwordResultModal" tabindex="-1" aria-labelledby="passwordResultModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="passwordResultModalLabel">Password Change Result</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="passwordResultMessage">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Profile picture upload handling
            const profilePictureInput = document.getElementById('profilePictureInput');
            const profilePictureError = document.getElementById('profilePictureError');
            const profilePictureContainer = document.querySelector('.profile-picture-container');

            if (profilePictureInput) {
                profilePictureInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (!file) return;

                    // Validate file type
                    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                    if (!allowedTypes.includes(file.type)) {
                        profilePictureError.textContent = 'Please select a valid image file (JPG, PNG, or GIF)';
                        return;
                    }

                    // Validate file size (max 5MB)
                    if (file.size > 5 * 1024 * 1024) {
                        profilePictureError.textContent = 'File size should not exceed 5MB';
                        return;
                    }

                    // Clear previous error
                    profilePictureError.textContent = '';

                    // Create FormData
                    const formData = new FormData();
                    formData.append('profile_picture', file);

                    // Show loading state
                    const uploadBtn = profilePictureContainer.querySelector('.profile-picture-upload');
                    const originalIcon = uploadBtn.innerHTML;
                    uploadBtn.innerHTML = '<i class="bi bi-arrow-repeat spin"></i>';
                    uploadBtn.style.pointerEvents = 'none';

                    // Upload profile picture
                    fetch('update_profile_picture.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Update profile picture display
                            const img = profilePictureContainer.querySelector('.profile-picture') || 
                                       document.createElement('img');
                            img.src = data.profile_picture;
                            img.alt = 'Profile Picture';
                            img.className = 'profile-picture';
                            
                            if (!profilePictureContainer.querySelector('.profile-picture')) {
                                profilePictureContainer.insertBefore(img, uploadBtn);
                                const placeholder = profilePictureContainer.querySelector('.profile-picture-placeholder');
                                if (placeholder) placeholder.remove();
                            }

                            // Show success message
                            profilePictureError.textContent = 'Profile picture updated successfully!';
                            profilePictureError.style.color = '#198754';
                        } else {
                            throw new Error(data.error || 'Failed to update profile picture');
                        }
                    })
                    .catch(error => {
                        profilePictureError.textContent = error.message;
                        profilePictureError.style.color = '#dc3545';
                    })
                    .finally(() => {
                        // Reset upload button
                        uploadBtn.innerHTML = originalIcon;
                        uploadBtn.style.pointerEvents = 'auto';
                        // Clear file input
                        profilePictureInput.value = '';
                    });
                });
            }

            // Password change form handling
            document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Get form data
                const formData = new FormData(this);
                const submitButton = this.querySelector('button[type="submit"]');
                
                // Validate passwords match
                if (formData.get('new_password') !== formData.get('confirm_password')) {
                    alert('New passwords do not match!');
                    return;
                }

                // Hide the change password modal first
                const changePasswordModal = bootstrap.Modal.getInstance(document.getElementById('changePasswordModal'));
                changePasswordModal.hide();

                // Show confirmation modal after the first modal is hidden
                document.getElementById('changePasswordModal').addEventListener('hidden.bs.modal', function handler() {
                    // Remove this event listener to prevent multiple bindings
                    this.removeEventListener('hidden.bs.modal', handler);
                    
                    // Show confirmation modal
                    const confirmModal = new bootstrap.Modal(document.getElementById('confirmPasswordChangeModal'));
                    confirmModal.show();
                });

                // Handle confirmation
                document.getElementById('confirmPasswordChange').onclick = function() {
                    // Show loading state in confirmation modal
                    this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Changing...';
                    this.disabled = true;

                    fetch('update_password.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        // Hide confirmation modal first
                        const confirmModal = bootstrap.Modal.getInstance(document.getElementById('confirmPasswordChangeModal'));
                        confirmModal.hide();

                        // Wait for confirmation modal to be hidden before showing result
                        document.getElementById('confirmPasswordChangeModal').addEventListener('hidden.bs.modal', function handler() {
                            // Remove this event listener to prevent multiple bindings
                            this.removeEventListener('hidden.bs.modal', handler);
                            
                            // Show result modal
                            const resultModal = new bootstrap.Modal(document.getElementById('passwordResultModal'));
                            const resultMessage = document.getElementById('passwordResultMessage');
                            
                            if (data.success) {
                                resultMessage.innerHTML = `
                                    <div class="alert alert-success">
                                        <strong>Success!</strong> Password changed successfully!
                                    </div>
                                `;
                                resultModal.show();
                                
                                // Close result modal after 2 seconds
                                setTimeout(() => {
                                    resultModal.hide();
                                    // Reset the original form
                                    document.getElementById('changePasswordForm').reset();
                                    // Reset all password fields to hidden
                                    document.querySelectorAll('.password-toggle i').forEach(icon => {
                                        icon.className = 'bi bi-eye-slash-fill';
                                    });
                                }, 2000);
                            } else {
                                throw new Error(data.error || 'Failed to change password');
                            }
                        });
                    })
                    .catch(error => {
                        // Hide confirmation modal first
                        const confirmModal = bootstrap.Modal.getInstance(document.getElementById('confirmPasswordChangeModal'));
                        confirmModal.hide();

                        // Wait for confirmation modal to be hidden before showing result
                        document.getElementById('confirmPasswordChangeModal').addEventListener('hidden.bs.modal', function handler() {
                            // Remove this event listener to prevent multiple bindings
                            this.removeEventListener('hidden.bs.modal', handler);
                            
                            // Show error in result modal
                            const resultModal = new bootstrap.Modal(document.getElementById('passwordResultModal'));
                            const resultMessage = document.getElementById('passwordResultMessage');
                            
                            resultMessage.innerHTML = `
                                <div class="alert alert-danger">
                                    <strong>Error!</strong> ${error.message}
                                </div>
                            `;
                            resultModal.show();
                        });
                    })
                    .finally(() => {
                        // Reset button state
                        this.innerHTML = 'Yes, Change Password';
                        this.disabled = false;
                    });
                };
            });

            // Reset result modal when it's closed
            document.getElementById('passwordResultModal').addEventListener('hidden.bs.modal', function () {
                document.getElementById('passwordResultMessage').innerHTML = '';
            });

            // Clear alerts when change password modal is closed
            document.getElementById('changePasswordModal').addEventListener('hidden.bs.modal', function () {
                // Reset form
                this.querySelector('form').reset();
                // Reset all password fields to hidden
                this.querySelectorAll('.password-toggle i').forEach(icon => {
                    icon.className = 'bi bi-eye-slash-fill';
                });
            });
        });

        function togglePasswordVisibility(toggleElement) {
            const input = toggleElement.parentElement.querySelector('input');
            const icon = toggleElement.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'bi bi-eye-fill';  // Show full eye when password is visible
            } else {
                input.type = 'password';
                icon.className = 'bi bi-eye-slash-fill';  // Show slashed eye when password is hidden
            }
        }
        </script>
        <?php endif; ?>

        <div class="content-section <?php echo $active_section === 'bulletins' ? 'active' : ''; ?>" id="bulletins">
            <div class="section-header">
                <h2 class="section-title">My Bulletins</h2>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#postBulletinModal">
                    <i class="bi bi-plus-lg"></i> Post New Bulletin
                </button>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Department</th>
                                    <th>Date Posted</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="bulletinsTableBody">
                                <!-- Bulletins will be loaded dynamically -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Post Bulletin Modal -->
    <div class="modal fade" id="postBulletinModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Post New Bulletin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="postBulletinForm">
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" class="form-control" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Content</label>
                            <textarea class="form-control" name="content" rows="5" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tags</label>
                            <input type="text" class="form-control" name="tags" placeholder="Separate tags with commas">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Attachments</label>
                            <input type="file" class="form-control" name="attachments[]" multiple>
                        </div>
                        <div class="text-end">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success">Post Bulletin</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global function for toggling read more
        window.toggleReadMore = function(button) {
            const descriptionDiv = button.previousElementSibling;
            const isCollapsed = descriptionDiv.classList.contains('collapsed');
            
            if (isCollapsed) {
                descriptionDiv.classList.remove('collapsed');
                button.textContent = 'Read less';
            } else {
                descriptionDiv.classList.add('collapsed');
                button.textContent = 'Read more';
            }
        };

        function validateDate(input) {
            const selectedDate = new Date(input.value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            if (selectedDate < today) {
                input.setCustomValidity('Please select a future date');
                return false;
            }
            input.setCustomValidity('');
            return true;
        }
        document.addEventListener('DOMContentLoaded', function() {
            // Sidebar toggle functionality
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            const mainHeader = document.querySelector('.main-header');

            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('active');
                mainContent.classList.toggle('sidebar-active');
                mainHeader.classList.toggle('sidebar-active');
            });

            // Image preview functionality
            const imageInput = document.querySelector('input[name="image"]');
            const imagePreview = document.getElementById('imagePreview');

            if (imageInput) {
                imageInput.addEventListener('change', function() {
                    if (this.files && this.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            imagePreview.src = e.target.result;
                            imagePreview.classList.remove('d-none');
                        };
                        reader.readAsDataURL(this.files[0]);
                    } else {
                        imagePreview.src = '#';
                        imagePreview.classList.add('d-none');
                    }
                });
            }

            // Form submission handling
            const bulletinForm = document.getElementById('bulletinForm');
            const successAlert = document.getElementById('successAlert');
            const errorAlert = document.getElementById('errorAlert');

            if (bulletinForm) {
                bulletinForm.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    
                    // Hide any existing alerts
                    const successAlert = document.getElementById('successAlert');
                    const errorAlert = document.getElementById('errorAlert');
                    successAlert.style.display = 'none';
                    errorAlert.style.display = 'none';

                    try {
                        const formData = new FormData(this);
                        
                        // Add selected tags to form data
                        const selectedTagsArray = Array.from(selectedTags);
                        formData.set('tags', selectedTagsArray.join(','));

                        // Log form data for debugging
                        for (let pair of formData.entries()) {
                            console.log('Form Data:', pair[0] + ':', pair[1]);
                        }

                        const response = await fetch('post_bulletin_new.php', {
                            method: 'POST',
                            body: formData
                        });

                        // Get the response text first for debugging
                        const responseText = await response.text();
                        console.log('Raw response:', responseText);

                        // Try to parse the JSON
                        let data;
                        try {
                            data = JSON.parse(responseText);
                        } catch (e) {
                            console.error('Failed to parse response:', e);
                            throw new Error('Invalid server response');
                        }

                        if (data.error) {
                            throw new Error(data.error);
                        }

                        // Show success message
                                successAlert.style.display = 'block';
                                errorAlert.style.display = 'none';
                                
                        // Reset form
                        this.reset();
                        // Reset selected tags array
                                selectedTags = [];
                                updateSelectedTags();
                                
                        // Reset image preview if it exists
                        const imagePreview = document.getElementById('imagePreview');
                        if (imagePreview) {
                            imagePreview.src = '#';
                            imagePreview.classList.add('d-none');
                        }
                        
                        // Refresh bulletins list
                        loadBulletins();
                                
                                // Hide success message after 3 seconds
                                setTimeout(() => {
                                    successAlert.style.display = 'none';
                                }, 3000);

                    } catch (error) {
                        console.error('Submission Error:', error);
                        errorAlert.textContent = error.message;
                        errorAlert.style.display = 'block';
                        successAlert.style.display = 'none';
                    }
                });
            }

            // Form reset handler
            bulletinForm.addEventListener('reset', function() {
                // Reset department to default option
                const departmentSelect = document.getElementById('department_id');
                if (departmentSelect) {
                    departmentSelect.value = '';
                    departmentSelect.classList.remove('is-invalid');
                }
                
                // Reset tags
                selectedTags = [];
                updateSelectedTags();
                
                // Reset image preview
                const imagePreview = document.getElementById('imagePreview');
                if (imagePreview) {
                    imagePreview.src = '#';
                    imagePreview.classList.add('d-none');
                }
            });

            // Department change handler
            const departmentSelect = document.getElementById('department_id');
            if (departmentSelect) {
                departmentSelect.addEventListener('change', function() {
                    if (this.value) {
                        this.classList.remove('is-invalid');
                        // Load tags for selected department
                        loadTags(this.value);
                    } else {
                        // Clear tags if no department selected
                        const tagCheckboxes = document.getElementById('tagCheckboxes');
                        if (tagCheckboxes) {
                            tagCheckboxes.innerHTML = '';
                        }
                        selectedTags = [];
                        updateSelectedTags();
                    }
                });
            }

            // Tags handling
            let selectedTags = [];
            const tagDropdown = document.getElementById('tagDropdown');
            const tagCheckboxes = document.getElementById('tagCheckboxes');
            const selectedTagsInput = document.getElementById('selectedTagsInput');
            const tagPlaceholder = document.getElementById('tagPlaceholder');
            const selectedTagsPreview = document.getElementById('selectedTagsPreview');

            // Function to load tags based on department
            async function loadTags(departmentId) {
                try {
                    const response = await fetch(`get_department_tags.php?department_id=${departmentId}`);
                    const tags = await response.json();

                    // Clear existing checkboxes and selected tags
                    tagCheckboxes.innerHTML = '';
                    selectedTags = [];
                    updateSelectedTags();

                    // Add checkboxes for each tag
                    tags.forEach(tag => {
                        const div = document.createElement('div');
                        div.className = 'form-check';
                        div.innerHTML = `
                            <input class="form-check-input" type="checkbox" value="${tag.tag_name}" id="tag${tag.tag_id}">
                            <label class="form-check-label" for="tag${tag.tag_id}">${tag.tag_name}</label>
                        `;
                        tagCheckboxes.appendChild(div);

                        // Add event listener to checkbox
                        const checkbox = div.querySelector('input[type="checkbox"]');
                        checkbox.addEventListener('change', function() {
                            if (this.checked) {
                                selectedTags.push(tag.tag_name);
                            } else {
                                selectedTags = selectedTags.filter(t => t !== tag.tag_name);
                            }
                            updateSelectedTags();
                        });
                    });
                } catch (error) {
                    console.error('Error loading tags:', error);
                    const errorDiv = document.createElement('div');
                    errorDiv.className = 'text-danger small';
                    errorDiv.textContent = 'Failed to load tags. Please try again.';
                    tagCheckboxes.innerHTML = '';
                    tagCheckboxes.appendChild(errorDiv);
                }
            }

            // Function to update selected tags display
            function updateSelectedTags() {
                const selectedTagsInput = document.getElementById('selectedTagsInput');
                
                if (selectedTags.length === 0) {
                    selectedTagsInput.value = '';
                    tagPlaceholder.style.display = 'block';
                    selectedTagsPreview.innerHTML = '';
                } else {
                    selectedTagsInput.value = selectedTags.join(',');
                    tagPlaceholder.style.display = 'none';
                    selectedTagsPreview.innerHTML = selectedTags.map(tag => `
                        <span class="selected-tag">
                            ${tag}
                            <i class="bi bi-x ms-1" onclick="removeTag('${tag}')"></i>
                        </span>
                    `).join('');
                }
            }

            // Function to remove a tag
            window.removeTag = function(tag) {
                selectedTags = selectedTags.filter(t => t !== tag);
                const checkbox = document.querySelector(`input[value="${tag}"]`);
                if (checkbox) {
                    checkbox.checked = false;
                }
                updateSelectedTags();
            };

            // Load initial tags if department is pre-selected
            if (departmentSelect && departmentSelect.value) {
                loadTags(departmentSelect.value);
            }

            // Bulletin filtering
            const filterButtons = document.querySelectorAll('.filter-btn-group .btn');
            let currentFilter = 'active';

            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const filter = this.dataset.filter;
                    
                    // Update button states
                    filterButtons.forEach(btn => {
                        btn.classList.remove('btn-success');
                        if (btn === this) {
                            btn.classList.add('btn-success');
                        }
                    });

                    currentFilter = filter;
                    loadBulletins();
                });
            });

            // Function to load bulletins
            async function loadBulletins() {
                try {
                    const response = await fetch(`get_professor_bulletins.php?status=${currentFilter}`);
                    const data = await response.json();
                    const bulletinsList = document.getElementById('bulletinsList');
                    
                    if (!bulletinsList) return;

                    // Show loading state first
                    bulletinsList.innerHTML = `
                        <div class="col-12">
                            <div class="text-center py-4">
                                <div class="spinner-border text-success" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <div class="mt-3 text-muted">Loading bulletins...</div>
                            </div>
                        </div>
                    `;

                    // Check if we received an error
                    if (data.error) {
                        console.error('Server error:', data.error);
                        bulletinsList.innerHTML = `
                            <div class="col-12">
                                <div class="alert alert-danger">
                                    <i class="bi bi-exclamation-circle me-2"></i>
                                    ${data.error}
                                </div>
                            </div>
                        `;
                        return;
                    }

                    // Ensure we have an array of bulletins
                    const bulletins = Array.isArray(data) ? data : [];

                    if (bulletins.length === 0) {
                        bulletinsList.innerHTML = `
                            <div class="col-12">
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    No ${currentFilter} bulletins found.
                                </div>
                            </div>
                        `;
                        return;
                    }

                    bulletins.sort((a, b) => new Date(b.date_posted) - new Date(a.date_posted));
                    bulletinsList.innerHTML = bulletins.map(bulletin => createBulletinHTML(bulletin)).join('');

                } catch (error) {
                    console.error('Error loading bulletins:', error);
                    const bulletinsList = document.getElementById('bulletinsList');
                    if (bulletinsList) {
                        bulletinsList.innerHTML = `
                            <div class="col-12">
                                <div class="alert alert-danger">
                                    <i class="bi bi-exclamation-circle me-2"></i>
                                    Failed to load bulletins. Please try again.
                                </div>
                            </div>
                        `;
                    }
                }
            }

            function createBulletinHTML(bulletin) {
                const isEdited = bulletin.date_updated && bulletin.date_updated !== bulletin.date_posted;
                const description = bulletin.description || '';
                const needsReadMore = description.length > 200;
                const truncatedDescription = needsReadMore ? 
                    `${description.substring(0, 200)}...` : 
                    description;

                let tagDisplay = '';
                if (bulletin.tag) {
                    const tags = bulletin.tag.split(',').map(tag => tag.trim()).filter(Boolean);
                    if (tags.length > 0) {
                        tagDisplay = `
                            <div class="bulletin-tags">
                                ${tags.map(tag => `
                                    <span class="bulletin-tag">${tag}</span>
                                `).join('')}
                            </div>
                        `;
                    }
                }

                // Check if the bulletin is from the current user (professor)
                const isOwnPost = bulletin.user_id === <?php echo $_SESSION['user_id']; ?>;

                return `
                    <div class="col-12">
                        <div class="bulletin-item ${bulletin.poster_role === 'admin' ? 'admin-post' : ''}">
                            <div class="card">
                                <div class="card-body position-relative">
                                    ${isOwnPost ? `
                                        <div class="bulletin-actions position-absolute top-0 end-0 m-2">
                                            <button class="btn btn-sm btn-outline-primary me-1" onclick="editBulletin(${bulletin.bulletin_id})" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteBulletin(${bulletin.bulletin_id})" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    ` : ''}
                                    ${bulletin.image_path ? `
                                        <img src="${bulletin.image_path}" class="card-img-top bulletin-image" alt="Bulletin image">
                                    ` : ''}
                                    <div class="bulletin-header">
                                        <div class="poster-name">
                                            <i class="bi bi-person-circle"></i>
                                            <span class="poster-fullname"><?php echo htmlspecialchars($bulletin['posted_by']); ?></span>
                                            <span class="poster-role role-<?php echo strtolower($bulletin['poster_role']); ?>">
                                                <?php echo ucfirst($bulletin['poster_role']); ?>
                                            </span>
                                        </div>
                                        <h5 class="bulletin-title">${bulletin.title}</h5>
                                        <div class="bulletin-meta">
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span class="department-name">
                                                    <?php echo htmlspecialchars($bulletin['department_name']); ?>
                                                </span>
                                                <?php if (!empty($bulletin['tag'])): ?>
                                                    <div class="bulletin-tags d-inline-flex">
                                                        <?php foreach (explode(',', $bulletin['tag']) as $tag): ?>
                                                            <span class="bulletin-tag tag-<?php echo strtoupper(trim($tag)); ?>">
                                                                <?php echo htmlspecialchars(trim($tag)); ?>
                                                            </span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="bulletin-description ${needsReadMore ? 'collapsed' : ''}">
                                        ${truncatedDescription}
                                    </div>
                                    ${needsReadMore ? `
                                        <button class="read-more-btn" onclick="toggleReadMore(this)">
                                            Read more
                                        </button>
                                    ` : ''}
                                    ${tagDisplay}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }

            // Function to format date and time
            function formatDateTime(dateString) {
                const date = new Date(dateString);
                const now = new Date();
                const diffInSeconds = Math.floor((now - date) / 1000);
                const diffInMinutes = Math.floor(diffInSeconds / 60);
                const diffInHours = Math.floor(diffInMinutes / 60);
                const diffInDays = Math.floor(diffInHours / 24);

                // If less than 24 hours ago, show relative time
                if (diffInDays === 0) {
                    if (diffInHours === 0) {
                        if (diffInMinutes === 0) {
                    return 'Just now';
                        }
                    return `${diffInMinutes}m ago`;
                    }
                    return `${diffInHours}h ago`;
                }
                
                // If less than 7 days ago, show days
                if (diffInDays < 7) {
                    return `${diffInDays}d ago`;
                }

                // For older posts, show just the date without time
                const options = { 
                    year: 'numeric', 
                    month: 'short', 
                    day: 'numeric'
                };
                return date.toLocaleDateString('en-US', options);
            }

            // Load bulletins when page loads
            if (document.getElementById('bulletinsList')) {
                loadBulletins();
                
                // Add event delegation for read more buttons
                document.getElementById('bulletinsList').addEventListener('click', function(e) {
                    if (e.target && e.target.matches('[data-action="toggle-read-more"]')) {
                        const button = e.target;
                        const descriptionDiv = button.previousElementSibling;
                        const isCollapsed = descriptionDiv.classList.contains('collapsed');
                        
                        if (isCollapsed) {
                            descriptionDiv.classList.remove('collapsed');
                            button.textContent = 'Read less';
                        } else {
                            descriptionDiv.classList.add('collapsed');
                            button.textContent = 'Read more';
                        }
                    }
                });
            }
        });
    </script>
</body>
</html> 
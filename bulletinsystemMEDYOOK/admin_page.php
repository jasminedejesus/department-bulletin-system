<?php
session_start();
require_once("connections.php");

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$connections = getDBConnection();

// Get active section from URL parameter, default to news
$active_section = isset($_GET['section']) ? $_GET['section'] : 'news';

// Get admin details
$admin_query = "SELECT u.*, d.department_name 
                FROM users_tbl u 
                LEFT JOIN departments_tbl d ON u.department_id = d.department_id 
                WHERE u.user_id = ?";
$stmt = mysqli_prepare($connections, $admin_query);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$admin_data = mysqli_stmt_get_result($stmt)->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | CvSU Silang</title>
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

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            left: -250px;
            top: 0;
            bottom: 0;
            width: var(--sidebar-width);
            background-color: white;
            padding: 1rem;
            z-index: 1040;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        .sidebar.active {
            left: 0;
        }

        .sidebar-logo {
            height: var(--header-height);
            display: flex;
            align-items: center;
            padding: 0 1rem;
            margin-bottom: 2rem;
        }

        .sidebar-logo img {
            height: 40px;
            width: auto;
        }

        .sidebar nav {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .nav-link {
            color: #666;
            padding: 0.75rem 1rem;
            border-radius: 5px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .nav-link:hover,
        .nav-link.active {
            color: var(--primary-green);
            background-color: rgba(59, 87, 54, 0.1);
        }

        .nav-link i {
            font-size: 1.2rem;
            width: 24px;
            color: inherit;
        }

        /* Main Content Styles */
        .main-content {
            margin-left: 0;
            padding: 1.5rem;
            padding-top: calc(var(--header-height) + 1rem);
            min-height: 100vh;
            transition: all 0.3s ease;
            width: 100%;
        }

        .main-content.sidebar-active {
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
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
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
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

        .welcome-message {
            margin: 1rem 0;
            color: var(--dark-green);
            font-size: 1.2rem;
            font-weight: 500;
        }

        .search-container {
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }

        .search-input {
            width: 100%;
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.875rem;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 2px rgba(59, 87, 54, 0.1);
        }

        /* Sidebar Toggle */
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
        }

        .sidebar-toggle:hover {
            color: var(--primary-green);
        }

        /* Content Section Styles */
        .content-section {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .content-section.active {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .main-content.sidebar-active {
                margin-left: 0;
                width: 100%;
            }

            .main-header.sidebar-active {
                left: 0;
            }

            .sidebar.active {
                left: 0;
                width: 100%;
            }
        }

        /* Table Styles */
        .bulletin-table {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-top: 1rem;
        }

        .bulletin-table th {
            background-color: var(--primary-green);
            color: white;
            font-weight: 500;
            padding: 1rem;
            white-space: nowrap;
        }

        .bulletin-table td {
            padding: 1rem;
            vertical-align: middle;
        }

        /* Action Buttons */
        .action-btn {
            padding: 0.4rem 0.8rem;
            border-radius: 4px;
            font-size: 0.875rem;
            transition: all 0.3s ease;
        }

        .add-btn {
            background-color: var(--primary-green);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .add-btn:hover {
            background-color: var(--dark-green);
            transform: translateY(-2px);
            color: white;
            text-decoration: none;
        }

        /* Logout Button */
        .logout-btn {
            position: absolute;
            bottom: 1rem;
            left: 1rem;
            right: 1rem;
            padding: 0.75rem;
            color: #666;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background-color: #f8f9fa;
            color: var(--primary-green);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 1.5rem;
            color: var(--dark-green);
            margin: 0;
        }

        /* Compact Form Styles */
        .admin-content-layout {
            max-width: 600px;
            margin: 0 auto;
            padding: 0;
        }

        .post-bulletin-form {
            background: white;
            padding: 1.20rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            width: 100%;
            margin: 0 auto;
        }

        .recent-bulletins {
            width: 100%;
            max-width: 584px;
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

        .form-control,
        .form-select {
            font-size: 0.85rem;
            padding: 0.375rem 0.75rem;
        }

        .form-control-sm,
        .form-select-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
        }

        /* Bulletin Card Styles */
        .bulletin-card {
            background: white;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .bulletin-img {
            height: 150px;
            object-fit: cover;
            width: 100%;
        }

        .bulletin-body {
            padding: 0.75rem;
        }

        .bulletin-title {
            font-size: 0.95rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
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

        /* Management Section Styles */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-title {
            font-size: 1.25rem;
            color: var(--dark-green);
            margin: 0;
            font-weight: 600;
        }

        .card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .table {
            margin: 0;
        }

        .table th {
            font-weight: 600;
            font-size: 0.875rem;
            padding: 1rem;
            color: #444;
        }

        .table td {
            padding: 1rem;
            font-size: 0.875rem;
            color: #666;
        }

        .table tbody tr:hover {
            background-color: rgba(59, 87, 54, 0.05);
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .status-active {
            background-color: rgba(25, 135, 84, 0.1);
            color: #198754;
        }

        .status-inactive {
            background-color: rgba(108, 117, 125, 0.1);
            color: #6c757d;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            border: none;
            background: transparent;
            color: #666;
            transition: all 0.2s;
        }

        .action-btn:hover {
            background-color: rgba(59, 87, 54, 0.1);
            color: var(--primary-green);
        }

        .btn-success {
            background-color: var(--primary-green);
            border-color: var(--primary-green);
        }

        .btn-success:hover {
            background-color: var(--dark-green);
            border-color: var(--dark-green);
        }

        /* Tag Select Styles */
        .dropdown-tags {
            position: relative;
        }

        .dropdown-tags .form-select {
            text-align: left;
            cursor: pointer;
            padding-right: 2rem;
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

        .dropdown-tags .selected-preview {
            display: flex;
            flex-wrap: wrap;
            gap: 0.25rem;
            max-width: calc(100% - 1.5rem);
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
        }

        .dropdown-tags .form-select[aria-expanded="true"]+.bi-chevron-down {
            transform: translateY(-50%) rotate(180deg);
        }

        .dropdown-tags .dropdown-menu {
            width: 100%;
            max-height: 240px;
            overflow-y: auto;
            padding: 0.5rem;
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

        .dropdown-tags .form-check-input:checked+.form-check-label {
            color: var(--primary-green);
            font-weight: 500;
        }

        .bulletin-item {
            background: white;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
            padding: 1rem;
            margin-bottom: 1rem;
            transition: max-height 0.3s ease;
        }

        .bulletin-item.expanded {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transform: translateY(-2px);
        }

        .bulletin-image-container {
            margin: -1rem -1rem 1rem -1rem;
            background: #f0f2f5;
        }

        .bulletin-image {
            width: 100%;
            height: auto;
            display: block;
        }

        .bulletin-header {
            margin-bottom: 0.5rem;
        }

        .posted-by {
            font-weight: 600;
            font-size: 0.938rem;
            color: #1c1e21;
        }

        .department-name {
            color: #65676b;
            font-size: 0.813rem;
            font-weight: 500;
        }

        .bulletin-tags {
            display: flex;
            gap: 0.375rem;
            flex-wrap: wrap;
            margin-left: 0.5rem;
        }

        .bulletin-tag {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
            background-color: rgba(59, 87, 54, 0.1);
            color: var(--primary-green);
            display: inline-flex;
            align-items: center;
            white-space: nowrap;
        }

        /* Department-specific tag colors */
        .tag-DIT,
        .tag-IT {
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

        .bulletin-meta {
            color: #65676b;
            font-size: 0.813rem;
            margin-top: 0.25rem;
        }

        .bulletin-edited {
            color: #65676b;
            font-size: 0.813rem;
            margin-left: 0.25rem;
        }

        .bulletin-content {
            padding: 0.75rem;
        }

        .bulletin-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1c1e21;
            margin-bottom: 0.75rem;
            line-height: 1.3;
        }

        .bulletin-description {
            color: #1c1e21;
            line-height: 1.4;
            font-size: 0.938rem;
            overflow: hidden;
            position: relative;
        }

        .bulletin-description.collapsed {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .read-more {
            color: #65676b;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            display: inline-block;
            margin-top: 0.25rem;
            text-decoration: none;
        }

        .read-more:hover {
            text-decoration: underline;
        }

        .post-time,
        .bulletin-edited {
            font-size: 0.75rem;
            color: #65676b;
        }

        .bulletin-edited {
            margin-left: 0.25rem;
        }

        .bulletin-header {
            margin-bottom: 0.75rem;
        }

        .bulletin-header-info {
            padding-bottom: 0.75rem;
            border-bottom: 1px solid #e4e6eb;
            margin-bottom: 0.75rem;
        }

        .bulletin-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1c1e21;
            margin-bottom: 0.75rem;
            line-height: 1.3;
        }

        /* Add styles for archived bulletins */
        .bulletin-item.archived {
            opacity: 0.8;
            background-color: #f8f9fa;
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .status-active {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .status-archived {
            background-color: #f5f5f5;
            color: #757575;
        }

        /* Filter Button Styles */
        .filter-btn-group {
            display: flex;
            gap: 2px;
        }

        .filter-btn-group .btn {
            width: 32px;
            height: 32px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            background-color: #e9ecef;
            border: none;
            color: #6c757d;
            transition: all 0.2s ease;
        }

        .filter-btn-group .btn i {
            font-size: 14px;
        }

        .filter-btn-group .btn:hover {
            background-color: #dee2e6;
            color: #495057;
        }

        .filter-btn-group .btn.btn-success {
            background-color: var(--primary-green);
            color: white;
        }

        .filter-btn-group .btn.btn-success:hover {
            background-color: var(--dark-green);
        }

        /* Add these button style overrides at the start of the style section */
        .modal .btn {
            padding: 4px 12px;
            font-size: 13px;
            border-radius: 3px;
            margin-left: 8px;
        }

        .modal .btn-outline-secondary {
            background: transparent;
            border: 1px solid #dee2e6;
            color: #6c757d;
        }

        .modal .btn-outline-secondary:hover {
            background: #f8f9fa;
            color: #6c757d;
            border-color: #dee2e6;
        }

        .modal .btn-success {
            background: #3b5736;
            border: none;
        }

        .modal .btn-success:hover {
            background: #2d4229;
        }

        .modal .btn-danger {
            background: #dc3545;
            border: none;
        }

        .modal .btn-danger:hover {
            background: #bb2d3b;
        }

        /* Add these styles for status badges */
        .status-badge {
            width: 24px;
            height: 24px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            font-size: 12px;
        }

        .status-active {
            background-color: rgba(59, 87, 54, 0.1);
            color: #3b5736;
        }

        .status-archived {
            background-color: rgba(108, 117, 125, 0.1);
            color: #6c757d;
        }

        /* Profile Section Styles */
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

        .spin {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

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
        }

        .password-toggle:hover {
            color: #495057;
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
    <div class="sidebar">
        <div class="search-container">
            <input type="text" class="search-input" id="searchBulletins" placeholder="Search bulletins...">
        </div>
        <nav>
            <a href="?section=news" class="nav-link <?php echo $active_section === 'news' ? 'active' : ''; ?>">
                <i class="bi bi-newspaper"></i>
                News and Events
            </a>
            <a href="?section=dashboard" class="nav-link <?php echo $active_section === 'dashboard' ? 'active' : ''; ?>">
                <i class="bi bi-speedometer2"></i>
                Dashboard
            </a>
            <a href="?section=profile" class="nav-link <?php echo $active_section === 'profile' ? 'active' : ''; ?>">
                <i class="bi bi-person-circle"></i>
                My Profile
            </a>
            <a href="?section=bulletins" class="nav-link <?php echo $active_section === 'bulletins' ? 'active' : ''; ?>">
                <i class="bi bi-megaphone"></i>
                Manage Bulletins
            </a>
            <a href="?section=users" class="nav-link <?php echo $active_section === 'users' ? 'active' : ''; ?>">
                <i class="bi bi-people"></i>
                Manage Users
            </a>
            <a href="?section=departments" class="nav-link <?php echo $active_section === 'departments' ? 'active' : ''; ?>">
                <i class="bi bi-house-door"></i>
                Manage Departments
            </a>
        </nav>
        <a href="logout.php" class="nav-link logout-btn">
            <i class="bi bi-box-arrow-right"></i>
            Log Out
        </a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <?php if ($active_section === 'news'): ?>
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

                    <form id="bulletinForm" action="post_bulletin.php" method="post" enctype="multipart/form-data">
                        <!-- Department and Tags row -->
                        <div class="mb-0">
                            <div class="row g-1">
                                <!-- Department -->
                                <div class="col">
                                    <label class="form-label small fw-bold mb-0">Department</label>
                                    <select class="form-select form-select-sm" name="department" id="departmentSelect" required>
                                        <option value="" selected disabled>Select Department</option>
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
            </div>

            <!-- Recent Bulletins -->
            <div class="recent-bulletins">
                <div class="mt-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0">Recent Bulletins</h6>
                        <div class="btn-group filter-btn-group" role="group" aria-label="Filter bulletins">
                            <button type="button" class="btn btn-success" data-filter="active" title="Show Active Bulletins">
                                <i class="bi bi-check-circle-fill"></i>
                            </button>
                            <button type="button" class="btn" data-filter="archived" title="Show Archived Bulletins">
                                <i class="bi bi-archive-fill"></i>
                            </button>
                        </div>
                    </div>
                    <div id="bulletinsList" class="row g-3">
                        <!-- Bulletins will load here -->
                    </div>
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
                                <?php if (!empty($admin_data['profile_picture']) && file_exists($admin_data['profile_picture'])): ?>
                                    <img src="<?php echo htmlspecialchars($admin_data['profile_picture']); ?>" alt="Profile Picture" class="profile-picture">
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
                                            <p class="mb-0"><?php echo htmlspecialchars($admin_data['full_name']); ?></p>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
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
        });
        </script>
        <?php endif; ?>

        <!-- Other Sections (Hidden by Default) -->
        <div class="content-section <?php echo $active_section === 'dashboard' ? 'active' : ''; ?>" id="dashboard">
            <div class="section-header">
                <h2 class="section-title">Dashboard Overview</h2>
            </div>
            <div class="row g-4">
                <!-- Total Users Card -->
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="flex-shrink-0">
                                    <i class="bi bi-people-fill fs-2 text-primary"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0">Total Users</h6>
                                </div>
                            </div>
                            <h2 class="mb-2 total-users">-</h2>
                            <div class="small text-muted">
                                <span class="admin-count">-</span> Admins •
                                <span class="professor-count">-</span> Professors •
                                <span class="student-count">-</span> Students
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Total Departments Card -->
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="flex-shrink-0">
                                    <i class="bi bi-house-door-fill fs-2 text-success"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0">Total Departments</h6>
                                </div>
                            </div>
                            <h2 class="mb-2 total-departments">-</h2>
                            <div class="small text-muted">Active Academic Departments</div>
                        </div>
                    </div>
                </div>

                <!-- Active Bulletins Card -->
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="flex-shrink-0">
                                    <i class="bi bi-megaphone-fill fs-2 text-info"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0">Active Bulletins</h6>
                                </div>
                            </div>
                            <h2 class="mb-2 active-bulletins">-</h2>
                            <div class="small text-muted">Currently Active Bulletins</div>
                        </div>
                    </div>
                </div>

                <!-- Archived Bulletins Card -->
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="flex-shrink-0">
                                    <i class="bi bi-archive-fill fs-2 text-warning"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h6 class="mb-0">Archived Bulletins</h6>
                                </div>
                            </div>
                            <h2 class="mb-2 archived-bulletins">-</h2>
                            <div class="small text-muted">Expired or Archived Bulletins</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="content-section <?php echo $active_section === 'bulletins' ? 'active' : ''; ?>" id="bulletins">
            <div class="section-header">
                <h2 class="section-title">Manage Bulletins</h2>
                <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addBulletinModal">
                    <i class="bi bi-plus-lg"></i> Add Bulletin
                </button>
            </div>

            <!-- Filter and Search Controls -->
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control" id="bulletinSearchInput" placeholder="Search by title...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="departmentFilterBulletin">
                                <option value="">All Departments</option>
                                <?php
                                $dept_query = "SELECT department_id, department_name FROM departments_tbl";
                                $dept_result = mysqli_query($connections, $dept_query);
                                while ($row = mysqli_fetch_assoc($dept_result)) {
                                    echo "<option value='{$row['department_id']}'>{$row['department_name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="statusFilter">
                                <option value="">All Status</option>
                                <option value="active">Active</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="sortBulletins">
                                <option value="newest">Newest First</option>
                                <option value="oldest">Oldest First</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="border-0">ID</th>
                                    <th class="border-0">Title</th>
                                    <th class="border-0">Posted By</th>
                                    <th class="border-0">Department</th>
                                    <th class="border-0">Date Posted</th>
                                    <th class="border-0">Expiration Date</th>
                                    <th class="border-0">Status</th>
                                    <th class="border-0">Actions</th>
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

        <!-- Add Bulletin Modal -->
        <div class="modal fade" id="addBulletinModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Bulletin</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="addBulletinForm" method="post" enctype="multipart/form-data">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="add_bulletin_department" class="form-label">Department</label>
                                    <select class="form-select" id="add_bulletin_department" name="department_id" required>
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
                                <div class="col-md-6">
                                    <label for="add_bulletin_expiration" class="form-label">Expiration Date</label>
                                    <input type="date" class="form-control" id="add_bulletin_expiration" name="expiration_date" required>
                                    <small class="text-muted">Status will be set automatically based on expiration date</small>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="add_bulletin_title" class="form-label">Title</label>
                                <input type="text" class="form-control" id="add_bulletin_title" name="title" required>
                            </div>
                            <div class="mb-3">
                                <label for="add_bulletin_description" class="form-label">Description</label>
                                <textarea class="form-control" id="add_bulletin_description" name="description" rows="4" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="add_bulletin_tags" class="form-label">Tags</label>
                                <select class="form-select" id="add_bulletin_tags" name="tags">
                                    <option value="">Select Tag</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="add_bulletin_image" class="form-label">Image (Optional)</label>
                                <input type="file" class="form-control" id="add_bulletin_image" name="image" accept="image/*">
                                <div class="mt-2">
                                    <img id="bulletinImagePreview" src="#" alt="Preview" style="max-width: 200px; display: none;">
                                </div>
                            </div>
                            <div class="text-end">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success">Add Bulletin</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Bulletin Modal -->
        <div class="modal fade" id="editBulletinModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Bulletin</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="editBulletinForm" method="post" enctype="multipart/form-data">
                            <input type="hidden" id="edit_bulletin_id" name="bulletin_id">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="edit_department" class="form-label">Department</label>
                                    <select class="form-select" id="edit_department" name="department_id" required>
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
                                <div class="col-md-6">
                                    <label for="edit_expiration_date" class="form-label">Expiration Date</label>
                                    <input type="date" class="form-control" id="edit_expiration_date" name="expiration_date" required>
                                    <small class="text-muted">Status will be set automatically based on expiration date</small>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="edit_title" class="form-label">Title</label>
                                <input type="text" class="form-control" id="edit_title" name="title" required>
                            </div>
                            <div class="mb-3">
                                <label for="edit_description" class="form-label">Description</label>
                                <textarea class="form-control" id="edit_description" name="description" rows="4" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="edit_tags" class="form-label">Tags</label>
                                <div class="dropdown-tags">
                                    <div class="form-select form-select-sm d-flex align-items-center flex-wrap" id="editTagDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="min-height: 31px; cursor: pointer;">
                                        <div id="editSelectedTagsPreview" class="d-flex flex-wrap gap-1" style="flex: 1; min-height: 20px;">
                                            <span class="text-muted" id="editTagPlaceholder">Select Tags</span>
                                        </div>
                                        <i class="bi bi-chevron-down ms-auto"></i>
                                    </div>
                                    <div class="dropdown-menu p-2 w-100" id="editTagDropdownMenu" style="max-height: 200px; overflow-y: auto;">
                                        <div id="editTagCheckboxes" class="d-flex flex-column gap-1">
                                            <!-- Tags will be populated here -->
                                        </div>
                                    </div>
                                    <input type="hidden" name="tags" id="editSelectedTagsInput">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="edit_image" class="form-label">Image (Optional)</label>
                                <input type="file" class="form-control" id="edit_image" name="image" accept="image/*">
                                <div class="mt-2">
                                    <img id="editImagePreview" src="#" alt="Preview" style="max-width: 200px; display: none;">
                                </div>
                                <input type="hidden" id="edit_current_image" name="current_image">
                            </div>
                            <div class="text-end">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Bulletin Modal -->
        <div class="modal fade" id="deleteBulletinModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Delete Bulletin</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to delete the bulletin "<span id="deleteBulletinTitle"></span>"?</p>
                        <p class="text-danger mb-0">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" id="confirmDeleteBulletinBtn">
                            <span class="normal-text">Delete Bulletin</span>
                            <span class="loading-text d-none">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                Deleting...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="content-section <?php echo $active_section === 'users' ? 'active' : ''; ?>" id="users">
            <div class="section-header">
                <h2 class="section-title">Manage Users</h2>
                <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                    <i class="bi bi-plus-lg"></i> Add User
                </button>
            </div>

            <!-- Filter and Search Controls -->
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control" id="userSearchInput" placeholder="Search by name...">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" id="departmentFilter">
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
                        <div class="col-md-4">
                            <select class="form-select" id="roleSort">
                                <option value="">Select Role</option>
                                <option value="admin">Admin</option>
                                <option value="professor">Professor</option>
                                <option value="student">Student</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="border-0">ID</th>
                                    <th class="border-0">Name</th>
                                    <th class="border-0">Email</th>
                                    <th class="border-0">Role</th>
                                    <th class="border-0">Department</th>
                                    <th class="border-0">Date Created</th>
                                    <th class="border-0 text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="usersTableBody">
                                <!-- Users will be loaded dynamically -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add User Modal -->
        <div class="modal fade" id="addUserModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="addUserForm" method="post" autocomplete="off">
                            <div class="mb-3">
                                <label for="add_full_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="add_full_name" name="full_name" required autocomplete="name">
                            </div>
                            <div class="mb-3">
                                <label for="add_email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="add_email" name="email" required autocomplete="email">
                            </div>
                            <div class="mb-3">
                                <label for="add_password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="add_password" name="password" required autocomplete="new-password">
                            </div>
                            <div class="mb-3">
                                <label for="add_role" class="form-label">Role</label>
                                <select class="form-select" id="add_role" name="role" required>
                                    <option value="">Select Role</option>
                                    <option value="admin">Admin</option>
                                    <option value="professor">Professor</option>
                                    <option value="student">Student</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="add_user_department" class="form-label">Department</label>
                                <select class="form-select" id="add_user_department" name="department_id">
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
                            <div class="text-end">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success">Add User</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit User Modal -->
        <div class="modal fade" id="editUserModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="editUserForm" method="post" autocomplete="off">
                            <input type="hidden" id="editUserId" name="user_id">
                            <div class="mb-3">
                                <label for="editFullName" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="editFullName" name="full_name" required>
                            </div>
                            <div class="mb-3">
                                <label for="editEmail" class="form-label">Email</label>
                                <input type="email" class="form-control" id="editEmail" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="editPassword" class="form-label">Password (leave blank to keep current)</label>
                                <input type="password" class="form-control" id="editPassword" name="password">
                            </div>
                            <div class="mb-3">
                                <label for="editRole" class="form-label">Role</label>
                                <select class="form-select" id="editRole" name="role" required>
                                    <option value="">Select Role</option>
                                    <option value="admin">Admin</option>
                                    <option value="professor">Professor</option>
                                    <option value="student">Student</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="editDepartment" class="form-label">Department</label>
                                <select class="form-select" id="editDepartment" name="department_id">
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
                            <div class="text-end">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete User Confirmation Modal -->
        <div class="modal fade" id="deleteUserModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Delete User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to delete the user "<span id="deleteUserName"></span>"?</p>
                        <p class="text-danger mb-0">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" id="confirmDeleteUserBtn">
                            <span class="normal-text">Delete User</span>
                            <span class="loading-text d-none">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                Deleting...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="content-section <?php echo $active_section === 'departments' ? 'active' : ''; ?>" id="departments">
            <div class="section-header">
                <h2 class="section-title">Manage Departments</h2>
                <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
                    <i class="bi bi-plus-lg"></i> Add Department
                </button>
            </div>

            <!-- Filter and Search Controls -->
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control" id="departmentSearchInput" placeholder="Search by department name...">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="border-0">ID</th>
                                    <th class="border-0">Department Name</th>
                                    <th class="border-0">Description</th>
                                    <th class="border-0 text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="departmentsTableBody">
                                <!-- Departments will be loaded dynamically -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Department Modal -->
        <div class="modal fade" id="addDepartmentModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Department</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="addDepartmentForm" method="post" autocomplete="off">
                            <div class="mb-3">
                                <label for="add_dept_name" class="form-label">Department Name</label>
                                <input type="text" class="form-control" id="add_dept_name" name="department_name" required>
                            </div>
                            <div class="mb-3">
                                <label for="add_dept_description" class="form-label">Description</label>
                                <textarea class="form-control" id="add_dept_description" name="description" rows="3" required></textarea>
                            </div>
                            <div class="text-end">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success">Add Department</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Department Modal -->
        <div class="modal fade" id="editDepartmentModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Department</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="editDepartmentForm" method="post" autocomplete="off">
                            <input type="hidden" id="editDepartmentId" name="department_id">
                            <div class="mb-3">
                                <label for="editDepartmentName" class="form-label">Department Name</label>
                                <input type="text" class="form-control" id="editDepartmentName" name="department_name" required>
                            </div>
                            <div class="mb-3">
                                <label for="editDescription" class="form-label">Description</label>
                                <textarea class="form-control" id="editDescription" name="description" rows="3" required></textarea>
                            </div>
                            <div class="text-end">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div class="modal fade" id="deleteDepartmentModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Delete Department</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to delete the department "<span id="deleteDepartmentName"></span>"?</p>
                        <p class="text-danger mb-0">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                            <span class="normal-text">Delete Department</span>
                            <span class="loading-text d-none">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                Deleting...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global function for formatting date and time
        function formatDateTime(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diffInMilliseconds = now - date;
            const diffInSeconds = Math.floor(diffInMilliseconds / 1000);
            const diffInMinutes = Math.floor(diffInSeconds / 60);
            const diffInHours = Math.floor(diffInMinutes / 60);
            const diffInDays = Math.floor(diffInHours / 24);

            // Format time
            const timeStr = date.toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            });

            // Format date
            const dateStr = date.toLocaleDateString('en-US', {
                month: 'short',
                day: 'numeric',
                year: date.getFullYear() !== now.getFullYear() ? 'numeric' : undefined
            });

            // Return relative time for recent posts
            if (diffInSeconds < 60) {
                return 'Just now';
            } else if (diffInMinutes < 60) {
                return `${diffInMinutes}m ago`;
            } else if (diffInHours < 24) {
                return `${diffInHours}h ago`;
            } else if (diffInDays === 1) {
                return `Yesterday at ${timeStr}`;
            } else if (diffInDays < 7) {
                return `${diffInDays}d ago`;
            } else {
                return `${dateStr} at ${timeStr}`;
            }
        }

        // Global function for toggling description
        function toggleDescription(button) {
            const description = button.previousElementSibling;
            const isCollapsed = description.classList.contains('collapsed');

            if (isCollapsed) {
                description.classList.remove('collapsed');
                button.textContent = 'See less';
            } else {
                description.classList.add('collapsed');
                button.textContent = 'See more';
            }
        }

        // Global helper function to get badge color based on role
        function getRoleBadgeColor(role) {
            switch (role) {
                case 'admin':
                    return 'danger';
                case 'professor':
                    return 'primary';
                case 'student':
                    return 'success';
                default:
                    return 'secondary';
            }
        }

        // Global function to show notifications
        function showNotification(type, message) {
            const alertContainer = document.createElement('div');
            alertContainer.className = 'position-fixed top-0 end-0 p-3';
            alertContainer.style.zIndex = '1050';

            const alert = document.createElement('div');
            alert.className = `alert alert-${type} alert-dismissible fade show`;
            alert.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="bi ${type === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle'} me-2"></i>
                    <div>${message}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;

            alertContainer.appendChild(alert);
            document.body.appendChild(alertContainer);

            // Auto dismiss after 3 seconds
            setTimeout(() => {
                alert.classList.remove('show');
                setTimeout(() => alertContainer.remove(), 150);
            }, 3000);
        }

        // Global function to edit user
        function editUser(user) {
            // Get the form elements
            const form = document.getElementById('editUserForm');
            const userIdInput = document.getElementById('editUserId');
            const fullNameInput = document.getElementById('editFullName');
            const emailInput = document.getElementById('editEmail');
            const roleSelect = document.getElementById('editRole');
            const departmentSelect = document.getElementById('editDepartment');
            const passwordInput = document.getElementById('editPassword');

            // Populate form with user data
            userIdInput.value = user.user_id;
            fullNameInput.value = user.full_name;
            emailInput.value = user.email;
            roleSelect.value = user.role;
            departmentSelect.value = user.department_id || '';
            passwordInput.value = ''; // Clear password field

            // Show edit modal
            const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
            editModal.show();
        }

        // Global function to delete user
        function deleteUser(userId, userName) {
            // Set the user name in the modal
            document.getElementById('deleteUserName').textContent = userName;

            // Get the delete confirmation modal
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteUserModal'));

            // Show the modal
            deleteModal.show();

            // Handle delete confirmation
            const confirmDeleteBtn = document.getElementById('confirmDeleteUserBtn');

            // Remove any existing event listeners
            const newConfirmBtn = confirmDeleteBtn.cloneNode(true);
            confirmDeleteBtn.parentNode.replaceChild(newConfirmBtn, confirmDeleteBtn);

            // Add new event listener
            newConfirmBtn.addEventListener('click', function() {
                // Show loading state
                const normalText = this.querySelector('.normal-text');
                const loadingText = this.querySelector('.loading-text');
                normalText.classList.add('d-none');
                loadingText.classList.remove('d-none');
                this.disabled = true;

                fetch('delete_user.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            user_id: userId
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Hide modal
                            deleteModal.hide();

                            // Show success notification
                            showNotification('success', 'User deleted successfully!');

                            // Reload users table
                            loadUsersTable();
                        } else {
                            throw new Error(data.error || 'Error deleting user');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showNotification('danger', error.message);
                    })
                    .finally(() => {
                        // Reset button state
                        normalText.classList.remove('d-none');
                        loadingText.classList.add('d-none');
                        this.disabled = false;
                    });
            });
        }

        // Global variables for user filtering and sorting
        let allUsers = [];

        // Function to apply user filters
        function applyUserFilters() {
            console.log('Applying user filters...');

            const searchTerm = document.getElementById('userSearchInput')?.value.toLowerCase() || '';
            const departmentId = document.getElementById('departmentFilter')?.value || '';
            const role = document.getElementById('roleSort')?.value || '';

            console.log('Filters:', {
                searchTerm,
                departmentId,
                role
            });
            console.log('Total users before filtering:', allUsers.length);

            const filteredUsers = allUsers.filter(user => {
                const nameMatch = !searchTerm ||
                    user.full_name.toLowerCase().includes(searchTerm) ||
                    user.email.toLowerCase().includes(searchTerm);
                const departmentMatch = !departmentId || user.department_id === departmentId;
                const roleMatch = !role || user.role === role;

                return nameMatch && departmentMatch && roleMatch;
            });

            console.log('Filtered users:', filteredUsers.length);
            updateUsersTable(filteredUsers);
        }

        // Function to update users table
        function updateUsersTable(users) {
            console.log('Updating users table with data:', users);
            const tbody = document.getElementById('usersTableBody');

            if (!tbody) {
                console.error('Users table body element not found');
                return;
            }

            if (!Array.isArray(users) || users.length === 0) {
                console.log('No users to display');
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center">No users found matching the criteria.</td>
                    </tr>
                `;
                return;
            }

            try {
                tbody.innerHTML = users.map(user => {
                    console.log('Processing user:', user);
                    return `
                        <tr>
                            <td>${user.user_id || ''}</td>
                            <td>${user.full_name || ''}</td>
                            <td>${user.email || ''}</td>
                            <td><span class="badge bg-${getRoleBadgeColor(user.role)}">${user.role || ''}</span></td>
                            <td>${user.department_name || ''}</td>
                            <td>${user.date_created ? formatDateTime(user.date_created) : ''}</td>
                            <td class="text-end">
                                <div class="action-buttons">
                                    <button class="btn btn-sm btn-outline-primary me-1" onclick='editUser(${JSON.stringify(user)})'>
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteUser('${user.user_id}', '${(user.full_name || '').replace(/'/g, "\\'")}')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');
            } catch (error) {
                console.error('Error updating users table:', error);
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center text-danger">Error displaying users: ${error.message}</td>
                    </tr>
                `;
            }
        }

        // Modified loadUsersTable function
        function loadUsersTable() {
            console.log('Loading users table...');
            const tbody = document.getElementById('usersTableBody');

            if (!tbody) {
                console.error('Users table body element not found');
                return;
            }

            // Show loading state
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center">
                        <div class="spinner-border spinner-border-sm" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        Loading users...
                    </td>
                </tr>
            `;

            fetch('get_users.php')
                .then(response => response.text())
                .then(text => {
                    console.log('Raw response:', text);
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('JSON parse error:', e);
                        throw new Error('Invalid response format: ' + text);
                    }
                })
                .then(data => {
                    console.log('Parsed users data:', data);

                    if (data.error) {
                        throw new Error(data.error);
                    }

                    if (!Array.isArray(data)) {
                        throw new Error('Expected array of users, got: ' + typeof data);
                    }

                    // Store all users globally
                    allUsers = data;

                    // Show all users initially
                    updateUsersTable(allUsers);
                })
                .catch(error => {
                    console.error('Error loading users:', error);
                    tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center text-danger">
                            <i class="bi bi-exclamation-circle me-2"></i>
                            Error loading users: ${error.message}
                        </td>
                    </tr>
                `;
                });
        }

        // Initialize event listeners when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            const mainHeader = document.querySelector('.main-header');
            const sidebarToggle = document.querySelector('#sidebarToggle');

            // Function to toggle sidebar
            function toggleSidebar() {
                sidebar.classList.toggle('active');
                mainContent.classList.toggle('sidebar-active');
                mainHeader.classList.toggle('sidebar-active');

                // Store sidebar state in localStorage
                localStorage.setItem('sidebarActive', sidebar.classList.contains('active'));
            }

            // Initialize sidebar state from localStorage
            const sidebarActive = localStorage.getItem('sidebarActive') === 'true';
            if (sidebarActive) {
                sidebar.classList.add('active');
                mainContent.classList.add('sidebar-active');
                mainHeader.classList.add('sidebar-active');
            }

            // Toggle sidebar when button is clicked
            sidebarToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                toggleSidebar();
            });

            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(event) {
                const isMobile = window.innerWidth <= 768;
                const isClickInside = sidebar.contains(event.target) || sidebarToggle.contains(event.target);

                if (isMobile && !isClickInside && sidebar.classList.contains('active')) {
                    toggleSidebar();
                }
            });

            // Prevent closing when clicking inside sidebar
            sidebar.addEventListener('click', function(event) {
                event.stopPropagation();
            });

            // Handle window resize
            let resizeTimer;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function() {
                    const isMobile = window.innerWidth <= 768;
                    if (isMobile && sidebar.classList.contains('active')) {
                        toggleSidebar();
                    }
                }, 250);
            });

            // Initialize user management if we're in the users section
            if (window.location.search.includes('section=users')) {
                console.log('Initial load of users table');
                loadUsersTable();

                // Handle Add User form submission
                const addUserForm = document.getElementById('addUserForm');
                if (addUserForm) {
                    addUserForm.addEventListener('submit', function(e) {
                        e.preventDefault();
                        console.log('Add user form submitted');

                        const submitButton = this.querySelector('button[type="submit"]');
                        const originalButtonText = submitButton.innerHTML;
                        submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Adding...';
                        submitButton.disabled = true;

                        const formData = new FormData(this);

                        fetch('add_user.php', {
                                method: 'POST',
                                body: formData
                            })
                            .then(response => response.text())
                            .then(text => {
                                console.log('Raw response:', text);
                                return JSON.parse(text);
                            })
                            .then(data => {
                                console.log('Parsed response:', data);
                                if (data.success) {
                                    showNotification('success', 'User added successfully!');
                                    const modal = bootstrap.Modal.getInstance(document.getElementById('addUserModal'));
                                    modal.hide();
                                    this.reset();
                                    loadUsersTable();
                                } else {
                                    throw new Error(data.error || 'Failed to add user');
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                showNotification('danger', error.message);
                            })
                            .finally(() => {
                                submitButton.innerHTML = originalButtonText;
                                submitButton.disabled = false;
                            });
                    });
                }

                // Handle Edit User form submission
                const editUserForm = document.getElementById('editUserForm');
                if (editUserForm) {
                    editUserForm.addEventListener('submit', function(e) {
                        e.preventDefault();
                        console.log('Edit user form submitted');

                        const submitButton = this.querySelector('button[type="submit"]');
                        const originalButtonText = submitButton.innerHTML;
                        submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
                        submitButton.disabled = true;

                        const formData = new FormData(this);

                        fetch('edit_user.php', {
                                method: 'POST',
                                body: formData
                            })
                            .then(response => response.text())
                            .then(text => {
                                console.log('Raw response:', text);
                                return JSON.parse(text);
                            })
                            .then(data => {
                                console.log('Parsed response:', data);
                                if (data.success) {
                                    showNotification('success', 'User updated successfully!');
                                    const modal = bootstrap.Modal.getInstance(document.getElementById('editUserModal'));
                                    modal.hide();
                                    loadUsersTable();
                                } else {
                                    throw new Error(data.error || 'Failed to update user');
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                showNotification('danger', error.message);
                            })
                            .finally(() => {
                                submitButton.innerHTML = originalButtonText;
                                submitButton.disabled = false;
                            });
                    });
                }

                // Initialize filter event listeners
                const userSearchInput = document.getElementById('userSearchInput');
                const departmentFilter = document.getElementById('departmentFilter');
                const roleSort = document.getElementById('roleSort');

                if (userSearchInput) {
                    let searchTimeout;
                    userSearchInput.addEventListener('input', function() {
                        clearTimeout(searchTimeout);
                        searchTimeout = setTimeout(() => {
                            console.log('Search input changed:', this.value);
                            applyUserFilters();
                        }, 300);
                    });
                }

                if (departmentFilter) {
                    departmentFilter.addEventListener('change', function() {
                        console.log('Department filter changed:', this.value);
                        applyUserFilters();
                    });
                }

                if (roleSort) {
                    roleSort.addEventListener('change', function() {
                        console.log('Role filter changed:', this.value);
                        applyUserFilters();
                    });
                }
            }

            // Add event listener for section changes
            document.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', function() {
                    if (this.getAttribute('href') === '?section=users') {
                        console.log('Loading users table after navigation');
                        loadUsersTable();
                        initializeUserFormHandlers();
                    }
                });
            });

            // Initialize image preview functionality
            const imageInput = document.getElementById('image');
            const imagePreview = document.getElementById('imagePreview');

            if (imageInput && imagePreview) {
                imageInput.addEventListener('change', function() {
                    if (this.files && this.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            imagePreview.src = e.target.result;
                            imagePreview.style.display = 'block';
                        };
                        reader.readAsDataURL(this.files[0]);
                    }
                });
            }

            // Initialize bulletin posting functionality if we're in the post section
            if (!window.location.search.includes('section=') || window.location.search.includes('section=post')) {
                // Initialize tag selection functionality
                const selectedTags = new Set();
                const tagDropdown = document.getElementById('tagDropdown');
                const tagCheckboxes = document.getElementById('tagCheckboxes');
                const selectedTagsPreview = document.getElementById('selectedTagsPreview');
                const tagPlaceholder = document.getElementById('tagPlaceholder');

                // Function to update tags based on selected department
                function updateTags(departmentId) {
                    console.log('Updating tags for department:', departmentId);

                    // Clear existing tags
                    tagCheckboxes.innerHTML = '';
                    selectedTags.clear();
                    updateTagsDisplay();

                    // If no department selected, disable tag dropdown
                    if (!departmentId) {
                        tagDropdown.classList.add('disabled');
                        return;
                    }

                    // Enable tag dropdown and show loading state
                    tagDropdown.classList.remove('disabled');
                    tagCheckboxes.innerHTML = '<div class="text-center py-2">Loading tags...</div>';

                    // Fetch tags for the selected department
                    fetch(`get_department_tags.php?department_id=${departmentId}`)
                        .then(response => {
                            console.log('Response status:', response.status);
                            return response.text().then(text => {
                                try {
                                    console.log('Raw response:', text);
                                    const data = JSON.parse(text);
                                    return data;
                                } catch (e) {
                                    console.error('JSON parse error:', e);
                                    throw new Error('Invalid JSON response: ' + text);
                                }
                            });
                        })
                        .then(data => {
                            console.log('Parsed data:', data);
                            tagCheckboxes.innerHTML = ''; // Clear loading state

                            // Check if response contains an error
                            if (data.error) {
                                throw new Error(data.error);
                            }

                            if (!Array.isArray(data) || data.length === 0) {
                                tagCheckboxes.innerHTML = '<div class="text-center py-2">No tags available</div>';
                                return;
                            }

                            data.forEach(tag => {
                                if (!tag.tag_id || !tag.tag_name) {
                                    console.error('Invalid tag data:', tag);
                                    return;
                                }

                                const checkboxDiv = document.createElement('div');
                                checkboxDiv.className = 'form-check';
                                checkboxDiv.innerHTML = `
                                    <input class="form-check-input" type="checkbox" value="${tag.tag_name}" id="tag_${tag.tag_id}">
                                    <label class="form-check-label" for="tag_${tag.tag_id}">${tag.tag_name}</label>
                                `;

                                const checkbox = checkboxDiv.querySelector('input');
                                checkbox.addEventListener('change', function() {
                                    if (this.checked) {
                                        selectedTags.add(this.value);
                                    } else {
                                        selectedTags.delete(this.value);
                                    }
                                    updateTagsDisplay();
                                });

                                tagCheckboxes.appendChild(checkboxDiv);
                            });
                        })
                        .catch(error => {
                            console.error('Error fetching tags:', error);
                            tagCheckboxes.innerHTML = `<div class="text-center py-2 text-danger">Error loading tags: ${error.message}</div>`;
                        });
                }

                // Function to update the tags display
                function updateTagsDisplay() {
                    if (selectedTags.size === 0) {
                        selectedTagsPreview.innerHTML = '';
                        tagPlaceholder.style.display = 'block';
                        tagDropdown.classList.remove('has-selected');
                    } else {
                        tagPlaceholder.style.display = 'none';
                        tagDropdown.classList.add('has-selected');
                        selectedTagsPreview.innerHTML = Array.from(selectedTags).map(tag => `
                            <span class="selected-tag">
                                ${tag}
                                <i class="bi bi-x ms-1" onclick="removeTag('${tag}')"></i>
                            </span>
                        `).join('');
                    }
                }

                // Function to remove a tag
                window.removeTag = function(tag) {
                    selectedTags.delete(tag);
                    const checkbox = document.querySelector(`input[value="${tag}"]`);
                    if (checkbox) {
                        checkbox.checked = false;
                    }
                    updateTagsDisplay();
                };

                // Initialize department change handler
                const departmentSelect = document.getElementById('departmentSelect');
                if (departmentSelect) {
                    departmentSelect.addEventListener('change', function() {
                        updateTags(this.value);
                    });
                }

                // Handle form submission
                const bulletinForm = document.getElementById('bulletinForm');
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
                            console.log('Selected tags:', selectedTagsArray);
                            formData.set('tags', selectedTagsArray.join(','));

                            // Log form data for debugging
                            for (let pair of formData.entries()) {
                                console.log(pair[0] + ':', pair[1]);
                            }

                            const response = await fetch('post_bulletin_new.php', {
                                method: 'POST',
                                body: formData
                            });

                            // Check if response is ok
                            if (!response.ok) {
                                throw new Error(`HTTP error! status: ${response.status}`);
                            }

                            // Get the response text first for debugging
                            const responseText = await response.text();
                            console.log('Raw response:', responseText);

                            // Try to parse the JSON
                            let data;
                            try {
                                data = JSON.parse(responseText);
                            } catch (error) {
                                console.error('JSON parse error:', error);
                                throw new Error('Invalid response format from server');
                            }

                            console.log('Parsed response:', data);

                            if (data.success) {
                                // Show success message
                                successAlert.textContent = data.message || 'Bulletin posted successfully!';
                                successAlert.style.display = 'block';

                                // Reset form and clear selections
                                this.reset();
                                selectedTags.clear();
                                updateTagsDisplay();

                                // Clear image preview if exists
                                const imagePreview = document.getElementById('imagePreview');
                                if (imagePreview) {
                                    imagePreview.src = '#';
                                    imagePreview.classList.add('d-none');
                                }

                                // Reload the bulletins list
                                loadRecentBulletins('active');

                            } else {
                                throw new Error(data.error || 'An error occurred while posting the bulletin.');
                            }
                        } catch (error) {
                            console.error('Error:', error);
                            errorAlert.textContent = error.message;
                            errorAlert.style.display = 'block';
                        }
                    });
                }
            }
        });

        // Global variables for department management
        let allDepartments = [];

        // Function to update departments table
        function updateDepartmentsTable(departments) {
            const tbody = document.getElementById('departmentsTableBody');

            if (departments.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="4" class="text-center">No departments found matching the criteria.</td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = departments.map(dept => `
                <tr>
                    <td>${dept.department_id}</td>
                    <td>${dept.department_name}</td>
                    <td>${dept.description}</td>
                    <td class="text-end">
                        <div class="action-buttons">
                            <button class="btn btn-sm btn-outline-primary me-1" onclick="editDepartment(${JSON.stringify(dept).replace(/"/g, '&quot;')})">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteDepartment(${dept.department_id}, '${dept.department_name.replace(/'/g, "\\'")}')">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        // Function to load departments table
        function loadDepartmentsTable() {
            console.log('Loading departments table...');
            const tbody = document.getElementById('departmentsTableBody');

            if (!tbody) {
                console.error('Departments table body element not found');
                return;
            }

            // Show loading state
            tbody.innerHTML = `
                <tr>
                    <td colspan="4" class="text-center">
                        <div class="spinner-border spinner-border-sm" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        Loading departments...
                    </td>
                </tr>
            `;

            fetch('get_departments.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Departments data:', data);
                    allDepartments = data;
                    applyDepartmentFilters();
                })
                .catch(error => {
                    console.error('Error loading departments:', error);
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="4" class="text-center text-danger">
                                <i class="bi bi-exclamation-circle me-2"></i>
                                Error loading departments: ${error.message}
                            </td>
                        </tr>
                    `;
                });
        }

        // Function to apply department filters
        function applyDepartmentFilters() {
            console.log('Applying department filters...');
            const searchTerm = document.getElementById('departmentSearchInput').value.toLowerCase();

            console.log('Current search term:', searchTerm);
            console.log('Total departments before filtering:', allDepartments.length);

            const filteredDepartments = allDepartments.filter(dept => {
                const nameMatch = !searchTerm || dept.department_name.toLowerCase().includes(searchTerm);
                return nameMatch;
            });

            console.log('Filtered departments:', filteredDepartments.length);
            updateDepartmentsTable(filteredDepartments);
        }

        // Function to edit department
        function editDepartment(department) {
            const form = document.getElementById('editDepartmentForm');
            const departmentIdInput = document.getElementById('editDepartmentId');
            const departmentNameInput = document.getElementById('editDepartmentName');
            const descriptionInput = document.getElementById('editDescription');

            departmentIdInput.value = department.department_id;
            departmentNameInput.value = department.department_name;
            descriptionInput.value = department.description;

            const editModal = new bootstrap.Modal(document.getElementById('editDepartmentModal'));
            editModal.show();
        }

        // Function to delete department
        function deleteDepartment(departmentId, departmentName) {
            // Set the department name in the modal
            document.getElementById('deleteDepartmentName').textContent = departmentName;

            // Get the delete confirmation modal
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteDepartmentModal'));

            // Show the modal
            deleteModal.show();

            // Handle delete confirmation
            const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');

            // Remove any existing event listeners
            const newConfirmBtn = confirmDeleteBtn.cloneNode(true);
            confirmDeleteBtn.parentNode.replaceChild(newConfirmBtn, confirmDeleteBtn);

            // Add new event listener
            newConfirmBtn.addEventListener('click', function() {
                // Show loading state
                const normalText = this.querySelector('.normal-text');
                const loadingText = this.querySelector('.loading-text');
                normalText.classList.add('d-none');
                loadingText.classList.remove('d-none');
                this.disabled = true;

                fetch('delete_department.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            department_id: departmentId
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Hide modal
                            deleteModal.hide();

                            // Show success notification
                            showNotification('success', 'Department deleted successfully!');

                            // Reload departments table
                            loadDepartmentsTable();
                        } else {
                            throw new Error(data.error || 'Error deleting department');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showNotification('danger', error.message);
                    })
                    .finally(() => {
                        // Reset button state
                        normalText.classList.remove('d-none');
                        loadingText.classList.add('d-none');
                        this.disabled = false;
                    });
            });
        }

        // Function to show notifications
        function showNotification(type, message) {
            const alertContainer = document.createElement('div');
            alertContainer.className = 'position-fixed top-0 end-0 p-3';
            alertContainer.style.zIndex = '1050';

            const alert = document.createElement('div');
            alert.className = `alert alert-${type} alert-dismissible fade show`;
            alert.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="bi ${type === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle'} me-2"></i>
                    <div>${message}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;

            alertContainer.appendChild(alert);
            document.body.appendChild(alertContainer);

            // Auto dismiss after 3 seconds
            setTimeout(() => {
                alert.classList.remove('show');
                setTimeout(() => alertContainer.remove(), 150);
            }, 3000);
        }

        // Function to initialize department form handlers
        function initializeDepartmentFormHandlers() {
            const addDepartmentForm = document.getElementById('addDepartmentForm');
            const editDepartmentForm = document.getElementById('editDepartmentForm');

            if (addDepartmentForm) {
                addDepartmentForm.addEventListener('submit', function(e) {
                    e.preventDefault();

                    const submitButton = this.querySelector('button[type="submit"]');
                    const originalButtonText = submitButton.innerHTML;
                    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Adding...';
                    submitButton.disabled = true;

                    const formData = new FormData(this);

                    fetch('add_department.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showNotification('success', 'Department added successfully!');
                                const modal = bootstrap.Modal.getInstance(document.getElementById('addDepartmentModal'));
                                modal.hide();
                                this.reset();
                                loadDepartmentsTable();
                            } else {
                                showNotification('danger', data.error || 'Error adding department');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showNotification('danger', 'Error adding department: ' + error.message);
                        })
                        .finally(() => {
                            submitButton.innerHTML = originalButtonText;
                            submitButton.disabled = false;
                        });
                });
            }

            if (editDepartmentForm) {
                editDepartmentForm.addEventListener('submit', function(e) {
                    e.preventDefault();

                    const submitButton = this.querySelector('button[type="submit"]');
                    const originalButtonText = submitButton.innerHTML;
                    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
                    submitButton.disabled = true;

                    const formData = new FormData(this);

                    fetch('edit_department.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showNotification('success', 'Department updated successfully!');
                                const modal = bootstrap.Modal.getInstance(document.getElementById('editDepartmentModal'));
                                modal.hide();
                                loadDepartmentsTable();
                            } else {
                                showNotification('danger', data.error || 'Error updating department');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showNotification('danger', 'Error updating department: ' + error.message);
                        })
                        .finally(() => {
                            submitButton.innerHTML = originalButtonText;
                            submitButton.disabled = false;
                        });
                });
            }
        }

        // Initialize event listeners when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            // ... existing code ...

            // Initialize department management if we're in the departments section
            if (window.location.search.includes('section=departments')) {
                console.log('Initial load of departments table');
                loadDepartmentsTable();
                initializeDepartmentFormHandlers();

                // Initialize filter event listeners
                const departmentSearchInput = document.getElementById('departmentSearchInput');

                if (departmentSearchInput) {
                    let searchTimeout;
                    departmentSearchInput.addEventListener('input', function() {
                        clearTimeout(searchTimeout);
                        searchTimeout = setTimeout(() => {
                            console.log('Department search input changed:', this.value);
                            applyDepartmentFilters();
                        }, 300);
                    });
                }
            }

            // Initialize bulletin management if we're in the bulletins section
            if (window.location.search.includes('section=bulletins')) {
                console.log('Initializing bulletins management...');
                loadBulletinsTable(); // Load bulletins immediately

                // Handle Add Bulletin form submission
                const addBulletinForm = document.getElementById('addBulletinForm');
                if (addBulletinForm) {
                    addBulletinForm.addEventListener('submit', function(e) {
                        e.preventDefault();

                        const submitButton = this.querySelector('button[type="submit"]');
                        const originalButtonText = submitButton.innerHTML;
                        submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Adding...';
                        submitButton.disabled = true;

                        const formData = new FormData(this);

                        // Convert date format if needed
                        const dateInput = formData.get('expiration_date');
                        if (dateInput) {
                            const [year, month, day] = dateInput.split('-');
                            formData.set('expiration_date', `${day}/${month}/${year}`);
                        }

                        fetch('add_bulletin.php', {
                                method: 'POST',
                                body: formData
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    // Show success notification
                                    showNotification('success', 'Bulletin added successfully!');

                                    // Close modal
                                    const modal = bootstrap.Modal.getInstance(document.getElementById('addBulletinModal'));
                                    modal.hide();

                                    // Reset form
                                    this.reset();

                                    // Clear image preview if exists
                                    const imagePreview = document.getElementById('bulletinImagePreview');
                                    if (imagePreview) {
                                        imagePreview.src = '#';
                                        imagePreview.style.display = 'none';
                                    }

                                    // Reload bulletins table
                                    loadBulletinsTable();
                                } else {
                                    throw new Error(data.error || 'Failed to add bulletin');
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                showNotification('danger', error.message);
                            })
                            .finally(() => {
                                // Reset button state
                                submitButton.innerHTML = originalButtonText;
                                submitButton.disabled = false;
                            });
                    });
                }

                // Handle tag loading for Add Bulletin modal
                const addBulletinDepartmentSelect = document.getElementById('add_bulletin_department');
                const addBulletinTagsSelect = document.getElementById('add_bulletin_tags');

                if (addBulletinDepartmentSelect) {
                    addBulletinDepartmentSelect.addEventListener('change', function() {
                        const departmentId = this.value;

                        // Reset tags dropdown
                        addBulletinTagsSelect.innerHTML = '<option value="">Select Tag</option>';

                        if (!departmentId) {
                            addBulletinTagsSelect.disabled = true;
                            return;
                        }

                        // Show loading state
                        addBulletinTagsSelect.disabled = true;
                        addBulletinTagsSelect.innerHTML = '<option value="">Loading tags...</option>';

                        // Fetch tags for selected department
                        fetch(`get_department_tags.php?department_id=${departmentId}`)
                            .then(response => response.json())
                            .then(data => {
                                addBulletinTagsSelect.innerHTML = '<option value="">Select Tag</option>';

                                if (Array.isArray(data) && data.length > 0) {
                                    data.forEach(tag => {
                                        const option = document.createElement('option');
                                        option.value = tag.tag_name;
                                        option.textContent = tag.tag_name;
                                        addBulletinTagsSelect.appendChild(option);
                                    });
                                    addBulletinTagsSelect.disabled = false;
                                } else {
                                    addBulletinTagsSelect.innerHTML = '<option value="">No tags available</option>';
                                }
                            })
                            .catch(error => {
                                console.error('Error loading tags:', error);
                                addBulletinTagsSelect.innerHTML = '<option value="">Error loading tags</option>';
                            });
                    });
                }

                // Initialize filter event listeners
                const bulletinSearchInput = document.getElementById('bulletinSearchInput');
                const departmentFilterBulletin = document.getElementById('departmentFilterBulletin');
                const statusFilter = document.getElementById('statusFilter');
                const sortBulletins = document.getElementById('sortBulletins');

                if (bulletinSearchInput) {
                    bulletinSearchInput.addEventListener('input', function() {
                        applyBulletinFilters();
                    });
                }

                if (departmentFilterBulletin) {
                    departmentFilterBulletin.addEventListener('change', function() {
                        applyBulletinFilters();
                    });
                }

                if (statusFilter) {
                    statusFilter.addEventListener('change', function() {
                        applyBulletinFilters();
                    });
                }

                if (sortBulletins) {
                    sortBulletins.addEventListener('change', function() {
                        applyBulletinFilters();
                    });
                }
            }

            // Add event listener for section changes
            document.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', function() {
                    const href = this.getAttribute('href');
                    if (href === '?section=departments') {
                        console.log('Loading departments table after navigation');
                        loadDepartmentsTable();
                        initializeDepartmentFormHandlers();
                    } else if (href === '?section=bulletins') {
                        console.log('Loading bulletins table after navigation');
                        loadBulletinsTable();
                        initializeBulletinFormHandlers();
                    }
                });
            });
        });

        // Global variables for bulletin management
        let allBulletins = [];

        // Function to check if a bulletin is expired
        function isBulletinExpired(expirationDate) {
            const today = new Date();
            today.setHours(0, 0, 0, 0); // Set to start of day for accurate comparison
            const expDate = new Date(expirationDate);
            expDate.setHours(0, 0, 0, 0); // Set to start of day for accurate comparison
            return expDate <= today;
        }

        // Function to apply bulletin filters
        function applyBulletinFilters() {
            if (!allBulletins) {
                console.error('No bulletins data available');
                return;
            }

            const searchTerm = document.getElementById('bulletinSearchInput')?.value.toLowerCase() || '';
            const departmentId = document.getElementById('departmentFilterBulletin')?.value || '';
            const status = document.getElementById('statusFilter')?.value || '';
            const sortOrder = document.getElementById('sortBulletins')?.value || 'newest';

            let filteredBulletins = allBulletins.filter(bulletin => {
                const titleMatch = !searchTerm || bulletin.title.toLowerCase().includes(searchTerm);
                const departmentMatch = !departmentId || bulletin.department_id === departmentId;

                // Check if bulletin should be considered archived due to expiration
                const isExpired = isBulletinExpired(bulletin.expiration_date);
                const effectiveStatus = isExpired ? 'archived' : bulletin.status;

                const statusMatch = !status || effectiveStatus === status;

                return titleMatch && departmentMatch && statusMatch;
            });

            // Sort bulletins
            filteredBulletins.sort((a, b) => {
                const dateA = new Date(a.date_posted);
                const dateB = new Date(b.date_posted);
                return sortOrder === 'newest' ? dateB - dateA : dateA - dateB;
            });

            updateBulletinsTable(filteredBulletins);
        }

        // Function to update bulletins table
        function updateBulletinsTable(bulletins) {
            const tbody = document.getElementById('bulletinsTableBody');

            if (!tbody) {
                console.error('Bulletins table body element not found');
                return;
            }

            if (bulletins.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="9" class="text-center">No bulletins found matching the criteria.</td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = bulletins.map(bulletin => {
                const isExpired = isBulletinExpired(bulletin.expiration_date);
                const effectiveStatus = isExpired ? 'archived' : bulletin.status;

                return `
                <tr>
                    <td>${bulletin.bulletin_id}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            ${bulletin.image_path ? `
                                <div class="me-3" style="width: 40px; height: 40px;">
                                    <img src="${bulletin.image_path}" class="rounded" style="width: 100%; height: 100%; object-fit: cover;">
                                </div>
                            ` : ''}
                            <div class="fw-medium text-dark">${bulletin.title}</div>
                        </div>
                    </td>
                    <td>${bulletin.poster_name}</td>
                    <td>${bulletin.department_name}</td>
                    <td>${formatDateTime(bulletin.date_posted)}</td>
                    <td>${new Date(bulletin.expiration_date).toLocaleDateString()}</td>
                    <td>
                        <span class="badge ${effectiveStatus === 'active' ? 'bg-success' : 'bg-secondary'}">
                            ${effectiveStatus.charAt(0).toUpperCase() + effectiveStatus.slice(1)}
                        </span>
                    </td>
                    <td class="text-end">
                        <div class="action-buttons">
                            <button class="btn btn-sm btn-outline-primary me-1" onclick="editBulletin(${JSON.stringify(bulletin).replace(/"/g, '&quot;')})">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteBulletin(${bulletin.bulletin_id}, '${bulletin.title.replace(/'/g, "\\'")}')">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `
            }).join('');
        }

        // Function to load bulletins table
        function loadBulletinsTable() {
            const tableBody = document.getElementById('bulletinsTableBody');
            const departmentFilter = document.getElementById('departmentFilterBulletin').value;
            const searchQuery = document.getElementById('bulletinSearchInput').value.toLowerCase();

            fetch('get_bulletins.php')
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        throw new Error(data.error);
                    }

                    // Filter bulletins based on department and search query
                    const filteredBulletins = data.filter(bulletin => {
                        const matchesDepartment = !departmentFilter || bulletin.department_id === departmentFilter;
                        const matchesSearch = !searchQuery || 
                            bulletin.title.toLowerCase().includes(searchQuery) || 
                            bulletin.description.toLowerCase().includes(searchQuery);
                        return matchesDepartment && matchesSearch;
                    });

                    // Clear table
                    tableBody.innerHTML = '';

                    // Add bulletins to table
                    filteredBulletins.forEach(bulletin => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${bulletin.bulletin_id}</td>
                            <td>${bulletin.title}</td>
                            <td>${bulletin.poster_name}</td>
                            <td>${bulletin.department_name}</td>
                            <td>${formatDate(bulletin.date_posted)}</td>
                            <td>${formatDate(bulletin.expiration_date)}</td>
                            <td>
                                <span class="badge ${bulletin.status === 'active' ? 'bg-success' : 'bg-secondary'}">
                                    ${bulletin.status}
                                </span>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-info me-1" onclick="viewBulletinDetails(${JSON.stringify(bulletin).replace(/"/g, '&quot;')})">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-primary me-1" onclick="editBulletin(${bulletin.bulletin_id})">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="deleteBulletin(${bulletin.bulletin_id}, '${bulletin.title.replace(/'/g, "\\'")}')">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        `;
                        tableBody.appendChild(row);
                    });
                })
                .catch(error => {
                    console.error('Error loading bulletins:', error);
                    tableBody.innerHTML = `
                        <tr>
                            <td colspan="8" class="text-center text-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                Error loading bulletins: ${error.message}
                            </td>
                        </tr>
                    `;
                });
        }

        // Function to initialize bulletin form handlers
        function initializeBulletinFormHandlers() {
            // Image preview for add form
            const addImageInput = document.getElementById('add_bulletin_image');
            const imagePreview = document.getElementById('bulletinImagePreview');

            if (addImageInput && imagePreview) {
                addImageInput.addEventListener('change', function() {
                    if (this.files && this.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            imagePreview.src = e.target.result;
                            imagePreview.style.display = 'block';
                        };
                        reader.readAsDataURL(this.files[0]);
                    }
                });
            }

            // Add Bulletin Form Handler
            const addBulletinForm = document.getElementById('addBulletinForm');
            if (addBulletinForm) {
                addBulletinForm.addEventListener('submit', function(e) {
                    e.preventDefault();

                    const submitButton = this.querySelector('button[type="submit"]');
                    const originalButtonText = submitButton.innerHTML;
                    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Adding...';
                    submitButton.disabled = true;

                    const formData = new FormData(this);

                    // Convert date format from yyyy-mm-dd to dd/mm/yyyy
                    const dateInput = formData.get('expiration_date');
                    if (dateInput) {
                        const [year, month, day] = dateInput.split('-');
                        if (year && month && day) {
                            formData.set('expiration_date', `${day}/${month}/${year}`);
                        }
                    }

                    console.log('Adding bulletin with expiration date:', formData.get('expiration_date'));

                    fetch('add_bulletin.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showNotification('success', 'Bulletin added successfully!');
                                const modal = bootstrap.Modal.getInstance(document.getElementById('addBulletinModal'));
                                modal.hide();
                                this.reset();
                                if (imagePreview) {
                                    imagePreview.src = '#';
                                    imagePreview.style.display = 'none';
                                }
                                loadBulletinsTable();
                            } else {
                                throw new Error(data.error || 'Error adding bulletin');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showNotification('danger', 'Error adding bulletin: ' + error.message);
                        })
                        .finally(() => {
                            submitButton.innerHTML = originalButtonText;
                            submitButton.disabled = false;
                        });
                });
            }

            // Edit Bulletin Form Handler
            const editBulletinForm = document.getElementById('editBulletinForm');
            if (editBulletinForm) {
                editBulletinForm.addEventListener('submit', function(e) {
                    e.preventDefault();

                    const submitButton = this.querySelector('button[type="submit"]');
                    const originalButtonText = submitButton.innerHTML;
                    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
                    submitButton.disabled = true;

                    const formData = new FormData(this);

                    // Ensure proper date format
                    const dateInput = formData.get('expiration_date');
                    if (dateInput) {
                        const [year, month, day] = dateInput.split('-');
                        if (year && month && day) {
                            formData.set('expiration_date', `${day}/${month}/${year}`);
                        }
                    }

                    console.log('Submitting bulletin edit:', {
                        id: formData.get('bulletin_id'),
                        status: formData.get('status'),
                        expiration: formData.get('expiration_date')
                    });

                    fetch('edit_bulletin.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showNotification('success', 'Bulletin updated successfully!');
                                const modal = bootstrap.Modal.getInstance(document.getElementById('editBulletinModal'));
                                modal.hide();
                                loadBulletinsTable();
                            } else {
                                throw new Error(data.error || 'Error updating bulletin');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showNotification('danger', 'Error updating bulletin: ' + error.message);
                        })
                        .finally(() => {
                            submitButton.innerHTML = originalButtonText;
                            submitButton.disabled = false;
                        });
                });
            }
        }

        // Function to edit bulletin
        function editBulletin(bulletin) {
            console.log('Editing bulletin:', bulletin);

            // Get form elements
            const form = document.getElementById('editBulletinForm');
            const bulletinIdInput = document.getElementById('edit_bulletin_id');
            const titleInput = document.getElementById('edit_title');
            const descriptionInput = document.getElementById('edit_description');
            const departmentSelect = document.getElementById('edit_department');
            const expirationDateInput = document.getElementById('edit_expiration_date');
            const statusSelect = document.getElementById('edit_status');
            const tagsInput = document.getElementById('edit_tags');
            const currentImageInput = document.getElementById('edit_current_image');
            const imagePreview = document.getElementById('editImagePreview');

            // Convert expiration date from MySQL format (yyyy-mm-dd) to input format
            const expDate = new Date(bulletin.expiration_date);
            const formattedDate = expDate.toISOString().split('T')[0];

            // Initialize variables for selected tags
            const selectedTags = new Set(bulletin.tag ? bulletin.tag.split(',').map(t => t.trim()) : []);

            // Populate form with bulletin data
            bulletinIdInput.value = bulletin.bulletin_id;
            titleInput.value = bulletin.title;
            descriptionInput.value = bulletin.description;
            departmentSelect.value = bulletin.department_id;
            expirationDateInput.value = formattedDate;

            // Function to update tags based on department
            function updateEditTags(departmentId) {
                const tagCheckboxes = document.getElementById('editTagCheckboxes');
                const tagPlaceholder = document.getElementById('editTagPlaceholder');
                const selectedTagsPreview = document.getElementById('editSelectedTagsPreview');
                const selectedTagsInput = document.getElementById('editSelectedTagsInput');

                // Show loading state
                tagCheckboxes.innerHTML = '<div class="text-center py-2">Loading tags...</div>';

                fetch(`get_department_tags.php?department_id=${departmentId}`)
                    .then(response => response.json())
                    .then(data => {
                        tagCheckboxes.innerHTML = '';

                        if (!Array.isArray(data) || data.length === 0) {
                            tagCheckboxes.innerHTML = '<div class="text-center py-2">No tags available</div>';
                            return;
                        }

                        data.forEach(tag => {
                            const checkboxDiv = document.createElement('div');
                            checkboxDiv.className = 'form-check';
                            checkboxDiv.innerHTML = `
                                <input class="form-check-input" type="checkbox" value="${tag.tag_name}" 
                                    id="edit_tag_${tag.tag_id}" ${selectedTags.has(tag.tag_name) ? 'checked' : ''}>
                                <label class="form-check-label" for="edit_tag_${tag.tag_id}">${tag.tag_name}</label>
                            `;

                            const checkbox = checkboxDiv.querySelector('input');
                            checkbox.addEventListener('change', function() {
                                if (this.checked) {
                                    selectedTags.add(this.value);
                                } else {
                                    selectedTags.delete(this.value);
                                }
                                updateEditTagsDisplay();
                            });

                            tagCheckboxes.appendChild(checkboxDiv);
                        });

                        updateEditTagsDisplay();
                    })
                    .catch(error => {
                        console.error('Error fetching tags:', error);
                        tagCheckboxes.innerHTML = `<div class="text-center py-2 text-danger">Error loading tags</div>`;
                    });

                function updateEditTagsDisplay() {
                    if (selectedTags.size === 0) {
                        selectedTagsPreview.innerHTML = '';
                        tagPlaceholder.style.display = 'block';
                    } else {
                        tagPlaceholder.style.display = 'none';
                        selectedTagsPreview.innerHTML = Array.from(selectedTags).map(tag => `
                            <span class="selected-tag">
                                ${tag}
                                <i class="bi bi-x ms-1" onclick="removeEditTag('${tag}')"></i>
                            </span>
                        `).join('');
                    }
                    selectedTagsInput.value = Array.from(selectedTags).join(',');
                }
            }

            // Add department change handler
            departmentSelect.addEventListener('change', function() {
                selectedTags.clear();
                updateEditTags(this.value);
            });

            // Initial load of tags
            updateEditTags(bulletin.department_id);

            // Handle image preview
            if (bulletin.image_path) {
                currentImageInput.value = bulletin.image_path;
                imagePreview.src = bulletin.image_path;
                imagePreview.style.display = 'block';
            } else {
                currentImageInput.value = '';
                imagePreview.style.display = 'none';
            }

            // Show edit modal
            const editModal = new bootstrap.Modal(document.getElementById('editBulletinModal'));
            editModal.show();

            // Handle form submission
            form.onsubmit = async function(e) {
                e.preventDefault();

                const submitButton = this.querySelector('button[type="submit"]');
                const originalButtonText = submitButton.innerHTML;
                submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
                submitButton.disabled = true;

                try {
                    const formData = new FormData(this);

                    // Convert date format if needed
                    const dateInput = formData.get('expiration_date');
                    if (dateInput) {
                        const [year, month, day] = dateInput.split('-');
                        formData.set('expiration_date', `${day}/${month}/${year}`);
                    }

                    const response = await fetch('edit_bulletin.php', {
                        method: 'POST',
                        body: formData
                    });

                    const responseText = await response.text();
                    console.log('Raw response:', responseText);

                    let data;
                    try {
                        data = JSON.parse(responseText);
                    } catch (error) {
                        console.error('JSON parse error:', error);
                        throw new Error('Invalid response format from server');
                    }

                    if (data.success) {
                        showNotification('success', 'Bulletin updated successfully!');
                        editModal.hide();
                        loadBulletinsTable();
                    } else {
                        throw new Error(data.error || 'Error updating bulletin');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showNotification('danger', error.message);
                } finally {
                    submitButton.innerHTML = originalButtonText;
                    submitButton.disabled = false;
                }
            };
        }

        // Function to delete bulletin
        function deleteBulletin(bulletinId, bulletinTitle) {
            console.log('Deleting bulletin:', bulletinId, bulletinTitle);

            // Set the bulletin title in the confirmation modal
            document.getElementById('deleteBulletinTitle').textContent = bulletinTitle;

            // Show the delete confirmation modal
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteBulletinModal'));
            deleteModal.show();

            // Handle delete confirmation
            const confirmDeleteBtn = document.getElementById('confirmDeleteBulletinBtn');

            // Remove any existing event listeners
            const newConfirmBtn = confirmDeleteBtn.cloneNode(true);
            confirmDeleteBtn.parentNode.replaceChild(newConfirmBtn, confirmDeleteBtn);

            // Add new event listener
            newConfirmBtn.addEventListener('click', async function() {
                // Show loading state
                const normalText = this.querySelector('.normal-text');
                const loadingText = this.querySelector('.loading-text');
                normalText.classList.add('d-none');
                loadingText.classList.remove('d-none');
                this.disabled = true;

                try {
                    const response = await fetch('delete_bulletin.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            bulletin_id: bulletinId
                        })
                    });

                    const responseText = await response.text();
                    console.log('Raw response:', responseText);

                    let data;
                    try {
                        data = JSON.parse(responseText);
                    } catch (error) {
                        console.error('JSON parse error:', error);
                        throw new Error('Invalid response format from server');
                    }

                    if (data.success) {
                        deleteModal.hide();
                        showNotification('success', 'Bulletin deleted successfully!');
                        loadRecentBulletins('active'); // Reload the bulletins list
                    } else {
                        throw new Error(data.error || 'Error deleting bulletin');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showNotification('danger', error.message);
                } finally {
                    // Reset button state
                    normalText.classList.remove('d-none');
                    loadingText.classList.add('d-none');
                    this.disabled = false;
                }
            });
        }

        // Utility functions
        function getDepartmentCode(departmentName) {
            return departmentName ? departmentName.split(' ')[0].toUpperCase() : '';
        }

        function getTagClass(tag, departmentName) {
            const deptCode = getDepartmentCode(departmentName);
            return `bulletin-tag tag-${deptCode}`;
        }

        // Function to check if a bulletin is expired
        function isBulletinExpired(expirationDate) {
            const today = new Date();
            today.setHours(0, 0, 0, 0); // Set to start of day for accurate comparison
            const expDate = new Date(expirationDate);
            expDate.setHours(0, 0, 0, 0); // Set to start of day for accurate comparison
            return expDate <= today;
        }

        // Function to create bulletin HTML
        function createBulletinHTML(bulletin) {
            console.log('Creating HTML for bulletin:', bulletin);

            const isEdited = bulletin.date_updated !== bulletin.date_posted;
            const deptCode = getDepartmentCode(bulletin.department_name);
            const wordCount = bulletin.description.trim().split(/\s+/).length;
            const needsReadMore = wordCount > 50;
            const isExpired = isBulletinExpired(bulletin.expiration_date);
            const effectiveStatus = isExpired ? 'archived' : bulletin.status;

            // Handle tags display
            let tagDisplay = '';
            if (bulletin.tag) {
                const tags = bulletin.tag.split(',').map(tag => tag.trim()).filter(Boolean);
                if (tags.length > 0) {
                    tagDisplay = `
                        <div class="bulletin-tags">
                            ${tags.map(tag => `
                                <span class="bulletin-tag tag-${tag.toUpperCase()}">
                                    ${tag}
                                </span>
                            `).join('')}
                        </div>
                    `;
                }
            }

            return `
                <div class="bulletin-item ${effectiveStatus === 'archived' ? 'archived' : ''} position-relative">
                    <button class="btn btn-sm text-danger border-0 position-absolute end-0 top-0 mt-2 me-2" 
                            onclick="deleteBulletin(${bulletin.bulletin_id}, '${bulletin.title.replace(/'/g, "\\'")}')"
                            style="padding: 0.25rem; background: none; z-index: 1;"
                            title="Delete bulletin">
                        <i class="bi bi-trash"></i>
                    </button>
                    ${bulletin.image_path ? `
                        <div class="bulletin-image-container">
                            <img src="${bulletin.image_path}" class="bulletin-image" alt="${bulletin.title}">
                        </div>
                    ` : ''}
                    <div class="bulletin-content">
                        <div class="bulletin-header">
                            <div class="bulletin-header-info">
                                <div class="d-flex flex-column">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="posted-by">${bulletin.poster_name}</div>
                                        <span class="post-time">${formatDateTime(bulletin.date_posted)}</span>
                                        ${isEdited ? `<span class="bulletin-edited">(edited ${formatDateTime(bulletin.date_updated)})</span>` : ''}
                                    </div>
                                    <div class="d-flex align-items-center gap-2 mt-1">
                                        <div class="department-name">${bulletin.department_name}</div>
                                        ${tagDisplay}
                                    </div>
                                </div>
                            </div>
                            <h3 class="bulletin-title">${bulletin.title}</h3>
                            <div class="bulletin-description ${needsReadMore ? 'collapsed' : ''}">${bulletin.description}</div>
                            ${needsReadMore ? `<button type="button" class="read-more border-0 bg-transparent p-0" onclick="toggleDescription(this)">See more</button>` : ''}
                        </div>
                    </div>
                </div>
            `;
        }

        // Function to load recent bulletins
        function loadRecentBulletins(filter = 'active') {
            console.log('Loading bulletins with filter:', filter);
            const bulletinsList = document.getElementById('bulletinsList');
            if (!bulletinsList) return;

            // Show loading state
            bulletinsList.innerHTML = `
                <div class="col-12 text-center">
                    <div class="spinner-border spinner-border-sm" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    Loading bulletins...
                </div>
            `;

            // Fetch bulletins with the selected filter
            fetch('get_bulletins.php?status=' + filter)
                .then(response => response.json())
                .then(data => {
                    console.log('Received bulletins:', data);
                    
                    if (data.error) {
                        throw new Error(data.error);
                    }

                    if (data.length === 0) {
                        bulletinsList.innerHTML = `
                            <div class="col-12">
                                <div class="alert alert-info">
                                    No ${filter} bulletins found.
                                </div>
                            </div>
                        `;
                        return;
                    }

                    // Render bulletins
                    bulletinsList.innerHTML = data.map(bulletin => {
                        const isExpired = new Date(bulletin.expiration_date) < new Date();
                        const statusClass = isExpired ? 'status-archived' : 'status-active';
                        const statusText = isExpired ? 'Archived' : 'Active';
                        
                        return `
                            <div class="col-12">
                                <div class="bulletin-item ${isExpired ? 'archived' : ''}">
                                    ${bulletin.image_path ? `
                                        <div class="bulletin-image-container">
                                            <img src="${bulletin.image_path}" alt="${bulletin.title}" class="bulletin-image">
                                        </div>
                                    ` : ''}
                                    <div class="bulletin-content">
                                        <div class="bulletin-header">
                                            <div class="d-flex align-items-center justify-content-between mb-2">
                                                <div class="d-flex align-items-center">
                                                    <div class="poster-avatar me-2">
                                                        <img src="${bulletin.profile_picture || 'img/default-avatar.png'}" 
                                                             alt="${bulletin.poster_name}" 
                                                             class="rounded-circle"
                                                             style="width: 32px; height: 32px; object-fit: cover;">
                                                    </div>
                                                    <div class="posted-by">${bulletin.poster_name}</div>
                                                    <div class="department-name ms-2">${bulletin.department_name}</div>
                                                    <div class="bulletin-tags ms-2">
                                                        ${bulletin.tag ? `
                                                            <span class="bulletin-tag tag-${bulletin.tag}">${bulletin.tag}</span>
                                                        ` : ''}
                                                    </div>
                                                </div>
                                                <div class="bulletin-meta text-muted">
                                                    <span class="post-time">${formatDate(bulletin.date_posted)}</span>
                                                    ${bulletin.date_updated ? `
                                                        <span class="bulletin-edited">(Edited ${formatEditedDate(bulletin.date_updated)})</span>
                                                    ` : ''}
                                                </div>
                                            </div>
                                        </div>
                                        <h5 class="bulletin-title">${bulletin.title}</h5>
                                        <div class="bulletin-description ${bulletin.description.length > 200 ? 'collapsed' : ''}">
                                            ${bulletin.description}
                                        </div>
                                        ${bulletin.description.length > 200 ? `
                                            <a href="#" class="read-more" onclick="toggleDescription(this); return false;">
                                                Read more
                                            </a>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        `;
                    }).join('');
                })
                .catch(error => {
                    console.error('Error loading bulletins:', error);
                    bulletinsList.innerHTML = `
                        <div class="col-12">
                            <div class="alert alert-danger">
                                Error loading bulletins. Please try again later.
                            </div>
                        </div>
                    `;
                });
        }

        // Initialize filter buttons
        document.addEventListener('DOMContentLoaded', function() {
            const filterButtons = document.querySelectorAll('.filter-btn-group .btn');
            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Remove selected class and btn-success from all buttons
                    filterButtons.forEach(btn => {
                        btn.classList.remove('selected', 'btn-success');
                    });

                    // Add selected class and btn-success to clicked button
                    this.classList.add('selected', 'btn-success');

                    // Load bulletins with the selected filter
                    loadRecentBulletins(this.dataset.filter);
                });
            });

            // Load active bulletins by default
            if (window.location.search.includes('section=news') || !window.location.search.includes('section=')) {
                const activeButton = document.querySelector('.filter-btn-group .btn[data-filter="active"]');
                if (activeButton) {
                    activeButton.classList.add('selected', 'btn-success');
                }
                loadRecentBulletins('active');
            }
        });

        // Function to toggle bulletin description
        function toggleDescription(element) {
            const description = element.previousElementSibling;
            if (description.classList.contains('collapsed')) {
                description.classList.remove('collapsed');
                element.textContent = 'Show less';
            } else {
                description.classList.add('collapsed');
                element.textContent = 'Read more';
            }
        }

        // Function to format date like Facebook
        function formatDate(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diffTime = Math.abs(now - date);
            const diffMinutes = Math.floor(diffTime / (1000 * 60));
            const diffHours = Math.floor(diffTime / (1000 * 60 * 60));
            const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));
            
            if (diffMinutes < 1) {
                return 'Just now';
            } else if (diffMinutes < 60) {
                return `${diffMinutes}m`;
            } else if (diffHours < 24) {
                return `${diffHours}h`;
            } else if (diffDays === 1) {
                return 'Yesterday';
            } else if (diffDays < 7) {
                return `${diffDays}d`;
            } else {
                return date.toLocaleDateString('en-US', { 
                    month: 'short', 
                    day: 'numeric' 
                });
            }
        }

        // Function to format edited date (always show full date for edits)
        function formatEditedDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', { 
                month: 'short', 
                day: 'numeric',
                hour: 'numeric',
                minute: 'numeric',
                hour12: true
            });
        }

        // ... rest of the existing code ...

        // Function to remove a tag in edit mode
        window.removeEditTag = function(tag) {
            const selectedTags = new Set(document.getElementById('editSelectedTagsInput').value.split(',').filter(Boolean));
            selectedTags.delete(tag);

            // Update checkbox state
            const checkbox = document.querySelector(`#editTagCheckboxes input[value="${tag}"]`);
            if (checkbox) {
                checkbox.checked = false;
            }

            // Update display
            const tagPlaceholder = document.getElementById('editTagPlaceholder');
            const selectedTagsPreview = document.getElementById('editSelectedTagsPreview');
            const selectedTagsInput = document.getElementById('editSelectedTagsInput');

            if (selectedTags.size === 0) {
                selectedTagsPreview.innerHTML = '';
                tagPlaceholder.style.display = 'block';
            } else {
                tagPlaceholder.style.display = 'none';
                selectedTagsPreview.innerHTML = Array.from(selectedTags).map(t => `
                    <span class="selected-tag">
                        ${t}
                        <i class="bi bi-x ms-1" onclick="removeEditTag('${t}')"></i>
                    </span>
                `).join('');
            }
            selectedTagsInput.value = Array.from(selectedTags).join(',');
        };

        // Function to load dashboard statistics
        function loadDashboardStats() {
            fetch('get_dashboard_stats.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update total users
                        document.querySelector('.total-users').textContent = data.total_users;

                        // Update user role counts
                        document.querySelector('.admin-count').textContent = data.users_by_role.admin || 0;
                        document.querySelector('.professor-count').textContent = data.users_by_role.professor || 0;
                        document.querySelector('.student-count').textContent = data.users_by_role.student || 0;

                        // Update departments count
                        document.querySelector('.total-departments').textContent = data.total_departments;

                        // Update bulletins counts
                        document.querySelector('.active-bulletins').textContent = data.active_bulletins;
                        document.querySelector('.archived-bulletins').textContent = data.archived_bulletins;
                    } else {
                        console.error('Error loading dashboard stats:', data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        // Load dashboard stats when the dashboard section is shown
        document.addEventListener('DOMContentLoaded', function() {
            const dashboardSection = document.getElementById('dashboard');
            if (dashboardSection && dashboardSection.classList.contains('active')) {
                loadDashboardStats();
            }

            // Add event listener for navigation to dashboard
            document.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', function() {
                    if (this.getAttribute('href') === '?section=dashboard') {
                        loadDashboardStats();
                    }
                });
            });
        });

        // Function to view bulletin details
        function viewBulletinDetails(bulletin) {
            document.getElementById('viewBulletinTitle').textContent = bulletin.title;
            document.getElementById('viewBulletinPoster').textContent = bulletin.poster_name;
            document.getElementById('viewBulletinDepartment').textContent = bulletin.department_name;
            document.getElementById('viewBulletinDatePosted').textContent = formatDate(bulletin.date_posted);
            document.getElementById('viewBulletinStatus').textContent = bulletin.status;
            document.getElementById('viewBulletinExpiration').textContent = formatDate(bulletin.expiration_date);
            document.getElementById('viewBulletinTags').textContent = bulletin.tag || 'No tags';
            document.getElementById('viewBulletinContent').textContent = bulletin.description;

            const imageContainer = document.getElementById('viewBulletinImage');
            if (bulletin.image_path) {
                imageContainer.style.display = 'block';
                imageContainer.querySelector('img').src = bulletin.image_path;
            } else {
                imageContainer.style.display = 'none';
            }

            new bootstrap.Modal(document.getElementById('viewBulletinModal')).show();
        }

        // Helper function to format dates
        function formatDate(dateString) {
            if (!dateString) return 'N/A';
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: 'numeric',
                minute: 'numeric'
            });
        }

        // Initialize event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Load bulletins on page load
            if (window.location.search.includes('section=bulletins')) {
                loadBulletinsTable();
            }

            // Add filter change handlers
            const departmentFilter = document.getElementById('departmentFilterBulletin');
            const searchInput = document.getElementById('bulletinSearchInput');

            if (departmentFilter) {
                departmentFilter.addEventListener('change', loadBulletinsTable);
            }

            if (searchInput) {
                searchInput.addEventListener('input', debounce(loadBulletinsTable, 300));
            }
        });

        // Debounce helper function
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
    </script>

    <!-- View Bulletin Details Modal -->
    <div class="modal fade" id="viewBulletinModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Bulletin Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="bulletin-details">
                        <h4 id="viewBulletinTitle" class="mb-3"></h4>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p><strong>Posted By:</strong> <span id="viewBulletinPoster"></span></p>
                                <p><strong>Department:</strong> <span id="viewBulletinDepartment"></span></p>
                                <p><strong>Date Posted:</strong> <span id="viewBulletinDatePosted"></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Status:</strong> <span id="viewBulletinStatus"></span></p>
                                <p><strong>Expiration Date:</strong> <span id="viewBulletinExpiration"></span></p>
                                <p><strong>Tags:</strong> <span id="viewBulletinTags"></span></p>
                            </div>
                        </div>
                        <div class="mb-3">
                            <h5>Content</h5>
                            <div id="viewBulletinContent" class="p-3 bg-light rounded"></div>
                        </div>
                        <div id="viewBulletinImage" class="text-center mb-3" style="display: none;">
                            <img src="" alt="Bulletin Image" class="img-fluid rounded">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
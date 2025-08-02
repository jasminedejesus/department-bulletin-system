<?php
session_start();
require_once("connections.php");

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit();
}

$connections = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get student data
$student_query = "SELECT u.*, d.department_name 
                 FROM users_tbl u 
                 LEFT JOIN departments_tbl d ON u.department_id = d.department_id 
                 WHERE u.user_id = ?";
$stmt = mysqli_prepare($connections, $student_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$student_data = mysqli_stmt_get_result($stmt)->fetch_assoc();

// Get last login time from session or set current time if not exists
$last_login = isset($_SESSION['last_login']) ? $_SESSION['last_login'] : date('Y-m-d H:i:s');
$_SESSION['last_login'] = date('Y-m-d H:i:s');

// Get new bulletins since last login
$new_bulletins_query = "SELECT b.*, u.full_name as posted_by, d.department_name, u.role as poster_role, u.profile_picture
                       FROM bulletins_tbl b
                       LEFT JOIN users_tbl u ON b.user_id = u.user_id
                       LEFT JOIN departments_tbl d ON b.department_id = d.department_id
                       WHERE b.date_posted > ?
                       AND b.status = 'active'
                       AND b.expiration_date >= CURDATE()
                       AND (u.role = 'admin' OR u.role = 'professor')
                       ORDER BY b.date_posted DESC
                       LIMIT 10";
$stmt = mysqli_prepare($connections, $new_bulletins_query);
mysqli_stmt_bind_param($stmt, "s", $last_login);
mysqli_stmt_execute($stmt);
$new_bulletins = mysqli_stmt_get_result($stmt)->fetch_all(MYSQLI_ASSOC);

// Get active section from URL parameter, default to dashboard
$active_section = isset($_GET['section']) ? $_GET['section'] : 'dashboard';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | CvSU Silang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --sidebar-width: 250px;
            --header-height: 60px;
            --primary-green: #3b5736;
            --dark-green: #253c21;
            --darker-green: #1a2b17;
            --light-gray: #f8f9fa;
            /* Department-specific colors */
            --das-color: #1a472a; /* dark green for DAS */
            --dcs-color: #1a472a; /* dark green */
            --dom-color: #800000; /* maroon for DOM */
            --ted-color: #000080; /* dark blue for TED */
            --dit-color: #2c2c2c; /* dark grey for DIT */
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
            background-color: var(--dark-green); /* default color */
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

        .nav-link {
            color: rgba(255, 255, 255, 0.8);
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
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }

        .nav-link i {
            font-size: 1.2rem;
            width: 24px;
            color: inherit;
        }

        .sidebar nav {
            flex: 1;
        }

        .portal-title {
            color: white;
            font-size: 1.25rem;
            font-weight: 500;
            padding: 1rem;
            margin-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .logout-btn {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: auto;
            padding-top: 1rem;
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

        /* Notification Styles */
        .notification-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .notification-card-link {
            text-decoration: none;
            color: inherit;
            display: block;
            transition: transform 0.2s ease;
        }

        .notification-card-link:hover {
            transform: translateX(5px);
        }

        .notification-card {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary-green);
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .notification-card:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
            transform: translateX(5px);
        }

        .notification-content {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }

        .notification-icon {
            color: var(--primary-green);
            font-size: 1.25rem;
            padding-top: 0.25rem;
        }

        .notification-info {
            flex: 1;
        }

        .notification-text {
            font-size: 0.95rem;
            color: #333;
            margin-bottom: 0.5rem;
            line-height: 1.4;
        }

        .notification-text .poster-name {
            font-weight: 600;
            color: var(--primary-green);
        }

        .notification-text .bulletin-title {
            font-weight: 500;
            color: #2c3e50;
        }

        .notification-meta {
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: 0.85rem;
            color: #666;
        }

        .notification-time {
            display: flex;
            align-items: center;
        }

        .notification-department {
            display: flex;
            align-items: center;
        }

        .poster-role {
            padding: 0.15rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
            margin-left: 0.5rem;
        }

        .role-admin {
            background-color: #dc3545;
            color: white;
        }

        .role-professor {
            background-color: #0d6efd;
            color: white;
        }

        /* Bulletin Styles */
        .bulletin-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .bulletin-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .bulletin-image {
            width: 100%;
            height: auto;
            object-fit: contain;
            border-radius: 4px;
            margin-bottom: 1rem;
        }

        .bulletin-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
        }

        .bulletin-meta {
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: 0.9rem;
        }

        .poster-name {
            color: #333;
            font-weight: 500;
            font-size: 1.25rem;
        }

        .department {
            color: #495057;
            font-weight: 500;
            font-size: 0.85rem;
        }

        .post-time {
            color: #6c757d;
            font-size: 0.85rem;
        }

        .bulletin-description {
            color: #444;
            line-height: 1.6;
        }

        /* Poster name styles */
        .poster-name {
            font-size: 0.8rem;
            color: #666;
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .poster-role {
            font-size: 0.8rem;
            padding: 0.2rem 0.6rem;
            border-radius: 4px;
            font-weight: 500;
        }

        .role-admin {
            background-color: #dc3545;
            color: white;
        }

        .role-professor {
            background-color: #0d6efd;
            color: white;
        }

        .role-student {
            background-color: #6c757d;
            color: white;
        }

        .bulletin-header {
            margin-bottom: 1rem;
        }

        .bulletin-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #333;
            margin: 0.5rem 0;
        }

        .bulletin-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .bulletin-tag {
            font-size: 0.8rem;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            background-color: #e9ecef;
            color: #495057;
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

        .header-group {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header-logo {
            height: 35px;
            width: auto;
            object-fit: contain;
        }

        .sidebar-toggle {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: none;
            color: var(--dark-green);
            font-size: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            padding: 0;
        }

        .sidebar-toggle:hover {
            color: var(--primary-green);
            transform: scale(1.1);
        }

        .sidebar-toggle i {
            font-size: 1.75rem;
        }

        .sidebar.active + .main-content .sidebar-toggle {
            color: var(--dark-green);
        }

        .main-header {
            background: white;
            transition: all 0.3s ease;
        }

        .profile-section {
            padding: 1rem;
        }

        .profile-section .card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .profile-section .form-control {
            border-radius: 6px;
            border: 1px solid #ced4da;
            padding: 0.5rem 0.75rem;
            font-size: 0.9rem;
        }

        .profile-section .form-control:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 0.2rem rgba(59, 87, 54, 0.25);
        }

        .profile-section .form-label {
            color: #666;
            font-weight: 500;
            margin-bottom: 0;
            line-height: 2.3;
        }

        .profile-section .btn-success {
            background-color: var(--primary-green);
            border-color: var(--primary-green);
            padding: 0.5rem 1.5rem;
        }

        .profile-section .btn-success:hover {
            background-color: var(--dark-green);
            border-color: var(--dark-green);
        }

        .bulletin-container {
            padding: 1rem;
        }

        .btn-group .btn {
            padding: 0.375rem 1rem;
            font-size: 0.875rem;
        }

        .btn-group .btn-success {
            background-color: var(--primary-green);
            border-color: var(--primary-green);
        }

        .btn-group .btn-outline-success {
            color: var(--primary-green);
            border-color: var(--primary-green);
        }

        .btn-group .btn-outline-success:hover {
            background-color: var(--primary-green);
            color: white;
        }

        .no-posts-message {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            animation: fadeIn 0.3s ease-in-out;
        }

        .no-posts-message i {
            opacity: 0.5;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Add styles for authority posts */
        .bulletin-item.authority-post {
            border-left: 4px solid var(--primary-green);
            background-color: rgba(59, 87, 54, 0.03);
        }

        .bulletin-item.authority-post .posted-by {
            color: var(--primary-green);
            font-weight: 600;
        }

        .bulletin-item.authority-post .bulletin-title {
            color: var(--dark-green);
        }

        /* Department-specific sidebar styles */
        .sidebar.das {
            background-color: var(--das-color); /* dark green for DAS */
        }

        .sidebar.dcs {
            background-color: var(--dcs-color); /* DCS */
        }

        .sidebar.dom {
            background-color: var(--dom-color); /* maroon for DOM */
        }

        .sidebar.ted {
            background-color: var(--ted-color); /* dark blue for TED */
        }

        /* Department-specific sidebar styles */
        .sidebar.dit {
            background-color: var(--dit-color); /* dark grey for DIT */
        }

        .bulletin-item {
            border-radius: 8px;
            overflow: hidden;
        }

        .bulletin-image {
            width: 100%;
            height: auto;
            object-fit: contain;
        }

        .card {
            border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .card-body {
            padding: 1.25rem;
        }

        .poster-info {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .post-meta {
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: 0.9rem;
            color: #666;
        }

        .bulletin-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .bulletin-tag {
            font-size: 0.8rem;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            background-color: #e9ecef;
            color: #495057;
        }

        .bulletin-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #333;
            margin: 0;
        }

        .bulletin-description {
            color: #444;
            line-height: 1.6;
        }

        .poster-role {
            font-size: 0.8rem;
            padding: 0.2rem 0.6rem;
            border-radius: 4px;
            font-weight: 500;
        }

        .role-admin {
            background-color: #dc3545;
            color: white;
        }

        .role-professor {
            background-color: #0d6efd;
            color: white;
        }

        .authority-post {
            border-left: 4px solid #198754;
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

        /* Notification Badge Styles */
        .notification-badge {
            background-color: #dc3545;
            color: white;
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 10px;
            margin-left: 0.5rem;
            min-width: 20px;
            text-align: center;
            display: inline-block;
        }

        /* Notification Card Styles */
        .notification-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .notification-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary-green);
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                transform: translateX(-20px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .notification-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary-green);
            display: flex;
            align-items: center;
        }

        .notification-time {
            font-size: 0.875rem;
            color: #666;
        }

        .notification-body {
            color: #333;
            margin-bottom: 1rem;
            line-height: 1.5;
        }

        .notification-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.875rem;
            color: #666;
        }

        .notification-department {
            font-weight: 500;
            display: flex;
            align-items: center;
        }

        .notification-poster {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .poster-role {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .role-admin {
            background-color: #dc3545;
            color: white;
        }

        .role-professor {
            background-color: #0d6efd;
            color: white;
        }

        /* Add highlight animation for bulletin when clicked from notification */
        @keyframes highlightBulletin {
            0% { background-color: rgba(59, 87, 54, 0.1); }
            100% { background-color: transparent; }
        }

        .highlight-bulletin {
            animation: highlightBulletin 2s ease-out;
        }

        /* Updated Notification Styles */
        .notification-card {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary-green);
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .notification-card:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
            transform: translateX(5px);
        }

        /* Modal Styles */
        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .modal-header {
            background-color: var(--primary-green);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 1.25rem 1.5rem;
            border: none;
        }

        .modal-header .modal-title {
            font-size: 1.25rem;
            font-weight: 600;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
            opacity: 0.8;
        }

        .modal-body {
            padding: 0;
        }

        .bulletin-modal-content {
            display: flex;
            flex-direction: column;
        }

        .bulletin-modal-poster-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .bulletin-modal-profile-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-green);
        }

        .bulletin-modal-profile-pic-placeholder {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-green);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            border: 2px solid var(--primary-green);
        }

        .bulletin-modal-header-row {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.5rem;
        }

        .bulletin-modal-name-role {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .bulletin-modal-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .bulletin-modal-name i {
            font-size: 1.2rem;
            color: #6c757d;
        }

        .bulletin-modal-role {
            font-size: 0.8rem;
            padding: 0.2rem 0.75rem;
            border-radius: 12px;
            font-weight: 500;
        }

        .bulletin-modal-time {
            font-size: 0.85rem;
            color: #6c757d;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            margin-left: auto;
        }

        .bulletin-modal-bottom-row {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .bulletin-modal-department {
            font-size: 0.85rem;
            color: #6c757d;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .bulletin-modal-tags {
            display: flex;
            gap: 0.4rem;
        }

        .bulletin-modal-tag {
            padding: 0.2rem 0.6rem;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .bulletin-modal-body {
            padding: 1.5rem;
            text-align: left;
        }

        .bulletin-modal-title {
            font-size: 1.4rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
            padding-bottom: 2px;
            line-height: 1.3;
            text-align: left;
        }

        .bulletin-modal-description {
            font-size: 0.95rem;
            line-height: 1.6;
            color: #495057;
            white-space: pre-line;
            margin: 0 0 1.25rem 0;
            text-align: left;
            max-width: 100%;
            padding: 0;
        }

        .bulletin-modal-description p {
            margin: 0;
            padding: 0;
            text-align: left;
        }

        .bulletin-modal-image-container {
            margin: 0 -1.5rem -1.5rem;
            text-align: left;
        }

        .bulletin-modal-image {
            width: 100%;
            height: auto;
            object-fit: contain;
            border-radius: 0 0 15px 15px;
        }

        /* Role Colors */
        .role-admin {
            background-color: #dc3545;
            color: white;
        }

        .role-professor {
            background-color: #0d6efd;
            color: white;
        }

        .role-student {
            background-color: #198754;
            color: white;
        }

        /* Department Tag Colors */
        .tag-DIT { background-color: #e3f2fd; color: #0d47a1; }
        .tag-IT { background-color: #e8f5e9; color: #1b5e20; }
        .tag-DAS { background-color: #fff3e0; color: #e65100; }
        .tag-DA { background-color: #f3e5f5; color: #4a148c; }
        .tag-DM { background-color: #e0f7fa; color: #006064; }
        .tag-DH { background-color: #fce4ec; color: #880e4f; }
        .tag-DE { background-color: #f1f8e9; color: #33691e; }
        .tag-DS { background-color: #fff8e1; color: #ff6f00; }
        .tag-DT { background-color: #e8eaf6; color: #1a237e; }
        .tag-DC { background-color: #fbe9e7; color: #bf360c; }

        /* Update the bulletin item image in the card */
        .bulletin-item .card-img-top.bulletin-image {
            width: 100%;
            height: auto;
            object-fit: contain;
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
        if (isset($student_data['department_name'])) {
            $dept = strtoupper($student_data['department_name']);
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
        <div class="portal-title">Student Portal</div>
        <nav>
            <a href="?section=dashboard" class="nav-link <?php echo $active_section === 'dashboard' ? 'active' : ''; ?>">
                <i class="bi bi-newspaper"></i>
                News and Events
            </a>
            <a href="?section=notifications" class="nav-link <?php echo $active_section === 'notifications' ? 'active' : ''; ?>">
                <i class="bi bi-bell"></i>
                Notifications
                <?php if (count($new_bulletins) > 0): ?>
                    <span class="notification-badge"><?php echo count($new_bulletins); ?></span>
                <?php endif; ?>
            </a>
            <a href="?section=profile" class="nav-link <?php echo $active_section === 'profile' ? 'active' : ''; ?>">
                <i class="bi bi-person"></i>
                My Profile
            </a>
        </nav>
        <a href="logout.php" class="nav-link logout-btn">
            <i class="bi bi-box-arrow-right"></i>
            Log Out
        </a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <?php if ($active_section === 'dashboard'): ?>
            <!-- News and Events Content -->
            <div class="welcome-message">
                Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!
            </div>

            <!-- Bulletins Section -->
            <div class="bulletin-container">
                <div id="bulletinsList">
                    <!-- Bulletins will be loaded here -->
                </div>
            </div>

            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    // Function to format date in relative time
                    function formatRelativeTime(dateString) {
                        const date = new Date(dateString);
                        const now = new Date();
                        const diffInSeconds = Math.floor((now - date) / 1000);
                        
                        // Less than a minute
                        if (diffInSeconds < 60) {
                            return 'just now';
                        }
                        
                        // Less than an hour
                        const diffInMinutes = Math.floor(diffInSeconds / 60);
                        if (diffInMinutes < 60) {
                            return `${diffInMinutes}m ago`;
                        }
                        
                        // Less than a day
                        const diffInHours = Math.floor(diffInMinutes / 60);
                        if (diffInHours < 24) {
                            return `${diffInHours}h ago`;
                        }
                        
                        // Less than a week
                        const diffInDays = Math.floor(diffInHours / 24);
                        if (diffInDays < 7) {
                            return `${diffInDays}d ago`;
                        }
                        
                        // Less than a month
                        const diffInWeeks = Math.floor(diffInDays / 7);
                        if (diffInWeeks < 4) {
                            return `${diffInWeeks}w ago`;
                        }
                        
                        // Less than a year
                        const diffInMonths = Math.floor(diffInDays / 30);
                        if (diffInMonths < 12) {
                            return `${diffInMonths}mo ago`;
                        }
                        
                        // More than a year
                        const diffInYears = Math.floor(diffInDays / 365);
                        return `${diffInYears}y ago`;
                    }

                    // Function to show/hide no posts message
                    function toggleNoPostsMessage(show) {
                        const bulletinsList = document.getElementById('bulletinsList');
                        
                        if (show) {
                            bulletinsList.innerHTML = `
                                <div class="no-posts-message text-center py-5">
                                    <div class="mb-4">
                                        <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                                    </div>
                                    <h4 class="text-muted mb-3">No Bulletins Available</h4>
                                    <p class="text-muted mb-0">There are no bulletins posted at the moment.</p>
                                </div>
                            `;
                        } else {
                            const existingMessage = bulletinsList.querySelector('.no-posts-message');
                            if (existingMessage) {
                                existingMessage.remove();
                            }
                        }
                    }

                    // Function to load bulletins
                    function loadBulletins() {
                        const bulletinsList = document.getElementById('bulletinsList');
                        
                        // Show loading state
                        bulletinsList.innerHTML = `
                            <div class="text-center py-4">
                                <div class="spinner-border text-success" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <div class="mt-3 text-muted">Loading bulletins...</div>
                            </div>
                        `;

                        // Build the URL with required parameters
                        let url = 'get_bulletins.php?department_id=<?php echo $student_data["department_id"]; ?>';

                        fetch(url)
                            .then(response => response.json())
                            .then(data => {
                                if (!Array.isArray(data) || data.length === 0) {
                                    toggleNoPostsMessage(true);
                                    return;
                                }

                                toggleNoPostsMessage(false);

                                // Render bulletins with special styling for authority posts
                                bulletinsList.innerHTML = data.map(bulletin => {
                                    const isAuthority = bulletin.poster_role === 'admin' || bulletin.poster_role === 'professor';
                                    const authorityClass = isAuthority ? 'authority-post' : '';
                                    
                                    return `
                                        <div class="bulletin-item ${authorityClass} mb-4">
                                            <div class="card">
                                                ${bulletin.image_path ? `
                                                    <img src="${bulletin.image_path}" class="card-img-top bulletin-image" alt="Bulletin image">
                                                ` : ''}
                                                <div class="card-body">
                                                    <div class="bulletin-meta mb-3">
                                                        <div class="d-flex align-items-center gap-2">
                                                            ${bulletin.profile_picture ? `
                                                                <img src="${bulletin.profile_picture}" alt="Profile Picture" class="rounded-circle" style="width: 32px; height: 32px; object-fit: cover;">
                                                            ` : `
                                                                <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                                    <i class="bi bi-person text-white"></i>
                                                        </div>
                                                            `}
                                                            <span class="poster-name">${bulletin.poster_name}</span>
                                                            <span class="department">${bulletin.department_name}</span>
                                                            <span class="post-time">${formatRelativeTime(bulletin.date_posted)}</span>
                                                        </div>
                                                    </div>
                                                    ${bulletin.tag ? `
                                                        <div class="bulletin-tags mb-3">
                                                            ${bulletin.tag.split(',').map(tag => `
                                                                <span class="bulletin-tag">${tag.trim()}</span>
                                                            `).join('')}
                                                        </div>
                                                    ` : ''}
                                                    <h5 class="bulletin-title mb-3">${bulletin.title}</h5>
                                                    <p class="bulletin-description mb-0">${bulletin.description}</p>
                                                </div>
                                            </div>
                                        </div>
                                    `;
                                }).join('');
                            })
                            .catch(error => {
                                console.error('Error loading bulletins:', error);
                                bulletinsList.innerHTML = `
                                    <div class="alert alert-danger">
                                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                        Error loading bulletins. Please try again later.
                                    </div>
                                `;
                            });
                    }

                    // Initial load of bulletins
                    loadBulletins();
                });
            </script>
        <?php endif; ?>

        <?php if ($active_section === 'notifications'): ?>
            <div class="welcome-message">Notifications</div>
            <div class="notification-container">
                <?php if (count($new_bulletins) > 0): ?>
                    <?php foreach ($new_bulletins as $bulletin): ?>
                        <div class="notification-card" 
                             data-bulletin='<?php echo htmlspecialchars(json_encode($bulletin)); ?>'
                             onclick="showBulletinModal(this.dataset.bulletin)">
                            <div class="notification-content">
                                <div class="notification-icon">
                                    <i class="bi bi-bell-fill"></i>
                                </div>
                                <div class="notification-info">
                                    <div class="notification-text">
                                        <span class="poster-name"><?php echo htmlspecialchars($bulletin['posted_by']); ?></span>
                                        <span class="poster-role role-<?php echo strtolower($bulletin['poster_role']); ?>">
                                            <?php echo ucfirst($bulletin['poster_role']); ?>
                                        </span>
                                        posted a new bulletin:
                                        <span class="bulletin-title"><?php echo htmlspecialchars($bulletin['title']); ?></span>
                            </div>
                                    <div class="notification-meta">
                                        <span class="notification-time">
                                            <?php 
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
                                            ?>
                                        </span>
                                        <span class="notification-department">
                                            <i class="bi bi-building me-1"></i>
                                            <?php echo htmlspecialchars($bulletin['department_name']); ?>
                                        </span>
                        </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        No new notifications.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Bulletin Modal -->
            <div class="modal fade" id="bulletinModal" tabindex="-1">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header" style="background-color: var(--primary-green); color: white;">
                            <h5 class="modal-title">Bulletin Details</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: brightness(0) invert(1);"></button>
                        </div>
                        <div class="modal-body">
                            <div id="modalBulletinContent"></div>
                        </div>
                    </div>
                </div>
            </div>

            <script>
                let bulletinModal;
                document.addEventListener('DOMContentLoaded', function() {
                    bulletinModal = new bootstrap.Modal(document.getElementById('bulletinModal'));
                });

                function showBulletinModal(bulletinData) {
                    const bulletin = typeof bulletinData === 'string' ? JSON.parse(bulletinData) : bulletinData;
                    const modal = document.getElementById('bulletinModal');
                    const modalContent = document.getElementById('modalBulletinContent');
                    
                    const content = `
                        <div class="bulletin-modal-content">
                            <div class="bulletin-modal-poster-info">
                                ${bulletin.profile_picture && bulletin.poster_role === 'professor' ? 
                                    `<img src="${bulletin.profile_picture}" alt="Profile Picture" class="bulletin-modal-profile-pic">` :
                                    `<div class="bulletin-modal-profile-pic-placeholder">
                                        <i class="bi bi-person"></i>
                                    </div>`
                                }
                                <div class="bulletin-modal-header-row">
                                    <div class="bulletin-modal-name-role">
                                        <div class="bulletin-modal-name">
                                            ${bulletin.posted_by}
                                        </div>
                                        <div class="bulletin-modal-role role-${bulletin.poster_role.toLowerCase()}">
                                            ${bulletin.poster_role}
                                        </div>
                                    </div>
                                    <div class="bulletin-modal-time">
                                        <i class="bi bi-clock"></i>
                                        ${formatDateTime(bulletin.date_posted)}
                                    </div>
                                </div>
                            </div>
                            <div class="bulletin-modal-body">
                                <h3 class="bulletin-modal-title">${bulletin.title}</h3>
                                <div class="bulletin-modal-description">
                                    ${bulletin.description}
                                </div>
                                ${bulletin.image_path ? `
                                    <div class="bulletin-modal-image-container">
                                        <img src="${bulletin.image_path}" alt="Bulletin Image" class="bulletin-modal-image">
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    `;
                    
                    modalContent.innerHTML = content;
                    bulletinModal.show();
                }

                function formatDateTime(dateString) {
                    const date = new Date(dateString);
                    const now = new Date();
                    const diff = now - date;
                    
                    const seconds = Math.floor(diff / 1000);
                    const minutes = Math.floor(seconds / 60);
                    const hours = Math.floor(minutes / 60);
                    const days = Math.floor(hours / 24);
                    
                    if (days === 0) {
                        if (hours === 0) {
                            if (minutes === 0) {
                                return 'Just now';
                            }
                            return `${minutes}m ago`;
                        }
                        return `${hours}h ago`;
                    } else if (days < 7) {
                        return `${days}d ago`;
                    } else {
                        return date.toLocaleDateString('en-US', { 
                            month: 'short', 
                            day: 'numeric', 
                            year: 'numeric' 
                        });
                    }
                }
            </script>
        <?php endif; ?>

        <?php if ($active_section === 'profile'): ?>
            <!-- Profile Content -->
            <div class="container py-4">
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <div class="card">
                                <div class="card-body">
                                <h5 class="card-title mb-4">My Profile</h5>
                                <div class="profile-picture-container">
                                    <?php if (!empty($student_data['profile_picture']) && file_exists($student_data['profile_picture'])): ?>
                                        <img src="<?php echo htmlspecialchars($student_data['profile_picture']); ?>" alt="Profile Picture" class="profile-picture">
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
                                    <div class="row mb-3">
                                            <div class="col-sm-3">
                                            <label class="form-label fw-bold">Full Name</label>
                                            </div>
                                            <div class="col-sm-9">
                                            <p class="mb-0"><?php echo htmlspecialchars($student_data['full_name']); ?></p>
                                            </div>
                                        </div>
                                    <div class="row mb-3">
                                            <div class="col-sm-3">
                                            <label class="form-label fw-bold">Email</label>
                                            </div>
                                            <div class="col-sm-9">
                                            <p class="mb-0"><?php echo htmlspecialchars($student_data['email']); ?></p>
                                            </div>
                                        </div>
                                    <div class="row mb-3">
                                            <div class="col-sm-3">
                                            <label class="form-label fw-bold">Department</label>
                                            </div>
                                            <div class="col-sm-9">
                                            <p class="mb-0"><?php echo htmlspecialchars($student_data['department_name']); ?></p>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-sm-3"></div>
                                            <div class="col-sm-9">
                                            <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                                                    <i class="bi bi-key"></i> Change Password
                                                </button>
                                            </div>
                                        </div>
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

                document.addEventListener('DOMContentLoaded', function() {
                    const profilePictureInput = document.getElementById('profilePictureInput');
                    const profilePictureError = document.getElementById('profilePictureError');
                    const profilePictureContainer = document.querySelector('.profile-picture-container');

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
                        } else {
                                throw new Error(data.error || 'Failed to update profile picture');
                        }
                    })
                    .catch(error => {
                            profilePictureError.textContent = error.message;
                    })
                    .finally(() => {
                            // Reset upload button
                            uploadBtn.innerHTML = originalIcon;
                            uploadBtn.style.pointerEvents = 'auto';
                            // Clear file input
                            profilePictureInput.value = '';
                        });
                    });
                });

                // Add password toggle functionality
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

                // Add this to your existing JavaScript
                document.addEventListener('DOMContentLoaded', function() {
                    // Function to scroll to bulletin when clicking notification
                    const urlParams = new URLSearchParams(window.location.search);
                    const bulletinId = urlParams.get('bulletin');
                    if (bulletinId) {
                        const bulletinElement = document.getElementById('bulletin-' + bulletinId);
                        if (bulletinElement) {
                            bulletinElement.scrollIntoView({ behavior: 'smooth' });
                            bulletinElement.classList.add('highlight-bulletin');
                            setTimeout(() => {
                                bulletinElement.classList.remove('highlight-bulletin');
                            }, 2000);
                        }
                    }
                });
            </script>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Sidebar toggle functionality
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            const mainHeader = document.querySelector('.main-header');
            const sidebarToggle = document.querySelector('#sidebarToggle');

            function toggleSidebar() {
                sidebar.classList.toggle('active');
                mainContent.classList.toggle('sidebar-active');
                mainHeader.classList.toggle('sidebar-active');
                localStorage.setItem('sidebarActive', sidebar.classList.contains('active'));
            }

            // Initialize sidebar state
            const sidebarActive = localStorage.getItem('sidebarActive') === 'true';
            if (sidebarActive) {
                sidebar.classList.add('active');
                mainContent.classList.add('sidebar-active');
                mainHeader.classList.add('sidebar-active');
            }

            sidebarToggle.addEventListener('click', toggleSidebar);
        });
    </script>
</body>
</html> 
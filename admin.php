<?php
/**
 * Enhanced Admin Module with Complete Active Sidebar Links
 * Proper URL handling | Active state management | Seamless navigation
 */

// Start session with secure settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0);
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'expense_tracker');

// Establish database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to prevent SQL injection
$conn->set_charset("utf8mb4");

// Admin authentication check
function checkAdminAuth() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
        header("Location: login.php");
        exit();
    }
    
    if ($_SESSION['user_role'] !== 'ADMIN') {
        header("Location: dashboard.php");
        exit();
    }
}

// Execute admin check
checkAdminAuth();

// Get current section from URL
$current_section = isset($_GET['section']) ? $_GET['section'] : 'dashboard';

// Get admin info
$admin_id = $_SESSION['user_id'];
$admin_query = "SELECT username, email FROM users WHERE user_id = ?";
$stmt = $conn->prepare($admin_query);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin_result = $stmt->get_result();
$admin_data = $admin_result->fetch_assoc();
$stmt->close();

// Handle AJAX requests
if (isset($_POST['action'])) {
    handleAjaxRequest($conn);
}

/**
 * Handle all AJAX requests
 */
function handleAjaxRequest($conn) {
    $response = ['success' => false, 'message' => ''];
    
    switch ($_POST['action']) {
        case 'delete_user':
            if (isset($_POST['user_id'])) {
                $user_id = intval($_POST['user_id']);
                
                // Log the action before deletion
                $log_action = "Deleted user ID: " . $user_id;
                logActivity($conn, $_SESSION['user_id'], $log_action);
                
                // Create notification for user deletion
                createNotification($conn, $user_id, "Your account has been deleted by an administrator.");
                
                // Delete user
                $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'User deleted successfully';
                } else {
                    $response['message'] = 'Error deleting user';
                }
                $stmt->close();
            }
            break;
            
        case 'add_category':
            if (isset($_POST['category_name'])) {
                $name = trim($_POST['category_name']);
                $description = trim($_POST['category_description'] ?? '');
                
                $stmt = $conn->prepare("INSERT INTO categories (name, description, created_by) VALUES (?, ?, ?)");
                $stmt->bind_param("ssi", $name, $description, $_SESSION['user_id']);
                
                if ($stmt->execute()) {
                    $category_id = $stmt->insert_id;
                    logActivity($conn, $_SESSION['user_id'], "Added category: " . $name);
                    
                    // Notify all users about new category
                    $notify_message = "New category '" . $name . "' has been added to the system.";
                    notifyAllUsers($conn, $notify_message);
                    
                    $response['success'] = true;
                    $response['message'] = 'Category added successfully';
                } else {
                    $response['message'] = 'Error adding category';
                }
                $stmt->close();
            }
            break;
            
        case 'delete_category':
            if (isset($_POST['category_id'])) {
                $category_id = intval($_POST['category_id']);
                
                // Get category name for logging
                $stmt = $conn->prepare("SELECT name FROM categories WHERE category_id = ?");
                $stmt->bind_param("i", $category_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $category = $result->fetch_assoc();
                
                logActivity($conn, $_SESSION['user_id'], "Deleted category: " . $category['name']);
                
                // Notify all users about category deletion
                $notify_message = "Category '" . $category['name'] . "' has been removed from the system.";
                notifyAllUsers($conn, $notify_message);
                
                // Delete category
                $stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
                $stmt->bind_param("i", $category_id);
                
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Category deleted successfully';
                } else {
                    $response['message'] = 'Error deleting category';
                }
                $stmt->close();
            }
            break;
            
        case 'mark_notification_read':
            if (isset($_POST['notification_id'])) {
                $notification_id = intval($_POST['notification_id']);
                $stmt = $conn->prepare("UPDATE notifications SET read_status = TRUE WHERE notification_id = ?");
                $stmt->bind_param("i", $notification_id);
                $stmt->execute();
                $stmt->close();
                $response['success'] = true;
            }
            break;
            
        case 'mark_all_notifications_read':
            $stmt = $conn->prepare("UPDATE notifications SET read_status = TRUE WHERE user_id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $stmt->close();
            $response['success'] = true;
            break;
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

/**
 * Log user activities
 */
function logActivity($conn, $user_id, $action) {
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, created_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("is", $user_id, $action);
    $stmt->execute();
    $stmt->close();
}

/**
 * Create notification for specific user
 */
function createNotification($conn, $user_id, $message) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, created_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("is", $user_id, $message);
    $stmt->execute();
    $stmt->close();
}

/**
 * Notify all users
 */
function notifyAllUsers($conn, $message) {
    $user_query = "SELECT user_id FROM users WHERE role_id != (SELECT role_id FROM roles WHERE role_name = 'ADMIN')";
    $users = $conn->query($user_query);
    
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, created_at) VALUES (?, ?, NOW())");
    while ($user = $users->fetch_assoc()) {
        $stmt->bind_param("is", $user['user_id'], $message);
        $stmt->execute();
    }
    $stmt->close();
}

// Get dashboard statistics
function getDashboardStats($conn) {
    $stats = [];
    
    // Total users
    $result = $conn->query("SELECT COUNT(*) as total FROM users");
    $stats['total_users'] = $result->fetch_assoc()['total'];
    
    // Total expenses
    $result = $conn->query("SELECT COUNT(*) as total FROM expenses");
    $stats['total_expenses'] = $result->fetch_assoc()['total'];
    
    // Total categories
    $result = $conn->query("SELECT COUNT(*) as total FROM categories");
    $stats['total_categories'] = $result->fetch_assoc()['total'];
    
    // New users today
    $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE DATE(created_at) = CURDATE()");
    $stats['new_users_today'] = $result->fetch_assoc()['total'];
    
    // Unread notifications count
    $notif_query = "SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND read_status = FALSE";
    $stmt = $conn->prepare($notif_query);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $notif_result = $stmt->get_result();
    $stats['unread_notifications'] = $notif_result->fetch_assoc()['total'];
    $stmt->close();
    
    return $stats;
}

$stats = getDashboardStats($conn);

// Get welcome message based on time of day
$hour = date('H');
if ($hour < 12) {
    $welcome_message = "Good Morning";
} elseif ($hour < 17) {
    $welcome_message = "Good Afternoon";
} else {
    $welcome_message = "Good Evening";
}

// Function to check if a section is active
function isActive($section) {
    global $current_section;
    return $current_section === $section ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Expense Management System</title>
    
    <!-- Fonts & Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <!-- Toastr for notifications -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <style>
        /* Reset & Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --success-color: #4cc9f0;
            --danger-color: #f72585;
            --warning-color: #f8961e;
            --dark-bg: #1a1a2e;
            --dark-surface: #16213e;
            --dark-card: #0f3460;
            --light-bg: #f8f9fa;
            --light-surface: #ffffff;
            --light-card: #e9ecef;
            --text-dark: #212529;
            --text-light: #f8f9fa;
            --sidebar-width: 280px;
            --sidebar-collapsed-width: 80px;
            --border-radius: 12px;
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--light-bg);
            color: var(--text-dark);
            transition: var(--transition);
            overflow-x: hidden;
        }

        body.dark-mode {
            background: var(--dark-bg);
            color: var(--text-light);
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: rgba(255, 255, 255, 0.1);
            transform: rotate(45deg);
            animation: shine 3s infinite;
        }

        @keyframes shine {
            0% {
                transform: rotate(45deg) translateY(-100%);
            }
            20%, 100% {
                transform: rotate(45deg) translateY(100%);
            }
        }

        .welcome-content {
            position: relative;
            z-index: 1;
        }

        .welcome-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .welcome-subtitle {
            font-size: 1rem;
            opacity: 0.9;
        }

        .date-time {
            position: absolute;
            right: 30px;
            top: 50%;
            transform: translateY(-50%);
            text-align: right;
            z-index: 1;
        }

        .current-time {
            font-size: 2rem;
            font-weight: 700;
        }

        .current-date {
            font-size: 1rem;
            opacity: 0.9;
        }

        /* Notification Bell */
        .notification-bell {
            position: relative;
            cursor: pointer;
        }

        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            padding: 4px 8px;
            font-size: 0.7rem;
            font-weight: 600;
            min-width: 20px;
            text-align: center;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
            }
        }

        /* Notification Dropdown */
        .notification-dropdown {
            position: absolute;
            top: 60px;
            right: 0;
            width: 350px;
            background: var(--light-surface);
            border-radius: var(--border-radius);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            display: none;
            z-index: 1000;
            max-height: 500px;
            overflow-y: auto;
        }

        .dark-mode .notification-dropdown {
            background: var(--dark-surface);
        }

        .notification-dropdown.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .notification-header {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .dark-mode .notification-header {
            border-bottom-color: #495057;
        }

        .notification-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .notification-item {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            cursor: pointer;
            transition: var(--transition);
        }

        .notification-item:hover {
            background: rgba(67, 97, 238, 0.05);
        }

        .notification-item.unread {
            background: rgba(67, 97, 238, 0.1);
        }

        .notification-item .notification-time {
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 5px;
        }

        .notification-footer {
            padding: 15px;
            text-align: center;
            border-top: 1px solid #dee2e6;
        }

        /* Real-time Indicator */
        .realtime-indicator {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
            color: var(--success-color);
        }

        .pulse-dot {
            width: 10px;
            height: 10px;
            background: var(--success-color);
            border-radius: 50%;
            animation: pulse-dot 2s infinite;
        }

        @keyframes pulse-dot {
            0% {
                transform: scale(1);
                opacity: 1;
            }
            50% {
                transform: scale(1.2);
                opacity: 0.7;
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transition: var(--transition);
            z-index: 1000;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar.collapsed {
            width: var(--sidebar-collapsed-width);
        }

        .sidebar-header {
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h3 {
            font-size: 1.2rem;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
        }

        .sidebar.collapsed .sidebar-header h3 {
            display: none;
        }

        .toggle-sidebar {
            background: transparent;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 1.2rem;
            padding: 5px;
        }

        .nav-menu {
            list-style: none;
            padding: 20px 0;
        }

        .nav-item {
            margin: 5px 0;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: var(--transition);
            border-left: 3px solid transparent;
        }

        .nav-link:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left-color: white;
        }

        .nav-link.active {
            background: rgba(255,255,255,0.15);
            color: white;
            border-left-color: white;
            font-weight: 600;
        }

        .nav-link i {
            font-size: 1.2rem;
            min-width: 30px;
        }

        .nav-link span {
            margin-left: 10px;
            white-space: nowrap;
        }

        .sidebar.collapsed .nav-link span {
            display: none;
        }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: var(--transition);
            min-height: 100vh;
        }

        .main-content.expanded {
            margin-left: var(--sidebar-collapsed-width);
        }

        /* Top Bar */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px;
            background: var(--light-surface);
            border-radius: var(--border-radius);
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .dark-mode .top-bar {
            background: var(--dark-surface);
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
        }

        .top-bar-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .dark-mode-toggle {
            background: transparent;
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
            color: var(--text-dark);
        }

        .dark-mode .dark-mode-toggle {
            color: var(--text-light);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--light-surface);
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .dark-mode .stat-card {
            background: var(--dark-surface);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .stat-info h3 {
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 5px;
        }

        .dark-mode .stat-info h3 {
            color: #adb5bd;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .stat-icon {
            font-size: 2.5rem;
            color: rgba(67, 97, 238, 0.2);
        }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: var(--light-surface);
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .dark-mode .chart-card {
            background: var(--dark-surface);
        }

        .chart-card h3 {
            margin-bottom: 15px;
            font-size: 1.1rem;
            color: var(--text-dark);
        }

        .dark-mode .chart-card h3 {
            color: var(--text-light);
        }

        .chart-container {
            height: 300px;
            position: relative;
        }

        /* Filters Section */
        .filters-section {
            background: var(--light-surface);
            padding: 20px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
        }

        .dark-mode .filters-section {
            background: var(--dark-surface);
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-size: 0.9rem;
            color: #6c757d;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            font-family: inherit;
        }

        .dark-mode .filter-group input,
        .dark-mode .filter-group select {
            background: var(--dark-card);
            border-color: #495057;
            color: var(--text-light);
        }

        /* Tables */
        .table-container {
            background: var(--light-surface);
            border-radius: var(--border-radius);
            overflow: auto;
            margin-bottom: 30px;
        }

        .dark-mode .table-container {
            background: var(--dark-surface);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: rgba(67, 97, 238, 0.1);
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
        }

        .dark-mode td {
            border-bottom-color: #495057;
        }

        tr:hover {
            background: rgba(0,0,0,0.02);
        }

        .dark-mode tr:hover {
            background: rgba(255,255,255,0.02);
        }

        /* Buttons */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }

        .btn-danger {
            background: var(--danger-color);
            color: white;
        }

        .btn-danger:hover {
            background: #d1146a;
            transform: translateY(-2px);
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.9rem;
        }

        /* Search Box */
        .search-box {
            position: relative;
            margin-bottom: 20px;
        }

        .search-box input {
            width: 100%;
            padding: 15px 45px 15px 15px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            font-size: 1rem;
        }

        .dark-mode .search-box input {
            background: var(--dark-card);
            border-color: #495057;
            color: var(--text-light);
        }

        .search-box i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .page-item {
            list-style: none;
        }

        .page-link {
            padding: 8px 12px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            color: var(--primary-color);
            text-decoration: none;
            transition: var(--transition);
        }

        .page-link:hover,
        .page-link.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        /* Content Sections */
        .content-section {
            display: none;
        }

        .content-section.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        /* Notifications Section */
        .notifications-section {
            background: var(--light-surface);
            padding: 20px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
        }

        .dark-mode .notifications-section {
            background: var(--dark-surface);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: var(--light-surface);
            padding: 30px;
            border-radius: var(--border-radius);
            max-width: 500px;
            width: 90%;
        }

        .dark-mode .modal-content {
            background: var(--dark-surface);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
                width: 100%;
                z-index: 2000;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .welcome-banner .date-time {
                position: static;
                transform: none;
                text-align: left;
                margin-top: 15px;
            }
            
            .filters-section {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3>Expense Manager</h3>
            <button class="toggle-sidebar" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="admin_module.php?section=dashboard" class="nav-link <?php echo isActive('dashboard'); ?>" data-section="dashboard">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_module.php?section=users" class="nav-link <?php echo isActive('users'); ?>" data-section="users">
                    <i class="fas fa-users"></i>
                    <span>Users</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_module.php?section=categories" class="nav-link <?php echo isActive('categories'); ?>" data-section="categories">
                    <i class="fas fa-tags"></i>
                    <span>Categories</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_module.php?section=expenses" class="nav-link <?php echo isActive('expenses'); ?>" data-section="expenses">
                    <i class="fas fa-chart-line"></i>
                    <span>Expenses</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_module.php?section=reports" class="nav-link <?php echo isActive('reports'); ?>" data-section="reports">
                    <i class="fas fa-file-alt"></i>
                    <span>Reports</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_module.php?section=logs" class="nav-link <?php echo isActive('logs'); ?>" data-section="logs">
                    <i class="fas fa-history"></i>
                    <span>Logs</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_module.php?section=notifications" class="nav-link <?php echo isActive('notifications'); ?>" data-section="notifications">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <!-- Top Bar -->
        <div class="top-bar">
            <h1 class="page-title" id="pageTitle">
                <?php echo ucfirst($current_section); ?>
            </h1>
            <div class="top-bar-actions">
                <div class="realtime-indicator">
                    <span class="pulse-dot"></span>
                    <span>Live</span>
                </div>
                
                <!-- Notification Bell -->
                <div class="notification-bell" onclick="toggleNotifications()">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge" id="notificationBadge"><?php echo $stats['unread_notifications']; ?></span>
                    
                    <!-- Notification Dropdown -->
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-header">
                            <h4>Notifications</h4>
                            <small onclick="markAllNotificationsRead(event)">Mark all as read</small>
                        </div>
                        <div class="notification-list" id="notificationList">
                            <!-- Notifications loaded via AJAX -->
                        </div>
                        <div class="notification-footer">
                            <a href="admin_module.php?section=notifications">View All Notifications</a>
                        </div>
                    </div>
                </div>
                
                <button class="dark-mode-toggle" onclick="toggleDarkMode()">
                    <i class="fas fa-moon"></i>
                </button>
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($admin_data['username']); ?></span>
                </div>
            </div>
        </div>

        <!-- Welcome Banner (only on dashboard) -->
        <?php if ($current_section === 'dashboard'): ?>
        <div class="welcome-banner">
            <div class="welcome-content">
                <h1 class="welcome-title"><?php echo $welcome_message; ?>, <?php echo htmlspecialchars($admin_data['username']); ?>! 👋</h1>
                <p class="welcome-subtitle">Welcome back to your expense management dashboard. Here's what's happening today.</p>
            </div>
            <div class="date-time">
                <div class="current-time" id="currentTime"></div>
                <div class="current-date" id="currentDate"></div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Dynamic Content Sections -->
        <div id="dashboard-section" class="content-section <?php echo $current_section === 'dashboard' ? 'active' : ''; ?>">
            <!-- Stats Cards -->
            <div class="stats-grid" id="statsContainer">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Users</h3>
                        <div class="stat-number" id="totalUsers"><?php echo $stats['total_users']; ?></div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Expenses</h3>
                        <div class="stat-number" id="totalExpenses"><?php echo $stats['total_expenses']; ?></div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Categories</h3>
                        <div class="stat-number" id="totalCategories"><?php echo $stats['total_categories']; ?></div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-tags"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>New Users Today</h3>
                        <div class="stat-number" id="newUsersToday"><?php echo $stats['new_users_today']; ?></div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="charts-grid">
                <div class="chart-card">
                    <h3>Expense Distribution by Category</h3>
                    <div class="chart-container">
                        <canvas id="pieChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-card">
                    <h3>Monthly Expenses</h3>
                    <div class="chart-container">
                        <canvas id="barChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="notifications-section">
                <h3>Recent Activity</h3>
                <div id="recentActivityList">
                    <?php
                    $activity_query = "SELECT al.*, u.username 
                                       FROM activity_logs al 
                                       JOIN users u ON al.user_id = u.user_id 
                                       ORDER BY al.created_at DESC 
                                       LIMIT 5";
                    $activity_result = $conn->query($activity_query);
                    
                    while ($activity = $activity_result->fetch_assoc()) {
                        echo '<div class="notification-item">';
                        echo '<div class="notification-icon"><i class="fas fa-history"></i></div>';
                        echo '<div class="notification-content">';
                        echo '<strong>' . htmlspecialchars($activity['username']) . '</strong> ' . htmlspecialchars($activity['action']);
                        echo '<br><small>' . date('M d, Y H:i', strtotime($activity['created_at'])) . '</small>';
                        echo '</div>';
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>
        </div>

        <!-- Users Section -->
        <div id="users-section" class="content-section <?php echo $current_section === 'users' ? 'active' : ''; ?>">
            <div class="search-box">
                <input type="text" id="userSearch" placeholder="Search users..." onkeyup="searchUsers(this.value)">
                <i class="fas fa-search"></i>
            </div>
            
            <div class="table-container" id="usersTableContainer">
                <!-- Users table will be loaded here via AJAX -->
                <?php include 'search_users.php'; ?>
            </div>
            
            <div class="pagination" id="usersPagination">
                <!-- Pagination will be loaded here -->
            </div>
        </div>

        <!-- Categories Section -->
        <div id="categories-section" class="content-section <?php echo $current_section === 'categories' ? 'active' : ''; ?>">
            <button class="btn btn-primary" onclick="showAddCategoryModal()">
                <i class="fas fa-plus"></i> Add Category
            </button>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Created By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $categories_query = "SELECT c.*, u.username 
                                             FROM categories c 
                                             LEFT JOIN users u ON c.created_by = u.user_id 
                                             ORDER BY c.category_id DESC";
                        $categories_result = $conn->query($categories_query);
                        
                        while ($category = $categories_result->fetch_assoc()) {
                            echo '<tr>';
                            echo '<td>' . $category['category_id'] . '</td>';
                            echo '<td>' . htmlspecialchars($category['name']) . '</td>';
                            echo '<td>' . htmlspecialchars($category['description']) . '</td>';
                            echo '<td>' . htmlspecialchars($category['username']) . '</td>';
                            echo '<td>';
                            echo '<button class="btn btn-danger btn-sm" onclick="deleteCategory(' . $category['category_id'] . ')">';
                            echo '<i class="fas fa-trash"></i> Delete';
                            echo '</button>';
                            echo '</td>';
                            echo '</tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Expenses Section -->
        <div id="expenses-section" class="content-section <?php echo $current_section === 'expenses' ? 'active' : ''; ?>">
            <div class="filters-section">
                <div class="filter-group">
                    <label>Date Range</label>
                    <input type="date" id="expenseDateFilter" onchange="filterExpenses()">
                </div>
                
                <div class="filter-group">
                    <label>Category</label>
                    <select id="categoryFilter" onchange="filterExpenses()">
                        <option value="">All Categories</option>
                        <?php
                        $categories = $conn->query("SELECT * FROM categories");
                        while ($cat = $categories->fetch_assoc()) {
                            echo '<option value="' . $cat['category_id'] . '">' . htmlspecialchars($cat['name']) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>User</label>
                    <select id="userFilter" onchange="filterExpenses()">
                        <option value="">All Users</option>
                        <?php
                        $users = $conn->query("SELECT user_id, username FROM users");
                        while ($user = $users->fetch_assoc()) {
                            echo '<option value="' . $user['user_id'] . '">' . htmlspecialchars($user['username']) . '</option>';
                        }
                        ?>
                    </select>
                </div>
            </div>
            
            <div class="table-container" id="expensesTableContainer">
                <!-- Expenses table will be loaded here -->
            </div>
        </div>

        <!-- Reports Section -->
        <div id="reports-section" class="content-section <?php echo $current_section === 'reports' ? 'active' : ''; ?>">
            <div class="charts-grid">
                <div class="chart-card">
                    <h3>Expense Reports</h3>
                    <div class="chart-container">
                        <canvas id="reportsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Logs Section -->
        <div id="logs-section" class="content-section <?php echo $current_section === 'logs' ? 'active' : ''; ?>">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>User</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $logs_query = "SELECT al.*, u.username 
                                       FROM activity_logs al 
                                       JOIN users u ON al.user_id = u.user_id 
                                       ORDER BY al.created_at DESC 
                                       LIMIT 50";
                        $logs_result = $conn->query($logs_query);
                        
                        while ($log = $logs_result->fetch_assoc()) {
                            echo '<tr>';
                            echo '<td>' . date('Y-m-d H:i:s', strtotime($log['created_at'])) . '</td>';
                            echo '<td>' . htmlspecialchars($log['username']) . '</td>';
                            echo '<td>' . htmlspecialchars($log['action']) . '</td>';
                            echo '</tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Notifications Section -->
        <div id="notifications-section" class="content-section <?php echo $current_section === 'notifications' ? 'active' : ''; ?>">
            <div class="notifications-section">
                <h3>All Notifications</h3>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Received</th>
                            </tr>
                        </thead>
                        <tbody id="allNotificationsList">
                            <!-- Notifications loaded via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Add Category Modal -->
        <div class="modal" id="addCategoryModal">
            <div class="modal-content">
                <h3>Add New Category</h3>
                <form id="addCategoryForm" onsubmit="addCategory(event)">
                    <div class="filter-group">
                        <label>Category Name</label>
                        <input type="text" name="category_name" required>
                    </div>
                    
                    <div class="filter-group">
                        <label>Description</label>
                        <textarea name="category_description" rows="3"></textarea>
                    </div>
                    
                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="button" class="btn" onclick="closeModal('addCategoryModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Category</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        // Chart instances
        let pieChart, barChart, reportsChart;
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            initCharts();
            loadExpenses();
            startRealTimeUpdates();
            updateDateTime();
            loadNotifications();
            
            // Load all notifications if on notifications page
            if (window.location.search.includes('section=notifications')) {
                loadAllNotifications();
            }
            
            // Set interval for real-time updates
            setInterval(updateDateTime, 1000);
            setInterval(checkForUpdates, 30000);
            
            // Handle browser back/forward buttons
            window.addEventListener('popstate', function(event) {
                if (event.state && event.state.section) {
                    updateActiveSection(event.state.section);
                } else {
                    updateActiveSection('dashboard');
                }
            });
            
            // Navigation handling with pushState
            document.querySelectorAll('.nav-link[data-section]').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const section = this.dataset.section;
                    const url = this.getAttribute('href');
                    
                    // Update URL without page reload
                    history.pushState({section: section}, '', url);
                    
                    // Update active section
                    updateActiveSection(section);
                });
            });
        });

        /**
         * Update active section based on URL
         */
        function updateActiveSection(section) {
            // Update navigation active states
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });
            
            const activeLink = document.querySelector(`.nav-link[data-section="${section}"]`);
            if (activeLink) {
                activeLink.classList.add('active');
            }
            
            // Update content sections
            document.querySelectorAll('.content-section').forEach(section => {
                section.classList.remove('active');
            });
            
            const targetSection = document.getElementById(`${section}-section`);
            if (targetSection) {
                targetSection.classList.add('active');
                document.getElementById('pageTitle').textContent = section.charAt(0).toUpperCase() + section.slice(1);
                
                // Load section-specific data
                if (section === 'notifications') {
                    loadAllNotifications();
                }
            }
        }

        /**
         * Initialize all charts
         */
        function initCharts() {
            // Pie Chart
            const pieCtx = document.getElementById('pieChart')?.getContext('2d');
            if (pieCtx) {
                fetch('dashboard_data.php?chart=pie')
                    .then(response => response.json())
                    .then(data => {
                        if (pieChart) pieChart.destroy();
                        pieChart = new Chart(pieCtx, {
                            type: 'pie',
                            data: {
                                labels: data.labels,
                                datasets: [{
                                    data: data.values,
                                    backgroundColor: [
                                        '#4361ee',
                                        '#3f37c9',
                                        '#4cc9f0',
                                        '#f72585',
                                        '#f8961e',
                                        '#95cf00'
                                    ]
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        position: 'bottom'
                                    }
                                }
                            }
                        });
                    });
            }

            // Bar Chart
            const barCtx = document.getElementById('barChart')?.getContext('2d');
            if (barCtx) {
                fetch('dashboard_data.php?chart=bar')
                    .then(response => response.json())
                    .then(data => {
                        if (barChart) barChart.destroy();
                        barChart = new Chart(barCtx, {
                            type: 'bar',
                            data: {
                                labels: data.labels,
                                datasets: [{
                                    label: 'Expenses',
                                    data: data.values,
                                    backgroundColor: '#4361ee',
                                    borderRadius: 6
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        display: false
                                    }
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        grid: {
                                            display: true,
                                            color: 'rgba(0,0,0,0.05)'
                                        }
                                    },
                                    x: {
                                        grid: {
                                            display: false
                                        }
                                    }
                                }
                            }
                        });
                    });
            }

            // Reports Chart
            const reportsCtx = document.getElementById('reportsChart')?.getContext('2d');
            if (reportsCtx) {
                fetch('dashboard_data.php?chart=reports')
                    .then(response => response.json())
                    .then(data => {
                        if (reportsChart) reportsChart.destroy();
                        reportsChart = new Chart(reportsCtx, {
                            type: 'line',
                            data: {
                                labels: data.labels,
                                datasets: [{
                                    label: 'Expenses',
                                    data: data.values,
                                    borderColor: '#4361ee',
                                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                                    tension: 0.4,
                                    fill: true
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false
                            }
                        });
                    });
            }
        }

        /**
         * Update date and time in welcome banner
         */
        function updateDateTime() {
            const now = new Date();
            
            // Update time
            const timeString = now.toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit'
            });
            const timeElement = document.getElementById('currentTime');
            if (timeElement) timeElement.textContent = timeString;
            
            // Update date
            const dateString = now.toLocaleDateString('en-US', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
            const dateElement = document.getElementById('currentDate');
            if (dateElement) dateElement.textContent = dateString;
        }

        /**
         * Load notifications for dropdown
         */
        function loadNotifications() {
            fetch('dashboard_data.php?action=get_notifications&limit=5')
                .then(response => response.json())
                .then(data => {
                    const notificationList = document.getElementById('notificationList');
                    const badge = document.getElementById('notificationBadge');
                    
                    // Update badge
                    if (badge) badge.textContent = data.unread_count;
                    
                    // Update notification list
                    let html = '';
                    data.notifications.forEach(notif => {
                        const unreadClass = notif.read_status ? '' : 'unread';
                        html += `
                            <div class="notification-item ${unreadClass}" onclick="markNotificationRead(${notif.notification_id})">
                                <div class="notification-content">
                                    ${notif.message}
                                    <div class="notification-time">${notif.time_ago}</div>
                                </div>
                            </div>
                        `;
                    });
                    
                    if (data.notifications.length === 0) {
                        html = '<div class="notification-item">No new notifications</div>';
                    }
                    
                    if (notificationList) notificationList.innerHTML = html;
                });
        }

        /**
         * Load all notifications for notifications page
         */
        function loadAllNotifications() {
            fetch('dashboard_data.php?action=get_notifications&limit=50')
                .then(response => response.json())
                .then(data => {
                    const tableBody = document.getElementById('allNotificationsList');
                    if (!tableBody) return;
                    
                    let html = '';
                    data.notifications.forEach(notif => {
                        const status = notif.read_status ? 'Read' : 'Unread';
                        const statusClass = notif.read_status ? '' : 'unread';
                        html += `
                            <tr class="${statusClass}">
                                <td>${notif.message}</td>
                                <td>${status}</td>
                                <td>${notif.time_ago}</td>
                            </tr>
                        `;
                    });
                    
                    tableBody.innerHTML = html;
                });
        }

        /**
         * Toggle notifications dropdown
         */
        function toggleNotifications() {
            const dropdown = document.getElementById('notificationDropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
                if (dropdown.classList.contains('show')) {
                    loadNotifications();
                }
            }
        }

        /**
         * Mark notification as read
         */
        function markNotificationRead(notificationId) {
            fetch('admin_module.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=mark_notification_read&notification_id=${notificationId}`
            })
            .then(response => response.json())
            .then(() => {
                loadNotifications();
                if (window.location.search.includes('section=notifications')) {
                    loadAllNotifications();
                }
            });
        }

        /**
         * Mark all notifications as read
         */
        function markAllNotificationsRead(event) {
            event.stopPropagation();
            fetch('admin_module.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=mark_all_notifications_read'
            })
            .then(response => response.json())
            .then(() => {
                loadNotifications();
                if (window.location.search.includes('section=notifications')) {
                    loadAllNotifications();
                }
                toastr.success('All notifications marked as read');
            });
        }

        /**
         * Check for system updates
         */
        function checkForUpdates() {
            fetch('dashboard_data.php?action=check_updates')
                .then(response => response.json())
                .then(data => {
                    if (data.has_updates) {
                        // Show toast notification for system updates
                        toastr.info('System has been updated. Refreshing data...');
                        
                        // Refresh relevant data
                        refreshDashboardStats();
                        loadNotifications();
                    }
                });
        }

        /**
         * Refresh dashboard statistics
         */
        function refreshDashboardStats() {
            fetch('dashboard_data.php?action=stats')
                .then(response => response.json())
                .then(data => {
                    const totalUsers = document.getElementById('totalUsers');
                    const totalExpenses = document.getElementById('totalExpenses');
                    const totalCategories = document.getElementById('totalCategories');
                    const newUsersToday = document.getElementById('newUsersToday');
                    
                    if (totalUsers) totalUsers.textContent = data.total_users;
                    if (totalExpenses) totalExpenses.textContent = data.total_expenses;
                    if (totalCategories) totalCategories.textContent = data.total_categories;
                    if (newUsersToday) newUsersToday.textContent = data.new_users_today;
                    
                    // Update notification badge
                    const badge = document.getElementById('notificationBadge');
                    if (badge) badge.textContent = data.unread_notifications;
                });
        }

        /**
         * Toggle sidebar
         */
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
        }

        /**
         * Toggle dark mode
         */
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            const icon = document.querySelector('.dark-mode-toggle i');
            
            if (document.body.classList.contains('dark-mode')) {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
                localStorage.setItem('darkMode', 'enabled');
            } else {
                icon.classList.remove('fa-sun');
                icon.classList.add('fa-moon');
                localStorage.setItem('darkMode', 'disabled');
            }
        }

        // Check for saved dark mode preference
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.body.classList.add('dark-mode');
            const icon = document.querySelector('.dark-mode-toggle i');
            if (icon) icon.classList.replace('fa-moon', 'fa-sun');
        }

        /**
         * Live search users
         */
        let searchTimeout;
        function searchUsers(query) {
            clearTimeout(searchTimeout);
            
            searchTimeout = setTimeout(() => {
                fetch(`search_users.php?search=${encodeURIComponent(query)}`)
                    .then(response => response.text())
                    .then(html => {
                        document.getElementById('usersTableContainer').innerHTML = html;
                    });
            }, 300);
        }

        /**
         * Delete user
         */
        function deleteUser(userId) {
            if (confirm('Are you sure you want to delete this user?')) {
                fetch('admin_module.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=delete_user&user_id=${userId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastr.success(data.message);
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        toastr.error('Error: ' + data.message);
                    }
                });
            }
        }

        /**
         * Add category
         */
        function addCategory(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            formData.append('action', 'add_category');
            
            fetch('admin_module.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    toastr.success(data.message);
                    closeModal('addCategoryModal');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    toastr.error('Error: ' + data.message);
                }
            });
        }

        /**
         * Delete category
         */
        function deleteCategory(categoryId) {
            if (confirm('Are you sure you want to delete this category?')) {
                fetch('admin_module.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=delete_category&category_id=${categoryId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        toastr.success(data.message);
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        toastr.error('Error: ' + data.message);
                    }
                });
            }
        }

        /**
         * Filter expenses
         */
        function filterExpenses() {
            const date = document.getElementById('expenseDateFilter').value;
            const category = document.getElementById('categoryFilter').value;
            const user = document.getElementById('userFilter').value;
            
            fetch(`dashboard_data.php?action=filter_expenses&date=${date}&category=${category}&user=${user}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('expensesTableContainer').innerHTML = html;
                });
        }

        /**
         * Load expenses
         */
        function loadExpenses() {
            filterExpenses();
        }

        /**
         * Show modal
         */
        function showAddCategoryModal() {
            document.getElementById('addCategoryModal').classList.add('active');
        }

        /**
         * Close modal
         */
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        /**
         * Real-time updates
         */
        function startRealTimeUpdates() {
            setInterval(() => {
                refreshDashboardStats();
                
                // Update recent activity
                fetch('dashboard_data.php?action=recent_activity')
                    .then(response => response.text())
                    .then(html => {
                        const recentActivity = document.getElementById('recentActivityList');
                        if (recentActivity) recentActivity.innerHTML = html;
                    });
            }, 5000);
        }

        // Close notification dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('notificationDropdown');
            const bell = document.querySelector('.notification-bell');
            
            if (dropdown && bell && !bell.contains(event.target) && dropdown.classList.contains('show')) {
                dropdown.classList.remove('show');
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
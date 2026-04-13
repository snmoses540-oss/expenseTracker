<?php
/**
 * Configuration File for Regulator Module
 * Expense Management System
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'expense_management');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Check if user is logged in and has regulator role
function checkRegulatorAuth() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
        header('Location: login.php');
        exit();
    }
    
    if ($_SESSION['user_role'] !== 'REGULATOR') {
        header('Location: unauthorized.php');
        exit();
    }
}

// Log activity
function logActivity($user_id, $action) {
    $conn = getDB();
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $action);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

// Get total count from table
function getTotalCount($table) {
    $conn = getDB();
    $result = $conn->query("SELECT COUNT(*) as count FROM $table");
    $row = $result->fetch_assoc();
    $conn->close();
    return $row['count'];
}

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

// Get current page URL
function getCurrentPage() {
    return basename($_SERVER['PHP_SELF']);
}

// Pagination helper
function getPaginationData($page, $total_records, $records_per_page = 10) {
    $total_pages = ceil($total_records / $records_per_page);
    $page = max(1, min($page, $total_pages));
    $offset = ($page - 1) * $records_per_page;
    
    return [
        'current_page' => $page,
        'total_pages' => $total_pages,
        'offset' => $offset,
        'records_per_page' => $records_per_page,
        'total_records' => $total_records
    ];
}
?>
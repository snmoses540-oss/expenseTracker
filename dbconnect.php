<?php
/**
 * Database Connection Configuration
 * Compatible with expense_tracker database schema
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'expense_tracker');

// Enable error reporting for debugging (disable in production)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Create connection with error handling
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    die("Database connection failed. Please check your configuration.");
}

// Set charset to UTF-8
if (!$conn->set_charset('utf8mb4')) {
    error_log("Error setting charset: " . $conn->error);
}

// Set timezone
date_default_timezone_set('Africa/Nairobi');

// Helper function to get role name
function getRoleName($conn, $role_id) {
    $query = "SELECT role_name FROM roles WHERE role_id = ?";
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param("i", $role_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row['role_name'] ?? 'Unknown';
    }
    return 'Unknown';
}

// Helper function to get tier name
function getTierName($conn, $tier_id) {
    $query = "SELECT tier_name FROM subscription_tiers WHERE tier_id = ?";
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param("i", $tier_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row['tier_name'] ?? 'FREE';
    }
    return 'FREE';
}

// Helper function to log admin actions (using audit_logs table)
function logAdminAction($conn, $user_id, $action_type, $description) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action_type, description, ip_address) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isss", $user_id, $action_type, $description, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

// Helper function to create notification
function createNotification($conn, $user_id, $message) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    if ($stmt) {
        $stmt->bind_param("is", $user_id, $message);
        $stmt->execute();
        $stmt->close();
    }
}

// Helper function to notify all non-admin users
function notifyAllUsers($conn, $message) {
    $query = "SELECT u.user_id FROM users u 
              JOIN roles r ON u.role_id = r.role_id 
              WHERE r.role_name != 'ADMIN'";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        if ($stmt) {
            while($row = $result->fetch_assoc()) {
                $stmt->bind_param("is", $row['user_id'], $message);
                $stmt->execute();
            }
            $stmt->close();
        }
    }
}

// Helper function to get user subscription status
function getUserSubscription($conn, $user_id) {
    $query = "SELECT subscription_status, trial_start, trial_end, tier_id 
              FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        return $result->fetch_assoc();
    }
    return null;
}

// Helper function to ensure upload directory exists
function ensureUploadDirectory() {
    $upload_dir = 'uploads/receipts/';
    
    // Create directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        if (!mkdir($upload_dir, 0777, true)) {
            error_log("Failed to create upload directory: $upload_dir");
            return false;
        }
    }
    
    // Check if writable
    if (!is_writable($upload_dir)) {
        error_log("Upload directory not writable: $upload_dir");
        return false;
    }
    
    return true;
}

// Test the connection with a simple query
$test_query = $conn->query("SELECT 1");
if (!$test_query) {
    error_log("Database query test failed: " . $conn->error);
    die("Database error. Please try again later.");
}
?>
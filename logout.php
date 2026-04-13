<?php
// logout.php - Clean version with no HTML output
error_reporting(0); // Disable error reporting for JSON output
ini_set('display_errors', 0);

// Start session
session_start();

// Function to log logout activity
function logLogoutActivity($user_id = null, $email = null) {
    $log_file = __DIR__ . '/logs/logout.log';
    $log_entry = date('Y-m-d H:i:s') . ' | ' . 
                 ($email ?? 'Unknown') . ' | ' . 
                 ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . PHP_EOL;
    
    if (!file_exists(dirname($log_file))) {
        @mkdir(dirname($log_file), 0755, true);
    }
    
    @file_put_contents($log_file, $log_entry, FILE_APPEND);
}

// Store user info before destroying session
$user_id = $_SESSION['user_id'] ?? null;
$user_email = $_SESSION['email'] ?? null;

// Log the logout activity
if ($user_id || $user_email) {
    logLogoutActivity($user_id, $user_email);
}

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy remember me cookies
$remember_cookies = ['remember_user', 'remember_token', 'user_login', 'remember_me'];
foreach ($remember_cookies as $cookie) {
    if (isset($_COOKIE[$cookie])) {
        setcookie($cookie, '', time() - 3600, '/');
    }
}

// Destroy the session
session_destroy();

// Check if it's an AJAX request
$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

if ($is_ajax) {
    // Clear any output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Set JSON headers
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
    
    // Return JSON response
    echo json_encode([
        'success' => true,
        'message' => 'Logged out successfully',
        'redirect' => 'home.php',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit();
}

// Regular redirect for non-AJAX requests
header("Location: home.php");
exit();
?>
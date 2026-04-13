<?php
// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Create logs directory if it doesn't exist
$log_dir = __DIR__ . '/../logs';
if (!file_exists($log_dir)) {
    mkdir($log_dir, 0777, true);
}

// Custom error handler
function customErrorHandler($errno, $errstr, $errfile, $errline) {
    $message = "Error [$errno]: $errstr in $errfile on line $errline";
    error_log($message);
    
    if (ini_get('display_errors')) {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; margin: 10px; border-radius: 5px; border: 1px solid #f5c6cb;'>";
        echo "<strong>Error:</strong> $errstr<br>";
        echo "<small>in $errfile on line $errline</small>";
        echo "</div>";
    }
    return true;
}

set_error_handler("customErrorHandler");

// Exception handler
function exceptionHandler($exception) {
    $message = "Uncaught Exception: " . $exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine();
    error_log($message);
    
    if (ini_get('display_errors')) {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border-radius: 5px; border: 1px solid #f5c6cb;'>";
        echo "<h3>Application Error</h3>";
        echo "<p>" . $exception->getMessage() . "</p>";
        echo "<small>in " . $exception->getFile() . " on line " . $exception->getLine() . "</small>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border-radius: 5px;'>";
        echo "<h3>Something went wrong</h3>";
        echo "<p>Please try again later or contact support.</p>";
        echo "</div>";
    }
}

set_exception_handler("exceptionHandler");
?>
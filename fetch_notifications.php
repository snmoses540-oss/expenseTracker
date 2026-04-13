<?php
session_start();
require_once 'dbconnect.php';
require_once 'notifications.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit();
}

$user_id = $_SESSION['user_id'];
$notifications = fetchNotifications($conn, $user_id, 10);

$output = [];
while ($row = $notifications->fetch_assoc()) {
    $output[] = [
        'id' => $row['notification_id'],
        'message' => htmlspecialchars($row['message']),
        'time' => timeAgo($row['created_at']),
        'read' => (bool)$row['read_status']
    ];
}

header('Content-Type: application/json');
echo json_encode($output);

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M d, Y', $time);
}
?>
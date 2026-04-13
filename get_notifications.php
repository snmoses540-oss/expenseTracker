<?php
require_once 'dbconnect.php';
session_start();

$admin_id = $_SESSION['user_id'];
$limit = isset($_GET['all']) ? 50 : 5;

$query = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $admin_id, $limit);
$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
while($row = $result->fetch_assoc()) {
    $row['time_ago'] = timeAgo($row['created_at']);
    $notifications[] = $row;
}

// Get unread count
$countQuery = "SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND read_status = FALSE";
$stmt = $conn->prepare($countQuery);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$unreadCount = $stmt->get_result()->fetch_assoc()['unread'];

echo json_encode([
    'notifications' => $notifications,
    'unread_count' => $unreadCount
]);

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if($diff < 60) return 'Just now';
    if($diff < 3600) return floor($diff/60) . ' minutes ago';
    if($diff < 86400) return floor($diff/3600) . ' hours ago';
    if($diff < 604800) return floor($diff/86400) . ' days ago';
    return date('M d, Y', $time);
}
?>
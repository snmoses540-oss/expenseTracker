<?php
require_once 'dbconnect.php';
session_start();

$admin_id = $_SESSION['user_id'];

$stats = [];

$result = $conn->query("SELECT COUNT(*) as count FROM users");
$stats['total_users'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM expenses");
$stats['total_expenses'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()");
$stats['new_users_today'] = $result->fetch_assoc()['count'];

$notif = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE user_id = $admin_id AND read_status = FALSE");
$stats['unread_notifications'] = $notif->fetch_assoc()['count'];

echo json_encode($stats);
?>